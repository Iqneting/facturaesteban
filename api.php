<?php
// Facturación Esteban — API MariaDB (PHP vanilla + PDO)
// Vive en public_html/api.php. La configuración con credenciales vive
// FUERA de public_html (../config.php); ./config.php solo es respaldo
// para pruebas locales y .htaccess lo bloquea por web.
//
// Base robusta: las tablas normalizadas (sucursales, clientes, productos,
// ventas + detalle, facturas, abonos, caja, kardex, etc.) son la fuente de
// verdad, con llaves foráneas, índices, folios por serie en servidor,
// idempotencia y transacciones. estado_app queda como espejo histórico y
// respaldo para reversa. La migración desde el estado anterior es
// automática, con respaldo previo y verificación de contenido; si falla,
// el sistema sigue como antes y lo registra en auditoría.

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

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
const SESION_INACTIVIDAD = 1800;      // 30 min sin actividad
const SESION_ABSOLUTA = 43200;        // 12 h máximo por sesión
function rolNormalizado(?string $rol): string {
    return $rol === 'admin' ? 'admin' : 'cajero'; // 'facturista' viejo = cajero
}
function destruirSesion(): void {
    iniciarSesion();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $par = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000, 'path' => $par['path'] ?? '/',
            'secure' => !empty($par['secure']), 'httponly' => true, 'samesite' => 'Lax',
        ]);
    }
    session_destroy();
}
function usuarioSesion(): ?array {
    iniciarSesion();
    if (empty($_SESSION['usuario'])) return null;
    $ahora = time();
    $creada = (int)($_SESSION['creada_en'] ?? $ahora);
    $ultima = (int)($_SESSION['ultima_actividad'] ?? $ahora);
    if ($ahora - $ultima > SESION_INACTIVIDAD || $ahora - $creada > SESION_ABSOLUTA) {
        destruirSesion();
        iniciarSesion(); // sesión nueva vacía con CSRF fresco para el login
        return null;
    }
    $_SESSION['creada_en'] = $creada;
    $_SESSION['ultima_actividad'] = $ahora;
    $u = $_SESSION['usuario'];
    $u['rol'] = rolNormalizado($u['rol'] ?? null);
    $_SESSION['usuario'] = $u;
    return $u;
}
function abrirSesionUsuario(array $u): void {
    iniciarSesion();
    session_regenerate_id(true);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    $_SESSION['creada_en'] = time();
    $_SESSION['ultima_actividad'] = time();
    $u['rol'] = rolNormalizado($u['rol'] ?? null);
    $_SESSION['usuario'] = $u;
}
function esAdmin(array $u): bool { return rolNormalizado($u['rol'] ?? null) === 'admin'; }
function exigirAdmin(): array {
    $u = exigirSesion();
    if (!esAdmin($u)) errorJson('Solo un administrador puede hacer esto.', 403);
    return $u;
}
function validarClaveNueva(string $clave): void {
    // Solo para usuarios nuevos / cambio de contraseña; el admin actual no se bloquea.
    if (strlen($clave) < 10 || !preg_match('/[A-Za-z]/', $clave) || !preg_match('/\d/', $clave)) {
        errorJson('La contraseña debe tener al menos 10 caracteres, con letras y números.');
    }
}

// ---------- Verificación en 2 pasos (TOTP, RFC 6238) ----------
// Compatible con Google Authenticator/Authy: SHA-1, 30 s, 6 dígitos.
// El secreto solo existe en el servidor, cifrado con una llave derivada
// de config.php (fuera de public_html); nunca va en el estado
// sincronizado, en localStorage ni en respuestas (salvo al activarlo,
// una sola vez, para escanearlo/guardarlo en la app autenticadora).
function base32Codificar(string $bin): string {
    $alfabeto = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = 0; $valor = 0; $salida = '';
    foreach (str_split($bin) as $c) {
        $valor = ($valor << 8) | ord($c); $bits += 8;
        while ($bits >= 5) { $salida .= $alfabeto[($valor >> ($bits - 5)) & 31]; $bits -= 5; }
    }
    if ($bits > 0) $salida .= $alfabeto[($valor << (5 - $bits)) & 31];
    return $salida;
}
function base32Decodificar(string $texto): string {
    $alfabeto = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = 0; $valor = 0; $salida = '';
    foreach (str_split(strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $texto))) as $c) {
        $valor = ($valor << 5) | strpos($alfabeto, $c); $bits += 5;
        if ($bits >= 8) { $salida .= chr(($valor >> ($bits - 8)) & 255); $bits -= 8; }
    }
    return $salida;
}
function totpCodigo(string $secretoBin, int $paso): string {
    // Contador de 64 bits en big-endian, como manda el RFC 6238.
    $contador = pack('N2', intdiv($paso, 4294967296), $paso % 4294967296);
    $hash = hash_hmac('sha1', $contador, $secretoBin, true);
    $offset = ord($hash[19]) & 0x0f;
    $binario = ((ord($hash[$offset]) & 0x7f) << 24)
             | ((ord($hash[$offset + 1]) & 0xff) << 16)
             | ((ord($hash[$offset + 2]) & 0xff) << 8)
             | (ord($hash[$offset + 3]) & 0xff);
    return str_pad((string)($binario % 1000000), 6, '0', STR_PAD_LEFT);
}
// Acepta el paso actual y ±1 (reloj corrido); devuelve el paso usado o null.
function totpVerificar(string $secretoBin, string $codigo, int $ultimoPaso): ?int {
    $codigo = preg_replace('/\D/', '', $codigo);
    if (strlen($codigo) !== 6) return null;
    $paso = intdiv(time(), 30);
    foreach ([$paso, $paso - 1, $paso + 1] as $candidato) {
        if ($candidato <= $ultimoPaso) continue; // anti-repetición
        if (hash_equals(totpCodigo($secretoBin, $candidato), $codigo)) return $candidato;
    }
    return null;
}
function llaveCifrado2fa(array $cfg): string {
    $base = (string)($cfg['clave_cifrado'] ?? '');
    if ($base === '') $base = ($cfg['db_pass'] ?? '') . '|' . ($cfg['db_name'] ?? '') . '|2fa';
    return hash('sha256', $base, true);
}
function cifrarSecreto2fa(array $cfg, string $secretoBin): string {
    $iv = random_bytes(12); $tag = '';
    $cifrado = openssl_encrypt($secretoBin, 'aes-256-gcm', llaveCifrado2fa($cfg),
                               OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $cifrado);
}
function descifrarSecreto2fa(array $cfg, string $guardado): ?string {
    $crudo = base64_decode($guardado, true);
    if ($crudo === false || strlen($crudo) < 29) return null;
    $plano = openssl_decrypt(substr($crudo, 28), 'aes-256-gcm', llaveCifrado2fa($cfg),
                             OPENSSL_RAW_DATA, substr($crudo, 0, 12), substr($crudo, 12, 16));
    return $plano === false ? null : $plano;
}
function fila2fa(PDO $pdo, int $usuarioId): ?array {
    $stmt = $pdo->prepare('SELECT secreto_cifrado, activo, ultimo_paso FROM usuarios_2fa WHERE usuario_id = ?');
    $stmt->execute([$usuarioId]);
    $fila = $stmt->fetch();
    return $fila ?: null;
}
function generarCodigosRespaldo(PDO $pdo, int $usuarioId): array {
    $stmt = $pdo->prepare('DELETE FROM codigos_respaldo_2fa WHERE usuario_id = ?');
    $stmt->execute([$usuarioId]);
    $codigos = [];
    $stmt = $pdo->prepare('INSERT INTO codigos_respaldo_2fa (usuario_id, codigo_hash) VALUES (?, ?)');
    for ($i = 0; $i < 8; $i++) {
        $crudo = strtoupper(bin2hex(random_bytes(4))); // 8 hex
        $codigo = substr($crudo, 0, 4) . '-' . substr($crudo, 4);
        $stmt->execute([$usuarioId, hash('sha256', $crudo)]);
        $codigos[] = $codigo;
    }
    return $codigos;
}
// Verifica código TOTP o de respaldo; marca uso. true si pasa.
function verificarCodigo2fa(PDO $pdo, array $cfg, int $usuarioId, string $codigo): bool {
    $fila = fila2fa($pdo, $usuarioId);
    if (!$fila || !(int)$fila['activo']) return false;
    $secreto = descifrarSecreto2fa($cfg, (string)$fila['secreto_cifrado']);
    if ($secreto !== null) {
        $paso = totpVerificar($secreto, $codigo, (int)$fila['ultimo_paso']);
        if ($paso !== null) {
            $stmt = $pdo->prepare('UPDATE usuarios_2fa SET ultimo_paso = ? WHERE usuario_id = ?');
            $stmt->execute([$paso, $usuarioId]);
            return true;
        }
    }
    $limpio = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $codigo));
    if (strlen($limpio) === 8) {
        $stmt = $pdo->prepare(
            'SELECT id FROM codigos_respaldo_2fa
             WHERE usuario_id = ? AND codigo_hash = ? AND usado_en IS NULL'
        );
        $stmt->execute([$usuarioId, hash('sha256', $limpio)]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            $stmt = $pdo->prepare('UPDATE codigos_respaldo_2fa SET usado_en = NOW() WHERE id = ?');
            $stmt->execute([(int)$id]);
            return true;
        }
    }
    return false;
}

// ---------- Costo/margen: nunca viaja al cajero ----------
// El cajero sincroniza el estado completo, así que el servidor quita el
// costo de lo que le entrega y lo restaura de lo guardado cuando él
// guarda (y lo rellena en ventas nuevas desde el catálogo). Así el
// costo no aparece ni en el payload ni en su localStorage, y la
// utilidad del administrador no se pierde.
// Defensa en profundidad: aunque un cliente viejo mande claves de
// timbrado dentro del estado, el servidor las quita antes de guardar.
// Las credenciales de Facturama solo viven en config.php.
function quitarSecretosEstado($valor) {
    if (!is_array($valor)) return $valor;
    $prohibidas = ['facturama_password', 'facturama_usuario', 'facturamaPassword',
                   'claveApi', 'apiKey', 'api_key', 'secreto_2fa', 'totp_secret'];
    $salida = [];
    foreach ($valor as $k => $v) {
        if (in_array((string)$k, $prohibidas, true)) continue;
        $salida[$k] = quitarSecretosEstado($v);
    }
    return $salida;
}
function ocultarCostos(array $estado): array {
    foreach (['productos'] as $seccion) {
        if (!isset($estado[$seccion]) || !is_array($estado[$seccion])) continue;
        foreach ($estado[$seccion] as $i => $item) {
            if (is_array($item)) {
                unset($estado[$seccion][$i]['costo'], $estado[$seccion][$i]['precioMayoreo']);
            }
        }
    }
    foreach (['ventas', 'facturas', 'cotizaciones', 'devoluciones', 'apartados'] as $seccion) {
        if (!isset($estado[$seccion]) || !is_array($estado[$seccion])) continue;
        foreach ($estado[$seccion] as $i => $doc) {
            if (!is_array($doc) || !isset($doc['items']) || !is_array($doc['items'])) continue;
            foreach ($doc['items'] as $j => $it) {
                if (is_array($it)) unset($estado[$seccion][$i]['items'][$j]['costo']);
            }
        }
    }
    return $estado;
}
function restaurarCostos(array $actual, array $nuevo): array {
    $prodAntes = porId(is_array($actual['productos'] ?? null) ? $actual['productos'] : []);
    if (isset($nuevo['productos']) && is_array($nuevo['productos'])) {
        foreach ($nuevo['productos'] as $i => $p) {
            if (!is_array($p)) continue;
            $antes = $prodAntes[(string)($p['id'] ?? '')] ?? null;
            if ($antes !== null) {
                if (array_key_exists('costo', $antes)) $nuevo['productos'][$i]['costo'] = $antes['costo'];
                if (array_key_exists('precioMayoreo', $antes)) {
                    $nuevo['productos'][$i]['precioMayoreo'] = $antes['precioMayoreo'];
                }
            }
        }
    }
    foreach (['ventas', 'facturas', 'cotizaciones', 'devoluciones', 'apartados'] as $seccion) {
        if (!isset($nuevo[$seccion]) || !is_array($nuevo[$seccion])) continue;
        $docsAntes = porId(is_array($actual[$seccion] ?? null) ? $actual[$seccion] : []);
        foreach ($nuevo[$seccion] as $i => $doc) {
            if (!is_array($doc) || !isset($doc['items']) || !is_array($doc['items'])) continue;
            $antes = $docsAntes[(string)($doc['id'] ?? '')] ?? null;
            foreach ($doc['items'] as $j => $it) {
                if (!is_array($it)) continue;
                $costo = null;
                if ($antes !== null && isset($antes['items'][$j]['costo'])) {
                    $costo = $antes['items'][$j]['costo'];
                } elseif (isset($it['productoId'], $prodAntes[(string)$it['productoId']]['costo'])) {
                    $costo = $prodAntes[(string)$it['productoId']]['costo'];
                }
                if ($costo !== null) $nuevo[$seccion][$i]['items'][$j]['costo'] = $costo;
            }
        }
    }
    return $nuevo;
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
        $sql = preg_replace('/CREATE TABLE (?!IF NOT EXISTS)/',
                            'CREATE TABLE IF NOT EXISTS ', $sql);
        foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $sentencia) {
            // Quitar comentarios de línea para detectar sentencias reales.
            $limpia = preg_replace('/^--.*$/m', '', $sentencia);
            if (trim((string)$limpia) === '') continue;
            $pdo->exec($sentencia);
        }
    }
    $pdo->exec("INSERT IGNORE INTO estado_app (id, datos, version) VALUES (1, NULL, 0)");
    crearTablasSeguridad($pdo);
}
function crearTablasSeguridad(PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS intentos_login (
           id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
           clave_hash CHAR(64) NOT NULL,
           correo VARCHAR(190) NOT NULL,
           ip VARCHAR(64) NOT NULL,
           creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
           INDEX idx_intentos_clave_fecha (clave_hash, creado_en)
         ) ENGINE=InnoDB"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS respaldos_estado (
           id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
           datos JSON NOT NULL,
           version BIGINT UNSIGNED NOT NULL DEFAULT 0,
           motivo VARCHAR(80) NOT NULL DEFAULT 'automatico',
           creado_por BIGINT UNSIGNED NULL,
           creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
           INDEX idx_respaldos_fecha (creado_en)
         ) ENGINE=InnoDB"
    );
    // Verificación en 2 pasos (TOTP) opcional para administradores.
    // El secreto va cifrado (AES-256-GCM) y solo vive en el servidor:
    // nunca en el estado sincronizado ni en respuestas al navegador.
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS usuarios_2fa (
           usuario_id BIGINT UNSIGNED PRIMARY KEY,
           secreto_cifrado TEXT NOT NULL,
           activo TINYINT(1) NOT NULL DEFAULT 1,
           ultimo_paso BIGINT NOT NULL DEFAULT 0,
           creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
         ) ENGINE=InnoDB"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS codigos_respaldo_2fa (
           id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
           usuario_id BIGINT UNSIGNED NOT NULL,
           codigo_hash CHAR(64) NOT NULL,
           usado_en TIMESTAMP NULL,
           INDEX idx_codigos_usuario (usuario_id, usado_en)
         ) ENGINE=InnoDB"
    );
    // Rol 'cajero' (antes 'facturista'); idempotente.
    try {
        $pdo->exec("ALTER TABLE usuarios MODIFY rol ENUM('admin','cajero','facturista') NOT NULL DEFAULT 'cajero'");
    } catch (Throwable $e) { /* tabla aún no existe o ya está */ }
}
function asegurarSeguridad(PDO $pdo): void {
    static $hecho = false;
    if ($hecho) return;
    $hecho = true;
    try {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN
               ('intentos_login','respaldos_estado','usuarios_2fa','codigos_respaldo_2fa')"
        );
        $stmt->execute();
        if ((int)$stmt->fetchColumn() < 4) crearTablasSeguridad($pdo);
    } catch (Throwable $e) { /* no tumbar la operación principal */ }
}
function guardarRespaldo(PDO $pdo, ?string $datosJson, int $version, string $motivo, ?int $usuarioId): void {
    if ($datosJson === null || $datosJson === '' || $datosJson === 'null') return;
    $stmt = $pdo->prepare(
        'INSERT INTO respaldos_estado (datos, version, motivo, creado_por) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$datosJson, $version, $motivo, $usuarioId]);
    // Conservar solo los últimos 20 respaldos automáticos/manuales.
    $pdo->exec(
        'DELETE FROM respaldos_estado WHERE id NOT IN
         (SELECT id FROM (SELECT id FROM respaldos_estado ORDER BY id DESC LIMIT 20) ultimos)'
    );
}
function auditar(PDO $pdo, ?int $usuarioId, string $accion, string $entidad, ?array $detalle = null): void {
    try {
        // Cadena de hashes: cada registro amarra el anterior; alterar el
        // histórico rompe la cadena y se nota.
        $detalleJson = $detalle ? json_encode($detalle, JSON_UNESCAPED_UNICODE) : null;
        $anterior = null;
        try {
            $stmt = $pdo->query(
                'SELECT hash_registro FROM auditoria ORDER BY id DESC LIMIT 1');
            $anterior = $stmt->fetchColumn() ?: null;
        } catch (Throwable $e) { /* columnas aún no creadas */ }
        $hash = hash('sha256', ($anterior ?? '') . '|' . ($usuarioId ?? '') . '|'
            . $accion . '|' . $entidad . '|' . ($detalleJson ?? '') . '|'
            . microtime(true));
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO auditoria (usuario_id, accion, entidad, detalle,
                                        hash_anterior, hash_registro)
                 VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$usuarioId, $accion, $entidad, $detalleJson,
                            $anterior, $hash]);
        } catch (Throwable $e) {
            $stmt = $pdo->prepare(
                'INSERT INTO auditoria (usuario_id, accion, entidad, detalle)
                 VALUES (?, ?, ?, ?)');
            $stmt->execute([$usuarioId, $accion, $entidad, $detalleJson]);
        }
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
    foreach (['cortes','movimientosCaja','kardex','apartados','vendedores',
              'categorias','marcas'] as $clave) {
        if (isset($d[$clave]) && (!is_array($d[$clave]) || count($d[$clave]) > 20000)) {
            errorJson('Datos no válidos en ' . $clave . '.', 413);
        }
    }
    // Folios únicos en servidor: ventas, facturas, cotizaciones, devoluciones.
    foreach (['ventas','facturas','cotizaciones','devoluciones','cortes','apartados'] as $clave) {
        if (!isset($d[$clave]) || !is_array($d[$clave])) continue;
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

function validarTamanos($valor, int $profundidad = 0): void {
    if ($profundidad > 12) errorJson('Datos demasiado anidados.');
    if (is_string($valor) && strlen($valor) > 8000) errorJson('Un texto es demasiado largo.', 413);
    if (is_array($valor)) {
        if (count($valor) > 20000) errorJson('Demasiados registros.', 413);
        foreach ($valor as $v) validarTamanos($v, $profundidad + 1);
    }
}
function canonico($valor): string {
    if (is_array($valor)) {
        $esLista = $valor === [] || array_keys($valor) === range(0, count($valor) - 1);
        if (!$esLista) ksort($valor);
        $partes = [];
        foreach ($valor as $k => $v) $partes[] = ($esLista ? '' : $k . ':') . canonico($v);
        return '[' . implode(',', $partes) . ']';
    }
    return json_encode($valor, JSON_UNESCAPED_UNICODE);
}
function porId(array $lista): array {
    $mapa = [];
    foreach ($lista as $item) if (is_array($item) && isset($item['id'])) $mapa[(string)$item['id']] = $item;
    return $mapa;
}
// Cajero: vender/cobrar/facturar/ver. No ajustes ni catálogos ni cancelar.
// El estado se sincroniza completo: se comparan las secciones protegidas
// contra lo guardado; solo se permiten cambios de stock (productos) y
// puntos (clientes) derivados de vender.
function validarPermisosEstado(array $actual, array $nuevo, array $usuario): void {
    if (esAdmin($usuario)) return;
    $denegar = function (string $que): void {
        errorJson('Tu rol de cajero no puede ' . $que . '. Pide ayuda a un administrador.', 403);
    };
    foreach (['emisor', 'sucursales', 'cuentas', 'negocio', 'vendedores'] as $seccion) {
        if (canonico($actual[$seccion] ?? null) !== canonico($nuevo[$seccion] ?? null)) {
            $denegar('cambiar ajustes, sucursales ni cuentas');
        }
    }
    foreach (['productos' => ['stock', 'stockSucursales'], 'clientes' => ['puntos']] as $seccion => $libres) {
        $antes = porId(is_array($actual[$seccion] ?? null) ? $actual[$seccion] : []);
        $despues = porId(is_array($nuevo[$seccion] ?? null) ? $nuevo[$seccion] : []);
        if (count($antes) !== count($despues)) $denegar('crear ni borrar en catálogos');
        foreach ($antes as $id => $itemAntes) {
            if (!isset($despues[$id])) $denegar('borrar en catálogos');
            $a = $itemAntes; $b = $despues[$id];
            foreach ($libres as $campo) { unset($a[$campo], $b[$campo]); }
            if (canonico($a) !== canonico($b)) $denegar('editar catálogos');
        }
    }
    foreach (['cotizaciones', 'devoluciones', 'abonos', 'cortes', 'movimientosCaja', 'kardex', 'apartados'] as $seccion) {
        $antes = porId(is_array($actual[$seccion] ?? null) ? $actual[$seccion] : []);
        $despues = porId(is_array($nuevo[$seccion] ?? null) ? $nuevo[$seccion] : []);
        foreach ($antes as $id => $itemAntes) {
            if (!isset($despues[$id])) $denegar('borrar registros');
            if (($itemAntes['estado'] ?? '') !== 'cancelada'
                && ($despues[$id]['estado'] ?? '') === 'cancelada') {
                $denegar('cancelar registros');
            }
        }
    }
    // Histórico operativo inmutable para cajero: solo se agregan registros.
    foreach (['cortes', 'movimientosCaja', 'kardex'] as $seccion) {
        $antes = porId(is_array($actual[$seccion] ?? null) ? $actual[$seccion] : []);
        $despues = porId(is_array($nuevo[$seccion] ?? null) ? $nuevo[$seccion] : []);
        foreach ($antes as $id => $itemAntes) {
            if (!isset($despues[$id]) || canonico($itemAntes) !== canonico($despues[$id])) {
                $denegar('modificar el histórico de caja e inventario');
            }
        }
    }
    // No cancelar ni borrar ventas/facturas ya existentes.
    foreach (['ventas', 'facturas'] as $seccion) {
        $antes = porId(is_array($actual[$seccion] ?? null) ? $actual[$seccion] : []);
        $despues = porId(is_array($nuevo[$seccion] ?? null) ? $nuevo[$seccion] : []);
        foreach ($antes as $id => $itemAntes) {
            if (!isset($despues[$id])) $denegar('borrar ' . $seccion);
            $estadoAntes = (string)($itemAntes['estado'] ?? '');
            $estadoDespues = (string)($despues[$id]['estado'] ?? '');
            if ($estadoAntes !== 'cancelada' && $estadoDespues === 'cancelada') {
                $denegar('cancelar ' . ($seccion === 'facturas' ? 'facturas' : 'ventas'));
            }
            $timbreAntes = (string)($itemAntes['estadoTimbrado'] ?? '');
            $timbreDespues = (string)($despues[$id]['estadoTimbrado'] ?? '');
            if (strpos($timbreAntes, 'cancelada') !== 0 && strpos($timbreDespues, 'cancelada') === 0) {
                $denegar('cancelar facturas');
            }
        }
    }
}


// ---------- Base robusta: tablas normalizadas como fuente de verdad ----------
// Cada registro vive en su tabla con columnas tipadas e índices para
// consultar/reportar, llaves foráneas donde aplica y `datos_json` con el
// objeto completo tal como lo usa la interfaz (snapshot fiel: ningún campo
// se pierde al migrar). estado_app queda como espejo histórico/respaldo y
// para reversa; la lectura normal sale de las tablas normalizadas.
function mapaColecciones(): array {
    return [
        'sucursales' => 'sucursales', 'clientes' => 'clientes',
        'productos' => 'productos', 'cuentas' => 'cuentas_receptoras',
        'vendedores' => 'vendedores', 'ventas' => 'ventas',
        'facturas' => 'facturas', 'abonos' => 'abonos',
        'cotizaciones' => 'cotizaciones', 'devoluciones' => 'devoluciones',
        'apartados' => 'apartados', 'cortes' => 'cortes',
        'movimientosCaja' => 'caja_movimientos', 'kardex' => 'kardex',
    ];
}
function columnaExiste(PDO $pdo, string $tabla, string $columna): bool {
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $stmt->execute([$tabla, $columna]);
    return (int)$stmt->fetchColumn() > 0;
}
function agregarColumnaSiFalta(PDO $pdo, string $tabla, string $columna, string $definicion): void {
    if (!columnaExiste($pdo, $tabla, $columna)) {
        $pdo->exec('ALTER TABLE ' . $tabla . ' ADD COLUMN ' . $columna . ' ' . $definicion);
    }
}
function asegurarTablasRobustas(PDO $pdo): void {
    static $hecho = false;
    if ($hecho) return;
    $hecho = true;
    $comun = "ext_id VARCHAR(80) NULL, datos_json JSON NULL,
              posicion INT NOT NULL DEFAULT 0,
              version_registro BIGINT UNSIGNED NOT NULL DEFAULT 1,
              actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP,
              UNIQUE KEY uq_ext_id (ext_id)";
    $pdo->exec("CREATE TABLE IF NOT EXISTS productos (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(190) NOT NULL DEFAULT '', tipo VARCHAR(20) NOT NULL DEFAULT 'producto',
        categoria VARCHAR(80) NULL, marca VARCHAR(80) NULL,
        codigo_barras VARCHAR(40) NULL, codigo_interno VARCHAR(40) NULL,
        clave_sat VARCHAR(8) NULL, unidad_sat VARCHAR(10) NULL,
        precio_con_iva DECIMAL(12,2) NOT NULL DEFAULT 0,
        precio_mayoreo DECIMAL(12,2) NOT NULL DEFAULT 0,
        costo DECIMAL(12,2) NOT NULL DEFAULT 0,
        iva_porcentaje DECIMAL(5,2) NOT NULL DEFAULT 16,
        stock_total DECIMAL(12,3) NULL, stock_minimo INT NOT NULL DEFAULT 0,
        activo TINYINT(1) NOT NULL DEFAULT 1,
        creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP, $comun,
        INDEX idx_productos_codigo (codigo_barras),
        INDEX idx_productos_categoria (categoria)
      ) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS vendedores (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(160) NOT NULL DEFAULT '', activo TINYINT(1) NOT NULL DEFAULT 1,
        creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP, $comun
      ) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS apartados (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        folio VARCHAR(30) NULL, sucursal_id BIGINT UNSIGNED NULL,
        cliente_id BIGINT UNSIGNED NULL, estado VARCHAR(30) NULL,
        total DECIMAL(12,2) NOT NULL DEFAULT 0, saldo DECIMAL(12,2) NOT NULL DEFAULT 0,
        creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP, $comun,
        INDEX idx_apartados_estado (estado)
      ) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS cortes (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        folio VARCHAR(30) NULL, sucursal_id BIGINT UNSIGNED NULL,
        fecha DATE NULL, esperado DECIMAL(12,2) NOT NULL DEFAULT 0,
        contado DECIMAL(12,2) NOT NULL DEFAULT 0,
        diferencia DECIMAL(12,2) NOT NULL DEFAULT 0,
        creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP, $comun,
        INDEX idx_cortes_fecha (fecha)
      ) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS caja_movimientos (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        sucursal_id BIGINT UNSIGNED NULL, tipo VARCHAR(40) NULL,
        monto DECIMAL(12,2) NOT NULL DEFAULT 0, fecha DATE NULL,
        creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP, $comun,
        INDEX idx_caja_fecha (fecha), INDEX idx_caja_tipo (tipo)
      ) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS kardex (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        producto_id BIGINT UNSIGNED NULL, sucursal_id BIGINT UNSIGNED NULL,
        tipo VARCHAR(60) NULL, cantidad DECIMAL(12,3) NOT NULL DEFAULT 0,
        existencia DECIMAL(12,3) NOT NULL DEFAULT 0,
        referencia VARCHAR(60) NULL, fecha DATE NULL,
        creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP, $comun,
        INDEX idx_kardex_producto (producto_id, fecha)
      ) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS negocio_config (
        id TINYINT UNSIGNED PRIMARY KEY, datos_json JSON NULL,
        version_registro BIGINT UNSIGNED NOT NULL DEFAULT 1,
        actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
          ON UPDATE CURRENT_TIMESTAMP
      ) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS stock_sucursal (
        producto_id BIGINT UNSIGNED NOT NULL, sucursal_id BIGINT UNSIGNED NOT NULL,
        existencia DECIMAL(12,3) NOT NULL DEFAULT 0,
        actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
          ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (producto_id, sucursal_id),
        CONSTRAINT fk_stock_producto FOREIGN KEY (producto_id)
          REFERENCES productos(id) ON DELETE CASCADE,
        CONSTRAINT fk_stock_sucursal FOREIGN KEY (sucursal_id)
          REFERENCES sucursales(id) ON DELETE CASCADE
      ) ENGINE=InnoDB");
    foreach (['venta_detalle' => 'ventas', 'factura_detalle' => 'facturas',
              'cotizacion_detalle' => 'cotizaciones',
              'devolucion_detalle' => 'devoluciones',
              'apartado_detalle' => 'apartados'] as $detalle => $padre) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS $detalle (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            padre_id BIGINT UNSIGNED NOT NULL, producto_id BIGINT UNSIGNED NULL,
            descripcion VARCHAR(255) NOT NULL DEFAULT '',
            cantidad DECIMAL(12,3) NOT NULL DEFAULT 1,
            precio_con_iva DECIMAL(12,2) NOT NULL DEFAULT 0,
            costo DECIMAL(12,2) NOT NULL DEFAULT 0,
            iva_porcentaje DECIMAL(5,2) NOT NULL DEFAULT 16,
            importe DECIMAL(12,2) NOT NULL DEFAULT 0,
            datos_json JSON NULL, posicion INT NOT NULL DEFAULT 0,
            INDEX idx_detalle_padre (padre_id),
            CONSTRAINT fk_{$detalle}_padre FOREIGN KEY (padre_id)
              REFERENCES $padre(id) ON DELETE CASCADE
          ) ENGINE=InnoDB");
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS folios_secuencia (
        serie VARCHAR(40) PRIMARY KEY, siguiente BIGINT UNSIGNED NOT NULL DEFAULT 1,
        actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
          ON UPDATE CURRENT_TIMESTAMP
      ) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS idempotencia (
        clave VARCHAR(120) PRIMARY KEY, entidad VARCHAR(40) NOT NULL,
        ext_id VARCHAR(80) NOT NULL, usuario_id BIGINT UNSIGNED NULL,
        creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_idempotencia_entidad (entidad, ext_id)
      ) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS migraciones_sistema (
        nombre VARCHAR(80) PRIMARY KEY, detalle JSON NULL,
        aplicado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
      ) ENGINE=InnoDB");
    // Columnas comunes en tablas que ya existían desde el esquema inicial.
    foreach (['sucursales','clientes','cuentas_receptoras','ventas','facturas',
              'abonos','cotizaciones','devoluciones'] as $tabla) {
        agregarColumnaSiFalta($pdo, $tabla, 'ext_id', 'VARCHAR(80) NULL');
        agregarColumnaSiFalta($pdo, $tabla, 'datos_json', 'JSON NULL');
        agregarColumnaSiFalta($pdo, $tabla, 'posicion', 'INT NOT NULL DEFAULT 0');
        agregarColumnaSiFalta($pdo, $tabla, 'version_registro',
                              'BIGINT UNSIGNED NOT NULL DEFAULT 1');
        agregarColumnaSiFalta($pdo, $tabla, 'actualizado_en',
            'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');
        try { $pdo->exec("ALTER TABLE $tabla ADD UNIQUE KEY uq_{$tabla}_ext (ext_id)"); }
        catch (Throwable $e) { /* ya existe */ }
    }
    agregarColumnaSiFalta($pdo, 'ventas', 'serie', 'VARCHAR(20) NULL');
    agregarColumnaSiFalta($pdo, 'facturas', 'serie', 'VARCHAR(20) NULL');
    agregarColumnaSiFalta($pdo, 'facturas', 'tipo_documento', 'VARCHAR(40) NULL');
    agregarColumnaSiFalta($pdo, 'facturas', 'estado_timbrado', 'VARCHAR(60) NULL');
    agregarColumnaSiFalta($pdo, 'auditoria', 'hash_anterior', 'CHAR(64) NULL');
    agregarColumnaSiFalta($pdo, 'auditoria', 'hash_registro', 'CHAR(64) NULL');
    // Folio único por serie+sucursal, no global: se quita el único viejo.
    foreach (['ventas','facturas','cotizaciones','devoluciones'] as $tabla) {
        try { $pdo->exec("ALTER TABLE $tabla DROP INDEX folio"); }
        catch (Throwable $e) { /* ya no existe */ }
    }
    try { $pdo->exec('ALTER TABLE ventas ADD UNIQUE KEY uq_venta_folio (serie, sucursal_id, folio)'); }
    catch (Throwable $e) { /* ya existe */ }
    try { $pdo->exec('ALTER TABLE facturas ADD UNIQUE KEY uq_factura_folio (serie, sucursal_id, folio)'); }
    catch (Throwable $e) { /* ya existe */ }
    // Referencias que en la práctica pueden faltar (público en general, etc.).
    foreach ([['facturas','cliente_id','BIGINT UNSIGNED NULL'],
              ['abonos','venta_id','BIGINT UNSIGNED NULL'],
              ['devoluciones','venta_id','BIGINT UNSIGNED NULL']] as [$t, $c, $def]) {
        try { $pdo->exec("ALTER TABLE $t MODIFY $c $def"); }
        catch (Throwable $e) { /* ya está así */ }
    }
}
function migracionRobustaActiva(PDO $pdo): bool {
    try {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM migraciones_sistema WHERE nombre = 'normalizado_v1'");
        $stmt->execute();
        return (int)$stmt->fetchColumn() > 0;
    } catch (Throwable $e) { return false; }
}
function txt($v, int $max): ?string {
    if ($v === null || $v === '') return null;
    return mb_substr((string)$v, 0, $max);
}
function num($v): float { return is_numeric($v) ? (float)$v : 0.0; }
function fechaValida($v): ?string {
    $f = substr((string)($v ?? ''), 0, 10);
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) ? $f : null;
}
function valoresTipados(string $coleccion, array $it, array $mapas): array {
    $ref = function (string $col, $ext) use ($mapas) {
        return $ext !== null && isset($mapas[$col][(string)$ext])
            ? $mapas[$col][(string)$ext] : null;
    };
    switch ($coleccion) {
        case 'sucursales': return [
            'nombre' => txt($it['nombre'] ?? 'Sin nombre', 120) ?? 'Sin nombre',
            'direccion' => txt($it['direccion'] ?? null, 255),
            'telefono' => txt($it['telefono'] ?? null, 40),
            'codigo_postal' => txt($it['cp'] ?? ($it['codigoPostal'] ?? null), 5),
            'emoji' => txt($it['emoji'] ?? '🏪', 16) ?? '🏪',
            'color' => txt($it['color'] ?? null, 9),
            'activa' => ($it['activa'] ?? true) === false ? 0 : 1];
        case 'clientes': return [
            'nombre' => txt($it['nombre'] ?? 'Sin nombre', 190) ?? 'Sin nombre',
            'rfc' => txt($it['rfc'] ?? '', 13) ?? '',
            'correo' => txt($it['correo'] ?? ($it['email'] ?? null), 190),
            'codigo_postal' => txt($it['cp'] ?? null, 5),
            'regimen_fiscal' => txt($it['regimen'] ?? null, 3),
            'uso_cfdi' => txt($it['uso'] ?? 'G03', 3) ?? 'G03',
            'puntos' => (int)num($it['puntos'] ?? 0),
            'activo' => ($it['activo'] ?? true) === false ? 0 : 1];
        case 'productos': return [
            'nombre' => txt($it['nombre'] ?? 'Sin nombre', 190) ?? 'Sin nombre',
            'tipo' => ($it['tipo'] ?? 'producto') === 'servicio' ? 'servicio' : 'producto',
            'categoria' => txt($it['categoria'] ?? null, 80),
            'marca' => txt($it['marca'] ?? null, 80),
            'codigo_barras' => txt($it['codigoBarras'] ?? null, 40),
            'codigo_interno' => txt($it['codigoInterno'] ?? ($it['codigo'] ?? null), 40),
            'clave_sat' => txt($it['claveSat'] ?? null, 8),
            'unidad_sat' => txt($it['unidadSat'] ?? ($it['unidad'] ?? null), 10),
            'precio_con_iva' => num($it['precio'] ?? 0),
            'precio_mayoreo' => num($it['precioMayoreo'] ?? 0),
            'costo' => num($it['costo'] ?? 0),
            'iva_porcentaje' => num($it['iva'] ?? 16),
            'stock_total' => isset($it['stock']) && $it['stock'] !== null
                ? num($it['stock']) : null,
            'stock_minimo' => (int)num($it['stockMinimo'] ?? 0),
            'activo' => ($it['activo'] ?? true) === false ? 0 : 1];
        case 'cuentas': return [
            'nombre' => txt($it['nombre'] ?? 'Sin nombre', 120) ?? 'Sin nombre',
            'banco' => txt($it['banco'] ?? null, 80),
            'cuenta' => txt($it['cuenta'] ?? null, 40),
            'activo' => ($it['activo'] ?? true) === false ? 0 : 1];
        case 'vendedores': return [
            'nombre' => txt($it['nombre'] ?? 'Sin nombre', 160) ?? 'Sin nombre',
            'activo' => ($it['activo'] ?? true) === false ? 0 : 1];
        case 'ventas': return [
            'folio' => txt($it['folio'] ?? ($it['id'] ?? ''), 20) ?? '',
            'serie' => txt($it['serie'] ?? null, 20),
            'sucursal_id' => $ref('sucursales', $it['sucursalId'] ?? null),
            'sucursal_nombre' => txt($it['sucursalNombre'] ?? null, 120),
            'cliente_id' => $ref('clientes', $it['clienteId'] ?? null),
            'vendedor_id' => $ref('vendedores', $it['vendedorId'] ?? null),
            'fecha' => fechaValida($it['fecha'] ?? null) ?? date('Y-m-d'),
            'tipo' => ($it['tipo'] ?? 'contado') === 'credito' ? 'credito' : 'contado',
            'estado' => in_array($it['estado'] ?? '', ['pagada','credito','cancelada'], true)
                ? $it['estado'] : 'pagada',
            'forma_pago' => txt($it['formaPago'] ?? null, 40),
            'cuenta_receptora_id' => $ref('cuentas', $it['cuentaId'] ?? null),
            'subtotal' => num($it['subtotal'] ?? 0),
            'descuentos' => num($it['descuentos'] ?? 0),
            'isr_retenido' => num($it['isr'] ?? 0), 'ieps' => num($it['ieps'] ?? 0),
            'iva' => num($it['iva'] ?? 0), 'intereses' => num($it['intereses'] ?? 0),
            'total' => num($it['total'] ?? 0), 'saldo' => num($it['saldo'] ?? 0),
            'comision' => num($it['comision'] ?? 0),
            'puntos_usados' => (int)num($it['puntosUsados'] ?? 0),
            'puntos_ganados' => (int)num($it['puntosGanados'] ?? 0),
            'notas' => txt($it['notas'] ?? null, 255),
            'vence' => fechaValida($it['vence'] ?? null),
            'devuelto_total' => num($it['devueltoTotal'] ?? 0),
            'eticket_token' => txt($it['eticket'] ?? null, 64)];
        case 'facturas': return [
            'folio' => txt($it['folio'] ?? ($it['id'] ?? ''), 20) ?? '',
            'serie' => txt($it['serie'] ?? null, 20),
            'tipo_documento' => txt($it['tipoDocumento'] ?? 'factura', 40),
            'estado_timbrado' => txt($it['estadoTimbrado'] ?? null, 60),
            'sucursal_id' => $ref('sucursales', $it['sucursalId'] ?? null),
            'sucursal_nombre' => txt($it['sucursalNombre'] ?? null, 120),
            'lugar_expedicion' => txt($it['lugarExpedicion'] ?? null, 5),
            'venta_id' => $ref('ventas', $it['ventaId'] ?? null),
            'cliente_id' => $ref('clientes', $it['clienteId'] ?? null),
            'fecha' => fechaValida($it['fecha'] ?? null) ?? date('Y-m-d'),
            'estado' => in_array($it['estado'] ?? '', ['borrador','timbrada','cancelada'], true)
                ? $it['estado'] : 'borrador',
            'metodo_pago' => txt($it['formaPago'] ?? null, 40),
            'forma_pago_sat' => txt($it['formaPagoSat'] ?? null, 2),
            'tipo_pago' => ($it['metodoPago'] ?? 'PUE') === 'PPD' ? 'PPD' : 'PUE',
            'uso_cfdi' => txt($it['receptor']['uso'] ?? 'G03', 3) ?? 'G03',
            'subtotal' => num($it['subtotal'] ?? 0), 'iva' => num($it['iva'] ?? 0),
            'total' => num($it['total'] ?? 0),
            'uuid' => (isset($it['uuid']) && preg_match(
                '/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$/',
                (string)$it['uuid'])) ? $it['uuid'] : null];
        case 'abonos': return [
            'venta_id' => $ref('ventas', $it['ventaId'] ?? null),
            'monto' => num($it['monto'] ?? 0),
            'forma_pago' => txt($it['formaPago'] ?? null, 40),
            'cuenta_receptora_id' => $ref('cuentas', $it['cuentaId'] ?? null)];
        case 'cotizaciones': return [
            'folio' => txt($it['folio'] ?? ($it['id'] ?? ''), 20) ?? '',
            'sucursal_id' => $ref('sucursales', $it['sucursalId'] ?? null),
            'cliente_id' => $ref('clientes', $it['clienteId'] ?? null),
            'estado' => in_array($it['estado'] ?? '', ['abierta','convertida','cancelada'], true)
                ? $it['estado'] : 'abierta',
            'subtotal' => num($it['subtotal'] ?? 0), 'iva' => num($it['iva'] ?? 0),
            'total' => num($it['total'] ?? 0)];
        case 'devoluciones': return [
            'folio' => txt($it['folio'] ?? ($it['id'] ?? ''), 20) ?? '',
            'venta_id' => $ref('ventas', $it['ventaId'] ?? null),
            'sucursal_id' => $ref('sucursales', $it['sucursalId'] ?? null),
            'motivo' => txt($it['motivo'] ?? null, 80),
            'monto' => num($it['total'] ?? ($it['monto'] ?? 0))];
        case 'apartados': return [
            'folio' => txt($it['folio'] ?? null, 30),
            'sucursal_id' => $ref('sucursales', $it['sucursalId'] ?? null),
            'cliente_id' => $ref('clientes', $it['clienteId'] ?? null),
            'estado' => txt($it['estado'] ?? null, 30),
            'total' => num($it['total'] ?? 0), 'saldo' => num($it['saldo'] ?? 0)];
        case 'cortes': return [
            'folio' => txt($it['folio'] ?? null, 30),
            'sucursal_id' => $ref('sucursales', $it['sucursalId'] ?? null),
            'fecha' => fechaValida($it['fecha'] ?? null),
            'esperado' => num($it['esperado'] ?? 0),
            'contado' => num($it['contado'] ?? 0),
            'diferencia' => num($it['diferencia'] ?? 0)];
        case 'movimientosCaja': return [
            'sucursal_id' => $ref('sucursales', $it['sucursalId'] ?? null),
            'tipo' => txt($it['tipo'] ?? null, 40),
            'monto' => num($it['monto'] ?? 0),
            'fecha' => fechaValida($it['fecha'] ?? null)];
        case 'kardex': return [
            'producto_id' => $ref('productos', $it['productoId'] ?? null),
            'sucursal_id' => $ref('sucursales', $it['sucursalId'] ?? null),
            'tipo' => txt($it['tipo'] ?? null, 60),
            'cantidad' => num($it['cantidad'] ?? 0),
            'existencia' => num($it['existencia'] ?? 0),
            'referencia' => txt($it['referencia'] ?? null, 60),
            'fecha' => fechaValida($it['fecha'] ?? null)];
    }
    return [];
}
function sincronizarNormalizado(PDO $pdo, array $estado): void {
    // Debe llamarse dentro de una transacción: o queda todo o no queda nada.
    $mapa = mapaColecciones();
    foreach (['venta_detalle','factura_detalle','cotizacion_detalle',
              'devolucion_detalle','apartado_detalle','stock_sucursal'] as $t) {
        $pdo->exec('DELETE FROM ' . $t);
    }
    $mapas = [];
    $vistosPorColeccion = [];
    foreach ($mapa as $coleccion => $tabla) {
        $items = is_array($estado[$coleccion] ?? null) ? $estado[$coleccion] : [];
        $vistos = [];
        foreach ($items as $pos => $item) {
            if (!is_array($item) || !isset($item['id'])) continue;
            $extId = (string)$item['id'];
            $vistos[] = $extId;
            $cols = valoresTipados($coleccion, $item, $mapas);
            $cols['ext_id'] = $extId;
            $cols['datos_json'] = json_encode($item, JSON_UNESCAPED_UNICODE);
            $cols['posicion'] = (int)$pos;
            $nombres = array_keys($cols);
            $sql = 'INSERT INTO ' . $tabla . ' (' . implode(',', $nombres) . ')
                    VALUES (' . implode(',', array_fill(0, count($nombres), '?')) . ')
                    ON DUPLICATE KEY UPDATE ' . implode(',', array_map(
                        fn($c) => $c . ' = VALUES(' . $c . ')',
                        array_filter($nombres, fn($c) => $c !== 'ext_id')))
                    . ', version_registro = version_registro + 1';
            $stmt = $pdo->prepare($sql);
            $stmt->execute(array_values($cols));
        }
        $vistosPorColeccion[$coleccion] = $vistos;
        $mapas[$coleccion] = [];
        $stmt = $pdo->query('SELECT id, ext_id FROM ' . $tabla . ' WHERE ext_id IS NOT NULL');
        foreach ($stmt->fetchAll() as $fila) {
            if (in_array((string)$fila['ext_id'], $vistos, true)) {
                $mapas[$coleccion][(string)$fila['ext_id']] = (int)$fila['id'];
            }
        }
    }
    // Borrar lo que ya no está, en orden inverso de dependencias para
    // respetar las llaves foráneas (abonos antes que ventas, etc.).
    foreach (array_reverse($mapa, true) as $coleccion => $tabla) {
        $vistos = $vistosPorColeccion[$coleccion] ?? [];
        if ($vistos) {
            $stmt = $pdo->prepare('DELETE FROM ' . $tabla
                . ' WHERE ext_id IS NULL OR ext_id NOT IN ('
                . implode(',', array_fill(0, count($vistos), '?')) . ')');
            $stmt->execute($vistos);
        } else {
            $pdo->exec('DELETE FROM ' . $tabla);
        }
    }
    // Detalle de documentos e inventario por sucursal.
    $detalles = ['ventas' => 'venta_detalle', 'facturas' => 'factura_detalle',
                 'cotizaciones' => 'cotizacion_detalle',
                 'devoluciones' => 'devolucion_detalle',
                 'apartados' => 'apartado_detalle'];
    foreach ($detalles as $coleccion => $tablaDetalle) {
        $stmt = $pdo->prepare('INSERT INTO ' . $tablaDetalle .
            ' (padre_id, producto_id, descripcion, cantidad, precio_con_iva,
               costo, iva_porcentaje, importe, datos_json, posicion)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach (($estado[$coleccion] ?? []) as $doc) {
            if (!is_array($doc) || !isset($mapas[$coleccion][(string)($doc['id'] ?? '')])) continue;
            $padreId = $mapas[$coleccion][(string)$doc['id']];
            foreach (($doc['items'] ?? []) as $pos => $it) {
                if (!is_array($it)) continue;
                $cantidad = num($it['cantidad'] ?? 1);
                $precio = num($it['precio'] ?? 0);
                $stmt->execute([$padreId,
                    $mapas['productos'][(string)($it['productoId'] ?? '')] ?? null,
                    txt($it['nombre'] ?? ($it['descripcion'] ?? ''), 255) ?? '',
                    $cantidad, $precio, num($it['costo'] ?? 0),
                    num($it['iva'] ?? 16), num($it['importe'] ?? ($cantidad * $precio)),
                    json_encode($it, JSON_UNESCAPED_UNICODE), (int)$pos]);
            }
        }
    }
    $stmt = $pdo->prepare('INSERT INTO stock_sucursal (producto_id, sucursal_id, existencia)
                           VALUES (?, ?, ?)');
    foreach (($estado['productos'] ?? []) as $p) {
        if (!is_array($p) || !isset($mapas['productos'][(string)($p['id'] ?? '')])) continue;
        foreach (($p['stockSucursales'] ?? []) as $sucExt => $existencia) {
            if (!isset($mapas['sucursales'][(string)$sucExt])) continue;
            $stmt->execute([$mapas['productos'][(string)$p['id']],
                            $mapas['sucursales'][(string)$sucExt], num($existencia)]);
        }
    }
    // Configuración y todo lo que no es colección (emisor, negocio, folios,
    // categorías, marcas y claves futuras) se conserva tal cual.
    $config = $estado;
    foreach (array_keys($mapa) as $coleccion) unset($config[$coleccion]);
    $stmt = $pdo->prepare('INSERT INTO negocio_config (id, datos_json) VALUES (1, ?)
        ON DUPLICATE KEY UPDATE datos_json = VALUES(datos_json),
        version_registro = version_registro + 1');
    $stmt->execute([json_encode($config, JSON_UNESCAPED_UNICODE)]);
    // Secuencias de folios en servidor (siguiente folio por serie).
    $secuencias = ['venta' => 'folioVenta', 'factura' => 'folioFactura',
                   'cotizacion' => 'folioCotizacion',
                   'devolucion' => 'folioDevolucion',
                   'apartado' => 'folioApartado', 'corte' => 'folioCorte'];
    $stmt = $pdo->prepare('INSERT INTO folios_secuencia (serie, siguiente) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE siguiente = GREATEST(siguiente, VALUES(siguiente))');
    foreach ($secuencias as $serie => $clave) {
        $stmt->execute([$serie, max(1, (int)num($estado[$clave] ?? 1))]);
    }
    // Claves de idempotencia declaradas en ventas/facturas.
    $stmt = $pdo->prepare('INSERT IGNORE INTO idempotencia (clave, entidad, ext_id)
                           VALUES (?, ?, ?)');
    foreach (['ventas', 'facturas'] as $coleccion) {
        foreach (($estado[$coleccion] ?? []) as $item) {
            if (is_array($item) && !empty($item['idempotencyKey']) && isset($item['id'])) {
                $stmt->execute([(string)$item['idempotencyKey'], $coleccion,
                                (string)$item['id']]);
            }
        }
    }
}
function leerEstadoNormalizado(PDO $pdo): ?array {
    $stmt = $pdo->prepare('SELECT datos_json FROM negocio_config WHERE id = 1');
    $stmt->execute();
    $configJson = $stmt->fetchColumn();
    if ($configJson === false || $configJson === null) return null;
    $estado = json_decode((string)$configJson, true);
    if (!is_array($estado)) return null;
    foreach (mapaColecciones() as $coleccion => $tabla) {
        $items = [];
        $stmt = $pdo->query('SELECT datos_json FROM ' . $tabla .
                            ' WHERE datos_json IS NOT NULL ORDER BY posicion, id');
        foreach ($stmt->fetchAll() as $fila) {
            $item = json_decode((string)$fila['datos_json'], true);
            if (is_array($item)) $items[] = $item;
        }
        $estado[$coleccion] = $items;
    }
    return $estado;
}
function migrarNormalizadoSiFalta(PDO $pdo, ?int $usuarioId): bool {
    if (migracionRobustaActiva($pdo)) return true;
    try {
        asegurarTablasRobustas($pdo);
        $stmt = $pdo->prepare('SELECT datos, version FROM estado_app WHERE id = 1');
        $stmt->execute();
        $fila = $stmt->fetch();
        if (!$fila || $fila['datos'] === null) return false;
        $estado = json_decode((string)$fila['datos'], true);
        if (!is_array($estado)) return false;
        asegurarSeguridad($pdo);
        guardarRespaldo($pdo, (string)$fila['datos'], (int)$fila['version'],
                        'antes_de_migracion_normalizada', $usuarioId);
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT datos, version FROM estado_app WHERE id = 1 FOR UPDATE');
        $stmt->execute();
        $fila = $stmt->fetch();
        $estado = json_decode((string)$fila['datos'], true);
        sincronizarNormalizado($pdo, $estado);
        $reconstruido = leerEstadoNormalizado($pdo);
        // Verificación: mismo contenido canónico antes de dar por buena la
        // migración. Si no cuadra, se revierte todo y se sigue como hoy.
        if ($reconstruido === null
            || hash('sha256', canonico($estado)) !== hash('sha256', canonico($reconstruido))) {
            $pdo->rollBack();
            auditar($pdo, $usuarioId, 'migracion_normalizada_fallo', 'sistema',
                    ['motivo' => 'verificacion']);
            return false;
        }
        $conteos = [];
        foreach (mapaColecciones() as $coleccion => $tabla) {
            $conteos[$coleccion] = count($estado[$coleccion] ?? []);
        }
        $stmt = $pdo->prepare(
            "INSERT INTO migraciones_sistema (nombre, detalle) VALUES ('normalizado_v1', ?)
             ON DUPLICATE KEY UPDATE detalle = VALUES(detalle)");
        $stmt->execute([json_encode(['conteos' => $conteos,
            'versionEstado' => (int)$fila['version']], JSON_UNESCAPED_UNICODE)]);
        $pdo->commit();
        auditar($pdo, $usuarioId, 'migracion_normalizada', 'sistema',
                ['conteos' => $conteos]);
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        auditar($pdo, $usuarioId, 'migracion_normalizada_fallo', 'sistema',
                ['motivo' => 'error']);
        return false;
    }
}
// Aplica un cambio de estado completo con transacción: espejo histórico +
// tablas normalizadas + respaldo + auditoría. Devuelve la nueva versión.
function guardarEstadoTransaccional(PDO $pdo, array $nuevo, int $versionCliente,
                                   array $usuario, string $motivo): int {
    asegurarSeguridad($pdo);
    $robusta = migracionRobustaActiva($pdo);
    if ($robusta) asegurarTablasRobustas($pdo);
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT datos, version FROM estado_app WHERE id = 1 FOR UPDATE');
        $stmt->execute();
        $actual = $stmt->fetch();
        $versionActual = (int)($actual['version'] ?? 0);
        if ($versionCliente !== $versionActual) {
            $pdo->rollBack();
            errorJson('Otra pantalla guardó cambios. Se recargarán los datos más recientes.', 409);
        }
        $estadoActual = $actual && $actual['datos'] !== null
            ? json_decode((string)$actual['datos'], true) : null;
        if (is_array($estadoActual)) {
            if (!esAdmin($usuario)) $nuevo = restaurarCostos($estadoActual, $nuevo);
            validarPermisosEstado($estadoActual, $nuevo, $usuario);
        } elseif (!esAdmin($usuario)) {
            $pdo->rollBack();
            errorJson('Un administrador debe cargar los datos iniciales.', 403);
        }
        guardarRespaldo($pdo, $actual['datos'] ?? null, $versionActual,
                        'automatico', (int)$usuario['id']);
        $nueva = $versionActual + 1;
        $stmt = $pdo->prepare(
            'UPDATE estado_app SET datos = ?, version = ?, actualizado_por = ? WHERE id = 1');
        $stmt->execute([json_encode($nuevo, JSON_UNESCAPED_UNICODE),
                        $nueva, (int)$usuario['id']]);
        if ($robusta) sincronizarNormalizado($pdo, $nuevo);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    auditar($pdo, (int)$usuario['id'], $motivo, 'estado', [
        'version' => $nueva,
        'ventas' => count($nuevo['ventas'] ?? []),
        'facturas' => count($nuevo['facturas'] ?? []),
    ]);
    return $nueva;
}
function estadoActualServidor(PDO $pdo): array {
    $stmt = $pdo->prepare('SELECT datos, version FROM estado_app WHERE id = 1');
    $stmt->execute();
    $fila = $stmt->fetch();
    $version = $fila ? (int)$fila['version'] : 0;
    if (migracionRobustaActiva($pdo)) {
        try {
            asegurarTablasRobustas($pdo);
            $estado = leerEstadoNormalizado($pdo);
            if (is_array($estado)) return [$estado, $version];
        } catch (Throwable $e) { /* respaldo histórico abajo */ }
    }
    $estado = $fila && $fila['datos'] !== null
        ? json_decode((string)$fila['datos'], true) : null;
    return [is_array($estado) ? $estado : null, $version];
}

// ---------- Facturama (sandbox por defecto) ----------
// Credenciales SOLO desde config.php fuera de public_html:
// facturama_usuario, facturama_password, facturama_modo
// ('sandbox' por defecto; 'produccion' solo si config lo dice explícito).
// Nunca se exponen al navegador ni se escriben en logs/auditoría.
function facturamaConfig(array $cfg): array {
    $modo = (($cfg['facturama_modo'] ?? 'sandbox') === 'produccion') ? 'produccion' : 'sandbox';
    return [
        'usuario' => trim((string)($cfg['facturama_usuario'] ?? '')),
        'password' => (string)($cfg['facturama_password'] ?? ''),
        'modo' => $modo,
        'host' => $modo === 'produccion' ? 'https://api.facturama.mx' : 'https://apisandbox.facturama.mx',
    ];
}
function facturamaExigirConfig(array $cfg): array {
    $f = facturamaConfig($cfg);
    if ($f['usuario'] === '' || $f['password'] === '') {
        errorJson('Falta conectar el timbrado. Pide a quien instaló el sistema que lo conecte.', 503);
    }
    return $f;
}
function r2f(float $n): float { return round($n + 1e-9, 2); }

// Arma el payload CFDI 4.0 multiemisor desde la factura del frontend.
// Precios con IVA incluido: se desglosa al revés ($116 → 100 + 16).
// Devuelve [payload|null, errores[], avisos[]].
function armarPayloadFacturama(array $factura, array $emisor, string $modo): array {
    $errores = []; $avisos = [];
    $rfcEmisor = strtoupper(trim((string)($emisor['rfc'] ?? '')));
    $nombreEmisor = trim((string)($emisor['razonSocial'] ?? ''));
    $regimenEmisor = preg_replace('/\D.*$/','',trim((string)($emisor['regimen'] ?? '')));
    $cpExpedicion = trim((string)($factura['lugarExpedicion'] ?? ''));
    if (!preg_match('/^\d{5}$/', $cpExpedicion)) $cpExpedicion = trim((string)($emisor['cp'] ?? ''));
    if ($nombreEmisor === '' || stripos($nombreEmisor, 'DEMO') !== false) {
        $errores[] = 'la razón social de quien factura en ⚙️ Ajustes';
    }
    if (strlen($rfcEmisor) < 12 || $rfcEmisor === 'DEMO010101000') {
        $errores[] = 'el RFC de quien factura en ⚙️ Ajustes' .
            '';
    }
    if ($regimenEmisor === '') $errores[] = 'el régimen fiscal de quien factura en ⚙️ Ajustes';
    if (!preg_match('/^\d{5}$/', $cpExpedicion)) {
        $errores[] = 'el CP de quien factura (lugar de expedición) en ⚙️ Ajustes o en la sucursal';
    }
    $items = is_array($factura['items'] ?? null) ? $factura['items'] : [];
    if (!$items) $errores[] = 'conceptos en la factura';
    $receptor = is_array($factura['receptor'] ?? null) ? $factura['receptor'] : [];
    $rfcReceptor = strtoupper(trim((string)($receptor['rfc'] ?? '')));
    $esPublico = !empty($factura['publico']) || $rfcReceptor === 'XAXX010101000' || $rfcReceptor === '';
    if ($esPublico) {
        $receiver = ['Rfc' => 'XAXX010101000', 'Name' => 'PUBLICO EN GENERAL',
                     'CfdiUse' => 'S01', 'FiscalRegime' => '616',
                     'TaxZipCode' => $cpExpedicion];
    } elseif ($rfcReceptor === 'XEXX010101000') {
        $receiver = ['Rfc' => 'XEXX010101000',
                     'Name' => trim((string)($receptor['razonSocial'] ?? '')) ?: 'CLIENTE EXTRANJERO',
                     'CfdiUse' => 'S01', 'FiscalRegime' => '616',
                     'TaxZipCode' => $cpExpedicion];
    } else {
        $cpReceptor = trim((string)($receptor['cp'] ?? ''));
        if (strlen($rfcReceptor) < 12) $errores[] = 'el RFC completo del receptor';
        if (trim((string)($receptor['razonSocial'] ?? '')) === '') $errores[] = 'la razón social del receptor';
        if (!preg_match('/^\d{5}$/', $cpReceptor)) $errores[] = 'el CP fiscal del receptor (5 dígitos)';
        if (trim((string)($receptor['regimen'] ?? '')) === '') $errores[] = 'el régimen fiscal del receptor';
        $receiver = [
            'Rfc' => $rfcReceptor,
            'Name' => trim((string)($receptor['razonSocial'] ?? '')),
            'CfdiUse' => (preg_match('/^[A-Z0-9]{3}/',trim((string)($receptor['uso'] ?? '')),$m)?$m[0]:'G03'),
            'FiscalRegime' => preg_replace('/\D.*$/','',trim((string)($receptor['regimen'] ?? ''))),
            'TaxZipCode' => $cpReceptor,
        ];
    }
    // Conceptos: descuento global repartido en proporción al importe.
    $descuentoGlobal = max(0.0, (float)($factura['descuento'] ?? 0));
    $brutoTotal = 0.0;
    foreach ($items as $it) {
        $brutoTotal += (float)($it['cantidad'] ?? 0) * (float)($it['precio'] ?? 0);
    }
    $conceptos = []; $sumaTotal = 0.0; $descuentoRepartido = 0.0;
    foreach ($items as $i => $it) {
        $cantidad = (float)($it['cantidad'] ?? 0);
        $precioConIva = (float)($it['precio'] ?? 0);
        $tasa = max(0.0, (float)($it['iva'] ?? 16)) / 100;
        if ($cantidad <= 0 || $precioConIva < 0) { $errores[] = 'cantidades y precios válidos en los conceptos'; continue; }
        $unitPrice = r2f($precioConIva / (1 + $tasa));
        $subtotal = r2f($unitPrice * $cantidad);
        $esUltimo = $i === count($items) - 1;
        $descuento = $esUltimo
            ? r2f($descuentoGlobal - $descuentoRepartido)
            : ($brutoTotal > 0 ? r2f($descuentoGlobal * ($cantidad * $precioConIva) / $brutoTotal) : 0.0);
        // El descuento capturado ya trae IVA: se pasa a base sin IVA.
        $descuento = r2f($descuento / (1 + $tasa));
        $descuento = max(0.0, min($descuento, $subtotal));
        $descuentoRepartido = r2f($descuentoRepartido + $descuento * (1 + $tasa));
        $base = r2f($subtotal - $descuento);
        $iva = r2f($base * $tasa);
        $prop = $brutoTotal > 0 ? ($cantidad * $precioConIva) / $brutoTotal : 0;
        $ieps = r2f(max(0.0,(float)($factura['ieps'] ?? 0)) * $prop);
        $isr = r2f(max(0.0,(float)($factura['isr'] ?? 0)) * $prop);
        $total = r2f($base + $iva + $ieps - $isr);
        $sumaTotal = r2f($sumaTotal + $total);
        $unidad = trim((string)($it['unidad'] ?? 'H87 · Pieza'));
        $claveUnidad = trim(explode('·', $unidad)[0]) ?: 'H87';
        $concepto = [
            'ProductCode' => trim((string)($it['clave'] ?? '')) ?: '01010101',
            'Description' => mb_substr(trim((string)($it['nombre'] ?? 'Concepto')), 0, 1000),
            'Unit' => $unidad,
            'UnitCode' => $claveUnidad,
            'UnitPrice' => $unitPrice,
            'Quantity' => $cantidad,
            'Subtotal' => $subtotal,
            'Discount' => $descuento,
            'TaxObject' => '02',
            'Total' => $total,
        ];
        $concepto['Taxes'] = [[
            'Total' => $iva, 'Name' => 'IVA', 'Base' => $base,
            'Rate' => $tasa, 'IsRetention' => false,
        ]];
        if ($ieps > 0) $concepto['Taxes'][] = [
            'Total' => $ieps, 'Name' => 'IEPS', 'Base' => $base,
            'Rate' => $base > 0 ? round($ieps / $base, 6) : 0, 'IsRetention' => false,
        ];
        if ($isr > 0) $concepto['Taxes'][] = [
            'Total' => $isr, 'Name' => 'ISR', 'Base' => $base,
            'Rate' => $base > 0 ? round($isr / $base, 6) : 0, 'IsRetention' => true,
        ];
        $conceptos[] = $concepto;
    }
    $totalFactura = (float)($factura['total'] ?? 0);
    if ($conceptos && abs($sumaTotal - $totalFactura) > 0.05) {
        $errores[] = 'que el total de conceptos ($' . number_format($sumaTotal, 2) .
                     ') coincida con el total de la factura ($' . number_format($totalFactura, 2) .
                     '); ISR, intereses o puntos aún no se mandan a Facturama en esta etapa';
    }
    if ($errores) return [null, array_values(array_unique($errores)), $avisos];
    $tipoDocumento = (string)($factura['tipoDocumento'] ?? 'factura');
    if ($tipoDocumento === 'complementoPago') {
        // REP: CFDI tipo P, total cero, concepto genérico y nodo de pagos.
        $pago = is_array($factura['pago'] ?? null) ? $factura['pago'] : [];
        $uuidRel = trim((string)($pago['uuidRelacionado'] ?? ''));
        if ($uuidRel === '' || stripos($uuidRel, 'DEMO') === 0) {
            $errores[] = 'que la factura original esté timbrada para relacionar el pago';
        }
        if ((float)($pago['monto'] ?? 0) <= 0) $errores[] = 'el monto del pago recibido';
        if ($errores) return [null, array_values(array_unique($errores)), $avisos];
        $receiver['CfdiUse'] = 'CP01';
        $folioNum = preg_replace('/\D+/', '', (string)($factura['folio'] ?? ''));
        return [[
            'NameId' => '14',
            'Folio' => $folioNum !== '' ? (string)(int)$folioNum : '1',
            'CfdiType' => 'P',
            'ExpeditionPlace' => $cpExpedicion,
            'Currency' => 'XXX',
            'Issuer' => ['Rfc' => $rfcEmisor, 'Name' => $nombreEmisor, 'FiscalRegime' => $regimenEmisor],
            'Receiver' => $receiver,
            'Items' => [[
                'ProductCode' => '84111506', 'Description' => 'Pago',
                'Unit' => 'ACT · Actividad', 'UnitCode' => 'ACT',
                'UnitPrice' => 0, 'Quantity' => 1, 'Subtotal' => 0,
                'TaxObject' => '01', 'Total' => 0,
            ]],
            'Complement' => ['Payments' => [[
                'Date' => (string)($pago['fecha'] ?? date('Y-m-d')) . 'T12:00:00',
                'PaymentForm' => (string)($factura['formaPagoSat'] ?? '03'),
                'Currency' => 'MXN',
                'Amount' => r2f((float)$pago['monto']),
                'RelatedDocuments' => [[
                    'Uuid' => $uuidRel,
                    'Serie' => (string)($factura['serie'] ?? ''),
                    'Folio' => (string)($pago['folioRelacionado'] ?? ''),
                    'Currency' => 'MXN',
                    'PaymentMethod' => 'PPD',
                    'PartialityNumber' => max(1, (int)($pago['parcialidad'] ?? 1)),
                    'PreviousBalanceAmount' => r2f((float)($pago['saldoAnterior'] ?? 0)),
                    'AmountPaid' => r2f((float)$pago['monto']),
                    'ImpSaldoInsoluto' => r2f((float)($pago['saldoInsoluto'] ?? 0)),
                    'TaxObject' => '02',
                    'Taxes' => [[
                        'Base' => r2f((float)$pago['monto'] / 1.16),
                        'Name' => 'IVA', 'Rate' => 0.16,
                        'Total' => r2f((float)$pago['monto'] - (float)$pago['monto'] / 1.16),
                        'IsRetention' => false,
                    ]],
                ]],
            ]]],
        ], [], $avisos];
    }
    $formaPago = (string)($factura['formaPagoSat'] ?? '99');
    if (!in_array($formaPago, ['01','02','03','04','28','99'], true)) $formaPago = '99';
    if (($factura['metodoPago'] ?? 'PUE') === 'PPD') $formaPago = '99';
    $folioNumerico = preg_replace('/\D+/', '', (string)($factura['folio'] ?? ''));
    $payload = [
        'NameId' => $tipoDocumento === 'notaCredito' ? '2' : '1',
        'Folio' => $folioNumerico !== '' ? (string)(int)$folioNumerico : '1',
        'CfdiType' => $tipoDocumento === 'notaCredito' ? 'E' : 'I',
        'PaymentForm' => $formaPago,
        'PaymentMethod' => (($factura['metodoPago'] ?? 'PUE') === 'PPD') ? 'PPD' : 'PUE',
        'ExpeditionPlace' => $cpExpedicion,
        'Currency' => 'MXN',
        'Issuer' => ['Rfc' => $rfcEmisor, 'Name' => $nombreEmisor, 'FiscalRegime' => $regimenEmisor],
        'Receiver' => $receiver,
        'Items' => $conceptos,
    ];
    if (!empty($factura['serie'])) $payload['Serie'] = (string)$factura['serie'];
    if ($tipoDocumento === 'notaCredito') {
        $rel = is_array($factura['relacion'] ?? null) ? $factura['relacion'] : [];
        $uuidRel = trim((string)($rel['uuid'] ?? ''));
        if ($uuidRel === '' || stripos($uuidRel, 'DEMO') === 0) {
            return [null, ['que la factura original esté timbrada para relacionar la nota de crédito'], $avisos];
        }
        $payload['CfdiRelations'] = [['Type' => '01', 'Cfdi' => [['Uuid' => $uuidRel]]]];
    }
    if ($tipoDocumento === 'global' || $esPublico) {
        // CFDI 4.0: a público en general el nodo de información global es obligatorio.
        $g = is_array($factura['global'] ?? null) ? $factura['global'] : [];
        $payload['GlobalInformation'] = [
            'Periodicity' => (string)($g['periodicidad'] ?? '01'),
            'Months' => (string)($g['meses'] ?? date('m')),
            'Year' => (int)($g['anio'] ?? date('Y')),
        ];
    }
    return [$payload, [], $avisos];
}

// Llamada HTTPS a Facturama con Basic auth. Devuelve [http, json|null, crudo].
// Nunca incluye credenciales en errores ni en auditoría.
function facturamaLlamar(array $f, string $metodo, string $ruta, ?array $payload = null): array {
    if (!function_exists('curl_init')) {
        errorJson('No se pudo conectar con el servicio de timbrado.', 503);
    }
    $ch = curl_init($f['host'] . $ruta);
    $opciones = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $metodo,
        CURLOPT_USERPWD => $f['usuario'] . ':' . $f['password'],
        CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
    ];
    if ($payload !== null) $opciones[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_UNICODE);
    curl_setopt_array($ch, $opciones);
    $crudo = curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $falloRed = curl_errno($ch) !== 0;
    curl_close($ch);
    if ($falloRed || $crudo === false) {
        errorJson('No se pudo conectar con el servicio de timbrado. Revisa la conexión e inténtalo otra vez.', 502);
    }
    $json = json_decode((string)$crudo, true);
    return [$http, is_array($json) ? $json : null, (string)$crudo];
}
function facturamaErrorClaro(?array $json, int $http, string $modo): string {
    $partes = [];
    if ($json) {
        foreach (['Message', 'message', 'error_description', 'Error'] as $clave) {
            if (!empty($json[$clave]) && is_string($json[$clave])) $partes[] = $json[$clave];
        }
        if (!empty($json['ModelState']) && is_array($json['ModelState'])) {
            foreach ($json['ModelState'] as $mensajes) {
                foreach ((array)$mensajes as $m) if (is_string($m)) $partes[] = $m;
            }
        }
    }
    if ($http === 401) $partes[] = 'las credenciales del timbrado fueron rechazadas';
    $detalle = trim(implode(' ', array_unique($partes)));
    return 'El timbrado fue rechazado' .
           ($detalle !== '' ? ': ' . mb_substr($detalle, 0, 600) : ' (HTTP ' . $http . ').');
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
            validarClaveNueva($clave);
            $stmt = $pdo->prepare(
                "INSERT INTO usuarios (nombre, correo, clave_hash, rol) VALUES (?, ?, ?, 'admin')"
            );
            $stmt->execute([$nombre, $correo, password_hash($clave, PASSWORD_DEFAULT)]);
            $id = (int)$pdo->lastInsertId();
            abrirSesionUsuario(['id' => $id, 'nombre' => $nombre, 'correo' => $correo, 'rol' => 'admin']);
            auditar($pdo, $id, 'crear_admin', 'usuarios');
            responder(['ok' => true, 'usuario' => $_SESSION['usuario'], 'csrf' => $_SESSION['csrf']]);
        }

        case 'login': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            exigirCsrf();
            if (!tablasListas($pdo) || !hayUsuarios($pdo)) {
                errorJson('Primero crea el usuario administrador.', 409);
            }
            asegurarSeguridad($pdo);
            $in = cuerpoJson();
            $correo = strtolower(trim((string)($in['correo'] ?? '')));
            $clave = (string)($in['clave'] ?? '');
            if (strlen($correo) > 190 || strlen($clave) > 200) {
                errorJson('Correo o contraseña incorrectos.', 401);
            }
            $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
            $claveIntento = hash('sha256', $correo . '|' . $ip);
            // Bloqueo progresivo: 5 fallos en 15 min → espera creciente.
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) AS n, MAX(creado_en) AS ultimo FROM intentos_login
                 WHERE clave_hash = ? AND creado_en > (NOW() - INTERVAL 15 MINUTE)'
            );
            $stmt->execute([$claveIntento]);
            $intentos = $stmt->fetch();
            $fallos = (int)($intentos['n'] ?? 0);
            if ($fallos >= 5 && $intentos['ultimo']) {
                $espera = min(3600, 60 * (2 ** min(6, $fallos - 5)));
                $restan = strtotime($intentos['ultimo']) + $espera - time();
                if ($restan > 0) {
                    auditar($pdo, null, 'login_bloqueado', 'usuarios', ['correo' => $correo]);
                    errorJson('Demasiados intentos. Espera ' . max(1, (int)ceil($restan / 60)) .
                              ' minuto(s) e inténtalo otra vez.', 429);
                }
            }
            $stmt = $pdo->prepare(
                'SELECT id, nombre, correo, clave_hash, rol FROM usuarios WHERE correo = ? AND activo = 1'
            );
            $stmt->execute([$correo]);
            $u = $stmt->fetch();
            // Hash señuelo: mismo tiempo exista o no el correo.
            $hashVerificar = $u ? $u['clave_hash']
                : '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
            if (!$u || !password_verify($clave, $hashVerificar)) {
                $stmt = $pdo->prepare(
                    'INSERT INTO intentos_login (clave_hash, correo, ip) VALUES (?, ?, ?)'
                );
                $stmt->execute([$claveIntento, $correo, $ip]);
                auditar($pdo, $u ? (int)$u['id'] : null, 'login_fallido', 'usuarios', ['correo' => $correo]);
                errorJson('Correo o contraseña incorrectos.', 401);
            }
            $fila2fa = fila2fa($pdo, (int)$u['id']);
            if ($fila2fa && (int)$fila2fa['activo']) {
                // Contraseña bien, falta el código: sesión pendiente de
                // 5 minutos, sin usuario todavía, con id regenerado.
                iniciarSesion();
                session_regenerate_id(true);
                $_SESSION = ['csrf' => bin2hex(random_bytes(32)),
                             'pendiente_2fa' => [
                                 'id' => (int)$u['id'], 'nombre' => $u['nombre'],
                                 'correo' => $u['correo'], 'rol' => $u['rol'],
                                 'expira' => time() + 300, 'intentos' => 0,
                                 'claveIntento' => $claveIntento,
                             ]];
                auditar($pdo, (int)$u['id'], 'login_2fa_pendiente', 'usuarios');
                responder(['ok' => true, 'requiere2fa' => true, 'csrf' => $_SESSION['csrf']]);
            }
            $stmt = $pdo->prepare('DELETE FROM intentos_login WHERE clave_hash = ?');
            $stmt->execute([$claveIntento]);
            abrirSesionUsuario(['id' => (int)$u['id'], 'nombre' => $u['nombre'],
                                'correo' => $u['correo'], 'rol' => $u['rol']]);
            auditar($pdo, (int)$u['id'], 'login', 'usuarios');
            responder(['ok' => true, 'usuario' => $_SESSION['usuario'], 'csrf' => $_SESSION['csrf']]);
        }

        case 'logout': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            exigirCsrf();
            $u = usuarioSesion();
            if ($u) auditar($pdo, (int)$u['id'], 'logout', 'usuarios');
            destruirSesion();
            responder(['ok' => true]);
        }

        case 'login_2fa': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            exigirCsrf();
            asegurarSeguridad($pdo);
            iniciarSesion();
            $pendiente = $_SESSION['pendiente_2fa'] ?? null;
            if (!is_array($pendiente) || time() > (int)($pendiente['expira'] ?? 0)) {
                unset($_SESSION['pendiente_2fa']);
                errorJson('El código venció. Inicia sesión otra vez.', 401);
            }
            $in = cuerpoJson();
            $codigo = trim((string)($in['codigo'] ?? ''));
            $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
            $claveIntento = hash('sha256', $pendiente['correo'] . '|' . $ip . '|2fa');
            // Mismo bloqueo progresivo que la contraseña.
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) AS n, MAX(creado_en) AS ultimo FROM intentos_login
                 WHERE clave_hash = ? AND creado_en > (NOW() - INTERVAL 15 MINUTE)'
            );
            $stmt->execute([$claveIntento]);
            $intentos = $stmt->fetch();
            $fallos = (int)($intentos['n'] ?? 0);
            if ($fallos >= 5 && $intentos['ultimo']) {
                $espera = min(3600, 60 * (2 ** min(6, $fallos - 5)));
                $restan = strtotime($intentos['ultimo']) + $espera - time();
                if ($restan > 0) {
                    auditar($pdo, (int)$pendiente['id'], 'login_2fa_bloqueado', 'usuarios');
                    errorJson('Demasiados intentos. Espera ' . max(1, (int)ceil($restan / 60)) .
                              ' minuto(s) e inténtalo otra vez.', 429);
                }
            }
            if (!verificarCodigo2fa($pdo, $cfg, (int)$pendiente['id'], $codigo)) {
                $stmt = $pdo->prepare(
                    'INSERT INTO intentos_login (clave_hash, correo, ip) VALUES (?, ?, ?)'
                );
                $stmt->execute([$claveIntento, $pendiente['correo'], $ip]);
                $_SESSION['pendiente_2fa']['intentos'] = (int)$pendiente['intentos'] + 1;
                auditar($pdo, (int)$pendiente['id'], 'login_2fa_fallido', 'usuarios');
                if ($_SESSION['pendiente_2fa']['intentos'] >= 5) {
                    unset($_SESSION['pendiente_2fa']);
                    errorJson('Demasiados códigos incorrectos. Inicia sesión otra vez.', 429);
                }
                errorJson('Código incorrecto. Revisa tu app autenticadora e inténtalo otra vez.', 401);
            }
            $stmt = $pdo->prepare('DELETE FROM intentos_login WHERE clave_hash IN (?, ?)');
            $stmt->execute([$claveIntento, (string)($pendiente['claveIntento'] ?? '')]);
            // abrirSesionUsuario regenera el id y renueva el CSRF.
            abrirSesionUsuario(['id' => (int)$pendiente['id'], 'nombre' => $pendiente['nombre'],
                                'correo' => $pendiente['correo'], 'rol' => $pendiente['rol']]);
            auditar($pdo, (int)$pendiente['id'], 'login_2fa', 'usuarios');
            responder(['ok' => true, 'usuario' => $_SESSION['usuario'], 'csrf' => $_SESSION['csrf']]);
        }

        case '2fa_estado': {
            $u = exigirAdmin();
            asegurarSeguridad($pdo);
            $fila = fila2fa($pdo, (int)$u['id']);
            $restantes = 0;
            if ($fila && (int)$fila['activo']) {
                $stmt = $pdo->prepare(
                    'SELECT COUNT(*) FROM codigos_respaldo_2fa WHERE usuario_id = ? AND usado_en IS NULL'
                );
                $stmt->execute([(int)$u['id']]);
                $restantes = (int)$stmt->fetchColumn();
            }
            responder(['ok' => true, 'activo' => (bool)($fila && (int)$fila['activo']),
                       'codigosRestantes' => $restantes]);
        }

        case '2fa_iniciar': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            $u = exigirAdmin();
            exigirCsrf();
            asegurarSeguridad($pdo);
            $in = cuerpoJson();
            // Confirmar contraseña para activar: una sesión abierta no basta.
            $stmt = $pdo->prepare('SELECT clave_hash FROM usuarios WHERE id = ? AND activo = 1');
            $stmt->execute([(int)$u['id']]);
            $hash = $stmt->fetchColumn();
            if ($hash === false || !password_verify((string)($in['clave'] ?? ''), (string)$hash)) {
                errorJson('Contraseña incorrecta.', 401);
            }
            $fila = fila2fa($pdo, (int)$u['id']);
            if ($fila && (int)$fila['activo']) {
                errorJson('La verificación en 2 pasos ya está activa. Desactívala primero si quieres cambiarla.', 409);
            }
            $secreto = random_bytes(20);
            iniciarSesion();
            $_SESSION['alta_2fa'] = ['secreto' => cifrarSecreto2fa($cfg, $secreto), 'expira' => time() + 600];
            $clave32 = base32Codificar($secreto);
            $etiqueta = rawurlencode('Facturación Esteban:' . $u['correo']);
            responder(['ok' => true, 'clave' => $clave32,
                       'url' => 'otpauth://totp/' . $etiqueta .
                                '?secret=' . $clave32 .
                                '&issuer=' . rawurlencode('Facturación Esteban') .
                                '&algorithm=SHA1&digits=6&period=30']);
        }

        case '2fa_confirmar': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            $u = exigirAdmin();
            exigirCsrf();
            asegurarSeguridad($pdo);
            iniciarSesion();
            $alta = $_SESSION['alta_2fa'] ?? null;
            if (!is_array($alta) || time() > (int)($alta['expira'] ?? 0)) {
                unset($_SESSION['alta_2fa']);
                errorJson('El alta venció. Empieza otra vez.', 401);
            }
            $in = cuerpoJson();
            $secreto = descifrarSecreto2fa($cfg, (string)$alta['secreto']);
            $paso = $secreto !== false
                ? totpVerificar($secreto, (string)($in['codigo'] ?? ''), 0) : null;
            if ($paso === null) {
                errorJson('Código incorrecto. Revisa que la hora de tu teléfono esté en automático.', 401);
            }
            $stmt = $pdo->prepare(
                'INSERT INTO usuarios_2fa (usuario_id, secreto_cifrado, activo, ultimo_paso)
                 VALUES (?, ?, 1, ?)
                 ON DUPLICATE KEY UPDATE secreto_cifrado = VALUES(secreto_cifrado),
                     activo = 1, ultimo_paso = VALUES(ultimo_paso)'
            );
            $stmt->execute([(int)$u['id'], cifrarSecreto2fa($cfg, $secreto), $paso]);
            unset($_SESSION['alta_2fa']);
            $codigos = generarCodigosRespaldo($pdo, (int)$u['id']);
            auditar($pdo, (int)$u['id'], '2fa_activar', 'usuarios');
            responder(['ok' => true, 'activo' => true, 'codigosRespaldo' => $codigos]);
        }

        case '2fa_desactivar': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            $u = exigirAdmin();
            exigirCsrf();
            asegurarSeguridad($pdo);
            $in = cuerpoJson();
            $stmt = $pdo->prepare('SELECT clave_hash FROM usuarios WHERE id = ? AND activo = 1');
            $stmt->execute([(int)$u['id']]);
            $hash = $stmt->fetchColumn();
            if ($hash === false || !password_verify((string)($in['clave'] ?? ''), (string)$hash)) {
                errorJson('Contraseña incorrecta.', 401);
            }
            if (!verificarCodigo2fa($pdo, $cfg, (int)$u['id'], (string)($in['codigo'] ?? ''))) {
                errorJson('Código incorrecto. Para desactivar se necesita un código válido.', 401);
            }
            $stmt = $pdo->prepare('DELETE FROM usuarios_2fa WHERE usuario_id = ?');
            $stmt->execute([(int)$u['id']]);
            $stmt = $pdo->prepare('DELETE FROM codigos_respaldo_2fa WHERE usuario_id = ?');
            $stmt->execute([(int)$u['id']]);
            auditar($pdo, (int)$u['id'], '2fa_desactivar', 'usuarios');
            responder(['ok' => true, 'activo' => false]);
        }

        case '2fa_codigos_nuevos': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            $u = exigirAdmin();
            exigirCsrf();
            asegurarSeguridad($pdo);
            $in = cuerpoJson();
            $fila = fila2fa($pdo, (int)$u['id']);
            if (!$fila || !(int)$fila['activo']) {
                errorJson('La verificación en 2 pasos no está activa.', 409);
            }
            if (!verificarCodigo2fa($pdo, $cfg, (int)$u['id'], (string)($in['codigo'] ?? ''))) {
                errorJson('Código incorrecto.', 401);
            }
            $codigos = generarCodigosRespaldo($pdo, (int)$u['id']);
            auditar($pdo, (int)$u['id'], '2fa_codigos_nuevos', 'usuarios');
            responder(['ok' => true, 'codigosRespaldo' => $codigos]);
        }

        case '2fa_restablecer_admin': {
            // Rescate: un administrador quita el 2 pasos de OTRO usuario
            // que perdió su teléfono. Nunca el propio sin código.
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            $u = exigirAdmin();
            exigirCsrf();
            asegurarSeguridad($pdo);
            $in = cuerpoJson();
            $id = (int)($in['id'] ?? 0);
            if ($id === (int)$u['id']) {
                errorJson('Tu propio 2 pasos se desactiva en Ajustes con tu código.', 422);
            }
            $stmt = $pdo->prepare('SELECT correo FROM usuarios WHERE id = ?');
            $stmt->execute([$id]);
            $correo = $stmt->fetchColumn();
            if ($correo === false) errorJson('Usuario no encontrado.', 404);
            $stmt = $pdo->prepare('DELETE FROM usuarios_2fa WHERE usuario_id = ?');
            $stmt->execute([$id]);
            $stmt = $pdo->prepare('DELETE FROM codigos_respaldo_2fa WHERE usuario_id = ?');
            $stmt->execute([$id]);
            auditar($pdo, (int)$u['id'], '2fa_restablecer_admin', 'usuarios', ['correo' => $correo]);
            responder(['ok' => true]);
        }

        case 'datos': {
            $u = exigirSesion();
            if (!tablasListas($pdo)) instalar($pdo);
            if ($_SERVER['REQUEST_METHOD'] === 'GET') {
                // Migración automática verificada la primera vez; si falla,
                // se sigue leyendo el estado histórico sin perder nada.
                migrarNormalizadoSiFalta($pdo, (int)$u['id']);
                [$estado, $version] = estadoActualServidor($pdo);
                if (is_array($estado) && !esAdmin($u)) $estado = ocultarCostos($estado);
                responder(['ok' => true, 'datos' => $estado, 'version' => $version]);
            }
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                exigirCsrf();
                $in = cuerpoJson();
                if (!isset($in['datos']) || !is_array($in['datos'])) errorJson('Faltan los datos.');
                $in['datos'] = quitarSecretosEstado($in['datos']);
                validarDatos($in['datos']);
                validarTamanos($in['datos']);
                migrarNormalizadoSiFalta($pdo, (int)$u['id']);
                $nueva = guardarEstadoTransaccional(
                    $pdo, $in['datos'], (int)($in['version'] ?? -1), $u, 'guardar');
                responder(['ok' => true, 'version' => $nueva]);
            }
            errorJson('Método no permitido.', 405);
        }

        case 'entidades_guardar': {
            // Guardado por entidad: el frontend manda solo lo que cambió
            // (ventas, facturas, catálogos, caja...). Se aplica sobre el
            // estado del servidor con permisos por rol y se persiste en
            // transacción a las tablas normalizadas.
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            $u = exigirSesion();
            exigirCsrf();
            $in = cuerpoJson();
            $ops = $in['ops'] ?? null;
            if (!is_array($ops) || count($ops) > 500) errorJson('Cambios no válidos.', 413);
            migrarNormalizadoSiFalta($pdo, (int)$u['id']);
            [$estado, $version] = estadoActualServidor($pdo);
            if (!is_array($estado)) errorJson('Aún no hay datos cargados.', 409);
            if ((int)($in['version'] ?? -1) !== $version) {
                errorJson('Otra pantalla guardó cambios. Se recargarán los datos más recientes.', 409);
            }
            $mapa = mapaColecciones();
            foreach ($ops as $op) {
                if (!is_array($op)) errorJson('Cambio no válido.');
                $entidad = (string)($op['entidad'] ?? '');
                if ($entidad === '_config') {
                    if (!isset($op['item']) || !is_array($op['item'])) {
                        errorJson('Configuración no válida.');
                    }
                    foreach ($op['item'] as $clave => $valor) {
                        if (!isset($mapa[$clave])) $estado[$clave] = $valor;
                    }
                    continue;
                }
                if (!isset($mapa[$entidad])) errorJson('Entidad no válida.');
                $id = (string)($op['id'] ?? '');
                if ($id === '' || strlen($id) > 80) errorJson('Registro no válido.');
                $lista = is_array($estado[$entidad] ?? null) ? $estado[$entidad] : [];
                $indice = null;
                foreach ($lista as $i => $item) {
                    if (is_array($item) && (string)($item['id'] ?? '') === $id) {
                        $indice = $i; break;
                    }
                }
                if (($op['item'] ?? null) === null) {
                    if ($indice !== null) array_splice($lista, $indice, 1);
                } else {
                    if (!is_array($op['item'])
                        || (string)($op['item']['id'] ?? '') !== $id) {
                        errorJson('Registro no válido.');
                    }
                    $item = quitarSecretosEstado($op['item']);
                    // Idempotencia: misma clave, otro id = ya se creó; no duplicar.
                    if (in_array($entidad, ['ventas', 'facturas'], true)
                        && !empty($item['idempotencyKey'])) {
                        foreach ($lista as $existente) {
                            if (is_array($existente)
                                && ($existente['idempotencyKey'] ?? '') === $item['idempotencyKey']
                                && (string)($existente['id'] ?? '') !== $id) {
                                errorJson('Esa operación ya se guardó. Se recargarán los datos.', 409);
                            }
                        }
                    }
                    if ($indice === null) $lista[] = $item;
                    else $lista[$indice] = $item;
                }
                $estado[$entidad] = array_values($lista);
            }
            $estado = quitarSecretosEstado($estado);
            validarDatos($estado);
            validarTamanos($estado);
            $nueva = guardarEstadoTransaccional($pdo, $estado, $version, $u,
                                                'guardar_entidades');
            responder(['ok' => true, 'version' => $nueva, 'ops' => count($ops)]);
        }

        case 'venta_crear':
        case 'factura_crear':
        case 'abono_crear': {
            // Operaciones atómicas con idempotencia: doble toque o reintento
            // con la misma clave devuelve lo ya creado, sin duplicar.
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            $u = exigirSesion();
            exigirCsrf();
            $in = cuerpoJson();
            $coleccion = $accion === 'venta_crear' ? 'ventas'
                : ($accion === 'factura_crear' ? 'facturas' : 'abonos');
            $item = $in['item'] ?? null;
            if (!is_array($item)) errorJson('Falta el registro.');
            $claveIdem = (string)($in['idempotencyKey']
                ?? ($item['idempotencyKey'] ?? ''));
            migrarNormalizadoSiFalta($pdo, (int)$u['id']);
            [$estado, $version] = estadoActualServidor($pdo);
            if (!is_array($estado)) errorJson('Aún no hay datos cargados.', 409);
            if ($claveIdem !== '') {
                foreach (($estado[$coleccion] ?? []) as $existente) {
                    if (is_array($existente)
                        && ($existente['idempotencyKey'] ?? '') === $claveIdem) {
                        responder(['ok' => true, 'yaExistia' => true,
                                   'item' => $existente, 'version' => $version]);
                    }
                }
                $item['idempotencyKey'] = $claveIdem;
            }
            if (empty($item['id'])) $item['id'] = bin2hex(random_bytes(8));
            // Folio generado en servidor si no viene (serie por sucursal).
            $contadores = ['ventas' => ['folioVenta', 'V-'],
                           'facturas' => ['folioFactura', 'F-']];
            if (isset($contadores[$coleccion]) && empty($item['folio'])) {
                [$claveContador, $prefijo] = $contadores[$coleccion];
                $siguiente = max(1, (int)num($estado[$claveContador] ?? 1));
                $item['folio'] = $prefijo . str_pad((string)$siguiente, 4, '0', STR_PAD_LEFT);
                $estado[$claveContador] = $siguiente + 1;
            }
            if ($coleccion === 'ventas') {
                if (empty($item['items']) || !is_array($item['items'])) {
                    errorJson('La venta no tiene productos.');
                }
                if (num($item['total'] ?? 0) < 0) errorJson('Total no válido.');
                // Descuento de stock atómico dentro de la misma transacción.
                foreach ($item['items'] as $linea) {
                    if (!is_array($linea)) continue;
                    foreach ($estado['productos'] as $pi => $p) {
                        if ((string)($p['id'] ?? '') !== (string)($linea['productoId'] ?? '')) continue;
                        if (($p['tipo'] ?? '') !== 'producto'
                            || !isset($p['stock']) || $p['stock'] === null) break;
                        $sucId = (string)($item['sucursalId'] ?? '');
                        $cantidad = num($linea['cantidad'] ?? 0);
                        if ($sucId !== '' && isset($p['stockSucursales'][$sucId])) {
                            $p['stockSucursales'][$sucId] = max(0,
                                num($p['stockSucursales'][$sucId]) - $cantidad);
                            $p['stock'] = array_sum(array_map('floatval',
                                $p['stockSucursales']));
                        } else {
                            $p['stock'] = max(0, num($p['stock']) - $cantidad);
                        }
                        $estado['productos'][$pi] = $p;
                        break;
                    }
                }
            }
            if ($coleccion === 'abonos' && num($item['monto'] ?? 0) <= 0) {
                errorJson('El abono debe ser mayor a cero.');
            }
            $estado[$coleccion][] = quitarSecretosEstado($item);
            validarDatos($estado);
            $nueva = guardarEstadoTransaccional($pdo, $estado, $version, $u,
                                                $accion);
            responder(['ok' => true, 'item' => $item, 'version' => $nueva]);
        }

        case 'venta_cancelar': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            $u = exigirAdmin();
            exigirCsrf();
            $in = cuerpoJson();
            $id = (string)($in['id'] ?? '');
            migrarNormalizadoSiFalta($pdo, (int)$u['id']);
            [$estado, $version] = estadoActualServidor($pdo);
            if (!is_array($estado)) errorJson('Aún no hay datos cargados.', 409);
            $encontrada = false;
            foreach ($estado['ventas'] as $i => $v) {
                if ((string)($v['id'] ?? '') !== $id) continue;
                if (($v['estado'] ?? '') === 'cancelada') {
                    responder(['ok' => true, 'yaExistia' => true, 'version' => $version]);
                }
                // Reversa de stock en la misma transacción.
                foreach (($v['items'] ?? []) as $linea) {
                    if (!is_array($linea)) continue;
                    foreach ($estado['productos'] as $pi => $p) {
                        if ((string)($p['id'] ?? '') !== (string)($linea['productoId'] ?? '')) continue;
                        if (($p['tipo'] ?? '') !== 'producto'
                            || !isset($p['stock']) || $p['stock'] === null) break;
                        $sucId = (string)($v['sucursalId'] ?? '');
                        $cantidad = num($linea['cantidad'] ?? 0);
                        if ($sucId !== '' && isset($p['stockSucursales'][$sucId])) {
                            $p['stockSucursales'][$sucId] =
                                num($p['stockSucursales'][$sucId]) + $cantidad;
                            $p['stock'] = array_sum(array_map('floatval',
                                $p['stockSucursales']));
                        } else {
                            $p['stock'] = num($p['stock']) + $cantidad;
                        }
                        $estado['productos'][$pi] = $p;
                        break;
                    }
                }
                $v['estado'] = 'cancelada';
                $v['motivoCancelacion'] = txt($in['motivo'] ?? null, 120);
                $estado['ventas'][$i] = $v;
                $encontrada = true;
                break;
            }
            if (!$encontrada) errorJson('Venta no encontrada.', 404);
            $nueva = guardarEstadoTransaccional($pdo, $estado, $version, $u,
                                                'venta_cancelar');
            responder(['ok' => true, 'version' => $nueva]);
        }

        case 'entidad': {
            // Lectura por entidad desde las tablas normalizadas.
            $u = exigirSesion();
            $nombre = (string)($_GET['nombre'] ?? '');
            $permitidas = array_merge(array_keys(mapaColecciones()),
                                      ['categorias', 'marcas']);
            if (!in_array($nombre, $permitidas, true)) errorJson('Entidad no válida.');
            migrarNormalizadoSiFalta($pdo, (int)$u['id']);
            [$estado, $version] = estadoActualServidor($pdo);
            if (is_array($estado) && !esAdmin($u)) $estado = ocultarCostos($estado);
            responder(['ok' => true, 'entidad' => $nombre,
                       'items' => $estado[$nombre] ?? [],
                       'version' => $version]);
        }

        case 'facturama_estado': {
            exigirSesion();
            exigirCsrf();
            $f = facturamaConfig($cfg);
            responder(['ok' => true,
                       'configurado' => $f['usuario'] !== '' && $f['password'] !== '',
                       'modo' => $f['modo']]);
        }

        case 'facturama_registrar_csd': {
            // Registra el CSD del emisor en el multiemisor. Archivos y clave
            // solo viajan a Facturama: nunca se guardan en el servidor.
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            $u = exigirAdmin();
            exigirCsrf();
            $f = facturamaExigirConfig($cfg);
            $in = cuerpoJson();
            $rfc = strtoupper(trim((string)($in['rfc'] ?? '')));
            $cer = (string)($in['cerBase64'] ?? '');
            $key = (string)($in['keyBase64'] ?? '');
            $clave = (string)($in['clave'] ?? '');
            if (strlen($rfc) < 12 || $cer === '' || $key === '' || $clave === '') {
                errorJson('Falta el RFC, el archivo .cer, el .key o la clave de los sellos.', 422);
            }
            if (strlen($cer) > 20000 || strlen($key) > 20000) {
                errorJson('Esos archivos no parecen sellos .cer/.key.', 422);
            }
            $cuerpo = ['Rfc' => $rfc, 'Certificate' => $cer,
                       'PrivateKey' => $key, 'PrivateKeyPassword' => $clave];
            [$http, $json] = facturamaLlamar($f, 'POST', '/api-lite/csds', $cuerpo);
            if ($http < 200 || $http >= 300) {
                // Si ya existía, se actualiza.
                [$http2, $json2] = facturamaLlamar($f, 'PUT',
                    '/api-lite/csds/' . rawurlencode($rfc), $cuerpo);
                if ($http2 >= 200 && $http2 < 300) { $http = $http2; $json = $json2; }
            }
            if ($http < 200 || $http >= 300) {
                errorJson(facturamaErrorClaro($json, $http, $f['modo']), 502);
            }
            auditar($pdo, (int)$u['id'], 'facturama_registrar_csd', 'ajustes', [
                'rfc' => $rfc, 'modo' => $f['modo'],
            ]);
            responder(['ok' => true, 'rfc' => $rfc, 'modo' => $f['modo']]);
        }

        case 'facturama_timbrar': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            $u = exigirSesion();
            exigirCsrf();
            $f = facturamaExigirConfig($cfg);
            $in = cuerpoJson();
            if ($f['modo'] === 'produccion') {
                if (!esAdmin($u)) errorJson('Solo un administrador puede timbrar de verdad.', 403);
                if (empty($in['confirmacionProduccion'])) {
                    errorJson('Timbrar de verdad tiene validez fiscal: confírmalo explícitamente.', 422);
                }
            }
            $factura = is_array($in['factura'] ?? null) ? $in['factura'] : [];
            $emisor = is_array($in['emisor'] ?? null) ? $in['emisor'] : [];
            if (!empty($factura['facturamaId'])) {
                errorJson('Esta factura ya está timbrada. No se duplica.', 409);
            }
            [$payload, $errores, $avisos] = armarPayloadFacturama($factura, $emisor, $f['modo']);
            if ($payload === null) {
                errorJson('Falta ' . implode(', ', $errores) . '.', 422);
            }
            [$http, $json] = facturamaLlamar($f, 'POST', '/api-lite/4/cfdis', $payload);
            $uuid = $json['Complement']['TaxStamp']['Uuid']
                 ?? $json['TaxStamp']['Uuid'] ?? null;
            $id = $json['Id'] ?? null;
            if ($http < 200 || $http >= 300 || !$id || !$uuid) {
                errorJson(facturamaErrorClaro($json, $http, $f['modo']), 502);
            }
            auditar($pdo, (int)$u['id'], 'facturama_timbrar', 'facturas', [
                'folio' => (string)($factura['folio'] ?? ''),
                'modo' => $f['modo'], 'uuid' => $uuid,
            ]);
            responder(['ok' => true, 'facturamaId' => $id, 'uuid' => $uuid,
                       'modo' => $f['modo'],
                       'estadoTimbrado' => $f['modo'] === 'sandbox' ? 'timbrada-sandbox' : 'timbrada',
                       'avisos' => $avisos]);
        }

        case 'facturama_cancelar': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            $u = exigirAdmin();
            exigirCsrf();
            $f = facturamaExigirConfig($cfg);
            $in = cuerpoJson();
            $id = trim((string)($in['facturamaId'] ?? ''));
            if ($id === '') errorJson('Esta factura aún no está timbrada.');
            $motivo = (string)($in['motivo'] ?? '02');
            if (!in_array($motivo, ['01', '02', '03', '04'], true)) $motivo = '02';
            $ruta = '/api-lite/cfdis/' . rawurlencode($id) . '?motive=' . $motivo;
            $sustituto = trim((string)($in['uuidSustituto'] ?? ''));
            if ($motivo === '01' && $sustituto !== '') {
                $ruta .= '&uuidReplacement=' . rawurlencode($sustituto);
            }
            [$http, $json] = facturamaLlamar($f, 'DELETE', $ruta);
            if ($http < 200 || $http >= 300) {
                errorJson(facturamaErrorClaro($json, $http, $f['modo']), 502);
            }
            auditar($pdo, (int)$u['id'], 'facturama_cancelar', 'facturas', [
                'modo' => $f['modo'], 'facturamaId' => $id,
                'status' => $json['Status'] ?? null,
            ]);
            responder(['ok' => true, 'modo' => $f['modo'],
                       'status' => $json['Status'] ?? 'canceled',
                       'message' => $json['Message'] ?? '']);
        }

        case 'facturama_descargar': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            exigirSesion();
            exigirCsrf();
            $f = facturamaExigirConfig($cfg);
            $in = cuerpoJson();
            $id = trim((string)($in['facturamaId'] ?? ''));
            $formato = strtolower(trim((string)($in['formato'] ?? 'xml')));
            if ($id === '') errorJson('Esta factura aún no está timbrada.');
            if (!in_array($formato, ['xml', 'pdf'], true)) errorJson('Formato no válido: usa xml o pdf.');
            // Ruta multiemisor v4; respaldo: ruta clásica issuedLite.
            [$http, $json, $crudo] = facturamaLlamar(
                $f, 'GET', '/api-lite/4/cfdis/' . $formato . '/' . rawurlencode($id));
            if ($http === 404) {
                [$http, $json, $crudo] = facturamaLlamar(
                    $f, 'GET', '/cfdi/' . $formato . '/issuedLite/' . rawurlencode($id));
            }
            if ($http < 200 || $http >= 300) {
                errorJson(facturamaErrorClaro($json, $http, $f['modo']), 502);
            }
            $contenido = null;
            if ($json && !empty($json['Content']) && is_string($json['Content'])) {
                $contenido = $json['Content']; // ya viene en base64
            } elseif ($crudo !== '') {
                $contenido = base64_encode($crudo);
            }
            if ($contenido === null) {
                errorJson('No se pudo descargar el archivo ' . strtoupper($formato) . '.', 502);
            }
            responder(['ok' => true, 'formato' => $formato,
                       'contentType' => $formato === 'pdf' ? 'application/pdf' : 'text/xml',
                       'contenidoBase64' => $contenido]);
        }

        case 'usuarios_listar': {
            exigirAdmin();
            asegurarSeguridad($pdo);
            $stmt = $pdo->prepare(
                'SELECT u.id, u.nombre, u.correo, u.rol, u.activo, u.creado_en,
                        (SELECT COUNT(*) FROM usuarios_2fa t
                         WHERE t.usuario_id = u.id AND t.activo = 1) AS tiene_2fa
                 FROM usuarios u ORDER BY u.id'
            );
            $stmt->execute();
            $lista = array_map(function ($x) {
                $x['id'] = (int)$x['id']; $x['activo'] = (int)$x['activo'];
                $x['tiene2fa'] = (int)($x['tiene_2fa'] ?? 0) > 0; unset($x['tiene_2fa']);
                $x['rol'] = rolNormalizado($x['rol']);
                return $x;
            }, $stmt->fetchAll());
            responder(['ok' => true, 'usuarios' => $lista]);
        }

        case 'usuario_crear': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            $u = exigirAdmin();
            exigirCsrf();
            asegurarSeguridad($pdo);
            $in = cuerpoJson();
            $nombre = trim((string)($in['nombre'] ?? ''));
            $correo = strtolower(trim((string)($in['correo'] ?? '')));
            $clave = (string)($in['clave'] ?? '');
            $rol = (($in['rol'] ?? 'cajero') === 'admin') ? 'admin' : 'cajero';
            if ($nombre === '' || strlen($nombre) > 120 || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                errorJson('Escribe el nombre y un correo válido.');
            }
            validarClaveNueva($clave);
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE correo = ?');
            $stmt->execute([$correo]);
            if ((int)$stmt->fetchColumn() > 0) errorJson('Ese correo ya tiene usuario.', 409);
            $stmt = $pdo->prepare(
                'INSERT INTO usuarios (nombre, correo, clave_hash, rol) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$nombre, $correo, password_hash($clave, PASSWORD_DEFAULT), $rol]);
            auditar($pdo, (int)$u['id'], 'usuario_crear', 'usuarios',
                    ['correo' => $correo, 'rol' => $rol]);
            responder(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
        }

        case 'usuario_actualizar': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            $u = exigirAdmin();
            exigirCsrf();
            asegurarSeguridad($pdo);
            $in = cuerpoJson();
            $id = (int)($in['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT id, nombre, correo, rol, activo FROM usuarios WHERE id = ?');
            $stmt->execute([$id]);
            $objetivo = $stmt->fetch();
            if (!$objetivo) errorJson('Usuario no encontrado.', 404);
            $rol = (($in['rol'] ?? $objetivo['rol']) === 'admin') ? 'admin' : 'cajero';
            $activo = !empty($in['activo']) ? 1 : 0;
            if ($id === (int)$u['id'] && ($rol !== 'admin' || !$activo)) {
                errorJson('No puedes quitarte tu propio acceso de administrador.', 422);
            }
            if (rolNormalizado($objetivo['rol']) === 'admin' && ($rol !== 'admin' || !$activo)) {
                $stmt = $pdo->prepare(
                    "SELECT COUNT(*) FROM usuarios WHERE rol = 'admin' AND activo = 1 AND id <> ?"
                );
                $stmt->execute([$id]);
                if ((int)$stmt->fetchColumn() === 0) {
                    errorJson('Debe quedar al menos un administrador activo.', 422);
                }
            }
            $stmt = $pdo->prepare('UPDATE usuarios SET rol = ?, activo = ? WHERE id = ?');
            $stmt->execute([$rol, $activo, $id]);
            auditar($pdo, (int)$u['id'], 'usuario_actualizar', 'usuarios',
                    ['correo' => $objetivo['correo'], 'rol' => $rol, 'activo' => $activo]);
            responder(['ok' => true]);
        }

        case 'usuario_clave': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            $u = exigirAdmin();
            exigirCsrf();
            $in = cuerpoJson();
            $id = (int)($in['id'] ?? 0);
            $clave = (string)($in['clave'] ?? '');
            validarClaveNueva($clave);
            $stmt = $pdo->prepare('SELECT correo FROM usuarios WHERE id = ?');
            $stmt->execute([$id]);
            $correo = $stmt->fetchColumn();
            if ($correo === false) errorJson('Usuario no encontrado.', 404);
            $stmt = $pdo->prepare('UPDATE usuarios SET clave_hash = ? WHERE id = ?');
            $stmt->execute([password_hash($clave, PASSWORD_DEFAULT), $id]);
            auditar($pdo, (int)$u['id'], 'usuario_clave', 'usuarios', ['correo' => $correo]);
            responder(['ok' => true]);
        }

        case 'respaldo_descargar': {
            $u = exigirAdmin();
            exigirCsrf();
            $stmt = $pdo->prepare('SELECT datos, version FROM estado_app WHERE id = 1');
            $stmt->execute();
            $fila = $stmt->fetch();
            auditar($pdo, (int)$u['id'], 'respaldo_descargar', 'estado_app');
            responder(['ok' => true,
                       'fecha' => date('c'),
                       'version' => $fila ? (int)$fila['version'] : 0,
                       'datos' => $fila && $fila['datos'] !== null
                           ? json_decode($fila['datos'], true) : null]);
        }

        case 'respaldos_listar': {
            exigirAdmin();
            asegurarSeguridad($pdo);
            $stmt = $pdo->prepare(
                'SELECT r.id, r.version, r.motivo, r.creado_en, u.nombre AS creado_por_nombre
                 FROM respaldos_estado r LEFT JOIN usuarios u ON u.id = r.creado_por
                 ORDER BY r.id DESC LIMIT 20'
            );
            $stmt->execute();
            responder(['ok' => true, 'respaldos' => $stmt->fetchAll()]);
        }

        case 'respaldo_restaurar': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            $u = exigirAdmin();
            exigirCsrf();
            asegurarSeguridad($pdo);
            $in = cuerpoJson();
            if (empty($in['confirmacion'])) {
                errorJson('Confirma la restauración: reemplaza los datos actuales.', 422);
            }
            $id = (int)($in['id'] ?? 0);
            if (migracionRobustaActiva($pdo)) asegurarTablasRobustas($pdo);
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT datos, version FROM estado_app WHERE id = 1 FOR UPDATE');
            $stmt->execute();
            $actual = $stmt->fetch();
            $stmt = $pdo->prepare('SELECT datos, version FROM respaldos_estado WHERE id = ?');
            $stmt->execute([$id]);
            $respaldo = $stmt->fetch();
            if (!$respaldo) { $pdo->rollBack(); errorJson('Respaldo no encontrado.', 404); }
            guardarRespaldo($pdo, $actual['datos'] ?? null, (int)($actual['version'] ?? 0),
                            'antes_de_restaurar', (int)$u['id']);
            $nueva = (int)($actual['version'] ?? 0) + 1;
            $stmt = $pdo->prepare(
                'UPDATE estado_app SET datos = ?, version = ?, actualizado_por = ? WHERE id = 1'
            );
            $stmt->execute([$respaldo['datos'], $nueva, (int)$u['id']]);
            if (migracionRobustaActiva($pdo)) {
                $restaurado = json_decode((string)$respaldo['datos'], true);
                if (is_array($restaurado)) sincronizarNormalizado($pdo, $restaurado);
            }
            $pdo->commit();
            auditar($pdo, (int)$u['id'], 'respaldo_restaurar', 'estado_app',
                    ['respaldoId' => $id, 'version' => $nueva]);
            responder(['ok' => true, 'version' => $nueva]);
        }

        case 'auditoria_listar': {
            exigirAdmin();
            $stmt = $pdo->prepare(
                'SELECT a.id, a.accion, a.entidad, a.detalle, a.creado_en, u.nombre AS usuario_nombre
                 FROM auditoria a LEFT JOIN usuarios u ON u.id = a.usuario_id
                 ORDER BY a.id DESC LIMIT 100'
            );
            $stmt->execute();
            responder(['ok' => true, 'auditoria' => $stmt->fetchAll()]);
        }

        case 'borrar_todo': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            $u = exigirAdmin();
            exigirCsrf();
            asegurarSeguridad($pdo);
            $in = cuerpoJson();
            if (($in['confirmacion'] ?? '') !== 'BORRAR') {
                errorJson('Escribe BORRAR para confirmar.', 422);
            }
            $vacio = [
                'clientes' => [], 'productos' => [], 'cuentas' => [],
                'ventas' => [], 'facturas' => [], 'abonos' => [],
                'sucursales' => [], 'cotizaciones' => [], 'devoluciones' => [],
                'cortes' => [], 'movimientosCaja' => [], 'kardex' => [],
                'apartados' => [], 'vendedores' => [], 'categorias' => [], 'marcas' => [],
                'folioVenta' => 1, 'folioFactura' => 1,
                'folioCotizacion' => 1, 'folioDevolucion' => 1,
                'folioApartado' => 1, 'folioCorte' => 1,
                'negocio' => ['nombre' => '', 'logo' => '🧾',
                              'mensajeTicket' => '¡Gracias por tu compra!',
                              'telefono' => '', 'redes' => '', 'anchoTicket' => 80],
                'sucursalActualId' => null,
                'emisor' => ['razonSocial' => 'ESTEBAN', 'rfc' => '',
                             'regimen' => '616', 'cp' => ''],
            ];
            if (migracionRobustaActiva($pdo)) asegurarTablasRobustas($pdo);
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT datos, version FROM estado_app WHERE id = 1 FOR UPDATE');
            $stmt->execute();
            $actual = $stmt->fetch();
            // Respaldo previo: se puede restaurar desde Ajustes → Respaldos.
            guardarRespaldo($pdo, $actual['datos'] ?? null,
                            (int)($actual['version'] ?? 0), 'antes_de_borrar_todo', (int)$u['id']);
            $nueva = (int)($actual['version'] ?? 0) + 1;
            $stmt = $pdo->prepare(
                'UPDATE estado_app SET datos = ?, version = ?, actualizado_por = ? WHERE id = 1'
            );
            // Los usuarios NO se tocan: el administrador conserva su acceso.
            $stmt->execute([json_encode($vacio, JSON_UNESCAPED_UNICODE), $nueva, (int)$u['id']]);
            if (migracionRobustaActiva($pdo)) {
                sincronizarNormalizado($pdo, $vacio);
                $pdo->exec('DELETE FROM idempotencia');
            }
            $pdo->commit();
            auditar($pdo, (int)$u['id'], 'borrar_todo', 'estado_app', ['version' => $nueva]);
            responder(['ok' => true, 'version' => $nueva, 'datos' => $vacio]);
        }

        default:
            errorJson('Acción no válida.', 404);
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    // Nunca filtrar SQL ni credenciales al navegador.
    errorJson('Error de base de datos. Inténtalo otra vez.', 500);
}
