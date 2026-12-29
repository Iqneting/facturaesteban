<?php
// Copiar como config.php FUERA de public_html en Hostinger.
// Nunca subir el config.php real ni el CSD a GitHub.
return [
    'db' => [
        'host' => 'localhost',
        'name' => 'NOMBRE_BASE',
        'user' => 'USUARIO_BASE',
        'pass' => 'CAMBIAR',
    ],
    'emisor' => [
        'rfc' => '',
        'razon_social' => '',
        'regimen_fiscal' => '',
        'codigo_postal' => '',
    ],
    'pac' => [
        'proveedor' => '',        // p. ej. el PAC donde Esteban tiene timbres
        'usuario' => '',
        'clave' => '',
        'modo' => 'pruebas',      // pruebas | produccion
        'csd_cer' => '',          // ruta fuera de public_html
        'csd_key' => '',
        'csd_pass' => '',
    ],
];
