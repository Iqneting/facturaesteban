# Continuidad — Facturación Esteban

## 2026-12-28 · Arranque
- Guillermo pidió: “un sistema de facturación simple y muy visual para
  Esteban”, conectado a GitHub para tomar la manera de programar de IQneting.
- Contexto leído en GitHub (cuenta Iqneting, 31 repos): GMIQ (continuidad),
  crmnew (reglamento visual/CRUD), crmglalupita (PHP+JS+MariaDB, POS
  premium móvil), CERM (Hostinger, config fuera de public_html), iqia (PHP).
- Búsqueda en GitHub por Esteban/facturación/CFDI/timbre: sin código previo.
  Es sistema nuevo, no continuación de un repo existente.
- Esteban ya pagó timbres: $600 (2026-12-22) + $500 (2026-12-24).
  Proveedor PAC y saldo de timbres: **sin confirmar**.
- Entregado: base visual `index.php` + `db/schema.sql` + `config.example.php`.
  Flujo 3 pasos, CRUD clientes/conceptos, borradores, simulación de
  timbrado etiquetada DEMO, cancelación con historial, totales con IVA.
- Pendiente de Guillermo/Esteban: datos fiscales del emisor, PAC y saldo,
  CSD, nombre del repo privado y dominio/subdominio en Hostinger.
- No probado aún: backend MariaDB, login/roles, CFDI real, XML/PDF, correo.

## 2026-12-28 · Necesidad real del cliente (presentación AIZU)
Guillermo compartió `Facturación AIZU.pptx` (5 láminas con capturas).
El flujo que necesita Esteban no es facturar suelto, es:
1. **Ventas**: cargar venta y asignar cliente; productos/servicios y
   clientes ya en catálogos. Buscador por nombre/código de barras/código
   interno, categorías, stock, tipo producto/servicio.
2. **Verificar venta y forma de pago**: precios con IVA incluido y
   desglose (subtotal, descuentos, ISR ret., IEPS, IVA, intereses, total).
   De contado o a crédito; forma de pago, cuenta receptora de catálogo de
   bancos/cuentas, comisión, cambio en efectivo, vendedor, puntos.
3. **E-ticket con QR** al terminar la venta, con opción **Facturar**.
   Ventas listadas como pagadas / facturadas / sin facturar.
4. **Facturar venta**: rectificar datos del cliente (razón social, RFC,
   email, CP, uso CFDI, régimen), cliente o público en general, receptor
   nacional/extranjero, dirección opcional, notas, folio sustituido.
5. **Factura timbrada CFDI 4.0**: representación impresa con sellos, QR,
   total con letra y descarga de XML.
Las capturas traen datos de ejemplo de otra empresa: no copiarlos.
Se actualizó el sistema visual y el esquema con ventas, cuentas por
cobrar, catálogos y precios con IVA incluido.

## 2026-12-28 · Paquete listo para repo nuevo (sin subir aún)
- `index.php` autocontenido (1,229 líneas; PHP solo contenedor, HTML/CSS/JS
  vanilla inline) con el flujo completo: Ventas POS (cliente, buscador por
  nombre/código de barras/código interno, categorías, stock, carrito),
  verificar venta/pago (desglose IVA incluido, descuentos/ISR/IEPS/
  intereses, contado/crédito, forma de pago, cuenta receptora, cambio),
  e-ticket con QR demo en SVG, listado de ventas, facturar venta
  rectificando datos fiscales (cliente/público en general, nacional/
  extranjero, dirección opcional, notas, folio sustituido), factura DEMO
  tipo CFDI 4.0 (total con letra, sellos demo, QR, XML demo descargable),
  catálogos CRUD (clientes, productos/servicios, cuentas receptoras),
  cuentas por cobrar con abonos y facturas con cancelar sin borrar.
- `.htaccess` para Hostinger (DirectoryIndex, bloquea config.php/.md/.sql/
  certificados por web) y `.gitignore` (config.php, CSD, respaldos, datos).
- Persistencia `localStorage` etiquetada DEMO; empieza vacío, con botón de
  ejemplo genérico. Sin datos de las capturas AIZU.
- Probado: `node --check` del script extraído OK; lógica en Node OK
  (desglose $100 → $86.21 + $13.79, IVA mixto 16%/0%, descuento,
  ISR/IEPS/intereses, número a letra y QR demo); sin `alert()`/`confirm()`/
  `<select>`; referencias DOM y funciones `onclick` completas.
- No probado: PHP en servidor (no hay PHP local) ni navegador real;
  backend MariaDB, login/roles, CFDI real, correo.
- Falta para subir/desplegar: nombre del repo privado nuevo, acceso de la
  GitHub App de Muse a ese repo y autorización de push de Guillermo;
  Hostinger despliega desde `main` a `public_html`. Para timbrar real:
  PAC y saldo de timbres, datos fiscales del emisor y CSD.

## 2026-12-28 · Animaciones e impacto
Guillermo pidió «animaciones e impacto, confetis, algo súper pro».
Se agregó a `index.php`, sin librerías ni CDN (todo autocontenido):
confeti propio en canvas al realizar la venta y al generar la factura
(mini confeti en abonos), palomita de éxito que se dibuja en SVG,
e-ticket que entra deslizándose con el QR haciendo pop, tarjetas y
listas que entran escalonadas al cambiar de módulo, botones con
presión y brillo, producto que rebota al agregarse con contador pop y
punto verde que vuela al carrito, totales y resumen que cuentan hacia
arriba, modales que escalan al abrir y cierran suave. Respeta
`prefers-reduced-motion`: sin confeti ni animaciones fuertes.
Probado: `node --check` OK y flujo completo en Node con DOM simulado
(desglose $100 → $86.21 + $13.79, ejemplo → carrito → venta →
e-ticket → factura DEMO, modal abre/cierra); sin
`alert()`/`confirm()`/`<select>`; referencias DOM/onclick completas.
No probado: PHP en servidor ni navegador real (sigue DEMO, sin timbrar).

## 2026-12-28 · Rediseño POS por tarjetas y pasos
Guillermo pidió: «hazlo mas facil de usar muy visual y sin tanto scroll
innecesario, mas tipo pos por tarjetas por pasos muy muy visual, que un
niño de 10 años pueda facturar». Se rediseñó solo la experiencia en
`index.php`; datos `localStorage`, funciones y compatibilidad intactos
(mismas funciones + `pasosHtml` y `colorPos` nuevas).
- **Inicio compacto**: tarjeta azul con vendido del mes y botón GIGANTE
  verde «🛒 VENDER»; debajo 4 tarjetas chicas (Ventas, Facturas, Por
  cobrar, Catálogo) y últimas 3 ventas. Sin tabs en Inicio/Vender.
- **Asistente 1-2-3** con bolas grandes: 1 ¿Qué vendes? → 2 Cobrar →
  3 Facturar, en Vender, modal de cobro, e-ticket y facturar.
- **Paso 1 POS**: productos/servicios como tarjetas grandes (icono 📦 o
  inicial con color, nombre, precio enorme, «IVA incluido» chiquito).
  Tocar la tarjeta suma 1; en carrito muestra cantidad grande en círculo
  verde y botones −/+ de 52px. Buscador y categorías compactos. Barra
  inferior FIJA siempre visible con total enorme, botón «🧾 Detalle»
  (despliega cliente, líneas, desglose y vaciar sin empujar la pantalla)
  y botón gigante «COBRAR →» deshabilitado con carrito vacío. La rejilla
  de productos scrollea sola, no la página.
- **Paso 2 Cobrar**: total gigante con desglose; tarjetas grandes con
  icono para Contado/Crédito y forma de pago (💵🏦💳🏧❓); cliente como
  tarjeta simple (Público en general por defecto, tocar para elegir o
  crear, y regresa a Cobrar). Cuenta receptora, cambio, descuento, ISR,
  IEPS, intereses, vendedor, comisión y detalle de totales escondidos
  tras «⚙️ Más opciones». Botón gigante «✅ REALIZAR VENTA» y
  «← Volver» claro.
- **E-ticket**: éxito con confeti y QR, dos botones gigantes
  «🧾 FACTURAR» y «TERMINAR» (vuelve a Inicio; «VER FACTURA» si ya
  estaba facturada).
- **Paso 3 Facturar**: dos tarjetas grandes, «👥 Público en general»
  preseleccionada (sin llenar nada, un toque a «🧾 GENERAR FACTURA») vs
  «👤 Cliente con datos»; si el cliente de la venta ya tiene RFC+correo+CP
  completos, se preselecciona cliente. En modo cliente solo se ven los 4
  campos indispensables; uso CFDI, régimen, dirección, notas, folio
  sustituido, tipo de receptor y toggle demo van en «⚙️ Más datos».
- **Listas** (Ventas/Facturas/Por cobrar/Catálogo): encabezados y filas
  compactos; la lista scrollea sola con altura máxima según viewport.
- Estilo IQneting intacto (azul #1764A5, verde, Manrope, tarjetas
  redondeadas, confeti/animaciones, `prefers-reduced-motion`, fecha
  America/Mexico_City). Sin controles nativos nuevos.
- Probado: `node --check` OK; flujo en Node con DOM simulado OK
  (ejemplo → 2 × $116 = $232, subtotal $200, IVA $32 → venta V-0001 →
  e-ticket con 2 botones → público preseleccionado → factura F-0001 PUE
  RFC genérico; crédito → saldo → abono → liquidada; cliente con datos
  completos preseleccionado y segunda factura; persistencia
  localStorage). Sin `alert()`/`confirm()`/`<select>`; todos los
  `onclick` apuntan a funciones existentes; ids sin duplicar.
- No probado: navegador real ni PHP en servidor. Sigue DEMO sin timbrar.
  Pendiente: subir a GitHub (lo hace el agente principal con aprobación)
  y verificar en vivo en factura.iqnetinglab.site.
- **Premium + pie fijo (2026-12-28)**: diseño elevado tipo Silicon Valley
  (sombras en capas, borde con luz, radios 26-32, iconos con degradado y
  brillo, precio protagonista con tracking fino, meta/stock e IVA como
  pill, en-carrito/seleccionada con anillo verde y glow, barra COBRAR de
  cristal con blur, pasos refinados, fondo con atmósfera sutil; aplicado
  a producto, elección Cobrar/Facturar, hero VENDER, e-ticket y factura).
  Modales: botón principal siempre visible sin scroll — pie fijo sticky
  de cristal (`.pie-modal` en Cobrar/Facturar/e-ticket y `.modal
  .acciones` en el resto), errores dentro del pie, safe-area, impresión
  sin sticky. Sin cambios de lógica/textos/onclick. Probado:
  `node --check` OK, llaves CSS balanceadas, sin
  `alert()`/`confirm()`/`<select>`. No subido a GitHub en este ajuste.
- 2026-12-28: Guillermo pidió sin degradados («no me gusta»): se quitaron
  los 41 `gradient` del CSS y quedaron colores planos premium (azul sólido
  #1764A5, verde sólido, blanco/gris claro, iconos planos). Sin cambios de
  lógica/textos/onclick. Probado: grep `gradient` = 0, `node --check` OK,
  sin `alert()`/`confirm()`/`<select>`. No subido a GitHub en este ajuste.
- 2026-12-28: Guillermo pidió «mejores tarjetas iconos emojis y scroll»:
  tarjeta POS con cabecera de color plano suave por categoría y emoji
  gigante protagonista (56px), pills (tipo/categoría/stock con ⚠️ si
  quedan ≤3/IVA incluido), precio enorme, Agregar grande, en carrito
  anillo verde + cantidad grande −/+ y pop del emoji/badge al agregar.
  Sistema de emoji automático `emojiDeNombre` por nombre→categoría→tipo
  (comida 🌮🍔, bebida 🥤, ropa 👕, salud 💊, belleza 💄, mascotas 🐶,
  casa 🏠, auto 🚗, tecnología 💻📱, servicio 🛠️, producto 📦, etc.);
  si el nombre ya trae emoji se respeta. Emojis grandes también en
  inicio, pasos 1-2-3 (🛒💵🧾), chips de categoría, avatares de
  ventas/facturas/catálogo/clientes, estados vacíos y navegación.
  Scroll premium: suave, interno elegante con barra delgada en rejilla
  POS/listas/modales (momentum móvil, sin brinco de página), chips de
  categoría/filtros con scroll horizontal y snap, sombra interna al
  borde inferior y pill «👇 Desliza para ver más» si hay >6 productos.
  Flujo principal sigue casi sin scroll y botones siempre visibles;
  cero degradados (colores planos). Probado: `node --check` OK,
  `emojiDeNombre` 23/23 casos en Node, grep `gradient` = 0, sin
  `alert()`/`confirm()`/`<select>`, 94 `onclick` intactos, llaves CSS
  balanceadas. No subido a GitHub en este ajuste; falta verificación en
  vivo tras subir.

## 2026-12-28 · Sucursales + auditoría AIZU completa
Guillermo: «el cliente también necesita crear sucursales, así lo puso en
el documento» y «revisa que no falte nada más». Se auditaron las 5
láminas de `Facturación AIZU.pptx` (texto + imágenes) contra el sistema.

### 🆕 Sucursales 🏪
- Catálogo de Sucursales (primera pestaña de Catálogos + tarjeta en
  Inicio): tarjetas grandes con emoji, nombre protagonista, dirección/
  teléfono/CP, vendido hoy por sucursal. Crear/editar con selector
  visual de emoji y color plano; activar/desactivar; eliminar con
  confirmación propia, pero si tiene ventas NO se borra: la app explica
  y ofrece desactivar (historial intacto).
- Sucursal actual: selector «🏪 Estás en: Matriz ▾» en Inicio y en el
  paso 1 ¿Qué vendes?, con tarjetas grandes y vendido hoy; se recuerda
  en `localStorage`. Sin sucursales: flujo guiado a crear la primera
  (sugiere «Matriz», 1 pantalla, solo nombre obligatorio); vender sin
  sucursal abre ese alta. Migración: datos viejos sin sucursales siguen
  funcionando y las ventas viejas se muestran como «🏪 Matriz».
- Cada venta guarda `sucursalId` + snapshot (nombre/emoji/CP); e-ticket
  y factura DEMO muestran sucursal y lugar de expedición (CP de la
  sucursal, también en el XML demo). Ventas/Facturas muestran sucursal
  y filtran por sucursal con chips. Inicio: vendido hoy por sucursal
  si hay más de una. Ejemplo crea Matriz + Sucursal ejemplo (sin
  duplicar) y cliente con 50 puntos.
- `db/schema.sql`: tabla `sucursales`, `sucursal_id` (+ snapshot) en
  ventas/facturas, `lugar_expedicion`, `usuarios.sucursal_id`.

### Lista de cotejo AIZU
- ✅ Ya estaba: POS cargar venta + asignar cliente; catálogos previos
  (clientes, productos/servicios, bancos/cuentas); buscador por nombre/
  código de barras/código interno; categorías; stock; tipo producto/
  servicio; verificar venta con desglose IVA incluido (subtotal,
  descuentos, ISR ret., IEPS, IVA, intereses, total); contado/crédito;
  forma de pago; cuenta receptora; comisión; cambio; vendedor;
  e-ticket QR con Facturar/Cerrar; ventas pagadas/facturadas/sin
  facturar; rectificar datos (razón social, RFC, email, CP, uso CFDI,
  régimen); cliente/público en general; nacional/extranjero; dirección
  opcional; notas; folio sustituido; factura CFDI 4.0 DEMO con total
  con letra, sellos demo, QR y XML descargable; cuentas por cobrar
  con abonos.
- 🆕 Agregado ahora (viable en DEMO): sucursales (arriba); ⭐ puntos
  (cliente con saldo, «Pagar con puntos» 1 punto = $1, gana 1 punto por
  cada $10, se revierte al cancelar); 📋 cotizaciones (guardar desde
  el carrito, listar, convertir en venta, cancelar); ↩️ devoluciones
  (desde la venta, cantidades por producto, motivo, regresa stock,
  baja saldo a crédito, badge e historial); 🏷️ marca en productos
  (campo, pill y filtro por chips junto a categorías); 📷 escáner de
  código de barras con cámara si el navegador lo permite (fallback
  amable al buscador); notas de venta y búsqueda por vendedor/
  sucursal/notas; resumen hoy/mes en Ventas (dashboard simple);
  crédito con días (15/30/60) y vencimiento en Por cobrar; ⚙️ Ajustes
  con datos del emisor (razón social/RFC/régimen/CP) usados en factura
  y XML demo; ✉️ enviar factura por correo (mailto) e imprimir
  e-ticket. Esquema: `clientes.puntos`, `conceptos.marca`, puntos/
  notas/vence/devoluciones en ventas, tablas `cotizaciones` (+
  conceptos) y `devoluciones` (+ conceptos).
- ⏳ Pendiente y por qué: timbrado real, sellos/UUID reales, cancelación
  ante SAT y complemento de pago (falta PAC + saldo de timbres, datos
  fiscales reales del emisor y CSD); backend MariaDB + login/roles/
  vendedor por usuario y stock por sucursal (hoy `localStorage` DEMO,
  stock global); QR de autofactura real y envío de correo automático
  (requiere backend); CRM, Pedidos y Rutas completos: en las capturas
  aparecen como módulos de otro sistema (grisados), fuera de alcance
  de venta/facturación; no se inventaron. Si Esteban los necesita, se
  cotizan aparte.
- Probado: `node --check` OK; flujo Node con DOM simulado, 27
  aserciones OK (migración sin sucursales, crear/elegir sucursal,
  vender con puntos 2×$116−50=$182 y saldo 50→18, e-ticket/factura con
  sucursal y lugar de expedición 06100, filtros por sucursal, no
  borrar con ventas + desactivar, cotización→venta, devolución con
  regreso de stock, ejemplo sin duplicar, persistencia). Grep
  `gradient` = 0; sin `alert()`/`confirm()`/`<select>`; 147 `onclick`
  todos con función existente; llaves CSS 481/481. (Ids `totalesPago`/
  `errorForm` aparecen en ramas excluyentes/modales únicos.)
  No probado en navegador real; falta verificación en vivo tras subir.
  No subido a GitHub en este ajuste.
- Ajuste layout paso 1/e-ticket: escáner como botón icono 📷 junto al
  buscador, selector de sucursal compacto en Vender, alturas/márgenes
  reducidos y rejilla con `max-height` recalculada para que tarjetas +
  barra fija COBRAR quepan sin scroll de página (scroll interno en la
  rejilla si hay muchos productos); e-ticket con sucursal arriba junto
  a folio/total y QR compacto (158px) para verla sin scroll interno.
  Probado: `node --check` OK, llaves CSS 525/525, grep `gradient`=0,
  sin `alert()`/`confirm()`/`<select>`. No subido a GitHub.
- Ajuste rejilla POS vs barra COBRAR: el paso 1 ahora es columna flexible de
  100dvh y la rejilla termina antes de la barra fija (reserva 112px en
  escritorio y 178px en móvil, alto real de la barra + margen), con
  padding inferior interno para que ni la primera ni la última fila queden
  tapadas; fuera los cálculos calc(100dvh - 378px/486px). Probado:
  `node --check` OK, grep `gradient`=0. No subido a GitHub.
- Tarjeta POS del paso 1 compactada (cabecera/emoji/paddings menores, pills en
  una sola fila sin la de tipo, precio y Agregar más bajos, sin min-height)
  para que la primera fila se vea completa con «＋ Agregar» sin scroll en
  escritorio y móvil, aun con chip «⚠️ Quedan N». Probado: `node --check` OK,
  grep `gradient`=0. No subido a GitHub.
- Chips de tarjeta POS sin recorte: «🧾 IVA ✓» corto, «⚠️ Quedan N» completo
  con prioridad de espacio, categoría con ellipsis si es larga y marca oculta
  en Vender; tarjeta no crece y primera fila sigue completa sin scroll.
  Probado: `node --check` OK, grep `gradient`=0. No subido a GitHub.

## 2026-12-28 · Backend MariaDB (api.php) + login
Guillermo autorizó conectar MariaDB en Hostinger (base y `config.php`
fuera de `public_html` creándose en paralelo, formato
`return ['db_host'=>…,'db_name'=>…,'db_user'=>…,'db_pass'=>…]`).
- Nuevo `api.php` en raíz (la carpeta `api/` sigue bloqueada por
  .htaccess; una ruta PHP concreta en raíz es lo simple en Hostinger).
  PHP vanilla + PDO, prepared statements, JSON. Busca config en
  `../config.php` y respaldo `./config.php`.
- Acciones: `estado` (config/conexión/tablas/usuarios/sesión/CSRF),
  `instalar` (crea tablas de `db/schema.sql` + `estado_app` si faltan,
  idempotente), `crear_admin` (solo si no hay usuarios), `login`/
  `logout` (sesión httponly/samesite, regenera id, `password_hash`),
  `datos` GET/POST y `entidad` GET. POST exige CSRF (`X-CSRF`).
  Errores JSON sin filtrar SQL ni credenciales.
- Enfoque de sincronización: estado completo transaccional y
  versionado en `estado_app` (JSON) con bloqueo de fila y conflicto
  409 si otra pantalla guardó; el servidor valida folios únicos de
  ventas/facturas/cotizaciones/devoluciones y registra auditoría.
  Las tablas normalizadas se crean listas para reportes y la siguiente
  etapa (endpoints por entidad y stock por sucursal); hoy la fuente de
  verdad de la app es el estado sincronizado, no las tablas por
  entidad. Límite honesto: dos pantallas editando a la vez, gana la
  última versión y la otra recarga con aviso.
- Frontend: al abrir consulta `api.php?accion=estado`; con backend
  pide login visual (tarjeta 🔐/👑, colores planos) o crear admin en
  primer uso, carga desde MariaDB (si la base está vacía sube lo del
  navegador como estado inicial) y cada `guardar()` sincroniza con
  debounce e indicador «☁️ Guardado en MariaDB» / «⏳ Guardando…» /
  «⚠️ Sin conexión». Sin config/conexión: DEMO localStorage intacto.
  Botón 👤 Salir en el encabezado cuando hay sesión.
- `config.example.php` al formato exacto; `db/schema.sql` suma
  `estado_app`. Sin credenciales en repo ni frontend.
- Probado sin PHP local: `node --check` OK; flujo frontend simulado
  en Node con fetch stub (estado→login→datos GET vacío→sube inicial
  v1→guardar sincroniza→pill «☁️ Guardado en MariaDB»; fallback sin
  red = DEMO intacto); revisión estática PHP (paréntesis/llaves
  balanceados, 9 prepared statements, exec solo en DDL sin entrada de
  usuario, sin credenciales); onclick completos, gradient=0, sin
  alert/confirm/select.
- NO probado hasta desplegar con la base real: conexión PDO en
  Hostinger, creación de tablas, login real, guardado/relectura entre
  navegadores y conflicto 409 en vivo. Sigue sin timbrar (falta PAC).
- Modales: ya no se cierran tocando fuera ni con Escape; solo con el
  tache ✕ grande arriba a la derecha (en todo modal) o sus botones
  explícitos. El login/crear admin también tiene tache, pero deja
  visible el botón «🔐 Entrar» en el encabezado para reabrirlo.
- Facturama SANDBOX conectado en código (2026-12-28): api.php suma
  facturama_estado/timbrar/cancelar/descargar (sesión+CSRF, Basic auth,
  timeout 30s, errores claros sin credenciales). Multiemisor CFDI 4.0:
  POST /api-lite/4/cfdis con Issuer, DELETE /api-lite/cfdis/{id}?motive=02,
  GET /api-lite/4/cfdis/{xml|pdf}/{id} con respaldo /cfdi/{fmt}/issuedLite/{id}
  (rutas verificadas en docs oficiales facturama.mx 2026-12-28; la de PDF
  sigue el patrón xml confirmado). Credenciales solo en config.php fuera
  de public_html (facturama_usuario/password/modo, sandbox por defecto).
  Sin credenciales responde «falta conectar Facturama» sin romper nada.
  Payload: IVA incluido desglosado ($116→100+16), descuento global
  proporcional, público general S01/616/XAXX010101000; IEPS/ISR/intereses/
  puntos no se mandan aún (error claro si descuadran el total). Frontend:
  tarjeta 🧪 Facturama en Ajustes, botón gigante TIMBRAR EN SANDBOX en la
  factura (o explicación si falta conectar), guarda facturamaId/uuid/
  modoTimbrado/estadoTimbrado/fechaTimbrado, no duplica, etiqueta
  «SANDBOX · sin validez ante el SAT», descarga XML/PDF y cancela sandbox.
  Avisa si el RFC emisor no es el de prueba EKU9003173C9.
- Probado: node --check OK, gradient=0, payload simulado $116→100+16,
  render tarjeta/bloque (falta conectar/sandbox/timbrada sin duplicar),
  balance PHP y sin credenciales en frontend. NO probado contra Facturama
  real: falta que Guillermo cree la cuenta dev.facturama.mx, registre el
  CSD de prueba y ponga las claves en config.php de Hostinger; tampoco
  hay PHP local. No subido a GitHub en esta tarea.
- 2026-12-28 experiencia móvil tipo app (≤720px): menú inferior fijo blanco con Inicio/Ventas/Vender central elevado verde/Facturas/Catálogo, activo con pill+punto+aria-current, safe-area, se esconde con modal abierto; encabezado compacto, Inicio con accesos 3 columnas, texto ≥15px, botones ≥52px, inputs 16px y scroll natural. Pruebas: node --check OK, gradient=0, onclick 163 sin handlers faltantes, llaves CSS balanceadas y simulación de activo por vista. Falta verificación visual en vivo tras subir.
- 2026-12-28 ajuste fino scroll/tarjetas: scroll suave con momentum y scrollbars delgadas en página/listas/chips/POS/modales, snap en filas horizontales, indicador «desliza» solo si la rejilla POS desborda y no está al final; tarjetas con emoji/icono en círculo plano suave, jerarquía título/dato grande, anillo de seleccionado y feedback táctil/hover consistentes en POS/Inicio/Ventas/Facturas/Catálogo/sucursales, sin degradados y respetando prefers-reduced-motion. Pruebas: node --check OK, gradient=0, onclick sin handlers faltantes (print/stopPropagation son métodos), llaves CSS 670/670. No subido a GitHub en esta tarea; falta verificación visual en vivo tras subir.
- 2026-12-28 blindaje de seguridad completo (aprobado por Guillermo):
  login con bloqueo progresivo correo+IP (tabla intentos_login, 5 fallos/
  15 min → espera 1 min duplicándose hasta 1 h, mensaje genérico, hash
  señuelo), clave nueva mínimo 10 con letras+números sin bloquear al
  admin actual, sesión 30 min inactividad/12 h absoluta con regeneración
  y cookie httponly/Secure/SameSite, logout invalida en servidor.
  Roles reales admin/cajero validados en api.php comparando secciones
  protegidas del estado (emisor/sucursales/cuentas intactos; productos
  solo stock, clientes solo puntos; no cancelar/borrar ventas/facturas),
  cancelar Facturama solo admin, producción exige admin+confirmación
  explícita. UI Ajustes solo admin: 👥 usuarios (crear/rol/activar/
  restablecer), 💾 respaldos (descargar JSON, restaurar con confirmación;
  automático antes de cada guardado en respaldos_estado, últimos 20),
  🕵️ auditoría (login ok/fallido/bloqueado, usuarios, timbrados,
  cancelaciones, respaldos). Encabezados CSP/nosniff/Referrer/Frame/
  Permissions/HSTS en PHP y .htaccess (CSP con unsafe-inline por JS
  inline de un solo archivo, documentado); bloqueo web config/.env/.git/
  md/sql/cer/key/pem/respaldos/db/api. Validación tamaños/anidamiento,
  XSS: salidas escapadas, chip de categoría por data-cat, color de
  sucursal validado. Ojito 👁️/🙈 táctil 52px con aria-label/pressed en
  TODOS los campos de contraseña (login, crear admin, crear/restablecer
  usuario; un solo input password en código, vía campoClave).
  Interfaz sin etiquetas técnicas: «☁️ Guardado», «⏳ Guardando…»,
  «⚠️ Sin conexión, se guarda al volver», badge «🧪 Modo prueba · aún no
  timbra ante el SAT» (desaparece en producción), «Folio de prueba»,
  tarjeta «🧾 Timbrado» con estados claros; honestidad intacta.
  Migración automática: asegurarSeguridad() crea intentos_login/
  respaldos_estado y rol cajero si faltan (base existente incluida).
  Pruebas: node --check OK, gradient=0, onclick 61/61, CSS balanceado,
  simulación Node ojito/roles/etiquetas 20/20, balance PHP y 28 prepared
  statements, simulación espejo de permisos cajero (vende sí; precio/
  emisor/crear producto/cancelar factura no) y fórmula de bloqueo.
  NO probado sin PHP local ni servidor: login/bloqueo/roles/respaldo/
  restauración reales contra MariaDB, encabezados en Hostinger y CSP en
  navegador. Riesgos residuales: repo público (pasar a privado), sin
  2FA, CSP unsafe-inline, estado completo sincronizado (comparación, no
  endpoints por entidad), respaldo en la misma base (activar respaldos
  Hostinger + copia externa). No subido a GitHub en esta tarea.
- 2026-12-28 (mismo blindaje): ojito 👁️/🙈 en todos los campos de
  contraseña e interfaz sin etiquetas técnicas (modo prueba / Guardado /
  Timbrado). Zona de peligro solo admin: borrar todos los datos con
  escribir BORRAR + doble confirmación, respaldo previo
  antes_de_borrar_todo restaurable, endpoint borrar_todo admin+CSRF+
  confirmación, usuarios conservados, folios reinician, auditoría.
  CRUD completo revisado: confirmación al eliminar cliente/producto/
  cuenta; cotización editar/eliminar; abono editar/eliminar con saldo;
  devolución ver/cancelar con stock revertido; venta/factura cancelar
  con motivo; editar vendedor/notas y receptor antes de timbrar;
  cajero tampoco borra/cancela cotizaciones, devoluciones ni abonos
  (servidor). Pruebas: node --check OK, onclick 77/77, gradient=0,
  simulaciones 20/20, balance PHP. Sin PHP local: borrado/restauración
  reales por verificar en servidor. No subido a GitHub en esta tarea.
- 2026-12-28 auditoría integral «contempla todo lo que debe tener un
  sistema» + Cobrar compacto. Lista de cotejo:
  ✅ Ya estaba: POS por pasos, e-ticket QR, facturar desde venta, catálogos
  CRUD (sucursales/productos/clientes/cuentas), cotizaciones, devoluciones,
  puntos, crédito/abonos, escáner, sucursales, MariaDB+login+roles,
  blindaje, respaldos, auditoría, borrar todo, ojito, etiquetas limpias,
  menú móvil tipo app, Facturama modo prueba (timbrar/cancelar/descargar).
  🆕 Agregado: 💵 Caja (apertura/fondo, gastos, retiros, ingresos, corte
  con esperado vs contado y diferencia, historial e impresión);
  🏬 inventario por sucursal (existencia por sucursal, ajuste con motivo,
  alerta stock bajo/agotado con mínimo por producto, kardex de
  movimientos venta/cancelación/devolución/apartado/ajuste, costo y
  precio mayoreo desde 10 piezas); 📌 apartados (anticipo, abonos,
  entrega al liquidar, cancelación regresa stock); 📊 reportes
  (hoy/semana/mes/todo, vendido vs facturado, utilidad estimada con
  costo, más vendidos con barra, por sucursal/vendedor/categoría/forma
  de pago, exportar CSV para Excel: ventas/facturas/clientes/productos/
  inventario); ventas con filtro por fecha; compartir ticket/factura por
  WhatsApp y correo, ticket térmico 58/80 mm configurable, mensaje y
  redes del negocio en ticket; 👥 factura global hoy/semana/mes,
  ↩️ nota de crédito relacionada (uso G02), 💳 complemento de pago desde
  abono, motivos de cancelación SAT 01-04 (con sustituto en 01), series
  por sucursal; cliente con WhatsApp, estado de cuenta e historial,
  recordatorio de cobro por WhatsApp; 🧑‍💼 vendedores con comisión de
  referencia; configuración del negocio (nombre, logo emoji, teléfono,
  redes, mensaje, ancho ticket); 📱 app instalable (manifest.webmanifest
  + icono.svg + sw.js que nunca cachea api.php); ❓ guía rápida.
  Servidor: cajero puede caja/apartados/kardex (solo agregar; histórico
  inmutable), stock por sucursal libre al vender, negocio/vendedores
  congelados, costo/mayoreo protegidos por la regla de productos;
  payload de timbrado por tipo (global con GlobalInformation, nota de
  crédito tipo E relacionada, complemento tipo P con nodo de pagos;
  exige factura original timbrada), cancelación con motivo elegido.
  Cobrar/Facturar/e-ticket compactos: total en fila, tarjetas bajas
  horizontales (toques ≥54-56px), pregunta y cliente compactos, pie
  fijo sin tapar; en móvil sin descripciones chicas. Se ve de una sin
  scroll en el flujo principal (más opciones sigue colapsado).
  ⏳ Falta y por qué: timbrado real (cuenta/sellos de producción),
  correo automático desde servidor y autofactura pública real (página
  pública con folio+RFC y protección antiabuso; hoy el QR es de prueba
  y compartir va por WhatsApp/correo del equipo), validación fina de
  stock por delta en servidor, costo oculto al cajero en el payload
  (exige filtrar en servidor), repo privado, 2FA, CSP con nonces.
  Fuera de alcance: CRM, Pedidos y Rutas (otro sistema).
  Pruebas: node --check OK, gradient=0, onclick sin handlers faltantes,
  CSS balanceado, simulación Node (stock por sucursal, kardex, mayoreo,
  corte esperado $700, global agrupa y marca, nota relacionada, export
  CSV) OK. Sin PHP local: payloads nuevos y roles por verificar en
  servidor/navegador real tras desplegar. No subido a GitHub.
- 2026-12-28: menú inferior tipo app también en PC como dock centrado
  (máx. 560px, Vender central elevado, hover, activo igual que móvil,
  se esconde tras modales; barra de cobro sobre el dock).
  Pruebas: node --check OK, gradient=0. Falta verlo en navegador real.
- 2026-12-28: Cobrar de una sin scroll (cliente en fila compacta junto al
  total con pill de sucursal, 5 formas de pago en una fila en PC, pie
  REALIZAR VENTA + Volver en una fila) y padding inferior en PC a 172px
  para que el dock no tape la última tarjeta. Pruebas: node --check OK,
  gradient=0. Falta verlo en navegador real. No subido a GitHub.
- 2026-12-28: vender/facturar más fácil (venta normal en 3 toques, factura
  en 1): botón ⚡ Venta rápida con confirmación del total (contado,
  efectivo, público en general), Cobrar preseleccionado con la última
  forma de pago recordada en el equipo y sucursal recordada, interruptor
  en Ajustes «🧾 Facturar solo al vender» (apagado por defecto; factura a
  público en general sola y el e-ticket muestra Factura lista con
  ver/descargar), e-ticket con principal según contexto (FACTURAR 1 toque
  a público en general o TERMINAR gigante si ya facturó, con opción de
  cliente con RFC), favoritos/más vendidos primero, buscar+Enter agrega
  el primero y escáner agrega y suma solo. Pruebas: node --check OK,
  gradient=0, onclick completos. No subido a GitHub.
- 2026-12-28: Ventas sin revoltijo: resumen Hoy/Este mes en una tarjeta
  compacta, buscador y una sola fila de chips (Todas · Hoy · Pagadas ·
  A crédito · Sin facturar · ⚙️ Filtros con contador); semana/mes,
  facturadas/canceladas y sucursal en modal de filtros con
  Aplicar/Limpiar. Mismo criterio en Facturas (sucursal tras Filtros);
  Catálogo ya era una fila. Pruebas: node --check OK, gradient=0,
  onclick completos. No subido a GitHub.
- Etiqueta «🧪 Modo prueba · aún no timbra ante el SAT» retirada del
  encabezado a petición de Guillermo; la factura y el botón de timbrar
  siguen indicando modo prueba/sin validez. node --check OK, gradient=0.
- Tour guiado 🧭 con Buri 🐒: botón fijo flotante «🧭 Tour» siempre visible
  (sobre el dock, sube en Vender para no tapar la barra de cobro) para
  repetirlo cuando quieran, más oferta de primera vez «¿Te enseño a usarlo
  en 1 minuto?» (se recuerda localmente, no insiste) y botones en Ayuda y
  Ajustes. 14 pasos con spotlight/anillo/flecha sobre la interfaz real
  navegando vistas sin crear ventas ni tocar datos; cajero ve 12 (sin
  catálogo ni ajustes), elemento ausente se salta, cierra solo con
  Saltar/Terminar/tache. Pruebas: node --check OK, gradient=0, onclick
  completos, simulación admin 14 / cajero 12. No subido a GitHub.
- Botón fijo 🧭 Tour con margen seguro del borde derecho: 24px + safe-area
  en PC y 18px + safe-area en móvil, sin tapar dock ni barra de cobro.
  Pruebas: node --check OK, gradient=0. No subido a GitHub.
- Blindaje adicional (repo privado queda para después, a petición de
  Guillermo): 🔐 verificación en 2 pasos opcional para administradores
  (TOTP Google Authenticator/Authy, QR real propio sin librerías +
  clave manual, 8 códigos de respaldo de un uso, secreto cifrado
  AES-256-GCM solo en servidor, anti-repetición, bloqueo progresivo del
  código, sesión regenerada tras verificar, rescate por otro admin,
  auditoría; sin activar, login igual que antes). Tarjeta Timbrado
  revisada: ya no había campos de usuario/clave; se agregó guía clara
  de que las claves nunca se escriben ahí y defensa en servidor que
  quita claves de timbrado del estado antes de guardar. Costo/margen
  oculto al cajero también en el payload: servidor lo quita al entregar
  (datos/entidad) y lo restaura/rellena al guardar el cajero, sin
  romper sincronización ni utilidad del admin. Encabezados verificados
  en index.php, api.php y .htaccess (CSP, nosniff, Referrer-Policy,
  X-Frame-Options, Permissions-Policy, HSTS en HTTPS). Tablas nuevas
  usuarios_2fa y codigos_respaldo_2fa (api.php las crea solo +
  db/schema.sql). No subido a GitHub.
  Pruebas del blindaje adicional: node --check OK, gradient=0, onclick
  completos sin faltantes, llaves PHP/JS balanceadas, QR real
  decodificado con ZXing en 6 tamaños de otpauth (exacto), TOTP contra
  vectores RFC 6238 (287082/081804/005924) y simulación de costo
  cajero (payload sin costo, restaurar/rellenar al guardar, quitar
  secretos del estado). Sin PHP local (apt no respondió): falta probar
  en servidor real activar/entrar con 2 pasos y venta de cajero.
- Base robusta tipo banco (Guillermo: «Hazlo bien como si fuera de
  banco»): tablas normalizadas como fuente de verdad (sucursales,
  clientes, productos, cuentas, vendedores, ventas+detalle,
  facturas+detalle, abonos, cotizaciones/devoluciones/apartados+detalle,
  cortes, caja_movimientos, kardex, stock_sucursal, negocio_config,
  folios_secuencia, idempotencia, migraciones_sistema) con columnas
  tipadas, índices, FK, ext_id único, datos_json fiel, posicion y
  version_registro; estado_app = espejo histórico/respaldo. Migración
  automática al primer acceso: respaldo previo, transacción,
  verificación por hash canónico de lo reconstruido; si falla revierte,
  audita y sigue como antes. Frontend guarda por entidad
  (entidades_guardar, solo cambios, versión optimista, permisos por rol
  en servidor); operaciones atómicas venta_crear/factura_crear/
  abono_crear/venta_cancelar con idempotencia y stock atómico; folio
  único serie+sucursal; sin conexión reintenta solo sin perder datos;
  auditoría con cadena de hashes. Restaurar respaldo y borrar todo
  sincronizan también las tablas. CSP sin unsafe-inline queda para la
  siguiente etapa (exige mover JS y quitar onclick). Pruebas: node
  --check OK, gradient=0, api.php parseado con tree-sitter-php sin
  errores (index.php: 2 falsos positivos preexistentes por `?>` en un
  string JS), balance de llaves OK, simulación Node del diff por
  entidad (sin cambios/altas/edición/borrado/config) y simulación de
  migración descomponer→reconstruir con hash idéntico. Sin PHP local:
  falta prueba en vivo en Hostinger (plan en README). No subido a GitHub.
- FALLA DE SEGURIDAD corregida (Guillermo: «me pide iniciar sesion basta
  con cerrar el tache y listo me deja entrar sin nada»): puerta de
  seguridad en index.php. La app nace bloqueada (body.bloqueado) y no
  pinta ni opera ningún dato del negocio hasta confirmar sesión válida
  o demo sin servidor. Login y 2FA sin tache (excepción de seguridad
  documentada; el resto de modales sigue solo con tache ✕) y detrás
  solo pantalla bloqueada con botón 🔐 ENTRAR: cerrar el login jamás
  entra. Decisión pura decidirAccesoServidor: servidor configurado sin
  sesión = login bloqueado; BD/servidor caído o config retirada con
  uso previo del servidor (marca factura-servidor-conectado) = pantalla
  sin conexión con 🔄 REINTENTAR, nunca demo ni datos de localStorage;
  demo local solo si api.php confirma que no hay configuración (o
  archivo/localhost sin servidor previo), etiquetado «🧪 Demo · solo en
  este equipo». Crear administrador solo si no hay usuarios (servidor
  ya lo exigía con 409). 2FA pendiente bloqueado igual. Salir invalida
  en servidor, bloquea, borra datos del negocio de memoria/localStorage
  y, si no hubo red, marca salida pendiente para cerrar esa sesión al
  volver antes de entrar. Sesión vencida en pleno uso (401) bloquea de
  inmediato. Guardas en ir/guardar/tour/oferta/modales mientras está
  bloqueado. Pruebas: node --check OK, gradient=0, 133 onclick sin
  faltantes, simulación de 10 estados de acceso y simulación DOM 6/6
  (login/2FA sin tache, cerrar no entra, modales de negocio no abren
  bloqueado, sin conexión solo reintentar, modal normal con tache).
  Falta prueba en vivo tras desplegar: recargar sin sesión, cerrar
  login, salir y recargar. No subido a GitHub.
- 2026-12-28 noche: la puerta de seguridad no llegaba al Chrome de
  Guillermo (seguía login viejo con tache). Diagnóstico: el código local
  sí trae body.bloqueado y login sin tache; el problema era caché:
  sw.js v1 cacheaba ./ e index.php y index.php no mandaba Cache-Control,
  así que navegador/Hostinger podían servir la versión vieja. Corrección:
  sw.js v2 solo cachea icono/manifiesto, navegación/index/api siempre red
  con cache no-store, borra todas las cachés viejas al activar,
  skipWaiting/clients.claim; index.php y api.php con Cache-Control
  no-store/no-cache + Pragma/Expires, .htaccess igual para index/api y
  sw.js no-cache; registro con updateViaCache none + update() y recarga
  única al cambiar de controlador; fetch a api.php con cache no-store.
  Pruebas: node --check sw.js y JS de index OK, gradient=0. No subido a
  GitHub; tras desplegar, verificar en Chrome que entra la versión nueva
  (login sin tache) sin borrar caché a mano.

## Factura.com (2026-12-30, sin desplegar ni timbrar en vivo)
- Proveedor Factura.com implementado junto a Facturama: `proveedor_timbrado`
  en config.php fuera de public_html; llaves/serie solo ahí, sin secretos
  en repo. Acciones genéricas `timbrado_estado/timbrar/cancelar/descargar`;
  acciones `facturama_*` conservadas.
- Endpoints oficiales verificados: clientes `GET /v1/clients/rfc/{RFC}` y
  `POST /v1/clients/create`; CFDI/global/nota/complemento
  `POST /v4/cfdi40/create`; cancelar `POST /v4/cfdi40/{uid}/cancel`;
  listado `GET /v4/cfdi/list`. Headers F-PLUGIN/F-Api-Key/F-Secret-Key.
- Receptor se busca por RFC y solo se reutiliza con CP+régimen exactos;
  si no, se crea. NumOrder estable por factura para no duplicar reintentos.
- Descarga XML/PDF Factura.com: la doc oficial verificada no publica
  endpoint directo; se busca URL en el listado oficial y, si no viene,
  error claro para bajarlo del historial. Pendiente confirmar en vivo.
- Falta: poner llaves+serie(s)+correo respaldo en config del servidor,
  desplegar y matriz real (público, RFC, PPD, descuento, nota, complemento,
  cancelar, XML/PDF, recarga) antes de decir que factura en producción.

## 2026-12-30 — Sucursales independientes (comentarios contador Toltecalli)
- Cada sucursal maneja ventas, catálogo/precios y cuentas de banco propios; Inicio y listas por defecto solo sucursal actual (admin puede filtrar todas).
- Usuario cajero asignado a sucursal (`usuarios.sucursal_ext_id`): servidor filtra estado y valida escrituras; solo ve/opera su sucursal. Admin ve todo.
- Folios de venta/factura por sucursal: cada sucursal arranca V-0001 / F-0001 (único por sucursal en servidor).
- Hasta 6 precios rápidos por producto/servicio, selección en POS sin duplicar catálogo.
- Botones +/- siempre visibles con títulos largos.
- Público en general: RFC XAXX010101000, conceptos clave SAT 01010101 y unidad ACT · Actividad automático (UI y payload servidor).
- Factura muestra Clave SAT y Unidad SAT (E48 · Servicio, H87 · Pieza, ACT · Actividad).
- Serie Factura.com por sucursal: campo ID numérico en sucursal; servidor lo lee del estado guardado al timbrar. Depende API: plan pagado para activar API y crear series/lotes por sucursal en Factura.com.

## Pulida integral 2026-12-30 noche
- Login guarda sucursal en sesión (incl. 2FA); cajero sin sucursal no ve todo; crear/actualizar usuario exige sucursal existente; activo se conserva si se omite.
- Folios V/F por sucursal = máximo+1 (no conteo), legacy sin sucursal = primera/Matriz.
- Serie Factura.com por sucursal solo para factura; con varias sucursales sin serie propia se bloquea con aviso, no timbra en otra.
- Reportes/cotizaciones/devoluciones/apartados/cortes por sucursal actual; admin puede ver todas en reportes.
- Modal bloqueado/print seguro, carrito huérfano/precio fantasma, escáner por sucursal, nota crédito monto, CP público = lugar expedición, facturar solo sin cliente, unidad SAT normalizada.
- Pendiente API: plan pagado Factura.com para activar API; series por sucursal en panel.
- Pulida visual PC 2026-12-30: pie de modal sin desborde horizontal ni tapar última tarjeta/QR/sello (aire de scroll tras pie), Tour sobre el dock y sin botón Tour superpuesto, contenido sobre navegación inferior, fila módulos PC sin desborde con barra visible, factura global iconos centrados, marca MODO PRUEBA detrás y suave. Catálogo Sonata vacío = dato esperado.
