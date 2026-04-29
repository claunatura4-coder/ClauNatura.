<?php
// php/reportes/periodos.php — I-26: Análisis de ventas por periodo
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol('ADMIN');
$base=base_url();
$pdo=conectar();
$gran=$_GET['gran']??'mes';
$desde=$_GET['desde']??date('Y-01-01');
$hasta=$_GET['hasta']??date('Y-m-d');
$fmt=$gran==='semana'?'%Y-%u':'%Y-%m';
$lbl=$gran==='semana'?'Semana':'Mes';
$st=$pdo->prepare("SELECT DATE_FORMAT(fecha_venta,'$fmt') AS periodo,COUNT(*) AS num_ventas,SUM(total) AS total_ventas FROM venta WHERE DATE(fecha_venta) BETWEEN :d AND :h AND estado_venta='COMPLETADA' GROUP BY periodo ORDER BY periodo ASC");
$st->execute([':d'=>$desde,':h'=>$hasta]);
$datos=$st->fetchAll();
$maxVal=$datos?max(array_column($datos,'total_ventas')):1;
?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Análisis por Periodo — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
<style>
.grafica-linea{display:flex;align-items:flex-end;gap:8px;height:180px;padding:.5rem 0;border-bottom:2px solid var(--gris-md)}
.barra-col{display:flex;flex-direction:column;align-items:center;flex:1;min-width:0}
.barra-fill{background:var(--azul-medio);border-radius:4px 4px 0 0;width:80%;transition:.3s;min-height:4px}
.barra-label{font-size:.65rem;color:var(--gris-txt);margin-top:.3rem;text-align:center;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:100%}
</style>
</head><body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar"><h1>📊 Ventas por Periodo</h1></div>
  <div class="main-body">
    <form method="GET" class="card" style="padding:1rem 1.4rem;margin-bottom:1.2rem">
      <div style="display:flex;gap:1rem;align-items:flex-end;flex-wrap:wrap">
        <div class="form-grupo" style="margin:0">
          <label>Granularidad</label>
          <select class="form-control" name="gran">
            <option value="mes" <?=$gran==='mes'?'selected':''?>>Por Mes</option>
            <option value="semana" <?=$gran==='semana'?'selected':''?>>Por Semana</option>
          </select>
        </div>
        <div class="form-grupo" style="margin:0"><label>Desde</label><input class="form-control" type="date" name="desde" value="<?=htmlspecialchars($desde)?>"></div>
        <div class="form-grupo" style="margin:0"><label>Hasta</label><input class="form-control" type="date" name="hasta" value="<?=htmlspecialchars($hasta)?>"></div>
        <button type="submit" class="btn btn-primario">🔍 Ver</button>
      </div>
    </form>
    <?php if(empty($datos)):?>
    <div class="alerta alerta-info">No hay ventas en ese periodo.</div>
    <?php else:?>
    <div class="card" style="padding:1.4rem;margin-bottom:1.2rem">
      <h2 style="margin-bottom:1rem;color:var(--azul-oscuro)">Evolución de ventas (<?=$lbl?>)</h2>
      <div class="grafica-linea">
        <?php foreach($datos as $d): $h=round($d['total_ventas']/$maxVal*160);?>
        <div class="barra-col">
          <div style="font-size:.62rem;color:var(--gris-txt);margin-bottom:.2rem">$<?=number_format($d['total_ventas'],0)?></div>
          <div class="barra-fill" style="height:<?=$h?>px" title="$<?=number_format($d['total_ventas'],2)?>"></div>
          <div class="barra-label"><?=htmlspecialchars($d['periodo'])?></div>
        </div>
        <?php endforeach;?>
      </div>
    </div>
    <div class="card">
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th><?=$lbl?></th><th>Núm. ventas</th><th>Total facturado</th></tr></thead>
          <tbody>
          <?php foreach($datos as $d):?>
          <tr>
            <td><strong><?=htmlspecialchars($d['periodo'])?></strong></td>
            <td><?=$d['num_ventas']?></td>
            <td><strong>$<?=number_format($d['total_ventas'],2)?></strong></td>
          </tr>
          <?php endforeach;?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif;?>
  </div>
  <footer class="footer-sistema">Claunatura &mdash; 2026</footer>
</div></div>
</body></html>
