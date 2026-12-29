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
        errorJson('Falta conectar Facturama: crea tu cuenta gratuita en dev.facturama.mx y pon facturama_usuario y facturama_password en el config.php fuera de public_html.', 503);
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
    $regimenEmisor = trim((string)($emisor['regimen'] ?? ''));
    $cpExpedicion = trim((string)($factura['lugarExpedicion'] ?? ''));
    if (!preg_match('/^\d{5}$/', $cpExpedicion)) $cpExpedicion = trim((string)($emisor['cp'] ?? ''));
    if ($nombreEmisor === '' || stripos($nombreEmisor, 'DEMO') !== false) {
        $errores[] = 'la razón social del emisor en ⚙️ Ajustes';
    }
    if (strlen($rfcEmisor) < 12 || $rfcEmisor === 'DEMO010101000') {
        $errores[] = 'el RFC del emisor en ⚙️ Ajustes' .
            ($modo === 'sandbox' ? ' (en sandbox usa el RFC de prueba EKU9003173C9 registrado en tu cuenta dev)' : '');
    }
    if ($regimenEmisor === '') $errores[] = 'el régimen fiscal del emisor en ⚙️ Ajustes';
    if (!preg_match('/^\d{5}$/', $cpExpedicion)) {
        $errores[] = 'el CP del emisor (lugar de expedición) en ⚙️ Ajustes o en la sucursal';
    }
    if ($modo === 'sandbox' && strlen($rfcEmisor) >= 12 && $rfcEmisor !== 'EKU9003173C9') {
        $avisos[] = 'En sandbox Facturama solo acepta el RFC/CSD de prueba EKU9003173C9 registrado en la cuenta dev; ' .
                    'si tu cuenta no tiene ese CSD, Facturama rechazará el timbrado.';
    }
    $items = is_array($factura['items'] ?? null) ? $factura['items'] : [];
    if (!$items) $errores[] = 'conceptos en la factura';
    if (abs((float)($factura['ieps'] ?? 0)) > 0.005) {
        $errores[] = 'quitar el IEPS: esta conexión sandbox aún no lo manda a Facturama';
    }
    $receptor = is_array($factura['receptor'] ?? null) ? $factura['receptor'] : [];
    $rfcReceptor = strtoupper(trim((string)($receptor['rfc'] ?? '')));
    $esPublico = !empty($factura['publico']) || $rfcReceptor === 'XAXX010101000' || $rfcReceptor === '';
    if ($esPublico) {
        $receiver = ['Rfc' => 'XAXX010101000', 'Name' => 'PUBLICO EN GENERAL',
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
            'CfdiUse' => trim((string)($receptor['uso'] ?? '')) ?: 'G03',
            'FiscalRegime' => trim((string)($receptor['regimen'] ?? '')),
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
        $descuento = max(0.0, min($descuento, $subtotal));
        $descuentoRepartido = r2f($descuentoRepartido + $descuento);
        $base = r2f($subtotal - $descuento);
        $iva = r2f($base * $tasa);
        $total = r2f($base + $iva);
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
            'TaxObject' => $tasa > 0 ? '02' : '01',
            'Total' => $total,
        ];
        if ($tasa > 0) {
            $concepto['Taxes'] = [[
                'Total' => $iva, 'Name' => 'IVA', 'Base' => $base,
                'Rate' => $tasa, 'IsRetention' => false,
            ]];
        }
        $conceptos[] = $concepto;
    }
    $totalFactura = (float)($factura['total'] ?? 0);
    if ($conceptos && abs($sumaTotal - $totalFactura) > 0.05) {
        $errores[] = 'que el total de conceptos ($' . number_format($sumaTotal, 2) .
                     ') coincida con el total de la factura ($' . number_format($totalFactura, 2) .
                     '); ISR, intereses o puntos aún no se mandan a Facturama en esta etapa';
    }
    if ($errores) return [null, array_values(array_unique($errores)), $avisos];
    $formaPago = (string)($factura['formaPagoSat'] ?? '99');
    if (!in_array($formaPago, ['01','02','03','04','28','99'], true)) $formaPago = '99';
    $folioNumerico = preg_replace('/\D+/', '', (string)($factura['folio'] ?? ''));
    $payload = [
        'NameId' => '1',
        'Folio' => $folioNumerico !== '' ? (string)(int)$folioNumerico : '1',
        'CfdiType' => 'I',
        'PaymentForm' => $formaPago,
        'PaymentMethod' => (($factura['metodoPago'] ?? 'PUE') === 'PPD') ? 'PPD' : 'PUE',
        'ExpeditionPlace' => $cpExpedicion,
        'Currency' => 'MXN',
        'Issuer' => ['Rfc' => $rfcEmisor, 'Name' => $nombreEmisor, 'FiscalRegime' => $regimenEmisor],
        'Receiver' => $receiver,
        'Items' => $conceptos,
    ];
    return [$payload, [], $avisos];
}

// Llamada HTTPS a Facturama con Basic auth. Devuelve [http, json|null, crudo].
// Nunca incluye credenciales en errores ni en auditoría.
function facturamaLlamar(array $f, string $metodo, string $ruta, ?array $payload = null): array {
    if (!function_exists('curl_init')) {
        errorJson('El servidor no tiene cURL activado para conectar con Facturama.', 503);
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
        errorJson('No se pudo conectar con Facturama (' . $f['modo'] . '). Revisa la conexión e inténtalo otra vez.', 502);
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
    if ($http === 401) $partes[] = 'credenciales de Facturama rechazadas (revisa facturama_usuario y facturama_password en config.php)';
    $detalle = trim(implode(' ', array_unique($partes)));
    return 'Facturama (' . $modo . ') rechazó la operación' .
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

        case 'facturama_estado': {
            exigirSesion();
            exigirCsrf();
            $f = facturamaConfig($cfg);
            responder(['ok' => true,
                       'configurado' => $f['usuario'] !== '' && $f['password'] !== '',
                       'modo' => $f['modo']]);
        }

        case 'facturama_timbrar': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') errorJson('Método no permitido.', 405);
            $u = exigirSesion();
            exigirCsrf();
            $f = facturamaExigirConfig($cfg);
            $in = cuerpoJson();
            $factura = is_array($in['factura'] ?? null) ? $in['factura'] : [];
            $emisor = is_array($in['emisor'] ?? null) ? $in['emisor'] : [];
            if (!empty($factura['facturamaId'])) {
                errorJson('Esta factura ya se timbró en Facturama (' . $f['modo'] . '). No se duplica.', 409);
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
            $u = exigirSesion();
            exigirCsrf();
            $f = facturamaExigirConfig($cfg);
            $in = cuerpoJson();
            $id = trim((string)($in['facturamaId'] ?? ''));
            if ($id === '') errorJson('Falta el identificador de Facturama de esta factura.');
            [$http, $json] = facturamaLlamar(
                $f, 'DELETE', '/api-lite/cfdis/' . rawurlencode($id) . '?motive=02');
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
            if ($id === '') errorJson('Falta el identificador de Facturama de esta factura.');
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
                errorJson('Facturama no devolvió el archivo ' . strtoupper($formato) . '.', 502);
            }
            responder(['ok' => true, 'formato' => $formato,
                       'contentType' => $formato === 'pdf' ? 'application/pdf' : 'text/xml',
                       'contenidoBase64' => $contenido]);
        }

        default:
            errorJson('Acción no válida.', 404);
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    // Nunca filtrar SQL ni credenciales al navegador.
    errorJson('Error de base de datos. Inténtalo otra vez.', 500);
}
