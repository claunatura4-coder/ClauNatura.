<?php
// php/compras/ordenes.php — I-20: Historial de órdenes de compra
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol(['INVENTARIO','ADMIN']);
$base=base_url();
$pdo=conectar();
$filtro=$_GET['estado']??'';
if($filtro&&in_array($filtro,['PENDIENTE','RECIBIDA','CANCELADA'])){
  $oc=$pdo->prepare("SELECT o.*,p.nombre_proveedor,u.nombre_usuario FROM orden_compra o JOIN proveedor p ON p.id_proveedor=o.id_proveedor JOIN usuario u ON u.id_usuario=o.id_usuario WHERE o.estado_orden=:e ORDER BY o.fecha_orden DESC");
  $oc->execute([':e'=>$filtro]);
}else{
  $oc=$pdo->query("SELECT o.*,p.nombre_proveedor,u.nombre_usuario FROM orden_compra o JOIN proveedor p ON p.id_proveedor=o.id_proveedor JOIN usuario u ON u.id_usuario=o.id_usuario ORDER BY o.fecha_orden DESC");
}
$ordenes=$oc->fetchAll();
$msg=$_SESSION['msg']??''; unset($_SESSION['msg']);
?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Órdenes de Compra — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
</head><body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar">
    <h1>📋 Órdenes de Compra</h1>
    <div class="topbar-right"><a href="crear_orden.php" class="btn btn-exito btn-sm">+ Nueva Orden</a></div>
  </div>
  <div class="main-body">
    <?php if($msg):?><div class="alerta alerta-exito"><?=htmlspecialchars($msg)?></div><?php endif;?>
    <div class="toolbar">
      <div style="display:flex;gap:.5rem">
        <a href="ordenes.php" class="btn btn-sm <?=!$filtro?'btn-primario':'btn-secundario'?>">Todas</a>
        <a href="ordenes.php?estado=PENDIENTE" class="btn btn-sm <?=$filtro==='PENDIENTE'?'btn-primario':'btn-secundario'?>">Pendientes</a>
        <a href="ordenes.php?estado=RECIBIDA" class="btn btn-sm <?=$filtro==='RECIBIDA'?'btn-primario':'btn-secundario'?>">Recibidas</a>
        <a href="ordenes.php?estado=CANCELADA" class="btn btn-sm <?=$filtro==='CANCELADA'?'btn-primario':'btn-secundario'?>">Canceladas</a>
      </div>
    </div>
    <div class="card">
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>#Orden</th><th>Proveedor</th><th>Fecha</th><th>Estado</th><th>Recepción</th><th>Acciones</th></tr></thead>
          <tbody>
          <?php if(empty($ordenes)):?>
          <tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--gris-txt)">No hay órdenes registradas</td></tr>
          <?php else: foreach($ordenes as $o):?>
          <tr>
            <td><strong>OC-<?=str_pad($o['id_orden_compra'],5,'0',STR_PAD_LEFT)?></strong></td>
            <td><?=htmlspecialchars($o['nombre_proveedor'])?></td>
            <td><?=date('d/m/Y',strtotime($o['fecha_orden']))?></td>
            <td><span class="badge badge-<?=strtolower($o['estado_orden'])?>"><?=$o['estado_orden']?></span></td>
            <td><?=$o['fecha_recepcion']?date('d/m/Y',strtotime($o['fecha_recepcion'])):'—'?></td>
            <td style="white-space:nowrap">
              <a href="detalle_orden.php?id=<?=$o['id_orden_compra']?>" class="btn btn-outline btn-sm">🔍 Ver</a>
              <?php if($o['estado_orden']==='PENDIENTE'):?>
              <a href="recepcionar.php?id=<?=$o['id_orden_compra']?>" class="btn btn-exito btn-sm">📥 Recepcionar</a>
              <?php endif;?>
            </td>
          </tr>
          <?php endforeach; endif;?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <footer class="footer-sistema">Claunatura &mdash; 2026</footer>
</div></div>
</body></html>
