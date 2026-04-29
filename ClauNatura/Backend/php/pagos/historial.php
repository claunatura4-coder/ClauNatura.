<?php
// php/pagos/historial.php — I-09: Historial de pagos
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol(['VENDEDOR','ADMIN']);
$base=base_url();
$pdo=conectar();
$pagos=$pdo->query("SELECT p.*,v.total AS total_venta,c.nombre_cliente FROM pago p JOIN venta v ON v.id_venta=p.id_venta JOIN cliente c ON c.id_cliente=v.id_cliente ORDER BY p.fecha_pago DESC")->fetchAll();
$resumen=$pdo->query("SELECT c.nombre_cliente,COUNT(DISTINCT v.id_venta) AS compras,SUM(p.monto_pago) AS total_pagado,MAX(p.fecha_pago) AS ultimo FROM pago p JOIN venta v ON v.id_venta=p.id_venta JOIN cliente c ON c.id_cliente=v.id_cliente GROUP BY c.id_cliente ORDER BY total_pagado DESC")->fetchAll();
$msg=$_SESSION['msg_pago']??''; unset($_SESSION['msg_pago']);
?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Historial Pagos — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
</head><body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar">
    <h1>💳 Historial de Pagos</h1>
    <div class="topbar-right"><a href="registrar.php" class="btn btn-exito btn-sm">+ Registrar Pago</a></div>
  </div>
  <div class="main-body">
    <?php if($msg):?><div class="alerta alerta-exito"><?=htmlspecialchars($msg)?></div><?php endif;?>
    <div class="grid-metricas">
      <div class="metrica"><div class="metrica-label">Total Pagos</div><div class="metrica-valor"><?=count($pagos)?></div></div>
      <div class="metrica"><div class="metrica-label">Total Cobrado</div><div class="metrica-valor">$<?=number_format(array_sum(array_column($pagos,'monto_pago')),2)?></div></div>
    </div>
    <div style="display:grid;grid-template-columns:1.5fr 1fr;gap:1.2rem;align-items:start">
      <div class="card">
        <div class="card-header"><h2>Pagos recientes</h2></div>
        <div class="tabla-contenedor">
          <table class="tabla">
            <thead><tr><th>Cliente</th><th>Venta</th><th>Monto</th><th>Fecha</th><th>Estado</th></tr></thead>
            <tbody>
            <?php if(empty($pagos)):?>
            <tr><td colspan="5" style="text-align:center;padding:2rem;color:var(--gris-txt)">No hay pagos registrados</td></tr>
            <?php else: foreach(array_slice($pagos,0,20) as $p):?>
            <tr>
              <td><?=htmlspecialchars($p['nombre_cliente'])?></td>
              <td>V-<?=str_pad($p['id_venta'],6,'0',STR_PAD_LEFT)?></td>
              <td><strong>$<?=number_format($p['monto_pago'],2)?></strong></td>
              <td><?=date('d/m/Y H:i',strtotime($p['fecha_pago']))?></td>
              <td><span class="badge badge-pagado">✓ Pagado</span></td>
            </tr>
            <?php endforeach; endif;?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><h2>Resumen por cliente</h2></div>
        <div class="tabla-contenedor">
          <table class="tabla">
            <thead><tr><th>Cliente</th><th>Compras</th><th>Total</th><th>Último pago</th></tr></thead>
            <tbody>
            <?php foreach($resumen as $r):?>
            <tr>
              <td><?=htmlspecialchars($r['nombre_cliente'])?></td>
              <td><?=$r['compras']?></td>
              <td><strong>$<?=number_format($r['total_pagado'],2)?></strong></td>
              <td><?=date('d/m/Y',strtotime($r['ultimo']))?></td>
            </tr>
            <?php endforeach;?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  <footer class="footer-sistema">Claunatura &mdash; 2026</footer>
</div></div>
</body></html>
