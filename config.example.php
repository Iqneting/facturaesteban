<?php
// Copiar como config.php FUERA de public_html en Hostinger
// (un nivel arriba de public_html). Nunca subir el config.php real,
// contraseñas ni el CSD a GitHub. api.php también acepta ./config.php
// como respaldo para pruebas locales; .htaccess lo bloquea por web.
return ['db_host'=>'localhost','db_name'=>'NOMBRE_BASE','db_user'=>'USUARIO_BASE','db_pass'=>'CAMBIAR'];
