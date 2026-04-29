<?php
// php/ventas/comprobante.php — I-06: Comprobante generado
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol(['VENDEDOR','ADMIN']);
$base=base_url();
$pdo=conectar();
$id=intval($_GET['id']??0);
if(!$id){header('Location: registrar.php');exit;}
$v=$pdo->prepare("SELECT v.*,c.nombre_cliente,c.correo,c.telefono,u.nombre_usuario FROM venta v JOIN cliente c ON c.id_cliente=v.id_cliente JOIN usuario u ON u.id_usuario=v.id_usuario WHERE v.id_venta=:id");
$v->execute([':id'=>$id]);
$venta=$v->fetch();
if(!$venta){header('Location: comprobantes.php');exit;}
$det=$pdo->prepare("SELECT dv.*,p.nombre_producto,p.codigo_producto FROM detalle_venta dv JOIN producto p ON p.id_producto=dv.id_producto WHERE dv.id_venta=:id");
$det->execute([':id'=>$id]);
$detalles=$det->fetchAll();
$numComp='V-'.str_pad($id,6,'0',STR_PAD_LEFT);
?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Comprobante <?=$numComp?> — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
<style>
@media print{.no-print{display:none!important}.main-content{margin:0;padding:0}.topbar,.sidebar{display:none}}
.comp-box{max-width:580px;margin:0 auto;background:#fff;border:1px solid var(--gris-md);border-radius:var(--radio-lg);padding:2rem;box-shadow:var(--sombra-sm)}
.comp-header{text-align:center;border-bottom:2px solid var(--azul-oscuro);padding-bottom:1rem;margin-bottom:1.3rem}
.comp-header h2{color:var(--azul-oscuro);font-size:1.1rem}
.comp-header p{color:var(--gris-txt);font-size:.82rem;margin-top:.2rem}
.comp-num{font-size:1.4rem;font-weight:700;color:var(--azul-oscuro)}
.comp-info{display:grid;grid-template-columns:1fr 1fr;gap:.5rem .8rem;margin-bottom:1.3rem;font-size:.85rem}
.comp-info span{color:var(--gris-txt)}
.comp-info strong{color:var(--texto)}
.comp-total{background:var(--azul-oscuro);color:#fff;padding:.9rem 1rem;border-radius:var(--radio);display:flex;justify-content:space-between;align-items:center;font-size:1.1rem;font-weight:700;margin-top:.8rem}
</style>
</head><body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar no-print">
    <h1>🧾 Comprobante de Venta</h1>
    <div class="topbar-right" style="gap:.6rem">
      <a href="registrar.php" class="btn btn-exito btn-sm">+ Nueva Venta</a>
      <a href="<?=$base?>php/pagos/registrar.php?id_venta=<?=$id?>" class="btn btn-primario btn-sm">💳 Registrar Pago</a>
      <button onclick="window.print()" class="btn btn-secundario btn-sm">🖨 Imprimir</button>
      <?php if($venta['estado_venta']==='COMPLETADA'):?>
      <a href="cancelar.php?id=<?=$id?>" class="btn btn-peligro btn-sm"
         onclick="return confirm('¿Cancelar esta venta? El stock será revertido automáticamente.')">
         ✕ Cancelar Venta
      </a>
      <?php endif;?>
    </div>
  </div>
  <div class="main-body">
    <?php
    $msgErr=$_SESSION['msg_error']??''; unset($_SESSION['msg_error']);
    if($msgErr):?><div class="alerta alerta-error"><?=htmlspecialchars($msgErr)?></div><?php endif;?>
    <div class="comp-box">
      <div class="comp-header">
        <div style="font-size:1.8rem">🌿</div>
        <h2>Claunatura</h2>
        <p>Sistema de Gestión de Ventas e Inventario</p>
        <div class="comp-num"><?=$numComp?></div>
        <p style="margin-top:.3rem"><?=date('d/m/Y H:i',strtotime($venta['fecha_venta']))?></p>
      </div>
      <div class="comp-info">
        <div><span>Cliente</span><br><strong><?=htmlspecialchars($venta['nombre_cliente'])?></strong></div>
        <div><span>Correo</span><br><strong><?=htmlspecialchars($venta['correo']??'—')?></strong></div>
        <div><span>Teléfono</span><br><strong><?=htmlspecialchars($venta['telefono']??'—')?></strong></div>
        <div><span>Vendedor</span><br><strong><?=htmlspecialchars($venta['nombre_usuario'])?></strong></div>
      </div>
      <table class="tabla" style="font-size:.85rem">
        <thead><tr><th>Producto</th><th>Cant</th><th>Precio</th><th>Subtotal</th></tr></thead>
        <tbody>
        <?php foreach($detalles as $d):?>
        <tr>
          <td><?=htmlspecialchars($d['nombre_producto'])?><br><small style="color:var(--gris-txt)"><?=htmlspecialchars($d['codigo_producto'])?></small></td>
          <td><?=$d['cantidad']?></td>
          <td>$<?=number_format($d['precio_unitario'],2)?></td>
          <td><strong>$<?=number_format($d['subtotal'],2)?></strong></td>
        </tr>
        <?php endforeach;?>
        </tbody>
      </table>
      <div class="comp-total">
        <span>TOTAL</span>
        <span>$<?=number_format($venta['total'],2)?></span>
      </div>
      <p style="text-align:center;font-size:.75rem;color:var(--gris-txt);margin-top:1.2rem">Gracias por su compra — Instituto Tecnológico de Zacatepec 2026</p>
    </div>
  </div>
  <footer class="footer-sistema no-print">Claunatura &mdash; 2026</footer>
</div></div>
</body></html>
