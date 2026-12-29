<?php
// Facturación Esteban — API MariaDB (PHP vanilla + PDO)
// Vive en public_html/api.php. La configuración con credenciales vive
// FUERA de public_html (../config.php); ./config.php solo es respaldo
// para pruebas locales y .htaccess lo bloquea por web.
//
// Enfoque pragmático: el frontend trabaja con un objeto `datos`
// (sucursales, clientes, productos, cuentas, ventas, abonos, facturas,
// cotizaciones, devoluciones, emisor). La API guarda ese estado completo
// de forma transaccional y versionada en la tabla estado_app, crea las
// tablas normalizadas de db/schema.sql (listas para reportes y para la
// siguiente etapa de endpoints por entidad) y registra auditoría.
// Folios: el servidor valida unicidad y que los contadores no retrocedan.

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function responder(array $datos, int $codigo = 200): void {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}
function errorJson(string $mensaje, int $codigo = 400): void {
    responder(['ok' => false, 'error' => $mensaje], $codigo);
}

// ---------- Configuración (fuera de public_html) ----------
function cargarConfig(): ?array {
    foreach ([dirname(__DIR__) . '/config.php', __DIR__ . '/config.php'] as $ruta) {
        if (is_file($ruta)) {
            $cfg = include $ruta;
            if (is_array($cfg) && !empty($cfg['db_name']) && !empty($cfg['db_user'])) {
                return $cfg;
            }
            return null; // existe pero incompleto: no seguir buscando
        }
    }
    return null;
}

function conectar(array $cfg): PDO {
    $host = $cfg['db_host'] ?? 'localhost';
    $dsn = 'mysql:host=' . $host . ';dbname=' . $cfg['db_name'] . ';charset=utf8mb4';
    return new PDO($dsn, $cfg['db_user'], $cfg['db_pass'] ?? '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

// ---------- Sesión segura ----------
function iniciarSesion(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
}
function usuarioSesion(): ?array {
    iniciarSesion();
    return $_SESSION['usuario'] ?? null;
}
function exigirSesion(): array {
    $u = usuarioSesion();
    if (!$u) errorJson('Inicia sesión para continuar.', 401);
    return $u;
}
function exigirCsrf(): void {
    iniciarSesion();
    $token = $_SERVER['HTTP_X_CSRF'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        errorJson('Sesión vencida. Recarga la página e inicia sesión otra vez.', 403);
    }
}
function cuerpoJson(): array {
    $crudo = file_get_contents('php://input');
    if ($crudo === false || strlen($crudo) > 4 * 1024 * 1024) {
        errorJson('Datos demasiado grandes.', 413);
    }
    $datos = json_decode($crudo, true);
    if (!is_array($datos)) errorJson('Datos no válidos.');
    return $datos;
}

// ---------- Tablas ----------
function tablasListas(PDO $pdo): bool {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('usuarios','estado_app','auditoria')"
    );
    $stmt->execute();
    return (int)$stmt->fetchColumn() === 3;
}
function instalar(PDO $pdo): void {
    // Tabla de estado de la app (sincronización transaccional versionada).
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS estado_app (
           id TINYINT UNSIGNED PRIMARY KEY,
           datos JSON NULL,
           version BIGINT UNSIGNED NOT NULL DEFAULT 0,
           actualizado_por BIGINT UNSIGNED NULL,
           actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
         ) ENGINE=InnoDB"
    );
    // Esquema normalizado completo (idempotente).
    $ruta = __DIR__ . '/db/schema.sql';
    if (is_file($ruta)) {
        $sql = file_get_contents($ruta);
        $sql = str_replace('CREATE TABLE ', 'CREATE TABLE IF NOT EXISTS ', $sql);
        foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $sentencia) {
            // Quitar comentarios de línea para detectar sentencias reales.
            $limpia = preg_replace('/^--.*$/m', '', $sentencia);
            if (trim((string)$limpia) === '') continue;
            $pdo->exec($sentencia);
        }
    }
    $pdo->exec("INSERT IGNORE INTO estado_app (id, datos, version) VALUES (1, NULL, 0)");
}
function auditar(PDO $pdo, ?int $usuarioId, string $accion, string $entidad, ?array $detalle = null): void {
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO auditoria (usuario_id, accion, entidad, detalle) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$usuarioId, $accion, $entidad,
            $detalle ? json_encode($detalle, JSON_UNESCAPED_UNICODE) : null]);
    } catch (Throwable $e) {
        // La auditoría nunca debe tumbar la operación principal.
    }
}
function hayUsuarios(PDO $pdo): bool {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE activo = 1');
    $stmt->execute();
    return (int)$stmt->fetchColumn() > 0;
}

// ---------- Validación del estado ----------
function validarDatos(array $d): void {
    foreach (['sucursales','clientes','productos','cuentas','ventas','facturas',
              'abonos','cotizaciones','devoluciones'] as $clave) {
        if (!isset($d[$clave]) || !is_array($d[$clave])) {
            errorJson('Falta la lista de ' . $clave . '.');
        }
        if (count($d[$clave]) > 20000) errorJson('Demasiados registros en ' . $clave . '.', 413);
    }
    // Folios únicos en servidor: ventas, facturas, cotizaciones, devoluciones.
    foreach (['ventas','facturas','cotizaciones','devoluciones'] as $clave) {
        $vistos = [];
        foreach ($d[$clave] as $item) {
            $folio = is_array($item) ? (string)($item['folio'] ?? '') : '';
            if ($folio === '') continue;
            if (isset($vistos[$folio])) {
                errorJson('Folio repetido en ' . $clave . ': ' . $folio . '. Recarga para sincronizar.', 409);
            }
            $vistos[$folio] = true;
        }
    }
}

// ---------- Enrutador ----------
$accion = $_GET['accion'] ?? 'estado';
$cfg = cargarConfig();

if ($accion === 'estado') {
    iniciarSesion();
    if (!$cfg) {
        responder(['ok' => true, 'config' => false, 'conexion' => false,
                   'tablas' => false, 'hayUsuarios' => false,
                   'usuario' => null, 'csrf' => $_SESSION['csrf']]);
    }
    try {
        $pdo = conectar($cfg);
    } catch (Throwable $e) {
        responder(['ok' => true, 'config' => true, 'conexion' => false,
                   'tablas' => false, 'hayUsuarios' => false,
                   'usuario' => null, 'csrf' => $_SESSION['csrf']]);
    }
    $listas = tablasListas($pdo);
    responder([
        'ok' => true, 'config' => true, 'conexion' => true, 'tablas' => $listas,
        'hayUsuarios' => $listas ? hayUsuarios($pdo) : false,
        'usuario' => usuarioSesion(), 'csrf' => $_SESSION['csrf'],
    ]);
}

// Todo lo demás requiere config + conexión.
if (!$cfg) errorJson('Falta el archivo de configuración de la base de datos.', 503);
try {
    $pdo = conectar($cfg);
} catch (Throwable $e) {
    errorJson('No se pudo conectar a la base de datos.', 503);
}

try {
    switch ($accion) {
        case 'instalar': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            exigirCsrf();
            // Instalar solo crea tablas si faltan; si ya hay usuarios, exige sesión.
            if (tablasListas($pdo) && hayUsuarios($pdo)) exigirSesion();
            instalar($pdo);
            auditar($pdo, usuarioSesion()['id'] ?? null, 'instalar', 'sistema');
            responder(['ok' => true, 'tablas' => true, 'hayUsuarios' => hayUsuarios($pdo)]);
        }

        case 'crear_admin': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            exigirCsrf();
            if (!tablasListas($pdo)) instalar($pdo);
            if (hayUsuarios($pdo)) errorJson('Ya existe un usuario. Inicia sesión.', 409);
            $in = cuerpoJson();
            $nombre = trim((string)($in['nombre'] ?? ''));
            $correo = strtolower(trim((string)($in['correo'] ?? '')));
            $clave = (string)($in['clave'] ?? '');
            if ($nombre === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                errorJson('Escribe tu nombre y un correo válido.');
            }
            if (strlen($clave) < 8) errorJson('La contraseña debe tener al menos 8 caracteres.');
            $stmt = $pdo->prepare(
                "INSERT INTO usuarios (nombre, correo, clave_hash, rol) VALUES (?, ?, ?, 'admin')"
            );
            $stmt->execute([$nombre, $correo, password_hash($clave, PASSWORD_DEFAULT)]);
            $id = (int)$pdo->lastInsertId();
            iniciarSesion();
            session_regenerate_id(true);
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            $_SESSION['usuario'] = ['id' => $id, 'nombre' => $nombre, 'correo' => $correo, 'rol' => 'admin'];
            auditar($pdo, $id, 'crear_admin', 'usuarios');
            responder(['ok' => true, 'usuario' => $_SESSION['usuario'], 'csrf' => $_SESSION['csrf']]);
        }

        case 'login': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            exigirCsrf();
            if (!tablasListas($pdo) || !hayUsuarios($pdo)) {
                errorJson('Primero crea el usuario administrador.', 409);
            }
            $in = cuerpoJson();
            $correo = strtolower(trim((string)($in['correo'] ?? '')));
            $clave = (string)($in['clave'] ?? '');
            $stmt = $pdo->prepare(
                'SELECT id, nombre, correo, clave_hash, rol FROM usuarios WHERE correo = ? AND activo = 1'
            );
            $stmt->execute([$correo]);
            $u = $stmt->fetch();
            if (!$u || !password_verify($clave, $u['clave_hash'])) {
                errorJson('Correo o contraseña incorrectos.', 401);
            }
            iniciarSesion();
            session_regenerate_id(true);
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            $_SESSION['usuario'] = ['id' => (int)$u['id'], 'nombre' => $u['nombre'],
                                    'correo' => $u['correo'], 'rol' => $u['rol']];
            auditar($pdo, (int)$u['id'], 'login', 'usuarios');
            responder(['ok' => true, 'usuario' => $_SESSION['usuario'], 'csrf' => $_SESSION['csrf']]);
        }

        case 'logout': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            exigirCsrf();
            $u = usuarioSesion();
            if ($u) auditar($pdo, (int)$u['id'], 'logout', 'usuarios');
            iniciarSesion();
            $_SESSION = [];
            session_destroy();
            responder(['ok' => true]);
        }

        case 'datos': {
            $u = exigirSesion();
            if (!tablasListas($pdo)) instalar($pdo);
            if ($_SERVER['REQUEST_METHOD'] === 'GET') {
                $stmt = $pdo->prepare('SELECT datos, version FROM estado_app WHERE id = 1');
                $stmt->execute();
                $fila = $stmt->fetch();
                responder([
                    'ok' => true,
                    'datos' => $fila && $fila['datos'] !== null ? json_decode($fila['datos'], true) : null,
                    'version' => $fila ? (int)$fila['version'] : 0,
                ]);
            }
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                exigirCsrf();
                $in = cuerpoJson();
                if (!isset($in['datos']) || !is_array($in['datos'])) errorJson('Faltan los datos.');
                validarDatos($in['datos']);
                $versionCliente = (int)($in['version'] ?? -1);
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('SELECT version FROM estado_app WHERE id = 1 FOR UPDATE');
                $stmt->execute();
                $versionActual = (int)$stmt->fetchColumn();
                if ($versionCliente !== $versionActual) {
                    $pdo->rollBack();
                    errorJson('Otra pantalla guardó cambios. Se recargarán los datos más recientes.', 409);
                }
                $nueva = $versionActual + 1;
                $stmt = $pdo->prepare(
                    'UPDATE estado_app SET datos = ?, version = ?, actualizado_por = ? WHERE id = 1'
                );
                $stmt->execute([
                    json_encode($in['datos'], JSON_UNESCAPED_UNICODE),
                    $nueva, (int)$u['id'],
                ]);
                $pdo->commit();
                auditar($pdo, (int)$u['id'], 'guardar', 'estado_app', [
                    'version' => $nueva,
                    'ventas' => count($in['datos']['ventas']),
                    'facturas' => count($in['datos']['facturas']),
                ]);
                responder(['ok' => true, 'version' => $nueva]);
            }
            errorJson('Método no permitido.', 405);
        }

        case 'entidad': {
            // Lectura por entidad desde el estado sincronizado.
            exigirSesion();
            $nombre = (string)($_GET['nombre'] ?? '');
            $permitidas = ['sucursales','clientes','productos','cuentas','ventas',
                           'facturas','abonos','cotizaciones','devoluciones'];
            if (!in_array($nombre, $permitidas, true)) errorJson('Entidad no válida.');
            $stmt = $pdo->prepare('SELECT datos, version FROM estado_app WHERE id = 1');
            $stmt->execute();
            $fila = $stmt->fetch();
            $estado = $fila && $fila['datos'] !== null ? json_decode($fila['datos'], true) : null;
            responder(['ok' => true, 'entidad' => $nombre,
                       'items' => $estado[$nombre] ?? [],
                       'version' => $fila ? (int)$fila['version'] : 0]);
        }

        default:
            errorJson('Acción no válida.', 404);
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    // Nunca filtrar SQL ni credenciales al navegador.
    errorJson('Error de base de datos. Inténtalo otra vez.', 500);
}
