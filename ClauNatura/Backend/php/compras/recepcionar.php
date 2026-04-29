<?php
// php/compras/recepcionar.php — I-21: Registrar recepción de mercancía
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol(['INVENTARIO','ADMIN']);
$base=base_url();
$pdo=conectar();
$id=intval($_GET['id']??0);
if(!$id){header('Location: ordenes.php');exit;}
$st=$pdo->prepare("SELECT o.*,p.nombre_proveedor FROM orden_compra o JOIN proveedor p ON p.id_proveedor=o.id_proveedor WHERE o.id_orden_compra=:id AND o.estado_orden='PENDIENTE'");
$st->execute([':id'=>$id]);
$orden=$st->fetch();
if(!$orden){$_SESSION['msg']='Esa orden no existe o ya fue recepcionada.';header('Location: ordenes.php');exit;}
$det=$pdo->prepare("SELECT dc.*,p.nombre_producto,p.codigo_producto,p.stock AS stock_actual FROM detalle_compra dc JOIN producto p ON p.id_producto=dc.id_producto WHERE dc.id_orden_compra=:id");
$det->execute([':id'=>$id]);
$detalles=$det->fetchAll();

if($_SERVER['REQUEST_METHOD']==='POST'){
  $cantRec=array_map('intval',$_POST['cant_recibida']??[]);
  $ids=array_map('intval',$_POST['id_detalle']??[]);
  $pdo->beginTransaction();
  try{
    foreach($ids as $i=>$did){
      $cant=$cantRec[$i]??0;
      if($cant<0) continue;
      $stD=$pdo->prepare("SELECT id_producto FROM detalle_compra WHERE id_detalle_compra=:id");
      $stD->execute([':id'=>$did]);
      $prodId=$stD->fetchColumn();
      if($cant>0) $pdo->prepare("UPDATE producto SET stock=stock+:c WHERE id_producto=:p")->execute([':c'=>$cant,':p'=>$prodId]);
    }
    $pdo->prepare("UPDATE orden_compra SET estado_orden='RECIBIDA',fecha_recepcion=NOW() WHERE id_orden_compra=:id")->execute([':id'=>$id]);
    $pdo->commit();
    $_SESSION['msg']='Recepción registrada. Inventario actualizado correctamente.';
    header('Location: ordenes.php');exit;
  }catch(Exception $e){$pdo->rollBack();$error='Error: '.$e->getMessage();}
}
?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Recepcionar Orden — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
</head><body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar"><h1>📥 Recepcionar Mercancía</h1><div class="topbar-right"><a href="ordenes.php" class="btn btn-secundario btn-sm">← Volver</a></div></div>
  <div class="main-body">
    <?php if(isset($error)):?><div class="alerta alerta-error"><?=htmlspecialchars($error)?></div><?php endif;?>
    <div class="alerta alerta-info">Confirma o ajusta las cantidades recibidas. Al guardar, el inventario se actualizará automáticamente.</div>
    <div class="card" style="margin-bottom:1rem;padding:1rem 1.4rem">
      <strong>OC-<?=str_pad($id,5,'0',STR_PAD_LEFT)?></strong> &mdash; Proveedor: <strong><?=htmlspecialchars($orden['nombre_proveedor'])?></strong> &mdash; Fecha: <?=date('d/m/Y',strtotime($orden['fecha_orden']))?>
    </div>
    <form method="POST">
      <div class="card">
        <div class="tabla-contenedor">
          <table class="tabla">
            <thead><tr><th>Producto</th><th>Cantidad pedida</th><th>Stock actual</th><th>Cantidad recibida *</th></tr></thead>
            <tbody>
            <?php foreach($detalles as $d):?>
            <tr>
              <td><input type="hidden" name="id_detalle[]" value="<?=$d['id_detalle_compra']?>">
                <strong><?=htmlspecialchars($d['nombre_producto'])?></strong><br>
                <small style="color:var(--gris-txt)"><?=htmlspecialchars($d['codigo_producto'])?></small>
              </td>
              <td><?=$d['cantidad_compra']?> unidades</td>
              <td><span style="color:var(--azul-oscuro);font-weight:700"><?=$d['stock_actual']?></span></td>
              <td><input type="number" name="cant_recibida[]" min="0" value="<?=$d['cantidad_compra']?>" class="form-control" style="width:110px"></td>
            </tr>
            <?php endforeach;?>
            </tbody>
          </table>
        </div>
        <div style="padding:1rem;display:flex;justify-content:flex-end;gap:.7rem">
          <a href="ordenes.php" class="btn btn-secundario">Cancelar</a>
          <button type="submit" class="btn btn-exito">✅ Confirmar Recepción y Actualizar Inventario</button>
        </div>
      </div>
    </form>
  </div>
  <footer class="footer-sistema">Claunatura &mdash; 2026</footer>
</div></div>
</body></html>
