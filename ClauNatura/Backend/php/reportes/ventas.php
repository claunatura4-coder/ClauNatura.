<?php
// php/reportes/ventas.php — I-22: Reporte de ventas
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol('ADMIN');
$base=base_url();
$pdo=conectar();
$desde=$_GET['desde']??date('Y-m-01');
$hasta=$_GET['hasta']??date('Y-m-d');
$ventas=$pdo->prepare("SELECT v.*,c.nombre_cliente FROM venta v JOIN cliente c ON c.id_cliente=v.id_cliente WHERE DATE(v.fecha_venta) BETWEEN :d AND :h AND v.estado_venta='COMPLETADA' ORDER BY v.fecha_venta DESC");
$ventas->execute([':d'=>$desde,':h'=>$hasta]);
$rows=$ventas->fetchAll();
$total=array_sum(array_column($rows,'total'));
?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reporte Ventas — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
</head><body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar">
    <h1>📈 Reporte de Ventas</h1>
    <div class="topbar-right">
      <a href="inventario.php" class="btn btn-secundario btn-sm">📦 Inventario</a>
      <a href="ganancias.php" class="btn btn-secundario btn-sm">💰 Ganancias</a>
      <a href="productos.php" class="btn btn-secundario btn-sm">⭐ Productos</a>
      <a href="periodos.php" class="btn btn-secundario btn-sm">📊 Periodos</a>
    </div>
  </div>
  <div class="main-body">
    <form method="GET" class="card" style="padding:1rem 1.4rem;margin-bottom:1.2rem">
      <div style="display:flex;gap:1rem;align-items:flex-end;flex-wrap:wrap">
        <div class="form-grupo" style="margin:0">
          <label>Desde</label>
          <input class="form-control" type="date" name="desde" value="<?=htmlspecialchars($desde)?>">
        </div>
        <div class="form-grupo" style="margin:0">
          <label>Hasta</label>
          <input class="form-control" type="date" name="hasta" value="<?=htmlspecialchars($hasta)?>">
        </div>
        <button type="submit" class="btn btn-primario">🔍 Filtrar</button>
      </div>
    </form>
    <div class="grid-metricas">
      <div class="metrica"><div class="metrica-label">Ventas en el periodo</div><div class="metrica-valor"><?=count($rows)?></div></div>
      <div class="metrica"><div class="metrica-label">Total facturado</div><div class="metrica-valor">$<?=number_format($total,2)?></div></div>
      <div class="metrica"><div class="metrica-label">Promedio por venta</div><div class="metrica-valor">$<?=count($rows)?number_format($total/count($rows),2):'0.00'?></div></div>
    </div>
    <div class="card">
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>#Venta</th><th>Fecha</th><th>Cliente</th><th>Total</th><th>Estado</th></tr></thead>
          <tbody>
          <?php if(empty($rows)):?>
          <tr><td colspan="5" style="text-align:center;padding:2rem;color:var(--gris-txt)">No hay ventas en ese periodo</td></tr>
          <?php else: foreach($rows as $r):?>
          <tr>
            <td>V-<?=str_pad($r['id_venta'],6,'0',STR_PAD_LEFT)?></td>
            <td><?=date('d/m/Y',strtotime($r['fecha_venta']))?></td>
            <td><?=htmlspecialchars($r['nombre_cliente'])?></td>
            <td><strong>$<?=number_format($r['total'],2)?></strong></td>
            <td><span class="badge badge-completado">Completada</span></td>
          </tr>
          <?php endforeach; endif;?>
          <tr style="background:var(--azul-claro)"><td colspan="3"><strong>TOTAL DEL PERIODO</strong></td><td colspan="2"><strong>$<?=number_format($total,2)?></strong></td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <footer class="footer-sistema">Claunatura &mdash; 2026</footer>
</div></div>
</body></html>
