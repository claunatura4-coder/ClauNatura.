<?php
// php/pagos/registrar.php — I-08: Registrar Pago
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol(['VENDEDOR','ADMIN']);
$base=base_url();
$pdo=conectar();
$errores=[];
$ventaData=null;
$idVentaGet=intval($_GET['id_venta']??0);

if($_SERVER['REQUEST_METHOD']==='POST'){
  $idVenta=intval($_POST['id_venta']??0);
  $monto=floatval($_POST['monto_pago']??0);
  if(!$idVenta){ $errores[]='Selecciona una venta.'; }
  if($monto<=0){ $errores[]='El monto debe ser mayor a 0.'; }
  if(empty($errores)){
    // Calcular saldo
    $stV=$pdo->prepare("SELECT v.*,c.nombre_cliente,COALESCE(SUM(p.monto_pago),0) AS pagado FROM venta v JOIN cliente c ON c.id_cliente=v.id_cliente LEFT JOIN pago p ON p.id_venta=v.id_venta WHERE v.id_venta=:id GROUP BY v.id_venta");
    $stV->execute([':id'=>$idVenta]);
    $vd=$stV->fetch();
    if(!$vd){ $errores[]='Venta no encontrada.'; }
    else{
      $saldo=round($vd['total']-$vd['pagado'],2);
      if($saldo<=0){ $errores[]='Esta venta ya está liquidada.'; }
      elseif($monto>$saldo){ $errores[]="El monto excede el saldo pendiente (\$$saldo)."; }
      else{
        $pdo->prepare("INSERT INTO pago(id_venta,monto_pago,estado_pago) VALUES(:v,:m,'PAGADO')")->execute([':v'=>$idVenta,':m'=>$monto]);
        $nuevoSaldo=round($saldo-$monto,2);
        if($nuevoSaldo<=0){ $pdo->prepare("UPDATE venta SET estado_venta='COMPLETADA' WHERE id_venta=:id")->execute([':id'=>$idVenta]); }
        $_SESSION['msg_pago']="Pago de $".number_format($monto,2)." registrado. Saldo restante: $".number_format($nuevoSaldo,2);
        header("Location: historial.php");exit;
      }
    }
  }
}

// Cargar venta si viene por GET
if($idVentaGet){
  $stV=$pdo->prepare("SELECT v.*,c.nombre_cliente,COALESCE(SUM(p.monto_pago),0) AS pagado FROM venta v JOIN cliente c ON c.id_cliente=v.id_cliente LEFT JOIN pago p ON p.id_venta=v.id_venta WHERE v.id_venta=:id AND v.estado_venta='COMPLETADA' GROUP BY v.id_venta");
  $stV->execute([':id'=>$idVentaGet]);
  $ventaData=$stV->fetch();
}
$ventas=$pdo->query("SELECT v.*,c.nombre_cliente,COALESCE(SUM(p.monto_pago),0) AS pagado FROM venta v JOIN cliente c ON c.id_cliente=v.id_cliente LEFT JOIN pago p ON p.id_venta=v.id_venta WHERE v.estado_venta='COMPLETADA' GROUP BY v.id_venta HAVING (v.total-pagado)>0 ORDER BY v.fecha_venta DESC")->fetchAll();
?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Registrar Pago — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
</head><body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar"><h1>💳 Registrar Pago</h1></div>
  <div class="main-body">
    <?php if($errores):?><div class="alerta alerta-error"><?=implode('<br>',$errores)?></div><?php endif;?>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.2rem;align-items:start">
      <div class="card">
        <div class="card-header"><h2>Seleccionar venta</h2></div>
        <div class="card-body">
          <form method="POST" id="fPago">
            <div class="form-grupo">
              <label>Venta con saldo pendiente</label>
              <select class="form-control" id="selVenta" name="id_venta" onchange="cargarSaldo()" required>
                <option value="">— Selecciona una venta —</option>
                <?php foreach($ventas as $vn): $s=round($vn['total']-$vn['pagado'],2);?>
                <option value="<?=$vn['id_venta']?>"
                        data-total="<?=$vn['total']?>"
                        data-pagado="<?=$vn['pagado']?>"
                        data-saldo="<?=$s?>"
                        data-cliente="<?=htmlspecialchars($vn['nombre_cliente'])?>"
                        <?=$vn['id_venta']==$idVentaGet?'selected':''?>>
                  V-<?=str_pad($vn['id_venta'],6,'0',STR_PAD_LEFT)?> — <?=htmlspecialchars($vn['nombre_cliente'])?> — Saldo: $<?=number_format($s,2)?>
                </option>
                <?php endforeach;?>
              </select>
            </div>
            <div id="infoPago" style="display:none">
              <div class="grid-metricas" style="grid-template-columns:1fr 1fr 1fr;margin-bottom:1rem">
                <div class="metrica"><div class="metrica-label">Total Venta</div><div class="metrica-valor" id="mTotal">$0.00</div></div>
                <div class="metrica"><div class="metrica-label">Ya pagado</div><div class="metrica-valor" id="mPagado">$0.00</div></div>
                <div class="metrica"><div class="metrica-label">Saldo pendiente</div><div class="metrica-valor" id="mSaldo" style="color:var(--rojo)">$0.00</div></div>
              </div>
              <div class="form-grupo">
                <label>Monto a pagar *</label>
                <input class="form-control" type="number" name="monto_pago" id="inpMonto" step="0.01" min="0.01" placeholder="0.00" required>
                <span class="form-hint">No puede exceder el saldo pendiente</span>
              </div>
              <div style="display:flex;gap:.7rem;justify-content:flex-end">
                <a href="historial.php" class="btn btn-secundario">Cancelar</a>
                <button type="submit" class="btn btn-exito">✅ Confirmar Pago</button>
              </div>
            </div>
          </form>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><h2>💡 Instrucciones</h2></div>
        <div class="card-body">
          <div class="alerta alerta-info" style="margin-bottom:.8rem">Selecciona la venta, verifica el saldo e ingresa el monto a pagar.</div>
          <p style="font-size:.85rem;color:var(--gris-txt);line-height:1.7">
            ✅ El sistema calcula el saldo pendiente automáticamente.<br>
            ✅ Puedes registrar pagos parciales o totales.<br>
            ✅ Cuando el saldo llega a $0.00, la venta queda como liquidada.<br>
            ✅ El historial de pagos queda registrado para auditoría.
          </p>
        </div>
      </div>
    </div>
  </div>
  <footer class="footer-sistema">Claunatura &mdash; 2026</footer>
</div></div>
<script>
function cargarSaldo(){
  const op=document.getElementById('selVenta').selectedOptions[0];
  const info=document.getElementById('infoPago');
  if(!op||!op.value){info.style.display='none';return;}
  info.style.display='block';
  document.getElementById('mTotal').textContent='$'+parseFloat(op.dataset.total).toFixed(2);
  document.getElementById('mPagado').textContent='$'+parseFloat(op.dataset.pagado).toFixed(2);
  const saldo=parseFloat(op.dataset.saldo);
  document.getElementById('mSaldo').textContent='$'+saldo.toFixed(2);
  const inp=document.getElementById('inpMonto');
  inp.max=saldo; inp.value=saldo.toFixed(2);
}
window.addEventListener('DOMContentLoaded',()=>{
  const sel=document.getElementById('selVenta');
  if(sel.value) cargarSaldo();
});
</script>
</body></html>
