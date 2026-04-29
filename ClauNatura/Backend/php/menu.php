<?php
require_once 'includes/auth.php';
requireLogin();
$rol=$_SESSION['rol'];
$nombre=htmlspecialchars($_SESSION['nombre_usuario']);
$nRol=nombreRol(); $cRol=colorRol();
$base=base_url();

$modAdmin=[
  // Clientes y Ventas
  ['ico'=>'👥','titulo'=>'Clientes',        'url'=>$base.'php/clientes/lista.php',        'desc'=>'Registrar y administrar clientes',    'color'=>'#1B4332','grupo'=>'Clientes y Ventas'],
  ['ico'=>'🛒','titulo'=>'Nueva Venta',      'url'=>$base.'php/ventas/registrar.php',      'desc'=>'Registrar venta y comprobante',       'color'=>'#2D6A4F','grupo'=>'Clientes y Ventas'],
  ['ico'=>'💰','titulo'=>'Saldos',           'url'=>$base.'php/pagos/saldos.php',          'desc'=>'Ver deuda de cada cliente',           'color'=>'#2D6A4F','grupo'=>'Clientes y Ventas'],
  ['ico'=>'💳','titulo'=>'Pagos',            'url'=>$base.'php/pagos/registrar.php',       'desc'=>'Registrar cobros',                   'color'=>'#2D6A4F','grupo'=>'Clientes y Ventas'],
  ['ico'=>'🧾','titulo'=>'Comprobantes',     'url'=>$base.'php/ventas/comprobantes.php',   'desc'=>'Historial de ventas',                'color'=>'#2D6A4F','grupo'=>'Clientes y Ventas'],
  // Inventario
  ['ico'=>'📦','titulo'=>'Inventario',       'url'=>$base.'php/inventario/panel.php',      'desc'=>'Consultar y ajustar stock',          'color'=>'#6B4226','grupo'=>'Inventario y Compras'],
  ['ico'=>'⚠️', 'titulo'=>'Reposición',      'url'=>$base.'php/inventario/reposicion.php', 'desc'=>'Alertas y lista de compra',          'color'=>'#6B4226','grupo'=>'Inventario y Compras'],
  ['ico'=>'🚚','titulo'=>'Proveedores',      'url'=>$base.'php/compras/proveedores.php',   'desc'=>'Gestionar proveedores',              'color'=>'#6B4226','grupo'=>'Inventario y Compras'],
  ['ico'=>'📋','titulo'=>'Órdenes Compra',   'url'=>$base.'php/compras/ordenes.php',       'desc'=>'Emitir y recepcionar órdenes',       'color'=>'#6B4226','grupo'=>'Inventario y Compras'],
  // Reportes
  ['ico'=>'📈','titulo'=>'Rpt. Ventas',      'url'=>$base.'php/reportes/ventas.php',       'desc'=>'Ventas por periodo',                 'color'=>'#1B4332','grupo'=>'Reportes y Análisis'],
  ['ico'=>'💰','titulo'=>'Ganancias',        'url'=>$base.'php/reportes/ganancias.php',    'desc'=>'Ingresos vs costos',                'color'=>'#1B4332','grupo'=>'Reportes y Análisis'],
  ['ico'=>'⭐','titulo'=>'Top Productos',    'url'=>$base.'php/reportes/productos.php',    'desc'=>'Productos más vendidos',            'color'=>'#1B4332','grupo'=>'Reportes y Análisis'],
  // Administración
  ['ico'=>'👤','titulo'=>'Usuarios',         'url'=>$base.'php/admin/usuarios.php',        'desc'=>'Gestionar PINs y roles',             'color'=>'#1B4332','grupo'=>'Administración'],
  ['ico'=>'🏷','titulo'=>'Categorías',       'url'=>$base.'php/admin/categorias.php',      'desc'=>'Categorías de productos',            'color'=>'#1B4332','grupo'=>'Administración'],
];
$modVendedor=[
  ['ico'=>'🛒','titulo'=>'Nueva Venta',      'url'=>$base.'php/ventas/registrar.php',      'desc'=>'Registrar venta y comprobante',     'color'=>'#2D6A4F'],
  ['ico'=>'💰','titulo'=>'Saldos Clientes',  'url'=>$base.'php/pagos/saldos.php',          'desc'=>'Ver cuánto debe cada cliente',      'color'=>'#1B4332'],
  ['ico'=>'💳','titulo'=>'Registrar Pago',   'url'=>$base.'php/pagos/registrar.php',       'desc'=>'Cobrar a un cliente',              'color'=>'#2D6A4F'],
  ['ico'=>'🧾','titulo'=>'Comprobantes',     'url'=>$base.'php/ventas/comprobantes.php',   'desc'=>'Historial de comprobantes',        'color'=>'#2D6A4F'],
];
$modInventario=[
  ['ico'=>'📦','titulo'=>'Inventario',       'url'=>$base.'php/inventario/panel.php',      'desc'=>'Consultar y ajustar stock',        'color'=>'#6B4226'],
  ['ico'=>'⚠️', 'titulo'=>'Reposición',      'url'=>$base.'php/inventario/reposicion.php', 'desc'=>'Alertas y lista de compra',        'color'=>'#6B4226'],
  ['ico'=>'🚚','titulo'=>'Proveedores',      'url'=>$base.'php/compras/proveedores.php',   'desc'=>'Registrar y gestionar proveedores','color'=>'#6B4226'],
  ['ico'=>'📋','titulo'=>'Órdenes Compra',   'url'=>$base.'php/compras/ordenes.php',       'desc'=>'Emitir y recepcionar órdenes',     'color'=>'#6B4226'],
];

$ops=$rol==='ADMIN'?$modAdmin:($rol==='VENDEDOR'?$modVendedor:$modInventario);

// Agrupar para admin
$grupos=[];
if($rol==='ADMIN'){
  foreach($ops as $m) $grupos[$m['grupo']][]=$m;
}
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Menú — Claunatura</title>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--v1:#1B4332;--v2:#2D6A4F;--v3:#52B788;--vs:#D8F3DC;--gris:#F4F7F4;--borde:#DDE5DD;--txt:#1A2E1A;--txt2:#5A7A5A}
body{font-family:'Segoe UI',system-ui,sans-serif;background:var(--gris);min-height:100vh;display:flex;flex-direction:column;color:var(--txt)}
.header{background:var(--v1);padding:.85rem clamp(1rem,4vw,2rem);display:flex;align-items:center;justify-content:space-between;gap:.5rem;flex-wrap:wrap;box-shadow:0 2px 12px rgba(0,0,0,.2)}
.header-logo{display:flex;align-items:center;gap:.55rem;color:#fff}
.header-logo .ico{font-size:1.4rem}.header-logo .txt{font-size:clamp(1rem,3.5vw,1.25rem);font-weight:700}
.header-right{display:flex;align-items:center;gap:.7rem;flex-wrap:wrap}
.badge-rol{padding:.28rem .8rem;border-radius:20px;font-size:clamp(.68rem,2.5vw,.78rem);font-weight:700;color:#fff}
.nom-user{font-size:clamp(.78rem,2.5vw,.88rem);color:rgba(255,255,255,.8)}
.btn-salir{padding:.3rem .8rem;border-radius:8px;background:rgba(255,255,255,.12);color:rgba(255,255,255,.8);font-size:clamp(.72rem,2.5vw,.8rem);font-weight:600;border:1px solid rgba(255,255,255,.2);cursor:pointer;text-decoration:none;transition:all .15s}
.btn-salir:hover{background:rgba(255,255,255,.22);color:#fff}
.body{flex:1;max-width:1060px;margin:0 auto;padding:clamp(1.2rem,4vw,2.5rem) clamp(1rem,4vw,1.5rem);width:100%}
.bienvenida{margin-bottom:clamp(1rem,3vw,1.8rem)}
.bienvenida h1{font-size:clamp(1.1rem,4vw,1.5rem);color:var(--v1)}
.bienvenida p{color:var(--txt2);margin-top:.3rem;font-size:clamp(.8rem,3vw,.92rem)}
.grupo{margin-bottom:clamp(1rem,3vw,1.8rem)}
.grupo-titulo{font-size:clamp(.75rem,2.5vw,.82rem);font-weight:700;color:var(--txt2);text-transform:uppercase;letter-spacing:.07em;margin-bottom:.75rem;display:flex;align-items:center;gap:.5rem}
.grupo-titulo::after{content:'';flex:1;height:1px;background:var(--borde)}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(clamp(130px,26vw,180px),1fr));gap:clamp(.6rem,2vw,.9rem)}
.tarjeta{background:#fff;border-radius:clamp(10px,3vw,14px);padding:clamp(.9rem,3vw,1.4rem) clamp(.8rem,3vw,1.1rem);text-align:center;border:2px solid transparent;box-shadow:0 1px 4px rgba(0,0,0,.07);transition:all .18s ease;display:flex;flex-direction:column;align-items:center;gap:.45rem;text-decoration:none;color:inherit;-webkit-tap-highlight-color:transparent}
.tarjeta:hover{transform:translateY(-3px);box-shadow:0 6px 20px rgba(0,0,0,.11);border-color:var(--v3)}
.tarjeta:active{transform:scale(.97)}
.tarjeta .ico{font-size:clamp(1.5rem,4.5vw,2rem)}
.tarjeta .tit{font-size:clamp(.78rem,2.6vw,.9rem);font-weight:700;color:var(--v1)}
.tarjeta .des{font-size:clamp(.65rem,2vw,.75rem);color:var(--txt2);line-height:1.4}
.tarjeta .punto{width:5px;height:5px;border-radius:50%;margin-top:.15rem}
footer{text-align:center;padding:.9rem;font-size:.7rem;color:var(--txt2);border-top:1px solid var(--borde);background:#fff;margin-top:auto}
</style>
</head>
<body>
<header class="header">
  <div class="header-logo"><span class="ico">🌿</span><span class="txt">Claunatura</span></div>
  <div class="header-right">
    <span class="badge-rol" style="background:<?=$cRol?>"><?=$nRol?></span>
    <span class="nom-user"><?=$nombre?></span>
    <a href="<?=$base?>php/logout.php" class="btn-salir">⏻ Salir</a>
  </div>
</header>
<main class="body">
  <div class="bienvenida">
    <h1><?=$nombre?></h1>
    <p>Selecciona el módulo con el que deseas trabajar.</p>
  </div>
  <?php if($rol==='ADMIN'&&!empty($grupos)): foreach($grupos as $titulo=>$items):?>
  <div class="grupo">
    <div class="grupo-titulo"><?=$titulo?></div>
    <div class="grid">
      <?php foreach($items as $m):?>
      <a href="<?=htmlspecialchars($m['url'])?>" class="tarjeta">
        <span class="ico"><?=$m['ico']?></span>
        <span class="tit"><?=htmlspecialchars($m['titulo'])?></span>
        <span class="des"><?=htmlspecialchars($m['desc'])?></span>
        <div class="punto" style="background:<?=$m['color']?>"></div>
      </a>
      <?php endforeach;?>
    </div>
  </div>
  <?php endforeach; else:?>
  <div class="grid">
    <?php foreach($ops as $m):?>
    <a href="<?=htmlspecialchars($m['url'])?>" class="tarjeta">
      <span class="ico"><?=$m['ico']?></span>
      <span class="tit"><?=htmlspecialchars($m['titulo'])?></span>
      <span class="des"><?=htmlspecialchars($m['desc'])?></span>
      <div class="punto" style="background:<?=$m['color']?>"></div>
    </a>
    <?php endforeach;?>
  </div>
  <?php endif;?>
</main>
<footer>Claunatura &mdash; Sistema de Gestión de Ventas e Inventario &mdash; Instituto Tecnológico de Zacatepec &mdash; 2026</footer>
</body>
</html>
