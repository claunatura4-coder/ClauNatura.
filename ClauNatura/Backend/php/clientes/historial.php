<?php
// php/clientes/historial.php — I-12: Historial de compras del cliente
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol('ADMIN');
$base=base_url();
$pdo=conectar();
$id=intval($_GET['id']??0);
if(!$id){header('Location: lista.php');exit;}
$stC=$pdo->prepare("SELECT * FROM cliente WHERE id_cliente=:id");
$stC->execute([':id'=>$id]);
$c=$stC->fetch();
if(!$c){header('Location: lista.php');exit;}
$ventas=$pdo->prepare("SELECT v.*,GROUP_CONCAT(p.nombre_producto,' x',dv.cantidad SEPARATOR ', ') AS productos, COALESCE(SUM(pg.monto_pago),0) AS pagado FROM venta v LEFT JOIN detalle_venta dv ON dv.id_venta=v.id_venta LEFT JOIN producto p ON p.id_producto=dv.id_producto LEFT JOIN pago pg ON pg.id_venta=v.id_venta WHERE v.id_cliente=:id GROUP BY v.id_venta ORDER BY v.fecha_venta DESC");
$ventas->execute([':id'=>$id]);
$vs=$ventas->fetchAll();
?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Historial — <?=htmlspecialchars($c['nombre_cliente'])?></title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
</head><body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar">
    <h1>📋 Historial de <?=htmlspecialchars($c['nombre_cliente'])?></h1>
    <div class="topbar-right"><a href="lista.php" class="btn btn-secundario btn-sm">← Volver</a></div>
  </div>
  <div class="main-body">
    <div class="grid-metricas">
      <div class="metrica"><div class="metrica-label">Total Compras</div><div class="metrica-valor"><?=count($vs)?></div></div>
      <div class="metrica"><div class="metrica-label">Total Gastado</div><div class="metrica-valor">$<?=number_format(array_sum(array_column($vs,'total')),2)?></div></div>
      <div class="metrica"><div class="metrica-label">Total Pagado</div><div class="metrica-valor">$<?=number_format(array_sum(array_column($vs,'pagado')),2)?></div></div>
    </div>
    <div class="card">
      <div class="card-header"><h2>Ventas registradas</h2></div>
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>#Venta</th><th>Fecha</th><th>Productos</th><th>Total</th><th>Pagado</th><th>Saldo</th><th>Estado</th></tr></thead>
          <tbody>
          <?php if(empty($vs)):?>
          <tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--gris-txt)">Este cliente no tiene ventas registradas</td></tr>
          <?php else: foreach($vs as $v): $saldo=floatval($v['total'])-floatval($v['pagado']);?>
          <tr>
            <td><strong>V-<?=str_pad($v['id_venta'],4,'0',STR_PAD_LEFT)?></strong></td>
            <td><?=date('d/m/Y H:i',strtotime($v['fecha_venta']))?></td>
            <td style="max-width:220px;font-size:.82rem"><?=htmlspecialchars($v['productos']??'—')?></td>
            <td>$<?=number_format($v['total'],2)?></td>
            <td>$<?=number_format($v['pagado'],2)?></td>
            <td><?=$saldo>0?"<span style='color:var(--rojo)'>$".number_format($saldo,2)."</span>":"<span style='color:var(--verde)'>$0.00</span>"?></td>
            <td><span class="badge badge-<?=strtolower($v['estado_venta'])?>"><?=$v['estado_venta']?></span></td>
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
