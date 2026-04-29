<?php
// php/ventas/comprobantes.php — I-07: Historial de comprobantes
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol(['VENDEDOR','ADMIN']);
$base=base_url();
$pdo=conectar();
$ventas=$pdo->query("SELECT v.*,c.nombre_cliente,co.id_comprobante,COALESCE(SUM(p.monto_pago),0) AS pagado FROM venta v JOIN cliente c ON c.id_cliente=v.id_cliente LEFT JOIN comprobante co ON co.id_venta=v.id_venta LEFT JOIN pago p ON p.id_venta=v.id_venta GROUP BY v.id_venta ORDER BY v.fecha_venta DESC")->fetchAll();
?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Comprobantes — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
</head><body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar">
    <h1>🧾 Historial de Comprobantes</h1>
    <div class="topbar-right"><a href="registrar.php" class="btn btn-exito btn-sm">+ Nueva Venta</a></div>
  </div>
  <div class="main-body">
    <?php
    $msgErr=$_SESSION['msg_error']??''; unset($_SESSION['msg_error']);
    $msg=$_SESSION['msg']??''; unset($_SESSION['msg']);
    if($msg):?><div class="alerta alerta-exito"><?=htmlspecialchars($msg)?></div><?php endif;?>
    <?php if($msgErr):?><div class="alerta alerta-error"><?=htmlspecialchars($msgErr)?></div><?php endif;?>
    <div class="card">
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>#Venta</th><th>Fecha</th><th>Cliente</th><th>Total</th><th>Pagado</th><th>Saldo</th><th>Estado</th><th>Acciones</th></tr></thead>
          <tbody>
          <?php if(empty($ventas)):?>
          <tr><td colspan="8" style="text-align:center;padding:2rem;color:var(--gris-txt)">No hay ventas registradas</td></tr>
          <?php else: foreach($ventas as $v): $saldo=round($v['total']-$v['pagado'],2);?>
          <tr>
            <td><strong>V-<?=str_pad($v['id_venta'],6,'0',STR_PAD_LEFT)?></strong></td>
            <td><?=date('d/m/Y H:i',strtotime($v['fecha_venta']))?></td>
            <td><?=htmlspecialchars($v['nombre_cliente'])?></td>
            <td>$<?=number_format($v['total'],2)?></td>
            <td>$<?=number_format($v['pagado'],2)?></td>
            <td><?=$saldo>0?"<span style='color:var(--rojo);font-weight:700'>$".number_format($saldo,2)."</span>":"<span style='color:var(--verde)'>$0.00</span>"?></td>
            <td><span class="badge badge-<?=strtolower($v['estado_venta'])?>"><?=$v['estado_venta']?></span></td>
            <td style="white-space:nowrap">
              <a href="comprobante.php?id=<?=$v['id_venta']?>" class="btn btn-outline btn-sm">🧾 Ver</a>
              <?php if($saldo>0 && $v['estado_venta']==='COMPLETADA'):?>
              <a href="<?=$base?>php/pagos/registrar.php?id_venta=<?=$v['id_venta']?>" class="btn btn-primario btn-sm">💳 Pagar</a>
              <?php endif;?>
              <?php if($v['estado_venta']==='COMPLETADA' && floatval($v['pagado'])===0.0):?>
              <a href="cancelar.php?id=<?=$v['id_venta']?>" class="btn btn-peligro btn-sm"
                 onclick="return confirm('¿Cancelar venta? El stock será revertido.')">✕</a>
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
