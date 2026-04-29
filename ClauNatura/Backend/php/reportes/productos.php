<?php
// php/reportes/productos.php — I-25: Análisis de productos más vendidos
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol('ADMIN');
$base=base_url();
$pdo=conectar();
$desde=$_GET['desde']??date('Y-m-01');
$hasta=$_GET['hasta']??date('Y-m-d');
$st=$pdo->prepare("SELECT p.codigo_producto,p.nombre_producto,SUM(dv.cantidad) AS total_vendido,SUM(dv.subtotal) AS ingreso_generado FROM detalle_venta dv JOIN producto p ON p.id_producto=dv.id_producto JOIN venta v ON v.id_venta=dv.id_venta WHERE DATE(v.fecha_venta) BETWEEN :d AND :h AND v.estado_venta='COMPLETADA' GROUP BY dv.id_producto ORDER BY total_vendido DESC LIMIT 10");
$st->execute([':d'=>$desde,':h'=>$hasta]);
$prods=$st->fetchAll();
$maxVend=$prods[0]['total_vendido']??1;
?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Análisis Productos — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
</head><body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar"><h1>⭐ Productos Más Vendidos</h1></div>
  <div class="main-body">
    <form method="GET" class="card" style="padding:1rem 1.4rem;margin-bottom:1.2rem">
      <div style="display:flex;gap:1rem;align-items:flex-end;flex-wrap:wrap">
        <div class="form-grupo" style="margin:0"><label>Desde</label><input class="form-control" type="date" name="desde" value="<?=htmlspecialchars($desde)?>"></div>
        <div class="form-grupo" style="margin:0"><label>Hasta</label><input class="form-control" type="date" name="hasta" value="<?=htmlspecialchars($hasta)?>"></div>
        <button type="submit" class="btn btn-primario">🔍 Filtrar</button>
      </div>
    </form>
    <?php if(empty($prods)):?>
    <div class="alerta alerta-info">No hay ventas registradas en ese periodo.</div>
    <?php else:?>
    <!-- Gráfica de barras simple con CSS -->
    <div class="card" style="padding:1.4rem;margin-bottom:1.2rem">
      <h2 style="margin-bottom:1.2rem;color:var(--azul-oscuro)">Top 10 — Unidades vendidas</h2>
      <?php foreach($prods as $i=>$p): $pct=round($p['total_vendido']/$maxVend*100);?>
      <div style="margin-bottom:.9rem">
        <div style="display:flex;justify-content:space-between;font-size:.82rem;margin-bottom:.25rem">
          <span><?=$i+1?>. <?=htmlspecialchars($p['nombre_producto'])?></span>
          <strong><?=$p['total_vendido']?> uds — $<?=number_format($p['ingreso_generado'],2)?></strong>
        </div>
        <div style="background:var(--gris-md);border-radius:4px;overflow:hidden;height:18px">
          <div style="height:100%;background:var(--azul-medio);width:<?=$pct?>%;border-radius:4px;transition:.3s"></div>
        </div>
      </div>
      <?php endforeach;?>
    </div>
    <div class="card">
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>Pos</th><th>Código</th><th>Producto</th><th>Unidades vendidas</th><th>Ingreso generado</th></tr></thead>
          <tbody>
          <?php foreach($prods as $i=>$p):?>
          <tr>
            <td><strong>#<?=$i+1?></strong></td>
            <td><code><?=htmlspecialchars($p['codigo_producto'])?></code></td>
            <td><?=htmlspecialchars($p['nombre_producto'])?></td>
            <td><strong><?=$p['total_vendido']?></strong></td>
            <td><strong>$<?=number_format($p['ingreso_generado'],2)?></strong></td>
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
