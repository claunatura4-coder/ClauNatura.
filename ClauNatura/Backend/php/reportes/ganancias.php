<?php
// php/reportes/ganancias.php — I-24
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol('ADMIN');
$base=base_url();
$pdo=conectar();
$desde=$_GET['desde']??date('Y-m-01');
$hasta=$_GET['hasta']??date('Y-m-d');
$ingSt=$pdo->prepare("SELECT COALESCE(SUM(p.monto_pago),0) AS ingresos FROM pago p JOIN venta v ON v.id_venta=p.id_venta WHERE DATE(p.fecha_pago) BETWEEN :d AND :h");
$ingSt->execute([':d'=>$desde,':h'=>$hasta]);
$ingresos=floatval($ingSt->fetchColumn());
$costSt=$pdo->prepare("SELECT COALESCE(SUM(dc.cantidad_compra*dc.costo_unitario),0) AS costos FROM detalle_compra dc JOIN orden_compra oc ON oc.id_orden_compra=dc.id_orden_compra WHERE oc.estado_orden='RECIBIDA' AND DATE(oc.fecha_recepcion) BETWEEN :d AND :h");
$costSt->execute([':d'=>$desde,':h'=>$hasta]);
$costos=floatval($costSt->fetchColumn());
$ganancia=$ingresos-$costos;
?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reporte Ganancias — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
</head><body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar"><h1>💰 Reporte de Ganancias</h1></div>
  <div class="main-body">
    <form method="GET" class="card" style="padding:1rem 1.4rem;margin-bottom:1.2rem">
      <div style="display:flex;gap:1rem;align-items:flex-end;flex-wrap:wrap">
        <div class="form-grupo" style="margin:0"><label>Desde</label><input class="form-control" type="date" name="desde" value="<?=htmlspecialchars($desde)?>"></div>
        <div class="form-grupo" style="margin:0"><label>Hasta</label><input class="form-control" type="date" name="hasta" value="<?=htmlspecialchars($hasta)?>"></div>
        <button type="submit" class="btn btn-primario">🔍 Calcular</button>
      </div>
    </form>
    <div class="grid-metricas" style="grid-template-columns:1fr 1fr 1fr">
      <div class="metrica"><div class="metrica-label">💵 Ingresos cobrados</div><div class="metrica-valor" style="color:var(--verde)">$<?=number_format($ingresos,2)?></div><div class="metrica-sub">Pagos registrados en el periodo</div></div>
      <div class="metrica"><div class="metrica-label">📦 Costos de compra</div><div class="metrica-valor" style="color:var(--rojo)">$<?=number_format($costos,2)?></div><div class="metrica-sub">Órdenes recibidas en el periodo</div></div>
      <div class="metrica"><div class="metrica-label">📈 Ganancia neta</div><div class="metrica-valor" style="color:<?=$ganancia>=0?'var(--verde)':'var(--rojo)'?>">$<?=number_format($ganancia,2)?></div><div class="metrica-sub">Ingresos − Costos</div></div>
    </div>
    <?php if($ingresos>0):?>
    <div class="card" style="padding:1.4rem">
      <div style="background:var(--gris-cl);border-radius:var(--radio);overflow:hidden;height:24px">
        <div style="height:100%;background:var(--verde);width:<?=min(100,round($ganancia/$ingresos*100))?>%"></div>
      </div>
      <p style="text-align:center;margin-top:.6rem;font-size:.85rem;color:var(--gris-txt)">Margen de ganancia: <strong><?=round($ganancia/$ingresos*100,1)?>%</strong></p>
    </div>
    <?php endif;?>
  </div>
  <footer class="footer-sistema">Claunatura &mdash; 2026</footer>
</div></div>
</body></html>
