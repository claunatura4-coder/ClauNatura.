<?php
if(session_status()===PHP_SESSION_NONE) session_start();
$rol=$_SESSION['rol']??'';
$base=base_url();
$uri=$_SERVER['REQUEST_URI'];
$nav=[];

if($rol==='ADMIN'||$rol==='VENDEDOR'){
  $nav[]=['sec'=>'Ventas','items'=>[
    ['ico'=>'🏠','label'=>'Inicio',          'url'=>$base.'php/menu.php'],
    ['ico'=>'🛒','label'=>'Nueva Venta',     'url'=>$base.'php/ventas/registrar.php'],
    ['ico'=>'💰','label'=>'Saldos Clientes', 'url'=>$base.'php/pagos/saldos.php'],
    ['ico'=>'💳','label'=>'Pagos',           'url'=>$base.'php/pagos/registrar.php'],
    ['ico'=>'🧾','label'=>'Comprobantes',    'url'=>$base.'php/ventas/comprobantes.php'],
  ]];
}
if($rol==='ADMIN'||$rol==='INVENTARIO'){
  $nav[]=['sec'=>'Inventario y Compras','items'=>[
    ['ico'=>'📦','label'=>'Inventario',      'url'=>$base.'php/inventario/panel.php'],
    ['ico'=>'⚠️', 'label'=>'Reposición',     'url'=>$base.'php/inventario/reposicion.php'],
    ['ico'=>'🚚','label'=>'Proveedores',     'url'=>$base.'php/compras/proveedores.php'],
    ['ico'=>'📋','label'=>'Órdenes',         'url'=>$base.'php/compras/ordenes.php'],
  ]];
}
if($rol==='ADMIN'){
  $nav[]=['sec'=>'Reportes','items'=>[
    ['ico'=>'📈','label'=>'Ventas',          'url'=>$base.'php/reportes/ventas.php'],
    ['ico'=>'💰','label'=>'Ganancias',       'url'=>$base.'php/reportes/ganancias.php'],
    ['ico'=>'⭐','label'=>'Top Productos',   'url'=>$base.'php/reportes/productos.php'],
    ['ico'=>'📊','label'=>'Por Periodo',     'url'=>$base.'php/reportes/periodos.php'],
  ]];
  $nav[]=['sec'=>'Administración','items'=>[
    ['ico'=>'👥','label'=>'Clientes',        'url'=>$base.'php/clientes/lista.php'],
    ['ico'=>'👤','label'=>'Usuarios',        'url'=>$base.'php/admin/usuarios.php'],
    ['ico'=>'🏷','label'=>'Categorías',      'url'=>$base.'php/admin/categorias.php'],
  ]];
}
if($rol==='INVENTARIO'){
  array_unshift($nav[0]['items'],['ico'=>'🏠','label'=>'Inicio','url'=>$base.'php/menu.php']);
}
?>
<aside class="sidebar">
  <div class="sidebar-logo">
    <span class="ico">🌿</span>
    <span class="txt">Claunatura</span>
  </div>
  <div class="sidebar-rol"><?=nombreRol()?></div>
  <nav>
    <?php foreach($nav as $grupo):?>
    <?php if($rol==='ADMIN'):?>
    <div style="padding:.5rem 1.1rem .2rem;font-size:.62rem;font-weight:700;color:rgba(255,255,255,.32);text-transform:uppercase;letter-spacing:.08em"><?=$grupo['sec']?></div>
    <?php endif;?>
    <?php foreach($grupo['items'] as $item):
      $activo=strpos($uri,$item['url'])!==false?'activo':'';
    ?>
    <a href="<?=htmlspecialchars($item['url'])?>" class="<?=$activo?>">
      <span class="nav-ico"><?=$item['ico']?></span>
      <?=htmlspecialchars($item['label'])?>
    </a>
    <?php endforeach;?>
    <?php endforeach;?>
  </nav>
  <div class="sidebar-footer">
    <a href="<?=$base?>php/logout.php">⏻ Cerrar sesión</a>
  </div>
</aside>
