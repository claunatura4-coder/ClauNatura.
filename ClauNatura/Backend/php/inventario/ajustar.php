<?php
// php/inventario/ajustar.php — I-15: Ajuste manual de inventario
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol(['INVENTARIO','ADMIN']);
$base=base_url();
$pdo=conectar();
$errores=[];

if($_SERVER['REQUEST_METHOD']==='POST'){
  $ids     =array_map('intval',$_POST['id_producto']??[]);
  $tipos   =$_POST['tipo_ajuste']??[];
  $cantidades=array_map('intval',$_POST['cantidad']??[]);
  $motivos =$_POST['motivo']??[];

  $pdo->beginTransaction();
  try{
    foreach($ids as $i=>$pid){
      $cant=$cantidades[$i]??0;
      $tipo=$tipos[$i]??'';
      $motivo=$motivos[$i]??'';
      if($cant<=0) continue;
      if(!in_array($tipo,['ENTRADA','SALIDA'])) continue;
      // Verificar que no quede negativo
      if($tipo==='SALIDA'){
        $stk=$pdo->prepare("SELECT stock FROM producto WHERE id_producto=:id");
        $stk->execute([':id'=>$pid]);
        $actual=intval($stk->fetchColumn());
        if($actual<$cant){ $errores[]="Stock insuficiente para ajuste en producto #$pid";continue;}
        $delta=-$cant;
      }else{ $delta=$cant; }
      $pdo->prepare("UPDATE producto SET stock=stock+:d WHERE id_producto=:id")->execute([':d'=>$delta,':id'=>$pid]);
      $pdo->prepare("INSERT INTO ajuste_inventario(id_producto,id_usuario,tipo_ajuste,cantidad_ajuste,motivo) VALUES(:p,:u,:t,:c,:m)")
          ->execute([':p'=>$pid,':u'=>$_SESSION['usuario_id'],':t'=>$tipo,':c'=>$cant,':m'=>$motivo?:null]);
    }
    $pdo->commit();
    $_SESSION['msg']='Inventario actualizado correctamente.';
    header('Location: panel.php');exit;
  }catch(Exception $e){
    $pdo->rollBack();
    $errores[]='Error al actualizar: '.$e->getMessage();
  }
}

$prods=$pdo->query("SELECT * FROM producto ORDER BY nombre_producto")->fetchAll();
?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Ajustar Inventario — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
</head><body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar">
    <h1>⚖ Ajustar Inventario</h1>
    <div class="topbar-right"><a href="panel.php" class="btn btn-secundario btn-sm">← Volver</a></div>
  </div>
  <div class="main-body">
    <?php if($errores):?><div class="alerta alerta-error"><?=implode('<br>',$errores)?></div><?php endif;?>
    <div class="alerta alerta-info">💡 Ingresa la cantidad y selecciona Entrada o Salida para cada producto que deseas ajustar. Deja en 0 los que no cambiarán.</div>
    <form method="POST">
      <div class="card">
        <div class="tabla-contenedor">
          <table class="tabla">
            <thead><tr><th>Código</th><th>Producto</th><th>Stock Actual</th><th>Tipo Ajuste</th><th>Cantidad</th><th>Motivo (opcional)</th></tr></thead>
            <tbody>
            <?php foreach($prods as $p):?>
            <tr>
              <td><input type="hidden" name="id_producto[]" value="<?=$p['id_producto']?>"><code><?=htmlspecialchars($p['codigo_producto'])?></code></td>
              <td><?=htmlspecialchars($p['nombre_producto'])?></td>
              <td><strong style="color:<?=$p['stock']<$p['stock_minimo']?'var(--rojo)':'var(--verde)'?>"><?=$p['stock']?></strong></td>
              <td>
                <select name="tipo_ajuste[]" class="form-control" style="width:120px">
                  <option value="ENTRADA">📥 Entrada</option>
                  <option value="SALIDA">📤 Salida</option>
                </select>
              </td>
              <td><input type="number" name="cantidad[]" min="0" value="0" class="form-control" style="width:90px"></td>
              <td><input type="text" name="motivo[]" class="form-control" placeholder="Ej. Compra, merma..." style="width:200px"></td>
            </tr>
            <?php endforeach;?>
            </tbody>
          </table>
        </div>
      </div>
      <div style="display:flex;gap:.7rem;justify-content:flex-end;margin-top:1rem">
        <a href="panel.php" class="btn btn-secundario">Cancelar</a>
        <button type="submit" class="btn btn-exito">💾 Actualizar Inventario</button>
      </div>
    </form>
  </div>
  <footer class="footer-sistema">Claunatura &mdash; 2026</footer>
</div></div>
</body></html>
