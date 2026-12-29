# Facturación Esteban — IQneting

Sistema de **venta y facturación simple y muy visual**, según la necesidad
del cliente (presentación Facturación AIZU, 5 láminas, leída 2026-12-28):
primero se carga la **venta** y se asigna el cliente (productos/servicios y
clientes ya en catálogos), se verifica la venta y la forma de pago, al
terminar sale el **e-ticket con QR** y de ahí se **factura la venta**
rectificando los datos fiscales del cliente, hasta la factura timbrada
CFDI 4.0 con XML. Los precios **ya incluyen IVA**: se desglosa al revés
($100.00 → subtotal $86.21 + IVA $13.79).

## Estado verificable (2026-12-28)
- Paquete local listo para repo: `index.php` autocontenido con el flujo
  completo venta POS → pago → e-ticket QR → facturar venta → factura DEMO
  CFDI 4.0 con XML descargable, catálogos CRUD y cuentas por cobrar.
  `.htaccess` y `.gitignore` incluidos. Aún **sin subir a GitHub**.
- **Todavía NO timbra de verdad.** Todo va etiquetado DEMO y el UUID
  generado es `DEMO-…`. Nada se manda al SAT en esta etapa.
- **Backend MariaDB listo** (`api.php`): si existe `config.php` fuera de
  `public_html` con la base creada, la app pide login (primer uso: crear
  admin), crea las tablas si faltan y guarda todo en MariaDB con
  indicador «☁️ Guardado en MariaDB». Sin config/conexión sigue en modo
  DEMO `localStorage`, etiquetado, sin romperse. Empieza vacío; hay
  botón de ejemplo genérico.
- Probado con Node: sintaxis JS y lógica de desglose IVA / total con letra.
  Sin PHP local, falta prueba en servidor y navegador real.

## Manera de programar (contexto GitHub IQneting)
Tomado de `Iqneting/GMIQ`, `crmnew`, `crmglalupita`, `CERM` e `iqia`:
- PHP + HTML/CSS/JavaScript sin framework, MariaDB en Hostinger.
- Blanco/gris claro, azul `#1764A5`, verde suave, tarjetas amplias y
  redondeadas, tipografía Manrope/DM Sans, importes visibles sin hover.
- Móvil real: botones grandes, navegación inferior, sin scroll horizontal.
- Sin controles nativos visibles: nada de `alert()`/`confirm()`; chips y
  modales propios.
- CRUD completo por módulo, historial, folios únicos, precios históricos,
  auditoría y validación en servidor cuando pase a producción.
- Secretos fuera del repositorio: ver `config.example.php`.
- No declarar producción sin pruebas de guardado/relectura en móvil y PC.

## Para timbrar de verdad falta
1. Datos fiscales del emisor (Esteban): RFC, razón social, régimen, CP.
2. PAC elegido y cuenta de timbres (ya hubo pagos de timbres: $600 el
   2026-12-22 y $500 el 2026-12-24; falta confirmar proveedor y saldo).
3. Certificado CSD (.cer/.key) y su contraseña, guardados fuera del repo.
4. ~~Backend PHP + MariaDB con login~~ hecho (`api.php`); falta verificarlo en vivo con la base real y roles por sucursal.
5. Generación CFDI 4.0, XML/PDF, envío por correo y cancelación ante SAT.

## Despliegue previsto
GitHub (repo privado nuevo) → Hostinger `public_html`, como los demás
proyectos IQneting. Guillermo despliega; Buri programa y prueba.

## Conectar MariaDB en Hostinger
1. Crear la base MariaDB y su usuario en hPanel.
2. Crear `config.php` **fuera de `public_html`** (un nivel arriba) con:
   `<?php return ['db_host'=>'localhost','db_name'=>'...','db_user'=>'...','db_pass'=>'...'];`
   Ver `config.example.php`. Nunca subirlo a GitHub.
3. Desplegar (GitHub → Hostinger). Al abrir el sitio, `api.php` crea las
   tablas de `db/schema.sql` + `estado_app` si faltan, y la app pide
   crear el usuario administrador. Después, login normal.
4. Verificar: indicador «☁️ Guardado en MariaDB», crear una sucursal,
   recargar y confirmar que sigue ahí; abrir en otro navegador, entrar
   y confirmar que ve los mismos datos.

## Conectar Facturama sandbox (pruebas, sin validez fiscal)
La conexión ya está programada (`api.php` acciones `facturama_estado`,
`facturama_timbrar`, `facturama_cancelar`, `facturama_descargar`, con
sesión + CSRF; API Multiemisor CFDI 4.0). Para activarla:
1. Crear cuenta gratuita en **dev.facturama.mx** (independiente de producción).
2. Registrar ahí el CSD de prueba del SAT (RFC **EKU9003173C9**).
3. En el `config.php` **fuera de public_html** agregar:
   `'facturama_usuario'=>'...','facturama_password'=>'...','facturama_modo'=>'sandbox'`
   (ver `config.example.php`). Nunca en GitHub ni en el navegador.
4. En ⚙️ Ajustes poner emisor de prueba: RFC EKU9003173C9, su razón
   social/régimen y un CP de 5 dígitos.
5. Abrir una factura y tocar **🧪 TIMBRAR EN SANDBOX**: guarda UUID real
   de sandbox, permite descargar XML/PDF de Facturama y cancelar
   (motivo 02). Todo etiquetado SANDBOX, sin validez ante el SAT.
Producción: solo cuando se contrate el plan, con CSD y datos reales de
Esteban, cambiando `facturama_modo` a `'produccion'` en config.php.

## Seguridad (blindaje 2026-12-28)
- **Login:** bloqueo progresivo por correo+IP (5 fallos en 15 min →
  espera de 1 min que se duplica hasta 1 h), mensaje genérico sin revelar
  si el correo existe, hash señuelo contra enumeración. Contraseñas nuevas
  o restablecidas: mínimo 10 caracteres con letras y números (el admin
  actual no se bloquea). Ojito 👁️/🙈 en todos los campos de contraseña.
- **Sesión:** cookie httponly/Secure/SameSite=Lax, regeneración al entrar,
  expira a los 30 min sin actividad y a las 12 h absolutas; salir la
  invalida en el servidor. CSRF en todo POST.
- **Roles en servidor:** `admin` (todo) y `cajero` (vender, cobrar,
  facturar, ver ventas). El cajero no puede ajustes, catálogos (solo
  cambian stock y puntos al vender), cancelar ventas/facturas, usuarios
  ni cancelar en Facturama; `api.php` compara las secciones protegidas
  del estado entrante contra lo guardado y rechaza con 403. Gestión de
  usuarios en ⚙️ Ajustes → 👥 Usuarios y roles (solo admin; no se puede
  quitar el último administrador ni desactivarse a uno mismo).
- **Encabezados:** CSP (con `unsafe-inline` en script/style porque la app
  es un solo archivo con JS inline y `onclick`; el resto cerrado a
  `self`, `object-src 'none'`, `frame-ancestors 'none'`), nosniff,
  Referrer-Policy, X-Frame-Options, Permissions-Policy y HSTS en HTTPS,
  en PHP y en `.htaccess`. Bloqueados por web: `config*.php`, `.env`,
  `.git`, `.md/.sql/.cer/.key/.pem/.p12/.pfx`, respaldos y carpetas
  `db/`, `api/`, `.git/`.
- **Validación:** payload máximo 4 MB, textos y anidamiento acotados,
  folios únicos en servidor, consultas preparadas PDO, salidas escapadas
  en la interfaz (sin `eval`), errores sin filtrar SQL ni credenciales.
- **Respaldos:** antes de cada guardado se respalda el estado anterior en
  `respaldos_estado` (últimos 20); en Ajustes → 💾 Respaldos se descarga
  una copia JSON y se restaura con confirmación (antes se respalda lo
  actual). Además activar los **respaldos automáticos de Hostinger**
  (hPanel → Respaldos) y descargar una copia fuera del servidor de vez
  en cuando: el respaldo en la misma base no cubre perder la cuenta.
- **Auditoría:** login ok/fallido/bloqueado, usuarios y roles,
  timbrados, cancelaciones, descargas y restauraciones de respaldo;
  vista en Ajustes → 🕵️ Auditoría (solo admin).
- **Facturama:** credenciales solo en `config.php` fuera de `public_html`;
  timbrar en producción exige administrador + confirmación explícita en
  pantalla; cancelar es solo admin. En la interfaz se dice «modo prueba»
  y «Timbrado», sin etiquetas técnicas; nunca se afirma timbrado ante el
  SAT si es prueba.
- **Verificación en 2 pasos (opcional, administradores):** TOTP
  compatible con Google Authenticator/Authy (SHA-1, 30 s, 6 dígitos),
  activable en ⚙️ Ajustes → 🔐 Verificación en 2 pasos con QR real o
  clave manual, confirmando contraseña + código. Al entrar pide el
  código (o un código de respaldo de un solo uso; se entregan 8 al
  activar y se pueden regenerar). El secreto vive solo en el servidor,
  cifrado con AES-256-GCM con llave derivada de `config.php` (fuera de
  `public_html`; opcional `clave_cifrado` propia en config): nunca en
  el estado sincronizado ni en el navegador. Anti-repetición de código,
  bloqueo progresivo también para el código, sesión regenerada tras
  verificar y auditoría de activación/desactivación/intentos. Si un
  administrador pierde su teléfono, otro administrador puede quitarle
  el 2 pasos desde 👥 Usuarios (nunca el propio sin código). Si no se
  activa, el login es igual que antes.
- **Costo oculto al cajero también en el payload:** el servidor quita
  `costo`/`precioMayoreo` de productos y el costo snapshot de
  ventas/facturas/cotizaciones/devoluciones/apartados en todo lo que
  entrega al cajero (`datos` y `entidad`), así no llega ni a su
  navegador ni a su `localStorage`. Cuando el cajero guarda, el
  servidor restaura los costos desde lo guardado y rellena el costo en
  ventas nuevas desde el catálogo, para no perder la utilidad del
  administrador ni romper la sincronización versionada.
- **Claves de timbrado:** nunca se escriben en la pantalla de Ajustes
  ni se guardan con las ventas; solo en `config.php` fuera de
  `public_html`. Defensa extra: el servidor elimina cualquier clave de
  timbrado que un cliente viejo mande dentro del estado antes de
  guardarlo.
- **Pendiente honesto:** pasar el repo a privado, CSP con nonces
  (mover el JS a archivo aparte) y prueba en vivo con la base real.
  Endpoints por entidad y stock por sucursal ya quedaron (ver
  «Base robusta tipo banco» abajo).
- **Borrar todo / editar y eliminar:** en Ajustes, zona de peligro solo
  admin «🗑️ Borrar todos los datos» con doble confirmación (escribir
  BORRAR + confirmar), respaldo automático previo restaurable y auditoría;
  borra el estado del negocio y reinicia folios, conservando usuarios y
  acceso. Cada módulo permite crear/editar/eliminar o cancelar con
  confirmación propia: catálogos (con historial protegido), cotizaciones
  (editar/eliminar), abonos (editar/eliminar con saldo ajustado),
  devoluciones (cancelar con stock revertido), ventas/facturas (cancelar
  con motivo e historial; timbradas nunca se borran en silencio),
  vendedor/notas de la venta y datos del receptor antes de timbrar.

## Sistema completo (auditoría 2026-12-28)
Además del flujo venta → e-ticket → factura: **Caja** (apertura, gastos,
retiros, corte esperado vs contado), **Inventario por sucursal** (ajuste
con motivo, stock bajo, kardex, costo, mayoreo), **Apartados**,
**Reportes** con exportación CSV para Excel, **factura global, nota de
crédito y complemento de pago** preparados en modo prueba (el timbrado
real de cada tipo exige la factura original timbrada y la cuenta de
producción), motivos de cancelación SAT 01-04, series por sucursal,
estado de cuenta por cliente con recordatorio por WhatsApp, ticket
térmico 58/80 mm, configuración del negocio, guía rápida y **app
instalable** (`manifest.webmanifest`, `icono.svg`, `sw.js`; el service
worker nunca cachea `api.php`). El paso Cobrar se ve de una, sin scroll.
CRM, Pedidos y Rutas son de otro sistema y no están incluidos.

## Base robusta tipo banco (2026-12-28)
Las **tablas normalizadas son la fuente de verdad**: sucursales, clientes,
productos, cuentas, vendedores, ventas + `venta_detalle`, facturas +
`factura_detalle`, abonos, cotizaciones/devoluciones/apartados + detalle,
cortes, `caja_movimientos`, kardex, `stock_sucursal`, `negocio_config`,
`folios_secuencia`, `idempotencia`, usuarios/roles/2FA, auditoría con
cadena de hashes y respaldos. Cada registro lleva columnas tipadas con
índices, llaves foráneas donde aplica, `ext_id` único (id de la interfaz),
`datos_json` con el objeto completo fiel, `posicion` y `version_registro`.
`estado_app` queda como **espejo histórico y respaldo para reversa**; la
lectura normal sale de las tablas.

- **Migración automática y segura:** al primer acceso con sesión, si hay
  estado anterior, se respalda, se descompone en tablas dentro de una
  transacción y se verifica que lo reconstruido sea idéntico (hash del
  contenido canónico). Si algo no cuadra, se revierte todo, se registra en
  auditoría y el sistema sigue como antes, sin perder datos.
- **Guardado por entidad:** el frontend manda solo lo que cambió
  (`entidades_guardar`) con versión optimista; el servidor valida permisos
  por rol, aplica sobre su estado y persiste espejo + tablas en una sola
  transacción. Operaciones atómicas con idempotencia: `venta_crear`
  (descuento de stock en la misma transacción), `factura_crear`,
  `abono_crear` y `venta_cancelar` (solo admin, reversa de stock). Doble
  toque o reintento con la misma clave no duplica. Folio único por
  serie+sucursal y secuencias de folios en servidor.
- **Sin conexión:** lo vendido queda guardado en el equipo, se avisa en
  lenguaje claro y se reintenta solo al volver la conexión.
- **Auditoría inmutable razonable:** cada registro amarra el hash del
  anterior; alterar el histórico rompe la cadena.
- **Pendiente honesto:** CSP sin `unsafe-inline` exige mover el JS a
  archivo y quitar los `onclick` inline (siguiente etapa, no se hizo para
  no romper la interfaz); repo privado; prueba en vivo de la migración
  con la base real de Hostinger antes de entregar a Esteban.

### Plan de despliegue y prueba en vivo
1. Respaldar la base en Hostinger antes de desplegar.
2. Desplegar y entrar como admin: la migración corre sola; revisar en
   Ajustes → Auditoría el registro `migracion_normalizada` con conteos.
3. Vender (venta rápida), facturar, recargar y confirmar que todo sigue.
4. Crear/editar cliente, producto y sucursal; cancelar una venta de
   prueba; abonar a un crédito; corte de caja.
5. Entrar como cajero y confirmar que no ve costos ni puede cancelar.
6. Si algo falla: el espejo `estado_app` y los respaldos permiten
   restaurar desde Ajustes → Respaldos; la migración fallida no borra nada.
