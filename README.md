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
- Los datos se guardan en el navegador (`localStorage`) solo para validar
  el flujo. Empieza vacío; hay botón de ejemplo genérico. No es producción.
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
4. Backend PHP + MariaDB (`db/schema.sql`) con login y roles.
5. Generación CFDI 4.0, XML/PDF, envío por correo y cancelación ante SAT.

## Despliegue previsto
GitHub (repo privado nuevo) → Hostinger `public_html`, como los demás
proyectos IQneting. Guillermo despliega; Buri programa y prueba.
