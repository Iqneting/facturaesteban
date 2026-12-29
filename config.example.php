<?php
// Copiar como config.php FUERA de public_html en Hostinger
// (un nivel arriba de public_html). Nunca subir el config.php real,
// contraseñas ni el CSD a GitHub. api.php también acepta ./config.php
// como respaldo para pruebas locales; .htaccess lo bloquea por web.
//
// Facturama: cuenta sandbox gratuita en dev.facturama.mx. Pon aquí el
// usuario y la contraseña de ESA cuenta. facturama_modo va en
// 'sandbox' (pruebas, sin validez fiscal); solo cámbialo a
// 'produccion' cuando contrates el plan y tengas CSD y datos reales.
return [
    'db_host' => 'localhost',
    'db_name' => 'NOMBRE_BASE',
    'db_user' => 'USUARIO_BASE',
    'db_pass' => 'CAMBIAR',
    'facturama_usuario' => '',
    'facturama_password' => '',
    'facturama_modo' => 'sandbox',
    // Opcional: llave para cifrar el secreto de verificación en 2 pasos.
    // Si va vacía, se deriva de la contraseña de la base. Si la pones,
    // no la cambies después o habrá que reactivar el 2 pasos.
    'clave_cifrado' => '',
];
