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
