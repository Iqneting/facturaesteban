<?php
// Copiar como config.php FUERA de public_html en Hostinger
// (un nivel arriba de public_html). Nunca subir el config.php real,
// contraseñas ni el CSD a GitHub. api.php también acepta ./config.php
// como respaldo para pruebas locales; .htaccess lo bloquea por web.
//
// Proveedor de timbrado: 'facturama' o 'facturacom'.
// Facturama: cuenta sandbox gratuita en dev.facturama.mx; facturama_modo
// va en 'sandbox' y solo pasa a 'produccion' con plan, CSD y datos reales.
// Factura.com: llaves de Desarrolladores > Datos de acceso y el ID
// numérico de la serie (Configuraciones > Series y folios). Los sellos
// CSD se cargan en el panel de Factura.com, no aquí. Serie nota de
// crédito/complemento: IDs de esas series si difieren de la de factura.
// facturacom_email_respaldo: correo para registrar receptores sin correo
// (público en general); el sistema no envía el CFDI por correo.
return [
    'db_host' => 'localhost',
    'db_name' => 'NOMBRE_BASE',
    'db_user' => 'USUARIO_BASE',
    'db_pass' => 'CAMBIAR',
    'facturama_usuario' => '',
    'facturama_password' => '',
    'facturama_modo' => 'sandbox',
    'proveedor_timbrado' => 'facturama',
    'facturacom_api_key' => '',
    'facturacom_secret_key' => '',
    'facturacom_serie_id' => 0,
    'facturacom_serie_nota_credito_id' => 0,
    'facturacom_serie_complemento_id' => 0,
    'facturacom_modo' => 'produccion',
    'facturacom_email_respaldo' => '',
    // Opcional: llave para cifrar el secreto de verificación en 2 pasos.
    // Si va vacía, se deriva de la contraseña de la base. Si la pones,
    // no la cambies después o habrá que reactivar el 2 pasos.
    'clave_cifrado' => '',
];
