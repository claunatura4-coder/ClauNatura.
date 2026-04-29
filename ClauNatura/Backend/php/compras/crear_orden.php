<?php
// php/compras/crear_orden.php — I-19: Crear orden de compra
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol(['INVENTARIO','ADMIN']);
$base=base_url();
$pdo=conectar();
$errores=[];

if($_SERVER['REQUEST_METHOD']==='POST'){
  $idProv=intval($_POST['id_proveedor']??0);
  $prods=array_map('intval',$_POST['id_producto']??[]);
  $cants=array_map('intval',$_POST['cantidad_compra']??[]);
  $costos=array_map('floatval',$_POST['costo_unitario']??[]);
  if(!$idProv) $errores[]='Selecciona un proveedor.';
  $items=[];
  foreach($prods as $i=>$pid){
    if($pid&&($cants[$i]??0)>0&&($costos[$i]??0)>0)
      $items[]=['pid'=>$pid,'cant'=>$cants[$i],'costo'=>$costos[$i]];
  }
  if(empty($items)) $errores[]='Agrega al menos un producto a la orden.';
  if(empty($errores)){
    $pdo->beginTransaction();
    try{
      $pdo->prepare("INSERT INTO orden_compra(id_proveedor,id_usuario) VALUES(:p,:u)")->execute([':p'=>$idProv,':u'=>$_SESSION['usuario_id']]);
      $idOrden=$pdo->lastInsertId();
      foreach($items as $it)
        $pdo->prepare("INSERT INTO detalle_compra(id_orden_compra,id_producto,cantidad_compra,costo_unitario) VALUES(:o,:p,:c,:cu)")->execute([':o'=>$idOrden,':p'=>$it['pid'],':c'=>$it['cant'],':cu'=>$it['costo']]);
      $pdo->commit();
      $_SESSION['msg']='Orden OC-'.str_pad($idOrden,5,'0',STR_PAD_LEFT).' creada correctamente.';
      header('Location: ordenes.php');exit;
    }catch(Exception $e){ $pdo->rollBack(); $errores[]='Error: '.$e->getMessage(); }
  }
}
$provs=$pdo->query("SELECT * FROM proveedor WHERE activo=1 ORDER BY nombre_proveedor")->fetchAll();
$prods=$pdo->query("SELECT * FROM producto ORDER BY nombre_producto")->fetchAll();
$provSel=intval($_GET['proveedor']??0);
?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Crear Orden de Compra — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
</head><body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar"><h1>📋 Crear Orden de Compra</h1><div class="topbar-right"><a href="ordenes.php" class="btn btn-secundario btn-sm">← Volver</a></div></div>
  <div class="main-body">
    <?php if($errores):?><div class="alerta alerta-error"><?=implode('<br>',$errores)?></div><?php endif;?>
    <form method="POST">
      <div class="card" style="margin-bottom:1rem">
        <div class="card-header"><h2>Datos de la orden</h2></div>
        <div class="card-body">
          <div class="form-grupo" style="max-width:400px">
            <label>Proveedor *</label>
            <select class="form-control" name="id_proveedor" required>
              <option value="">— Selecciona —</option>
              <?php foreach($provs as $p):?><option value="<?=$p['id_proveedor']?>" <?=$p['id_proveedor']==$provSel?'selected':''?>><?=htmlspecialchars($p['nombre_proveedor'])?></option><?php endforeach;?>
            </select>
          </div>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><h2>Productos a ordenar</h2></div>
        <div class="tabla-contenedor">
          <table class="tabla">
            <thead><tr><th>Producto</th><th>Stock actual</th><th>Cantidad a pedir</th><th>Costo unitario ($)</th></tr></thead>
            <tbody>
            <?php foreach($prods as $p):?>
            <tr>
              <td><input type="hidden" name="id_producto[]" value="<?=$p['id_producto']?>"><strong><?=htmlspecialchars($p['nombre_producto'])?></strong><br><small style="color:var(--gris-txt)"><?=htmlspecialchars($p['codigo_producto'])?></small></td>
              <td><span style="color:<?=$p['stock']<$p['stock_minimo']?'var(--rojo)':'var(--verde)'?>"><?=$p['stock']?></span></td>
              <td><input type="number" name="cantidad_compra[]" min="0" value="0" class="form-control" style="width:90px"></td>
              <td><input type="number" name="costo_unitario[]" min="0" step="0.01" value="0.00" class="form-control" style="width:110px"></td>
            </tr>
            <?php endforeach;?>
            </tbody>
          </table>
        </div>
        <div style="padding:1rem;display:flex;justify-content:flex-end;gap:.7rem">
          <a href="ordenes.php" class="btn btn-secundario">Cancelar</a>
          <button type="submit" class="btn btn-exito">💾 Crear Orden</button>
        </div>
      </div>
    </form>
  </div>
  <footer class="footer-sistema">Claunatura &mdash; 2026</footer>
</div></div>
</body></html>
