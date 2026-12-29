# AGENTS.md — Facturación Esteban

Leer antes de editar. Estilo IQneting (ver README.md).

1. Simple y muy visual: facturar en 3 pasos. Si un flujo pide más, sobra algo.
2. PHP + HTML/CSS/JS vanilla + MariaDB en Hostinger. No reescribir en React.
3. Blanco/gris, azul `#1764A5`, verde suave, tarjetas redondeadas, Manrope.
   Importes grandes y visibles sin hover. Nada neón ni saturado.
4. Móvil primero: botones táctiles grandes, navegación inferior, sin scroll
   horizontal ni escritorio miniaturizado.
5. Sin `alert()`/`confirm()` ni select/calendarios nativos: chips y modales
   propios, errores dentro de la app.
6. CRUD completo por módulo (clientes, conceptos, facturas), búsqueda,
   filtros e historial. Cancelar no borra: queda trazabilidad.
7. Folios únicos, transacciones, precios históricos (snapshot en la factura)
   y auditoría. Validación y permisos reales en servidor.
8. Nunca afirmar que timbró si el PAC no respondió con UUID real. La demo
   se etiqueta DEMO. No subir CSD, contraseñas, tokens ni datos reales al repo.
9. Probar guardado/relectura, totales, cancelación y recarga en móvil y PC
   antes de decir que quedó. Actualizar CONTINUIDAD.md con lo probado.
