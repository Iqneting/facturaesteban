<?php
// Facturación Esteban — IQneting
// Base visual DEMO: venta POS → e-ticket → facturar la venta (flujo AIZU).
// PHP solo es contenedor; la lógica vive en HTML/CSS/JS vanilla inline.
// Todavía NO timbra ante el SAT: falta conectar PAC, datos fiscales y CSD.
// Los datos se guardan en localStorage del navegador, solo para validar.
header('Content-Type: text/html; charset=utf-8');
// La pantalla nunca se cachea: una corrección de seguridad debe llegar ya.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
header('X-Content-Type-Options: nosniff');
// CSP: la app es un solo archivo con script/estilos inline y onclick, por eso
// 'unsafe-inline' en script/style; todo lo demás queda cerrado a 'self'.
// Endurecer a nonces exige mover el JS a un archivo aparte (siguiente etapa).
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; "
     . "style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; media-src 'self' blob:; "
     . "connect-src 'self'; font-src 'self' data:; object-src 'none'; base-uri 'self'; "
     . "form-action 'self'; frame-ancestors 'none'");
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header('Permissions-Policy: camera=(self), microphone=(), geolocation=(), payment=()');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#1764A5">
<link rel="manifest" href="manifest.webmanifest">
<link rel="icon" href="icono.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="icono.svg">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<title>Ventas y facturación · Esteban</title>
<style>
  :root{
    --azul:#1764A5; --azul-osc:#0f4c7e; --verde:#1e9e6a; --verde-suave:#e6f6ee;
    --fondo:#f4f7fa; --tarjeta:#fff; --texto:#17212b; --suave:#64748b;
    --borde:#e2e8f0; --ambar:#b7791f; --ambar-suave:#fff6e0;
    --rojo:#c0392b; --rojo-suave:#fdecea; --radio:20px;
    --sombra:0 8px 28px rgba(15,76,126,.08);
  }
  *{box-sizing:border-box;-webkit-tap-highlight-color:transparent}
  body{margin:0;font-family:Manrope,"DM Sans",system-ui,-apple-system,"Segoe UI",sans-serif;background:var(--fondo);color:var(--texto)}
  button,input,textarea{font:inherit}
  button{cursor:pointer;border:0;background:none;color:inherit}
  .app{max-width:1180px;margin:0 auto;padding:18px 16px 116px}
  header{display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin:6px 0 18px}
  .logo{width:54px;height:54px;border-radius:16px;background:var(--azul);color:#fff;display:grid;place-items:center;font-size:27px}
  h1{font-size:28px;line-height:1.05;margin:0;letter-spacing:-.02em}
  .sub{color:var(--suave);margin-top:4px;font-size:15px}
  .badge{margin-left:auto;background:var(--ambar-suave);color:var(--ambar);font-weight:800;padding:9px 13px;border-radius:999px;font-size:13px}
  .hero{background:var(--tarjeta);border:1px solid var(--borde);border-radius:26px;box-shadow:var(--sombra);padding:22px;display:grid;grid-template-columns:1.4fr 1fr;gap:18px;align-items:center}
  .etiqueta{color:var(--suave);font-weight:700;font-size:14px;text-transform:uppercase;letter-spacing:.06em}
  .monto{font-size:52px;font-weight:900;letter-spacing:-.04em;line-height:1;margin:8px 0}
  .nota{color:var(--suave)}
  .btn-grande{background:var(--verde);color:#fff;border-radius:18px;padding:20px;font-size:20px;font-weight:900;width:100%;box-shadow:0 10px 24px rgba(30,158,106,.25)}
  .btn-grande:active{transform:scale(.99)}
  .grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin:16px 0}
  .card{background:var(--tarjeta);border:1px solid var(--borde);border-radius:var(--radio);box-shadow:var(--sombra);padding:18px;text-align:left;width:100%}
  .card .icono{font-size:24px}
  .card .num{font-size:30px;font-weight:900;letter-spacing:-.03em;margin:6px 0 2px}
  .card .lab{color:var(--suave);font-weight:700;font-size:14px}
  .tabs{display:flex;gap:10px;overflow-x:auto;padding:4px 0 14px;scrollbar-width:none}
  .tabs::-webkit-scrollbar{display:none}
  .tab{background:#fff;border:1px solid var(--borde);padding:12px 18px;border-radius:999px;font-weight:800;white-space:nowrap}
  .tab.activa{background:var(--azul);color:#fff;border-color:var(--azul)}
  .seccion{display:none}.seccion.activa{display:block}
  .fila-titulo{display:flex;align-items:center;gap:12px;margin:8px 0 14px;flex-wrap:wrap}
  .fila-titulo h2{margin:0;font-size:23px;letter-spacing:-.02em}
  .btn{background:var(--azul);color:#fff;font-weight:800;border-radius:14px;padding:12px 16px;min-height:52px}
  .btn.sec{background:#fff;color:var(--azul);border:1px solid var(--borde)}
  .btn.verde{background:var(--verde)}
  .btn.rojo{background:var(--rojo-suave);color:var(--rojo)}
  .btn:disabled{opacity:.45;cursor:not-allowed}
  .derecha{margin-left:auto}
  .buscar{width:100%;border:1px solid var(--borde);background:#fff;border-radius:16px;padding:15px 16px;font-size:16px;outline:none;margin-bottom:12px}
  .buscar:focus{border-color:var(--azul);box-shadow:0 0 0 4px rgba(23,100,165,.12)}
  .chips{display:flex;flex-wrap:wrap;gap:9px;margin:8px 0 14px}
  .btn.discreto{background:transparent;border-color:transparent;color:var(--suave);
    min-height:44px;padding:8px 10px;font-size:14px}
  .btn.discreto:hover{color:var(--azul)}
  .resumen-compacto{display:flex;align-items:center;gap:14px;flex-wrap:wrap;background:#fff;
    border:1px solid var(--borde);border-radius:18px;box-shadow:var(--sombra);
    padding:12px 18px;margin:0 0 12px}
  .resumen-compacto .dato{display:flex;align-items:baseline;gap:8px}
  .resumen-compacto .etiqueta{color:var(--suave);font-weight:800;font-size:14px}
  .resumen-compacto .monto{font-size:22px;font-weight:900;letter-spacing:-.02em;font-variant-numeric:tabular-nums}
  .resumen-compacto .conteo{color:var(--suave);font-size:13px;font-weight:700}
  .resumen-compacto .separador{width:1px;align-self:stretch;background:var(--borde)}
  .chip .contador{display:inline-grid;place-items:center;min-width:20px;height:20px;padding:0 5px;
    margin-left:6px;border-radius:999px;background:var(--azul);color:#fff;font-size:12px;font-weight:900}
  .chip.sel .contador{background:#fff;color:var(--azul)}
  .grupo-filtro{font-weight:900;margin:16px 0 2px}
  .chip{background:#fff;border:1.5px solid var(--borde);border-radius:999px;padding:10px 15px;font-weight:800}
  .chip.sel{background:var(--azul);border-color:var(--azul);color:#fff}
  .lista{display:grid;gap:12px}
  .item{background:#fff;border:1px solid var(--borde);border-radius:var(--radio);padding:17px;display:flex;gap:14px;align-items:center;box-shadow:var(--sombra);text-align:left;width:100%}
  .avatar{width:50px;height:50px;flex:0 0 50px;border-radius:16px;background:#eaf3fa;color:var(--azul);display:grid;place-items:center;font-weight:900;font-size:19px}
  .principal{font-weight:900;font-size:17px}
  .detalle{color:var(--suave);margin-top:3px;font-size:14px}
  .importe{margin-left:auto;text-align:right;font-weight:900;font-size:19px;white-space:nowrap}
  .estado{display:inline-block;margin:6px 6px 0 0;padding:4px 9px;border-radius:999px;font-size:12px;font-weight:900}
  .estado.pagada,.estado.facturada,.estado.timbrada{background:var(--verde-suave);color:var(--verde)}
  .estado.credito,.estado.borrador,.estado.sinfacturar{background:var(--ambar-suave);color:var(--ambar)}
  .estado.cancelada{background:var(--rojo-suave);color:var(--rojo)}
  .vacio{background:#fff;border:1px dashed #cbd5e1;border-radius:var(--radio);padding:34px 20px;text-align:center;color:var(--suave)}
  .vacio .grande{font-size:42px;margin-bottom:8px}
  .vacio b{color:var(--texto);font-size:19px;display:block;margin-bottom:5px}
  .panel{background:#fff;border:1px solid var(--borde);border-radius:24px;box-shadow:var(--sombra);padding:20px}
  .panel h3{margin:0 0 6px;font-size:21px}
  .panel p{color:var(--suave);margin:0 0 14px}
  label.campo{display:block;font-weight:800;margin:14px 0 7px}
  input.campo,textarea.campo{width:100%;border:1px solid var(--borde);border-radius:14px;padding:14px;font-size:16px;outline:none;background:#fff}
  input.campo:focus,textarea.campo:focus{border-color:var(--azul);box-shadow:0 0 0 4px rgba(23,100,165,.12)}
  .dos{display:grid;grid-template-columns:1fr 1fr;gap:12px}
  .acciones{display:flex;gap:12px;margin-top:18px;flex-wrap:wrap}
  .acciones .btn{flex:1;padding:16px;font-size:16px;border-radius:16px;min-width:150px}
  .totales{background:var(--fondo);border-radius:18px;padding:18px;margin-top:16px}
  .totales .r{display:flex;justify-content:space-between;gap:14px;padding:6px 0;color:var(--suave);font-weight:700}
  .totales .total{border-top:1px solid var(--borde);margin-top:8px;padding-top:14px;color:var(--texto);font-size:25px;font-weight:900}
  .aviso{background:var(--ambar-suave);color:#7a5510;border-radius:16px;padding:14px 16px;font-weight:700;margin:14px 0}
  .ok{background:var(--verde-suave);color:#146c46;border-radius:16px;padding:14px 16px;font-weight:800;margin:14px 0}
  /* POS */
  .pos{display:grid;grid-template-columns:1.55fr 1fr;gap:16px;align-items:start}
  .productos{display:grid;grid-template-columns:repeat(auto-fill,minmax(215px,1fr));gap:12px}
  .producto{background:#fff;border:1px solid var(--borde);border-radius:var(--radio);box-shadow:var(--sombra);padding:16px;text-align:left;width:100%}
  .producto.en-carrito{border:2px solid var(--verde)}
  .producto .precio{font-size:22px;font-weight:900;letter-spacing:-.02em}
  .producto .nombre{font-weight:800;margin:5px 0 3px}
  .producto .meta{color:var(--suave);font-size:13px;font-weight:700}
  .cantidad{display:flex;align-items:center;gap:10px;margin-top:12px}
  .cantidad button{width:44px;height:44px;border-radius:14px;background:#eaf3fa;color:var(--azul);font-size:23px;font-weight:900}
  .cantidad .valor{font-size:21px;font-weight:900;min-width:34px;text-align:center}
  .carrito{position:sticky;top:14px}
  .linea{display:flex;gap:10px;align-items:center;padding:11px 0;border-bottom:1px solid var(--borde)}
  .linea .info{flex:1;min-width:0}
  .linea .info b{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .linea .info span{color:var(--suave);font-size:13px;font-weight:700}
  .linea .suma{font-weight:900;white-space:nowrap}
  .mini-cantidad{display:flex;align-items:center;gap:6px}
  .mini-cantidad button{width:34px;height:34px;border-radius:10px;background:#eaf3fa;color:var(--azul);font-weight:900;font-size:17px}
  .mini-cantidad b{min-width:22px;text-align:center}
  .cliente-elegido{display:flex;align-items:center;gap:12px;background:#eef6fc;border:1.5px solid var(--azul);border-radius:16px;padding:13px 15px;font-weight:800;width:100%;text-align:left}
  /* Modal propio: sin alert/confirm nativos */
  .fondo-modal{position:fixed;inset:0;background:rgba(15,23,42,.45);display:grid;place-items:end center;z-index:50;
    opacity:0;visibility:hidden;pointer-events:none;transition:opacity .28s ease,visibility .28s}
  .fondo-modal.abierto{opacity:1;visibility:visible;pointer-events:auto}
  .modal{background:#fff;width:min(680px,100%);max-height:94vh;overflow:auto;border-radius:26px 26px 0 0;padding:24px;
    opacity:0;transform:translateY(34px) scale(.965);
    transition:opacity .3s ease,transform .42s cubic-bezier(.22,1.25,.36,1)}
  .fondo-modal.abierto .modal{opacity:1;transform:translateY(0) scale(1)}
  .fondo-modal.cerrando .modal{opacity:0;transform:translateY(26px) scale(.97);transition-duration:.18s}
  @media(min-width:700px){.fondo-modal{place-items:center;padding:20px}.modal{border-radius:26px}}
  .modal h3{margin:0 0 6px;font-size:23px}
  .modal .desc{color:var(--suave);margin-bottom:8px}
  .qr{width:210px;height:210px;margin:14px auto;display:block;background:#fff}
  .centrado{text-align:center}
  /* Factura DEMO */
  .factura-doc{position:relative;border:1px solid var(--borde);border-radius:18px;padding:22px;background:#fff;overflow:hidden}
  .factura-doc .sello-demo{position:absolute;inset:0;display:grid;place-items:center;font-size:74px;font-weight:900;color:rgba(23,100,165,.13);transform:rotate(-18deg);pointer-events:none;letter-spacing:.08em}
  .factura-doc h4{margin:0;font-size:24px;letter-spacing:.04em}
  .factura-doc .cols{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin:16px 0}
  .factura-doc .cols b{display:block;margin-bottom:5px}
  .factura-doc .cols span{display:block;color:var(--suave);font-size:14px;overflow-wrap:anywhere}
  .tabla{width:100%;border-collapse:collapse;font-size:14px;margin:12px 0}
  .tabla th,.tabla td{border-bottom:1px solid var(--borde);padding:9px 6px;text-align:left;vertical-align:top}
  .tabla th{color:var(--suave);font-size:12px;text-transform:uppercase;letter-spacing:.05em}
  .tabla .num{text-align:right;white-space:nowrap}
  .sello{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:11px;color:var(--suave);overflow-wrap:anywhere;margin:8px 0}
  .nav-movil{display:none}
  @media(max-width:860px){
    .pos{grid-template-columns:1fr}
    .carrito{position:static}
  }
  @media(max-width:760px){
    .app{padding:14px 13px 108px}
    h1{font-size:24px}.badge{margin-left:0}
    .hero{grid-template-columns:1fr;padding:20px}.monto{font-size:43px}
    .grid{grid-template-columns:1fr 1fr}
    .tabs{display:none}
    .dos{grid-template-columns:1fr}
    .factura-doc .cols{grid-template-columns:1fr}
    .nav-movil{display:grid;grid-template-columns:repeat(5,1fr);position:fixed;left:10px;right:10px;bottom:10px;background:#fff;border:1px solid var(--borde);border-radius:22px;box-shadow:0 14px 40px rgba(15,23,42,.16);padding:8px;z-index:40}
    .nav-movil button{background:transparent;border-radius:16px;padding:9px 2px;font-weight:800;color:var(--suave);font-size:12px}
    .nav-movil button.activa{background:var(--azul);color:#fff}
    .nav-movil .ic{display:block;font-size:20px;margin-bottom:2px}
  }

  /* ===== Animaciones e impacto (sin librerías) ===== */
  @keyframes entrar{from{opacity:0;transform:translateY(18px) scale(.985)}to{opacity:1;transform:translateY(0) scale(1)}}
  @keyframes pop{0%{transform:scale(.6);opacity:0}60%{transform:scale(1.12)}100%{transform:scale(1);opacity:1}}
  @keyframes rebote{0%{transform:scale(1)}35%{transform:scale(1.045)}65%{transform:scale(.985)}100%{transform:scale(1)}}
  @keyframes latido{0%{box-shadow:0 0 0 0 rgba(30,158,106,.45)}100%{box-shadow:0 0 0 16px rgba(30,158,106,0)}}
  @keyframes ticketEntra{0%{opacity:0;transform:translateY(46px) rotate(-1.2deg) scale(.96)}
    60%{opacity:1;transform:translateY(-6px) rotate(.4deg) scale(1.01)}100%{opacity:1;transform:translateY(0) rotate(0) scale(1)}}
  @keyframes dibujarCirculo{to{stroke-dashoffset:0}}
  @keyframes dibujarPalomita{to{stroke-dashoffset:0}}
  @keyframes anilloExito{0%{transform:scale(.55);opacity:.75}100%{transform:scale(1.65);opacity:0}}
  @keyframes brillo{from{transform:translateX(-130%) skewX(-18deg)}to{transform:translateX(230%) skewX(-18deg)}}
  @keyframes flotar{0%,100%{transform:translateY(0)}50%{transform:translateY(-5px)}}
  @keyframes pulsoModal{0%{transform:scale(.992)}55%{transform:scale(1.004)}100%{transform:scale(1)}}

  .hero{animation:entrar .55s cubic-bezier(.22,1,.36,1) both;position:relative;overflow:hidden}
  .hero::before{content:"";position:absolute;inset:0 0 auto 0;height:5px;
    background:#1764A5}
  .logo{background:#1764A5;
    box-shadow:0 10px 22px rgba(23,100,165,.32);animation:flotar 4.5s ease-in-out infinite}
  .grid .card{animation:entrar .55s cubic-bezier(.22,1,.36,1) both;
    transition:transform .22s ease,box-shadow .22s ease}
  .grid .card:nth-child(1){animation-delay:.05s}.grid .card:nth-child(2){animation-delay:.12s}
  .grid .card:nth-child(3){animation-delay:.19s}.grid .card:nth-child(4){animation-delay:.26s}
  .seccion.activa{animation:entrar .45s cubic-bezier(.22,1,.36,1) both}
  .seccion.animar .lista .item,.seccion.animar .productos .producto,
  .seccion.animar .vacio,.seccion.animar .panel{animation:entrar .5s cubic-bezier(.22,1,.36,1) both}
  .seccion.animar .lista .item:nth-child(2),.seccion.animar .productos .producto:nth-child(2){animation-delay:.05s}
  .seccion.animar .lista .item:nth-child(3),.seccion.animar .productos .producto:nth-child(3){animation-delay:.1s}
  .seccion.animar .lista .item:nth-child(4),.seccion.animar .productos .producto:nth-child(4){animation-delay:.15s}
  .seccion.animar .lista .item:nth-child(5),.seccion.animar .productos .producto:nth-child(5){animation-delay:.2s}
  .seccion.animar .lista .item:nth-child(6),.seccion.animar .productos .producto:nth-child(6){animation-delay:.25s}
  .seccion.animar .lista .item:nth-child(7),.seccion.animar .productos .producto:nth-child(7){animation-delay:.3s}
  .seccion.animar .lista .item:nth-child(8),.seccion.animar .productos .producto:nth-child(8){animation-delay:.35s}

  .btn,.btn-grande,.chip,.tab,.card,.item,.producto,.cliente-elegido,
  .cantidad button,.mini-cantidad button,.nav-movil button{
    transition:transform .16s ease,box-shadow .22s ease,background-color .2s ease,border-color .2s ease,color .2s ease}
  .btn,.btn-grande{position:relative;overflow:hidden}
  .btn::after,.btn-grande::after{content:"";position:absolute;top:0;bottom:0;width:45%;
    background:rgba(255,255,255,.35);
    transform:translateX(-130%) skewX(-18deg);pointer-events:none}
  .btn:active,.btn-grande:active,.chip:active,.tab:active,.cantidad button:active,
  .mini-cantidad button:active,.cliente-elegido:active{transform:scale(.955)}
  .btn:active::after,.btn-grande:active::after{animation:brillo .55s ease}
  .chip.sel{animation:pop .32s cubic-bezier(.22,1.4,.36,1)}
  .tab.activa,.nav-movil button.activa{box-shadow:0 8px 20px rgba(23,100,165,.28)}
  .producto.en-carrito{box-shadow:0 12px 30px rgba(30,158,106,.18)}
  .producto.rebote{animation:rebote .48s cubic-bezier(.22,1.4,.36,1)}
  .cantidad .valor.pop,.mini-cantidad b.pop{display:inline-block;animation:pop .38s cubic-bezier(.22,1.5,.36,1);color:var(--verde)}
  .carrito.latido{animation:latido .65s ease-out}
  .modal.pulso{animation:pulsoModal .3s ease}
  @media(hover:hover){
    .grid .card:hover,.item:hover,.producto:hover{transform:translateY(-4px);box-shadow:0 18px 38px rgba(15,76,126,.14)}
    .btn:hover,.btn-grande:hover{transform:translateY(-2px);box-shadow:0 14px 28px rgba(23,100,165,.26)}
    .btn.verde:hover,.btn-grande:hover{box-shadow:0 14px 30px rgba(30,158,106,.34)}
    .btn:hover::after,.btn-grande:hover::after{animation:brillo .7s ease}
    .chip:hover{transform:translateY(-2px)}
  }
  button:focus-visible,input:focus-visible,textarea:focus-visible{outline:3px solid rgba(23,100,165,.45);outline-offset:2px}

  /* Éxito: palomita que se dibuja */
  .exito-check{position:relative;width:92px;height:92px;margin:4px auto 10px}
  .exito-check::after{content:"";position:absolute;inset:6px;border-radius:50%;
    border:3px solid rgba(30,158,106,.55);animation:anilloExito .9s ease-out .25s both}
  .exito-check svg{width:92px;height:92px;display:block}
  .exito-check .circulo{fill:var(--verde-suave);stroke:var(--verde);stroke-width:3.5;
    stroke-dasharray:264;stroke-dashoffset:264;transform:rotate(-90deg);transform-origin:center;
    animation:dibujarCirculo .65s ease-out forwards}
  .exito-check .palomita{fill:none;stroke:var(--verde);stroke-width:6;stroke-linecap:round;stroke-linejoin:round;
    stroke-dasharray:60;stroke-dashoffset:60;animation:dibujarPalomita .45s ease-out .5s forwards}

  /* E-ticket que entra y QR que hace pop */
  .ticket{background:#ffffff;border:1.5px dashed #b9d4e8;
    border-radius:22px;padding:20px 16px 8px;animation:ticketEntra .65s cubic-bezier(.22,1.25,.36,1) both}
  .ticket .qr{animation:pop .6s cubic-bezier(.22,1.5,.36,1) .3s both;
    filter:drop-shadow(0 10px 20px rgba(15,76,126,.16))}
  .factura-doc.recien{animation:entrar .6s cubic-bezier(.22,1,.36,1) both;
    box-shadow:0 18px 42px rgba(15,76,126,.14)}
  .factura-doc.recien .qr{animation:pop .6s cubic-bezier(.22,1.5,.36,1) .35s both}
  .ok.exito{animation:pop .45s cubic-bezier(.22,1.4,.36,1) both;text-align:center;font-size:16px}
  #confeti{position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:90}
  .punto-vuelo{position:fixed;width:20px;height:20px;border-radius:50%;z-index:80;pointer-events:none;
    background:#1e9e6a;box-shadow:0 8px 18px rgba(30,158,106,.45);
    transition:transform .62s cubic-bezier(.3,-.15,.35,1),opacity .62s ease}

  .grid{grid-template-columns:repeat(3,1fr)}
  .selector-sucursal{width:100%;display:flex;align-items:center;gap:12px;background:#fff;border:2px solid var(--borde);border-radius:20px;padding:13px 16px;margin:12px 0 4px;text-align:left;box-shadow:var(--sombra)}
  .selector-sucursal .emoji-suc{font-size:34px;width:56px;height:56px;border-radius:18px;display:grid;place-items:center;flex:0 0 56px}
  .selector-sucursal b{font-size:19px;display:block}
  .selector-sucursal small{color:var(--suave);font-weight:700}
  .selector-sucursal .cambiar{margin-left:auto;background:#eaf3fa;color:var(--azul);font-weight:900;border-radius:999px;padding:9px 13px;white-space:nowrap}
  .resumen-sucursales{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin:10px 0}
  .mini-sucursal{background:#fff;border:1px solid var(--borde);border-radius:18px;padding:12px 14px;box-shadow:var(--sombra);text-align:left}
  .mini-sucursal .monto-suc{font-size:22px;font-weight:900;letter-spacing:-.02em}
  .sucursales-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:12px}
  .tarjeta-sucursal{background:#fff;border:2px solid var(--borde);border-radius:26px;padding:18px;text-align:left;box-shadow:var(--sombra);width:100%}
  .tarjeta-sucursal.actual{border-color:var(--verde)}
  .tarjeta-sucursal.inactiva{opacity:.55}
  .tarjeta-sucursal .emoji-suc{font-size:44px;width:76px;height:76px;border-radius:24px;display:grid;place-items:center;margin-bottom:10px}
  .tarjeta-sucursal .nombre-suc{font-size:24px;font-weight:900;letter-spacing:-.02em}
  .selector-visual{display:flex;flex-wrap:wrap;gap:9px;margin:8px 0 14px}
  .opcion-emoji{font-size:30px;width:58px;height:58px;border-radius:18px;background:#fff;border:2px solid var(--borde)}
  .opcion-emoji.sel{border-color:var(--verde);background:var(--verde-suave)}
  .opcion-color{width:46px;height:46px;border-radius:50%;border:3px solid #fff;box-shadow:0 0 0 2px var(--borde)}
  .opcion-color.sel{box-shadow:0 0 0 4px var(--verde)}
  .btn-ajustes{margin-left:8px;background:#fff;border:1px solid var(--borde);border-radius:16px;font-size:22px;padding:10px 13px}
  .btn-escanear{width:100%;background:#fff;border:2px dashed var(--borde);color:var(--azul);border-radius:16px;padding:12px;font-weight:900;margin:2px 0 8px}
  @media (prefers-reduced-motion: reduce){
    *,*::before,*::after{animation:none!important;transition:none!important}
    .fondo-modal,.modal{opacity:1;transform:none}
    .fondo-modal{visibility:hidden}.fondo-modal.abierto{visibility:visible}
    .exito-check .circulo,.exito-check .palomita{stroke-dashoffset:0}
  }

  /* ===== Rediseño POS por tarjetas y pasos (niño de 10 años) ===== */
  header{margin:2px 0 12px;gap:11px}
  .logo{width:46px;height:46px;font-size:23px;border-radius:14px}
  h1{font-size:22px}.sub{font-size:13px;margin-top:2px}
  .badge{padding:7px 11px;font-size:12px}
  body[data-vista="inicio"] .tabs,body[data-vista="vender"] .tabs{display:none}
  .hero-vender{background:#1764A5;color:#fff;
    border-radius:28px;box-shadow:0 16px 36px rgba(23,100,165,.30);padding:20px;
    animation:entrar .55s cubic-bezier(.22,1,.36,1) both;position:relative;overflow:hidden}
  .hero-vender .etiqueta{color:rgba(255,255,255,.82)}
  .hero-vender .monto{font-size:40px;margin:4px 0 2px}
  .hero-vender .nota{color:rgba(255,255,255,.85);font-size:14px;font-weight:700}
  .btn-vender{margin-top:16px;width:100%;background:var(--verde);color:#fff;border-radius:22px;
    padding:26px 18px;font-size:34px;font-weight:900;letter-spacing:.01em;
    box-shadow:0 14px 30px rgba(30,158,106,.45);animation:latido 1.8s ease-out infinite}
  .btn-vender:active{transform:scale(.98)}
  .grid{margin:14px 0 6px;gap:11px}
  .grid .card{padding:15px;border-radius:22px}
  .grid .card .icono{font-size:27px}
  .grid .card .num{font-size:25px}
  .fila-titulo{margin:12px 0 10px}.fila-titulo h2{font-size:20px}
  .buscar{padding:13px 15px;margin-bottom:9px;border-radius:15px}
  .chips{margin:6px 0 11px;gap:8px}.chip{padding:9px 14px}
  .lista{gap:10px;max-height:calc(100dvh - 335px);overflow-y:auto;padding:2px 2px 8px;scrollbar-width:thin}
  #ultimasVentas{max-height:none;overflow:visible}
  .item{padding:14px 15px;border-radius:20px}
  .avatar{width:46px;height:46px;flex-basis:46px}
  .importe{font-size:20px}

  /* Indicador de pasos 1-2-3 */
  .pasos{display:flex;align-items:center;gap:6px;margin:2px 0 14px}
  .paso{display:flex;align-items:center;gap:8px;font-weight:900;color:var(--suave);font-size:15px}
  .paso .bola{width:38px;height:38px;border-radius:50%;background:#e2e8f0;color:var(--suave);
    display:grid;place-items:center;font-size:18px;font-weight:900;flex:0 0 38px}
  .paso.activo{color:var(--azul)}
  .paso.activo .bola{background:var(--azul);color:#fff;box-shadow:0 8px 18px rgba(23,100,165,.35);
    animation:pop .4s cubic-bezier(.22,1.5,.36,1)}
  .paso.hecho{color:var(--verde)}
  .paso.hecho .bola{background:var(--verde);color:#fff}
  .pasos .raya{flex:1;height:4px;border-radius:99px;background:#e2e8f0;min-width:12px}
  .pasos .raya.hecha{background:var(--verde)}
  @media(max-width:560px){.paso{font-size:13px;gap:5px}.paso .bola{width:32px;height:32px;flex-basis:32px;font-size:15px}}

  /* Tarjetas POS grandes */
  .pos{display:block}
  .productos{grid-template-columns:repeat(auto-fill,minmax(158px,1fr));gap:12px;
    max-height:calc(100dvh - 385px);overflow-y:auto;padding:2px 2px 10px;scrollbar-width:thin}
  .producto{border-radius:24px;padding:16px;position:relative;cursor:pointer;min-height:168px;
    display:flex;flex-direction:column}
  .producto .icono-pos{width:54px;height:54px;border-radius:18px;display:grid;place-items:center;
    font-size:27px;font-weight:900;color:#fff;margin-bottom:9px}
  .producto .nombre{font-size:16px;font-weight:900;line-height:1.2;margin:0}
  .producto .precio{font-size:30px;font-weight:900;letter-spacing:-.03em;margin-top:auto;padding-top:8px}
  .producto .meta{font-size:12px}
  .producto .agregar{margin-top:9px;background:#eaf3fa;color:var(--azul);font-weight:900;
    border-radius:14px;padding:12px;text-align:center;font-size:16px}
  .producto.en-carrito{border:3px solid var(--verde);background:#f4fbf7}
  .producto .cant-grande{position:absolute;top:12px;right:12px;background:var(--verde);color:#fff;
    min-width:42px;height:42px;padding:0 8px;border-radius:999px;display:grid;place-items:center;
    font-size:21px;font-weight:900;box-shadow:0 8px 18px rgba(30,158,106,.4)}
  .producto .cantidad{margin-top:9px;justify-content:space-between;gap:8px}
  .producto .cantidad button{width:52px;height:52px;border-radius:16px;font-size:27px}
  .producto .cantidad .valor{font-size:25px}

  /* Barra fija de cobro */
  #sec-vender{padding-bottom:128px}
  .barra-cobro{position:fixed;left:12px;right:12px;bottom:92px;z-index:45;
    max-width:1060px;margin:0 auto}
  @media(min-width:761px){.barra-cobro{bottom:16px}}
  .barra-cobro .detalle-carrito{background:#fff;border:1px solid var(--borde);border-radius:24px;
    box-shadow:0 18px 44px rgba(15,23,42,.20);padding:16px;margin-bottom:10px;
    max-height:48dvh;overflow-y:auto;animation:entrar .35s cubic-bezier(.22,1,.36,1) both}
  .barra-cobro .fila-barra{background:#fff;border:1px solid var(--borde);border-radius:26px;
    box-shadow:0 18px 44px rgba(15,23,42,.20);padding:12px;display:flex;align-items:center;gap:12px}
  .barra-cobro .total-barra{min-width:0;padding-left:8px}
  .barra-cobro .total-barra .lab{color:var(--suave);font-weight:800;font-size:13px;white-space:nowrap;
    overflow:hidden;text-overflow:ellipsis}
  .barra-cobro .total-barra .cifra{font-size:34px;font-weight:900;letter-spacing:-.03em;line-height:1.05}
  .btn-cobrar{margin-left:auto;background:var(--verde);color:#fff;border-radius:20px;
    padding:20px 26px;font-size:24px;font-weight:900;white-space:nowrap;
    box-shadow:0 12px 26px rgba(30,158,106,.4)}
  .btn-cobrar:disabled{background:#cbd5e1;box-shadow:none;cursor:not-allowed}
  .btn-cobrar:active:not(:disabled){transform:scale(.97)}
  .btn-detalle{background:#eaf3fa;color:var(--azul);border-radius:16px;padding:14px 13px;
    font-weight:900;font-size:15px;white-space:nowrap}
  @media(max-width:560px){
    .barra-cobro .total-barra .cifra{font-size:27px}
    .btn-cobrar{font-size:20px;padding:18px 17px}
    .btn-detalle{padding:13px 10px}
    .productos{grid-template-columns:1fr 1fr;max-height:calc(100dvh - 415px)}
    .producto{min-height:158px;padding:14px}.producto .precio{font-size:26px}
    .lista{max-height:calc(100dvh - 355px)}
    .hero-vender .monto{font-size:34px}.btn-vender{font-size:29px;padding:23px 14px}
  }

  /* Tarjetas de elección grandes (cobrar / facturar) */
  .total-gigante{text-align:center;background:var(--verde-suave);border-radius:24px;
    padding:16px 12px;margin:4px 0 16px}
  .total-gigante .lab{color:#146c46;font-weight:900;font-size:14px;text-transform:uppercase;letter-spacing:.06em}
  .total-gigante .cifra{font-size:54px;font-weight:900;letter-spacing:-.04em;line-height:1.05}
  .total-gigante .desglose{color:var(--suave);font-weight:700;font-size:14px}
  .pregunta{font-size:19px;font-weight:900;margin:16px 0 10px}
  .opciones{display:grid;grid-template-columns:1fr 1fr;gap:11px}
  .opciones.tres{grid-template-columns:repeat(3,1fr)}
  .opcion{background:#fff;border:2.5px solid var(--borde);border-radius:22px;padding:18px 12px;
    text-align:center;font-weight:900;font-size:17px;width:100%;
    transition:transform .16s ease,border-color .2s ease,background-color .2s ease}
  .opcion .ic{display:block;font-size:34px;margin-bottom:6px}
  .opcion small{display:block;color:var(--suave);font-weight:700;font-size:13px;margin-top:3px}
  .opcion.sel{border-color:var(--verde);background:#f0faf4;box-shadow:0 10px 24px rgba(30,158,106,.18);
    animation:pop .32s cubic-bezier(.22,1.4,.36,1)}
  .opcion:active{transform:scale(.96)}
  .tarjeta-cliente{display:flex;align-items:center;gap:13px;width:100%;text-align:left;background:#fff;
    border:2.5px solid var(--borde);border-radius:22px;padding:16px;font-weight:900;font-size:17px}
  .tarjeta-cliente .ic{font-size:30px}
  .tarjeta-cliente small{display:block;color:var(--suave);font-weight:700;font-size:13px}
  .btn-mas{width:100%;background:#eef2f7;color:var(--azul);border-radius:16px;padding:15px;
    font-weight:900;font-size:16px;margin-top:16px}
  .mas-opciones{animation:entrar .35s cubic-bezier(.22,1,.36,1) both}
  .btn-gigante{width:100%;background:var(--verde);color:#fff;border-radius:22px;padding:23px 16px;
    font-size:25px;font-weight:900;margin-top:18px;box-shadow:0 14px 30px rgba(30,158,106,.4)}
  .btn-gigante:active{transform:scale(.98)}
  .btn-volver{width:100%;background:#fff;border:2px solid var(--borde);color:var(--texto);
    border-radius:18px;padding:16px;font-size:17px;font-weight:900;margin-top:11px}
  .btn-terminar{width:100%;background:#eef2f7;color:var(--azul);border-radius:22px;padding:20px 16px;
    font-size:21px;font-weight:900;margin-top:11px}
  .resumen-linea{text-align:center;color:var(--suave);font-weight:700;margin-top:10px;font-size:14px}

  /* ===== Premium Silicon Valley + pie fijo en modales ===== */
  :root{
    --sombra-suave:0 1px 2px rgba(15,23,42,.04),0 4px 12px rgba(15,76,126,.05),0 16px 36px rgba(15,76,126,.07);
    --sombra-alta:0 2px 4px rgba(15,23,42,.05),0 10px 24px rgba(15,76,126,.09),0 28px 56px rgba(15,76,126,.13);
    --luz:inset 0 1px 0 rgba(255,255,255,.9);
    --borde-fino:rgba(15,76,126,.10);
  }
  body{background:#f2f6fa;
    background-attachment:fixed;-webkit-font-smoothing:antialiased;text-rendering:optimizeLegibility}
  h1,h2,h3,.principal{letter-spacing:-.025em}
  .logo{border-radius:16px;box-shadow:0 12px 26px rgba(23,100,165,.34),var(--luz)}
  .badge{background:rgba(255,246,224,.85);border:1px solid rgba(183,121,31,.22);
    box-shadow:var(--sombra-suave);backdrop-filter:blur(8px)}

  /* Tarjetas base premium */
  .card,.item,.panel,.vacio,.producto,.opcion,.tarjeta-cliente{
    background:#ffffff;
    border:1px solid var(--borde-fino);border-radius:26px;
    box-shadow:var(--sombra-suave),var(--luz)}
  .grid .card{padding:18px}
  .grid .card .icono{width:48px;height:48px;border-radius:16px;display:grid;place-items:center;
    background:#e3eff8;box-shadow:var(--luz),0 6px 14px rgba(23,100,165,.12)}
  .grid .card .num{letter-spacing:-.045em;font-variant-numeric:tabular-nums}
  .avatar{background:#e3eff8;border-radius:18px;
    box-shadow:var(--luz),0 6px 14px rgba(23,100,165,.12)}
  .importe{letter-spacing:-.03em;font-variant-numeric:tabular-nums}
  .estado{border:1px solid rgba(15,23,42,.06)}
  .buscar{border:1px solid var(--borde-fino);border-radius:18px;box-shadow:var(--sombra-suave),var(--luz)}
  .chip{border:1px solid var(--borde-fino);box-shadow:0 1px 2px rgba(15,23,42,.04),var(--luz)}
  .chip.sel{background:#1764A5;border-color:transparent;
    box-shadow:0 10px 22px rgba(23,100,165,.30),var(--luz)}
  input.campo,textarea.campo{border:1px solid var(--borde-fino);border-radius:16px;
    box-shadow:inset 0 1px 3px rgba(15,23,42,.05)}
  .btn{background:#1764A5;
    box-shadow:0 10px 22px rgba(23,100,165,.28),var(--luz);border-radius:16px}
  .btn.verde{background:#1e9e6a;
    box-shadow:0 10px 22px rgba(30,158,106,.30),var(--luz)}
  .btn.sec{background:rgba(255,255,255,.9);border:1px solid var(--borde-fino);
    box-shadow:var(--sombra-suave),var(--luz)}
  .btn.rojo{box-shadow:var(--sombra-suave),var(--luz)}

  /* Hero VENDER: app millonaria */
  .hero-vender{border-radius:32px;padding:24px;border:1px solid rgba(255,255,255,.18);
    background:#1764A5;
    box-shadow:0 24px 52px rgba(15,76,126,.34),0 4px 14px rgba(15,76,126,.20),inset 0 1px 0 rgba(255,255,255,.35)}
  .hero-vender>*{position:relative;z-index:1}
  .hero-vender .monto{letter-spacing:-.05em;font-variant-numeric:tabular-nums;
    text-shadow:0 2px 18px rgba(0,0,0,.18)}
  .btn-vender{background:#1e9e6a;border-radius:24px;
    box-shadow:0 18px 38px rgba(10,90,55,.42),inset 0 1px 0 rgba(255,255,255,.45),
      inset 0 -2px 0 rgba(0,0,0,.12);letter-spacing:-.02em}
  .btn-vender:active{transform:scale(.975)}

  /* Tarjetas de producto POS */
  .producto{border-radius:28px;padding:18px;min-height:176px;
    transition:transform .22s cubic-bezier(.22,1,.36,1),box-shadow .25s ease,border-color .2s ease}
  .producto:active{transform:scale(.978)}
  .producto .icono-pos{width:58px;height:58px;border-radius:19px;position:relative;overflow:hidden;
    box-shadow:0 12px 24px rgba(15,23,42,.20),inset 0 1px 0 rgba(255,255,255,.45),
      inset 0 -10px 18px rgba(0,0,0,.16)}
  .producto .icono-pos::after{content:"";position:absolute;inset:0;
    background:transparent}
  .producto .nombre{font-size:17px;letter-spacing:-.02em;line-height:1.22}
  .producto .meta{align-self:flex-start;display:inline-block;background:#eef4f9;color:#4b6b84;
    border:1px solid rgba(23,100,165,.08);border-radius:999px;padding:4px 10px;
    font-size:11.5px;font-weight:800;letter-spacing:.01em;margin-top:7px}
  .producto .precio{font-size:33px;letter-spacing:-.05em;font-variant-numeric:tabular-nums;line-height:1.05}
  .producto .agregar{background:#e3eff8;border:1px solid rgba(23,100,165,.12);
    border-radius:16px;box-shadow:var(--luz)}
  .producto.en-carrito{border-color:transparent;background:#f2fbf6;
    box-shadow:0 0 0 2.5px var(--verde),0 18px 40px rgba(30,158,106,.20),var(--luz)}
  .producto .cant-grande{background:#1e9e6a;
    box-shadow:0 12px 26px rgba(30,158,106,.45),inset 0 1px 0 rgba(255,255,255,.45)}
  .producto .cantidad button{background:#e3eff8;
    box-shadow:var(--luz),0 6px 14px rgba(23,100,165,.14);border-radius:17px}
  .producto .cantidad .valor{font-variant-numeric:tabular-nums;letter-spacing:-.03em}
  @media(hover:hover){
    .producto:hover,.grid .card:hover,.item:hover{transform:translateY(-5px);box-shadow:var(--sombra-alta),var(--luz)}
    .producto.en-carrito:hover{box-shadow:0 0 0 2.5px var(--verde),0 24px 48px rgba(30,158,106,.24),var(--luz)}
    .opcion:hover{transform:translateY(-3px);box-shadow:var(--sombra-alta),var(--luz)}
  }

  /* Barra inferior de cristal */
  .barra-cobro .fila-barra,.barra-cobro .detalle-carrito{
    background:rgba(255,255,255,.84);backdrop-filter:blur(18px) saturate(1.5);
    -webkit-backdrop-filter:blur(18px) saturate(1.5);
    border:1px solid rgba(255,255,255,.75);border-radius:28px;
    box-shadow:0 24px 52px rgba(15,23,42,.20),0 4px 14px rgba(15,76,126,.10),var(--luz)}
  .barra-cobro .total-barra .cifra{letter-spacing:-.05em;font-variant-numeric:tabular-nums}
  .btn-cobrar{background:#1e9e6a;border-radius:21px;
    box-shadow:0 16px 34px rgba(30,158,106,.42),inset 0 1px 0 rgba(255,255,255,.45),
      inset 0 -2px 0 rgba(0,0,0,.12);letter-spacing:-.01em}
  .btn-detalle{background:rgba(234,243,250,.9);border:1px solid rgba(23,100,165,.12);box-shadow:var(--luz)}
  .nav-movil{background:rgba(255,255,255,.86);backdrop-filter:blur(18px) saturate(1.5);
    -webkit-backdrop-filter:blur(18px) saturate(1.5);border:1px solid rgba(255,255,255,.75);
    box-shadow:0 20px 44px rgba(15,23,42,.18),var(--luz)}
  .nav-movil button.activa{background:#1764A5}

  /* Pasos 1-2-3 refinados */
  .pasos{background:rgba(255,255,255,.72);border:1px solid var(--borde-fino);border-radius:999px;
    padding:7px 14px 7px 7px;box-shadow:var(--sombra-suave),var(--luz);backdrop-filter:blur(10px)}
  .paso .bola{background:#e8f0f7;box-shadow:var(--luz)}
  .paso.activo .bola{background:#1764A5;
    box-shadow:0 10px 22px rgba(23,100,165,.38),inset 0 1px 0 rgba(255,255,255,.4)}
  .paso.hecho .bola{background:#1e9e6a;
    box-shadow:0 10px 22px rgba(30,158,106,.34),inset 0 1px 0 rgba(255,255,255,.4)}
  .pasos .raya{background:#dde6ef}
  .pasos .raya.hecha{background:#1e9e6a}

  /* Cobrar / Facturar: elección premium */
  .total-gigante{background:#e6f5ec;border:1px solid rgba(30,158,106,.18);
    border-radius:28px;box-shadow:var(--sombra-suave),var(--luz)}
  .total-gigante .cifra{letter-spacing:-.05em;font-variant-numeric:tabular-nums}
  .opcion{border-radius:26px;padding:20px 12px}
  .opcion .ic{width:60px;height:60px;margin:0 auto 9px;border-radius:20px;display:grid;place-items:center;
    background:#e8f0f7;box-shadow:var(--luz),0 8px 18px rgba(23,100,165,.12)}
  .opcion.sel{border-color:transparent;background:#f2fbf6;
    box-shadow:0 0 0 2.5px var(--verde),0 18px 38px rgba(30,158,106,.20),var(--luz)}
  .opcion.sel .ic{background:#e6f5ec}
  .tarjeta-cliente{border-radius:24px}
  .tarjeta-cliente .ic{width:52px;height:52px;border-radius:17px;display:grid;place-items:center;
    background:#e3eff8;box-shadow:var(--luz)}
  .btn-mas{background:rgba(238,244,249,.9);border:1px solid var(--borde-fino);border-radius:18px;
    box-shadow:var(--sombra-suave),var(--luz)}
  .btn-gigante{background:#1e9e6a;border-radius:24px;
    box-shadow:0 18px 38px rgba(30,158,106,.40),inset 0 1px 0 rgba(255,255,255,.45),
      inset 0 -2px 0 rgba(0,0,0,.12);letter-spacing:-.01em}
  .btn-volver,.btn-terminar{background:rgba(255,255,255,.92);border:1px solid var(--borde-fino);
    border-radius:20px;box-shadow:var(--sombra-suave),var(--luz)}
  .btn-terminar{background:#e8f0f7}

  /* Modal premium + pie fijo siempre visible */
  .fondo-modal{background:rgba(10,25,40,.48);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px)}
  .modal{border-radius:32px 32px 0 0;padding:26px 26px 0;max-height:94dvh;
    box-shadow:0 32px 80px rgba(8,30,50,.35),var(--luz);border:1px solid rgba(255,255,255,.6)}
  @media(min-width:700px){.modal{border-radius:32px}}
  .modal h3{letter-spacing:-.03em}
  .modal{position:relative}
  .btn-tache{position:sticky;top:0;float:right;z-index:8;width:48px;height:48px;margin:-8px -8px 4px 10px;
    border:0;border-radius:50%;background:#eef3f8;color:#17324a;font-size:22px;font-weight:900;cursor:pointer;
    box-shadow:0 4px 14px rgba(23,50,74,.16);display:grid;place-items:center;line-height:1}
  .btn-tache:active{transform:scale(.93)}
  .pie-modal,.modal .acciones{position:sticky;bottom:0;z-index:6;
    margin:18px -26px 0;padding:14px 26px calc(16px + env(safe-area-inset-bottom));
    background:rgba(255,255,255,.92);backdrop-filter:blur(16px) saturate(1.4);
    -webkit-backdrop-filter:blur(16px) saturate(1.4);
    border-top:1px solid rgba(15,76,126,.10);
    box-shadow:0 -16px 36px rgba(15,76,126,.13)}
  .pie-modal .btn-gigante{margin-top:0}
  .pie-modal .aviso{margin:0 0 12px}
  .modal .acciones .btn{min-width:130px}

  /* E-ticket y factura premium */
  .ticket{border:1.5px dashed rgba(23,100,165,.35);border-radius:28px;
    background:#ffffff;
    box-shadow:var(--sombra-alta),var(--luz)}
  .factura-doc{border:1px solid var(--borde-fino);border-radius:26px;
    box-shadow:var(--sombra-suave),var(--luz)}
  .factura-doc h4{letter-spacing:.02em}
  .ok,.aviso{border-radius:18px;border:1px solid rgba(15,23,42,.05);box-shadow:var(--luz)}
  .totales{background:#f4f8fb;border:1px solid var(--borde-fino);
    border-radius:20px}
  @media(max-width:560px){
    .modal{padding:22px 18px 0}
    .pie-modal,.modal .acciones{margin:16px -18px 0;padding:12px 18px calc(14px + env(safe-area-inset-bottom))}
    .producto{min-height:166px;padding:15px}
    .producto .precio{font-size:29px}
    .hero-vender{padding:20px;border-radius:28px}
  }
  @media (prefers-reduced-motion: reduce){
    .producto:hover,.opcion:hover,.grid .card:hover,.item:hover{transform:none}
  }

  /* ===== Tarjetas ricas, emojis protagonistas y scroll premium ===== */
  html{scroll-behavior:smooth}
  .productos,.lista,.modal,.barra-cobro .detalle-carrito{
    scroll-behavior:smooth;overscroll-behavior:contain;-webkit-overflow-scrolling:touch;
    scrollbar-width:thin;scrollbar-color:#b9d4e8 transparent}
  .productos::-webkit-scrollbar,.lista::-webkit-scrollbar,.modal::-webkit-scrollbar,
  .barra-cobro .detalle-carrito::-webkit-scrollbar{width:6px;height:6px}
  .productos::-webkit-scrollbar-thumb,.lista::-webkit-scrollbar-thumb,
  .modal::-webkit-scrollbar-thumb,.barra-cobro .detalle-carrito::-webkit-scrollbar-thumb{
    background:#b9d4e8;border-radius:99px}
  .productos::-webkit-scrollbar-track,.lista::-webkit-scrollbar-track,
  .modal::-webkit-scrollbar-track{background:transparent}
  .productos,.lista{box-shadow:inset 0 -18px 18px -18px rgba(23,100,165,.35);
    border-radius:24px;scroll-padding-top:6px}
  #ultimasVentas{box-shadow:none}
  /* Chips que deslizan de lado con snap */
  #chipsCategorias,#filtrosVenta,#filtrosFactura,#chipsCatalogo{
    flex-wrap:nowrap;overflow-x:auto;scroll-snap-type:x proximity;
    -webkit-overflow-scrolling:touch;scrollbar-width:none;padding:2px 2px 8px;
    overscroll-behavior-x:contain}
  #chipsCategorias::-webkit-scrollbar,#filtrosVenta::-webkit-scrollbar,
  #filtrosFactura::-webkit-scrollbar,#chipsCatalogo::-webkit-scrollbar{display:none}
  #chipsCategorias .chip,#filtrosVenta .chip,#filtrosFactura .chip,#chipsCatalogo .chip{
    flex:0 0 auto;scroll-snap-align:start}
  .pista-scroll{display:none;width:fit-content;margin:8px auto 0;background:#e3eff8;
    color:var(--azul);font-weight:900;font-size:13px;border-radius:999px;padding:7px 14px;
    border:1px solid rgba(23,100,165,.14);animation:flotar 2.2s ease-in-out infinite}
  .pista-scroll.visible{display:block}

  /* Tarjeta POS con cabecera de color plano y emoji gigante */
  .producto{padding:0;overflow:hidden;min-height:196px}
  .producto .cabecera-pos{position:relative;display:grid;place-items:center;
    padding:20px 12px 14px;border-bottom:1px solid rgba(15,76,126,.07)}
  .producto .emoji-pos{font-size:56px;line-height:1.1;display:block;
    filter:drop-shadow(0 8px 12px rgba(15,23,42,.18))}
  .producto .cuerpo-pos{padding:13px 15px 15px;display:flex;flex-direction:column;flex:1}
  .producto .pills{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
  .producto .pill{background:#eef4f9;color:#4b6b84;border:1px solid rgba(23,100,165,.09);
    border-radius:999px;padding:4px 10px;font-size:11.5px;font-weight:800}
  .producto .pill.iva{background:#e2f4ea;color:#146c46;border-color:rgba(30,158,106,.16)}
  .producto .pill.stock-bajo{background:#fff6e0;color:#8a5d10;border-color:rgba(183,121,31,.25)}
  .producto .cant-grande{top:10px;right:10px;z-index:2}
  @keyframes popEmoji{0%{transform:scale(1)}40%{transform:scale(1.35) rotate(-6deg)}
    70%{transform:scale(.94)}100%{transform:scale(1)}}
  .producto .emoji-pos.pop-emoji{animation:popEmoji .5s cubic-bezier(.22,1.5,.36,1)}
  .producto .cant-grande.pop-emoji{animation:popEmoji .5s cubic-bezier(.22,1.5,.36,1)}
  .producto .agregar{font-size:17px;padding:14px}
  /* +/- siempre visibles aunque el titulo sea largo */
  .producto{display:flex;flex-direction:column;overflow:visible}
  .producto .nombre{overflow-wrap:anywhere;word-break:break-word}
  .producto .cuerpo-pos{min-width:0}
  .producto .cantidad{position:sticky;bottom:0;z-index:5;background:#f4fbf7;
    padding:8px 0 2px;margin-top:auto;flex:0 0 auto}
  .producto .cantidad button{flex:0 0 52px}
  .precios-rapidos{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
  .precio-rapido{border:2px solid var(--borde);background:#fff;color:var(--azul);
    font-weight:900;border-radius:999px;padding:7px 11px;font-size:15px}
  .precio-rapido.sel{border-color:var(--verde);background:#e2f4ea;color:#146c46}
  .linea .info{min-width:0;overflow-wrap:anywhere}
  .mini-cantidad{flex:0 0 auto}
  @media(max-width:560px){
    .producto{min-height:186px}
    .producto .emoji-pos{font-size:48px}
    .producto .cabecera-pos{padding:16px 10px 11px}
    .producto .cuerpo-pos{padding:11px 13px 13px}
  }

  /* Inicio, listas y elección con emojis que se entienden solos */
  .grid .card .icono{font-size:30px;width:56px;height:56px;border-radius:19px}
  .grid .card:nth-child(1) .icono{background:#e3eff8}
  .grid .card:nth-child(2) .icono{background:#e2f4ea}
  .grid .card:nth-child(3) .icono{background:#fff3d6}
  .grid .card:nth-child(4) .icono{background:#f3e8fd}
  .avatar{font-size:25px}
  .vacio .grande{font-size:56px;animation:flotar 3s ease-in-out infinite}
  .opcion .ic{font-size:38px;width:68px;height:68px;border-radius:22px}
  .tarjeta-cliente .ic{font-size:32px}
  .nav-movil .ic{font-size:23px}
  .nav-movil button.activa .ic{display:block;animation:pop .38s cubic-bezier(.22,1.5,.36,1)}
  .paso .emoji-paso{font-size:19px}
  .btn-vender{font-size:36px}
  @media (prefers-reduced-motion: reduce){
    html,.productos,.lista,.modal{scroll-behavior:auto}
    .pista-scroll,.vacio .grande{animation:none}
  }
  /* ===== Paso 1 compacto: COBRAR siempre visible, sin scroll de página ===== */
  body[data-vista="vender"] .app{height:100dvh;display:flex;flex-direction:column;
    padding-top:10px;padding-bottom:10px}
  body[data-vista="vender"] header{flex:0 0 auto}
  body[data-vista="vender"] header{margin:0 0 8px;gap:9px}
  body[data-vista="vender"] .logo{width:40px;height:40px;font-size:20px;border-radius:13px}
  body[data-vista="vender"] h1{font-size:20px}
  body[data-vista="vender"] .sub{display:none}
  body[data-vista="vender"] .badge{padding:6px 10px;font-size:11px}
  body[data-vista="vender"] .btn-ajustes{padding:8px 11px;font-size:19px}
  /* La rejilla termina ANTES de la barra fija: se reserva su alto real
     (bottom 16 + fila ~80 + margen 16 = 112) y el resto es rejilla flexible. */
  #sec-vender.activa{display:flex;flex-direction:column;flex:1;min-height:0;
    padding-bottom:112px}
  #sec-vender .pasos,#selectorSucursalVender,.fila-buscar,#sec-vender .chips{flex:0 0 auto}
  #sec-vender .pasos{margin:0 0 8px;padding:5px 12px 5px 5px}
  #sec-vender .paso .bola{width:32px;height:32px;flex-basis:32px;font-size:15px}
  #selectorSucursalVender .selector-sucursal{margin:0 0 8px;padding:7px 10px;
    border-radius:17px;gap:10px}
  #selectorSucursalVender .selector-sucursal .emoji-suc{font-size:25px;width:40px;height:40px;
    flex-basis:40px;border-radius:13px}
  #selectorSucursalVender .selector-sucursal b{font-size:16px;line-height:1.15}
  #selectorSucursalVender .selector-sucursal small{font-size:12px;display:block;
    white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:46vw}
  #selectorSucursalVender .selector-sucursal .cambiar{padding:7px 11px;font-size:14px}
  .fila-buscar{display:flex;gap:8px;align-items:stretch;margin-bottom:8px}
  .fila-buscar .buscar{flex:1;min-width:0;margin:0;padding:11px 14px}
  .fila-buscar .btn-escanear{width:54px;flex:0 0 54px;margin:0;padding:0;font-size:25px;
    border-radius:15px;display:grid;place-items:center}
  #sec-vender .chips{margin:0 0 8px;padding-bottom:4px}
  #sec-vender .chip{padding:7px 12px}
  #sec-vender .productos{flex:1 1 auto;min-height:0;max-height:none;align-content:start;
    overflow-y:auto;padding:2px 2px 16px;scroll-padding-bottom:16px}
  /* Tarjeta POS compacta: la primera fila cabe completa con Agregar,
     sin scroll, aun con chip de stock bajo. */
  #sec-vender .producto{min-height:0}
  #sec-vender .producto .cabecera-pos{padding:10px 10px 7px}
  #sec-vender .producto .emoji-pos{font-size:44px}
  #sec-vender .producto .cuerpo-pos{padding:9px 13px 11px}
  #sec-vender .producto .nombre{font-size:15.5px;line-height:1.15}
  #sec-vender .producto .pills{flex-wrap:nowrap;overflow:hidden;gap:4px;margin-top:6px}
  #sec-vender .producto .pill{flex:0 0 auto;padding:3px 7px;font-size:10px;white-space:nowrap}
  #sec-vender .producto .pill:first-child,#sec-vender .producto .pill.marca{display:none}
  /* La categoría cede espacio; stock e IVA siempre completos. */
  #sec-vender .producto .pill.cat{flex:0 1 auto;min-width:0;overflow:hidden;text-overflow:ellipsis}
  #sec-vender .producto .precio{font-size:27px;padding-top:5px}
  #sec-vender .producto .agregar{padding:9px;margin-top:5px;font-size:15.5px}
  #sec-vender .producto .cantidad{margin-top:5px}
  #sec-vender .producto .cantidad button{width:44px;height:44px}
  #sec-vender .pista-scroll{position:relative;z-index:3;flex:0 0 auto;
    margin:-40px auto 4px;pointer-events:none}
  .barra-cobro .fila-barra{padding:10px}
  .barra-cobro .total-barra .cifra{font-size:30px}
  .btn-cobrar{padding:16px 22px;font-size:22px}
  @media(max-width:760px){
    body[data-vista="vender"] .app{padding:10px 12px 8px}
    /* Móvil: barra bottom 92 (sobre la nav) + fila ~74 + margen 12 = 178 */
    #sec-vender.activa{padding-bottom:178px}
    #sec-vender .producto{min-height:0}
    #sec-vender .producto .cabecera-pos{padding:8px 8px 6px}
    #sec-vender .producto .emoji-pos{font-size:38px}
    #sec-vender .producto .cuerpo-pos{padding:8px 11px 10px}
    #sec-vender .producto .precio{font-size:24px}
    #sec-vender .producto .agregar{padding:8px;font-size:14.5px}
    .barra-cobro .total-barra .cifra{font-size:25px}
    .btn-cobrar{padding:15px 16px;font-size:19px}
  }
  /* E-ticket compacto: sucursal arriba, junto a folio/total */
  .modal .exito-check{width:72px;height:72px;margin:0 auto 6px}
  .modal .exito-check svg{width:72px;height:72px}
  .ticket{padding:14px 14px 6px}
  .ticket .sucursal-ticket{display:inline-block;background:#e3eff8;color:var(--azul);
    border:1px solid rgba(23,100,165,.14);border-radius:999px;padding:5px 13px;
    font-weight:900;font-size:15px;margin:7px 0 3px}
  .ticket .qr{width:158px;height:158px;margin:8px auto 2px}

  .badge-sync{margin-left:auto;background:#e3eff8;color:var(--azul);border:1px solid rgba(23,100,165,.16);
    border-radius:999px;padding:8px 14px;font-weight:900;font-size:13.5px;white-space:nowrap}
  .badge-sync.ok{background:var(--verde-suave);color:#14714a;border-color:rgba(30,158,106,.25)}
  .badge-sync.aviso{background:var(--ambar-suave);color:var(--ambar);border-color:rgba(183,121,31,.3)}
  .btn-salir{background:#fff;border:1px solid var(--borde);border-radius:16px;padding:10px 14px;font-weight:900}
  .login-emoji{font-size:72px;text-align:center;line-height:1.1}

  /* ===== Experiencia móvil tipo app (≤720px): menú inferior fijo,
     limpio, accesible y usable. Escritorio intacto. ===== */
  @media(min-width:721px){.barra-cobro{bottom:16px}}
  .nav-movil{transition:transform .28s cubic-bezier(.22,1,.36,1)}
  body.modal-abierto .nav-movil{transform:translateY(115%);pointer-events:none}
  @media(max-width:720px){
    html{-webkit-text-size-adjust:100%}
    body{font-size:16px;overflow-x:hidden}
    .app{padding:12px 14px calc(108px + env(safe-area-inset-bottom))}
    /* Encabezado compacto: título en una línea, estado en la segunda */
    header{gap:10px;margin:2px 0 14px;flex-wrap:wrap}
    .logo{width:42px;height:42px;font-size:21px;border-radius:13px;flex:0 0 42px}
    header>div:nth-child(2){flex:1;min-width:0}
    h1{font-size:20px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .sub{display:none}
    .btn-ajustes{margin-left:0;width:52px;height:52px;padding:0;display:grid;place-items:center;border-radius:16px}
    .badge{order:5;margin-left:0;font-size:11px;padding:7px 10px;letter-spacing:.02em}
    .badge-sync{order:6;margin-left:0;font-size:12.5px;padding:8px 11px;max-width:100%;
      overflow:hidden;text-overflow:ellipsis}
    .btn-salir{order:7;margin-left:auto;min-height:44px;padding:9px 13px;border-radius:14px;font-size:15px}
    /* Inicio más limpio: aire, hero claro y accesos compactos */
    .hero-vender{padding:19px;border-radius:27px}
    .hero-vender .monto{font-size:37px}
    .hero-vender .nota{font-size:15px}
    .btn-vender{font-size:27px;padding:20px 14px;border-radius:21px;margin-top:14px}
    .selector-sucursal{min-height:66px;padding:10px 13px;border-radius:19px;margin:12px 0 2px}
    .selector-sucursal .emoji-suc{width:46px;height:46px;flex-basis:46px;font-size:27px;border-radius:15px}
    .selector-sucursal b{font-size:17px}
    .selector-sucursal small{font-size:14px}
    .selector-sucursal .cambiar{padding:10px 12px;font-size:14.5px}
    .resumen-sucursales{display:flex;overflow-x:auto;gap:10px;padding:4px 2px 8px;
      scrollbar-width:none;-webkit-overflow-scrolling:touch;overscroll-behavior-x:contain}
    .resumen-sucursales::-webkit-scrollbar{display:none}
    .mini-sucursal{flex:0 0 152px}
    .grid{grid-template-columns:repeat(3,1fr);gap:10px;margin:12px 0 4px}
    .grid .card{padding:13px 11px;border-radius:21px;min-height:104px}
    .grid .card .icono{width:44px;height:44px;font-size:24px;border-radius:15px}
    .grid .card .num{font-size:21px;margin:7px 0 1px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .grid .card .lab{font-size:13.5px;line-height:1.2}
    .fila-titulo{margin:18px 0 11px;gap:9px}
    .fila-titulo h2{font-size:20px}
    /* Listas con scroll natural de página, texto legible */
    .lista{max-height:none;overflow:visible;gap:11px;box-shadow:none}
    .item{min-height:74px;padding:14px;border-radius:21px}
    .principal{font-size:16.5px}
    .detalle{font-size:15px;line-height:1.35}
    .importe{font-size:19px}
    .vacio{padding:30px 18px;font-size:15.5px}
    /* Controles grandes y sin zoom en iOS */
    input,textarea,select{font-size:16px}
    .buscar{min-height:56px;padding:14px 16px;border-radius:17px}
    .btn{min-height:52px;padding:13px 16px;font-size:16px;border-radius:16px}
    .chip{min-height:52px;padding:12px 16px;font-size:15.5px}
    .chips{flex-wrap:nowrap;overflow-x:auto;scrollbar-width:none;padding:2px 2px 9px;
      -webkit-overflow-scrolling:touch;overscroll-behavior-x:contain}
    .chips::-webkit-scrollbar{display:none}
    .chip{flex:0 0 auto}
    .mini-cantidad button{width:48px;height:48px}
    .opcion{min-height:104px;font-size:16.5px}
    .tarjeta-cliente{min-height:72px}
    button:active{transform:scale(.975)}
    button:focus-visible,input:focus-visible,textarea:focus-visible{
      outline:3px solid #1764A5;outline-offset:3px}
    /* Vender: la barra de cobro vive sobre el menú, nada tapado */
    body[data-vista="vender"] .app{padding:10px 12px 8px}
    body[data-vista="vender"] header{margin-bottom:9px}
    body[data-vista="vender"] .badge{display:none}
    body[data-vista="vender"] .badge-sync{order:5}
    #sec-vender.activa{padding-bottom:calc(172px + env(safe-area-inset-bottom))}
    .barra-cobro{left:10px;right:10px;bottom:calc(78px + env(safe-area-inset-bottom))}
    .productos{gap:10px}
    /* Menú inferior fijo tipo app */
    .tabs{display:none}
    .nav-movil{display:grid;grid-template-columns:repeat(5,1fr);position:fixed;
      left:0;right:0;bottom:0;z-index:40;background:#ffffff;
      border:0;border-top:1px solid var(--borde);border-radius:0;
      box-shadow:0 -10px 30px rgba(15,23,42,.13);
      padding:7px 8px calc(7px + env(safe-area-inset-bottom));
      backdrop-filter:none;-webkit-backdrop-filter:none;overflow:visible}
    .nav-movil button{position:relative;display:flex;flex-direction:column;align-items:center;
      justify-content:center;gap:1px;min-height:58px;padding:5px 2px 8px;border-radius:18px;
      background:transparent;color:#52677c;font-size:13px;font-weight:800;line-height:1.15;
      box-shadow:none}
    .nav-movil .ic{display:block;font-size:23px;line-height:1.15;margin:0}
    .nav-movil button.activa{background:#e3eff8;color:var(--azul-osc);
      box-shadow:inset 0 0 0 1.5px rgba(23,100,165,.28)}
    .nav-movil button.activa::after{content:"";position:absolute;bottom:3px;left:50%;
      width:6px;height:6px;border-radius:50%;background:var(--azul);transform:translateX(-50%)}
    .nav-movil button.activa .tx{font-weight:900}
    /* Botón central Vender: elevado, verde, protagonista */
    .nav-movil .nav-vender{color:#14714a;overflow:visible}
    .nav-movil .nav-vender .ic{display:grid;place-items:center;width:56px;height:56px;
      margin-top:-27px;border-radius:50%;background:var(--verde);color:#fff;font-size:27px;
      border:4px solid #ffffff;box-shadow:0 12px 26px rgba(30,158,106,.42)}
    .nav-movil .nav-vender .tx{font-weight:900;font-size:13.5px}
    .nav-movil .nav-vender.activa{background:transparent;box-shadow:none;color:#14714a}
    .nav-movil .nav-vender.activa .ic{box-shadow:0 0 0 3px rgba(23,100,165,.55),
      0 12px 26px rgba(30,158,106,.42)}
    .nav-movil .nav-vender.activa::after{background:var(--verde)}
    .nav-movil button:active{transform:scale(.94)}
    .nav-movil .nav-vender:active .ic{transform:scale(.93)}
  }
  /* ===== Menú inferior también en PC: dock centrado elegante ===== */
  @media(min-width:721px){
    .app{padding-bottom:128px}
    .nav-movil{display:grid;grid-template-columns:repeat(5,1fr);position:fixed;
      left:50%;right:auto;bottom:14px;transform:translateX(-50%);
      width:min(560px,calc(100vw - 32px));z-index:40;
      background:rgba(255,255,255,.92);backdrop-filter:blur(18px) saturate(1.5);
      -webkit-backdrop-filter:blur(18px) saturate(1.5);
      border:1px solid var(--borde);border-radius:26px;
      box-shadow:0 22px 48px rgba(15,23,42,.18),0 4px 14px rgba(15,76,126,.10);
      padding:7px 8px;overflow:visible}
    body.modal-abierto .nav-movil{transform:translate(-50%,150%)}
    .nav-movil button{position:relative;display:flex;flex-direction:column;align-items:center;
      justify-content:center;gap:1px;min-height:58px;padding:5px 2px 8px;border-radius:19px;
      background:transparent;color:#52677c;font-size:13px;font-weight:800;line-height:1.15;
      box-shadow:none;transition:background .18s ease,color .18s ease,transform .18s ease}
    .nav-movil .ic{display:block;font-size:23px;line-height:1.15;margin:0;
      transition:transform .18s ease}
    .nav-movil button:hover{background:#eef5fb;color:var(--azul-osc)}
    .nav-movil button:hover .ic{transform:translateY(-2px)}
    .nav-movil button:active{transform:scale(.95)}
    .nav-movil button.activa{background:#e3eff8;color:var(--azul-osc);
      box-shadow:inset 0 0 0 1.5px rgba(23,100,165,.28)}
    .nav-movil button.activa::after{content:"";position:absolute;bottom:3px;left:50%;
      width:6px;height:6px;border-radius:50%;background:var(--azul);transform:translateX(-50%)}
    .nav-movil button.activa .tx{font-weight:900}
    .nav-movil .nav-vender{color:#14714a;overflow:visible}
    .nav-movil .nav-vender:hover{background:transparent;color:#14714a}
    .nav-movil .nav-vender .ic{display:grid;place-items:center;width:56px;height:56px;
      margin-top:-27px;border-radius:50%;background:var(--verde);color:#fff;font-size:27px;
      border:4px solid #ffffff;box-shadow:0 12px 26px rgba(30,158,106,.42)}
    .nav-movil .nav-vender:hover .ic{transform:translateY(-3px) scale(1.04)}
    .nav-movil .nav-vender .tx{font-weight:900;font-size:13.5px}
    .nav-movil .nav-vender.activa{background:transparent;box-shadow:none;color:#14714a}
    .nav-movil .nav-vender.activa .ic{box-shadow:0 0 0 3px rgba(23,100,165,.55),
      0 12px 26px rgba(30,158,106,.42)}
    .nav-movil .nav-vender.activa::after{background:var(--verde)}
    /* La barra de cobro vive sobre el dock, nada tapado */
    .barra-cobro{bottom:104px}
    #sec-vender.activa{padding-bottom:200px}
  }
  @media(max-width:720px) and (prefers-reduced-motion:reduce){
    .nav-movil,body.modal-abierto .nav-movil{transition:none}
    button:active,.nav-movil button:active{transform:none}
  }
  /* ===== Scroll y tarjetas: ajuste fino visual (2026-12-28) ===== */
  html{scroll-padding-top:14px;scroll-padding-bottom:calc(96px + env(safe-area-inset-bottom))}
  body{overscroll-behavior-y:none}
  .app{overflow-x:clip}
  .productos,.lista,.modal,.chips,.tabs,.resumen-sucursales,.barra-cobro .detalle-carrito{
    -webkit-overflow-scrolling:touch;scroll-behavior:smooth;overscroll-behavior:contain;
    scrollbar-width:thin;scrollbar-color:#a9c8df transparent;scroll-padding:8px}
  .productos::-webkit-scrollbar,.lista::-webkit-scrollbar,.modal::-webkit-scrollbar,
  .barra-cobro .detalle-carrito::-webkit-scrollbar{width:5px;height:5px}
  .productos::-webkit-scrollbar-thumb,.lista::-webkit-scrollbar-thumb,
  .modal::-webkit-scrollbar-thumb,.barra-cobro .detalle-carrito::-webkit-scrollbar-thumb{
    background:#a9c8df;border-radius:99px;border:1px solid transparent;background-clip:padding-box}
  .productos::-webkit-scrollbar-thumb:hover,.lista::-webkit-scrollbar-thumb:hover,
  .modal::-webkit-scrollbar-thumb:hover{background:#7fb0d4;background-clip:padding-box}
  .chips,.tabs,.resumen-sucursales{scroll-snap-type:x proximity;scroll-padding-left:4px;
    scrollbar-width:none}
  .chips::-webkit-scrollbar,.tabs::-webkit-scrollbar,
  .resumen-sucursales::-webkit-scrollbar{display:none}
  .chips>* ,.tabs>* ,.resumen-sucursales>*{scroll-snap-align:start}
  .modal{scroll-padding-bottom:96px}
  .lista .item,.productos .producto{scroll-margin:8px}
  .pista-scroll{box-shadow:0 8px 20px rgba(23,100,165,.16);backdrop-filter:blur(8px);
    -webkit-backdrop-filter:blur(8px);background:rgba(227,239,248,.92);font-size:12.5px;
    padding:6px 12px;opacity:.96}

  /* Mismo lenguaje en todas las tarjetas: icono en círculo plano suave,
     título fuerte, dato grande, sombra en capas y aire generoso. */
  .card,.item,.producto,.opcion,.tarjeta-cliente,.tarjeta-sucursal,.mini-sucursal,.panel{
    transition:transform .2s cubic-bezier(.22,1,.36,1),box-shadow .24s ease,border-color .2s ease}
  .grid .card .icono,.avatar,.opcion .ic,.tarjeta-cliente .ic,
  .tarjeta-sucursal .emoji-suc,.selector-sucursal .emoji-suc{border-radius:50%}
  .avatar{width:54px;height:54px;flex-basis:54px;background:#e3eff8;
    box-shadow:var(--luz),0 7px 16px rgba(23,100,165,.13)}
  .item{gap:15px}
  .item .principal{font-weight:900;letter-spacing:-.015em}
  .item .importe{font-size:20px;font-weight:900}
  .grid .card .lab{font-weight:850;color:#486176}
  .mini-sucursal{border:1px solid var(--borde-fino);border-radius:22px;padding:14px 15px;
    box-shadow:var(--sombra-suave),var(--luz)}
  .mini-sucursal .monto-suc{font-variant-numeric:tabular-nums}
  .tarjeta-sucursal{border:1.5px solid var(--borde-fino);box-shadow:var(--sombra-suave),var(--luz)}
  .tarjeta-sucursal.actual{border-color:transparent;background:#f2fbf6;
    box-shadow:0 0 0 2.5px var(--verde),0 16px 36px rgba(30,158,106,.17),var(--luz)}
  .producto .cabecera-pos{padding-top:16px}
  .producto .emoji-pos{width:76px;height:76px;display:grid;place-items:center;border-radius:50%;
    background:rgba(255,255,255,.72);box-shadow:var(--luz),0 10px 22px rgba(15,23,42,.13)}
  #sec-vender .producto .emoji-pos{width:62px;height:62px}
  .producto .nombre{font-weight:900}
  .producto .pill{font-size:11px;padding:4px 9px;color:#3f5d75}
  .producto.en-carrito{box-shadow:0 0 0 3px var(--verde),0 18px 40px rgba(30,158,106,.20),var(--luz)}
  .opcion.sel{box-shadow:0 0 0 3px var(--verde),0 18px 38px rgba(30,158,106,.20),var(--luz)}
  button.card:active,button.item:active,button.tarjeta-sucursal:active,
  button.mini-sucursal:active,button.opcion:active,button.tarjeta-cliente:active{transform:scale(.982)}
  button.card:focus-visible,button.item:focus-visible,.producto:focus-visible,
  button.tarjeta-sucursal:focus-visible,button.mini-sucursal:focus-visible,
  button.opcion:focus-visible,button.tarjeta-cliente:focus-visible{
    outline:3px solid #1764A5;outline-offset:3px}
  @media(hover:hover){
    .tarjeta-sucursal:hover,.mini-sucursal:hover,.tarjeta-cliente:hover{
      transform:translateY(-3px);box-shadow:var(--sombra-alta),var(--luz)}
    .tarjeta-sucursal.actual:hover{box-shadow:0 0 0 2.5px var(--verde),
      0 22px 44px rgba(30,158,106,.20),var(--luz)}
  }
  @media(max-width:720px){
    .avatar{width:52px;height:52px;flex-basis:52px}
    .item{padding:15px}
    #sec-vender .producto .emoji-pos{width:54px;height:54px}
    .grid .card .icono{border-radius:50%}
  }
  @media (prefers-reduced-motion: reduce){
    html,.productos,.lista,.modal,.chips,.tabs,.resumen-sucursales{scroll-behavior:auto}
    .card,.item,.producto,.opcion,.tarjeta-cliente,.tarjeta-sucursal,.mini-sucursal{transition:none}
    button.card:active,button.item:active,button.tarjeta-sucursal:active,
    button.mini-sucursal:active,button.opcion:active,button.tarjeta-cliente:active{transform:none}
    .producto .emoji-pos.pop-emoji,.producto .cant-grande.pop-emoji{animation:none}
  }
  .campo-clave{position:relative}
  .campo-clave input.campo{width:100%;padding-right:64px}
  .btn-ojito{position:absolute;right:6px;top:50%;transform:translateY(-50%);
    width:52px;height:52px;min-height:52px;border-radius:14px;font-size:24px;
    display:grid;place-items:center;background:var(--verde-suave);color:var(--azul-osc)}
  .btn-ojito:active{transform:translateY(-50%) scale(.96)}
  .btn-ojito:focus-visible{outline:3px solid var(--azul);outline-offset:2px}
  .ayuda{color:var(--suave);font-size:14px;margin:6px 2px 0;line-height:1.45}
  body.rol-cajero .solo-admin{display:none!important}

  /* ===== Cobrar/Facturar/e-ticket de una, sin scroll ===== */
  .modal{padding:18px 20px}
  .pasos{margin:0 0 8px}
  .paso{font-size:14px;gap:6px}
  .paso .bola{width:30px;height:30px;flex-basis:30px;font-size:15px}
  .total-gigante{display:flex;align-items:center;justify-content:center;gap:14px;flex-wrap:wrap;
    padding:10px 14px;margin:2px 0 8px;border-radius:18px;text-align:left}
  .total-gigante .lab{font-size:13px}
  .total-gigante .cifra{font-size:38px;line-height:1}
  .total-gigante .desglose{font-size:13px;width:100%;text-align:center}
  .pregunta{font-size:16px;margin:10px 0 6px}
  .opciones{gap:8px}
  .opcion{display:flex;align-items:center;justify-content:center;gap:8px;flex-wrap:wrap;
    padding:10px 8px;min-height:56px;border-radius:16px;font-size:15px;line-height:1.15}
  .opcion .ic{display:inline;font-size:24px;margin:0}
  .opcion small{display:inline;font-size:12px;margin:0}
  .tarjeta-cliente{padding:10px 14px;min-height:56px;border-radius:16px;font-size:16px;gap:10px}
  .tarjeta-cliente .ic{font-size:24px}
  .btn-mas{padding:11px;min-height:48px;margin-top:10px;border-radius:14px}
  .btn-gigante{padding:16px;font-size:21px;margin-top:10px;border-radius:18px;min-height:60px}
  .btn-volver{padding:11px;font-size:15px;margin-top:8px;min-height:48px;border-radius:14px}
  .btn-terminar{padding:14px;font-size:18px;margin-top:8px;min-height:56px;border-radius:16px}
  .ok{padding:10px 14px;margin:8px 0}
  .ticket{padding:14px;margin:8px 0}
  .ticket .qr{width:150px;height:150px}
  .exito-check{width:64px;height:64px;margin:2px auto}
  @media(max-width:560px){
    .modal{padding:14px 14px 16px}
    .total-gigante .cifra{font-size:32px}
    .opciones.tres{grid-template-columns:repeat(3,1fr)}
    .opcion{font-size:13px;padding:8px 4px;min-height:54px;gap:4px}
    .opcion .ic{font-size:20px}
    .opcion small{display:none}
    .ticket .qr{width:128px;height:128px}
  }
  /* Cobrar de una: cliente junto al total y pie en una fila */
  .cobrar-compacto .total-gigante{padding:8px 12px;margin-bottom:8px}
  .cobrar-compacto .fila-cliente{display:flex;gap:8px;align-items:stretch}
  .cobrar-compacto .fila-cliente .tarjeta-cliente{flex:1;min-width:0;min-height:54px;padding:7px 12px}
  .cobrar-compacto .tarjeta-cliente .ic{width:42px;height:42px;flex:0 0 42px}
  .cobrar-compacto .sucursal-pill{display:flex;align-items:center;max-width:38%;padding:7px 12px;
    border-radius:16px;background:var(--verde-suave);color:#146c46;font-weight:800;font-size:13.5px;
    white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .cobrar-compacto .pregunta{margin:9px 0 5px}
  .cobrar-compacto .opcion{min-height:54px;padding:8px 6px}
  .cobrar-compacto .opciones.tres{grid-template-columns:repeat(5,1fr)}
  .cobrar-compacto .opciones.tres .opcion{flex-direction:column;gap:2px;font-size:12.5px}
  .cobrar-compacto .btn-mas{min-height:46px;padding:9px;margin-top:9px}
  .cobrar-compacto .pie-modal{display:flex;flex-wrap:wrap;gap:10px;align-items:stretch;
    margin:10px -20px -18px;padding:10px 20px 12px}
  .cobrar-compacto #errorPago{flex:1 1 100%}
  .cobrar-compacto #errorPago:empty{display:none}
  .cobrar-compacto .pie-modal .btn-gigante{flex:1;margin:0;min-height:60px}
  .cobrar-compacto .pie-modal .btn-volver{flex:0 0 31%;width:auto;margin:0;min-height:60px}
  @media(max-width:560px){
    .cobrar-compacto .opciones.tres{grid-template-columns:repeat(3,1fr)}
    .cobrar-compacto .sucursal-pill{max-width:34%;font-size:12px;padding:7px 9px}
    .cobrar-compacto .pie-modal{margin:10px -14px -16px;padding:10px 14px 12px}
  }
  /* PC: la última tarjeta queda completa sobre el dock */
  @media(min-width:721px){
    .app{padding-bottom:172px}
    html{scroll-padding-bottom:172px}
  }
  /* Venta en 3 toques / factura en 1 */
  .btn-rapida{background:#fff3d6;color:#7a5200;border:2px solid #f9ab00;border-radius:20px;
    padding:16px 14px;font-size:17px;font-weight:900;white-space:nowrap;min-height:60px;
    box-shadow:0 10px 22px rgba(249,171,0,.28)}
  .btn-rapida:active{transform:scale(.97)}
  .pill.favorito{background:#fff3d6;color:#7a5200}
  .interruptor{display:flex;align-items:center;gap:14px;width:100%;text-align:left;background:#fff;
    border:2px solid var(--borde-fino);border-radius:20px;padding:14px 16px;margin:12px 0;font-weight:900}
  .interruptor .pista{margin-left:auto;flex:0 0 62px;width:62px;height:36px;border-radius:999px;
    background:#cbd5e1;position:relative;transition:background .2s ease}
  .interruptor .pista::after{content:"";position:absolute;top:4px;left:4px;width:28px;height:28px;
    border-radius:50%;background:#fff;box-shadow:0 2px 8px rgba(15,23,42,.25);transition:left .2s ease}
  .interruptor[aria-checked="true"] .pista{background:#1e9e6a}
  .interruptor[aria-checked="true"] .pista::after{left:30px}
  .interruptor small{display:block;color:var(--suave);font-weight:700;margin-top:2px}
  @media(max-width:560px){
    .barra-cobro .fila-barra{gap:7px;padding:9px}
    .barra-cobro .total-barra .lab{display:none}
    .barra-cobro .total-barra .cifra{font-size:23px}
    .btn-rapida{font-size:14.5px;padding:13px 9px;min-height:56px}
    .btn-cobrar{font-size:18px;padding:15px 12px;min-height:56px}
    .btn-detalle{padding:12px 8px;font-size:13px}
  }

  /* ===== Tour guiado 🧭 con Buri 🐒 ===== */
  .btn-tour-fijo{position:fixed;right:calc(24px + env(safe-area-inset-right));bottom:104px;z-index:46;
    display:flex;align-items:center;gap:8px;min-height:56px;padding:12px 20px;
    background:var(--azul);color:#fff;border:2px solid #fff;border-radius:999px;
    font-size:17px;font-weight:900;box-shadow:0 14px 32px rgba(23,100,165,.40);
    transition:transform .18s ease,background .18s ease}
  .btn-tour-fijo:hover{background:var(--azul-osc);transform:translateY(-2px)}
  .btn-tour-fijo:active{transform:scale(.95)}
  .btn-tour-fijo .mono{font-size:24px;line-height:1}
  body[data-vista="vender"] .btn-tour-fijo{bottom:212px}
  @media(max-width:720px){
    .btn-tour-fijo{right:calc(18px + env(safe-area-inset-right));bottom:calc(92px + env(safe-area-inset-bottom));
      min-height:56px;padding:11px 17px;font-size:16px}
    body[data-vista="vender"] .btn-tour-fijo{bottom:calc(182px + env(safe-area-inset-bottom))}
  }
  .tour-capa{position:fixed;inset:0;z-index:120}
  .tour-capa[hidden],.tour-oferta[hidden]{display:none!important}
  .tour-velo{position:absolute;inset:0;background:rgba(10,25,40,.55)}
  .tour-foco{position:fixed;border:4px solid #f9ab00;border-radius:24px;pointer-events:none;
    box-shadow:0 0 0 9999px rgba(10,25,40,.55),0 0 0 6px rgba(249,171,0,.35);
    transition:left .35s ease,top .35s ease,width .35s ease,height .35s ease;
    animation:tourPulso 1.4s ease-in-out infinite}
  @keyframes tourPulso{0%,100%{box-shadow:0 0 0 9999px rgba(10,25,40,.55),0 0 0 4px rgba(249,171,0,.55)}
    50%{box-shadow:0 0 0 9999px rgba(10,25,40,.55),0 0 0 12px rgba(249,171,0,.15)}}
  .tour-flecha{position:fixed;font-size:34px;pointer-events:none;transform:translateX(-50%);
    animation:tourFlecha 1s ease-in-out infinite;filter:drop-shadow(0 4px 8px rgba(0,0,0,.35))}
  @keyframes tourFlecha{0%,100%{margin-top:0}50%{margin-top:9px}}
  .tour-tarjeta{position:fixed;left:50%;transform:translateX(-50%);
    width:min(520px,calc(100vw - 24px));background:#fff;border-radius:28px;
    padding:20px 22px 18px;box-shadow:0 26px 60px rgba(10,25,40,.38);
    animation:entrar .35s cubic-bezier(.22,1,.36,1) both}
  .tour-tarjeta.abajo{bottom:calc(16px + env(safe-area-inset-bottom))}
  .tour-tarjeta.arriba{top:16px}
  .tour-tarjeta.centro{top:50%;transform:translate(-50%,-50%)}
  .tour-cabeza{display:flex;gap:14px;align-items:flex-start}
  .tour-mono{flex:0 0 64px;width:64px;height:64px;border-radius:50%;background:#fff3d6;
    display:grid;place-items:center;font-size:38px;box-shadow:inset 0 0 0 2px #f9ab00}
  .tour-tarjeta h3{margin:2px 0 4px;font-size:24px;line-height:1.15}
  .tour-tarjeta p{margin:0;color:#3d5269;font-size:16.5px;line-height:1.45;font-weight:600}
  .tour-tache{position:absolute;top:10px;right:10px;width:48px;height:48px;border-radius:50%;
    background:#eef5fb;color:var(--azul-osc);font-size:20px;font-weight:900}
  .tour-puntos{display:flex;gap:6px;justify-content:center;margin:16px 0 4px;flex-wrap:wrap}
  .tour-puntos i{width:9px;height:9px;border-radius:50%;background:#cbd5e1}
  .tour-puntos i.on{background:var(--azul);transform:scale(1.35)}
  .tour-botones{display:flex;gap:10px;margin-top:14px}
  .tour-botones .btn{flex:1;min-height:56px;font-size:16.5px;border-radius:18px}
  .tour-saltar{display:block;margin:10px auto 0;background:transparent;color:#52677c;
    font-weight:800;font-size:15px;padding:10px 16px;min-height:48px}
  .tour-oferta{position:fixed;left:50%;transform:translateX(-50%);
    bottom:calc(96px + env(safe-area-inset-bottom));z-index:110;
    width:min(480px,calc(100vw - 24px));background:#fff;border-radius:28px;
    padding:20px 22px;box-shadow:0 26px 60px rgba(10,25,40,.35);
    border:2px solid #f9ab00;animation:entrar .4s cubic-bezier(.22,1,.36,1) both}
  @media(min-width:721px){.tour-oferta{bottom:104px}}
  .tour-oferta h3{margin:2px 0 4px;font-size:23px}
  .tour-oferta p{margin:0;color:#3d5269;font-size:16px;font-weight:600;line-height:1.45}
  @media (prefers-reduced-motion: reduce){
    .tour-foco,.tour-flecha,.tour-tarjeta,.tour-oferta{animation:none!important;transition:none!important}
    .btn-tour-fijo{transition:none}
  }
  /* Puerta de seguridad: sin sesión válida no se ve ni se opera nada. */
  body.bloqueado .app,body.bloqueado .nav-movil,body.bloqueado .btn-tour-fijo,
  body.bloqueado .tour-oferta,body.bloqueado .tour-capa,body.bloqueado .fondo-modal:not(.seguridad){display:none!important}
  .pantalla-bloqueo{position:fixed;inset:0;z-index:40;display:none;place-items:center;
    padding:20px;background:#f2f6fa}
  body.bloqueado .pantalla-bloqueo{display:grid}
  .tarjeta-bloqueo{width:min(460px,100%);background:#fff;border-radius:30px;
    padding:34px 28px 28px;text-align:center;box-shadow:0 24px 55px rgba(10,25,40,.18)}
  .tarjeta-bloqueo .candado{font-size:76px;line-height:1.1}
  .tarjeta-bloqueo h2{margin:10px 0 8px;font-size:30px;color:var(--azul-osc)}
  .tarjeta-bloqueo p{margin:0 0 22px;color:#3d5269;font-size:17px;font-weight:600;line-height:1.45}
  .tarjeta-bloqueo .btn-gigante{width:100%}
  .espera-timbrado{position:fixed;inset:0;z-index:400;background:rgba(13,42,74,.82);
    display:flex;align-items:center;justify-content:center;padding:20px}
  .espera-tarjeta{background:#fff;border-radius:28px;padding:34px 30px;max-width:380px;width:100%;
    text-align:center;box-shadow:0 24px 60px rgba(0,0,0,.35)}
  .espera-icono{font-size:76px;line-height:1;animation:espera-salto .8s ease-in-out infinite alternate}
  .espera-tarjeta h3{margin:14px 0 6px;font-size:26px;color:var(--azul-osc)}
  .espera-tarjeta p{margin:0;color:#3d5269;font-weight:600;font-size:16px}
  .espera-puntos{font-size:30px;letter-spacing:8px;color:var(--verde);font-weight:900}
  .espera-puntos span{animation:espera-punto 1.2s infinite}
  .espera-puntos span:nth-child(2){animation-delay:.2s}
  .espera-puntos span:nth-child(3){animation-delay:.4s}
  .espera-barra{height:14px;background:#e3edf7;border-radius:99px;overflow:hidden;margin-top:18px}
  .espera-barra i{display:block;height:100%;width:40%;background:var(--verde);border-radius:99px;
    animation:espera-corre 1.1s ease-in-out infinite alternate}
  .espera-segundos{margin-top:12px;font-size:15px;color:#7a8da3;font-weight:700}
  @keyframes espera-salto{from{transform:translateY(0) rotate(-4deg)}to{transform:translateY(-14px) rotate(4deg)}}
  @keyframes espera-punto{0%,100%{opacity:.25}50%{opacity:1}}
  @keyframes espera-corre{from{transform:translateX(-10%)}to{transform:translateX(160%)}}
  @media (prefers-reduced-motion:reduce){.espera-icono,.espera-puntos span,.espera-barra i{animation:none}}
  /* ===== Pulida visual PC (verificación 2026-12-30) ===== */
  /* Modal: sin desborde horizontal y el pie fijo nunca tapa la última
     tarjeta, el QR ni el sello: hay aire de scroll tras el pie. */
  .modal{overflow-x:hidden;scroll-padding-bottom:150px}
  .pie-modal,.modal .acciones{margin-left:-20px;margin-right:-20px;
    padding-left:20px;padding-right:20px;max-width:none}
  .modal:has(>.pie-modal,>.acciones)::after{content:"";display:block;height:124px}
  .modal .sucursales-grid,.modal .factura-doc{margin-bottom:22px;
    scroll-margin-bottom:150px}
  @media(max-width:560px){
    .pie-modal,.modal .acciones{margin-left:-14px;margin-right:-14px;
      padding-left:14px;padding-right:14px}
  }
  /* Navegación inferior: el contenido siempre puede subir sobre el dock */
  html{scroll-padding-bottom:calc(156px + env(safe-area-inset-bottom))}
  body:not([data-vista="vender"]) .app{
    padding-bottom:calc(156px + env(safe-area-inset-bottom))}
  .lista{padding-bottom:26px;scroll-padding-bottom:26px}
  /* Fila de módulos/tabs en PC: se acomoda sin desbordar; si desliza,
     la barra visible avisa que hay más */
  .tabs,.chips{scrollbar-width:thin;scrollbar-color:#9fc3de transparent}
  .tabs::-webkit-scrollbar,.chips::-webkit-scrollbar{height:6px}
  .tabs::-webkit-scrollbar-thumb,.chips::-webkit-scrollbar-thumb{
    background:#9fc3de;border-radius:99px}
  @media(min-width:721px){
    .tabs{flex-wrap:wrap;overflow-x:visible}
    .grid{grid-template-columns:repeat(auto-fit,minmax(185px,1fr))}
  }
  /* Factura global: iconos centrados en su cajita, sin scroll lateral */
  .opciones.tres .opcion{flex-direction:column;justify-content:center;
    text-align:center;min-width:0}
  .opciones.tres .opcion .ic{display:grid;place-items:center;width:58px;
    height:58px;margin:0 auto;border-radius:19px;background:#e8f0f7;
    line-height:1;font-size:30px}
  /* Marca de agua detrás del contenido, suave y sin tapar conceptos */
  .factura-doc>*{position:relative;z-index:1}
  .factura-doc .sello-demo{z-index:0;white-space:nowrap;
    font-size:clamp(30px,6.5vw,52px);color:rgba(23,100,165,.07)}
  /* Tour: tarjeta sobre el dock, sin pegarse ni tapar el botón Tour */
  body.tour-activo .btn-tour-fijo{display:none}
  .tour-tarjeta{max-height:calc(100dvh - 150px);overflow-y:auto}
  .tour-tarjeta.abajo{bottom:calc(104px + env(safe-area-inset-bottom))}
  .tour-tarjeta.arriba{top:16px}
  @media(max-width:720px){
    .tour-tarjeta.abajo{bottom:calc(92px + env(safe-area-inset-bottom))}
  }
  @media print{
    body{background:#fff}
    .espera-timbrado{display:none!important}
    .pantalla-bloqueo{display:none!important}
    .btn-tour-fijo,.tour-capa,.tour-oferta{display:none!important}
    .app,.nav-movil,.no-imprimir{display:none!important}
    body:not(.bloqueado) .fondo-modal.abierto{position:static;display:block;background:#fff}
    .modal{max-height:none;overflow:visible;width:100%;padding:0;opacity:1;transform:none;box-shadow:none;border:0}
    .pie-modal,.modal .acciones{position:static;box-shadow:none;background:#fff;backdrop-filter:none}
    #confeti,.punto-vuelo{display:none!important}
    body[data-ancho-ticket="58"] .modal{width:58mm;margin:0 auto;font-size:12px}
    body[data-ancho-ticket="80"] .modal{width:80mm;margin:0 auto;font-size:13px}
  }
</style>
</head>
<body class="bloqueado">
<div class="app">
  <header>
    <div class="logo">🧾</div>
    <div>
      <h1>Facturación · Esteban</h1>
      <div class="sub">Toca, cobra y factura. Así de fácil.</div>
    </div>
    <span class="badge-sync" id="estadoSync">💾 Guardado en este equipo</span>
    <button class="btn-salir" id="btnEntrar" style="display:none" onclick="abrirLogin(loginEstado.crearAdmin)">🔐 Entrar</button>
    <button class="btn-salir" id="btnSalir" style="display:none" onclick="salirBackend()">👤 Salir</button>
    <button class="btn-ajustes" aria-label="Ayuda" onclick="abrirAyuda()">❓</button>
    <button class="btn-ajustes solo-admin" aria-label="Ajustes" onclick="abrirAjustes()">⚙️</button>
  </header>

  <section class="seccion" id="sec-inicio">
    <div class="hero-vender">
      <div class="etiqueta">💰 Vendido este mes</div>
      <div class="monto" id="vendidoMes">$0.00</div>
      <div class="nota" id="resumenMes">Sin ventas todavía</div>
      <button class="btn-vender" onclick="ir('vender')">🛒 VENDER</button>
    </div>
    <div id="selectorSucursalInicio"></div>
    <div class="resumen-sucursales" id="resumenSucursales"></div>
    <div class="grid">
      <button class="card" onclick="ir('ventas')"><div class="icono">🧾</div><div class="num" id="numVentas">0</div><div class="lab">Ventas</div></button>
      <button class="card" onclick="ir('facturas')"><div class="icono">📄</div><div class="num" id="numFacturas">0</div><div class="lab">Facturas</div></button>
      <button class="card" onclick="ir('cobrar')"><div class="icono">💳</div><div class="num" id="numCobrar">$0</div><div class="lab">Por cobrar</div></button>
      <button class="card" onclick="ir('catalogos')"><div class="icono">📦</div><div class="num" id="numCatalogo">0</div><div class="lab">Catálogo</div></button>
      <button class="card" onclick="catalogo='sucursales';ir('catalogos')"><div class="icono">🏪</div><div class="num" id="numSucursales">0</div><div class="lab">Sucursales</div></button>
      <button class="card" onclick="ir('cotizaciones')"><div class="icono">📋</div><div class="num" id="numCotizaciones">0</div><div class="lab">Cotizaciones</div></button>
      <button class="card" onclick="ir('caja')"><div class="icono">💵</div><div class="num" id="numCaja">$0</div><div class="lab">Caja de hoy</div></button>
      <button class="card" onclick="ir('apartados')"><div class="icono">📌</div><div class="num" id="numApartados">0</div><div class="lab">Apartados</div></button>
      <button class="card" onclick="ir('reportes')"><div class="icono">📊</div><div class="num">›</div><div class="lab">Reportes</div></button>
      <button class="card" onclick="abrirInventario()"><div class="icono">🏪</div><div class="num" id="numStockBajo">0</div><div class="lab">Stock bajo</div></button>
    </div>
    <div class="fila-titulo"><h2>🧾 Últimas ventas</h2>
      <button class="btn sec derecha solo-admin" onclick="cargarEjemplo()">🧪 Ejemplo</button>
      <button class="btn sec" onclick="ir('ventas')">Ver todas</button></div>
    <div class="lista" id="ultimasVentas"></div>
  </section>

  <nav class="tabs" id="tabs"></nav>

  <section class="seccion" id="sec-vender">
    <div class="pasos" aria-label="Paso 1 de 3">
      <div class="paso activo"><span class="bola">1</span><span class="emoji-paso">🛒</span>¿Qué vendes?</div>
      <div class="raya"></div>
      <div class="paso"><span class="bola">2</span><span class="emoji-paso">💵</span>Cobrar</div>
      <div class="raya"></div>
      <div class="paso"><span class="bola">3</span><span class="emoji-paso">🧾</span>Facturar</div>
    </div>
    <div id="selectorSucursalVender"></div>
    <div class="fila-buscar">
      <input class="buscar" id="buscarProducto" placeholder="🔎 Buscar y Enter para agregar" enterkeyhint="search" oninput="pos.busqueda=this.value;pintarProductos()" onkeydown="if(event.key==='Enter'){event.preventDefault();agregarPrimeroBusqueda()}">
      <button class="btn-escanear" aria-label="Escanear código de barras" title="Escanear código de barras" onclick="escanearCodigo()">📷</button>
    </div>
    <div class="chips" id="chipsCategorias"></div>
    <div class="productos" id="listaProductos"></div>
    <div class="pista-scroll" id="pistaProductos">👇 Desliza para ver más</div>
    <div class="barra-cobro" id="panelCarrito"></div>
  </section>

  <section class="seccion" id="sec-ventas">
    <div class="fila-titulo"><h2>🧾 Ventas realizadas</h2>
      <button class="btn discreto derecha" onclick="ir('devoluciones')">↩️ Devoluciones</button>
      <button class="btn" onclick="ir('vender')">＋ Nueva venta</button></div>
    <div class="resumen-compacto" id="resumenVentas"></div>
    <input class="buscar" id="buscarVenta" placeholder="🔎 Buscar folio, cliente, vendedor o sucursal" oninput="pintarVentas()">
    <div class="chips" id="filtrosVenta"></div>
    <div class="lista" id="listaVentas"></div>
  </section>

  <section class="seccion" id="sec-facturas">
    <div class="fila-titulo"><h2>📄 Facturas</h2><span class="detalle">Se generan desde una venta</span>
      <button class="btn sec derecha" onclick="abrirFacturaGlobal()">👥 Factura global</button></div>
    <input class="buscar" id="buscarFactura" placeholder="🔎 Buscar folio, cliente o RFC" oninput="pintarFacturas()">
    <div class="chips" id="filtrosFactura"></div>
    <div class="lista" id="listaFacturas"></div>
  </section>

  <section class="seccion" id="sec-cobrar">
    <div class="fila-titulo"><h2>📒 Cuentas por cobrar</h2></div>
    <div class="lista" id="listaCobrar"></div>
  </section>

  <section class="seccion" id="sec-cotizaciones">
    <div class="fila-titulo"><h2>📋 Cotizaciones</h2><button class="btn derecha" onclick="ir('vender')">＋ Cotizar en Vender</button></div>
    <div class="lista" id="listaCotizaciones"></div>
  </section>

  <section class="seccion" id="sec-devoluciones">
    <div class="fila-titulo"><h2>↩️ Devoluciones</h2><span class="detalle">Se hacen desde una venta</span></div>
    <div class="lista" id="listaDevoluciones"></div>
  </section>

  <section class="seccion" id="sec-caja">
    <div class="fila-titulo"><h2>💵 Caja</h2><span class="detalle">Apertura, gastos y corte del turno</span></div>
    <div id="contenidoCaja"></div>
  </section>

  <section class="seccion" id="sec-apartados">
    <div class="fila-titulo"><h2>📌 Apartados</h2><button class="btn derecha" onclick="ir('vender')">＋ Apartar en Vender</button></div>
    <div class="lista" id="listaApartados"></div>
  </section>

  <section class="seccion" id="sec-reportes">
    <div class="fila-titulo"><h2>📊 Reportes</h2><span class="detalle">Cómo va el negocio, de un vistazo</span></div>
    <div id="contenidoReportes"></div>
  </section>

  <section class="seccion" id="sec-catalogos">
    <div class="fila-titulo"><h2>📦 Catálogos</h2>
      <button class="btn sec derecha solo-admin" onclick="cargarEjemplo()">Cargar ejemplo</button></div>
    <div class="chips" id="chipsCatalogo"></div>
    <div id="contenidoCatalogo"></div>
  </section>
</div>

<nav class="nav-movil" id="navMovil" aria-label="Menú principal"></nav>
<button type="button" class="btn-tour-fijo no-imprimir" id="btnTourFijo" aria-label="Tour guiado: aprende a usar el sistema" onclick="iniciarTour()"><span class="mono" aria-hidden="true">🧭</span> Tour</button>
<div class="tour-oferta no-imprimir" id="tourOferta" hidden role="dialog" aria-label="Tour guiado"></div>
<div class="tour-capa no-imprimir" id="tourCapa" hidden></div>
<div class="pantalla-bloqueo no-imprimir" id="pantallaBloqueo" role="dialog" aria-label="Acceso protegido">
  <div class="tarjeta-bloqueo" id="tarjetaBloqueo">
    <div class="candado" aria-hidden="true">🔐</div>
    <h2>Facturación · Esteban</h2>
    <p>Comprobando tu sesión segura…</p>
  </div>
</div>
<div class="fondo-modal" id="fondoModal"><div class="modal" id="modal"></div></div>

<script>
"use strict";
/* ===== Estado y utilidades ===== */
const CLAVE="facturacion-esteban-v2";
const r2=n=>Math.round((Number(n||0)+Number.EPSILON)*100)/100;
const dinero=n=>"$"+Number(n||0).toLocaleString("es-MX",{minimumFractionDigits:2,maximumFractionDigits:2});
const hoy=()=>new Intl.DateTimeFormat('en-CA',{timeZone:'America/Mexico_City',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());
const uid=()=>Date.now().toString(36)+Math.random().toString(36).slice(2,8);
const esc=s=>String(s??"").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const escXml=s=>String(s??"").replace(/[<>&"']/g,c=>({"<":"&lt;",">":"&gt;","&":"&amp;",'"':"&quot;","'":"&apos;"}[c]));
const colorSeguro=c=>/^#[0-9a-fA-F]{3,8}$/.test(String(c||""))?c:"#e3eff8";
/* Roles: sin backend (DEMO local) se ve todo; con sesión, cajero no ve
   ajustes/catálogos/cancelaciones. El servidor valida igual (api.php). */
function esAdminUI(){return !backend.activo||!backend.usuario||backend.usuario.rol==="admin";}
function aplicarRolUI(){
  forzarSucursalUsuario();
  document.body.classList.toggle("rol-cajero",!!(backend.activo&&backend.usuario&&backend.usuario.rol!=="admin"));
  pintarNav();
}
/* Ojito 👁️/🙈 para ver la contraseña: botón táctil dentro del campo. */
function campoClave(op){
  return `<label class="campo" for="${op.id}">${op.etiqueta}</label>
  <div class="campo-clave">
    <input class="campo" id="${op.id}" type="password" autocomplete="${op.autocomplete||"current-password"}"
      autocapitalize="none" autocorrect="off" spellcheck="false"
      value="${esc(op.valor||"")}" oninput="${op.oninput}"
      ${op.enter?`onkeydown="if(event.key==='Enter')${op.enter}"`:""}>
    <button type="button" class="btn-ojito" aria-label="Mostrar contraseña" aria-pressed="false"
      title="Mostrar contraseña" onclick="alternarClave(this)">👁️</button>
  </div>${op.ayuda?`<div class="ayuda">${op.ayuda}</div>`:""}`;
}
function alternarClave(btn){
  const input=btn.parentElement.querySelector("input");
  if(!input)return;
  const mostrar=input.type==="password";
  input.type=mostrar?"text":"password";
  btn.textContent=mostrar?"🙈":"👁️";
  btn.setAttribute("aria-pressed",mostrar?"true":"false");
  btn.setAttribute("aria-label",mostrar?"Ocultar contraseña":"Mostrar contraseña");
  btn.title=mostrar?"Ocultar contraseña":"Mostrar contraseña";
  input.focus();
}

let datos=cargar();
let vista="inicio", filtroVenta="todas", filtroFactura="todas", catalogo="productos", filtroFechaVenta="todo";
let filtroVentaSucursal="actual", filtroFacturaSucursal="actual";
let pos=nuevoPos();
let pago=null; // estado del cuadro de pago mientras se verifica la venta

function cargar(){
  let d=null;
  try{d=JSON.parse(localStorage.getItem(CLAVE));}catch(e){}
  if(!d||!Array.isArray(d.ventas))d={ventas:[]};
  return normalizarDatos(d);
}
function guardar(){
  if(backend.bloqueado)return;
  localStorage.setItem(CLAVE,JSON.stringify(datos));
  programarSync();
}
function nuevoPos(){return {clienteId:null,items:{},preciosSel:{},categoria:"Todas",busqueda:"",vendedor:""};}
const clienteDe=id=>datos.clientes.find(c=>c.id===id);
const productoDe=id=>datos.productos.find(p=>p.id===id);
const cuentaDe=id=>datos.cuentas.find(c=>c.id===id);
const ventaDe=id=>datos.ventas.find(v=>v.id===id);
const facturaDe=id=>datos.facturas.find(f=>f.id===id);
const sucursalDe=id=>datos.sucursales.find(s=>s.id===id);
const sucursalesActivas=()=>datos.sucursales.filter(s=>s.activa!==false);
function sucursalActual(){
  const fija=sucursalUsuarioId();
  if(fija)return sucursalesActivas().find(s=>s.id===fija)||null;
  return sucursalesActivas().find(s=>s.id===datos.sucursalActualId)||sucursalesActivas()[0]||null;
}
const nombreSucursalVenta=v=>v.sucursalNombre||"Matriz";
const emojiSucursalVenta=v=>v.sucursalEmoji||"🏪";
/* Sucursales independientes: admin ve todo y elige; usuario de sucursal
   solo opera la suya (el servidor filtra igual). */
function sucursalUsuarioId(){
  return (backend.activo&&backend.usuario&&backend.usuario.rol!=="admin"
    &&backend.usuario.sucursalId)?backend.usuario.sucursalId:null;
}
function forzarSucursalUsuario(){
  const id=sucursalUsuarioId();
  if(id&&datos.sucursalActualId!==id){datos.sucursalActualId=id;pos=nuevoPos();}
}
const enSucursal=(item,id)=>!!item&&String(item.sucursalId||"")===String(id||"");
const productosSucursalActual=()=>datos.productos.filter(p=>enSucursal(p,sucursalActual()?.id));
const cuentasSucursal=(id)=>datos.cuentas.filter(c=>enSucursal(c,id||sucursalActual()?.id));
const ventasSucursalActual=()=>datos.ventas.filter(v=>enSucursal(v,sucursalActual()?.id));
const facturasSucursalActual=()=>datos.facturas.filter(f=>enSucursal(f,sucursalActual()?.id));
function preciosDe(p){
  const lista=Array.isArray(p.precios)?p.precios.map(Number).filter(x=>x>0):[];
  if(!lista.length&&Number(p.precio)>0)lista.push(Number(p.precio));
  return [...new Set(lista.map(x=>r2(x)))].slice(0,6);
}
function siguienteFolioSucursal(coleccion,sucursalId,prefijo){
  const propios=(datos[coleccion]||[]).filter(x=>enSucursal(x,sucursalId));
  const usados=new Set(propios.map(x=>x.folio));
  let n=propios.reduce((m,x)=>{
    const mm=String(x.folio||"").match(/0*(\d+)$/);
    return mm?Math.max(m,Number(mm[1])):m;},0)+1;
  while(usados.has(prefijo+String(n).padStart(4,"0")))n++;
  return prefijo+String(n).padStart(4,"0");
}
const UNIDADES_SAT={E48:"Servicio",H87:"Pieza",ACT:"Actividad",KGM:"Kilogramo",
  LTR:"Litro",MTR:"Metro",XBX:"Caja",XPK:"Paquete"};
function unidadSatTexto(unidad){
  const txt=String(unidad||"").trim();
  const codigo=(txt.split("·")[0]||"").trim().toUpperCase();
  if(UNIDADES_SAT[codigo])return codigo+" · "+UNIDADES_SAT[codigo];
  return txt||"H87 · Pieza";
}
function itemsPublicoGeneral(items){
  return (items||[]).map(it=>({...it,clave:"01010101",unidad:"ACT · Actividad"}));
}

/* Precios con IVA incluido: se desglosa al revés.
   Ejemplo AIZU: total 100.00 → subtotal 86.21, IVA 13.79. */
function desglose(items,ajustes){
  ajustes=ajustes||{};
  const descuentos=r2(ajustes.descuentos), isr=r2(ajustes.isr),
        ieps=r2(ajustes.ieps), intereses=r2(ajustes.intereses);
  const puntosPedidos=Math.max(0,Math.floor(Number(ajustes.puntos)||0));
  let bruto=0, subtotalBruto=0;
  items.forEach(it=>{
    const importe=r2(it.cantidad*it.precio);
    bruto=r2(bruto+importe);
    subtotalBruto+=importe/(1+(Number(it.iva)||0)/100);
  });
  const puntos=Math.min(puntosPedidos,Math.floor(Math.max(0,bruto-descuentos)));
  const base=r2(Math.max(0,bruto-descuentos-puntos)); // importe con IVA tras descuento y puntos
  const factor=bruto>0?base/bruto:0;
  const subtotal=r2(subtotalBruto*factor);
  const iva=r2(base-subtotal);
  const total=r2(base-isr+ieps+intereses);
  return {bruto,subtotal,descuentos,puntos,isr,ieps,iva,intereses,total};
}
function itemsCarrito(){
  return Object.entries(pos.items).filter(([id,cant])=>cant>0&&productoDe(id)).map(([id,cantidad])=>{
    const p=productoDe(id);
    const precioSelCrudo=Number((pos.preciosSel||{})[id])||0;
    const precioSel=preciosDe(p).includes(precioSelCrudo)?precioSelCrudo:0;
    const precio=precioSel>0?precioSel:
      ((p.precioMayoreo>0&&cantidad>=10)?p.precioMayoreo:p.precio);
    return {productoId:id,nombre:p.nombre,tipo:p.tipo,cantidad,precio,
            costo:p.costo||0,categoria:p.categoria||"",marca:p.marca||"",
            mayoreo:precio!==p.precio,
            iva:p.iva,clave:p.clave,unidad:p.unidad,importe:r2(cantidad*precio)};
  });
}

/* Número a letra básico en MXN */
function numeroALetra(n){
  const entero=Math.floor(Math.abs(Number(n)||0));
  const centavos=Math.round((Math.abs(Number(n)||0)-entero)*100);
  const u=["","UN","DOS","TRES","CUATRO","CINCO","SEIS","SIETE","OCHO","NUEVE","DIEZ",
           "ONCE","DOCE","TRECE","CATORCE","QUINCE","DIECISÉIS","DIECISIETE","DIECIOCHO","DIECINUEVE","VEINTE"];
  const d=["","","VEINTI","TREINTA","CUARENTA","CINCUENTA","SESENTA","SETENTA","OCHENTA","NOVENTA"];
  const c=["","CIENTO","DOSCIENTOS","TRESCIENTOS","CUATROCIENTOS","QUINIENTOS","SEISCIENTOS","SETECIENTOS","OCHOCIENTOS","NOVECIENTOS"];
  function menorMil(x){
    if(x===0)return "";
    if(x===100)return "CIEN";
    let s=c[Math.floor(x/100)];
    const resto=x%100;
    if(resto){
      if(s)s+=" ";
      if(resto<=20)s+=u[resto];
      else if(resto<30){
        const veinti={21:"VEINTIÚN",22:"VEINTIDÓS",23:"VEINTITRÉS",24:"VEINTICUATRO",
                      25:"VEINTICINCO",26:"VEINTISÉIS",27:"VEINTISIETE",28:"VEINTIOCHO",29:"VEINTINUEVE"};
        s+=veinti[resto];
      }
      else{s+=d[Math.floor(resto/10)];if(resto%10)s+=" Y "+u[resto%10];}
    }
    return s;
  }
  function grupo(x,uno,varios){
    if(x===0)return "";
    if(x===1)return uno;
    return menorMil(x)+" "+varios;
  }
  let texto="";
  const millones=Math.floor(entero/1000000);
  const miles=Math.floor((entero%1000000)/1000);
  const resto=entero%1000;
  if(millones)texto+=grupo(millones,"UN MILLÓN","MILLONES")+" ";
  if(miles)texto+=grupo(miles,"MIL","MIL")+" ";
  if(resto)texto+=menorMil(resto);
  if(!texto.trim())texto="CERO";
  texto=texto.trim().replace(/\s+/g," ");
  return "("+texto+" PESOS "+String(centavos).padStart(2,"0")+"/100 M.N.)";
}

/* QR DEMO dibujado en SVG, sin librerías. No es un QR fiscal. */
function qrDemo(texto){
  let semilla=2166136261;
  for(const ch of String(texto)){semilla^=ch.codePointAt(0);semilla=Math.imul(semilla,16777619);}
  const rnd=()=>{semilla^=semilla<<13;semilla^=semilla>>>17;semilla^=semilla<<5;return ((semilla>>>0)%1000)/1000;};
  const N=25, celda=8, margen=2, lado=(N+margen*2)*celda;
  let rects="";
  const finder=(x,y)=>{
    rects+=`<rect x="${(x+margen)*celda}" y="${(y+margen)*celda}" width="${7*celda}" height="${7*celda}" fill="#17212b"/>`;
    rects+=`<rect x="${(x+margen+1)*celda}" y="${(y+margen+1)*celda}" width="${5*celda}" height="${5*celda}" fill="#fff"/>`;
    rects+=`<rect x="${(x+margen+2)*celda}" y="${(y+margen+2)*celda}" width="${3*celda}" height="${3*celda}" fill="#17212b"/>`;
  };
  for(let y=0;y<N;y++)for(let x=0;x<N;x++){
    const enFinder=(x<8&&y<8)||(x>=N-8&&y<8)||(x<8&&y>=N-8);
    if(!enFinder&&rnd()>0.52)
      rects+=`<rect x="${(x+margen)*celda}" y="${(y+margen)*celda}" width="${celda}" height="${celda}" fill="#17212b"/>`;
  }
  finder(0,0);finder(N-7,0);finder(0,N-7);
  return `<svg class="qr" viewBox="0 0 ${lado} ${lado}" role="img" aria-label="Código para facturar">${rects}</svg>`;
}


/* QR real (byte mode, corrección M, versiones 1-10) sin librerías.
   Se usa para activar la verificación en 2 pasos: este sí lo escanea
   Google Authenticator/Authy. El qrDemo de arriba es solo adorno. */
function qrRealMatriz(texto){
  const ECC_POR_BLOQUE=[-1,10,16,26,18,24,16,18,22,22,26];
  const NUM_BLOQUES=[-1,1,1,1,2,2,4,4,4,5,5];
  const bytes=[...new TextEncoder().encode(texto)];
  const modulosCrudos=v=>{
    let r=(16*v+128)*v+64;
    if(v>=2){const n=Math.floor(v/7)+2;r-=(25*n-10)*n-55;if(v>=7)r-=36;}
    return r;
  };
  const codewordsDatos=v=>Math.floor(modulosCrudos(v)/8)-ECC_POR_BLOQUE[v]*NUM_BLOQUES[v];
  let version=0;
  for(let v=1;v<=10;v++){
    if(4+(v<=9?8:16)+bytes.length*8<=codewordsDatos(v)*8){version=v;break;}
  }
  if(!version)return null;
  // Bits de datos
  const bits=[];
  const empuja=(valor,largo)=>{for(let i=largo-1;i>=0;i--)bits.push((valor>>>i)&1);};
  empuja(0b0100,4);empuja(bytes.length,version<=9?8:16);
  bytes.forEach(b=>empuja(b,8));
  const capacidad=codewordsDatos(version)*8;
  empuja(0,Math.min(4,capacidad-bits.length));
  empuja(0,(8-bits.length%8)%8);
  for(let pad=0xEC;bits.length<capacidad;pad^=0xEC^0x11)empuja(pad,8);
  const datos=[];
  for(let i=0;i<bits.length;i+=8){
    let b=0;for(let j=0;j<8;j++)b=(b<<1)|bits[i+j];datos.push(b);
  }
  // Reed-Solomon
  const multiplica=(x,y)=>{
    let z=0;
    for(let i=7;i>=0;i--){z=(z<<1)^((z>>>7)*0x11D);if(((y>>>i)&1)!==0)z^=x;}
    return z;
  };
  const divisorRS=grado=>{
    const r=new Array(grado).fill(0);r[grado-1]=1;let raiz=1;
    for(let i=0;i<grado;i++){
      for(let j=0;j<r.length;j++){
        r[j]=multiplica(r[j],raiz);
        if(j+1<r.length)r[j]^=r[j+1];
      }
      raiz=multiplica(raiz,0x02);
    }
    return r;
  };
  const restoRS=(data,div)=>{
    const r=new Array(div.length).fill(0);
    for(const b of data){
      const factor=b^r.shift();r.push(0);
      div.forEach((coef,i)=>{r[i]^=multiplica(coef,factor);});
    }
    return r;
  };
  // Bloques e intercalado
  const numBloques=NUM_BLOQUES[version],eccBloque=ECC_POR_BLOQUE[version];
  const totalCodewords=Math.floor(modulosCrudos(version)/8);
  const numCortos=numBloques-totalCodewords%numBloques;
  const largoCorto=Math.floor(totalCodewords/numBloques);
  const bloques=[];let k=0;
  const div=divisorRS(eccBloque);
  for(let i=0;i<numBloques;i++){
    const largoDatos=largoCorto-eccBloque+(i>=numCortos?1:0);
    const bloque=datos.slice(k,k+largoDatos);k+=largoDatos;
    const ecc=restoRS(bloque,div);
    if(i<numCortos)bloque.push(0); // relleno que el intercalado se salta
    bloques.push(bloque.concat(ecc));
  }
  const resultado=[];
  for(let i=0;i<bloques[0].length;i++)
    bloques.forEach((bloque,j)=>{
      if(i!==largoCorto-eccBloque||j>=numCortos)resultado.push(bloque[i]);
    });
  // Matriz y patrones de función
  const lado=version*4+17;
  const mod=Array.from({length:lado},()=>new Array(lado).fill(false));
  const esFuncion=Array.from({length:lado},()=>new Array(lado).fill(false));
  const pon=(x,y,oscuro)=>{
    if(0<=x&&x<lado&&0<=y&&y<lado){mod[y][x]=oscuro;esFuncion[y][x]=true;}
  };
  for(let i=0;i<lado;i++){pon(6,i,i%2===0);pon(i,6,i%2===0);}
  const buscador=(x,y)=>{
    for(let dy=-4;dy<=4;dy++)for(let dx=-4;dx<=4;dx++){
      const dist=Math.max(Math.abs(dx),Math.abs(dy));
      pon(x+dx,y+dy,dist!==2&&dist!==4);
    }
  };
  buscador(3,3);buscador(lado-4,3);buscador(3,lado-4);
  let alineacion=[];
  if(version>1){
    const num=Math.floor(version/7)+2;
    const paso=version===32?26:Math.ceil((version*4+4)/(num*2-2))*2;
    alineacion=[6];let pos=lado-7;
    for(let i=0;i<num-1;i++){alineacion.splice(1,0,pos);pos-=paso;}
  }
  alineacion.forEach((a,i)=>alineacion.forEach((b,j)=>{
    const n=alineacion.length;
    if((i===0&&j===0)||(i===0&&j===n-1)||(i===n-1&&j===0))return;
    for(let dy=-2;dy<=2;dy++)for(let dx=-2;dx<=2;dx++)
      pon(a+dx,b+dy,Math.max(Math.abs(dx),Math.abs(dy))!==1);
  }));
  const bitsFormato=mascara=>{
    const data=mascara; // nivel M = 0
    let rem=data;
    for(let i=0;i<10;i++)rem=(rem<<1)^((rem>>>9)*0x537);
    return ((data<<10)|rem)^0x5412;
  };
  const dibujaFormato=mascara=>{
    const data=bitsFormato(mascara);
    const bit=i=>((data>>>i)&1)!==0;
    for(let i=0;i<=5;i++)pon(8,i,bit(i));
    pon(8,7,bit(6));pon(8,8,bit(7));pon(7,8,bit(8));
    for(let i=9;i<15;i++)pon(14-i,8,bit(i));
    for(let i=0;i<8;i++)pon(lado-1-i,8,bit(i));
    for(let i=8;i<15;i++)pon(8,lado-15+i,bit(i));
    pon(8,lado-8,true);
  };
  dibujaFormato(0);
  if(version>=7){
    let rem=version;
    for(let i=0;i<12;i++)rem=(rem<<1)^((rem>>>11)*0x1F25);
    const data=(version<<12)|rem;
    for(let i=0;i<18;i++){
      const oscuro=((data>>>i)&1)!==0;
      pon(lado-11+i%3,Math.floor(i/3),oscuro);
      pon(Math.floor(i/3),lado-11+i%3,oscuro);
    }
  }
  // Datos en zigzag
  let indiceBit=0;
  const totalBits=resultado.length*8;
  for(let derecha=lado-1;derecha>=1;derecha-=2){
    if(derecha===6)derecha=5;
    for(let vert=0;vert<lado;vert++){
      for(let j=0;j<2;j++){
        const x=derecha-j;
        const arriba=((derecha+1)&2)===0;
        const y=arriba?lado-1-vert:vert;
        if(!esFuncion[y][x]&&indiceBit<totalBits){
          mod[y][x]=((resultado[indiceBit>>>3]>>>(7-(indiceBit&7)))&1)!==0;
          indiceBit++;
        }
      }
    }
  }
  const aplicaMascara=mascara=>{
    for(let y=0;y<lado;y++)for(let x=0;x<lado;x++){
      if(esFuncion[y][x])continue;
      let invertir=false;
      switch(mascara){
        case 0:invertir=(x+y)%2===0;break;
        case 1:invertir=y%2===0;break;
        case 2:invertir=x%3===0;break;
        case 3:invertir=(x+y)%3===0;break;
        case 4:invertir=(Math.floor(x/3)+Math.floor(y/2))%2===0;break;
        case 5:invertir=(x*y)%2+(x*y)%3===0;break;
        case 6:invertir=((x*y)%2+(x*y)%3)%2===0;break;
        case 7:invertir=((x+y)%2+(x*y)%3)%2===0;break;
      }
      if(invertir)mod[y][x]=!mod[y][x];
    }
  };
  const castigo=()=>{
    let puntos=0,oscuros=0;
    const linea=arr=>{
      let p=0,corrida=1;
      for(let i=1;i<=arr.length;i++){
        if(i<arr.length&&arr[i]===arr[i-1])corrida++;
        else{if(corrida>=5)p+=corrida-2;corrida=1;}
      }
      return p;
    };
    for(let y=0;y<lado;y++){
      puntos+=linea(mod[y]);
      puntos+=linea(mod.map(fila=>fila[y]));
      for(let x=0;x<lado;x++){
        if(mod[y][x])oscuros++;
        if(x<lado-1&&y<lado-1&&mod[y][x]===mod[y][x+1]&&
           mod[y][x]===mod[y+1][x]&&mod[y][x]===mod[y+1][x+1])puntos+=3;
      }
    }
    const porcentaje=oscuros*100/(lado*lado);
    puntos+=Math.floor(Math.abs(porcentaje-50)/5)*10;
    return puntos;
  };
  let mejorMascara=0,mejorCastigo=Infinity;
  for(let mascara=0;mascara<8;mascara++){
    aplicaMascara(mascara);dibujaFormato(mascara);
    const p=castigo();
    if(p<mejorCastigo){mejorCastigo=p;mejorMascara=mascara;}
    aplicaMascara(mascara);
  }
  aplicaMascara(mejorMascara);dibujaFormato(mejorMascara);
  return mod;
}
function qrRealSvg(texto){
  const mod=qrRealMatriz(texto);
  if(!mod)return "";
  const lado=mod.length,margen=2,total=lado+margen*2;
  let rects=`<rect width="${total}" height="${total}" fill="#fff"/>`;
  for(let y=0;y<lado;y++)for(let x=0;x<lado;x++)
    if(mod[y][x])rects+=`<rect x="${x+margen}" y="${y+margen}" width="1" height="1" fill="#17212b"/>`;
  return `<svg class="qr" viewBox="0 0 ${total} ${total}" role="img"
    aria-label="Código QR para tu app autenticadora" shape-rendering="crispEdges">${rects}</svg>`;
}

/* ===== Animaciones: confeti propio, check de éxito y conteos ===== */
const movimientoReducido=()=>window.matchMedia("(prefers-reduced-motion: reduce)").matches;
function htmlCheck(){
  return `<div class="exito-check" aria-hidden="true"><svg viewBox="0 0 92 92">
    <circle class="circulo" cx="46" cy="46" r="42"></circle>
    <path class="palomita" d="M29 47 L41 59 L64 34"></path></svg></div>`;
}
/* Confeti premium en canvas propio, sin librerías: ráfaga central y
   dos cañones laterales suaves, colores Google + azul IQneting y verde. */
let confetiActivo=null;
function confeti(intensidad){
  if(movimientoReducido())return;
  intensidad=intensidad||1;
  if(confetiActivo)confetiActivo.cancelar();
  const canvas=document.createElement("canvas");
  canvas.id="confeti";canvas.setAttribute("aria-hidden","true");
  document.body.appendChild(canvas);
  const ctx=canvas.getContext("2d");
  const dpr=Math.min(2,window.devicePixelRatio||1);
  const W=window.innerWidth,H=window.innerHeight;
  canvas.width=W*dpr;canvas.height=H*dpr;ctx.scale(dpr,dpr);
  const colores=["#1764A5","#4285f4","#1e9e6a","#34a853","#f9ab00","#fbbc04","#ea4335","#7ee2b0"];
  const particulas=[];
  const crear=(x,y,angulo,velocidad)=>{
    particulas.push({
      x,y,vx:Math.cos(angulo)*velocidad,vy:Math.sin(angulo)*velocidad,
      ancho:5+Math.random()*6,alto:8+Math.random()*8,
      color:colores[Math.floor(Math.random()*colores.length)],
      giro:Math.random()*Math.PI*2,velGiro:(Math.random()-.5)*.28,
      balanceo:Math.random()*Math.PI*2,forma:Math.random()<.28?"circulo":"rect",
      nace:performance.now()
    });
  };
  const total=Math.round(130*intensidad);
  for(let i=0;i<total;i++){
    const angulo=-Math.PI/2+(Math.random()-.5)*1.9;
    crear(W/2+(Math.random()-.5)*W*.24,H*.34,angulo,7+Math.random()*8);
  }
  const laterales=Math.round(42*intensidad);
  for(let i=0;i<laterales;i++){
    crear(-10,H*.78,-Math.PI/3.4+(Math.random()-.5)*.55,9+Math.random()*6);
    crear(W+10,H*.78,-Math.PI+Math.PI/3.4+(Math.random()-.5)*.55,9+Math.random()*6);
  }
  const inicio=performance.now(),duracion=1900;
  let raf=0,cancelado=false;
  confetiActivo={cancelar(){cancelado=true;cancelAnimationFrame(raf);canvas.remove();}};
  const cuadro=ahora=>{
    if(cancelado)return;
    const t=ahora-inicio;
    ctx.clearRect(0,0,W,H);
    let vivas=0;
    for(const pt of particulas){
      pt.vy+=.24;pt.vx*=.985;pt.vy*=.992;
      pt.x+=pt.vx+Math.sin(pt.balanceo+=.09)*1.1;pt.y+=pt.vy;pt.giro+=pt.velGiro;
      if(pt.y>H+30)continue;
      vivas++;
      const alfa=t>duracion-450?Math.max(0,(duracion-t)/450):1;
      ctx.save();ctx.globalAlpha=alfa;ctx.translate(pt.x,pt.y);ctx.rotate(pt.giro);
      ctx.fillStyle=pt.color;
      if(pt.forma==="circulo"){ctx.beginPath();ctx.arc(0,0,pt.ancho/2,0,Math.PI*2);ctx.fill();}
      else ctx.fillRect(-pt.ancho/2,-pt.alto/2,pt.ancho,pt.alto*Math.abs(Math.sin(pt.balanceo))+.6);
      ctx.restore();
    }
    if(t<duracion&&vivas>0)raf=requestAnimationFrame(cuadro);
    else{canvas.remove();if(confetiActivo&&confetiActivo.cancelar)confetiActivo=null;}
  };
  raf=requestAnimationFrame(cuadro);
}
/* Número que cuenta hacia arriba (totales y resumen), sin brincos raros. */
function animarNumero(el,destino,formato){
  if(!el)return;
  destino=Number(destino)||0;
  const desde=Number(el.dataset.valor||0);
  el.dataset.valor=destino;
  if(movimientoReducido()||desde===destino){el.textContent=formato(destino);return;}
  const inicio=performance.now(),duracion=620;
  const paso=ahora=>{
    const t=Math.min(1,(ahora-inicio)/duracion);
    const suave=1-Math.pow(1-t,3);
    el.textContent=formato(desde+(destino-desde)*suave);
    if(t<1&&Number(el.dataset.valor)===destino)requestAnimationFrame(paso);
    else el.textContent=formato(destino);
  };
  requestAnimationFrame(paso);
}
const enteroAnim=n=>String(Math.round(n));
/* Punto verde que vuela del botón ＋ al carrito. */
function vueloAlCarrito(origen){
  if(!origen||movimientoReducido())return;
  const destino=document.getElementById("panelCarrito");
  if(!destino)return;
  const a=origen.getBoundingClientRect(),b=destino.getBoundingClientRect();
  const punto=document.createElement("div");
  punto.className="punto-vuelo";
  punto.style.left=(a.left+a.width/2-10)+"px";
  punto.style.top=(a.top+a.height/2-10)+"px";
  document.body.appendChild(punto);
  requestAnimationFrame(()=>{
    const dx=(b.left+b.width/2)-(a.left+a.width/2);
    const dy=(b.top+Math.min(70,b.height/2))-(a.top+a.height/2);
    punto.style.transform=`translate(${dx}px,${dy}px) scale(.35)`;
    punto.style.opacity=".25";
  });
  setTimeout(()=>punto.remove(),680);
}

/* ===== Navegación ===== */
const VISTAS=[
  ["inicio","🏠","Inicio"],["vender","🛒","Vender"],["ventas","🧾","Ventas"],
  ["facturas","📄","Facturas"],["cobrar","💳","Por cobrar"],
  ["cotizaciones","📋","Cotizaciones"],["devoluciones","↩️","Devoluciones"],
  ["caja","💵","Caja"],["apartados","📌","Apartados"],["reportes","📊","Reportes"],
  ["catalogos","📦","Catálogos"]
];
function pintarNav(){
  const vistas=esAdminUI()?VISTAS:VISTAS.filter(([id])=>id!=="catalogos");
  document.getElementById("tabs").innerHTML=vistas.map(([id,ic,tx])=>
    `<button class="tab ${vista===id?"activa":""}" onclick="ir('${id}')">${ic} ${tx}</button>`).join("");
  const movil=esAdminUI()
    ?[["inicio","🏠","Inicio"],["ventas","🧾","Ventas"],["vender","🛒","Vender"],
      ["facturas","📄","Facturas"],["catalogos","📦","Catálogo"]]
    :[["inicio","🏠","Inicio"],["ventas","🧾","Ventas"],["vender","🛒","Vender"],
      ["facturas","📄","Facturas"],["cobrar","💳","Por cobrar"]];
  const activaMovil={cobrar:"ventas",cotizaciones:"ventas",devoluciones:"ventas",caja:"inicio",apartados:"inicio",reportes:"inicio"}[vista]||vista;
  document.getElementById("navMovil").innerHTML=movil.map(([id,ic,tx])=>
    `<button type="button" class="${id==="vender"?"nav-vender ":""}${activaMovil===id?"activa":""}"
      aria-label="${tx}"${activaMovil===id?' aria-current="page"':""}
      onclick="ir('${id}')"><span class="ic" aria-hidden="true">${ic}</span><span class="tx">${tx}</span></button>`).join("");
}
function ir(id){
  if(backend.bloqueado)return;
  if(id==="catalogos"&&!esAdminUI())id="ventas";
  vista=id;
  document.body.dataset.vista=id;
  document.querySelectorAll(".seccion").forEach(s=>s.classList.remove("activa","animar"));
  const sec=document.getElementById("sec-"+id);
  sec.classList.add("activa");
  pintarNav();pintarTodo();
  requestAnimationFrame(()=>sec.classList.add("animar"));
  setTimeout(()=>sec.classList.remove("animar"),850);
  window.scrollTo({top:0,behavior:movimientoReducido()?"auto":"smooth"});
}
function pintarTodo(){
  pintarSelectorSucursal();
  pintarResumen();pintarProductos();pintarCarrito();
  pintarVentas();pintarFacturas();pintarCobrar();pintarCatalogo();
  pintarCotizaciones();pintarDevoluciones();
  pintarCaja();pintarApartados();pintarReportes();
  document.body.dataset.anchoTicket=String(datos.negocio.anchoTicket||80);
}
function htmlSelectorSucursal(){
  const s=sucursalActual();
  if(!s)return `<button class="selector-sucursal" onclick="abrirSucursal(null,'primera')">
    <span class="emoji-suc" style="background:#fff3d6">🏪</span>
    <span><b>Crea tu primera sucursal</b><small>Ej. Matriz · en 1 pantalla</small></span>
    <span class="cambiar">Crear ＋</span></button>`;
  const fija=!!sucursalUsuarioId();
  return `<button class="selector-sucursal" ${fija?"disabled":""} onclick="abrirSelectorSucursal()">
    <span class="emoji-suc" style="background:${colorSeguro(s.colorSuave)}">${esc(s.emoji||"🏪")}</span>
    <span><b>Estás en: ${esc(s.nombre)}</b>
    <small>${fija?"Tu sucursal · ventas y facturación independientes":
      esc([s.direccion,s.telefono].filter(Boolean).join(" · ")||"Toca para cambiar de sucursal")}</small></span>
    ${fija?`<span class="cambiar">🔒 Tu sucursal</span>`:`<span class="cambiar">Cambiar ▾</span>`}</button>`;
}
function pintarSelectorSucursal(){
  ["selectorSucursalInicio","selectorSucursalVender"].forEach(id=>{
    const el=document.getElementById(id);if(el)el.innerHTML=htmlSelectorSucursal();
  });
}
function vendidoHoySucursal(id){
  return datos.ventas.filter(v=>v.estado!=="cancelada"&&v.fecha===hoy()&&
    (id?(v.sucursalId===id):!v.sucursalId)).reduce((a,v)=>a+v.total,0);
}
function abrirSelectorSucursal(){
  if(sucursalUsuarioId())return;
  const actual=sucursalActual();
  abrirModal(`<h3>🏪 ¿En qué sucursal estás?</h3>
    <div class="desc">Toca tu sucursal. Las ventas nuevas se guardan ahí.</div>
    <div class="sucursales-grid">
    ${sucursalesActivas().map(s=>`<button class="tarjeta-sucursal ${actual&&actual.id===s.id?"actual":""}"
        onclick="elegirSucursal('${s.id}')">
      <span class="emoji-suc" style="background:${colorSeguro(s.colorSuave)}">${esc(s.emoji||"🏪")}</span>
      <div class="nombre-suc">${esc(s.nombre)} ${actual&&actual.id===s.id?"✅":""}</div>
      <div class="detalle">${esc([s.direccion,s.telefono].filter(Boolean).join(" · ")||"Sin dirección")}</div>
      <div class="detalle"><b>Hoy: ${dinero(vendidoHoySucursal(s.id))}</b></div>
    </button>`).join("")}
    </div>
    <div class="acciones">
      <button class="btn verde" onclick="abrirSucursal()">＋ Sucursal nueva</button>
      <button class="btn sec" onclick="cerrarModal();catalogo='sucursales';ir('catalogos')">⚙️ Administrar</button>
      <button class="btn sec" onclick="cerrarModal()">Cerrar</button>
    </div>`);
}
function elegirSucursal(id){
  if(sucursalUsuarioId()&&sucursalUsuarioId()!==id)return;
  datos.sucursalActualId=id;pos=nuevoPos();
  filtroVentaSucursal="actual";filtroFacturaSucursal="actual";
  guardar();cerrarModal();pintarTodo();
}
function pintarResumen(){
  forzarSucursalUsuario();
  const mes=hoy().slice(0,7);
  const ventasSuc=ventasSucursalActual(), facturasSuc=facturasSucursalActual();
  const delMes=ventasSuc.filter(v=>v.estado!=="cancelada"&&v.fecha.startsWith(mes));
  animarNumero(document.getElementById("vendidoMes"),delMes.reduce((a,v)=>a+v.total,0),dinero);
  document.getElementById("resumenMes").textContent=delMes.length?
    delMes.length+" venta(s) en "+mes:"Sin ventas todavía";
  animarNumero(document.getElementById("numVentas"),
    ventasSuc.filter(v=>v.estado!=="cancelada").length,enteroAnim);
  animarNumero(document.getElementById("numFacturas"),
    facturasSuc.filter(f=>f.estado!=="cancelada").length,enteroAnim);
  animarNumero(document.getElementById("numCobrar"),
    ventasSuc.filter(v=>v.estado==="credito").reduce((a,v)=>a+v.saldo,0),dinero);
  animarNumero(document.getElementById("numCatalogo"),productosSucursalActual().length,enteroAnim);
  animarNumero(document.getElementById("numSucursales"),sucursalesActivas().length,enteroAnim);
  animarNumero(document.getElementById("numCotizaciones"),
    datos.cotizaciones.filter(c=>c.estado==="abierta"&&enSucursal(c,sucursalActual()?.id)).length,enteroAnim);
  const elCaja=document.getElementById("numCaja");
  if(elCaja)animarNumero(elCaja,resumenCaja(hoy(),sucursalActual()?sucursalActual().id:null).esperado,dinero);
  const elAp=document.getElementById("numApartados");
  if(elAp)animarNumero(elAp,datos.apartados.filter(a=>a.estado==="apartado"&&enSucursal(a,sucursalActual()?.id)).length,enteroAnim);
  const elSb=document.getElementById("numStockBajo");
  if(elSb)animarNumero(elSb,productosSucursalActual().filter(p=>p.tipo==="producto"&&
    p.stock!==null&&p.stock!==undefined&&
    (stockEn(p,sucursalActual()?sucursalActual().id:null)??0)<=(p.stockMinimo??3)).length,enteroAnim);
  const rs=document.getElementById("resumenSucursales");
  if(rs)rs.innerHTML=(!sucursalUsuarioId()&&sucursalesActivas().length>1)?sucursalesActivas().map(s=>`
    <button class="mini-sucursal" onclick="elegirSucursal('${s.id}')">
      <div>${esc(s.emoji||"🏪")} <b>${esc(s.nombre)}</b></div>
      <div class="monto-suc">${dinero(vendidoHoySucursal(s.id))}</div>
      <div class="detalle">vendido hoy</div></button>`).join(""):"";
  const ultimas=[...ventasSuc].sort((a,b)=>b.creada-a.creada).slice(0,3);
  document.getElementById("ultimasVentas").innerHTML=ultimas.length?ultimas.map(tarjetaVenta).join(""):
    `<div class="vacio"><div class="grande">🛒</div><b>Aún no hay ventas</b>
     Toca el botón verde VENDER para empezar.</div>`;
}
function badgesVenta(v){
  let b="";
  if(v.estado==="cancelada")b+=`<span class="estado cancelada">CANCELADA</span>`;
  else if(v.estado==="credito")b+=`<span class="estado credito">A CRÉDITO · SALDO ${dinero(v.saldo)}</span>`;
  else b+=`<span class="estado pagada">PAGADA</span>`;
  if(v.estado!=="cancelada")
    b+=v.facturada?`<span class="estado facturada">FACTURADA</span>`
                  :`<span class="estado sinfacturar">SIN FACTURAR</span>`;
  if(v.devueltoTotal>0)b+=`<span class="estado credito">↩️ DEVOLUCIÓN ${dinero(v.devueltoTotal)}</span>`;
  return b;
}
function tarjetaVenta(v){
  const items=v.items.map(i=>i.nombre+" ×"+i.cantidad).join(", ");
  return `<button class="item" onclick="verVenta('${v.id}')">
    <div class="avatar">${v.items.length?emojiDeNombre(v.items[0].nombre,"",v.items[0].tipo):"🧾"}</div>
    <div><div class="principal">${esc(v.folio)} · ${esc(v.clienteNombre||"Sin cliente")}</div>
    <div class="detalle">${esc(v.fecha)} · ${emojiSucursalVenta(v)} ${esc(nombreSucursalVenta(v))} · ${esc(items)}</div>${badgesVenta(v)}</div>
    <div class="importe">${dinero(v.total)}</div></button>`;
}

/* ===== Ventas POS ===== */
function categorias(){
  return ["Todas",...new Set(productosSucursalActual().flatMap(p=>[p.categoria,p.marca]).filter(Boolean))];
}
const COLORES_POS=["#1764A5","#1e9e6a","#f9ab00","#ea4335","#4285f4","#9334e6","#e8710a","#0097a7"];
function colorPos(nombre){
  let h=0;for(const ch of String(nombre))h=(h*31+ch.codePointAt(0))>>>0;
  return COLORES_POS[h%COLORES_POS.length];
}

/* Emoji automático por nombre/categoría/tipo: que se entienda solo con verlo.
   Si el nombre ya trae emoji, se respeta. */
const EMOJIS_PALABRA=[
  ["taco","🌮"],["hamburguesa","🍔"],["burger","🍔"],["pizza","🍕"],["pollo","🍗"],
  ["carne","🥩"],["pan","🍞"],["pastel","🎂"],["cafe","☕"],["cerveza","🍺"],["vino","🍷"],
  ["refresco","🥤"],["jugo","🧃"],["agua","💧"],["bebida","🥤"],["comida","🍽️"],
  ["restaurante","🍽️"],["desayuno","🍳"],["helado","🍦"],["dulce","🍬"],["fruta","🍎"],
  ["zapato","👟"],["tenis","👟"],["pantalon","👖"],["vestido","👗"],["ropa","👕"],
  ["camisa","👕"],["playera","👕"],["bolsa","👜"],["reloj","⌚"],["joya","💍"],["lente","🕶️"],
  ["medicina","💊"],["farmacia","💊"],["salud","🩺"],["doctor","🩺"],["dental","🦷"],
  ["belleza","💄"],["maquillaje","💄"],["cabello","💇"],["peluqueria","💇"],["unas","💅"],
  ["mascota","🐾"],["perro","🐶"],["gato","🐱"],["veterinaria","🐾"],
  ["casa","🏠"],["hogar","🏠"],["mueble","🛋️"],["auto","🚗"],["carro","🚗"],["moto","🏍️"],
  ["computadora","💻"],["laptop","💻"],["celular","📱"],["telefono","📱"],["tecnologia","💻"],
  ["reparacion","🔧"],["taller","🔧"],["herramienta","🔨"],["construccion","🏗️"],
  ["limpieza","🧹"],["electricidad","💡"],["plomeria","🚿"],["transporte","🚕"],
  ["viaje","✈️"],["hotel","🏨"],["escuela","📚"],["curso","📚"],["libro","📖"],
  ["gimnasio","🏋️"],["gym","🏋️"],["deporte","⚽"],["juguete","🧸"],["regalo","🎁"],
  ["flor","🌸"],["planta","🌱"],["foto","📸"],["musica","🎵"],["juego","🎮"],
  ["factura","🧾"],["papel","🧾"],["dinero","💵"],["pago","💵"],["tarjeta","💳"],
  ["banco","🏦"],["credito","📒"],["cliente","👤"],["servicio","🛠️"],["producto","📦"]
];
const sinAcentos=s=>String(s||"").toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g,"");
function emojiDeNombre(nombre,categoria,tipo){
  const texto=String(nombre||"");
  const propio=texto.match(/\p{Extended_Pictographic}(?:\uFE0F|\u200D\p{Extended_Pictographic})*/u);
  if(propio)return propio[0];
  for(const fuente of [texto,categoria||""]){
    const palabras=sinAcentos(fuente).split(/[^a-z0-9]+/).filter(Boolean);
    for(const [clave,emoji] of EMOJIS_PALABRA)
      if(palabras.some(w=>w===clave||w===clave+"s"||w===clave+"es"||
          (clave.length>=4&&w.startsWith(clave))))return emoji;
  }
  return tipo==="producto"?"📦":"🛠️";
}
const emojiDe=p=>emojiDeNombre(p.nombre,p.categoria,p.tipo);
const emojiCategoria=cat=>cat==="Todas"?"✨":emojiDeNombre(cat,cat,"producto");
const COLORES_SUAVES_POS=["#e3eff8","#e2f4ea","#fff3d6","#fdecea","#e8f0fe","#f3e8fd","#fdeee2","#e0f4f6"];
function colorSuavePos(nombre){
  let h=0;for(const ch of String(nombre))h=(h*31+ch.codePointAt(0))>>>0;
  return COLORES_SUAVES_POS[h%COLORES_SUAVES_POS.length];
}
function pintarProductos(){
  document.getElementById("chipsCategorias").innerHTML=categorias().map(cat=>
    `<button class="chip ${pos.categoria===cat?"sel":""}" data-cat="${esc(cat)}" onclick="pos.categoria=this.dataset.cat;pintarProductos()">${emojiCategoria(cat)} ${esc(cat)}</button>`).join("");
  const q=(pos.busqueda||"").toLowerCase();
  const ventasPorProducto={};
  ventasSucursalActual().forEach(v=>{if(v.estado!=="cancelada")(v.items||[]).forEach(it=>{
    ventasPorProducto[it.productoId]=(ventasPorProducto[it.productoId]||0)+(Number(it.cantidad)||0);});});
  const lista=productosSucursalActual().filter(p=>
    (pos.categoria==="Todas"||p.categoria===pos.categoria||p.marca===pos.categoria)&&
    (!q||(p.nombre+" "+p.codigoBarras+" "+p.codigoInterno).toLowerCase().includes(q)))
    .sort((a,b)=>((b.favorito?1:0)-(a.favorito?1:0))||
      ((ventasPorProducto[b.id]||0)-(ventasPorProducto[a.id]||0))||
      String(a.nombre).localeCompare(String(b.nombre),"es"));
  document.getElementById("listaProductos").innerHTML=lista.length?lista.map(p=>{
    const cant=pos.items[p.id]||0;
    const conStock=p.tipo==="producto"&&p.stock!==null&&p.stock!==undefined;
    const existencia=conStock?stockEn(p,sucursalActual()?sucursalActual().id:null):null;
    return `<div class="producto ${cant?"en-carrito":""}" data-producto="${p.id}" role="button"
        aria-label="Agregar ${esc(p.nombre)}" onclick="cambiarCantidad('${p.id}',1,this)">
      <div class="cabecera-pos" style="background:${colorSuavePos(p.categoria||p.nombre)}">
        ${cant?`<div class="cant-grande">${cant}</div>`:""}
        <span class="emoji-pos" aria-hidden="true">${emojiDe(p)}</span>
      </div>
      <div class="cuerpo-pos">
      <div class="nombre">${esc(p.nombre)}</div>
      <div class="pills">
        <span class="pill">${p.tipo==="producto"?"📦 Producto":"🛠️ Servicio"}</span>
        ${p.categoria?`<span class="pill cat">${emojiCategoria(p.categoria)} ${esc(p.categoria)}</span>`:""}
        ${p.marca?`<span class="pill marca">🏷️ ${esc(p.marca)}</span>`:""}
        ${conStock?`<span class="pill ${existencia<=(p.stockMinimo??3)?"stock-bajo":""}">${existencia<=0?"🔴 Agotado":existencia<=(p.stockMinimo??3)?"⚠️":"✅"} Quedan ${existencia}</span>`:""}
        ${p.favorito?`<span class="pill favorito">⭐ Favorito</span>`:""}<span class="pill iva">🧾 IVA ✓</span>
      </div>
      <div class="precio">${dinero(Number((pos.preciosSel||{})[p.id])||p.precio)}</div>
      ${preciosDe(p).length>1?`<div class="precios-rapidos">${preciosDe(p).map(pr=>
        `<button class="precio-rapido ${(Number((pos.preciosSel||{})[p.id])||p.precio)===pr?"sel":""}"
          onclick="event.stopPropagation();pos.preciosSel=pos.preciosSel||{};pos.preciosSel['${p.id}']=${pr};pintarProductos();pintarCarrito()">${dinero(pr)}</button>`).join("")}</div>`:""}
      ${cant?`<div class="cantidad">
        <button aria-label="Quitar uno" onclick="event.stopPropagation();cambiarCantidad('${p.id}',-1,this)">−</button>
        <div class="valor">${cant}</div>
        <button aria-label="Agregar uno" onclick="event.stopPropagation();cambiarCantidad('${p.id}',1,this)">＋</button>
      </div>`:`<div class="agregar">＋ Agregar 🛒</div>`}
      </div>
    </div>`;
  }).join(""):
  `<div class="vacio" style="grid-column:1/-1"><div class="grande">📦</div>
   <b>Sin productos aquí</b>Da de alta productos y servicios en Catálogo, o carga el ejemplo.</div>`;
  const pista=document.getElementById("pistaProductos");
  const rejilla=document.getElementById("listaProductos");
  const revisarPista=()=>{
    if(!pista||!rejilla)return;
    const sobra=rejilla.scrollHeight>rejilla.clientHeight+24;
    const casiAbajo=rejilla.scrollTop+rejilla.clientHeight>=rejilla.scrollHeight-36;
    pista.classList.toggle("visible",sobra&&!casiAbajo);
  };
  if(rejilla)rejilla.onscroll=revisarPista;
  requestAnimationFrame(revisarPista);
}
function cambiarCantidad(id,delta,origen){
  const p=productoDe(id);
  const antes=pos.items[id]||0;
  let cant=Math.max(0,antes+delta);
  if(p.tipo==="producto"&&p.stock!==null&&p.stock!==undefined)cant=Math.min(cant,Math.max(0,stockEn(p,sucursalActual()?sucursalActual().id:null)??0));
  if(cant===0)delete pos.items[id];else pos.items[id]=cant;
  pintarProductos();pintarCarrito();
  if(cant!==antes&&!movimientoReducido()){
    const tarjeta=document.querySelector(`[data-producto="${id}"]`);
    if(tarjeta){
      tarjeta.classList.add("rebote");
      const valor=tarjeta.querySelector(".cantidad .valor");
      if(valor)valor.classList.add("pop");
      tarjeta.querySelectorAll(".emoji-pos,.cant-grande").forEach(el=>el.classList.add("pop-emoji"));
    }
    if(delta>0){
      vueloAlCarrito(origen);
      const carrito=document.getElementById("panelCarrito");
      carrito.classList.remove("latido");void carrito.offsetWidth;carrito.classList.add("latido");
    }
  }
}
let carritoAbierto=false;
function pintarCarrito(){
  const items=itemsCarrito();
  const t=desglose(items);
  const cliente=clienteDe(pos.clienteId);
  const piezas=items.reduce((a,it)=>a+it.cantidad,0);
  document.getElementById("panelCarrito").innerHTML=`
    ${carritoAbierto&&items.length?`<div class="detalle-carrito">
      <button class="cliente-elegido" onclick="elegirClienteVenta()">
        <span>👤</span><span>${cliente?esc(cliente.nombre):"Cliente: público en general"}</span>
        <span class="derecha">Cambiar ›</span></button>
      ${items.map(it=>`
      <div class="linea">
        <div class="info"><b>${esc(it.nombre)}</b><span>${dinero(it.precio)} c/u · IVA incluido</span></div>
        <div class="mini-cantidad">
          <button onclick="cambiarCantidad('${it.productoId}',-1,this)">−</button><b>${it.cantidad}</b>
          <button onclick="cambiarCantidad('${it.productoId}',1,this)">＋</button>
        </div>
        <div class="suma">${dinero(it.importe)}</div>
      </div>`).join("")}
      <div class="totales">
        <div class="r"><span>Subtotal (sin IVA)</span><span>${dinero(t.subtotal)}</span></div>
        <div class="r"><span>IVA incluido</span><span>${dinero(t.iva)}</span></div>
        <div class="r total"><span>Total</span><span>${dinero(t.total)}</span></div>
      </div>
      <div class="acciones">
        <button class="btn sec" onclick="guardarCotizacion()">📋 Cotizar</button>
        <button class="btn sec" onclick="guardarApartado()">📌 Apartar</button>
        <button class="btn sec" onclick="pos=nuevoPos();carritoAbierto=false;pintarProductos();pintarCarrito()">🗑️ Vaciar</button>
        <button class="btn" onclick="carritoAbierto=false;pintarCarrito()">Cerrar detalle</button>
      </div>
    </div>`:""}
    <div class="fila-barra">
      <div class="total-barra">
        <div class="lab">${items.length?piezas+" pieza(s) · ⚡ rápida o COBRAR":"Toca un producto para vender"}</div>
        <div class="cifra" id="totalCarrito">${dinero(t.total)}</div>
      </div>
      ${items.length?`<button class="btn-detalle" onclick="carritoAbierto=!carritoAbierto;pintarCarrito()">${carritoAbierto?"Ocultar":"🧾 Detalle"}</button>
      <button class="btn-rapida" onclick="confirmarVentaRapida()" aria-label="Venta rápida: contado en efectivo a público en general">⚡ Venta rápida</button>`:""}
      <button class="btn-cobrar" ${items.length?"":"disabled"} onclick="abrirPago()">💵 COBRAR →</button>
    </div>`;
  const totalEl=document.getElementById("totalCarrito");
  if(totalEl){totalEl.dataset.valor=ultimoTotalCarrito;animarNumero(totalEl,t.total,dinero);}
  ultimoTotalCarrito=items.length?t.total:0;
}
let ultimoTotalCarrito=0;
function agregarPrimeroBusqueda(){
  const q=(pos.busqueda||"").toLowerCase().trim();
  if(!q)return;
  const p=productosSucursalActual().find(x=>(x.codigoBarras||"").toLowerCase()===q)||
    productosSucursalActual().find(x=>(x.nombre+" "+x.codigoBarras+" "+x.codigoInterno).toLowerCase().includes(q));
  if(!p)return;
  cambiarCantidad(p.id,1,null);
  pos.busqueda="";const b=document.getElementById("buscarProducto");if(b)b.value="";
  pintarProductos();
}
function confirmarVentaRapida(){
  const items=itemsCarrito();if(!items.length)return;
  const t=desglose(items);
  const piezas=items.reduce((a,it)=>a+it.cantidad,0);
  abrirModal(`<div class="centrado"><div style="font-size:52px">⚡</div>
    <h3>Venta rápida</h3>
    <div class="desc">De contado, en efectivo, a público en general.<br>
    ${piezas} pieza(s) · ${esc(sucursalActual()?sucursalActual().nombre:"")}</div>
    <div class="total-gigante"><div class="lab">Total</div>
      <div class="cifra">${dinero(t.total)}</div>
      <div class="desglose">Subtotal ${dinero(t.subtotal)} + IVA ${dinero(t.iva)}</div></div></div>
    <div class="pie-modal no-imprimir">
      <button class="btn-gigante" onclick="ventaRapida()">⚡ COBRAR ${dinero(t.total)}</button>
      <button class="btn-volver" onclick="cerrarModal()">← Volver</button></div>`);
}
function ventaRapida(){
  if(!itemsCarrito().length)return;
  pos.clienteId=null;
  pago={tipo:"contado",formaPago:"Efectivo",cuentaId:cuentasSucursal()[0]?.id||null,
        descuentos:0,isr:0,ieps:0,intereses:0,comision:0,recibido:"",
        vendedor:pos.vendedor||"",usarPuntos:false,diasCredito:30,notas:"",mas:false};
  realizarVenta();
}
function elegirClienteVenta(desde){
  const volver=desde==="pago"?"pintarPago()":"pintarCarrito()";
  abrirModal(`<h3>¿Quién compra?</h3><div class="desc">Toca un cliente, o deja público en general.</div>
    <div class="lista" style="max-height:52dvh">
      <button class="item" onclick="pos.clienteId=null;${volver}">
        <div class="avatar">👥</div><div><div class="principal">Público en general</div>
        <div class="detalle">Venta de mostrador</div></div>
        <div class="importe">${pos.clienteId?"›":"✓"}</div></button>
      ${datos.clientes.map(c=>`<button class="item" onclick="pos.clienteId='${c.id}';${volver}">
        <div class="avatar">👤</div>
        <div><div class="principal">${esc(c.nombre)}</div><div class="detalle">${esc(c.rfc||"Sin RFC")}</div></div>
        <div class="importe">${pos.clienteId===c.id?"✓":"›"}</div></button>`).join("")}
    </div>
    <div class="acciones"><button class="btn sec" onclick="abrirCliente(null,'${desde==="pago"?"pago":"venta"}')">＋ Cliente nuevo</button>
    <button class="btn" onclick="${volver}">← Volver</button></div>`);
}

/* ===== Verificar venta y forma de pago ===== */
const FORMAS_PAGO=[
  ["Efectivo","01"],["Transferencia","03"],["Tarjeta de crédito","04"],
  ["Tarjeta de débito","28"],["Por definir","99"]
];
function pasosHtml(actual){
  const pasos=["🛒 ¿Qué vendes?","💵 Cobrar","🧾 Facturar"];
  return `<div class="pasos" aria-label="Paso ${actual} de 3">`+pasos.map((tx,i)=>{
    const n=i+1, clase=n<actual?"hecho":n===actual?"activo":"";
    const bola=n<actual?"✓":n;
    return `${i?`<div class="raya ${n<=actual?"hecha":""}"></div>`:""}
      <div class="paso ${clase}"><span class="bola">${bola}</span>${tx}</div>`;
  }).join("")+"</div>";
}
const ICONOS_PAGO={"Efectivo":"💵","Transferencia":"🏦","Tarjeta de crédito":"💳",
  "Tarjeta de débito":"🏧","Por definir":"❓"};
const ultimaFormaPago=()=>{
  try{const f=localStorage.getItem("factura-ultima-forma-pago");
    return FORMAS_PAGO.some(([n])=>n===f)?f:"Efectivo";}catch(e){return "Efectivo";}
};
function abrirPago(){
  const items=itemsCarrito();
  if(!items.length)return;
  pago={tipo:"contado",formaPago:ultimaFormaPago(),cuentaId:cuentasSucursal()[0]?.id||null,
        descuentos:0,isr:0,ieps:0,intereses:0,comision:0,recibido:"",vendedor:pos.vendedor||"",
        usarPuntos:false,diasCredito:30,notas:"",mas:false};
  pintarPago();
}
function pintarPago(){
  const items=itemsCarrito();
  const cliente=clienteDe(pos.clienteId);
  const t=desglose(items,{...pago,puntos:pago.usarPuntos&&cliente?(cliente.puntos||0):0});
  const cambio=pago.formaPago==="Efectivo"&&pago.recibido!==""?
    r2(Number(pago.recibido)-t.total):null;
  const piezas=items.reduce((a,it)=>a+it.cantidad,0);
  abrirModal(`<div class="cobrar-compacto">${pasosHtml(2)}
    <div class="total-gigante">
      <div class="lab">Total a cobrar</div>
      <div class="cifra" id="totalPagoGrande">${dinero(t.total)}</div>
      <div class="desglose">${piezas} pieza(s) · Subtotal ${dinero(t.subtotal)} + IVA ${dinero(t.iva)}</div>
    </div>
    <div class="fila-cliente">
      <button class="tarjeta-cliente" onclick="elegirClienteVenta('pago')" aria-label="Quién compra: ${cliente?esc(cliente.nombre):"Público en general"}. Toca para cambiar">
        <span class="ic">👤</span>
        <span>${cliente?esc(cliente.nombre):"Público en general"}
        <small>${cliente?esc(cliente.rfc||"Sin RFC"):"¿Quién compra? Toca para elegir"}</small></span>
        <span class="derecha">›</span></button>
      ${sucursalActual()?`<div class="sucursal-pill">🏪 ${esc(sucursalActual().emoji||"🏪")} ${esc(sucursalActual().nombre)}</div>`:""}
    </div>
    ${sucursalActual()?"":`<div class="aviso">🏪 Primero crea tu sucursal (ej. Matriz). Toca REALIZAR VENTA y te guío.</div>`}
    <div class="pregunta">¿Cómo te pagan?</div>
    <div class="opciones">
      <button class="opcion ${pago.tipo==="contado"?"sel":""}" onclick="pago.tipo='contado';pintarPago()">
        <span class="ic">💵</span>De contado<small>Paga ahorita</small></button>
      <button class="opcion ${pago.tipo==="credito"?"sel":""}" onclick="pago.tipo='credito';pintarPago()">
        <span class="ic">📒</span>A crédito<small>Paga después</small></button>
    </div>
    ${pago.tipo==="credito"&&!cliente?`<div class="aviso">Para vender a crédito toca arriba y elige un cliente: el saldo quedará en Por cobrar.</div>`:""}
    <div class="pregunta">¿Con qué paga?</div>
    <div class="opciones tres">${FORMAS_PAGO.map(([nombre])=>
      `<button class="opcion ${pago.formaPago===nombre?"sel":""}" onclick="pago.formaPago='${nombre}';pintarPago()">
        <span class="ic">${ICONOS_PAGO[nombre]||"💰"}</span>${nombre.replace("Tarjeta de ","Tarjeta ")}
      </button>`).join("")}</div>
    ${cliente&&(cliente.puntos||0)>0?`<div class="pregunta">⭐ Puntos de ${esc(cliente.nombre)}: ${cliente.puntos} (= $${cliente.puntos})</div>
    <div class="opciones">
      <button class="opcion ${!pago.usarPuntos?"sel":""}" onclick="pago.usarPuntos=false;pintarPago()">
        <span class="ic">💵</span>Guardar puntos<small>Para después</small></button>
      <button class="opcion ${pago.usarPuntos?"sel":""}" onclick="pago.usarPuntos=true;pintarPago()">
        <span class="ic">⭐</span>Pagar con puntos<small>Descuenta $${cliente.puntos}</small></button>
    </div>`:""}
    ${pago.tipo==="credito"?`<div class="pregunta">📅 ¿En cuántos días paga?</div>
    <div class="chips">${[15,30,60].map(d=>`<button class="chip ${pago.diasCredito===d?"sel":""}"
      onclick="pago.diasCredito=${d};pintarPago()">${d} días</button>`).join("")}</div>`:""}
    <button class="btn-mas" onclick="pago.mas=!pago.mas;pintarPago()">${pago.mas?"▲ Ocultar opciones":"⚙️ Más opciones"}</button>
    ${pago.mas?`<div class="mas-opciones">
      ${items.map(it=>`<div class="linea"><div class="info"><b>${esc(it.nombre)}</b>
        <span>${dinero(it.precio)} × ${it.cantidad}</span></div>
        <div class="suma">${dinero(it.importe)}</div></div>`).join("")}
      <label class="campo">Cuenta receptora</label>
      <div class="chips">${cuentasSucursal().length?cuentasSucursal().map(c=>
        `<button class="chip ${pago.cuentaId===c.id?"sel":""}" onclick="pago.cuentaId='${c.id}';pintarPago()">${esc(c.nombre)}</button>`).join("")
        :`<span class="detalle">Sin cuentas en catálogo. </span><button class="chip" onclick="abrirCuenta(null,'pago')">＋ Agregar cuenta</button>`}</div>
      ${pago.formaPago==="Efectivo"&&pago.tipo==="contado"?`
        <label class="campo">¿Con cuánto paga? (para el cambio)</label>
        <input class="campo" type="number" min="0" step="0.01" inputmode="decimal" value="${pago.recibido}" placeholder="0.00"
          oninput="pago.recibido=this.value;actualizarTotalesPago()">`:""}
      <div class="dos">
        <div><label class="campo">Descuentos</label>
          <input class="campo" type="number" min="0" step="0.01" inputmode="decimal" value="${pago.descuentos||""}" placeholder="0.00"
            oninput="pago.descuentos=Number(this.value||0);actualizarTotalesPago()"></div>
        <div><label class="campo">Intereses</label>
          <input class="campo" type="number" min="0" step="0.01" inputmode="decimal" value="${pago.intereses||""}" placeholder="0.00"
            oninput="pago.intereses=Number(this.value||0);actualizarTotalesPago()"></div>
        <div><label class="campo">ISR retenido</label>
          <input class="campo" type="number" min="0" step="0.01" inputmode="decimal" value="${pago.isr||""}" placeholder="0.00"
            oninput="pago.isr=Number(this.value||0);actualizarTotalesPago()"></div>
        <div><label class="campo">IEPS</label>
          <input class="campo" type="number" min="0" step="0.01" inputmode="decimal" value="${pago.ieps||""}" placeholder="0.00"
            oninput="pago.ieps=Number(this.value||0);actualizarTotalesPago()"></div>
        <div><label class="campo">Vendedor (opcional)</label>
          <input class="campo" value="${esc(pago.vendedor)}" oninput="pago.vendedor=this.value"></div>
        <div><label class="campo">Comisión de venta</label>
          <input class="campo" type="number" min="0" step="0.01" inputmode="decimal" value="${pago.comision||""}" placeholder="0.00"
            oninput="pago.comision=Number(this.value||0)"></div>
      </div>
      <label class="campo">Notas de la venta (opcional)</label>
      <input class="campo" value="${esc(pago.notas)}" oninput="pago.notas=this.value">
      <div class="totales" id="totalesPago">${htmlTotalesVenta(t,cambio)}</div>
    </div>`:`<div id="totalesPago" style="display:none"></div>`}
    <div class="pie-modal no-imprimir"><div id="errorPago"></div>
    <button class="btn-gigante" onclick="realizarVenta()">✅ REALIZAR VENTA</button>
    <button class="btn-volver" onclick="cerrarModal()">← Volver</button></div></div>`);
}
function htmlTotalesVenta(t,cambio){
  return `<div class="r"><span>Subtotal</span><span>${dinero(t.subtotal)}</span></div>
    <div class="r"><span>Descuentos</span><span>${dinero(t.descuentos)}</span></div>
    ${t.puntos?`<div class="r"><span>⭐ Puntos usados</span><span>-${dinero(t.puntos)}</span></div>`:""}
    <div class="r"><span>ISR retenido</span><span>${dinero(t.isr)}</span></div>
    <div class="r"><span>IEPS</span><span>${dinero(t.ieps)}</span></div>
    <div class="r"><span>IVA incluido</span><span>${dinero(t.iva)}</span></div>
    <div class="r"><span>Intereses</span><span>${dinero(t.intereses)}</span></div>
    <div class="r total"><span>Total</span><span id="totalPago">${dinero(t.total)}</span></div>
    ${cambio!==null?`<div class="r"><span>Cambio</span><span>${dinero(Math.max(0,cambio))}</span></div>`:""}`;
}
function actualizarTotalesPago(){
  const cliente=clienteDe(pos.clienteId);
  const t=desglose(itemsCarrito(),{...pago,puntos:pago.usarPuntos&&cliente?(cliente.puntos||0):0});
  const cambio=pago.formaPago==="Efectivo"&&pago.recibido!==""?r2(Number(pago.recibido)-t.total):null;
  const el=document.getElementById("totalesPago");
  if(el&&el.style.display!=="none"){
  const previo=document.getElementById("totalPago");
  const desde=previo?Number(previo.dataset.valor||t.total):t.total;
  el.innerHTML=htmlTotalesVenta(t,cambio);
  const totalEl=document.getElementById("totalPago");
  if(totalEl){totalEl.dataset.valor=desde;animarNumero(totalEl,t.total,dinero);}
  }
  const grande=document.getElementById("totalPagoGrande");
  if(grande)animarNumero(grande,t.total,dinero);
}
function realizarVenta(){
  const items=itemsCarrito();
  const cliente=clienteDe(pos.clienteId);
  const t=desglose(items,{...pago,puntos:pago.usarPuntos&&cliente?(cliente.puntos||0):0});
  const sucursal=sucursalActual();
  if(!sucursal){abrirSucursal(null,"primera");return;}
  if(pago.tipo==="credito"&&!cliente){
    document.getElementById("errorPago").innerHTML=
      `<div class="aviso">Asigna un cliente para vender a crédito, o cambia a De contado.</div>`;
    return;
  }
  if(t.total<0||(t.total===0&&!t.puntos)){
    document.getElementById("errorPago").innerHTML=
      `<div class="aviso">El total quedó en cero. Revisa precios y descuentos.</div>`;
    return;
  }
  const cuenta=cuentaDe(pago.cuentaId);
  const venta={
    id:uid(),idempotencyKey:uid()+uid(),folio:siguienteFolioSucursal("ventas",sucursal.id,"V-"),
    fecha:hoy(),creada:Date.now(),
    clienteId:pos.clienteId,clienteNombre:cliente?cliente.nombre:"",
    vendedor:pago.vendedor.trim(),
    tipo:pago.tipo,estado:pago.tipo==="credito"?"credito":"pagada",
    formaPago:pago.formaPago,cuentaId:pago.cuentaId,cuentaNombre:cuenta?cuenta.nombre:"",
    sucursalId:sucursal.id,sucursalNombre:sucursal.nombre,
    sucursalEmoji:sucursal.emoji||"🏪",sucursalCp:sucursal.cp||"",
    puntosUsados:t.puntos||0,puntosGanados:Math.floor(t.total/10),
    notas:(pago.notas||"").trim(),
    vence:pago.tipo==="credito"?new Date(Date.now()+pago.diasCredito*86400000)
      .toLocaleDateString("en-CA",{timeZone:"America/Mexico_City"}):"",
    items,subtotal:t.subtotal,descuentos:t.descuentos,isr:t.isr,ieps:t.ieps,
    iva:t.iva,intereses:t.intereses,total:t.total,
    saldo:pago.tipo==="credito"?t.total:0,comision:r2(pago.comision),
    eticket:uid().toUpperCase(),facturada:false,facturaId:null
  };
  moverStock(items,sucursal.id,-1,"Venta",venta.folio);
  if(cliente)cliente.puntos=Math.max(0,(cliente.puntos||0)-venta.puntosUsados)+venta.puntosGanados;
  datos.ventas.push(venta);
  try{localStorage.setItem("factura-ultima-forma-pago",venta.formaPago);}catch(e){}
  if(datos.negocio&&datos.negocio.facturarSolo&&!venta.clienteId)crearFacturaPublico(venta);
  guardar();
  pos=nuevoPos();pago=null;carritoAbierto=false;
  pintarTodo();
  abrirEticket(venta.id,true);
  setTimeout(()=>confeti(1),140);
}
function abrirEticket(ventaId,recien){
  const v=ventaDe(ventaId);
  abrirModal(`${recien?pasosHtml(3):""}<div class="centrado">
    ${recien?htmlCheck()+"<h3>¡Venta realizada! 🎉</h3>":"<h3>E-Ticket</h3>"}
    <div class="desc">Que tu cliente escanee el QR para su comprobante.</div>
    <div class="ticket">
    <div class="principal" style="font-size:24px">${esc(v.folio)} · ${dinero(v.total)}</div>
    <div class="sucursal-ticket">${emojiSucursalVenta(v)} ${esc(nombreSucursalVenta(v))}${v.sucursalCp?" · CP "+esc(v.sucursalCp):""}</div>
    <div class="detalle">${esc(v.clienteNombre||"Público en general")} · ${esc(v.fecha)} · Código para facturar</div>
    ${qrDemo("ETICKET-DEMO-"+v.eticket+"-"+v.folio+"-"+v.total)}
    ${v.puntosGanados?`<div class="detalle">⭐ Ganó ${v.puntosGanados} puntos</div>`:""}
    <div class="detalle">${esc(datos.negocio.mensajeTicket||"")}${datos.negocio.redes?" · "+esc(datos.negocio.redes):""}</div>
    </div>
    </div>
    ${v.facturada&&v.facturaId?`<div class="ok">🧾 Factura lista · ${esc((facturaDe(v.facturaId)||{}).folio||"")}</div>`:""}
    <div class="no-imprimir pie-modal">
      ${v.estado!=="cancelada"&&!v.facturada?
        `<button class="btn-gigante" onclick="facturarPublicoUnToque('${v.id}')">🧾 FACTURAR</button>
         <button class="btn sec" onclick="abrirFacturar('${v.id}')">👤 Facturar a un cliente con RFC</button>`:""}
      ${v.facturada&&v.facturaId?
        `<button class="btn-gigante" onclick="cerrarModal();ir('${recien?"inicio":"ventas"}')">✅ TERMINAR</button>
         <button class="btn sec" onclick="verFactura('${v.facturaId}')">🧾 Ver factura</button>
         <button class="btn sec" onclick="descargarXml('${v.facturaId}')">⬇️ Descargar factura</button>`:""}
      <button class="btn sec" onclick="window.print()">🖨️ Imprimir ticket</button>
      <button class="btn sec" onclick="compartirVenta('${v.id}')">💬 WhatsApp</button>
      ${v.facturada&&v.facturaId?"":`<button class="btn-terminar" onclick="cerrarModal();ir('${recien?"inicio":"ventas"}')">✅ TERMINAR</button>`}
    </div>`);
}

/* ===== Ventas realizadas ===== */
function filtrosExtraVenta(){
  return (["semana","mes"].includes(filtroFechaVenta)?1:0)
    +(["facturada","cancelada"].includes(filtroVenta)?1:0)
    +(filtroVentaSucursal!=="actual"?1:0);
}
function pintarVentas(){
  const extra=filtrosExtraVenta();
  const principales=[
    ["todas","Todas",filtroVenta==="todas"&&filtroFechaVenta==="todo",
      "filtroVenta='todas';filtroFechaVenta='todo';pintarVentas()"],
    ["hoy","📅 Hoy",filtroFechaVenta==="hoy",
      `filtroFechaVenta=filtroFechaVenta==='hoy'?'todo':'hoy';pintarVentas()`],
    ["pagada","✅ Pagadas",filtroVenta==="pagada",
      "filtroVenta=filtroVenta==='pagada'?'todas':'pagada';pintarVentas()"],
    ["credito","💳 A crédito",filtroVenta==="credito",
      "filtroVenta=filtroVenta==='credito'?'todas':'credito';pintarVentas()"],
    ["sinfacturar","✏️ Sin facturar",filtroVenta==="sinfacturar",
      "filtroVenta=filtroVenta==='sinfacturar'?'todas':'sinfacturar';pintarVentas()"]];
  document.getElementById("filtrosVenta").innerHTML=principales.map(([id,tx,sel,accion])=>
    `<button class="chip ${sel?"sel":""}" onclick="${accion}">${tx}</button>`).join("")
    +`<button class="chip ${extra?"sel":""}" onclick="abrirFiltrosVentas()">⚙️ Filtros${
      extra?`<span class="contador">${extra}</span>`:""}</button>`;
  const rv=document.getElementById("resumenVentas");
  if(rv){const hoyVentas=ventasSucursalActual().filter(v=>v.estado!=="cancelada"&&v.fecha===hoy());
    const mesVentas=ventasSucursalActual().filter(v=>v.estado!=="cancelada"&&v.fecha.startsWith(hoy().slice(0,7)));
    rv.innerHTML=`<div class="dato"><span class="etiqueta">📅 Hoy</span>
      <span class="monto">${dinero(hoyVentas.reduce((a,v)=>a+v.total,0))}</span>
      <span class="conteo">${hoyVentas.length} venta(s)</span></div>
      <div class="separador"></div>
      <div class="dato"><span class="etiqueta">🗓️ Este mes</span>
      <span class="monto">${dinero(mesVentas.reduce((a,v)=>a+v.total,0))}</span>
      <span class="conteo">${mesVentas.length} venta(s)</span></div>`;}
  const q=(document.getElementById("buscarVenta").value||"").toLowerCase();
  const lista=datos.ventas.filter(v=>{
      if(filtroVenta==="todas")return true;
      if(filtroVenta==="facturada")return v.facturada&&v.estado!=="cancelada";
      if(filtroVenta==="sinfacturar")return !v.facturada&&v.estado!=="cancelada";
      return v.estado===filtroVenta;
    })
    .filter(v=>enPeriodo(v.fecha,filtroFechaVenta))
    .filter(v=>sucursalUsuarioId()?v.sucursalId===sucursalUsuarioId():(filtroVentaSucursal==="todas"||v.sucursalId===(filtroVentaSucursal==="actual"?sucursalActual()?.id:filtroVentaSucursal)))
    .filter(v=>!q||(v.folio+" "+v.clienteNombre+" "+(v.vendedor||"")+" "+nombreSucursalVenta(v)+" "+(v.notas||"")).toLowerCase().includes(q))
    .sort((a,b)=>b.creada-a.creada);
  document.getElementById("listaVentas").innerHTML=lista.length?lista.map(tarjetaVenta).join(""):
    `<div class="vacio"><div class="grande">🧾</div><b>Sin ventas aquí</b>Prueba otro filtro o haz una venta nueva.</div>`;
}
let borradorFiltrosVenta=null;
function abrirFiltrosVentas(){
  borradorFiltrosVenta={fecha:filtroFechaVenta,estado:filtroVenta,sucursal:filtroVentaSucursal};
  pintarFiltrosVentas();
}
function pintarFiltrosVentas(){
  const b=borradorFiltrosVenta;if(!b)return;
  const chips=(opciones,actual,accion)=>`<div class="chips">`+opciones.map(([id,tx])=>
    `<button class="chip ${actual===id?"sel":""}" onclick="${accion}('${id}')">${tx}</button>`).join("")+`</div>`;
  abrirModal(`<h3>⚙️ Filtros de ventas</h3>
    <div class="grupo-filtro">📅 Fecha</div>
    ${chips([["todo","♾️ Todas"],["hoy","Hoy"],["semana","🗓️ Semana"],["mes","📆 Este mes"]],b.fecha,"borradorFechaVenta")}
    <div class="grupo-filtro">🧾 Estado</div>
    ${chips([["todas","Todas"],["pagada","✅ Pagadas"],["credito","💳 A crédito"],
             ["facturada","📄 Facturadas"],["sinfacturar","✏️ Sin facturar"],["cancelada","🚫 Canceladas"]],b.estado,"borradorEstadoVenta")}
    <div class="grupo-filtro">🏪 Sucursal</div>
    ${chips([["actual","🏪 Solo esta sucursal"],["todas","Todas las sucursales"],
             ...datos.sucursales.map(su=>[su.id,esc(su.emoji||"🏪")+" "+esc(su.nombre)])],b.sucursal,"borradorSucursalVenta")}
    <div class="acciones">
      <button class="btn sec" onclick="limpiarFiltrosVentas()">Limpiar</button>
      <button class="btn verde" onclick="aplicarFiltrosVentas()">Aplicar</button>
    </div>`);
}
function borradorFechaVenta(id){borradorFiltrosVenta.fecha=id;pintarFiltrosVentas();}
function borradorEstadoVenta(id){borradorFiltrosVenta.estado=id;pintarFiltrosVentas();}
function borradorSucursalVenta(id){borradorFiltrosVenta.sucursal=id;pintarFiltrosVentas();}
function limpiarFiltrosVentas(){
  borradorFiltrosVenta={fecha:"todo",estado:"todas",sucursal:"actual"};
  pintarFiltrosVentas();
}
function aplicarFiltrosVentas(){
  const b=borradorFiltrosVenta;if(!b)return;
  filtroFechaVenta=b.fecha;filtroVenta=b.estado;filtroVentaSucursal=b.sucursal;
  borradorFiltrosVenta=null;cerrarModal();pintarVentas();
}
function verVenta(id){
  const v=ventaDe(id);if(!v)return;
  abrirModal(`<h3>${esc(v.folio)} · ${dinero(v.total)}</h3>
    <div class="desc">${esc(v.clienteNombre||"Sin cliente")} · ${esc(v.fecha)}
      · ${emojiSucursalVenta(v)} ${esc(nombreSucursalVenta(v))}
      ${v.vendedor?" · Vendedor: "+esc(v.vendedor):""}
      ${v.comision?" · Comisión: "+dinero(v.comision):""}
      ${v.notas?"<br>📝 "+esc(v.notas):""}</div>
    ${badgesVenta(v)}
    ${v.items.map(it=>`<div class="linea"><div class="info"><b>${esc(it.nombre)}</b>
      <span>${dinero(it.precio)} × ${it.cantidad}</span></div>
      <div class="suma">${dinero(it.importe)}</div></div>`).join("")}
    <div class="totales">${htmlTotalesVenta(v,null)}
      <div class="r"><span>Forma de pago</span><span>${esc(v.formaPago)}${v.cuentaNombre?" · "+esc(v.cuentaNombre):""}</span></div>
      ${v.estado==="credito"?`<div class="r"><span>Saldo por cobrar</span><span>${dinero(v.saldo)}</span></div>`:""}
    </div>
    <div class="acciones no-imprimir">
      ${v.estado!=="cancelada"&&!v.facturada?`<button class="btn verde" onclick="abrirFacturar('${v.id}')">📄 Facturar venta</button>`:""}
      ${v.facturada&&v.facturaId?`<button class="btn" onclick="verFactura('${v.facturaId}')">Ver factura</button>`:""}
      ${v.estado==="credito"?`<button class="btn" onclick="abrirAbono('${v.id}')">Registrar abono</button>`:""}
      ${v.estado!=="cancelada"?`<button class="btn sec" onclick="abrirDevolucion('${v.id}')">↩️ Devolver</button>`:""}
      <button class="btn sec" onclick="abrirEticket('${v.id}')">E-ticket</button>
      <button class="btn sec" onclick="compartirVenta('${v.id}')">💬 WhatsApp</button>
      ${v.facturada&&v.tipo==="credito"?`<button class="btn sec" onclick="complementoPago('${v.id}')">💳 Complemento de pago</button>`:""}
      ${esAdminUI()?`<button class="btn sec" onclick="abrirEditarVenta('${v.id}')">✏️ Editar datos</button>`:""}
      ${esAdminUI()&&v.estado!=="cancelada"&&!v.facturada?`<button class="btn rojo" onclick="confirmarCancelarVenta('${v.id}')">Cancelar venta</button>`:""}
      <button class="btn sec" onclick="cerrarModal()">Cerrar</button>
    </div>`);
}
let motivoCancelacion="Error de captura";
function chipsMotivo(volver){
  return `<label class="campo">Motivo</label><div class="chips">
    ${["Error de captura","Cliente se arrepintió","Duplicada","Otro"].map(m=>
      `<button class="chip ${motivoCancelacion===m?"sel":""}" data-motivo="${m}"
        onclick="motivoCancelacion=this.dataset.motivo;${volver}">${m}</button>`).join("")}</div>`;
}
function abrirEditarVenta(id){
  const v=ventaDe(id);formEstado={vendedor:v.vendedor||"",notas:v.notas||""};
  abrirModal(`<h3>✏️ Editar datos de la venta ${esc(v.folio)}</h3>
    <div class="desc">Solo vendedor y notas. Montos e historial no se tocan.</div>
    ${campoForm("Vendedor","vendedor")}
    ${campoForm("Notas","notas")}
    <div class="acciones">
      <button class="btn sec" onclick="verVenta('${id}')">Cancelar</button>
      <button class="btn verde" onclick="guardarEditarVenta('${id}')">💾 Guardar</button>
    </div>`);
}
function guardarEditarVenta(id){
  const v=ventaDe(id);
  v.vendedor=String(formEstado.vendedor||"").trim();
  v.notas=String(formEstado.notas||"").trim();
  guardar();pintarTodo();verVenta(id);
}
function confirmarCancelarVenta(id){
  abrirModal(`<h3>¿Cancelar esta venta?</h3>
    <div class="desc">Queda en el historial como cancelada y el stock regresa. No se borra.</div>
    ${chipsMotivo(`confirmarCancelarVenta('${id}')`)}
    <div class="acciones"><button class="btn sec" onclick="verVenta('${id}')">No, volver</button>
    <button class="btn rojo" onclick="cancelarVenta('${id}')">Sí, cancelar</button></div>`);
}
function cancelarVenta(id){
  const v=ventaDe(id);
  if(datos.devoluciones.some(d=>d.ventaId===id)){
    abrirModal(`<h3>No se puede cancelar</h3><div class="desc">Esta venta ya tiene devoluciones. Queda en el historial.</div>
    <div class="acciones"><button class="btn" onclick="cerrarModal()">Entendido</button></div>`);return;
  }
  const cli=clienteDe(v.clienteId);
  if(cli)cli.puntos=Math.max(0,(cli.puntos||0)-(v.puntosGanados||0))+(v.puntosUsados||0);
  moverStock(v.items,v.sucursalId,1,"Cancelación de venta",v.folio);
  v.estado="cancelada";v.saldo=0;v.motivoCancelacion=motivoCancelacion;
  guardar();cerrarModal();pintarTodo();
}

/* ===== Cuentas por cobrar ===== */
function pintarCobrar(){
  const lista=ventasSucursalActual().filter(v=>v.estado==="credito"&&v.saldo>0)
    .sort((a,b)=>b.creada-a.creada);
  document.getElementById("listaCobrar").innerHTML=lista.length?lista.map(v=>`
    <button class="item" onclick="abrirAbono('${v.id}')">
      <div class="avatar">📒</div>
      <div><div class="principal">${esc(v.clienteNombre||"Sin cliente")}</div>
      <div class="detalle">${esc(v.folio)} · ${esc(v.fecha)} · ${emojiSucursalVenta(v)} ${esc(nombreSucursalVenta(v))} · Total ${dinero(v.total)}</div>
      <span class="estado credito">SALDO ${dinero(v.saldo)}</span>
      ${v.vence?`<span class="estado ${v.vence<hoy()?"cancelada":"sinfacturar"}">${v.vence<hoy()?"⚠️ VENCIDA":"Vence"} ${esc(v.vence)}</span>`:""}</div>
      <div class="importe">${dinero(v.saldo)}</div></button>`).join(""):
    `<div class="vacio"><div class="grande">✅</div><b>Nada por cobrar</b>
     Las ventas a crédito aparecerán aquí con su saldo.</div>`;
}
let abonoEstado=null;
function abrirAbono(ventaId){
  const v=ventaDe(ventaId);
  abonoEstado={ventaId,monto:"",formaPago:"Transferencia",cuentaId:cuentasSucursal()[0]?.id||null};
  const abonos=datos.abonos.filter(a=>a.ventaId===ventaId);
  abrirModal(`<h3>Abono · ${esc(v.folio)}</h3>
    <div class="desc">${esc(v.clienteNombre)} · Total ${dinero(v.total)} · Saldo ${dinero(v.saldo)}</div>
    ${abonos.length?abonos.map(a=>`<div class="linea"><div class="info"><b>${dinero(a.monto)}</b>
      <span>${esc(a.fecha)} · ${esc(a.formaPago)}${a.cuentaNombre?" · "+esc(a.cuentaNombre):""}</span></div>
      ${esAdminUI()?`<button class="btn sec" onclick="abrirEditarAbono('${a.id}')">✏️ Editar</button>
      <button class="btn rojo" onclick="confirmarBorrarAbono('${a.id}')">🗑️ Eliminar</button>`:""}</div>`).join(""):""}
    <label class="campo">Monto del abono</label>
    <input class="campo" id="montoAbono" type="number" min="0" step="0.01" inputmode="decimal" placeholder="0.00">
    <label class="campo">Forma de pago</label>
    <div class="chips" id="chipsAbono">${FORMAS_PAGO.map(([nombre])=>
      `<button class="chip ${abonoEstado.formaPago===nombre?"sel":""}" data-forma="${nombre}"
        onclick="abonoEstado.formaPago='${nombre}';marcarChips('chipsAbono','data-forma','${nombre}')">${nombre}</button>`).join("")}</div>
    <label class="campo">Cuenta receptora</label>
    <div class="chips" id="chipsAbonoCuenta">${cuentasSucursal(ventaDe(ventaId)?.sucursalId).length?cuentasSucursal(ventaDe(ventaId)?.sucursalId).map(c=>
      `<button class="chip ${abonoEstado.cuentaId===c.id?"sel":""}" data-cuenta="${c.id}"
        onclick="abonoEstado.cuentaId='${c.id}';marcarChips('chipsAbonoCuenta','data-cuenta','${c.id}')">${esc(c.nombre)}</button>`).join("")
      :`<span class="detalle">Sin cuentas en catálogo.</span>`}</div>
    <div id="errorAbono"></div>
    <div class="acciones"><button class="btn sec" onclick="cerrarModal()">Cerrar</button>
    <button class="btn verde" onclick="guardarAbono()">Registrar abono</button></div>`);
}
function marcarChips(contenedor,atributo,valor){
  document.querySelectorAll("#"+contenedor+" .chip").forEach(ch=>
    ch.classList.toggle("sel",ch.getAttribute(atributo)===valor));
}
function guardarAbono(){
  const v=ventaDe(abonoEstado.ventaId);
  const monto=r2(document.getElementById("montoAbono").value);
  if(!(monto>0)||monto>v.saldo){
    document.getElementById("errorAbono").innerHTML=
      `<div class="aviso">El abono debe ser mayor a cero y no pasar del saldo ${dinero(v.saldo)}.</div>`;
    return;
  }
  const cuenta=cuentaDe(abonoEstado.cuentaId);
  datos.abonos.push({id:uid(),ventaId:v.id,monto,formaPago:abonoEstado.formaPago,
    cuentaNombre:cuenta?cuenta.nombre:"",fecha:hoy()});
  v.saldo=r2(v.saldo-monto);
  if(v.saldo<=0){v.saldo=0;v.estado="pagada";}
  guardar();pintarTodo();
  abrirModal(`<div class="centrado">${htmlCheck()}
    <h3>Abono registrado</h3>
    <div class="desc">${esc(v.folio)} · ${v.saldo>0?"Saldo restante "+dinero(v.saldo):"Venta liquidada"}</div></div>
    <div class="acciones"><button class="btn verde" onclick="cerrarModal();ir('cobrar')">Listo</button></div>`);
  setTimeout(()=>confeti(.55),140);
}

function abrirEditarAbono(id,error){
  const a=datos.abonos.find(x=>x.id===id);if(!a)return;
  formEstado={monto:a.monto};
  abrirModal(`<h3>✏️ Editar abono</h3>
    <div class="desc">El saldo de la venta se ajusta solo.</div>
    <label class="campo" for="montoEditarAbono">Monto</label>
    <input class="campo" id="montoEditarAbono" type="number" min="0" step="0.01" inputmode="decimal"
      value="${esc(a.monto)}">
    ${error?`<div class="aviso">${esc(error)}</div>`:""}
    <div class="acciones">
      <button class="btn sec" onclick="abrirAbono('${a.ventaId}')">Cancelar</button>
      <button class="btn verde" onclick="guardarEditarAbono('${id}')">💾 Guardar</button>
    </div>`);
}
function guardarEditarAbono(id){
  const a=datos.abonos.find(x=>x.id===id);const v=ventaDe(a.ventaId);
  const nuevo=r2(document.getElementById("montoEditarAbono").value);
  const saldoMax=r2(v.saldo+a.monto);
  if(!(nuevo>0)||nuevo>saldoMax){
    abrirEditarAbono(id,"El monto debe ser mayor a cero y no pasar de "+dinero(saldoMax)+".");return;
  }
  v.saldo=r2(saldoMax-nuevo);a.monto=nuevo;
  v.estado=v.saldo<=0?"pagada":"credito";if(v.saldo<0)v.saldo=0;
  guardar();pintarTodo();abrirAbono(v.id);
}
function confirmarBorrarAbono(id){
  const a=datos.abonos.find(x=>x.id===id);if(!a)return;
  abrirModal(`<h3>🗑️ ¿Eliminar este abono de ${dinero(a.monto)}?</h3>
    <div class="desc">El saldo de la venta vuelve a subir. La venta queda en el historial.</div>
    <div class="acciones">
      <button class="btn sec" onclick="abrirAbono('${a.ventaId}')">No, volver</button>
      <button class="btn rojo" onclick="borrarAbono('${id}')">Sí, eliminar</button>
    </div>`);
}
function borrarAbono(id){
  const a=datos.abonos.find(x=>x.id===id);const v=ventaDe(a.ventaId);
  datos.abonos=datos.abonos.filter(x=>x.id!==id);
  if(v&&v.estado!=="cancelada"){v.saldo=r2(v.saldo+a.monto);v.estado="credito";}
  guardar();pintarTodo();abrirAbono(a.ventaId);
}

/* ===== Facturar la venta: rectificar datos fiscales ===== */
const USOS_CFDI=[["G03","Gastos en general"],["G01","Adquisición de mercancías"],["S01","Sin efectos fiscales"]];
const REGIMENES=[["601","General de ley"],["612","Actividad empresarial"],["626","RESICO"],["616","Sin obligaciones"]];
let facturarEstado=null;
function abrirFacturar(ventaId){
  const v=ventaDe(ventaId);
  const c=clienteDe(v.clienteId)||{};
  const datosCompletos=!!(c.rfc&&c.correo&&c.cp);
  facturarEstado={
    ventaId,publico:!v.clienteId,tipoReceptor:"Nacional",demo:true,mas:false,
    razonSocial:c.nombre||v.clienteNombre||"",rfc:c.rfc||"",email:c.correo||"",
    cp:c.cp||"",uso:c.uso||"G03",regimen:c.regimen||"612",
    estado:"",municipio:"",localidad:"",colonia:"",calle:"",numExt:"",numInt:"",
    notas:"",folioSustituido:""
  };
  pintarFacturar();
}
function campoFacturar(etiqueta,clave,extra){
  return `<label class="campo">${etiqueta}</label>
    <input class="campo" value="${esc(facturarEstado[clave])}" ${extra||""}
      oninput="facturarEstado.${clave}=this.value">`;
}
function pintarFacturar(){
  const v=ventaDe(facturarEstado.ventaId);
  const f=facturarEstado;
  abrirModal(`${pasosHtml(3)}
    <div class="total-gigante">
      <div class="lab">Factura de la venta ${esc(v.folio)}</div>
      <div class="cifra">${dinero(v.total)}</div>
      <div class="desglose">Subtotal ${dinero(v.subtotal)} + IVA ${dinero(v.iva)} · modo prueba, aún no timbra ante el SAT</div>
    </div>
    <div class="pregunta">¿A quién se factura?</div>
    <div class="opciones">
      <button class="opcion ${f.publico?"sel":""}" onclick="facturarEstado.publico=true;pintarFacturar()">
        <span class="ic">👥</span>Público en general<small>Sin llenar nada</small></button>
      <button class="opcion ${!f.publico?"sel":""}" onclick="facturarEstado.publico=false;pintarFacturar()">
        <span class="ic">👤</span>Cliente con datos<small>Con su RFC</small></button>
    </div>
    ${f.publico?`<div class="ok">Listo: se factura a PÚBLICO EN GENERAL. Solo toca el botón verde. 👇</div>`:`
    ${campoFacturar("Nombre o razón social *","razonSocial")}
    <div class="dos">
      <div>${campoFacturar("RFC *","rfc",'style="text-transform:uppercase"')}</div>
      <div>${campoFacturar("Código postal *","cp",'inputmode="numeric" maxlength="5"')}</div>
    </div>
    ${campoFacturar("Correo *","email",'inputmode="email"')}`}
    <button class="btn-mas" onclick="facturarEstado.mas=!facturarEstado.mas;pintarFacturar()">${f.mas?"▲ Ocultar datos":"⚙️ Más datos"}</button>
    ${f.mas?`<div class="mas-opciones">
      <div class="chips" style="margin-top:12px">
        <button class="chip ${f.demo?"sel":""}" onclick="facturarEstado.demo=!facturarEstado.demo;pintarFacturar()">
          ${f.demo?"☑":"☐"} Generar factura de prueba</button>
      </div>
      ${f.demo?"":`<div class="aviso">Se genera la factura y en su pantalla la timbras en modo prueba con un toque. El modo prueba no tiene validez ante el SAT.</div>`}
      <label class="campo">Tipo de receptor</label>
      <div class="chips">
        ${["Nacional","Extranjero"].map(t=>`<button class="chip ${f.tipoReceptor===t?"sel":""}"
          onclick="facturarEstado.tipoReceptor='${t}';pintarFacturar()">${t}</button>`).join("")}
      </div>
      ${f.publico?campoFacturar("Código postal (opcional)","cp",'inputmode="numeric" maxlength="5"'):`
      <label class="campo">Uso de CFDI</label>
      <div class="chips">${USOS_CFDI.map(([clave,nombre])=>
        `<button class="chip ${f.uso===clave?"sel":""}" onclick="facturarEstado.uso='${clave}';pintarFacturar()">${clave} · ${nombre}</button>`).join("")}</div>
      <label class="campo">Régimen fiscal</label>
      <div class="chips">${REGIMENES.map(([clave,nombre])=>
        `<button class="chip ${f.regimen===clave?"sel":""}" onclick="facturarEstado.regimen='${clave}';pintarFacturar()">${clave} · ${nombre}</button>`).join("")}</div>
      <label class="campo">Dirección (opcional)</label>
      <div class="dos">
        <div>${campoFacturar("Estado","estado")}</div>
        <div>${campoFacturar("Municipio","municipio")}</div>
        <div>${campoFacturar("Localidad","localidad")}</div>
        <div>${campoFacturar("Colonia","colonia")}</div>
        <div>${campoFacturar("Calle","calle")}</div>
        <div>${campoFacturar("# Exterior","numExt")}</div>
        <div>${campoFacturar("# Interior","numInt")}</div>
      </div>`}
      ${campoFacturar("Notas (opcional)","notas")}
      ${campoFacturar("Folio fiscal sustituido (opcional)","folioSustituido")}
    </div>`:""}
    <div class="pie-modal no-imprimir"><div id="errorFacturar"></div>
    <button class="btn-gigante" onclick="generarFactura()">🧾 GENERAR FACTURA</button>
    <button class="btn-volver" onclick="cerrarModal();ir('ventas')">Omitir por ahora</button></div>`);
}
function crearFacturaPublico(v){
  if(!v||v.facturada)return facturaDe(v&&v.facturaId)||null;
  const forma=FORMAS_PAGO.find(([nombre])=>nombre===v.formaPago)||["Por definir","99"];
  const factura={
    id:uid(),idempotencyKey:uid()+uid(),folio:siguienteFolioSucursal("facturas",v.sucursalId,"F-"),
    ventaId:v.id,ventaFolio:v.folio,fecha:hoy(),creada:Date.now(),
    estado:"timbrada",demo:true,tipoReceptor:"Nacional",publico:true,
    receptor:{razonSocial:"PÚBLICO EN GENERAL",rfc:"XAXX010101000",email:"",
              cp:v.sucursalCp||datos.emisor.cp||"",uso:"S01",regimen:"616",direccion:""},
    sucursalId:v.sucursalId||null,sucursalNombre:nombreSucursalVenta(v),
    sucursalEmoji:emojiSucursalVenta(v),serie:serieSucursal(v.sucursalId),tipoDocumento:"factura",
    lugarExpedicion:v.sucursalCp||datos.emisor.cp||"",
    emisor:{...datos.emisor},notas:"",folioSustituido:"",
    items:itemsPublicoGeneral(v.items),
    subtotal:v.subtotal,descuento:v.descuentos,ieps:v.ieps,iva:v.iva,total:v.total,
    formaPago:v.formaPago,formaPagoSat:forma[1],
    metodoPago:v.tipo==="credito"?"PPD":"PUE",
    uuid:"DEMO-"+uid().toUpperCase()+"-"+uid().toUpperCase()
  };
  datos.facturas.push(factura);
  v.facturada=true;v.facturaId=factura.id;
  return factura;
}
function facturarPublicoUnToque(ventaId){
  const v=ventaDe(ventaId);if(!v||v.estado==="cancelada")return;
  const factura=crearFacturaPublico(v);
  guardar();pintarTodo();
  if(factura)verFactura(factura.id,true);
  setTimeout(()=>confeti(1.25),160);
}
function generarFactura(){
  const v=ventaDe(facturarEstado.ventaId);
  const f=facturarEstado;
  let receptor;
  if(f.publico){
    receptor={razonSocial:"PÚBLICO EN GENERAL",rfc:"XAXX010101000",email:"",cp:v.sucursalCp||datos.emisor.cp||"",
              uso:"S01",regimen:"616",direccion:""};
  }else{
    const rfc=f.rfc.trim().toUpperCase();
    const errores=[];
    if(!f.razonSocial.trim())errores.push("la razón social");
    if(rfc.length<12)errores.push("un RFC completo");
    if(!f.email.includes("@"))errores.push("un email válido");
    if(f.tipoReceptor==="Nacional"&&f.cp.trim().length!==5)errores.push("el código postal de 5 dígitos");
    if(errores.length){
      document.getElementById("errorFacturar").innerHTML=
        `<div class="aviso">Falta ${errores.join(", ")}. Rectifícalo y factura otra vez.</div>`;
      return;
    }
    const direccion=[f.calle,f.numExt,f.numInt,f.colonia,f.localidad,f.municipio,f.estado]
      .map(s=>s.trim()).filter(Boolean).join(", ");
    receptor={razonSocial:f.razonSocial.trim(),rfc,email:f.email.trim(),cp:f.cp.trim(),
              uso:f.uso,regimen:f.regimen,direccion};
    // Guarda los datos rectificados de vuelta en el catálogo de clientes.
    const c=clienteDe(v.clienteId);
    if(c){c.nombre=receptor.razonSocial;c.rfc=receptor.rfc;c.correo=receptor.email;
          c.cp=receptor.cp;c.uso=receptor.uso;c.regimen=receptor.regimen;}
  }
  const forma=FORMAS_PAGO.find(([nombre])=>nombre===v.formaPago)||["Por definir","99"];
  const factura={
    id:uid(),idempotencyKey:uid()+uid(),folio:siguienteFolioSucursal("facturas",v.sucursalId,"F-"),
    ventaId:v.id,ventaFolio:v.folio,fecha:hoy(),creada:Date.now(),
    estado:"timbrada",demo:true,
    tipoReceptor:f.tipoReceptor,publico:f.publico,receptor,
    sucursalId:v.sucursalId||null,sucursalNombre:nombreSucursalVenta(v),
    sucursalEmoji:emojiSucursalVenta(v),serie:serieSucursal(v.sucursalId),tipoDocumento:"factura",
    lugarExpedicion:v.sucursalCp||datos.emisor.cp||"",
    emisor:{...datos.emisor},
    notas:f.notas.trim(),folioSustituido:f.folioSustituido.trim(),
    items:f.publico?itemsPublicoGeneral(v.items):v.items.map(it=>({...it})),
    subtotal:v.subtotal,descuento:v.descuentos,ieps:v.ieps,iva:v.iva,total:v.total,
    formaPago:v.formaPago,formaPagoSat:forma[1],
    metodoPago:v.tipo==="credito"?"PPD":"PUE",
    uuid:"DEMO-"+uid().toUpperCase()+"-"+uid().toUpperCase()
  };
  datos.facturas.push(factura);
  v.facturada=true;v.facturaId=factura.id;
  guardar();facturarEstado=null;pintarTodo();
  verFactura(factura.id,true);
  setTimeout(()=>confeti(1.25),160);
}
function pintarFacturas(){
  const filtros=[["todas","Todas"],["timbrada","📄 Facturas"],["cancelada","🚫 Canceladas"]];
  const extraFactura=filtroFacturaSucursal!=="actual"?1:0;
  document.getElementById("filtrosFactura").innerHTML=filtros.map(([id,tx])=>
    `<button class="chip ${filtroFactura===id?"sel":""}" onclick="filtroFactura='${id}';pintarFacturas()">${tx}</button>`).join("")
    +`<button class="chip ${extraFactura?"sel":""}" onclick="abrirFiltrosFacturas()">⚙️ Filtros${
      extraFactura?`<span class="contador">${extraFactura}</span>`:""}</button>`;
  const q=(document.getElementById("buscarFactura").value||"").toLowerCase();
  const lista=datos.facturas
    .filter(f=>filtroFactura==="todas"||f.estado===filtroFactura)
    .filter(f=>sucursalUsuarioId()?f.sucursalId===sucursalUsuarioId():(filtroFacturaSucursal==="todas"||f.sucursalId===(filtroFacturaSucursal==="actual"?sucursalActual()?.id:filtroFacturaSucursal)))
    .filter(f=>!q||(f.folio+" "+f.receptor.razonSocial+" "+f.receptor.rfc).toLowerCase().includes(q))
    .sort((a,b)=>b.creada-a.creada);
  document.getElementById("listaFacturas").innerHTML=lista.length?lista.map(f=>`
    <button class="item" onclick="verFactura('${f.id}')">
      <div class="avatar">🧾</div>
      <div><div class="principal">${esc(f.folio)} · ${esc(f.receptor.razonSocial)}</div>
      <div class="detalle">${esc(f.fecha)} · Venta ${esc(f.ventaFolio)} · ${esc(f.sucursalEmoji||"🏪")} ${esc(f.sucursalNombre||"Matriz")} · ${esc(f.receptor.rfc)}</div>
      <span class="estado ${f.estado}">${f.estado==="cancelada"?"CANCELADA":idTimbrado(f)?(f.modoTimbrado!=="produccion"?"🧪 MODO PRUEBA":"TIMBRADA"):"DE PRUEBA"}</span></div>
      <div class="importe">${dinero(f.total)}</div></button>`).join(""):
    `<div class="vacio"><div class="grande">📄</div><b>Sin facturas aquí</b>
     Las facturas nacen desde una venta: vende y toca Facturar.</div>`;
}
let borradorSucursalFactura=null;
function abrirFiltrosFacturas(){
  borradorSucursalFactura=filtroFacturaSucursal;
  pintarFiltrosFacturas();
}
function pintarFiltrosFacturas(){
  abrirModal(`<h3>⚙️ Filtros de facturas</h3>
    <div class="grupo-filtro">🏪 Sucursal</div>
    <div class="chips">
      <button class="chip ${borradorSucursalFactura==="actual"?"sel":""}"
        onclick="borradorSucursalFactura='actual';pintarFiltrosFacturas()">🏪 Solo esta sucursal</button>
      <button class="chip ${borradorSucursalFactura==="todas"?"sel":""}"
        onclick="borradorSucursalFactura='todas';pintarFiltrosFacturas()">Todas las sucursales</button>
      ${datos.sucursales.map(su=>`<button class="chip ${borradorSucursalFactura===su.id?"sel":""}"
        onclick="borradorSucursalFactura='${su.id}';pintarFiltrosFacturas()">${esc(su.emoji||"🏪")} ${esc(su.nombre)}</button>`).join("")}
    </div>
    <div class="acciones">
      <button class="btn sec" onclick="borradorSucursalFactura='actual';pintarFiltrosFacturas()">Limpiar</button>
      <button class="btn verde" onclick="aplicarFiltrosFacturas()">Aplicar</button>
    </div>`);
}
function aplicarFiltrosFacturas(){
  filtroFacturaSucursal=borradorSucursalFactura||"actual";
  borradorSucursalFactura=null;cerrarModal();pintarFacturas();
}
function verFactura(id,recien){
  const f=facturaDe(id);if(!f)return;
  const r=f.receptor;
  const emisorVista=(f.emisor&&!/DEMO/i.test(f.emisor.razonSocial||"")&&f.emisor.rfc!=="DEMO010101000")
    ?f.emisor:datos.emisor;
  abrirModal(`
    ${recien?`<div class="centrado no-imprimir">${htmlCheck()}</div>
      <div class="ok exito no-imprimir">${idTimbrado(f)
        ?(f.modoTimbrado!=="produccion"?"🧪 ¡Timbrada en modo prueba!<br>Folio de prueba, sin validez ante el SAT.":"🧾 ¡Factura timbrada!")
        :"¡Factura generada desde la venta "+esc(f.ventaFolio)+"!<br>Toca 🧪 TIMBRAR EN MODO PRUEBA para probarla."}</div>`:""}
    <div class="factura-doc ${recien?"recien":""}">
      <div class="sello-demo">${idTimbrado(f)?(f.modoTimbrado!=="produccion"?"MODO PRUEBA":"TIMBRADA") :"PRUEBA"}</div>
      <div style="display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap">
        <div><h4>${f.tipoDocumento==="notaCredito"?"NOTA DE CRÉDITO":f.tipoDocumento==="complementoPago"?"COMPLEMENTO DE PAGO":f.tipoDocumento==="global"?"FACTURA GLOBAL":"FACTURA"}</h4><div class="detalle">Folio: ${esc((f.serie?f.serie+"-":"")+f.folio)} · Venta ${esc(f.ventaFolio)}</div></div>
        <div class="detalle">Fecha de emisión: ${esc(f.fecha)}<br>Folio fiscal: ${esc(f.uuid)}</div>
      </div>
      <div class="cols">
        <div><b>Emisor</b>
          <span>RAZÓN SOCIAL: ${esc(emisorVista.razonSocial)}</span>
          <span>RFC: ${esc(emisorVista.rfc)}</span>
          <span>RÉGIMEN FISCAL: ${esc(emisorVista.regimen)}</span>
          <span>SUCURSAL: ${esc(f.sucursalEmoji||"🏪")} ${esc(f.sucursalNombre||"Matriz")}</span>
          <span>LUGAR DE EXPEDICIÓN: ${esc(f.lugarExpedicion||emisorVista.cp||"")}</span></div>
        <div><b>Receptor</b>
          <span>RAZÓN SOCIAL: ${esc(r.razonSocial)}</span>
          <span>RFC: ${esc(r.rfc)}</span>
          <span>RÉGIMEN FISCAL: ${esc(r.regimen)}</span>
          ${r.cp?`<span>CP: ${esc(r.cp)}</span>`:""}
          ${r.direccion?`<span>DOMICILIO: ${esc(r.direccion)}</span>`:""}
          <span>USO DE CFDI: ${esc(r.uso)}</span></div>
      </div>
      <table class="tabla"><thead><tr>
        <th>Clave SAT</th><th>Cant</th><th>Unidad SAT</th><th>Descripción</th><th class="num">P/U</th><th class="num">Importe</th>
      </tr></thead><tbody>
      ${f.items.map(it=>{
        const pu=r2(it.precio/(1+(Number(it.iva)||0)/100));
        const claveSat=f.publico?"01010101":(it.clave||"01010101");
        const unidadSat=f.publico?"ACT · Actividad":unidadSatTexto(it.unidad);
        return `<tr><td>${esc(claveSat)}</td><td>${it.cantidad}</td><td>${esc(unidadSat)}</td>
          <td>${esc(it.nombre)}</td><td class="num">${dinero(pu)}</td>
          <td class="num">${dinero(r2(pu*it.cantidad))}</td></tr>`;
      }).join("")}
      </tbody></table>
      <div class="cols">
        <div>
          <span><b>Total con letra:</b> ${esc(numeroALetra(f.total))}</span>
          <span>Forma de pago: ${esc(f.formaPago.toUpperCase())} (${esc(f.formaPagoSat)})</span>
          <span>Método de pago: ${esc(f.metodoPago)}</span>
          <span>Moneda: MXN</span>
          ${f.notas?`<span>Notas: ${esc(f.notas)}</span>`:""}
          ${f.folioSustituido?`<span>Folio fiscal sustituido: ${esc(f.folioSustituido)}</span>`:""}
          ${f.relacion?`<span>Relacionada con: ${esc(f.relacion.folio)} (${esc(f.relacion.uuid)})</span>`:""}
          ${f.pago?`<span>Pago recibido: ${dinero(f.pago.monto)} · Parcialidad ${f.pago.parcialidad} · Saldo anterior ${dinero(f.pago.saldoAnterior)} · Saldo restante ${dinero(f.pago.saldoInsoluto)}</span>`:""}
          ${f.global?`<span>Periodo: ${esc(f.global.meses)}/${esc(f.global.anio)}</span>`:""}
        </div>
        <div>
          <span>Subtotal: <b>${dinero(f.subtotal)}</b></span>
          <span>Descuento: ${dinero(f.descuento)}</span>
          <span>IEPS: ${dinero(f.ieps)}</span>
          <span>IVA: ${dinero(f.iva)}</span>
          <span style="font-size:19px;color:var(--texto)"><b>Total: ${dinero(f.total)}</b></span>
        </div>
      </div>
      <div style="display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap">
        <div>${qrDemo("CFDI-DEMO-"+f.uuid+"-"+f.total)}</div>
        <div style="flex:1;min-width:220px">
          <div class="sello"><b>Sello digital (prueba):</b><br>${esc(f.uuid)}${esc(f.uuid)}</div>
          <div class="sello"><b>Sello del SAT (prueba):</b><br>${esc(f.uuid)}${esc(f.uuid)}</div>
          <div class="sello"><b>Cadena original (prueba):</b><br>||1.1|${esc(f.uuid)}|${esc(f.fecha)}|PRUEBA||</div>
        </div>
      </div>
      <p class="detalle centrado">Representación impresa de un CFDI 4.0 · ${idTimbrado(f)?(f.modoTimbrado!=="produccion"?"Modo prueba · sin validez ante el SAT":"Timbrada"):"Documento de prueba, sin validez fiscal"}</p>
    </div>
    ${bloqueFacturama(f)}
    <div class="acciones no-imprimir">
      ${idTimbrado(f)?"":`<button class="btn verde" onclick="descargarXml('${f.id}')">⬇️ Descargar XML de prueba</button>`}
      ${r.email?`<a class="btn sec" style="text-decoration:none;display:inline-block" href="mailto:${esc(r.email)}?subject=${encodeURIComponent("Tu factura "+f.folio)}&body=${encodeURIComponent("Hola, tu factura "+f.folio+" por "+dinero(f.total)+" (modo prueba).")}">✉️ Enviar por correo</a>`:""}
      <button class="btn sec" onclick="window.print()">🖨️ Imprimir</button>
      <button class="btn sec" onclick="compartirFactura('${f.id}')">💬 WhatsApp</button>
      ${esAdminUI()&&f.estado!=="cancelada"&&(f.tipoDocumento||"factura")==="factura"?`<button class="btn sec" onclick="notaCredito('${f.id}')">↩️ Nota de crédito</button>`:""}
      ${esAdminUI()&&f.estado!=="cancelada"&&!idTimbrado(f)?`<button class="btn sec" onclick="abrirEditarReceptor('${f.id}')">✏️ Corregir datos</button>
      <button class="btn rojo" onclick="confirmarCancelarFactura('${f.id}')">Cancelar factura</button>`:""}
      <button class="btn sec" onclick="cerrarModal()">Cerrar</button>
    </div>`);
}
function descargarXml(id){
  const f=facturaDe(id);const r=f.receptor;
  const conceptos=f.items.map(it=>{
    const pu=r2(it.precio/(1+(Number(it.iva)||0)/100));
    return `    <cfdi:Concepto ClaveProdServ="${escXml(it.clave)}" Cantidad="${it.cantidad}" `+
      `ClaveUnidad="${escXml(String(it.unidad).split(" ")[0])}" Descripcion="${escXml(it.nombre)}" `+
      `ValorUnitario="${pu.toFixed(2)}" Importe="${r2(pu*it.cantidad).toFixed(2)}" ObjetoImp="02"/>`;
  }).join("\n");
  const xml=`<?xml version="1.0" encoding="UTF-8"?>
<!-- DEMO: XML de ejemplo generado en el navegador. NO es un CFDI timbrado ni tiene validez fiscal. -->
<cfdi:Comprobante xmlns:cfdi="http://www.sat.gob.mx/cfd/4" Version="4.0" Folio="${escXml(f.folio)}"
  Fecha="${escXml(f.fecha)}T00:00:00" FormaPago="${escXml(f.formaPagoSat)}" MetodoPago="${escXml(f.metodoPago)}"
  Moneda="MXN" SubTotal="${f.subtotal.toFixed(2)}" Descuento="${f.descuento.toFixed(2)}" Total="${f.total.toFixed(2)}"
  TipoDeComprobante="I" Exportacion="01" LugarExpedicion="${escXml(f.lugarExpedicion||r.cp||"00000")}">
  <cfdi:Emisor Rfc="${escXml((f.emisor||datos.emisor).rfc)}" Nombre="${escXml((f.emisor||datos.emisor).razonSocial)}" RegimenFiscal="${escXml((f.emisor||datos.emisor).regimen)}"/>
  <cfdi:Receptor Rfc="${escXml(r.rfc)}" Nombre="${escXml(r.razonSocial)}"
    DomicilioFiscalReceptor="${escXml(r.cp||"00000")}" RegimenFiscalReceptor="${escXml(r.regimen)}" UsoCFDI="${escXml(r.uso)}"/>
  <cfdi:Conceptos>
${conceptos}
  </cfdi:Conceptos>
  <cfdi:Impuestos TotalImpuestosTrasladados="${f.iva.toFixed(2)}"/>
  <cfdi:Complemento>
    <tfd:TimbreFiscalDigital xmlns:tfd="http://www.sat.gob.mx/TimbreFiscalDigital" Version="1.1"
      UUID="${escXml(f.uuid)}" FechaTimbrado="${escXml(f.fecha)}T00:00:00" SelloCFD="DEMO" SelloSAT="DEMO"/>
  </cfdi:Complemento>
</cfdi:Comprobante>`;
  const url=URL.createObjectURL(new Blob([xml],{type:"text/xml;charset=utf-8"}));
  const a=document.createElement("a");
  a.href=url;a.download="factura-"+f.folio+"-DEMO.xml";
  document.body.appendChild(a);a.click();a.remove();
  setTimeout(()=>URL.revokeObjectURL(url),2000);
}
function abrirEditarReceptor(id){
  const f=facturaDe(id);formEstado={...f.receptor};
  abrirModal(`<h3>✏️ Corregir datos de quien recibe</h3>
    <div class="desc">Antes de timbrar. Si ya timbró, se cancela y se hace de nuevo.</div>
    ${campoForm("Nombre o razón social","razonSocial")}
    <div class="dos">
      <div>${campoForm("RFC","rfc",'style="text-transform:uppercase"')}</div>
      <div>${campoForm("Código postal","cp",'inputmode="numeric" maxlength="5"')}</div>
    </div>
    ${campoForm("Correo","email",'inputmode="email"')}
    <div class="acciones">
      <button class="btn sec" onclick="verFactura('${id}')">Cancelar</button>
      <button class="btn verde" onclick="guardarEditarReceptor('${id}')">💾 Guardar</button>
    </div>`);
}
function guardarEditarReceptor(id){
  const f=facturaDe(id);
  f.receptor={...f.receptor,
    razonSocial:String(formEstado.razonSocial||"").trim(),
    rfc:String(formEstado.rfc||"").trim().toUpperCase(),
    cp:String(formEstado.cp||"").trim(),
    email:String(formEstado.email||"").trim()};
  guardar();pintarTodo();verFactura(id);
}
let motivoSatCancelacion="02";
function confirmarCancelarFactura(id){
  abrirModal(`<h3>¿Cancelar esta factura?</h3>
    <div class="desc">Queda en el historial como cancelada y la venta podrá facturarse de nuevo. No se borra.</div>
    <label class="campo">Motivo ante el SAT</label>
    <div class="chips">${[["01","01 · Con factura sustituta"],["02","02 · Errores sin relación"],
      ["03","03 · No se llevó a cabo"],["04","04 · Factura global"]]
      .map(([clave,tx])=>`<button class="chip ${motivoSatCancelacion===clave?"sel":""}"
        onclick="motivoSatCancelacion='${clave}';confirmarCancelarFactura('${id}')">${tx}</button>`).join("")}</div>
    ${chipsMotivo(`confirmarCancelarFactura('${id}')`)}
    <div class="acciones"><button class="btn sec" onclick="verFactura('${id}')">No, volver</button>
    <button class="btn rojo" onclick="cancelarFactura('${id}')">Sí, cancelar</button></div>`);
}
function cancelarFactura(id){
  const f=facturaDe(id);f.estado="cancelada";f.motivoCancelacion=motivoCancelacion;f.motivoSat=motivoSatCancelacion;
  const v=ventaDe(f.ventaId);
  if(v&&v.facturaId===id){v.facturada=false;v.facturaId=null;}
  guardar();cerrarModal();pintarTodo();
}

/* ===== Catálogos: CRUD completo ===== */
function pintarCatalogo(){
  const tabs=[["sucursales","🏪 Sucursales"],["productos","📦 Productos y servicios"],["clientes","👥 Clientes"],["cuentas","🏦 Bancos y cuentas"],["inventario","🏬 Inventario"],["vendedores","🧑‍💼 Vendedores"]];
  document.getElementById("chipsCatalogo").innerHTML=tabs.map(([id,tx])=>
    `<button class="chip ${catalogo===id?"sel":""}" onclick="catalogo='${id}';pintarCatalogo()">${tx}</button>`).join("");
  const cont=document.getElementById("contenidoCatalogo");
  if(catalogo==="sucursales"){
    const actual=sucursalActual();
    const sucursalesVisibles=sucursalUsuarioId()?datos.sucursales.filter(su=>su.id===sucursalUsuarioId()):datos.sucursales;
    cont.innerHTML=`<div class="fila-titulo"><h2>🏪 Sucursales</h2>
      <button class="btn derecha" onclick="abrirSucursal()">＋ Sucursal</button></div>
      ${sucursalesVisibles.length?`<div class="sucursales-grid">${sucursalesVisibles.map(su=>`
        <button class="tarjeta-sucursal ${actual&&actual.id===su.id?"actual":""} ${su.activa===false?"inactiva":""}"
          onclick="abrirSucursal('${su.id}')">
          <span class="emoji-suc" style="background:${colorSeguro(su.colorSuave)}">${esc(su.emoji||"🏪")}</span>
          <div class="nombre-suc">${esc(su.nombre)} ${actual&&actual.id===su.id?"✅":""}</div>
          <div class="detalle">${esc([su.direccion,su.telefono,su.cp?"CP "+su.cp:""].filter(Boolean).join(" · ")||"Sin dirección")}</div>
          <div class="detalle"><b>Hoy: ${dinero(vendidoHoySucursal(su.id))}</b>${su.activa===false?" · ⏸️ Desactivada":""}</div>
        </button>`).join("")}</div>`
      :`<div class="vacio"><div class="grande">🏪</div><b>Aún no hay sucursales</b>
         Crea la primera, ej. Matriz. Las ventas se guardan por sucursal.</div>`}`;
  }else if(catalogo==="productos"){
    cont.innerHTML=`<div class="fila-titulo"><h2>Productos y servicios</h2>
      <button class="btn derecha" onclick="abrirProducto()">＋ Producto / servicio</button></div>
      <div class="lista">${productosSucursalActual().length?productosSucursalActual().map(p=>`
        <button class="item" onclick="abrirProducto('${p.id}')">
          <div class="avatar" style="background:${colorSuavePos(p.categoria||p.nombre)}">${emojiDe(p)}</div>
          <div><div class="principal">${esc(p.nombre)}</div>
          <div class="detalle">${p.tipo==="producto"?"Producto":"Servicio"}${p.categoria?" · "+esc(p.categoria):""}
            ${p.tipo==="producto"&&p.stock!==null&&p.stock!==undefined?" · Stock: "+p.stock:""}
            ${p.marca?" · 🏷️ "+esc(p.marca):""}${p.codigoBarras?" · "+esc(p.codigoBarras):""}
            · 🏪 ${esc(sucursalDe(p.sucursalId)?.nombre||"Sin sucursal")}
            ${preciosDe(p).length>1?" · 💲 "+preciosDe(p).map(dinero).join(" / "):""}</div></div>
          <div class="importe">${dinero(p.precio)}</div></button>`).join("")
        :`<div class="vacio"><div class="grande">📦</div><b>Catálogo vacío</b>
           Agrega lo que Esteban vende, con precio ya con IVA incluido.</div>`}</div>`;
  }else if(catalogo==="clientes"){
    cont.innerHTML=`<div class="fila-titulo"><h2>Clientes</h2>
      <button class="btn derecha" onclick="abrirCliente()">＋ Cliente</button></div>
      <div class="lista">${datos.clientes.length?datos.clientes.map(c=>`
        <button class="item" onclick="estadoCuentaCliente('${c.id}')">
          <div class="avatar">👤</div>
          <div><div class="principal">${esc(c.nombre)}</div>
          <div class="detalle">${esc(c.rfc||"Sin RFC")}${c.correo?" · "+esc(c.correo):""}${c.puntos?" · ⭐ "+c.puntos+" puntos":""}</div></div>
          <div class="importe">›</div></button>`).join("")
        :`<div class="vacio"><div class="grande">👥</div><b>Sin clientes</b>
           Agrega clientes con sus datos fiscales para facturar rápido.</div>`}</div>`;
  }else if(catalogo==="inventario"){
    const suc=sucursalActual();
    cont.innerHTML=`<div class="fila-titulo"><h2>🏬 Inventario · ${esc(suc?suc.nombre:"Matriz")}</h2>
      <button class="btn derecha" onclick="abrirInventario()">⚙️ Ajustar / historial</button></div>
      <div class="lista">${productosSucursalActual().filter(p=>p.tipo==="producto").length?
        productosSucursalActual().filter(p=>p.tipo==="producto").map(p=>{
          const ex=stockEn(p,suc?suc.id:null);
          return `<button class="item" onclick="abrirAjusteInventario('${p.id}')">
            <div class="avatar" style="background:${colorSuavePos(p.categoria||p.nombre)}">${emojiDe(p)}</div>
            <div><div class="principal">${esc(p.nombre)}</div>
            <div class="detalle">${ex===null?"Sin control de stock":ex<=0?"🔴 Agotado":ex<=(p.stockMinimo??3)?"⚠️ Stock bajo":"✅ Bien"}
            ${!sucursalUsuarioId()&&datos.sucursales.length>1?" · "+datos.sucursales.map(s=>esc(s.nombre)+": "+(stockEn(p,s.id)??"—")).join(" · "):""}</div></div>
            <div class="importe">${ex??"—"}</div></button>`;}).join("")
        :`<div class="vacio"><div class="grande">📦</div><b>Sin productos</b>Agrega productos con stock.</div>`}</div>`;
  }else if(catalogo==="vendedores"){
    cont.innerHTML=`<div class="fila-titulo"><h2>🧑‍💼 Vendedores</h2>
      <button class="btn derecha" onclick="abrirVendedor()">＋ Vendedor</button></div>
      <div class="lista">${datos.vendedores.length?datos.vendedores.map(vd=>{
        const ventas=datos.ventas.filter(v=>v.estado!=="cancelada"&&v.vendedor===vd.nombre);
        return `<button class="item" onclick="abrirVendedor('${vd.id}')"><div class="avatar">🧑‍💼</div>
        <div><div class="principal">${esc(vd.nombre)}</div>
        <div class="detalle">${ventas.length} venta(s) · ${dinero(ventas.reduce((a,v)=>a+v.total,0))}
        ${vd.comisionPct?" · comisión "+vd.comisionPct+"%":""}</div></div>
        <div class="importe">›</div></button>`;}).join("")
        :`<div class="vacio"><div class="grande">🧑‍💼</div><b>Sin vendedores</b>Agrega vendedores para reportes y comisiones.</div>`}</div>`;
  }else{
    cont.innerHTML=`<div class="fila-titulo"><h2>Bancos y cuentas receptoras</h2>
      <button class="btn derecha" onclick="abrirCuenta()">＋ Cuenta</button></div>
      <div class="lista">${cuentasSucursal().length?cuentasSucursal().map(c=>`
        <button class="item" onclick="abrirCuenta('${c.id}')">
          <div class="avatar">🏦</div>
          <div><div class="principal">${esc(c.nombre)}</div>
          <div class="detalle">${esc([c.banco,c.cuenta].filter(Boolean).join(" · ")||"Cuenta receptora")}
            · 🏪 ${esc(sucursalDe(c.sucursalId)?.nombre||"Sin sucursal")}</div></div>
          <div class="importe">›</div></button>`).join("")
        :`<div class="vacio"><div class="grande">🏦</div><b>Sin cuentas</b>
           Agrega la caja y las cuentas donde Esteban recibe pagos.</div>`}</div>`;
  }
}
let formEstado={};
function campoForm(etiqueta,clave,extra){
  return `<label class="campo">${etiqueta}</label>
    <input class="campo" value="${esc(formEstado[clave]??"")}" ${extra||""}
      oninput="formEstado.${clave}=this.value">`;
}
function abrirCliente(id,volverA){
  const c=id?clienteDe(id):{nombre:"",rfc:"",correo:"",cp:"",regimen:"612",uso:"G03"};
  formEstado={...c};
  abrirModal(`<h3>${id?"Editar cliente":"Cliente nuevo"}</h3>
    <div class="desc">Datos fiscales para facturar sin recapturar.</div>
    ${campoForm("Nombre o razón social *","nombre")}
    <div class="dos">
      <div>${campoForm("RFC","rfc",'style="text-transform:uppercase"')}</div>
      <div>${campoForm("Código postal fiscal","cp",'inputmode="numeric" maxlength="5"')}</div>
    </div>
    ${campoForm("Correo (para enviarle su factura)","correo",'inputmode="email"')}
    ${campoForm("📱 WhatsApp (10 dígitos)","telefono",'inputmode="tel"')}
    ${campoForm("⭐ Puntos del cliente","puntos",'type="number" min="0" step="1" inputmode="numeric"')}
    <label class="campo">Régimen fiscal</label>
    <div class="chips" id="chipsRegimen">${REGIMENES.map(([clave,nombre])=>
      `<button class="chip ${formEstado.regimen===clave?"sel":""}" data-reg="${clave}"
        onclick="formEstado.regimen='${clave}';marcarChips('chipsRegimen','data-reg','${clave}')">${clave} · ${nombre}</button>`).join("")}</div>
    <label class="campo">Uso de CFDI habitual</label>
    <div class="chips" id="chipsUso">${USOS_CFDI.map(([clave,nombre])=>
      `<button class="chip ${formEstado.uso===clave?"sel":""}" data-uso="${clave}"
        onclick="formEstado.uso='${clave}';marcarChips('chipsUso','data-uso','${clave}')">${clave} · ${nombre}</button>`).join("")}</div>
    <div id="errorForm"></div>
    <div class="acciones">
      ${id?`<button class="btn rojo" onclick="confirmarEliminar('cliente','${id}')">🗑️ Eliminar</button>`:""}
      <button class="btn sec" onclick="cerrarModal()">Cancelar</button>
      <button class="btn verde" onclick="guardarCliente('${id||""}','${volverA||""}')">Guardar</button>
    </div>`);
}
function guardarCliente(id,volverA){
  if(!String(formEstado.nombre||"").trim()){
    document.getElementById("errorForm").innerHTML=`<div class="aviso">Falta el nombre del cliente.</div>`;
    return;
  }
  const d={nombre:formEstado.nombre.trim(),rfc:String(formEstado.rfc||"").trim().toUpperCase(),
    correo:String(formEstado.correo||"").trim(),telefono:String(formEstado.telefono||"").trim(),
    cp:String(formEstado.cp||"").trim(),
    regimen:formEstado.regimen||"612",uso:formEstado.uso||"G03",
    puntos:Math.max(0,Math.floor(Number(formEstado.puntos)||0))};
  if(id)Object.assign(clienteDe(id),d);
  else{const nuevo={id:uid(),...d};datos.clientes.push(nuevo);
       if(volverA==="venta"||volverA==="pago")pos.clienteId=nuevo.id;}
  guardar();pintarTodo();
  if(volverA==="pago"&&pago)pintarPago();
  else{cerrarModal();if(volverA==="venta")pintarCarrito();}
}
function confirmarEliminar(tipo,id){
  const nombres={cliente:clienteDe(id)?.nombre,producto:productoDe(id)?.nombre,cuenta:cuentaDe(id)?.nombre};
  const fn={cliente:"borrarCliente",producto:"borrarProducto",cuenta:"borrarCuenta"}[tipo];
  abrirModal(`<h3>🗑️ ¿Eliminar «${esc(nombres[tipo]||"")}»?</h3>
    <div class="desc">Se quita del catálogo. Las ventas ya hechas conservan su historial.</div>
    <div class="acciones">
      <button class="btn sec" onclick="cerrarModal()">No, volver</button>
      <button class="btn rojo" onclick="${fn}('${id}')">Sí, eliminar</button>
    </div>`);
}
function borrarCliente(id){
  if(datos.ventas.some(v=>v.clienteId===id&&v.estado!=="cancelada")){
    abrirModal(`<h3>No se puede eliminar</h3>
      <div class="desc">Este cliente ya tiene ventas. Se conserva para no perder el historial.</div>
      <div class="acciones"><button class="btn" onclick="cerrarModal()">Entendido</button></div>`);
    return;
  }
  datos.clientes=datos.clientes.filter(c=>c.id!==id);
  if(pos.clienteId===id)pos.clienteId=null;
  guardar();cerrarModal();pintarTodo();
}
function chipsSucursalForm(){
  if(sucursalUsuarioId())return `<div class="ok">🏪 Sucursal: <b>${esc(sucursalActual()?.nombre||"")}</b></div>`;
  return `<label class="campo">🏪 Sucursal</label><div class="chips">${
    sucursalesActivas().map(su=>`<button class="chip ${formEstado.sucursalId===su.id?"sel":""}"
      onclick="formEstado.sucursalId='${su.id}';this.parentElement.querySelectorAll('.chip').forEach(c=>c.classList.remove('sel'));this.classList.add('sel')">${esc(su.emoji||"🏪")} ${esc(su.nombre)}</button>`).join("")}</div>`;
}
function abrirProducto(id){
  const p=id?productoDe(id):{nombre:"",tipo:"servicio",categoria:"",codigoBarras:"",
    codigoInterno:"",stock:"",precio:"",iva:16,clave:"01010101",unidad:"E48 · Servicio"};
  formEstado={...p,sucursalId:p.sucursalId||sucursalActual()?.id||null,
    preciosTxt:preciosDe(p).join(", ")};
  abrirModal(`<h3>${id?"Editar":"Nuevo"} producto / servicio</h3>
    <div class="desc">El precio ya incluye IVA; el sistema lo desglosa al vender.</div>
    <label class="campo">Tipo</label>
    <div class="chips" id="chipsTipo">
      <button class="chip ${formEstado.tipo==="producto"?"sel":""}" data-tipo="producto"
        onclick="formEstado.tipo='producto';marcarChips('chipsTipo','data-tipo','producto')">📦 Producto</button>
      <button class="chip ${formEstado.tipo==="servicio"?"sel":""}" data-tipo="servicio"
        onclick="formEstado.tipo='servicio';marcarChips('chipsTipo','data-tipo','servicio')">🛎️ Servicio</button>
    </div>
    ${campoForm("Nombre *","nombre")}
    ${chipsSucursalForm()}
    ${campoForm("💲 Precios rápidos (hasta 6, separados por coma)","preciosTxt",'inputmode="decimal" placeholder="Ej. 100, 150, 200"')}
    <div class="dos">
      <div>${campoForm("Precio principal con IVA *","precio",'type="number" min="0" step="0.01" inputmode="decimal"')}</div>
      <div>${campoForm("Stock (solo productos)","stock",'type="number" min="0" step="1" inputmode="numeric"')}</div>
      <div>${campoForm("Costo (para utilidad)","costo",'type="number" min="0" step="0.01" inputmode="decimal"')}</div>
      <div>${campoForm("Precio mayoreo (desde 10 pzas)","precioMayoreo",'type="number" min="0" step="0.01" inputmode="decimal"')}</div>
      <div>${campoForm("⚠️ Avisar si quedan menos de","stockMinimo",'type="number" min="0" step="1" inputmode="numeric"')}</div>
      <div>${campoForm("Categoría","categoria")}</div>
      <div>${campoForm("🏷️ Marca","marca")}</div>
      <div>${campoForm("Código de barras","codigoBarras")}</div>
      <div>${campoForm("Código interno","codigoInterno")}</div>
      <div>${campoForm("Clave SAT producto/servicio","clave")}</div>
      <div>${campoForm("Unidad SAT","unidad")}</div>
    </div>
    <button type="button" class="interruptor" role="switch" aria-checked="${formEstado.favorito?"true":"false"}"
      onclick="formEstado.favorito=!formEstado.favorito;this.setAttribute('aria-checked',formEstado.favorito?'true':'false')">
      <span>⭐ Favorito<small>Sale primero al vender.</small></span>
      <span class="pista" aria-hidden="true"></span></button>
    <label class="campo">IVA incluido en el precio</label>
    <div class="chips" id="chipsIva">
      ${[16,0].map(v=>`<button class="chip ${Number(formEstado.iva)===v?"sel":""}" data-iva="${v}"
        onclick="formEstado.iva=${v};marcarChips('chipsIva','data-iva','${v}')">${v}%</button>`).join("")}
    </div>
    <div id="errorForm"></div>
    <div class="acciones">
      ${id?`<button class="btn rojo" onclick="confirmarEliminar('producto','${id}')">🗑️ Eliminar</button>`:""}
      <button class="btn sec" onclick="cerrarModal()">Cancelar</button>
      <button class="btn verde" onclick="guardarProducto('${id||""}')">Guardar</button>
    </div>`);
}
function guardarProducto(id){
  const precio=r2(formEstado.precio);
  if(!String(formEstado.nombre||"").trim()||!(precio>0)){
    document.getElementById("errorForm").innerHTML=
      `<div class="aviso">Falta el nombre o el precio con IVA incluido.</div>`;
    return;
  }
  const stock=formEstado.stock===""||formEstado.stock===null||formEstado.stock===undefined?
    null:Math.max(0,Math.floor(Number(formEstado.stock)||0));
  const precios=[...new Set(String(formEstado.preciosTxt||"").split(",")
    .map(x=>r2(x)).filter(x=>x>0))].slice(0,6);
  if(!precios.includes(precio))precios.unshift(precio);
  const d={nombre:formEstado.nombre.trim(),tipo:formEstado.tipo||"servicio",
    sucursalId:sucursalUsuarioId()||formEstado.sucursalId||sucursalActual()?.id||null,
    precios:precios.slice(0,6),
    categoria:String(formEstado.categoria||"").trim(),
    marca:String(formEstado.marca||"").trim(),
    codigoBarras:String(formEstado.codigoBarras||"").trim(),
    codigoInterno:String(formEstado.codigoInterno||"").trim(),
    stock:formEstado.tipo==="producto"?stock:null,precio,
    costo:r2(formEstado.costo),precioMayoreo:r2(formEstado.precioMayoreo),
    stockMinimo:Math.max(0,Math.floor(Number(formEstado.stockMinimo)||0)),
    stockSucursales:(id&&productoDe(id).stockSucursales)||{},favorito:!!formEstado.favorito,
    iva:Number(formEstado.iva)||0,
    clave:String(formEstado.clave||"01010101").trim()||"01010101",
    unidad:unidadSatTexto(String(formEstado.unidad||"").trim()||(formEstado.tipo==="producto"?"H87":"E48"))};
  if(id)Object.assign(productoDe(id),d);else datos.productos.push({id:uid(),...d});
  guardar();cerrarModal();pintarTodo();
}
function borrarProducto(id){
  datos.productos=datos.productos.filter(p=>p.id!==id);
  delete pos.items[id];
  guardar();cerrarModal();pintarTodo();
}
function abrirCuenta(id,volverA){
  const c=id?cuentaDe(id):{nombre:"",banco:"",cuenta:""};
  formEstado={...c,sucursalId:c.sucursalId||sucursalActual()?.id||null};
  abrirModal(`<h3>${id?"Editar cuenta":"Cuenta receptora nueva"}</h3>
    <div class="desc">Caja o banco donde Esteban recibe el pago.</div>
    ${campoForm("Nombre * (ej. Caja principal)","nombre")}
    ${chipsSucursalForm()}
    <div class="dos">
      <div>${campoForm("Banco","banco")}</div>
      <div>${campoForm("Cuenta / CLABE (referencia)","cuenta")}</div>
    </div>
    <div id="errorForm"></div>
    <div class="acciones">
      ${id?`<button class="btn rojo" onclick="confirmarEliminar('cuenta','${id}')">🗑️ Eliminar</button>`:""}
      <button class="btn sec" onclick="cerrarModal()">Cancelar</button>
      <button class="btn verde" onclick="guardarCuenta('${id||""}','${volverA||""}')">Guardar</button>
    </div>`);
}
function guardarCuenta(id,volverA){
  if(!String(formEstado.nombre||"").trim()){
    document.getElementById("errorForm").innerHTML=`<div class="aviso">Falta el nombre de la cuenta.</div>`;
    return;
  }
  const d={nombre:formEstado.nombre.trim(),banco:String(formEstado.banco||"").trim(),
           cuenta:String(formEstado.cuenta||"").trim(),
           sucursalId:sucursalUsuarioId()||formEstado.sucursalId||sucursalActual()?.id||null};
  if(id)Object.assign(cuentaDe(id),d);
  else{const nueva={id:uid(),...d};datos.cuentas.push(nueva);
       if(volverA==="pago"&&pago)pago.cuentaId=nueva.id;}
  guardar();pintarTodo();
  if(volverA==="pago"&&pago)pintarPago();else cerrarModal();
}
function borrarCuenta(id){
  datos.cuentas=datos.cuentas.filter(c=>c.id!==id);
  guardar();cerrarModal();pintarTodo();
}

/* Datos de ejemplo genéricos, claramente marcados. Nada de las capturas. */
function cargarEjemplo(){
  const agregar=(lista,item,clave)=>{
    if(!lista.some(x=>x[clave]===item[clave]))lista.push(item);
  };
  agregar(datos.sucursales,{id:uid(),nombre:"Matriz",direccion:"Dirección de ejemplo",
    telefono:"",cp:"06000",emoji:"🏪",color:"#1764A5",colorSuave:"#e3eff8",activa:true},"nombre");
  agregar(datos.sucursales,{id:uid(),nombre:"Sucursal ejemplo",direccion:"Otra dirección de ejemplo",
    telefono:"",cp:"06000",emoji:"🏬",color:"#1e9e6a",colorSuave:"#e2f4ea",activa:true},"nombre");
  if(!datos.sucursalActualId&&datos.sucursales.length)datos.sucursalActualId=datos.sucursales[0].id;
  agregar(datos.clientes,{id:uid(),nombre:"Cliente de ejemplo",rfc:"XAXX010101000",
    correo:"",cp:"",regimen:"612",uso:"G03",puntos:50},"nombre");
  agregar(datos.productos,{id:uid(),nombre:"Servicio de ejemplo",tipo:"servicio",
    categoria:"Ejemplos",codigoBarras:"",codigoInterno:"EJ-SER-1",stock:null,
    precio:100,iva:16,clave:"01010101",unidad:"E48 · Servicio"},"nombre");
  agregar(datos.productos,{id:uid(),nombre:"Producto de ejemplo",tipo:"producto",
    categoria:"Ejemplos",codigoBarras:"7500000000000",codigoInterno:"EJ-PRO-1",stock:10,
    precio:116,iva:16,clave:"01010101",unidad:"H87 · Pieza"},"nombre");
  agregar(datos.cuentas,{id:uid(),nombre:"Caja principal (ejemplo)",banco:"",cuenta:""},"nombre");
  guardar();pintarTodo();
  abrirModal(`<div class="centrado"><div style="font-size:46px">🧪</div>
    <h3>Ejemplo cargado</h3>
    <div class="desc">2 sucursales de ejemplo, cliente con 50 puntos ⭐, servicio de $100, producto de $116 y caja de ejemplo.
    El servicio de $100 desglosa $86.21 + $13.79 de IVA. Bórralos cuando cargues lo real.</div></div>
    <div class="acciones"><button class="btn verde" onclick="cerrarModal();ir('vender')">Probar una venta</button></div>`);
}

/* ===== Sucursales ===== */
const EMOJIS_SUCURSAL=["🏪","🏬","🏠","🛍️","💈","💅","🍔","☕","🐾","💊","👕","🚗"];
const COLORES_SUCURSAL=[["#1764A5","#e3eff8"],["#1e9e6a","#e2f4ea"],["#f9ab00","#fff3d6"],
  ["#ea4335","#fdecea"],["#9334e6","#f3e8fd"],["#0097a7","#e0f4f6"],["#e8710a","#fdeee2"]];
function abrirSucursal(id,volverA){
  const su=id?sucursalDe(id):{nombre:datos.sucursales.length?"":"Matriz",direccion:"",telefono:"",
    cp:"",emoji:"🏪",color:"#1764A5",colorSuave:"#e3eff8",activa:true};
  formEstado={...su,volverA:volverA||""};
  pintarFormSucursal(id);
}
function pintarFormSucursal(id){
  abrirModal(`<h3>${id?"Editar sucursal":"🏪 Sucursal nueva"}</h3>
    <div class="desc">${formEstado.volverA==="primera"?"Crea tu primera sucursal en 1 pantalla. Solo el nombre es obligatorio.":"Las ventas de esta sucursal se guardan con su nombre."}</div>
    <div class="centrado"><span style="font-size:64px">${esc(formEstado.emoji||"🏪")}</span></div>
    ${campoForm("Nombre * (ej. Matriz)","nombre")}
    ${campoForm("Dirección","direccion")}
    <div class="dos">
      <div>${campoForm("Teléfono","telefono",'inputmode="tel"')}</div>
      <div>${campoForm("CP · lugar de expedición","cp",'inputmode="numeric" maxlength="5"')}</div>
      <div>${campoForm("Serie de facturas (ej. A)","serie")}</div>
      <div>${campoForm("🧾 Serie Factura.com (ID numérico)","facturacomSerieId",'inputmode="numeric" placeholder="Ej. 1420098"')}</div>
    </div>
    <label class="campo">Emoji de la sucursal</label>
    <div class="selector-visual">${EMOJIS_SUCURSAL.map(e=>
      `<button class="opcion-emoji ${formEstado.emoji===e?"sel":""}" onclick="formEstado.emoji='${e}';pintarFormSucursal('${id||""}')">${e}</button>`).join("")}</div>
    <label class="campo">Color</label>
    <div class="selector-visual">${COLORES_SUCURSAL.map(([c,suave])=>
      `<button class="opcion-color ${formEstado.color===c?"sel":""}" style="background:${c}" aria-label="Color ${c}"
        onclick="formEstado.color='${c}';formEstado.colorSuave='${suave}';pintarFormSucursal('${id||""}')"></button>`).join("")}</div>
    ${id?`<label class="campo">Estado</label><div class="chips">
      <button class="chip ${formEstado.activa!==false?"sel":""}" onclick="formEstado.activa=true;pintarFormSucursal('${id}')">✅ Activa</button>
      <button class="chip ${formEstado.activa===false?"sel":""}" onclick="formEstado.activa=false;pintarFormSucursal('${id}')">⏸️ Desactivada</button></div>`:""}
    <div id="errorForm"></div>
    <div class="pie-modal no-imprimir"><div class="acciones">
      ${id?`<button class="btn rojo" onclick="confirmarBorrarSucursal('${id}')">Eliminar</button>`:""}
      <button class="btn sec" onclick="cerrarModal()">Cancelar</button>
      <button class="btn verde" onclick="guardarSucursal('${id||""}')">💾 Guardar sucursal</button>
    </div></div>`);
}
function guardarSucursal(id){
  if(!String(formEstado.nombre||"").trim()){
    document.getElementById("errorForm").innerHTML=`<div class="aviso">Falta el nombre de la sucursal.</div>`;
    return;
  }
  const d={nombre:formEstado.nombre.trim(),direccion:String(formEstado.direccion||"").trim(),
    telefono:String(formEstado.telefono||"").trim(),cp:String(formEstado.cp||"").trim(),
    emoji:formEstado.emoji||"🏪",serie:String(formEstado.serie||"").trim().toUpperCase(),
    facturacomSerieId:Math.max(0,Math.floor(Number(formEstado.facturacomSerieId)||0))||null,
    color:formEstado.color||"#1764A5",
    colorSuave:formEstado.colorSuave||"#e3eff8",activa:formEstado.activa!==false};
  let su;
  if(id){su=sucursalDe(id);Object.assign(su,d);}
  else{su={id:uid(),...d};datos.sucursales.push(su);}
  if(d.activa&&datos.sucursalActualId!==su.id){datos.sucursalActualId=su.id;pos=nuevoPos();}
  guardar();cerrarModal();pintarTodo();
  if(formEstado.volverA==="primera")ir("vender");
}
function confirmarBorrarSucursal(id){
  const su=sucursalDe(id);
  const conVentas=["ventas","facturas","productos","cuentas","cotizaciones","apartados","cortes","movimientosCaja","kardex","devoluciones"]
    .some(k=>(datos[k]||[]).some(v=>v.sucursalId===id));
  if(conVentas){
    abrirModal(`<h3>No se puede eliminar 🏪</h3>
      <div class="desc">«${esc(su.nombre)}» ya tiene ventas. Para no perder el historial,
      mejor desactívala: deja de aparecer al vender y sus ventas se conservan.</div>
      <div class="acciones"><button class="btn sec" onclick="abrirSucursal('${id}')">Volver</button>
      <button class="btn rojo" onclick="desactivarSucursal('${id}')">⏸️ Desactivar</button></div>`);
    return;
  }
  abrirModal(`<h3>¿Eliminar «${esc(su.nombre)}»?</h3>
    <div class="desc">No tiene ventas. Esta acción no se puede deshacer.</div>
    <div class="acciones"><button class="btn sec" onclick="abrirSucursal('${id}')">No, volver</button>
    <button class="btn rojo" onclick="borrarSucursal('${id}')">Sí, eliminar</button></div>`);
}
function desactivarSucursal(id){
  const su=sucursalDe(id);su.activa=false;
  if(datos.sucursalActualId===id){datos.sucursalActualId=sucursalesActivas()[0]?.id||null;pos=nuevoPos();}
  guardar();cerrarModal();pintarTodo();
}
function borrarSucursal(id){
  datos.sucursales=datos.sucursales.filter(s=>s.id!==id);
  if(datos.sucursalActualId===id){datos.sucursalActualId=sucursalesActivas()[0]?.id||null;pos=nuevoPos();}
  guardar();cerrarModal();pintarTodo();
}

/* ===== Cotizaciones ===== */
function guardarCotizacion(){
  const items=itemsCarrito();if(!items.length)return;
  const cliente=clienteDe(pos.clienteId);const sucursal=sucursalActual();
  const t=desglose(items);
  if(pos.cotizacionEditandoId){
    const c=datos.cotizaciones.find(x=>x.id===pos.cotizacionEditandoId);
    if(c)Object.assign(c,{clienteId:pos.clienteId,clienteNombre:cliente?cliente.nombre:"",
      sucursalId:sucursal?sucursal.id:null,sucursalNombre:sucursal?sucursal.nombre:"Matriz",
      sucursalEmoji:sucursal?sucursal.emoji||"🏪":"🏪",items,subtotal:t.subtotal,iva:t.iva,total:t.total});
    guardar();pos=nuevoPos();carritoAbierto=false;pintarTodo();ir("cotizaciones");return;
  }
  datos.cotizaciones.push({id:uid(),idempotencyKey:uid()+uid(),folio:"C-"+String(datos.folioCotizacion++).padStart(4,"0"),
    fecha:hoy(),creada:Date.now(),estado:"abierta",
    clienteId:pos.clienteId,clienteNombre:cliente?cliente.nombre:"",
    sucursalId:sucursal?sucursal.id:null,sucursalNombre:sucursal?sucursal.nombre:"Matriz",
    sucursalEmoji:sucursal?sucursal.emoji||"🏪":"🏪",
    items,subtotal:t.subtotal,iva:t.iva,total:t.total});
  guardar();pos=nuevoPos();carritoAbierto=false;pintarTodo();ir("cotizaciones");
}
function pintarCotizaciones(){
  const el=document.getElementById("listaCotizaciones");if(!el)return;
  const lista=datos.cotizaciones.filter(x=>enSucursal(x,sucursalActual()?.id)).sort((a,b)=>b.creada-a.creada);
  el.innerHTML=lista.length?lista.map(c=>`
    <button class="item" onclick="verCotizacion('${c.id}')">
      <div class="avatar">📋</div>
      <div><div class="principal">${esc(c.folio)} · ${esc(c.clienteNombre||"Público en general")}</div>
      <div class="detalle">${esc(c.fecha)} · ${esc(c.sucursalEmoji||"🏪")} ${esc(c.sucursalNombre||"Matriz")} · ${c.items.map(i=>esc(i.nombre)+" ×"+i.cantidad).join(", ")}</div>
      <span class="estado ${c.estado==="abierta"?"sinfacturar":"cancelada"}">${c.estado==="abierta"?"ABIERTA":c.estado.toUpperCase()}</span></div>
      <div class="importe">${dinero(c.total)}</div></button>`).join(""):
    `<div class="vacio"><div class="grande">📋</div><b>Sin cotizaciones</b>
     En Vender, agrega productos y toca 🧾 Detalle → 📋 Cotizar.</div>`;
}
function verCotizacion(id){
  const c=datos.cotizaciones.find(x=>x.id===id);if(!c)return;
  abrirModal(`<h3>📋 ${esc(c.folio)} · ${dinero(c.total)}</h3>
    <div class="desc">${esc(c.clienteNombre||"Público en general")} · ${esc(c.fecha)} · ${esc(c.sucursalEmoji||"🏪")} ${esc(c.sucursalNombre||"Matriz")}</div>
    ${c.items.map(it=>`<div class="linea"><div class="info"><b>${esc(it.nombre)}</b>
      <span>${dinero(it.precio)} × ${it.cantidad}</span></div><div class="suma">${dinero(it.importe)}</div></div>`).join("")}
    <div class="totales"><div class="r"><span>Subtotal</span><span>${dinero(c.subtotal)}</span></div>
      <div class="r"><span>IVA incluido</span><span>${dinero(c.iva)}</span></div>
      <div class="r total"><span>Total</span><span>${dinero(c.total)}</span></div></div>
    <div class="acciones">
      ${c.estado==="abierta"?`<button class="btn verde" onclick="convertirCotizacion('${c.id}')">🛒 Convertir en venta</button>
      <button class="btn sec" onclick="editarCotizacion('${c.id}')">✏️ Editar</button>
      <button class="btn rojo" onclick="confirmarCancelarCotizacion('${c.id}')">Cancelar</button>`:""}
      ${esAdminUI()?`<button class="btn rojo" onclick="confirmarBorrarCotizacion('${c.id}')">🗑️ Eliminar</button>`:""}
      <button class="btn sec" onclick="cerrarModal()">Cerrar</button></div>`);
}
function convertirCotizacion(id){
  const c=datos.cotizaciones.find(x=>x.id===id);if(!c)return;
  pos=nuevoPos();pos.clienteId=c.clienteId;
  c.items.forEach(it=>{if(productoDe(it.productoId))pos.items[it.productoId]=it.cantidad;});
  if(c.sucursalId&&sucursalDe(c.sucursalId))datos.sucursalActualId=c.sucursalId;
  c.estado="convertida";guardar();cerrarModal();ir("vender");
}
function editarCotizacion(id){
  const c=datos.cotizaciones.find(x=>x.id===id);if(!c)return;
  pos=nuevoPos();pos.clienteId=c.clienteId;pos.cotizacionEditandoId=id;
  c.items.forEach(it=>{if(productoDe(it.productoId))pos.items[it.productoId]=it.cantidad;});
  if(c.sucursalId&&sucursalDe(c.sucursalId))datos.sucursalActualId=c.sucursalId;
  cerrarModal();ir("vender");
}
function confirmarCancelarCotizacion(id){
  abrirModal(`<h3>¿Cancelar esta cotización?</h3>
    <div class="desc">Queda en el historial como cancelada.</div>
    <div class="acciones"><button class="btn sec" onclick="verCotizacion('${id}')">No, volver</button>
    <button class="btn rojo" onclick="cancelarCotizacion('${id}')">Sí, cancelar</button></div>`);
}
function confirmarBorrarCotizacion(id){
  abrirModal(`<h3>🗑️ ¿Eliminar esta cotización?</h3>
    <div class="desc">Se quita de la lista. Esto no se puede deshacer.</div>
    <div class="acciones"><button class="btn sec" onclick="verCotizacion('${id}')">No, volver</button>
    <button class="btn rojo" onclick="borrarCotizacion('${id}')">Sí, eliminar</button></div>`);
}
function borrarCotizacion(id){
  datos.cotizaciones=datos.cotizaciones.filter(c=>c.id!==id);
  guardar();cerrarModal();pintarTodo();
}
function cancelarCotizacion(id){
  const c=datos.cotizaciones.find(x=>x.id===id);if(c)c.estado="cancelada";
  guardar();cerrarModal();pintarTodo();
}

/* ===== Devoluciones ===== */
let devEstado=null;
function cantidadDevuelta(ventaId,productoId){
  return datos.devoluciones.filter(d=>d.ventaId===ventaId&&d.estado!=="cancelada")
    .reduce((a,d)=>a+d.items.filter(i=>i.productoId===productoId)
      .reduce((x,i)=>x+i.cantidad,0),0);
}
function abrirDevolucion(ventaId){
  devEstado={ventaId,cant:{},motivo:"No le quedó"};
  pintarDevolucion();
}
function pintarDevolucion(){
  const v=ventaDe(devEstado.ventaId);if(!v)return;
  const lineas=v.items.map(it=>{
    const max=it.cantidad-cantidadDevuelta(v.id,it.productoId);
    const cant=devEstado.cant[it.productoId]||0;
    return {...it,max,cant};
  });
  const monto=r2(lineas.reduce((a,it)=>a+it.cant*it.precio,0));
  abrirModal(`<h3>↩️ Devolución de ${esc(v.folio)}</h3>
    <div class="desc">Toca ＋ en lo que regresa. El stock vuelve solo.</div>
    ${lineas.map(it=>`<div class="linea"><div class="info"><b>${esc(it.nombre)}</b>
      <span>${dinero(it.precio)} · quedan por devolver: ${it.max}</span></div>
      <div class="mini-cantidad">
        <button onclick="cambiarDevolucion('${it.productoId}',-1)">−</button><b>${it.cant}</b>
        <button onclick="cambiarDevolucion('${it.productoId}',1)">＋</button></div>
      <div class="suma">${dinero(r2(it.cant*it.precio))}</div></div>`).join("")}
    <div class="pregunta">¿Por qué regresa?</div>
    <div class="chips">${["No le quedó","Defecto","Cambio de opinión","Otro"].map(m=>
      `<button class="chip ${devEstado.motivo===m?"sel":""}" onclick="devEstado.motivo='${m}';pintarDevolucion()">${m}</button>`).join("")}</div>
    <div class="totales"><div class="r total"><span>Se devuelve</span><span>${dinero(monto)}</span></div></div>
    <div class="pie-modal no-imprimir"><div id="errorDevolucion"></div><div class="acciones">
      <button class="btn sec" onclick="verVenta('${v.id}')">← Volver</button>
      <button class="btn verde" onclick="guardarDevolucion()">↩️ Registrar devolución</button>
    </div></div>`);
}
function cambiarDevolucion(productoId,delta){
  const v=ventaDe(devEstado.ventaId);
  const it=v.items.find(i=>i.productoId===productoId);
  const max=it.cantidad-cantidadDevuelta(v.id,productoId);
  devEstado.cant[productoId]=Math.min(max,Math.max(0,(devEstado.cant[productoId]||0)+delta));
  pintarDevolucion();
}
function guardarDevolucion(){
  const v=ventaDe(devEstado.ventaId);
  const items=v.items.filter(it=>(devEstado.cant[it.productoId]||0)>0).map(it=>({
    productoId:it.productoId,nombre:it.nombre,cantidad:devEstado.cant[it.productoId],
    precio:it.precio,importe:r2(devEstado.cant[it.productoId]*it.precio)}));
  if(!items.length){
    document.getElementById("errorDevolucion").innerHTML=
      `<div class="aviso">Toca ＋ en al menos un producto que regresa.</div>`;return;
  }
  const monto=r2(items.reduce((a,i)=>a+i.importe,0));
  items.forEach(it=>{
    const p=productoDe(it.productoId);
    moverStock([it],v.sucursalId,1,"Devolución",v.folio);
  });
  datos.devoluciones.push({id:uid(),idempotencyKey:uid()+uid(),folio:"D-"+String(datos.folioDevolucion++).padStart(4,"0"),
    ventaId:v.id,ventaFolio:v.folio,fecha:hoy(),creada:Date.now(),items,monto,
    motivo:devEstado.motivo,sucursalId:v.sucursalId||null,
    sucursalNombre:nombreSucursalVenta(v),sucursalEmoji:emojiSucursalVenta(v)});
  v.devueltoTotal=r2((v.devueltoTotal||0)+monto);
  if(v.estado==="credito")v.saldo=Math.max(0,r2(v.saldo-monto));
  guardar();devEstado=null;pintarTodo();ir("devoluciones");
  setTimeout(()=>confeti(.7),140);
}
function pintarDevoluciones(){
  const el=document.getElementById("listaDevoluciones");if(!el)return;
  const lista=datos.devoluciones.filter(x=>enSucursal(x,sucursalActual()?.id)).sort((a,b)=>b.creada-a.creada);
  el.innerHTML=lista.length?lista.map(d=>`
    <button class="item" onclick="verDevolucion('${d.id}')">
      <div class="avatar">↩️</div>
      <div><div class="principal">${esc(d.folio)} · Venta ${esc(d.ventaFolio)}</div>
      <div class="detalle">${esc(d.fecha)} · ${esc(d.sucursalEmoji||"🏪")} ${esc(d.sucursalNombre||"Matriz")} · ${esc(d.motivo)} · ${d.items.map(i=>esc(i.nombre)+" ×"+i.cantidad).join(", ")}</div></div>
      <div class="importe">${dinero(d.monto)}</div></button>`).join(""):
    `<div class="vacio"><div class="grande">↩️</div><b>Sin devoluciones</b>
     Abre una venta y toca ↩️ Devolver.</div>`;
}

function verDevolucion(id){
  const d=datos.devoluciones.find(x=>x.id===id);if(!d)return;
  abrirModal(`<h3>↩️ ${esc(d.folio)} · ${dinero(d.monto)}</h3>
    <div class="desc">Venta ${esc(d.ventaFolio)} · ${esc(d.fecha)} · ${esc(d.motivo)}
    ${d.estado==="cancelada"?"<br>🚫 Cancelada: el stock se volvió a descontar.":""}</div>
    ${d.items.map(i=>`<div class="linea"><div class="info"><b>${esc(i.nombre)}</b>
      <span>${dinero(i.precio)} × ${i.cantidad}</span></div>
      <div class="suma">${dinero(i.importe)}</div></div>`).join("")}
    <div class="acciones">
      <button class="btn sec" onclick="verVenta('${d.ventaId}')">Ver la venta</button>
      ${esAdminUI()&&d.estado!=="cancelada"?`<button class="btn rojo" onclick="confirmarCancelarDevolucion('${d.id}')">Cancelar devolución</button>`:""}
      <button class="btn sec" onclick="cerrarModal()">Cerrar</button>
    </div>`);
}
function confirmarCancelarDevolucion(id){
  abrirModal(`<h3>¿Cancelar esta devolución?</h3>
    <div class="desc">El stock se vuelve a descontar y queda en el historial como cancelada.</div>
    <div class="acciones"><button class="btn sec" onclick="verDevolucion('${id}')">No, volver</button>
    <button class="btn rojo" onclick="cancelarDevolucion('${id}')">Sí, cancelar</button></div>`);
}
function cancelarDevolucion(id){
  const d=datos.devoluciones.find(x=>x.id===id);if(!d||d.estado==="cancelada")return;
  d.items.forEach(it=>{
    const p=productoDe(it.productoId);
    moverStock([it],v.sucursalId,-1,"Cancelación de devolución",v.folio);
  });
  const v=ventaDe(d.ventaId);
  if(v){
    v.devueltoTotal=Math.max(0,r2((v.devueltoTotal||0)-d.monto));
    if(v.estado==="credito")v.saldo=r2(v.saldo+d.monto);
  }
  d.estado="cancelada";
  guardar();pintarTodo();verDevolucion(id);
}

/* ===== Ajustes / emisor y escáner ===== */
function abrirAjustes(){
  if(!esAdminUI()){
    abrirModal(`<div class="centrado"><div style="font-size:52px">🔐</div>
      <h3>Solo administradores</h3>
      <div class="desc">Tu rol de cajero puede vender, cobrar y facturar.
      Los ajustes los cambia un administrador.</div></div>
      <div class="acciones"><button class="btn verde" onclick="cerrarModal()">Entendido</button></div>`);
    return;
  }
  formEstado={...datos.emisor,...datos.negocio};
  abrirModal(`<h3>⚙️ Ajustes</h3>
    <div class="acciones" style="margin:0 0 8px"><button class="btn" onclick="iniciarTour()">🧭 Tour guiado: aprende a usarlo</button></div>
    <div class="desc">Datos de quien factura. En modo prueba se usa el RFC de prueba EKU9003173C9.</div>
    ${tarjetaFacturama()}
    <h2>🏪 Tu negocio y tu ticket</h2>
    <div class="dos">
      <div>${campoForm("Nombre comercial","nombre")}</div>
      <div>${campoForm("Logo (un emoji)","logo")}</div>
      <div>${campoForm("Teléfono del negocio","telefono",'inputmode="tel"')}</div>
      <div>${campoForm("Redes sociales","redes")}</div>
    </div>
    ${campoForm("Mensaje en el ticket","mensajeTicket")}
    <button type="button" class="interruptor" role="switch" id="interruptorFacturarSolo"
      aria-checked="${formEstado.facturarSolo?"true":"false"}"
      onclick="formEstado.facturarSolo=!formEstado.facturarSolo;this.setAttribute('aria-checked',formEstado.facturarSolo?'true':'false')">
      <span>🧾 Facturar solo al vender
      <small>Al cobrar, la factura a público en general se hace sola.</small></span>
      <span class="pista" aria-hidden="true"></span></button>
    <label class="campo">Ancho de ticket térmico</label>
    <div class="chips" id="chipsAncho">${[58,80].map(a=>
      `<button class="chip ${Number(formEstado.anchoTicket)===a?"sel":""}" data-ancho="${a}"
        onclick="formEstado.anchoTicket=${a};marcarChips('chipsAncho','data-ancho','${a}')">${a} mm</button>`).join("")}</div>
    ${campoForm("Razón social del emisor","razonSocial")}
    <div class="dos">
      <div>${campoForm("RFC del emisor","rfc",'style="text-transform:uppercase"')}</div>
      <div>${campoForm("CP del emisor","cp",'inputmode="numeric" maxlength="5"')}</div>
    </div>
    <label class="campo">Régimen fiscal del emisor</label>
    <div class="chips" id="chipsRegimenEmisor">${REGIMENES.map(([clave,nombre])=>
      `<button class="chip ${formEstado.regimen===clave?"sel":""}" data-reg="${clave}"
        onclick="formEstado.regimen='${clave}';marcarChips('chipsRegimenEmisor','data-reg','${clave}')">${clave} · ${nombre}</button>`).join("")}</div>
    ${backend.activo&&backend.usuario?`<div class="acciones">
      <button class="btn sec" onclick="abrirUsuarios()">👥 Usuarios y roles</button>
      <button class="btn sec" onclick="abrirRespaldos()">💾 Respaldos</button>
      <button class="btn sec" onclick="abrirAuditoria()">🕵️ Auditoría</button>
      <button class="btn sec" onclick="abrir2fa()">🔐 Verificación en 2 pasos</button>
    </div>`:""}
    <div class="aviso">🗑️ <b>Zona de peligro.</b> Borra ventas, facturas, clientes,
      productos, sucursales y todo lo del negocio, como empezar de cero.
      Tu usuario y tu contraseña se quedan, para que puedas seguir entrando.
      <div class="acciones">
        <button class="btn rojo" onclick="abrirBorrarTodo()">🗑️ Borrar todos los datos</button>
      </div>
    </div>
    <div class="acciones">
      <button class="btn sec" onclick="cerrarModal();catalogo='sucursales';ir('catalogos')">🏪 Sucursales</button>
      <button class="btn sec" onclick="cerrarModal()">Cancelar</button>
      <button class="btn verde" onclick="guardarAjustes()">💾 Guardar</button>
    </div>`);
}
function guardarAjustes(){
  datos.emisor={razonSocial:String(formEstado.razonSocial||"ESTEBAN").trim(),
    rfc:String(formEstado.rfc||"").trim().toUpperCase(),
    regimen:formEstado.regimen||"616",cp:String(formEstado.cp||"").trim()};
  datos.negocio={nombre:String(formEstado.nombre||"").trim(),
    logo:String(formEstado.logo||"🧾").trim()||"🧾",
    telefono:String(formEstado.telefono||"").trim(),
    redes:String(formEstado.redes||"").trim(),
    mensajeTicket:String(formEstado.mensajeTicket||"").trim(),
    facturarSolo:!!formEstado.facturarSolo,
    anchoTicket:Number(formEstado.anchoTicket)===58?58:80};
  guardar();cerrarModal();pintarTodo();
}
async function escanearCodigo(){
  if(!("BarcodeDetector" in window)||!navigator.mediaDevices){
    abrirModal(`<div class="centrado"><div style="font-size:52px">📷</div>
      <h3>Escáner no disponible aquí</h3>
      <div class="desc">Este navegador no deja escanear. Escribe el código de barras
      o el nombre en el buscador y aparece igual de rápido.</div></div>
      <div class="acciones"><button class="btn verde" onclick="cerrarModal()">Entendido</button></div>`);
    return;
  }
  let stream=null;
  try{
    stream=await navigator.mediaDevices.getUserMedia({video:{facingMode:"environment"}});
    abrirModal(`<h3>📷 Apunta al código de barras</h3>
      <video id="videoEscaner" autoplay playsinline style="width:100%;border-radius:20px"></video>
      <div class="acciones"><button class="btn sec" id="cancelarEscaner">Cancelar</button></div>`);
    const video=document.getElementById("videoEscaner");
    video.srcObject=stream;
    const detector=new BarcodeDetector();
    let activo=true;
    const parar=()=>{activo=false;stream.getTracks().forEach(t=>t.stop());};
    document.getElementById("cancelarEscaner").onclick=()=>{parar();cerrarModal();};
    while(activo){
      const codigos=await detector.detect(video).catch(()=>[]);
      if(codigos.length){
        const codigo=codigos[0].rawValue;parar();
        pos.busqueda="";
        const buscador=document.getElementById("buscarProducto");
        if(buscador)buscador.value="";
        cerrarModal();
        const p=productosSucursalActual().find(x=>x.codigoBarras===codigo);
        if(p)cambiarCantidad(p.id,1,null);else pintarProductos();
        return;
      }
      await new Promise(r=>setTimeout(r,250));
    }
  }catch(e){
    if(stream)stream.getTracks().forEach(t=>t.stop());
    abrirModal(`<div class="centrado"><div style="font-size:52px">📷</div>
      <h3>No se pudo abrir la cámara</h3>
      <div class="desc">Revisa el permiso de cámara, o escribe el código en el buscador.</div></div>
      <div class="acciones"><button class="btn verde" onclick="cerrarModal()">Entendido</button></div>`);
  }
}


/* ===== Backend MariaDB (api.php) con puerta de seguridad =====
   Con servidor configurado, sin sesión válida la app queda bloqueada:
   ni datos visibles ni operables, y cerrar el login no entra.
   Demo local solo si api.php confirma que no hay configuración. */
let backend={activo:false,usuario:null,csrf:"",version:0,sincronizando:false,pendiente:false,temporizador:null,ultimo:null,reintento:null,
  bloqueado:true,demo:false,crearAdmin:false,
  facturama:{configurado:false,modo:"sandbox",proveedor:"facturama",cargado:false}};
/* Decisión de acceso (pura, probada): con servidor configurado nunca hay
   bypass. Demo local solo si api.php confirma que NO hay configuración
   (o archivo/localhost sin haber usado servidor); si ya hubo servidor,
   una caída bloquea con reintentar en vez de abrir datos guardados. */
function decidirAccesoServidor(est,huboServidor,esLocal){
  if(!est)return (esLocal&&!huboServidor)?"demo":"sin-conexion";
  if(!est.config)return huboServidor?"sin-conexion":"demo";
  if(!est.conexion)return "sin-conexion";
  return est.usuario?"sesion":"login";
}
function huboServidorAntes(){
  try{return localStorage.getItem("factura-servidor-conectado")==="1";}catch(e){return false;}
}
function marcarServidorConectado(){
  try{localStorage.setItem("factura-servidor-conectado","1");}catch(e){}
}
function bloquearApp(motivo){
  backend.bloqueado=true;backend.demo=false;
  document.body.classList.add("bloqueado");
  if(typeof tour!=="undefined"&&tour.activo){tour.activo=false;tour.token++;}
  const capa=document.getElementById("tourCapa");if(capa){capa.hidden=true;capa.innerHTML="";}
  const oferta=document.getElementById("tourOferta");if(oferta)oferta.hidden=true;
  const tarjeta=document.getElementById("tarjetaBloqueo");
  if(!tarjeta)return;
  if(motivo==="sin-conexion"){
    tarjeta.innerHTML=`<div class="candado" aria-hidden="true">📡</div>
      <h2>Sin conexión segura</h2>
      <p>No pude comprobar tu sesión con el servidor. Tus datos están
      protegidos y no se muestran hasta volver a entrar.</p>
      <button class="btn-gigante" onclick="reintentarConexion()">🔄 REINTENTAR</button>`;
  }else{
    tarjeta.innerHTML=`<div class="candado" aria-hidden="true">🔐</div>
      <h2>Facturación · Esteban</h2>
      <p>${backend.crearAdmin?"Crea el usuario administrador para empezar.":
        "Inicia sesión para ver y operar tu negocio."}</p>
      <button class="btn-gigante" onclick="abrirLogin(backend.crearAdmin)">🔐 ENTRAR</button>`;
  }
}
function desbloquearApp(){
  backend.bloqueado=false;
  document.body.classList.remove("bloqueado");
  aplicarRolUI();
  ir("inicio");
}
async function reintentarConexion(){
  bloquearApp("sin-conexion");
  await iniciarBackend();
}
let loginEstado={nombre:"",correo:"",clave:"",codigo:"",crearAdmin:false};
function pintarSync(texto,clase){
  const el=document.getElementById("estadoSync");
  if(el){el.textContent=texto;el.className="badge-sync"+(clase?" "+clase:"");}
  const salir=document.getElementById("btnSalir");
  if(salir){
    salir.style.display=backend.usuario?"":"none";
    if(backend.usuario)salir.textContent="👤 "+backend.usuario.nombre+" · Salir";
  }
}
async function api(accion,opciones){
  opciones=opciones||{};
  const r=await fetch("api.php?accion="+accion,{
    method:opciones.method||"GET",
    headers:{"Content-Type":"application/json","X-CSRF":backend.csrf||""},
    body:opciones.body?JSON.stringify(opciones.body):undefined,
    credentials:"same-origin",cache:"no-store"
  });
  let j=null;try{j=await r.json();}catch(e){}
  if(r.status===401&&backend.activo&&
     !["estado","login","login_2fa","crear_admin"].includes(accion)){
    /* Sesión vencida/inválida en pleno uso: se bloquea de inmediato. */
    backend.usuario=null;backend.crearAdmin=false;
    bloquearApp("login");abrirLogin(false);
  }
  if(!r.ok)throw {status:r.status,error:(j&&j.error)||"Error de conexión"};
  return j;
}
async function iniciarBackend(){
  let est=null;
  try{est=await api("estado");}catch(e){est=null;}
  const esLocal=location.protocol==="file:"||
    ["localhost","127.0.0.1",""].includes(location.hostname);
  const decision=decidirAccesoServidor(est,huboServidorAntes(),esLocal);
  if(decision==="demo"){
    backend.activo=false;backend.usuario=null;backend.demo=true;
    desbloquearApp();
    pintarSync("🧪 Demo · solo en este equipo","aviso");
    setTimeout(ofrecerTourSiNuevo,900);
    return;
  }
  if(decision==="sin-conexion"){
    if(est&&est.config)marcarServidorConectado();
    backend.activo=!!(est&&est.config);
    bloquearApp("sin-conexion");
    return;
  }
  backend.csrf=est.csrf||"";
  backend.activo=true;backend.demo=false;
  marcarServidorConectado();
  if(!est.tablas){
    try{await api("instalar",{method:"POST",body:{}});}catch(e){
      bloquearApp("sin-conexion");return;
    }
    try{est=await api("estado");backend.csrf=est.csrf||backend.csrf;}
    catch(e){bloquearApp("sin-conexion");return;}
    if(!est.config||!est.conexion){bloquearApp("sin-conexion");return;}
  }
  backend.crearAdmin=!est.hayUsuarios;
  if(est.usuario){
    let salidaPendiente=false;
    try{salidaPendiente=sessionStorage.getItem("factura-salida-pendiente")==="1";}catch(e){}
    if(salidaPendiente){
      try{await api("logout",{method:"POST",body:{}});}catch(e){}
      try{sessionStorage.removeItem("factura-salida-pendiente");}catch(e){}
      backend.usuario=null;
      bloquearApp("login");abrirLogin(false);return;
    }
    backend.usuario=est.usuario;
    const ok=await cargarDesdeBackend();
    if(!ok&&backend.usuario)bloquearApp("sin-conexion");
    return;
  }
  backend.usuario=null;
  bloquearApp("login");
  abrirLogin(backend.crearAdmin);
}
async function cargarDesdeBackend(){
  pintarSync("☁️ Cargando…");
  try{
    const r=await api("datos");
    backend.version=r.version||0;
    if(r.datos&&Array.isArray(r.datos.ventas)){
      datos=normalizarDatos(r.datos);
      backend.ultimo=JSON.parse(JSON.stringify(datos));
      localStorage.setItem(CLAVE,JSON.stringify(datos));
      desbloquearApp();
      pintarSync("☁️ Guardado","ok");
      cargarFacturamaEstado();
      setTimeout(ofrecerTourSiNuevo,900);
      return true;
    }
    // Base vacía: sube lo que haya en este navegador como estado inicial,
    // solo ya con sesión válida; se desbloquea si el guardado confirma.
    const ok=await sincronizarAhora();
    if(ok){desbloquearApp();cargarFacturamaEstado();return true;}
    return false;
  }catch(e){
    if(e&&e.status===401){
      backend.usuario=null;backend.crearAdmin=false;
      bloquearApp("login");abrirLogin(false);
    }else{
      pintarSync("⚠️ Sin conexión, se guarda al volver","aviso");
    }
    return false;
  }
}
function programarSync(){
  if(!backend.activo||!backend.usuario)return;
  pintarSync("⏳ Guardando…");
  clearTimeout(backend.temporizador);
  backend.temporizador=setTimeout(sincronizarAhora,600);
}

/* Guardado por entidad: solo viaja lo que cambió (ventas, facturas,
   catálogos, caja...), con la versión para no pisar otra pantalla. */
const COLECCIONES_SYNC=["sucursales","clientes","productos","cuentas","vendedores",
  "ventas","facturas","abonos","cotizaciones","devoluciones","apartados",
  "cortes","movimientosCaja","kardex"];
function cambiosPorEntidad(antes,despues){
  const ops=[];
  COLECCIONES_SYNC.forEach(col=>{
    const mapaAntes=new Map((antes[col]||[]).map(x=>[String(x.id),x]));
    const mapaDespues=new Map((despues[col]||[]).map(x=>[String(x.id),x]));
    mapaDespues.forEach((item,id)=>{
      if(!mapaAntes.has(id)||JSON.stringify(mapaAntes.get(id))!==JSON.stringify(item))
        ops.push({entidad:col,id:id,item:item});
    });
    mapaAntes.forEach((item,id)=>{
      if(!mapaDespues.has(id))ops.push({entidad:col,id:id,item:null});
    });
  });
  const configAntes={},configDespues={};
  Object.keys(antes).forEach(k=>{if(!COLECCIONES_SYNC.includes(k))configAntes[k]=antes[k];});
  Object.keys(despues).forEach(k=>{if(!COLECCIONES_SYNC.includes(k))configDespues[k]=despues[k];});
  if(JSON.stringify(configAntes)!==JSON.stringify(configDespues))
    ops.push({entidad:"_config",id:"_config",item:configDespues});
  return ops;
}
function programarReintentoSync(){
  try{localStorage.setItem("factura-sync-pendiente","1");}catch(e){}
  clearTimeout(backend.reintento);
  backend.reintento=setTimeout(()=>{if(backend.usuario)sincronizarAhora();},15000);
}
window.addEventListener("online",()=>{if(backend.usuario)sincronizarAhora();});
async function sincronizarAhora(){
  if(!backend.activo||!backend.usuario)return false;
  if(backend.sincronizando){backend.pendiente=true;return false;}
  backend.sincronizando=true;
  try{
    let r;
    const enviado=JSON.parse(JSON.stringify(datos));
    const ops=backend.ultimo?cambiosPorEntidad(backend.ultimo,enviado):null;
    if(ops&&ops.length===0){
      pintarSync("☁️ Guardado","ok");
      backend.sincronizando=false;
      return true;
    }
    if(ops&&ops.length<=450){
      r=await api("entidades_guardar",{method:"POST",
        body:{ops:ops,version:backend.version}});
    }else{
      r=await api("datos",{method:"POST",body:{datos:enviado,version:backend.version}});
    }
    backend.version=r.version;
    backend.ultimo=enviado;
    if(JSON.stringify(datos)!==JSON.stringify(enviado))backend.pendiente=true;
    try{localStorage.removeItem("factura-sync-pendiente");}catch(e){}
    pintarSync("☁️ Guardado","ok");
    backend.sincronizando=false;
    if(backend.pendiente){backend.pendiente=false;programarSync();}
    return true;
  }catch(e){
    if(e&&e.status===409){
      await cargarDesdeBackend();
      abrirModal(`<div class="centrado"><div style="font-size:52px">☁️</div>
        <h3>Datos actualizados</h3>
        <div class="desc">Otra pantalla guardó cambios. Ya cargué la versión más reciente.</div></div>
        <div class="acciones"><button class="btn verde" onclick="cerrarModal()">Entendido</button></div>`);
    }else if(e&&e.status===403){
      await cargarDesdeBackend();
      abrirModal(`<div class="centrado"><div style="font-size:52px">🔐</div>
        <h3>Eso no lo puede tu rol</h3>
        <div class="desc">${esc(e.error||"Pide ayuda a un administrador.")}</div></div>
        <div class="acciones"><button class="btn verde" onclick="cerrarModal()">Entendido</button></div>`);
    }else if(e&&e.status===401){
      backend.usuario=null;backend.crearAdmin=false;
      pintarSync("🔐 Inicia sesión");
      bloquearApp("login");abrirLogin(false);
    }else{
      // Sin conexión: nada se pierde; queda guardado en el equipo y se
      // reintenta solo al volver la conexión (con idempotencia).
      pintarSync("⚠️ Sin conexión, se guarda al volver","aviso");
      programarReintentoSync();
    }
  }
  backend.sincronizando=false;
  if(backend.pendiente){backend.pendiente=false;programarSync();}
  return false;
}

/* ===== Timbrado Factura.com / Facturama (credenciales solo en config.php) ===== */
function idTimbrado(f){return (f&&(f.proveedorId||f.facturacomUid||f.facturamaId))||"";}
function proveedorDeFactura(f){return (f&&f.proveedorTimbrado)||backend.facturama.proveedor||"facturama";}
async function cargarFacturamaEstado(){
  if(!backend.activo||!backend.usuario)return;
  try{
    const r=await api("timbrado_estado");
    backend.facturama={configurado:!!r.configurado,modo:r.modo||"sandbox",
      proveedor:r.proveedor||"facturama",cargado:true};
  }catch(e){backend.facturama={configurado:false,modo:"sandbox",proveedor:"facturama",cargado:true};}
}
function tarjetaFacturama(){
  const f=backend.facturama;
  if(!backend.activo||!backend.usuario)
    return `<div class="aviso">🧾 <b>Timbrado:</b> inicia sesión para conectar el timbrado en modo prueba.</div>`;
  if(f.configurado)
    return `<div class="ok">🧾 <b>${f.modo==="sandbox"?"Timbrado conectado en modo prueba.":"Timbrado activo."}</b><br>
      ${f.modo==="sandbox"?"Es una prueba real, pero <b>sin validez ante el SAT</b>.":
      "Timbrar aquí sí tiene validez fiscal ante el SAT."}${f.proveedor==="facturacom"?"<br>Proveedor: <b>Factura.com</b>. Los sellos se cargan en su panel.":""}</div>
    ${esAdminUI()&&f.proveedor!=="facturacom"?`<div class="desc" style="margin-top:12px"><b>🔏 Sellos de quien factura</b><br>
      Sube el <b>.cer</b> y el <b>.key</b> y escribe la clave. Solo se mandan al
      proveedor de timbrado, <b>no se guardan</b> en este sistema.</div>
    <div class="acciones">
      <label class="btn sec" style="cursor:pointer">📄 Elegir .cer
        <input type="file" id="csdCer" accept=".cer" hidden onchange="marcarCsd(this)"></label>
      <label class="btn sec" style="cursor:pointer">🔑 Elegir .key
        <input type="file" id="csdKey" accept=".key" hidden onchange="marcarCsd(this)"></label>
    </div>
    <div class="campo"><label>Contraseña de los sellos</label>
      <input type="password" id="csdClave" autocomplete="off" placeholder="La clave de los sellos"></div>
    <div id="csdAviso"></div>
    <button class="btn-gigante" onclick="registrarCsd()">🔏 REGISTRAR SELLOS</button>`:""}`;
  return `<div class="aviso">🧾 <b>Timbrado: falta conectar.</b><br>
    Pide a quien instaló el sistema que conecte el timbrado en modo prueba.
    En cuanto esté, aquí dirá «Conectado en modo prueba».<br>
    🔐 Por seguridad, las claves del timbrado <b>nunca se escriben en esta
    pantalla</b> ni se guardan con tus ventas: viven solo en la
    configuración segura del servidor.</div>`;
}
function marcarCsd(input){
  const etiqueta=input.closest("label");
  if(etiqueta&&input.files[0])etiqueta.firstChild.textContent="✅ "+input.files[0].name+" ";
}
function archivoBase64(file){
  return new Promise((res,rej)=>{const lector=new FileReader();
    lector.onload=()=>res(String(lector.result).split(",")[1]||"");
    lector.onerror=rej;lector.readAsDataURL(file);});
}
async function registrarCsd(){
  const aviso=document.getElementById("csdAviso");
  const cer=document.getElementById("csdCer").files[0];
  const key=document.getElementById("csdKey").files[0];
  const clave=document.getElementById("csdClave").value;
  const rfc=String((datos.emisor||{}).rfc||"").toUpperCase();
  if(!cer||!key||!clave||rfc.length<12){
    aviso.innerHTML=`<div class="aviso">Falta el .cer, el .key, la clave o el RFC de quien factura en Ajustes.</div>`;return;
  }
  aviso.innerHTML=`<div class="ok">⏳ Registrando sellos…</div>`;
  try{
    await api("facturama_registrar_csd",{method:"POST",body:{rfc:rfc,
      cerBase64:await archivoBase64(cer),keyBase64:await archivoBase64(key),clave:clave}});
    document.getElementById("csdClave").value="";
    aviso.innerHTML=`<div class="ok">✅ <b>Sellos registrados</b> para ${esc(rfc)}. Ya puedes timbrar.</div>`;
    confeti(1);
  }catch(e){
    aviso.innerHTML=`<div class="aviso">${esc((e&&e.error)||"No se pudieron registrar los sellos.")}</div>`;
  }
}
function explicarFacturama(){
  abrirModal(`<div class="centrado"><div style="font-size:52px">🧪</div>
    <h3>Falta conectar el timbrado</h3>
    <div class="desc">Pide a quien instaló el sistema que conecte el timbrado en modo prueba.
    En cuanto esté, este botón timbra en modo prueba, sin validez ante el SAT.</div></div>
    <div class="acciones"><button class="btn verde" onclick="cerrarModal()">Entendido</button></div>`);
}
function bloqueFacturama(f){
  const fm=backend.facturama;
  if(idTimbrado(f)){
    const sandbox=f.modoTimbrado!=="produccion";
    const cancelada=f.estadoTimbrado&&f.estadoTimbrado.indexOf("cancelada")===0;
    return `<div class="${cancelada?"aviso":"ok"} no-imprimir">
      ${sandbox?"🧪 <b>Modo prueba · sin validez ante el SAT</b>":"🧾 <b>Timbrada</b>"}<br>
      Folio fiscal: <b>${esc(f.uuid)}</b>${f.fechaTimbrado?`<br>Timbrada: ${esc(f.fechaTimbrado)}`:""}
      ${cancelada?"<br>🚫 Cancelada (motivo 02).":""}</div>
    <div class="acciones no-imprimir">
      <button class="btn verde" onclick="descargarFacturama('${f.id}','xml')">⬇️ Descargar XML</button>
      <button class="btn sec" onclick="descargarFacturama('${f.id}','pdf')">⬇️ Descargar PDF</button>
      ${esAdminUI()&&!cancelada?`<button class="btn rojo" onclick="confirmarCancelarFacturama('${f.id}')">🚫 Cancelar factura</button>`:""}
    </div>`;
  }
  if(f.estado==="cancelada")return "";
  if(!backend.activo||!backend.usuario||!fm.configurado)
    return `<div class="no-imprimir">
      <button class="btn-gigante" onclick="explicarFacturama()">🧪 TIMBRAR EN MODO PRUEBA</button>
      <div class="desc centrado">Falta conectar el timbrado: toca el botón y te digo qué falta.</div></div>`;
  const sandbox=fm.modo!=="produccion";
  const rfcEmisor=String((f.emisor||datos.emisor).rfc||"").toUpperCase();
  return `<div class="no-imprimir">
    <button class="btn-gigante" ${f.timbrando?"disabled":""} onclick="${sandbox?`timbrarFacturama('${f.id}')`:`confirmarTimbrarProduccion('${f.id}')`}">
      ${f.timbrando?"⏳ Timbrando…":sandbox?"🧪 TIMBRAR EN MODO PRUEBA":"🧾 TIMBRAR FACTURA"}</button>
    ${sandbox?`<div class="desc centrado">Prueba real · <b>sin validez ante el SAT</b></div>`:""}
    <div id="errorFacturama"></div></div>`;
}
function confirmarTimbrarProduccion(id){
  if(!esAdminUI()){
    abrirModal(`<div class="centrado"><div style="font-size:52px">🔐</div>
      <h3>Solo administradores</h3>
      <div class="desc">Timbrar de verdad tiene validez fiscal y lo hace un administrador.</div></div>
      <div class="acciones"><button class="btn verde" onclick="verFactura('${id}')">Volver</button></div>`);
    return;
  }
  abrirModal(`<h3>⚠️ Timbrar de verdad</h3>
    <div class="desc">Esto sí tiene <b>validez fiscal ante el SAT</b> y consume un folio real.
    Revisa emisor, receptor y total antes de confirmar.</div>
    <div class="acciones"><button class="btn sec" onclick="verFactura('${id}')">No, volver</button>
    <button class="btn rojo" onclick="timbrarFacturama('${id}',true)">Sí, timbrar de verdad</button></div>`);
}
let esperaTimer=null;
function mostrarEsperaTimbrado(){
  ocultarEsperaTimbrado();
  const capa=document.createElement("div");capa.className="espera-timbrado";capa.id="esperaTimbrado";
  capa.setAttribute("role","status");capa.setAttribute("aria-live","polite");
  capa.innerHTML=`<div class="espera-tarjeta"><div class="espera-icono">🧾</div>
    <h3>Timbrando tu factura</h3><p>Espera tantito, estamos sellándola…</p>
    <div class="espera-puntos"><span>•</span><span>•</span><span>•</span></div>
    <div class="espera-barra"><i></i></div>
    <div class="espera-segundos" id="esperaSegundos">0 segundos</div></div>`;
  document.body.appendChild(capa);
  const inicio=Date.now();
  esperaTimer=setInterval(()=>{const el=document.getElementById("esperaSegundos");
    if(el)el.textContent=Math.floor((Date.now()-inicio)/1000)+" segundos";},500);
}
function ocultarEsperaTimbrado(){
  if(esperaTimer){clearInterval(esperaTimer);esperaTimer=null;}
  const capa=document.getElementById("esperaTimbrado");if(capa)capa.remove();
}
async function timbrarFacturama(id,confirmacionProduccion){
  const f=facturaDe(id);if(!f||idTimbrado(f)||f.timbrando)return;
  f.timbrando=true;verFactura(id);mostrarEsperaTimbrado();
  try{
    const r=await api("timbrado_timbrar",{method:"POST",body:{factura:f,emisor:datos.emisor,
      confirmacionProduccion:!!confirmacionProduccion}});
    f.proveedorTimbrado=r.proveedor;f.proveedorId=r.proveedorId;
    if(r.facturamaId)f.facturamaId=r.facturamaId;
    if(r.facturacomUid)f.facturacomUid=r.facturacomUid;
    if(r.serieProveedor)f.serieProveedor=r.serieProveedor;
    if(r.folioProveedor)f.folioProveedor=r.folioProveedor;
    f.uuid=r.uuid;f.modoTimbrado=r.modo;
    f.estadoTimbrado=r.estadoTimbrado;
    f.fechaTimbrado=new Date().toLocaleString("es-MX",{timeZone:"America/Mexico_City"});
    f.demo=false;delete f.timbrando;ocultarEsperaTimbrado();
    guardar();pintarTodo();verFactura(id,true);confeti(1.25);
  }catch(e){
    delete f.timbrando;ocultarEsperaTimbrado();verFactura(id);
    const caja=document.getElementById("errorFacturama");
    if(caja)caja.innerHTML=`<div class="aviso">${esc((e&&e.error)||"No se pudo timbrar. Inténtalo otra vez.")}</div>`;
  }
}
async function descargarFacturama(id,formato){
  const f=facturaDe(id);if(!f||!idTimbrado(f))return;
  try{
    const r=await api("timbrado_descargar",{method:"POST",
      body:{proveedor:proveedorDeFactura(f),proveedorId:idTimbrado(f),
        facturamaId:f.facturamaId||"",facturacomUid:f.facturacomUid||"",
        uuid:f.uuid||"",rfcReceptor:(f.receptor||{}).rfc||"",formato:formato}});
    const bin=atob(r.contenidoBase64);const bytes=new Uint8Array(bin.length);
    for(let i=0;i<bin.length;i++)bytes[i]=bin.charCodeAt(i);
    const url=URL.createObjectURL(new Blob([bytes],{type:r.contentType}));
    const a=document.createElement("a");a.href=url;
    a.download="factura-"+f.folio+(f.modoTimbrado!=="produccion"?"-PRUEBA":"")+"."+formato;
    document.body.appendChild(a);a.click();a.remove();
    setTimeout(()=>URL.revokeObjectURL(url),2000);
  }catch(e){
    abrirModal(`<div class="centrado"><div style="font-size:52px">⚠️</div>
      <h3>No se pudo descargar</h3><div class="desc">${esc((e&&e.error)||"Inténtalo otra vez.")}</div></div>
      <div class="acciones"><button class="btn verde" onclick="verFactura('${id}')">Volver a la factura</button></div>`);
  }
}
function confirmarCancelarFacturama(id){
  const f=facturaDe(id);const sandbox=f.modoTimbrado!=="produccion";
  abrirModal(`<h3>¿Cancelar esta factura?</h3>
    <div class="desc">Se cancela con motivo 02 (errores sin relación).
    ${sandbox?"Es modo prueba: no tiene efecto ante el SAT.":"Ojo: sí tiene efecto fiscal ante el SAT."}
    La factura queda en el historial y la venta podrá facturarse de nuevo.</div>
    <div class="acciones"><button class="btn sec" onclick="verFactura('${id}')">No, volver</button>
    <button class="btn rojo" onclick="cancelarFacturama('${id}')">Sí, cancelar</button></div>`);
}
async function cancelarFacturama(id){
  const f=facturaDe(id);if(!f||!idTimbrado(f))return;
  try{
    await api("timbrado_cancelar",{method:"POST",body:{proveedor:proveedorDeFactura(f),
      proveedorId:idTimbrado(f),facturamaId:f.facturamaId||"",
      facturacomUid:f.facturacomUid||"",uuid:f.uuid||"",
      motivo:f.motivoSat||"02",uuidSustituto:f.folioSustituido||""}});
    f.estadoTimbrado=f.modoTimbrado!=="produccion"?"cancelada-sandbox":"cancelada";
    f.estado="cancelada";
    const v=ventaDe(f.ventaId);
    if(v&&v.facturaId===id){v.facturada=false;v.facturaId=null;}
    guardar();pintarTodo();verFactura(id);
  }catch(e){
    abrirModal(`<div class="centrado"><div style="font-size:52px">⚠️</div>
      <h3>No se pudo cancelar</h3><div class="desc">${esc((e&&e.error)||"Inténtalo otra vez.")}</div></div>
      <div class="acciones"><button class="btn verde" onclick="verFactura('${id}')">Volver a la factura</button></div>`);
  }
}
function abrirLogin(crearAdmin){
  backend.crearAdmin=!!crearAdmin;
  bloquearApp("login");
  loginEstado={nombre:"",correo:"",clave:"",codigo:"",crearAdmin:!!crearAdmin};
  const entrar=document.getElementById("btnEntrar");
  if(entrar)entrar.style.display="none";
  pintarLogin("");
}
function cerrarLogin(){
  /* Excepción de seguridad: cerrar el login NUNCA entra. Queda la
     pantalla bloqueada con solo el botón 🔐 ENTRAR, sin datos visibles. */
  cerrarModal();
  pintarSync("🔐 Inicia sesión para guardar");
  bloquearApp("login");
}
function pintarLogin(error){
  const crear=loginEstado.crearAdmin;
  abrirModal(`<div class="login-emoji">${crear?"👑":"🔐"}</div>
    <h3 class="centrado">${crear?"Crea tu usuario administrador":"Hola, inicia sesión"}</h3>
    <div class="desc centrado">${crear?"Es la primera vez. Este usuario manda en el sistema.":"Tus ventas se guardan seguras y en todas tus sucursales."}</div>
    ${crear?`<label class="campo">Tu nombre</label>
      <input class="campo" autocomplete="name" value="${esc(loginEstado.nombre)}" oninput="loginEstado.nombre=this.value">`:""}
    <label class="campo">Correo</label>
    <input class="campo" type="email" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" inputmode="email" value="${esc(loginEstado.correo)}" oninput="loginEstado.correo=this.value">
    ${campoClave({id:"claveLogin",etiqueta:"Contraseña",valor:loginEstado.clave,
      autocomplete:crear?"new-password":"current-password",
      oninput:"loginEstado.clave=this.value",enter:"enviarLogin()",
      ayuda:crear?"Mínimo 10 caracteres, con letras y números. Toca el 👁️ para verla mientras escribes.":"Toca el 👁️ para verla mientras escribes."})}
    <div id="errorLogin">${error?`<div class="aviso">${esc(error)}</div>`:""}</div>
    <div class="pie-modal no-imprimir">
      <button class="btn-gigante" onclick="enviarLogin()">${crear?"👑 CREAR Y ENTRAR":"🚀 ENTRAR"}</button>
    </div>`,{sinTache:true,seguridad:true});
}
async function enviarLogin(){
  try{
    const r=await api(loginEstado.crearAdmin?"crear_admin":"login",{method:"POST",body:{
      nombre:loginEstado.nombre,correo:loginEstado.correo,clave:loginEstado.clave}});
    if(r.requiere2fa){
      backend.usuario=null;
      bloquearApp("login");
      backend.csrf=r.csrf||backend.csrf;
      loginEstado.codigo="";
      pintarLogin2fa("");
      return;
    }
    backend.usuario=r.usuario;backend.csrf=r.csrf||backend.csrf;
    backend.crearAdmin=false;marcarServidorConectado();
    const entrar=document.getElementById("btnEntrar");
    if(entrar)entrar.style.display="none";
    cerrarModal();
    const ok=await cargarDesdeBackend();
    if(!ok){if(backend.usuario)bloquearApp("sin-conexion");return;}
    confeti(1);
    setTimeout(ofrecerTourSiNuevo,900);
  }catch(e){
    pintarLogin((e&&e.error)||"No se pudo entrar. Inténtalo otra vez.");
  }
}
function pintarLogin2fa(error){
  abrirModal(`<div class="login-emoji">📱</div>
    <h3 class="centrado">Verificación en 2 pasos</h3>
    <div class="desc centrado">Abre tu app autenticadora (Google Authenticator
    o Authy) y escribe el código de 6 dígitos. También sirve un código de respaldo.</div>
    <label class="campo" for="codigo2fa">Código</label>
    <input class="campo" id="codigo2fa" autocomplete="one-time-code" autocapitalize="characters"
      autocorrect="off" spellcheck="false" inputmode="numeric" maxlength="9"
      style="font-size:28px;text-align:center;letter-spacing:6px"
      value="${esc(loginEstado.codigo)}" oninput="loginEstado.codigo=this.value"
      onkeydown="if(event.key==='Enter')enviarLogin2fa()">
    <div id="errorLogin">${error?`<div class="aviso">${esc(error)}</div>`:""}</div>
    <div class="pie-modal no-imprimir">
      <button class="btn-gigante" onclick="enviarLogin2fa()">✅ VERIFICAR Y ENTRAR</button>
      <button class="btn sec" onclick="abrirLogin(false)">← Volver</button>
    </div>`,{sinTache:true,seguridad:true});
  const input=document.getElementById("codigo2fa");
  if(input)input.focus();
}
async function enviarLogin2fa(){
  try{
    const r=await api("login_2fa",{method:"POST",body:{codigo:loginEstado.codigo}});
    backend.usuario=r.usuario;backend.csrf=r.csrf||backend.csrf;
    backend.crearAdmin=false;marcarServidorConectado();
    loginEstado.codigo="";loginEstado.clave="";
    const entrar=document.getElementById("btnEntrar");
    if(entrar)entrar.style.display="none";
    cerrarModal();
    const ok=await cargarDesdeBackend();
    if(!ok){if(backend.usuario)bloquearApp("sin-conexion");return;}
    confeti(1);
    setTimeout(ofrecerTourSiNuevo,900);
  }catch(e){
    pintarLogin2fa((e&&e.error)||"Código incorrecto. Inténtalo otra vez.");
  }
}
async function salirBackend(){
  let invalida=false;
  try{await api("logout",{method:"POST",body:{}});invalida=true;}catch(e){}
  if(!invalida){
    /* Sin red no se pudo invalidar en servidor: se bloquea igual y al
       volver la conexión/re cargar se cierra esa sesión antes de entrar. */
    try{sessionStorage.setItem("factura-salida-pendiente","1");}catch(e){}
  }
  backend.usuario=null;backend.ultimo=null;backend.version=0;backend.crearAdmin=false;
  loginEstado={nombre:"",correo:"",clave:"",codigo:"",crearAdmin:false};
  /* Los datos del negocio no quedan visibles ni guardados para el
     siguiente usuario de este equipo; el servidor los vuelve a entregar
     solo tras iniciar sesión. */
  datos=normalizarDatos({ventas:[]});
  pos=nuevoPos();pago=null;
  try{localStorage.removeItem(CLAVE);}catch(e){}
  aplicarRolUI();
  pintarSync("🔐 Inicia sesión");
  bloquearApp("login");
  abrirLogin(false);
}

/* ===== Verificación en 2 pasos (solo administrador, opcional) ===== */
let dosPasos={activo:false,codigosRestantes:0,clave:"",codigo:"",url:"",claveManual:""};
async function abrir2fa(){
  abrirModal(`<h3>🔐 Verificación en 2 pasos</h3><div class="desc">Cargando…</div>`);
  try{
    const r=await api("2fa_estado");
    dosPasos.activo=!!r.activo;dosPasos.codigosRestantes=r.codigosRestantes||0;
    dosPasos.clave="";dosPasos.codigo="";
    pintar2fa("");
  }catch(e){pintar2fa((e&&e.error)||"No se pudo cargar.");}
}
function pintar2fa(error){
  abrirModal(`<h3>🔐 Verificación en 2 pasos</h3>
    <div class="desc">Además de tu contraseña, al entrar te pedirá un código
    de 6 dígitos de tu teléfono (Google Authenticator o Authy).
    Aunque alguien sepa tu contraseña, sin tu teléfono no entra.</div>
    ${error?`<div class="aviso">${esc(error)}</div>`:""}
    ${dosPasos.activo
      ?`<div class="ok">✅ <b>Está activa.</b> Te quedan
          <b>${dosPasos.codigosRestantes}</b> códigos de respaldo sin usar.</div>
        ${campoClave({id:"clave2fa",etiqueta:"Tu contraseña (para desactivar)",
          valor:dosPasos.clave,oninput:"dosPasos.clave=this.value",
          ayuda:"Toca el 👁️ para verla mientras escribes."})}
        <label class="campo" for="codigo2faOff">Código de tu app o de respaldo</label>
        <input class="campo" id="codigo2faOff" autocomplete="one-time-code"
          autocapitalize="characters" autocorrect="off" spellcheck="false"
          inputmode="numeric" maxlength="9" value="${esc(dosPasos.codigo)}"
          oninput="dosPasos.codigo=this.value">
        <div class="acciones">
          <button class="btn sec" onclick="codigosNuevos2fa()">🎟️ Códigos de respaldo nuevos</button>
          <button class="btn rojo" onclick="desactivar2fa()">Desactivar</button>
          <button class="btn sec" onclick="abrirAjustes()">← Ajustes</button>
        </div>`
      :`<div class="aviso">⏸️ <b>No está activa.</b> Actívala y tu cuenta queda
          mucho más protegida.</div>
        ${campoClave({id:"clave2fa",etiqueta:"Tu contraseña (para activar)",
          valor:dosPasos.clave,oninput:"dosPasos.clave=this.value",
          ayuda:"Toca el 👁️ para verla mientras escribes."})}
        <div class="acciones">
          <button class="btn verde" onclick="iniciar2fa()">📱 Activar con mi teléfono</button>
          <button class="btn sec" onclick="abrirAjustes()">← Ajustes</button>
        </div>`}`);
}
async function iniciar2fa(){
  try{
    const r=await api("2fa_iniciar",{method:"POST",body:{clave:dosPasos.clave}});
    dosPasos.url=r.url;dosPasos.claveManual=r.clave;dosPasos.codigo="";
    pintarAlta2fa("");
  }catch(e){pintar2fa((e&&e.error)||"No se pudo empezar.");}
}
function pintarAlta2fa(error){
  const grupos=dosPasos.claveManual.replace(/(.{4})/g,"$1 ").trim();
  abrirModal(`<h3>📱 Escanea con tu app</h3>
    <div class="desc"><b>1.</b> Abre Google Authenticator o Authy y toca
    <b>＋ → Escanear código QR</b>.<br>
    <b>2.</b> Apunta a este código.<br>
    <b>3.</b> Escribe abajo el código de 6 dígitos que te dé la app.</div>
    <div class="centrado">${qrRealSvg(dosPasos.url)}</div>
    <div class="desc centrado">¿No puedes escanear? Escribe esta clave en la app:<br>
      <b style="letter-spacing:2px">${esc(grupos)}</b></div>
    <label class="campo" for="codigoAlta2fa">Código de 6 dígitos</label>
    <input class="campo" id="codigoAlta2fa" autocomplete="one-time-code"
      autocorrect="off" spellcheck="false" inputmode="numeric" maxlength="6"
      style="font-size:28px;text-align:center;letter-spacing:6px"
      value="${esc(dosPasos.codigo)}" oninput="dosPasos.codigo=this.value"
      onkeydown="if(event.key==='Enter')confirmar2fa()">
    ${error?`<div class="aviso">${esc(error)}</div>`:""}
    <div class="acciones">
      <button class="btn sec" onclick="abrir2fa()">Cancelar</button>
      <button class="btn verde" onclick="confirmar2fa()">✅ Activar</button>
    </div>`);
}
async function confirmar2fa(){
  try{
    const r=await api("2fa_confirmar",{method:"POST",body:{codigo:dosPasos.codigo}});
    dosPasos.activo=true;dosPasos.clave="";dosPasos.codigo="";
    pintarCodigosRespaldo(r.codigosRespaldo||[]);
    confeti(1);
  }catch(e){pintarAlta2fa((e&&e.error)||"Código incorrecto.");}
}
function pintarCodigosRespaldo(codigos){
  abrirModal(`<div class="centrado"><div style="font-size:52px">🎟️</div>
    <h3>Guarda tus códigos de respaldo</h3>
    <div class="desc">Si pierdes tu teléfono, cada código te deja entrar
    <b>una sola vez</b>. Guárdalos en un lugar seguro, fuera del teléfono.
    No se vuelven a mostrar.</div></div>
    <div class="ok centrado" style="font-size:22px;letter-spacing:2px;line-height:1.9">
      ${codigos.map(c=>esc(c)).join("<br>")}</div>
    <div class="acciones">
      <button class="btn verde" onclick="abrir2fa()">✅ Ya los guardé</button>
    </div>`);
}
async function desactivar2fa(){
  try{
    await api("2fa_desactivar",{method:"POST",
      body:{clave:dosPasos.clave,codigo:dosPasos.codigo}});
    dosPasos.activo=false;dosPasos.clave="";dosPasos.codigo="";
    pintar2fa("");
  }catch(e){pintar2fa((e&&e.error)||"No se pudo desactivar.");}
}
async function codigosNuevos2fa(){
  try{
    const r=await api("2fa_codigos_nuevos",{method:"POST",body:{codigo:dosPasos.codigo}});
    dosPasos.codigo="";
    pintarCodigosRespaldo(r.codigosRespaldo||[]);
  }catch(e){pintar2fa((e&&e.error)||"Escribe un código válido de tu app para generar códigos nuevos.");}
}

/* ===== Borrar todos los datos (zona de peligro, solo admin) ===== */
let borrarTodoTexto="";
function abrirBorrarTodo(){
  borrarTodoTexto="";
  abrirModal(`<h3>🗑️ Borrar todos los datos</h3>
    <div class="desc">Se borra <b>todo lo del negocio</b>: ventas, facturas, clientes,
    productos, sucursales, cuentas, cotizaciones, devoluciones y puntos.
    El sistema queda vacío, como nuevo, y los folios empiezan desde 1.<br><br>
    ✅ <b>Tu usuario y tu contraseña se quedan</b>, para que puedas seguir entrando.<br>
    💾 Antes de borrar se guarda un respaldo: lo puedes restaurar en
    ⚙️ Ajustes → 💾 Respaldos si te arrepientes.</div>
    <label class="campo" for="textoBorrar">Para continuar, escribe BORRAR</label>
    <input class="campo" id="textoBorrar" autocomplete="off" autocapitalize="characters"
      autocorrect="off" spellcheck="false" placeholder="BORRAR"
      oninput="borrarTodoTexto=this.value;document.getElementById('btnBorrarTodo').disabled=this.value.trim()!=='BORRAR'">
    <div class="acciones">
      <button class="btn sec" onclick="abrirAjustes()">No, volver</button>
      <button class="btn rojo" id="btnBorrarTodo" disabled onclick="confirmarBorrarTodo()">Continuar</button>
    </div>`);
}
function confirmarBorrarTodo(){
  if(borrarTodoTexto.trim()!=="BORRAR")return;
  abrirModal(`<div class="centrado"><div style="font-size:52px">🗑️</div>
    <h3>¿Seguro? Se borra todo</h3>
    <div class="desc">Última confirmación. Queda el respaldo previo en
    ⚙️ Ajustes → 💾 Respaldos, y tu usuario se conserva.</div></div>
    <div class="acciones">
      <button class="btn sec" onclick="abrirBorrarTodo()">No, volver</button>
      <button class="btn rojo" onclick="borrarTodo()">Sí, borrar todo</button>
    </div>`);
}
async function borrarTodo(){
  try{
    if(backend.activo&&backend.usuario){
      const r=await api("borrar_todo",{method:"POST",body:{confirmacion:"BORRAR"}});
      datos=normalizarDatos(r.datos);backend.version=r.version;backend.ultimo=JSON.parse(JSON.stringify(datos));
    }else{
      datos=normalizarDatos({ventas:[]});
    }
    pos=nuevoPos();pago=null;
    localStorage.setItem(CLAVE,JSON.stringify(datos));
    pintarTodo();ir("inicio");
    abrirModal(`<div class="centrado">${htmlCheck()}
      <h3>Listo, sistema como nuevo</h3>
      <div class="desc">Todo quedó vacío y los folios empiezan desde 1.
      Crea tu primera sucursal o carga el ejemplo para practicar.
      El respaldo previo quedó en ⚙️ Ajustes → 💾 Respaldos.</div></div>
      <div class="acciones"><button class="btn verde" onclick="cerrarModal()">Empezar</button></div>`);
  }catch(e){
    abrirModal(`<h3>🗑️ Borrar todos los datos</h3>
      <div class="aviso">${esc((e&&e.error)||"No se pudo borrar. Inténtalo otra vez.")}</div>
      <div class="acciones"><button class="btn sec" onclick="abrirAjustes()">Volver</button></div>`);
  }
}

/* ===== Usuarios, roles, respaldos y auditoría (solo admin) ===== */
let usuariosLista=[], usuarioForm={nombre:"",correo:"",clave:"",rol:"cajero",sucursalId:""};
async function abrirUsuarios(){
  abrirModal(`<h3>👥 Usuarios y roles</h3><div class="desc">Cargando…</div>`);
  try{
    const r=await api("usuarios_listar");
    usuariosLista=r.usuarios||[];
    pintarUsuarios("");
  }catch(e){pintarUsuarios((e&&e.error)||"No se pudieron cargar los usuarios.");}
}
function pintarUsuarios(error){
  abrirModal(`<h3>👥 Usuarios y roles</h3>
    <div class="desc"><b>Administrador:</b> todo. <b>Cajero:</b> vender, cobrar, facturar y ver ventas;
    no ajustes, no catálogos, no cancelar facturas.</div>
    ${error?`<div class="aviso">${esc(error)}</div>`:""}
    <div class="lista">${usuariosLista.map(u=>`
      <div class="item">
        <div class="avatar">${u.rol==="admin"?"👑":"🧑‍💼"}</div>
        <div><div class="principal">${esc(u.nombre)} ${u.activo?"":"· ⏸️ desactivado"}</div>
        <div class="detalle">${esc(u.correo)} · ${u.rol==="admin"?"Administrador 👑":"Cajero"}${u.sucursalId?" · 🏪 "+esc(sucursalDe(u.sucursalId)?.nombre||"Sucursal"):""}${u.tiene2fa?" · 🔐 2 pasos":""}</div></div>
      </div>
      <div class="acciones">
        <button class="btn sec" onclick="cambiarRolUsuario(${u.id},'${u.rol==="admin"?"cajero":"admin"}',${u.activo?1:0})">
          ${u.rol==="admin"?"Pasar a cajero":"Pasar a administrador"}</button>
        ${u.rol!=="admin"?`<button class="btn sec" onclick="abrirSucursalUsuario(${u.id})">🏪 Sucursal</button>`:""}
        <button class="btn sec" onclick="cambiarRolUsuario(${u.id},'${u.rol}',${u.activo?0:1})">
          ${u.activo?"⏸️ Desactivar":"▶️ Activar"}</button>
        <button class="btn sec" onclick="abrirRestablecerClave(${u.id})">🔑 Nueva contraseña</button>
        ${u.tiene2fa&&(!backend.usuario||u.id!==backend.usuario.id)
          ?`<button class="btn sec" onclick="confirmarQuitar2fa(${u.id})">🔐 Quitar 2 pasos</button>`:""}
      </div>`).join("")||`<div class="vacio">Sin usuarios todavía.</div>`}</div>
    <div class="acciones">
      <button class="btn verde" onclick="abrirUsuarioNuevo()">＋ Usuario nuevo</button>
      <button class="btn sec" onclick="abrirAjustes()">← Ajustes</button>
    </div>`);
}
async function cambiarRolUsuario(id,rol,activo,sucursalId){
  try{
    const u=usuariosLista.find(x=>x.id===id);
    await api("usuario_actualizar",{method:"POST",body:{id:id,rol:rol,activo:!!activo,
      sucursalId:sucursalId!==undefined?sucursalId:(u?u.sucursalId||null:null)}});
    abrirUsuarios();
  }catch(e){pintarUsuarios((e&&e.error)||"No se pudo guardar.");}
}
function abrirSucursalUsuario(id){
  const u=usuariosLista.find(x=>x.id===id);
  abrirModal(`<h3>🏪 Sucursal de ${esc(u?u.nombre:"")}</h3>
    <div class="desc">Solo verá ventas, catálogo, precios y cuentas de su sucursal.</div>
    <div class="sucursales-grid">${sucursalesActivas().map(su=>`
      <button class="tarjeta-sucursal ${u&&u.sucursalId===su.id?"actual":""}"
        onclick="cambiarRolUsuario(${id},'cajero',${u&&u.activo?1:0},'${su.id}')">
        <span class="emoji-suc" style="background:${colorSeguro(su.colorSuave)}">${esc(su.emoji||"🏪")}</span>
        <div class="nombre-suc">${esc(su.nombre)} ${u&&u.sucursalId===su.id?"✅":""}</div>
      </button>`).join("")}</div>
    <div class="acciones"><button class="btn sec" onclick="abrirUsuarios()">Cancelar</button></div>`);
}
function abrirUsuarioNuevo(error){
  abrirModal(`<h3>👥 Usuario nuevo</h3>
    <div class="desc">El cajero vende, cobra y factura. El administrador manda en todo.</div>
    <label class="campo" for="uNombre">Nombre</label>
    <input class="campo" id="uNombre" autocomplete="name" value="${esc(usuarioForm.nombre)}"
      oninput="usuarioForm.nombre=this.value">
    <label class="campo" for="uCorreo">Correo (con ese entra)</label>
    <input class="campo" id="uCorreo" type="email" autocomplete="off" autocapitalize="none"
      autocorrect="off" spellcheck="false" inputmode="email" value="${esc(usuarioForm.correo)}"
      oninput="usuarioForm.correo=this.value">
    ${campoClave({id:"uClave",etiqueta:"Contraseña",valor:usuarioForm.clave,
      autocomplete:"new-password",oninput:"usuarioForm.clave=this.value",
      ayuda:"Mínimo 10 caracteres, con letras y números. Toca el 👁️ para verla."})}
    <label class="campo">Rol</label>
    <div class="chips">
      <button class="chip ${usuarioForm.rol==="cajero"?"sel":""}" onclick="usuarioForm.rol='cajero';abrirUsuarioNuevo()">🧑‍💼 Cajero</button>
      <button class="chip ${usuarioForm.rol==="admin"?"sel":""}" onclick="usuarioForm.rol='admin';abrirUsuarioNuevo()">👑 Administrador</button>
    </div>
    ${usuarioForm.rol!=="admin"?`<label class="campo">🏪 Sucursal del usuario</label>
    <div class="chips">${sucursalesActivas().map(su=>
      `<button class="chip ${usuarioForm.sucursalId===su.id?"sel":""}"
        onclick="usuarioForm.sucursalId='${su.id}';abrirUsuarioNuevo()">${esc(su.emoji||"🏪")} ${esc(su.nombre)}</button>`).join("")}</div>`:""}
    ${error?`<div class="aviso">${esc(error)}</div>`:""}
    <div class="acciones">
      <button class="btn sec" onclick="abrirUsuarios()">Cancelar</button>
      <button class="btn verde" onclick="guardarUsuarioNuevo()">💾 Crear usuario</button>
    </div>`);
}
async function guardarUsuarioNuevo(){
  try{
    await api("usuario_crear",{method:"POST",body:usuarioForm});
    usuarioForm={nombre:"",correo:"",clave:"",rol:"cajero",sucursalId:""};
    abrirUsuarios();
  }catch(e){abrirUsuarioNuevo((e&&e.error)||"No se pudo crear.");}
}
function abrirRestablecerClave(id,error){
  const u=usuariosLista.find(x=>x.id===id);
  if(usuarioForm.id!==id)usuarioForm={...usuarioForm,clave:"",id:id};
  abrirModal(`<h3>🔑 Nueva contraseña</h3>
    <div class="desc">Para <b>${esc(u?u.nombre:"")}</b> (${esc(u?u.correo:"")}).
    Al guardarla, entra con la nueva.</div>
    ${campoClave({id:"uClaveNueva",etiqueta:"Contraseña nueva",valor:usuarioForm.clave,
      autocomplete:"new-password",oninput:"usuarioForm.clave=this.value",
      ayuda:"Mínimo 10 caracteres, con letras y números. Toca el 👁️ para verla."})}
    ${error?`<div class="aviso">${esc(error)}</div>`:""}
    <div class="acciones">
      <button class="btn sec" onclick="abrirUsuarios()">Cancelar</button>
      <button class="btn verde" onclick="guardarClaveUsuario()">💾 Guardar contraseña</button>
    </div>`);
}
async function guardarClaveUsuario(){
  try{
    await api("usuario_clave",{method:"POST",body:{id:usuarioForm.id,clave:usuarioForm.clave}});
    usuarioForm.clave="";
    abrirUsuarios();
  }catch(e){abrirRestablecerClave(usuarioForm.id,(e&&e.error)||"No se pudo guardar.");}
}
function confirmarQuitar2fa(id){
  const u=usuariosLista.find(x=>x.id===id);
  abrirModal(`<h3>🔐 ¿Quitar la verificación en 2 pasos?</h3>
    <div class="desc">Solo si <b>${esc(u?u.nombre:"")}</b> perdió su teléfono.
    Podrá entrar solo con su contraseña y activar el 2 pasos otra vez.
    Queda registrado en la auditoría.</div>
    <div class="acciones">
      <button class="btn sec" onclick="abrirUsuarios()">No, volver</button>
      <button class="btn rojo" onclick="quitar2fa(${id})">Sí, quitar</button>
    </div>`);
}
async function quitar2fa(id){
  try{
    await api("2fa_restablecer_admin",{method:"POST",body:{id:id}});
    abrirUsuarios();
  }catch(e){pintarUsuarios((e&&e.error)||"No se pudo quitar.");}
}
async function abrirRespaldos(){
  abrirModal(`<h3>💾 Respaldos</h3><div class="desc">Cargando…</div>`);
  try{
    const r=await api("respaldos_listar");
    const lista=r.respaldos||[];
    abrirModal(`<h3>💾 Respaldos</h3>
      <div class="desc">Antes de cada guardado se respalda la versión anterior
      (se conservan los últimos 20). También puedes descargar una copia y guardarla fuera.</div>
      <div class="acciones">
        <button class="btn verde" onclick="descargarRespaldo()">⬇️ Descargar respaldo ahora</button>
      </div>
      <div class="lista">${lista.map(b=>`
        <div class="item"><div class="avatar">💾</div>
          <div><div class="principal">${esc(b.creado_en)} · versión ${esc(b.version)}</div>
          <div class="detalle">${esc(b.motivo)}${b.creado_por_nombre?" · "+esc(b.creado_por_nombre):""}</div></div>
        </div>
        <div class="acciones">
          <button class="btn sec" onclick="confirmarRestaurar(${b.id})">↩️ Restaurar este respaldo</button>
        </div>`).join("")||`<div class="vacio">Aún no hay respaldos automáticos.</div>`}</div>
      <div class="acciones"><button class="btn sec" onclick="abrirAjustes()">← Ajustes</button></div>`);
  }catch(e){
    abrirModal(`<h3>💾 Respaldos</h3><div class="aviso">${esc((e&&e.error)||"No se pudieron cargar.")}</div>
      <div class="acciones"><button class="btn sec" onclick="abrirAjustes()">← Ajustes</button></div>`);
  }
}
async function descargarRespaldo(){
  try{
    const r=await api("respaldo_descargar");
    const blob=new Blob([JSON.stringify(r,null,2)],{type:"application/json"});
    const url=URL.createObjectURL(blob);
    const a=document.createElement("a");a.href=url;
    a.download="respaldo-facturacion-"+hoy()+".json";
    document.body.appendChild(a);a.click();a.remove();
    setTimeout(()=>URL.revokeObjectURL(url),2000);
  }catch(e){
    abrirModal(`<h3>💾 Respaldos</h3><div class="aviso">${esc((e&&e.error)||"No se pudo descargar.")}</div>
      <div class="acciones"><button class="btn sec" onclick="abrirRespaldos()">Volver</button></div>`);
  }
}
function confirmarRestaurar(id){
  abrirModal(`<h3>↩️ ¿Restaurar este respaldo?</h3>
    <div class="desc">Reemplaza los datos actuales por los del respaldo.
    Antes se guarda una copia de lo actual, por si te arrepientes.</div>
    <div class="acciones">
      <button class="btn sec" onclick="abrirRespaldos()">No, volver</button>
      <button class="btn rojo" onclick="restaurarRespaldo(${id})">Sí, restaurar</button>
    </div>`);
}
async function restaurarRespaldo(id){
  try{
    await api("respaldo_restaurar",{method:"POST",body:{id:id,confirmacion:true}});
    cerrarModal();
    await cargarDesdeBackend();
    confeti(1);
  }catch(e){
    abrirModal(`<h3>💾 Respaldos</h3><div class="aviso">${esc((e&&e.error)||"No se pudo restaurar.")}</div>
      <div class="acciones"><button class="btn sec" onclick="abrirRespaldos()">Volver</button></div>`);
  }
}
async function abrirAuditoria(){
  abrirModal(`<h3>🕵️ Auditoría</h3><div class="desc">Cargando…</div>`);
  try{
    const r=await api("auditoria_listar");
    const lista=r.auditoria||[];
    abrirModal(`<h3>🕵️ Auditoría</h3>
      <div class="desc">Últimos movimientos: entradas, intentos fallidos, usuarios,
      timbrados, cancelaciones y respaldos.</div>
      <div class="lista">${lista.map(a=>`
        <div class="item"><div class="avatar">🕵️</div>
          <div><div class="principal">${esc(a.accion)} · ${esc(a.entidad)}</div>
          <div class="detalle">${esc(a.creado_en)}${a.usuario_nombre?" · "+esc(a.usuario_nombre):""}</div></div>
        </div>`).join("")||`<div class="vacio">Sin movimientos todavía.</div>`}</div>
      <div class="acciones"><button class="btn sec" onclick="abrirAjustes()">← Ajustes</button></div>`);
  }catch(e){
    abrirModal(`<h3>🕵️ Auditoría</h3><div class="aviso">${esc((e&&e.error)||"No se pudo cargar.")}</div>
      <div class="acciones"><button class="btn sec" onclick="abrirAjustes()">← Ajustes</button></div>`);
  }
}

/* ===== Modal propio ===== */
let modalToken=0;
function abrirModal(html,opciones){
  /* Bloqueado: solo el login/2FA (seguridad) puede abrirse encima. */
  if(backend.bloqueado&&!(opciones&&opciones.seguridad))return;
  modalToken++;
  const accionTache=(opciones&&opciones.tache)||"cerrarModal()";
  /* Login y 2FA son la excepción de seguridad documentada: sin tache,
     porque cerrarlos jamás debe dejar entrar. El resto de modales
     sigue cerrando solo con el tache ✕ o botones explícitos. */
  if(!(opciones&&opciones.sinTache))
    html=`<button class="btn-tache no-imprimir" aria-label="Cerrar" title="Cerrar" onclick="${accionTache}">✕</button>`+html;
  const fondo=document.getElementById("fondoModal");
  const modal=document.getElementById("modal");
  const yaAbierto=fondo.classList.contains("abierto")&&!fondo.classList.contains("cerrando");
  fondo.classList.remove("cerrando");
  fondo.classList.toggle("seguridad",!!(opciones&&opciones.seguridad));
  document.body.classList.add("modal-abierto");
  modal.innerHTML=html;
  modal.scrollTop=0;
  if(yaAbierto){
    modal.classList.remove("pulso");void modal.offsetWidth;modal.classList.add("pulso");
  }else{
    void fondo.offsetWidth; /* fuerza el estado inicial para que escale al abrir */
    fondo.classList.add("abierto");
  }
}
function cerrarModal(){
  const fondo=document.getElementById("fondoModal");
  if(!fondo.classList.contains("abierto"))return;
  const token=++modalToken;
  fondo.classList.add("cerrando");
  setTimeout(()=>{
    if(token!==modalToken)return;
    fondo.classList.remove("abierto","cerrando","seguridad");
    document.getElementById("modal").innerHTML="";
    document.body.classList.remove("modal-abierto");
  },movimientoReducido()?0:190);
}
/* Los modales NO se cierran tocando fuera ni con Escape:
   solo con el tache ✕ o sus botones explícitos. */

/* ===== Sistema completo: caja, inventario, reportes, apartados y más =====
   Todo en lenguaje claro, sin tecnicismos. Los documentos fiscales nuevos
   (global, nota de crédito, complemento) nacen en modo prueba y se timbran
   con el mismo botón cuando el timbrado esté conectado. */
function normalizarDatos(d){
  d=d&&typeof d==="object"?d:{};
  ["clientes","productos","cuentas","ventas","facturas","abonos","sucursales",
   "cotizaciones","devoluciones","cortes","movimientosCaja","kardex","apartados",
   "vendedores","categorias","marcas"].forEach(k=>{if(!Array.isArray(d[k]))d[k]=[];});
  d.folioVenta=d.folioVenta||1;d.folioFactura=d.folioFactura||1;
  d.folioCotizacion=d.folioCotizacion||1;d.folioDevolucion=d.folioDevolucion||1;
  d.folioApartado=d.folioApartado||1;d.folioCorte=d.folioCorte||1;
  d.sucursalActualId=d.sucursalActualId||null;
  d.emisor=d.emisor||{razonSocial:"ESTEBAN",rfc:"",regimen:"616",cp:""};
  d.negocio=Object.assign({nombre:"",logo:"🧾",mensajeTicket:"¡Gracias por tu compra!",
    telefono:"",redes:"",anchoTicket:80,facturarSolo:false},d.negocio||{});
  d.negocio.facturarSolo=!!d.negocio.facturarSolo;
  d.clientes.forEach(c=>{if(c.puntos===undefined)c.puntos=0;c.telefono=c.telefono||"";});
  const primeraSucursal=d.sucursales[0]?.id||null;
  d.productos.forEach(p=>{
    if(!p.sucursalId)p.sucursalId=primeraSucursal;
    if(!Array.isArray(p.precios)||!p.precios.length)
      p.precios=Number(p.precio)>0?[Number(p.precio)]:[];
    p.precios=[...new Set([Number(p.precio)||0,...p.precios.map(Number)]
      .filter(x=>x>0))].slice(0,6);
    p.costo=Number(p.costo)||0;p.precioMayoreo=Number(p.precioMayoreo)||0;
    p.stockMinimo=p.stockMinimo===undefined?3:Math.max(0,Math.floor(Number(p.stockMinimo)||0));
    if(!p.stockSucursales||typeof p.stockSucursales!=="object")p.stockSucursales={};
  });
  d.cuentas.forEach(c=>{if(!c.sucursalId)c.sucursalId=primeraSucursal;});
  ["ventas","facturas","cotizaciones","devoluciones","apartados","cortes",
   "movimientosCaja","kardex"].forEach(k=>d[k].forEach(x=>{
     if(x&&!x.sucursalId)x.sucursalId=primeraSucursal;}));
  d.sucursales.forEach(s=>{s.serie=s.serie||"";
    s.facturacomSerieId=Number(s.facturacomSerieId)>0?Number(s.facturacomSerieId):null;});
  return d;
}
const stockEn=(p,sucId)=>{
  if(!p||p.tipo!=="producto"||p.stock===null||p.stock===undefined)return null;
  if(sucId&&p.stockSucursales&&p.stockSucursales[sucId]!==undefined)
    return Math.max(0,Number(p.stockSucursales[sucId])||0);
  return Math.max(0,Number(p.stock)||0);
};
function fijarStock(p,sucId,nuevo){
  nuevo=Math.max(0,Math.floor(Number(nuevo)||0));
  if(sucId){
    p.stockSucursales=p.stockSucursales||{};
    p.stockSucursales[sucId]=nuevo;
    p.stock=Object.values(p.stockSucursales).reduce((a,n)=>a+(Number(n)||0),0);
  }else p.stock=nuevo;
  return nuevo;
}
function registrarKardex(productoId,sucursalId,tipo,cantidad,existencia,motivo,referencia){
  const p=productoDe(productoId);
  datos.kardex.push({id:uid(),fecha:hoy(),creada:Date.now(),productoId,
    productoNombre:p?p.nombre:"",sucursalId:sucursalId||null,
    sucursalNombre:(sucursalDe(sucursalId)||{}).nombre||"Matriz",
    tipo,cantidad,existencia,motivo:motivo||"",referencia:referencia||""});
  if(datos.kardex.length>3000)datos.kardex=datos.kardex.slice(-3000);
}
function moverStock(items,sucursalId,signo,tipo,referencia){
  (items||[]).forEach(it=>{
    const p=productoDe(it.productoId);
    if(!p||p.tipo!=="producto"||p.stock===null||p.stock===undefined)return;
    const antes=stockEn(p,sucursalId);
    const nuevo=fijarStock(p,sucursalId,antes+signo*it.cantidad);
    registrarKardex(p.id,sucursalId,tipo,signo*it.cantidad,nuevo,"",referencia);
  });
}
const enPeriodo=(fecha,periodo)=>{
  if(periodo==="hoy")return fecha===hoy();
  if(periodo==="mes")return String(fecha||"").startsWith(hoy().slice(0,7));
  if(periodo==="semana"){
    const limite=new Date(Date.now()-6*86400000)
      .toLocaleDateString("en-CA",{timeZone:"America/Mexico_City"});
    return fecha>=limite&&fecha<=hoy();
  }
  return true;
};
const ventasValidas=periodo=>datos.ventas.filter(v=>v.estado!=="cancelada"&&enPeriodo(v.fecha,periodo||"todo"));
function descargarArchivo(nombre,contenido,tipo){
  const url=URL.createObjectURL(new Blob([contenido],{type:tipo||"text/plain;charset=utf-8"}));
  const a=document.createElement("a");a.href=url;a.download=nombre;
  document.body.appendChild(a);a.click();a.remove();
  setTimeout(()=>URL.revokeObjectURL(url),2000);
}
function exportarCsv(nombre,encabezados,filas){
  const celda=v=>'"'+String(v??"").replace(/"/g,'""')+'"';
  const csv="\ufeff"+[encabezados,...filas].map(f=>f.map(celda).join(",")).join("\r\n");
  descargarArchivo(nombre+"-"+hoy()+".csv",csv,"text/csv;charset=utf-8");
}
function exportarDatos(tipo){
  if(tipo==="ventas")exportarCsv("ventas",
    ["Folio","Fecha","Cliente","Sucursal","Vendedor","Tipo","Forma de pago","Subtotal","IVA","Descuentos","Total","Saldo","Estado","Facturada"],
    datos.ventas.map(v=>[v.folio,v.fecha,v.clienteNombre||"Público en general",nombreSucursalVenta(v),
      v.vendedor||"",v.tipo,v.formaPago,v.subtotal,v.iva,v.descuentos,v.total,v.saldo,v.estado,v.facturada?"Sí":"No"]));
  else if(tipo==="facturas")exportarCsv("facturas",
    ["Folio","Serie","Tipo","Fecha","Receptor","RFC","Venta","Sucursal","Subtotal","IVA","Total","Estado","Folio fiscal"],
    datos.facturas.map(f=>[f.folio,f.serie||"",f.tipoDocumento||"factura",f.fecha,f.receptor.razonSocial,
      f.receptor.rfc,f.ventaFolio||"",f.sucursalNombre||"",f.subtotal,f.iva,f.total,f.estado,f.uuid]));
  else if(tipo==="clientes")exportarCsv("clientes",
    ["Nombre","RFC","Correo","Teléfono","CP","Régimen","Uso CFDI","Puntos","Saldo por cobrar"],
    datos.clientes.map(c=>[c.nombre,c.rfc,c.correo,c.telefono||"",c.cp,c.regimen,c.uso,c.puntos||0,
      r2(datos.ventas.filter(v=>v.clienteId===c.id&&v.estado==="credito").reduce((a,v)=>a+v.saldo,0))]));
  else if(tipo==="productos")exportarCsv("productos",
    ["Nombre","Tipo","Categoría","Marca","Código barras","Código interno","Clave SAT","Unidad SAT","Costo","Precio","Precio mayoreo","IVA %","Stock total","Stock mínimo"],
    datos.productos.map(p=>[p.nombre,p.tipo,p.categoria,p.marca||"",p.codigoBarras,p.codigoInterno,
      p.clave,p.unidad,p.costo||0,p.precio,p.precioMayoreo||0,p.iva,p.stock??"",p.stockMinimo??3]));
  else if(tipo==="inventario"){
    const filas=[];
    datos.productos.filter(p=>p.tipo==="producto").forEach(p=>{
      if(datos.sucursales.length)datos.sucursales.forEach(s=>
        filas.push([p.nombre,s.nombre,stockEn(p,s.id)??"",p.stockMinimo??3,p.costo||0,
          r2((stockEn(p,s.id)||0)*(p.costo||0))]));
      else filas.push([p.nombre,"Matriz",p.stock??"",p.stockMinimo??3,p.costo||0,r2((p.stock||0)*(p.costo||0))]);
    });
    exportarCsv("inventario",["Producto","Sucursal","Existencia","Stock mínimo","Costo","Valor en costo"],filas);
  }
}

/* ---------- Caja: apertura, movimientos y corte ---------- */
let cajaEstado={fondo:"",contado:"",tipoMov:"gasto",montoMov:"",conceptoMov:""};
function resumenCaja(fecha,sucursalId){
  const ventas=datos.ventas.filter(v=>v.estado!=="cancelada"&&v.fecha===fecha&&
    (!sucursalId||v.sucursalId===sucursalId));
  const efectivo=r2(ventas.filter(v=>v.tipo==="contado"&&v.formaPago==="Efectivo")
    .reduce((a,v)=>a+v.total,0));
  const abonosEfectivo=r2(datos.abonos.filter(a=>a.fecha===fecha&&a.formaPago==="Efectivo"&&
    (!sucursalId||(ventaDe(a.ventaId)||{}).sucursalId===sucursalId))
    .reduce((a,x)=>a+x.monto,0));
  const movs=datos.movimientosCaja.filter(m=>m.fecha===fecha&&(!sucursalId||m.sucursalId===sucursalId));
  const ingresos=r2(movs.filter(m=>m.tipo==="ingreso").reduce((a,m)=>a+m.monto,0));
  const gastos=r2(movs.filter(m=>m.tipo==="gasto").reduce((a,m)=>a+m.monto,0));
  const retiros=r2(movs.filter(m=>m.tipo==="retiro").reduce((a,m)=>a+m.monto,0));
  const apertura=movs.filter(m=>m.tipo==="apertura").slice(-1)[0];
  const fondo=apertura?apertura.monto:0;
  const porForma={};
  ventas.filter(v=>v.tipo==="contado").forEach(v=>{
    porForma[v.formaPago]=r2((porForma[v.formaPago]||0)+v.total);});
  return {ventas,efectivo,abonosEfectivo,ingresos,gastos,retiros,fondo,movs,porForma,
    totalVentas:r2(ventas.reduce((a,v)=>a+v.total,0)),
    esperado:r2(fondo+efectivo+abonosEfectivo+ingresos-gastos-retiros)};
}
function pintarCaja(){
  const el=document.getElementById("contenidoCaja");if(!el)return;
  const suc=sucursalActual();const r=resumenCaja(hoy(),suc?suc.id:null);
  const cortes=datos.cortes.filter(x=>enSucursal(x,sucursalActual()?.id)).sort((a,b)=>b.creada-a.creada).slice(0,10);
  el.innerHTML=`
    <div class="hero-vender" style="text-align:left">
      <div class="etiqueta">💵 Efectivo esperado hoy · ${esc(suc?suc.nombre:"Matriz")}</div>
      <div class="monto">${dinero(r.esperado)}</div>
      <div class="nota">Fondo ${dinero(r.fondo)} + ventas en efectivo ${dinero(r.efectivo)}
        + abonos ${dinero(r.abonosEfectivo)} + ingresos ${dinero(r.ingresos)}
        − gastos ${dinero(r.gastos)} − retiros ${dinero(r.retiros)}</div>
    </div>
    <div class="grid">
      <div class="card"><div class="icono">🧾</div><div class="num">${dinero(r.totalVentas)}</div><div class="lab">Vendido hoy (${r.ventas.length})</div></div>
      ${Object.entries(r.porForma).map(([f,m])=>`<div class="card"><div class="icono">${ICONOS_PAGO[f]||"💰"}</div><div class="num">${dinero(m)}</div><div class="lab">${esc(f)}</div></div>`).join("")}
    </div>
    <div class="acciones">
      <button class="btn verde" onclick="abrirMovimientoCaja('apertura')">🌅 Abrir caja (fondo)</button>
      <button class="btn sec" onclick="abrirMovimientoCaja('gasto')">🧾 Gasto</button>
      <button class="btn sec" onclick="abrirMovimientoCaja('retiro')">🏦 Retiro</button>
      <button class="btn sec" onclick="abrirMovimientoCaja('ingreso')">➕ Ingreso extra</button>
      <button class="btn" onclick="abrirCorte()">🌙 Hacer corte</button>
    </div>
    <h2>📒 Movimientos de hoy</h2>
    <div class="lista">${r.movs.length?r.movs.slice().reverse().map(m=>`
      <div class="item"><div class="avatar">${{apertura:"🌅",gasto:"🧾",retiro:"🏦",ingreso:"➕"}[m.tipo]||"💵"}</div>
      <div><div class="principal">${esc(m.concepto||m.tipo)}</div>
      <div class="detalle">${esc(m.tipo)} · ${esc(m.usuario||"")}</div></div>
      <div class="importe">${m.tipo==="gasto"||m.tipo==="retiro"?"−":""}${dinero(m.monto)}</div>
      ${esAdminUI()?`<button class="btn rojo" onclick="confirmarBorrarMovimiento('${m.id}')">🗑️</button>`:""}</div>`).join("")
      :`<div class="vacio"><div class="grande">💵</div><b>Sin movimientos hoy</b>Abre caja con el fondo para empezar el turno.</div>`}</div>
    <h2>🌙 Cortes recientes</h2>
    <div class="lista">${cortes.length?cortes.map(c=>`
      <button class="item" onclick="verCorte('${c.id}')"><div class="avatar">🌙</div>
      <div><div class="principal">${esc(c.folio)} · ${esc(c.fecha)} · ${esc(c.sucursalNombre||"Matriz")}</div>
      <div class="detalle">Esperado ${dinero(c.esperado)} · Contado ${dinero(c.contado)} ·
      ${c.diferencia===0?"✅ Cuadró":(c.diferencia>0?"Sobraron ":"Faltaron ")+dinero(Math.abs(c.diferencia))}</div></div>
      <div class="importe">${dinero(c.contado)}</div></button>`).join("")
      :`<div class="vacio"><div class="grande">🌙</div><b>Aún no hay cortes</b>Al final del turno toca «Hacer corte».</div>`}</div>`;
}
function abrirMovimientoCaja(tipo){
  cajaEstado.tipoMov=tipo;cajaEstado.montoMov="";cajaEstado.conceptoMov="";
  const titulos={apertura:"🌅 Abrir caja",gasto:"🧾 Gasto de caja",retiro:"🏦 Retiro de caja",ingreso:"➕ Ingreso extra"};
  abrirModal(`<h3>${titulos[tipo]}</h3>
    <div class="desc">${tipo==="apertura"?"¿Con cuánto efectivo empieza el turno?":"Queda registrado en el corte de hoy."}</div>
    <label class="campo">Monto</label>
    <input class="campo" type="number" min="0" step="0.01" inputmode="decimal" placeholder="0.00"
      oninput="cajaEstado.montoMov=this.value">
    <label class="campo">Concepto</label>
    <input class="campo" placeholder="${tipo==="apertura"?"Fondo inicial":"Ej. compra de bolsas"}"
      oninput="cajaEstado.conceptoMov=this.value">
    <div id="errorCaja"></div>
    <div class="acciones"><button class="btn sec" onclick="cerrarModal()">Cancelar</button>
    <button class="btn verde" onclick="guardarMovimientoCaja()">Guardar</button></div>`);
}
function guardarMovimientoCaja(){
  const monto=r2(cajaEstado.montoMov);
  if(!(monto>0)){document.getElementById("errorCaja").innerHTML=
    `<div class="aviso">Pon un monto mayor a cero.</div>`;return;}
  const suc=sucursalActual();
  datos.movimientosCaja.push({id:uid(),fecha:hoy(),creada:Date.now(),tipo:cajaEstado.tipoMov,
    monto,concepto:String(cajaEstado.conceptoMov||"").trim()||cajaEstado.tipoMov,
    sucursalId:suc?suc.id:null,sucursalNombre:suc?suc.nombre:"Matriz",
    usuario:backend.usuario?backend.usuario.nombre:""});
  guardar();cerrarModal();pintarTodo();
}
function confirmarBorrarMovimiento(id){
  abrirModal(`<h3>🗑️ ¿Eliminar este movimiento?</h3>
    <div class="desc">El corte de hoy se recalcula sin él.</div>
    <div class="acciones"><button class="btn sec" onclick="cerrarModal()">No, volver</button>
    <button class="btn rojo" onclick="datos.movimientosCaja=datos.movimientosCaja.filter(m=>m.id!=='${id}');guardar();cerrarModal();pintarTodo()">Sí, eliminar</button></div>`);
}
function abrirCorte(){
  const suc=sucursalActual();const r=resumenCaja(hoy(),suc?suc.id:null);
  cajaEstado.contado="";
  abrirModal(`<h3>🌙 Corte de caja · ${esc(suc?suc.nombre:"Matriz")}</h3>
    <div class="totales">
      <div class="r"><span>Fondo inicial</span><span>${dinero(r.fondo)}</span></div>
      <div class="r"><span>Ventas en efectivo</span><span>${dinero(r.efectivo)}</span></div>
      <div class="r"><span>Abonos en efectivo</span><span>${dinero(r.abonosEfectivo)}</span></div>
      <div class="r"><span>Ingresos extra</span><span>${dinero(r.ingresos)}</span></div>
      <div class="r"><span>Gastos</span><span>−${dinero(r.gastos)}</span></div>
      <div class="r"><span>Retiros</span><span>−${dinero(r.retiros)}</span></div>
      <div class="r total"><span>Debe haber</span><span>${dinero(r.esperado)}</span></div>
    </div>
    <label class="campo">¿Cuánto contaste en efectivo?</label>
    <input class="campo" type="number" min="0" step="0.01" inputmode="decimal" placeholder="0.00"
      oninput="cajaEstado.contado=this.value;
        document.getElementById('difCorte').textContent=
          (Number(this.value||0)-${r.esperado})===0?'✅ Cuadra perfecto':
          ((Number(this.value||0)-${r.esperado})>0?'Sobran ':'Faltan ')+
          dinero(Math.abs(Number(this.value||0)-${r.esperado}))">
    <div class="ok" id="difCorte">Cuenta el efectivo y escríbelo aquí.</div>
    <div class="acciones"><button class="btn sec" onclick="cerrarModal()">Cancelar</button>
    <button class="btn verde" onclick="guardarCorte()">🌙 Guardar corte</button></div>`);
}
function guardarCorte(){
  const suc=sucursalActual();const r=resumenCaja(hoy(),suc?suc.id:null);
  const contado=r2(cajaEstado.contado);
  const corte={id:uid(),idempotencyKey:uid()+uid(),folio:"CORTE-"+String(datos.folioCorte++).padStart(4,"0"),
    fecha:hoy(),creada:Date.now(),sucursalId:suc?suc.id:null,
    sucursalNombre:suc?suc.nombre:"Matriz",fondo:r.fondo,efectivo:r.efectivo,
    abonosEfectivo:r.abonosEfectivo,ingresos:r.ingresos,gastos:r.gastos,retiros:r.retiros,
    totalVentas:r.totalVentas,numVentas:r.ventas.length,porForma:r.porForma,
    esperado:r.esperado,contado,diferencia:r2(contado-r.esperado),
    usuario:backend.usuario?backend.usuario.nombre:""};
  datos.cortes.push(corte);guardar();pintarTodo();verCorte(corte.id);
  setTimeout(()=>confeti(.7),140);
}
function verCorte(id){
  const c=datos.cortes.find(x=>x.id===id);if(!c)return;
  abrirModal(`<h3>🌙 ${esc(c.folio)} · ${esc(c.fecha)}</h3>
    <div class="desc">${esc(c.sucursalNombre||"Matriz")}${c.usuario?" · "+esc(c.usuario):""}</div>
    <div class="totales">
      <div class="r"><span>Vendido (${c.numVentas} ventas)</span><span>${dinero(c.totalVentas)}</span></div>
      ${Object.entries(c.porForma||{}).map(([f,m])=>`<div class="r"><span>${esc(f)}</span><span>${dinero(m)}</span></div>`).join("")}
      <div class="r"><span>Fondo + efectivo + abonos + ingresos − gastos − retiros</span><span>${dinero(c.esperado)}</span></div>
      <div class="r"><span>Contado</span><span>${dinero(c.contado)}</span></div>
      <div class="r total"><span>Diferencia</span><span>${c.diferencia===0?"✅ Cuadró":(c.diferencia>0?"Sobran ":"Faltan ")+dinero(Math.abs(c.diferencia))}</span></div>
    </div>
    <div class="acciones no-imprimir">
      <button class="btn sec" onclick="window.print()">🖨️ Imprimir corte</button>
      ${esAdminUI()?`<button class="btn rojo" onclick="confirmarBorrarCorte('${c.id}')">🗑️ Eliminar</button>`:""}
      <button class="btn sec" onclick="cerrarModal()">Cerrar</button></div>`);
}
function confirmarBorrarCorte(id){
  abrirModal(`<h3>🗑️ ¿Eliminar este corte?</h3><div class="desc">Se quita del historial de cortes.</div>
    <div class="acciones"><button class="btn sec" onclick="verCorte('${id}')">No, volver</button>
    <button class="btn rojo" onclick="datos.cortes=datos.cortes.filter(c=>c.id!=='${id}');guardar();cerrarModal();pintarTodo()">Sí, eliminar</button></div>`);
}

/* ---------- Reportes y exportación ---------- */
let periodoReporte="mes";let reporteTodasSucursales=false;
function agrupar(ventas,clave){
  const m={};
  ventas.forEach(v=>{const k=clave(v)||"Sin dato";m[k]=m[k]||{total:0,n:0};m[k].total=r2(m[k].total+v.total);m[k].n++;});
  return Object.entries(m).sort((a,b)=>b[1].total-a[1].total);
}
function pintarReportes(){
  const el=document.getElementById("contenidoReportes");if(!el)return;
  const verTodas=reporteTodasSucursales&&!sucursalUsuarioId();
  const ventas=ventasValidas(periodoReporte)
    .filter(v=>verTodas||enSucursal(v,sucursalActual()?.id));
  const total=r2(ventas.reduce((a,v)=>a+v.total,0));
  const facturado=r2(datos.facturas.filter(f=>f.estado!=="cancelada"&&
    (verTodas||enSucursal(f,sucursalActual()?.id))&&
    (f.tipoDocumento||"factura")==="factura"&&enPeriodo(f.fecha,periodoReporte))
    .reduce((a,f)=>a+f.total,0));
  let utilidad=0,conCosto=0;
  const porProducto={};
  ventas.forEach(v=>v.items.forEach(it=>{
    const costo=Number(it.costo)||0;
    if(costo>0){utilidad+= (it.precio-costo)*it.cantidad;conCosto++;}
    porProducto[it.nombre]=porProducto[it.nombre]||{n:0,total:0};
    porProducto[it.nombre].n+=it.cantidad;
    porProducto[it.nombre].total=r2(porProducto[it.nombre].total+it.importe);
  }));
  const top=Object.entries(porProducto).sort((a,b)=>b[1].total-a[1].total).slice(0,8);
  const maxTop=top.length?top[0][1].total:1;
  const bloque=(titulo,filas)=>`<h2>${titulo}</h2><div class="lista">${
    filas.length?filas.map(([k,x])=>`<div class="item"><div><div class="principal">${esc(k)}</div>
      <div class="detalle">${x.n} venta(s)</div></div><div class="importe">${dinero(x.total)}</div></div>`).join("")
    :`<div class="vacio"><b>Sin datos en este periodo</b></div>`}</div>`;
  const porCategoria={};
  ventas.forEach(v=>v.items.forEach(it=>{
    const k=it.categoria||"Sin categoría";
    porCategoria[k]=porCategoria[k]||{total:0,n:0};
    porCategoria[k].total=r2(porCategoria[k].total+it.importe);porCategoria[k].n++;}));
  el.innerHTML=`
    <div class="chips">${[["hoy","📅 Hoy"],["semana","🗓️ Semana"],["mes","📆 Este mes"],["todo","♾️ Todo"]]
      .map(([id,tx])=>`<button class="chip ${periodoReporte===id?"sel":""}" onclick="periodoReporte='${id}';pintarReportes()">${tx}</button>`).join("")}
      ${sucursalUsuarioId()?"":`<button class="chip ${reporteTodasSucursales?"sel":""}" onclick="reporteTodasSucursales=!reporteTodasSucursales;pintarReportes()">${reporteTodasSucursales?"🏪 Todas las sucursales":"🏪 Solo esta sucursal"}</button>`}</div>
    <div class="grid">
      <div class="card"><div class="icono">💰</div><div class="num">${dinero(total)}</div><div class="lab">Vendido (${ventas.length})</div></div>
      <div class="card"><div class="icono">🧾</div><div class="num">${dinero(facturado)}</div><div class="lab">Facturado</div></div>
      <div class="card"><div class="icono">📄</div><div class="num">${dinero(r2(total-facturado))}</div><div class="lab">Sin facturar</div></div>
      <div class="card"><div class="icono">📈</div><div class="num">${conCosto?dinero(r2(utilidad)):"—"}</div><div class="lab">Utilidad estimada${conCosto?"":" (pon costo a tus productos)"}</div></div>
    </div>
    <h2>🏆 Lo más vendido</h2>
    <div class="lista">${top.length?top.map(([nombre,x])=>`
      <div class="item"><div class="avatar">${emojiDeNombre(nombre,"","producto")}</div>
      <div style="flex:1"><div class="principal">${esc(nombre)}</div>
      <div class="detalle">${x.n} pieza(s)</div>
      <div style="height:10px;border-radius:99px;background:#e3eff8;margin-top:6px">
        <div style="height:100%;border-radius:99px;background:#1764A5;width:${Math.max(4,Math.round(x.total/maxTop*100))}%"></div></div></div>
      <div class="importe">${dinero(x.total)}</div></div>`).join("")
      :`<div class="vacio"><div class="grande">🏆</div><b>Sin ventas en este periodo</b></div>`}</div>
    ${bloque("🏪 Por sucursal",agrupar(ventas,v=>nombreSucursalVenta(v)))}
    ${bloque("👤 Por vendedor",agrupar(ventas,v=>v.vendedor||"Sin vendedor"))}
    ${bloque("🏷️ Por categoría",Object.entries(porCategoria).sort((a,b)=>b[1].total-a[1].total))}
    ${bloque("💵 Por forma de pago",agrupar(ventas.filter(v=>v.tipo==="contado"),v=>v.formaPago))}
    <h2>⬇️ Exportar (se abre en Excel)</h2>
    <div class="acciones">
      ${[["ventas","🧾 Ventas"],["facturas","📄 Facturas"],["clientes","👥 Clientes"],
         ["productos","📦 Productos"],["inventario","🏪 Inventario"]]
        .map(([t,tx])=>`<button class="btn sec" onclick="exportarDatos('${t}')">${tx}</button>`).join("")}
    </div>`;
}

/* ---------- Inventario: ajuste, kardex, alertas ---------- */
let ajusteEstado={productoId:null,sucursalId:null,nuevo:"",motivo:"Conteo físico"};
function abrirInventario(){
  const suc=sucursalActual();
  const productos=productosSucursalActual().filter(p=>p.tipo==="producto"&&p.stock!==null&&p.stock!==undefined);
  const bajos=productos.filter(p=>(stockEn(p,suc?suc.id:null)??0)<=(p.stockMinimo??3));
  abrirModal(`<h3>🏪 Inventario · ${esc(suc?suc.nombre:"Matriz")}</h3>
    <div class="desc">${bajos.length?`⚠️ <b>${bajos.length} producto(s) en stock bajo o agotado.</b>`:"✅ Todo con existencia sana."}
    Toca un producto para ajustar o ver su historial.</div>
    <div class="lista" style="max-height:56dvh">${productos.length?productos.map(p=>{
      const ex=stockEn(p,suc?suc.id:null);
      return `<button class="item" onclick="abrirAjusteInventario('${p.id}')">
        <div class="avatar" style="background:${colorSuavePos(p.categoria||p.nombre)}">${emojiDe(p)}</div>
        <div><div class="principal">${esc(p.nombre)}</div>
        <div class="detalle">${ex<=0?"🔴 Agotado":ex<=(p.stockMinimo??3)?"⚠️ Stock bajo":"✅ Bien"} · mínimo ${p.stockMinimo??3}
        ${p.costo?" · costo "+dinero(p.costo):""}</div></div>
        <div class="importe">${ex}</div></button>`;}).join("")
      :`<div class="vacio"><div class="grande">📦</div><b>Sin productos con stock</b>Agrega productos en Catálogo.</div>`}</div>
    <div class="acciones">
      <button class="btn sec" onclick="exportarDatos('inventario')">⬇️ Exportar inventario</button>
      <button class="btn sec" onclick="cerrarModal()">Cerrar</button></div>`);
}
function abrirAjusteInventario(productoId){
  const p=productoDe(productoId);const suc=sucursalActual();
  ajusteEstado={productoId,sucursalId:suc?suc.id:null,
    nuevo:String(stockEn(p,suc?suc.id:null)??0),motivo:"Conteo físico"};
  const kardex=datos.kardex.filter(k=>k.productoId===productoId)
    .sort((a,b)=>b.creada-a.creada).slice(0,12);
  abrirModal(`<h3>${emojiDe(p)} ${esc(p.nombre)}</h3>
    <div class="desc">Existencia en ${esc(suc?suc.nombre:"Matriz")}: <b>${stockEn(p,suc?suc.id:null)}</b>
    ${datos.sucursales.length>1?" · "+datos.sucursales.map(s=>esc(s.nombre)+": "+(stockEn(p,s.id)??0)).join(" · "):""}</div>
    ${esAdminUI()?`<label class="campo">Existencia correcta (conteo real)</label>
    <input class="campo" type="number" min="0" step="1" inputmode="numeric" value="${esc(ajusteEstado.nuevo)}"
      oninput="ajusteEstado.nuevo=this.value">
    <label class="campo">Motivo del ajuste</label>
    <div class="chips" id="chipsMotivoAjuste">${["Conteo físico","Entrada de mercancía","Merma / daño","Devolución a proveedor","Otro"]
      .map(m=>`<button class="chip ${ajusteEstado.motivo===m?"sel":""}" data-m="${m}"
        onclick="ajusteEstado.motivo=this.dataset.m;marcarChips('chipsMotivoAjuste','data-m',this.dataset.m)">${m}</button>`).join("")}</div>
    <div id="errorAjuste"></div>`:`<div class="aviso">Tu rol puede ver el inventario; los ajustes los hace un administrador.</div>`}
    <h2>📒 Historial de movimientos</h2>
    <div class="lista" style="max-height:34dvh">${kardex.length?kardex.map(k=>`
      <div class="item"><div class="avatar">${k.cantidad>=0?"➕":"➖"}</div>
      <div><div class="principal">${esc(k.tipo)} ${k.cantidad>0?"+":""}${k.cantidad}</div>
      <div class="detalle">${esc(k.fecha)} · ${esc(k.sucursalNombre)} · quedó en ${k.existencia}
      ${k.motivo?" · "+esc(k.motivo):""}${k.referencia?" · "+esc(k.referencia):""}</div></div></div>`).join("")
      :`<div class="vacio"><b>Sin movimientos todavía</b>Las ventas y ajustes aparecerán aquí.</div>`}</div>
    <div class="acciones">
      <button class="btn sec" onclick="abrirInventario()">← Volver</button>
      ${esAdminUI()?`<button class="btn verde" onclick="guardarAjusteInventario()">💾 Ajustar existencia</button>`:""}
    </div>`);
}
function guardarAjusteInventario(){
  const p=productoDe(ajusteEstado.productoId);if(!p)return;
  const nuevo=Math.max(0,Math.floor(Number(ajusteEstado.nuevo)||0));
  const antes=stockEn(p,ajusteEstado.sucursalId)??0;
  fijarStock(p,ajusteEstado.sucursalId,nuevo);
  registrarKardex(p.id,ajusteEstado.sucursalId,"Ajuste",nuevo-antes,nuevo,ajusteEstado.motivo,"");
  guardar();pintarTodo();abrirAjusteInventario(p.id);
}

/* ---------- Apartados ---------- */
let apartadoForm={anticipo:""};
function guardarApartado(){
  const items=itemsCarrito();if(!items.length)return;
  const cliente=clienteDe(pos.clienteId);
  if(!cliente){
    abrirModal(`<div class="centrado"><div style="font-size:52px">📌</div>
      <h3>Elige un cliente</h3><div class="desc">El apartado queda a nombre de un cliente,
      con su anticipo y su saldo.</div></div>
      <div class="acciones"><button class="btn verde" onclick="elegirClienteVenta()">👤 Elegir cliente</button>
      <button class="btn sec" onclick="cerrarModal()">Cancelar</button></div>`);
    return;
  }
  const t=desglose(items);apartadoForm={anticipo:""};
  abrirModal(`<h3>📌 Apartado para ${esc(cliente.nombre)}</h3>
    <div class="desc">Total ${dinero(t.total)}. La mercancía se reserva y sale del stock.</div>
    ${items.map(it=>`<div class="linea"><div class="info"><b>${esc(it.nombre)}</b>
      <span>${dinero(it.precio)} × ${it.cantidad}</span></div>
      <div class="suma">${dinero(it.importe)}</div></div>`).join("")}
    <label class="campo">Anticipo que deja hoy</label>
    <input class="campo" type="number" min="0" step="0.01" inputmode="decimal" placeholder="0.00"
      oninput="apartadoForm.anticipo=this.value">
    <div id="errorApartado"></div>
    <div class="acciones"><button class="btn sec" onclick="cerrarModal()">Cancelar</button>
    <button class="btn verde" onclick="confirmarApartado()">📌 Apartar</button></div>`);
}
function confirmarApartado(){
  const items=itemsCarrito();const cliente=clienteDe(pos.clienteId);
  const t=desglose(items);const anticipo=r2(apartadoForm.anticipo);
  if(anticipo<0||anticipo>t.total){
    document.getElementById("errorApartado").innerHTML=
      `<div class="aviso">El anticipo no puede pasar del total ${dinero(t.total)}.</div>`;return;
  }
  const suc=sucursalActual();
  const apartado={id:uid(),idempotencyKey:uid()+uid(),folio:"AP-"+String(datos.folioApartado++).padStart(4,"0"),
    fecha:hoy(),creada:Date.now(),estado:"apartado",clienteId:cliente.id,
    clienteNombre:cliente.nombre,sucursalId:suc?suc.id:null,
    sucursalNombre:suc?suc.nombre:"Matriz",items,subtotal:t.subtotal,iva:t.iva,total:t.total,
    anticipo,abonos:anticipo>0?[{id:uid(),monto:anticipo,fecha:hoy(),formaPago:"Efectivo"}]:[],
    saldo:r2(t.total-anticipo)};
  moverStock(items,apartado.sucursalId,-1,"Apartado",apartado.folio);
  datos.apartados.push(apartado);
  pos=nuevoPos();carritoAbierto=false;guardar();pintarTodo();ir("apartados");
  verApartado(apartado.id);setTimeout(()=>confeti(.7),140);
}
function pintarApartados(){
  const el=document.getElementById("listaApartados");if(!el)return;
  const lista=datos.apartados.filter(x=>enSucursal(x,sucursalActual()?.id)).sort((a,b)=>b.creada-a.creada);
  el.innerHTML=lista.length?lista.map(a=>`
    <button class="item" onclick="verApartado('${a.id}')"><div class="avatar">📌</div>
    <div><div class="principal">${esc(a.folio)} · ${esc(a.clienteNombre)}</div>
    <div class="detalle">${esc(a.fecha)} · ${esc(a.sucursalNombre||"Matriz")} · Total ${dinero(a.total)}</div>
    <span class="estado ${a.estado==="entregado"?"pagada":a.estado==="cancelada"?"cancelada":"credito"}">
      ${a.estado==="entregado"?"✅ ENTREGADO":a.estado==="cancelada"?"CANCELADO":"SALDO "+dinero(a.saldo)}</span></div>
    <div class="importe">${dinero(a.saldo)}</div></button>`).join("")
    :`<div class="vacio"><div class="grande">📌</div><b>Sin apartados</b>
      En Vender, arma el carrito y toca «Apartar» en el detalle.</div>`;
}
function verApartado(id){
  const a=datos.apartados.find(x=>x.id===id);if(!a)return;
  abrirModal(`<h3>📌 ${esc(a.folio)} · ${esc(a.clienteNombre)}</h3>
    <div class="desc">${esc(a.fecha)} · ${esc(a.sucursalNombre||"Matriz")} ·
    ${a.estado==="entregado"?"✅ Entregado":a.estado==="cancelada"?"Cancelado":"Apartado"}</div>
    ${a.items.map(it=>`<div class="linea"><div class="info"><b>${esc(it.nombre)}</b>
      <span>${dinero(it.precio)} × ${it.cantidad}</span></div>
      <div class="suma">${dinero(it.importe)}</div></div>`).join("")}
    <div class="totales">
      <div class="r"><span>Total</span><span>${dinero(a.total)}</span></div>
      <div class="r"><span>Abonado</span><span>${dinero(r2(a.total-a.saldo))}</span></div>
      <div class="r total"><span>Saldo</span><span>${dinero(a.saldo)}</span></div>
    </div>
    ${(a.abonos||[]).map(ab=>`<div class="detalle">💵 Abono ${dinero(ab.monto)} · ${esc(ab.fecha)}</div>`).join("")}
    ${a.estado==="apartado"?`<label class="campo">Abono nuevo</label>
    <input class="campo" id="abonoApartado" type="number" min="0" step="0.01" inputmode="decimal" placeholder="0.00">
    <div id="errorApartadoVer"></div>`:""}
    <div class="acciones">
      ${a.estado==="apartado"?`<button class="btn verde" onclick="abonarApartado('${a.id}')">💵 Registrar abono</button>
      <button class="btn" ${a.saldo>0?"disabled":""} onclick="entregarApartado('${a.id}')">✅ Entregar</button>
      ${esAdminUI()?`<button class="btn rojo" onclick="confirmarCancelarApartado('${a.id}')">Cancelar apartado</button>`:""}`:""}
      <button class="btn sec" onclick="cerrarModal()">Cerrar</button></div>
    ${a.estado==="apartado"&&a.saldo>0?`<div class="detalle centrado">Se entrega al liquidar el saldo.</div>`:""}`);
}
function abonarApartado(id){
  const a=datos.apartados.find(x=>x.id===id);
  const monto=r2(document.getElementById("abonoApartado").value);
  if(!(monto>0)||monto>a.saldo){
    document.getElementById("errorApartadoVer").innerHTML=
      `<div class="aviso">El abono debe ser mayor a cero y no pasar del saldo ${dinero(a.saldo)}.</div>`;return;
  }
  a.abonos=a.abonos||[];a.abonos.push({id:uid(),monto,fecha:hoy(),formaPago:"Efectivo"});
  a.saldo=r2(a.saldo-monto);guardar();pintarTodo();verApartado(id);
}
function entregarApartado(id){
  const a=datos.apartados.find(x=>x.id===id);
  if(a.saldo>0)return;
  a.estado="entregado";a.fechaEntrega=hoy();guardar();pintarTodo();verApartado(id);
  setTimeout(()=>confeti(.8),140);
}
function confirmarCancelarApartado(id){
  abrirModal(`<h3>¿Cancelar este apartado?</h3>
    <div class="desc">La mercancía regresa al stock. El anticipo se devuelve al cliente fuera del sistema.</div>
    <div class="acciones"><button class="btn sec" onclick="verApartado('${id}')">No, volver</button>
    <button class="btn rojo" onclick="cancelarApartado('${id}')">Sí, cancelar</button></div>`);
}
function cancelarApartado(id){
  const a=datos.apartados.find(x=>x.id===id);
  moverStock(a.items,a.sucursalId,1,"Cancelación de apartado",a.folio);
  a.estado="cancelada";guardar();cerrarModal();pintarTodo();
}

/* ---------- Compartir, estado de cuenta y recordatorios ---------- */
const textoVenta=v=>`${datos.negocio.nombre||datos.emisor.razonSocial||"Tu compra"} · ${v.folio}\n`+
  v.items.map(it=>`• ${it.nombre} ×${it.cantidad} — ${dinero(it.importe)}`).join("\n")+
  `\nTotal: ${dinero(v.total)} · ${v.fecha}\n${datos.negocio.mensajeTicket||"¡Gracias por tu compra!"}`;
function compartirWhatsApp(texto,telefono){
  const tel=String(telefono||"").replace(/\D/g,"");
  window.open("https://wa.me/"+(tel.length>=10?(tel.startsWith("52")?tel:"52"+tel):"")+
    "?text="+encodeURIComponent(texto),"_blank","noopener");
}
function compartirVenta(id){
  const v=ventaDe(id);const c=clienteDe(v.clienteId);
  compartirWhatsApp(textoVenta(v),c?c.telefono:"");
}
function compartirFactura(id){
  const f=facturaDe(id);
  const texto=`Tu factura ${f.folio} por ${dinero(f.total)} · ${f.fecha}`+
    (idTimbrado(f)&&f.modoTimbrado==="produccion"?"":`\n(Modo prueba, sin validez ante el SAT)`);
  const c=datos.clientes.find(x=>x.rfc===f.receptor.rfc);
  compartirWhatsApp(texto,c?c.telefono:"");
}
function estadoCuentaCliente(clienteId){
  const c=clienteDe(clienteId);if(!c)return;
  const ventas=datos.ventas.filter(v=>v.clienteId===clienteId&&v.estado!=="cancelada")
    .sort((a,b)=>b.creada-a.creada);
  const saldo=r2(ventas.filter(v=>v.estado==="credito").reduce((a,v)=>a+v.saldo,0));
  abrirModal(`<h3>👤 ${esc(c.nombre)}</h3>
    <div class="desc">${esc(c.rfc||"Sin RFC")}${c.telefono?" · 📱 "+esc(c.telefono):""}
    ${c.correo?" · ✉️ "+esc(c.correo):""} · ⭐ ${c.puntos||0} puntos</div>
    <div class="totales">
      <div class="r"><span>Compras</span><span>${ventas.length} · ${dinero(ventas.reduce((a,v)=>a+v.total,0))}</span></div>
      <div class="r total"><span>Saldo por cobrar</span><span>${dinero(saldo)}</span></div>
    </div>
    <div class="lista" style="max-height:38dvh">${ventas.length?ventas.map(tarjetaVenta).join("")
      :`<div class="vacio"><b>Sin compras todavía</b></div>`}</div>
    <div class="acciones">
      ${saldo>0?`<button class="btn verde" onclick="recordatorioCobro('${c.id}')">💬 Recordatorio por WhatsApp</button>`:""}
      <button class="btn sec" onclick="abrirCliente('${c.id}')">✏️ Editar cliente</button>
      <button class="btn sec" onclick="cerrarModal()">Cerrar</button></div>`);
}
function recordatorioCobro(clienteId){
  const c=clienteDe(clienteId);
  const vencidas=datos.ventas.filter(v=>v.clienteId===clienteId&&v.estado==="credito"&&v.saldo>0);
  const saldo=r2(vencidas.reduce((a,v)=>a+v.saldo,0));
  compartirWhatsApp(`Hola ${c.nombre}, te saludamos de ${datos.negocio.nombre||datos.emisor.razonSocial||"la tienda"}. `+
    `Tu saldo pendiente es de ${dinero(saldo)} (${vencidas.map(v=>v.folio).join(", ")}). `+
    `¿Nos ayudas a liquidarlo? ¡Gracias!`,c.telefono);
}

/* ---------- Documentos fiscales preparados ----------
   Nacen en modo prueba con la misma forma de factura; el timbrado real de
   cada tipo se conecta en el servidor (ver CONTINUIDAD). Nunca se afirma
   validez ante el SAT en modo prueba. */
function serieSucursal(sucursalId){
  const s=sucursalDe(sucursalId);
  if(s&&s.serie)return s.serie.toUpperCase();
  return "";
}
function crearDocumentoFiscal(tipo,base){
  const factura=Object.assign({
    id:uid(),idempotencyKey:uid()+uid(),folio:siguienteFolioSucursal("facturas",base.sucursalId,"F-"),
    fecha:hoy(),creada:Date.now(),estado:"timbrada",demo:true,tipoDocumento:tipo,
    emisor:{...datos.emisor},uuid:"DEMO-"+uid().toUpperCase()+"-"+uid().toUpperCase(),
    formaPago:"Por definir",formaPagoSat:"99",metodoPago:"PUE",notas:"",folioSustituido:""
  },base);
  datos.facturas.push(factura);return factura;
}
function facturaGlobal(periodo){
  const ventas=ventasSucursalActual().filter(v=>v.estado!=="cancelada"&&!v.facturada&&
    !v.clienteId&&enPeriodo(v.fecha,periodo));
  if(!ventas.length){
    abrirModal(`<div class="centrado"><div style="font-size:52px">👥</div>
      <h3>Nada que agrupar</h3><div class="desc">No hay ventas a público en general sin facturar en este periodo.</div></div>
      <div class="acciones"><button class="btn verde" onclick="cerrarModal()">Entendido</button></div>`);
    return;
  }
  const total=r2(ventas.reduce((a,v)=>a+v.total,0));
  const subtotal=r2(ventas.reduce((a,v)=>a+v.subtotal,0));
  const iva=r2(ventas.reduce((a,v)=>a+v.iva,0));
  const suc=sucursalActual();
  const f=crearDocumentoFiscal("global",{
    ventaId:null,ventaFolio:ventas.length+" ventas",publico:true,tipoReceptor:"Nacional",
    receptor:{razonSocial:"PÚBLICO EN GENERAL",rfc:"XAXX010101000",email:"",
      cp:v.sucursalCp||datos.emisor.cp||"",uso:"S01",regimen:"616",direccion:""},
    sucursalId:suc?suc.id:null,sucursalNombre:suc?suc.nombre:"Matriz",
    sucursalEmoji:suc?suc.emoji||"🏪":"🏪",serie:serieSucursal(suc?suc.id:null),
    lugarExpedicion:(suc&&suc.cp)||datos.emisor.cp||"",
    items:[{productoId:null,nombre:"Ventas a público en general ("+ventas.length+" tickets)",
      tipo:"servicio",cantidad:1,precio:total,iva:16,clave:"01010101",
      unidad:"ACT · Actividad",importe:total}],
    subtotal,descuento:0,ieps:0,iva,total,
    global:{periodicidad:periodo==="hoy"?"01":periodo==="semana"?"02":"04",
      meses:hoy().slice(5,7),anio:hoy().slice(0,4),ventas:ventas.map(v=>v.id)}});
  ventas.forEach(v=>{v.facturada=true;v.facturaId=f.id;});
  guardar();pintarTodo();verFactura(f.id,true);setTimeout(()=>confeti(1),140);
}
function abrirFacturaGlobal(){
  abrirModal(`<h3>👥 Factura global</h3>
    <div class="desc">Agrupa las ventas a público en general que nadie facturó,
    en un solo documento. Nace en modo prueba.</div>
    <div class="opciones tres">
      <button class="opcion" onclick="facturaGlobal('hoy')"><span class="ic">📅</span>De hoy</button>
      <button class="opcion" onclick="facturaGlobal('semana')"><span class="ic">🗓️</span>De la semana</button>
      <button class="opcion" onclick="facturaGlobal('mes')"><span class="ic">📆</span>Del mes</button>
    </div>
    <div class="acciones"><button class="btn sec" onclick="cerrarModal()">Cancelar</button></div>`);
}
function notaCredito(facturaId){
  const f=facturaDe(facturaId);if(!f)return;
  const devoluciones=datos.devoluciones.filter(d=>d.ventaId===f.ventaId&&d.estado!=="cancelada");
  const monto=devoluciones.length?r2(devoluciones.reduce((a,d)=>a+(d.monto||d.total||0),0)):f.total;
  const nc=crearDocumentoFiscal("notaCredito",{
    ventaId:f.ventaId,ventaFolio:f.ventaFolio,publico:f.publico,tipoReceptor:f.tipoReceptor,
    receptor:{...f.receptor,uso:"G02"},sucursalId:f.sucursalId,sucursalNombre:f.sucursalNombre,
    sucursalEmoji:f.sucursalEmoji,serie:f.serie||"",lugarExpedicion:f.lugarExpedicion,
    items:f.items.map(it=>({...it})),subtotal:r2(monto/(1.16)),descuento:0,ieps:0,
    iva:r2(monto-monto/1.16),total:monto,formaPago:f.formaPago,formaPagoSat:f.formaPagoSat,
    relacion:{tipo:"01",uuid:f.uuid,folio:f.folio},
    notas:"Nota de crédito de la factura "+f.folio});
  guardar();pintarTodo();verFactura(nc.id,true);
}
function complementoPago(ventaId){
  const v=ventaDe(ventaId);if(!v||!v.facturaId)return;
  const f=facturaDe(v.facturaId);
  const abonos=datos.abonos.filter(a=>a.ventaId===ventaId);
  const ultimo=abonos[abonos.length-1];
  const monto=ultimo?ultimo.monto:r2(v.total-v.saldo);
  if(!(monto>0)){
    abrirModal(`<div class="centrado"><div style="font-size:52px">💳</div>
      <h3>Aún no hay abonos</h3><div class="desc">Registra un abono y de ahí sale el complemento de pago.</div></div>
      <div class="acciones"><button class="btn verde" onclick="abrirAbono('${ventaId}')">Registrar abono</button></div>`);
    return;
  }
  const cp=crearDocumentoFiscal("complementoPago",{
    ventaId:v.id,ventaFolio:v.folio,publico:false,tipoReceptor:"Nacional",
    receptor:{...(f?f.receptor:{}),uso:"CP01"},sucursalId:v.sucursalId,
    sucursalNombre:nombreSucursalVenta(v),sucursalEmoji:emojiSucursalVenta(v),
    serie:serieSucursal(v.sucursalId),lugarExpedicion:v.sucursalCp||datos.emisor.cp||"",
    items:[{productoId:null,nombre:"Pago",tipo:"servicio",cantidad:1,precio:0,iva:0,
      clave:"84111506",unidad:"ACT · Actividad",importe:0}],
    subtotal:0,descuento:0,ieps:0,iva:0,total:0,
    formaPago:ultimo?ultimo.formaPago:"Transferencia",
    formaPagoSat:(FORMAS_PAGO.find(([n])=>n===(ultimo?ultimo.formaPago:""))||["","03"])[1],
    metodoPago:"PPD",
    pago:{monto,fecha:ultimo?ultimo.fecha:hoy(),parcialidad:abonos.length||1,
      saldoAnterior:r2(v.saldo+monto),saldoInsoluto:v.saldo,
      uuidRelacionado:f?f.uuid:"",folioRelacionado:f?f.folio:""},
    notas:"Complemento de pago de la factura "+(f?f.folio:"")});
  guardar();pintarTodo();verFactura(cp.id,true);
}

/* ---------- Ayuda rápida ---------- */
function abrirAyuda(){
  abrirModal(`<h3>❓ Guía rápida</h3>
    <div class="lista" style="max-height:60dvh">
    ${[["🛒 Vender","Toca VENDER, toca productos, COBRAR y listo. El e-ticket sale con QR para facturar."],
       ["🧾 Facturar","Desde el e-ticket o la venta: público en general en un toque, o cliente con RFC."],
       ["💵 Caja","Abre con fondo, registra gastos/retiros y al final haz el corte: el sistema dice cuánto debe haber."],
       ["🏪 Inventario","En Catálogo → Inventario ves existencias por sucursal, ajustas con motivo y ves el historial."],
       ["📌 Apartados","Arma el carrito, toca Apartar en el detalle, deja anticipo y abona hasta liquidar."],
       ["📒 Por cobrar","Ventas a crédito con saldo y vencimiento; abona y manda recordatorio por WhatsApp."],
       ["📊 Reportes","Ventas por sucursal, vendedor y categoría, lo más vendido y exportar a Excel."],
       ["📱 Instalar","En el navegador toca «Agregar a pantalla de inicio» y queda como app."]]
      .map(([t,d])=>`<div class="item"><div><div class="principal">${t}</div>
        <div class="detalle">${d}</div></div></div>`).join("")}
    </div>
    <div class="acciones"><button class="btn" onclick="iniciarTour()">🧭 Tour guiado paso a paso</button>
      <button class="btn verde" onclick="cerrarModal()">¡A vender!</button></div>`);
}

/* ---------- Vendedores ---------- */
function abrirVendedor(id){
  const vd=id?datos.vendedores.find(x=>x.id===id):{nombre:"",comisionPct:""};
  formEstado={...vd};
  abrirModal(`<h3>${id?"Editar":"Nuevo"} vendedor</h3>
    ${campoForm("Nombre *","nombre")}
    ${campoForm("Comisión % (referencia)","comisionPct",'type="number" min="0" step="0.1" inputmode="decimal"')}
    <div id="errorForm"></div>
    <div class="acciones">
      ${id?`<button class="btn rojo" onclick="confirmarBorrarVendedor('${id}')">🗑️ Eliminar</button>`:""}
      <button class="btn sec" onclick="cerrarModal()">Cancelar</button>
      <button class="btn verde" onclick="guardarVendedor('${id||""}')">Guardar</button></div>`);
}
function guardarVendedor(id){
  if(!String(formEstado.nombre||"").trim()){
    document.getElementById("errorForm").innerHTML=`<div class="aviso">Falta el nombre.</div>`;return;
  }
  const d={nombre:formEstado.nombre.trim(),comisionPct:Number(formEstado.comisionPct)||0};
  if(id)Object.assign(datos.vendedores.find(x=>x.id===id),d);
  else datos.vendedores.push({id:uid(),...d});
  guardar();cerrarModal();pintarTodo();
}
function confirmarBorrarVendedor(id){
  abrirModal(`<h3>🗑️ ¿Eliminar este vendedor?</h3>
    <div class="desc">Sus ventas conservan su nombre en el historial.</div>
    <div class="acciones"><button class="btn sec" onclick="cerrarModal()">No, volver</button>
    <button class="btn rojo" onclick="datos.vendedores=datos.vendedores.filter(x=>x.id!=='${id}');guardar();cerrarModal();pintarTodo()">Sí, eliminar</button></div>`);
}

/* ===== Tour guiado 🧭 con Buri 🐒: enseña sin tocar datos =====
   Botón fijo siempre visible para repetirlo cuando quieran.
   Navega vistas y resalta elementos reales; no crea ventas ni guarda nada. */
const TOUR_CLAVE="factura-tour-visto";
let tour={activo:false,pasos:[],i:0,token:0};
function pasosTour(){
  const admin=esAdminUI();
  const pasos=[
    {vista:"inicio",sel:null,titulo:"¡Hola! Soy Buri 🐒",
     texto:"Te enseño a usar tu sistema en 1 minuto, paso a paso y sin miedo. No se crea ninguna venta, es solo para que veas."},
    {vista:"inicio",sel:".hero-vender",titulo:"💰 Aquí ves cómo va tu mes",
     texto:"En grande, cuánto has vendido este mes. De un vistazo sabes cómo va el negocio."},
    {vista:"inicio",sel:".btn-vender",titulo:"🛒 Todo empieza aquí",
     texto:"Este botón verde es para vender. Es el que más vas a usar."},
    {vista:"vender",sel:"#listaProductos .producto, #listaProductos",titulo:"👆 Toca lo que vendes",
     texto:"Cada producto es una tarjeta grande. Tócala y se suma solo. Toca otra vez y suma otro. También puedes buscar arriba o escanear el código 📷."},
    {vista:"vender",sel:"#panelCarrito",titulo:"⚡ Venta rápida o COBRAR",
     texto:"Abajo siempre ves el total. Con ⚡ Venta rápida cobras en efectivo en un toque; con COBRAR eliges tarjeta, transferencia o crédito."},
    {vista:"vender",sel:".btn-cobrar",titulo:"💵 Cobrar ya viene listo",
     texto:"Al cobrar, todo ya viene elegido: contado y tu última forma de pago. Normalmente solo tocas REALIZAR VENTA y ya."},
    {vista:"vender",sel:"#sec-vender .pasos",titulo:"🧾 Ticket y factura en 1 toque",
     texto:"Al cobrar sale el ticket con su código QR. Ahí mismo tocas FACTURAR y la factura a público en general sale en un toque. Si el cliente pide datos, eliges su RFC."},
    {vista:"ventas",sel:"#filtrosVenta",titulo:"🧾 Tus ventas, sin revoltijo",
     texto:"Aquí están todas tus ventas. Con estos botones ves las de hoy, las pagadas, las de crédito o las que faltan por facturar."},
    {vista:"facturas",sel:"#filtrosFactura",titulo:"📄 Tus facturas",
     texto:"Todas tus facturas en un solo lugar, para descargarlas o mandarlas por WhatsApp y correo."},
    {vista:"catalogos",sel:"#chipsCatalogo",admin:true,titulo:"📦 Tu catálogo",
     texto:"Aquí das de alta productos, clientes y sucursales. Una vez dados de alta, vender es solo tocar tarjetas."},
    {vista:"caja",sel:"#contenidoCaja",titulo:"💵 Tu caja y tu corte",
     texto:"Abres con tu fondo, anotas gastos y retiros, y al final el corte te dice cuánto debe haber. Sin cuentas a mano."},
    {vista:"reportes",sel:"#contenidoReportes",titulo:"📊 Cómo va el negocio",
     texto:"Lo más vendido, ventas por sucursal y por vendedor, y exportar a Excel cuando lo necesites."},
    {vista:"inicio",sel:"header .solo-admin",admin:true,titulo:"⚙️ Ajustes y usuarios",
     texto:"En el engrane están los datos de tu negocio, el timbrado y los usuarios: puedes crear cajeros que solo venden y cobran."},
    {vista:"inicio",sel:".btn-vender",titulo:"🎉 ¡Ya sabes usarlo!",
     texto:"Vender en 3 toques y facturar en 1. Y si un día quieres repasar, el botón 🧭 Tour siempre está ahí para enseñarte otra vez."}
  ];
  return pasos.filter(p=>admin||!p.admin);
}
function tourMarcarVisto(){try{localStorage.setItem(TOUR_CLAVE,"1");}catch(e){}}
function ofrecerTourSiNuevo(){
  if(backend.bloqueado||tour.activo)return;
  try{if(localStorage.getItem(TOUR_CLAVE))return;}catch(e){return;}
  if(document.getElementById("fondoModal").classList.contains("abierto"))return;
  const el=document.getElementById("tourOferta");
  if(!el||!el.hidden)return;
  el.innerHTML=`<div class="tour-cabeza"><div class="tour-mono" aria-hidden="true">🐒</div>
    <div><h3>¿Te enseño a usarlo en 1 minuto?</h3>
    <p>Soy Buri y te guío paso a paso, sin crear ventas ni tocar tus datos.</p></div></div>
    <div class="tour-botones">
      <button class="btn sec" onclick="tourAhoraNo()">Ahora no</button>
      <button class="btn verde" onclick="iniciarTour()">🧭 Empezar el tour</button>
    </div>`;
  el.hidden=false;
}
function tourAhoraNo(){
  tourMarcarVisto();
  const el=document.getElementById("tourOferta");if(el)el.hidden=true;
}
function iniciarTour(){
  if(backend.bloqueado)return;
  tourMarcarVisto();
  const oferta=document.getElementById("tourOferta");if(oferta)oferta.hidden=true;
  cerrarModal();
  tour={activo:true,pasos:pasosTour(),i:0,token:tour.token+1};
  document.body.classList.add("tour-activo");
  document.getElementById("tourCapa").hidden=false;
  pintarPasoTour(0);
}
function tourSiguiente(){
  if(tour.i>=tour.pasos.length-1){terminarTour(true);return;}
  pintarPasoTour(tour.i+1);
}
function tourAnterior(){if(tour.i>0)pintarPasoTour(tour.i-1);}
function terminarTour(aVender){
  tour.activo=false;tour.token++;
  document.body.classList.remove("tour-activo");
  const capa=document.getElementById("tourCapa");
  capa.hidden=true;capa.innerHTML="";
  ir(aVender?"vender":"inicio");
}
function pintarPasoTour(i){
  if(!tour.activo)return;
  tour.i=i;
  const paso=tour.pasos[i],token=++tour.token;
  if(vista!==paso.vista)ir(paso.vista);
  const ultimo=i===tour.pasos.length-1;
  document.getElementById("tourCapa").innerHTML=`
    <div class="tour-velo"></div>
    <div class="tour-foco" id="tourFoco" hidden></div>
    <div class="tour-flecha" id="tourFlecha" hidden aria-hidden="true">👇</div>
    <div class="tour-tarjeta ${paso.sel?"abajo":"centro"}" id="tourTarjeta" role="dialog"
      aria-label="Tour guiado, paso ${i+1} de ${tour.pasos.length}">
      <button type="button" class="tour-tache" aria-label="Saltar el tour"
        onclick="terminarTour(false)">✕</button>
      <div class="tour-cabeza"><div class="tour-mono" aria-hidden="true">🐒</div>
        <div><h3>${paso.titulo}</h3><p>${paso.texto}</p></div></div>
      <div class="tour-puntos" aria-hidden="true">${tour.pasos.map((_,j)=>
        `<i class="${j===i?"on":""}"></i>`).join("")}</div>
      <div class="tour-botones">
        ${i>0?`<button class="btn sec" onclick="tourAnterior()">← Atrás</button>`:""}
        <button class="btn verde" onclick="tourSiguiente()">${ultimo?"🛒 Empezar a vender":"Siguiente →"}</button>
      </div>
      ${ultimo?"":`<button type="button" class="tour-saltar" onclick="terminarTour(false)">Saltar tour</button>`}
    </div>`;
  if(!paso.sel)return;
  setTimeout(()=>{
    if(!tour.activo||token!==tour.token)return;
    const el=document.querySelector(paso.sel);
    if(!el||!el.offsetParent&&el.getClientRects().length===0){
      /* Ese elemento no existe en esta vista o rol: se salta con elegancia. */
      if(i<tour.pasos.length-1)pintarPasoTour(i+1);else terminarTour(false);
      return;
    }
    el.scrollIntoView({block:"center",behavior:movimientoReducido()?"auto":"smooth"});
    setTimeout(()=>{if(tour.activo&&token===tour.token)posicionarTour(el);},
      movimientoReducido()?30:380);
  },60);
}
function posicionarTour(el){
  const foco=document.getElementById("tourFoco"),
        flecha=document.getElementById("tourFlecha"),
        tarjeta=document.getElementById("tourTarjeta");
  if(!foco||!tarjeta)return;
  const r=el.getBoundingClientRect(),pad=8;
  foco.hidden=false;
  foco.style.left=Math.max(4,r.left-pad)+"px";
  foco.style.top=Math.max(4,r.top-pad)+"px";
  foco.style.width=Math.min(window.innerWidth-8,r.width+pad*2)+"px";
  foco.style.height=(r.height+pad*2)+"px";
  flecha.hidden=r.top<70;
  flecha.style.left=(r.left+r.width/2)+"px";
  flecha.style.top=Math.max(2,r.top-58)+"px";
  tarjeta.classList.remove("arriba","abajo","centro");
  tarjeta.classList.add(r.bottom>window.innerHeight*0.55?"arriba":"abajo");
}
window.addEventListener("resize",()=>{
  if(!tour.activo)return;
  const paso=tour.pasos[tour.i];
  if(paso&&paso.sel){const el=document.querySelector(paso.sel);if(el)posicionarTour(el);}
});

if("serviceWorker" in navigator&&location.protocol==="https:"){
  /* Si llega una versión nueva del service worker, recargar una sola vez
     para que la corrección se aplique de inmediato (sin bucles). */
  let yaRecargo=false;
  navigator.serviceWorker.addEventListener("controllerchange",()=>{
    const ultima=+sessionStorage.getItem("sw-recarga")||0;
    if(yaRecargo||Date.now()-ultima<15000)return;
    yaRecargo=true;sessionStorage.setItem("sw-recarga",String(Date.now()));
    location.reload();
  });
  navigator.serviceWorker.register("sw.js",{updateViaCache:"none"})
    .then(reg=>reg.update()).catch(()=>{});
}

/* La app nace bloqueada (body.bloqueado): no se pinta ningún dato del
   negocio hasta confirmar sesión válida o demo sin servidor. */
bloquearApp("login");
iniciarBackend();
</script>
</body>
</html>
