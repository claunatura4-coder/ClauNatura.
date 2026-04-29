<?php
// php/inventario/registrar.php — Registrar / Editar producto con categoría
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol(['INVENTARIO','ADMIN']);
$base=base_url();
$pdo=conectar();
$id=intval($_GET['id']??0);
$prod=null; $errores=[];

if($id){
  $st=$pdo->prepare("SELECT * FROM producto WHERE id_producto=:id");
  $st->execute([':id'=>$id]); $prod=$st->fetch();
  if(!$prod){header('Location: panel.php');exit;}
}

if($_SERVER['REQUEST_METHOD']==='POST'){
  $codigo=strtoupper(trim($_POST['codigo_producto']??''));
  $nombre=trim($_POST['nombre_producto']??'');
  $precio=floatval($_POST['precio']??0);
  $stock=intval($_POST['stock']??0);
  $stockMin=intval($_POST['stock_minimo']??0);
  $idCatRaw=intval($_POST['id_categoria']??0);
  $idCat=$idCatRaw>0 ? $idCatRaw : null;
  $idPost=intval($_POST['id_producto']??0);

  if(!$codigo)   $errores[]='El código es obligatorio.';
  if(!$nombre)   $errores[]='El nombre es obligatorio.';
  if($precio<=0) $errores[]='El precio debe ser mayor a 0.';
  if($stock<0)   $errores[]='El stock no puede ser negativo.';
  if($stockMin<0)$errores[]='El stock mínimo no puede ser negativo.';

  if(empty($errores)){
    $chk=$pdo->prepare("SELECT id_producto FROM producto WHERE codigo_producto=:c AND id_producto!=:id");
    $chk->execute([':c'=>$codigo,':id'=>$idPost]);
    if($chk->fetch()) $errores[]='Ya existe un producto con ese código.';
  }

  if(empty($errores)){
    if($idPost){
      $pdo->prepare("UPDATE producto SET codigo_producto=:c,nombre_producto=:n,precio=:p,stock=:s,stock_minimo=:m,id_categoria=:cat WHERE id_producto=:id")
          ->execute([':c'=>$codigo,':n'=>$nombre,':p'=>$precio,':s'=>$stock,':m'=>$stockMin,':cat'=>$idCat,':id'=>$idPost]);
      $_SESSION['msg']='Producto actualizado.';
    }else{
      $pdo->prepare("INSERT INTO producto(codigo_producto,nombre_producto,precio,stock,stock_minimo,id_categoria) VALUES(:c,:n,:p,:s,:m,:cat)")
          ->execute([':c'=>$codigo,':n'=>$nombre,':p'=>$precio,':s'=>$stock,':m'=>$stockMin,':cat'=>$idCat]);
      $_SESSION['msg']='Producto registrado.';
    }
    header('Location: panel.php');exit;
  }
  $prod=['codigo_producto'=>$_POST['codigo_producto'],'nombre_producto'=>$_POST['nombre_producto'],
         'precio'=>$_POST['precio'],'stock'=>$_POST['stock'],'stock_minimo'=>$_POST['stock_minimo'],
         'id_categoria'=>$_POST['id_categoria']??'','id_producto'=>$idPost];
}

$categorias=$pdo->query("SELECT * FROM categoria WHERE activo=1 ORDER BY nombre_categoria")->fetchAll();
$titulo=$id?'Editar Producto':'Registrar Producto';
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=$titulo?> — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
</head>
<body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar">
    <h1>📦 <?=$titulo?></h1>
    <div class="topbar-right"><a href="panel.php" class="btn btn-secundario btn-sm">← Volver</a></div>
  </div>
  <div class="main-body">
    <?php if($errores):?><div class="alerta alerta-error"><?=implode('<br>',$errores)?></div><?php endif;?>
    <div class="card" style="max-width:600px">
      <div class="card-body">
        <form method="POST">
          <input type="hidden" name="id_producto" value="<?=intval($prod['id_producto']??0)?>">
          <div class="form-row">
            <div class="form-grupo">
              <label>Código *</label>
              <input class="form-control" type="text" name="codigo_producto"
                     value="<?=htmlspecialchars($prod['codigo_producto']??'')?>"
                     placeholder="Ej. NAT-001" required style="text-transform:uppercase">
            </div>
            <div class="form-grupo">
              <label>Nombre del producto *</label>
              <input class="form-control" type="text" name="nombre_producto"
                     value="<?=htmlspecialchars($prod['nombre_producto']??'')?>"
                     placeholder="Ej. Jabón de avena 90g" required>
            </div>
          </div>
          <div class="form-grupo">
            <label>Categoría</label>
            <select class="form-control" name="id_categoria">
              <option value="">— Sin categoría —</option>
              <?php foreach($categorias as $c):?>
              <option value="<?=$c['id_categoria']?>"
                <?=($prod['id_categoria']??'')==$c['id_categoria']?'selected':''?>>
                <?=htmlspecialchars($c['nombre_categoria'])?>
              </option>
              <?php endforeach;?>
            </select>
          </div>
          <div class="form-row form-fila-3">
            <div class="form-grupo">
              <label>Precio ($) *</label>
              <input class="form-control" type="number" step="0.01" min="0.01"
                     name="precio" value="<?=htmlspecialchars($prod['precio']??'')?>" required>
            </div>
            <div class="form-grupo">
              <label>Stock inicial</label>
              <input class="form-control" type="number" min="0"
                     name="stock" value="<?=htmlspecialchars($prod['stock']??0)?>">
            </div>
            <div class="form-grupo">
              <label>Stock mínimo</label>
              <input class="form-control" type="number" min="0"
                     name="stock_minimo" value="<?=htmlspecialchars($prod['stock_minimo']??0)?>">
              <span class="form-hint">Umbral de alerta</span>
            </div>
          </div>
          <div style="display:flex;gap:.7rem;justify-content:flex-end;margin-top:.5rem">
            <a href="panel.php" class="btn btn-secundario">Cancelar</a>
            <button type="submit" class="btn btn-exito">💾 <?=$id?'Actualizar':'Guardar Producto'?></button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <footer class="footer-sistema">Claunatura &mdash; 2026</footer>
</div></div>
</body>
</html>
