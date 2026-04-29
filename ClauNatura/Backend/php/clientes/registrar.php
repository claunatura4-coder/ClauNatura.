<?php
// php/clientes/registrar.php — I-10: Registrar / Editar cliente
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol('ADMIN');
$base=base_url();
$pdo=conectar();
$id=intval($_GET['id']??0);
$cliente=null; $errores=[];

if($id){
  $st=$pdo->prepare("SELECT * FROM cliente WHERE id_cliente=:id AND activo=1");
  $st->execute([':id'=>$id]);
  $cliente=$st->fetch();
  if(!$cliente){header('Location: lista.php');exit;}
}

if($_SERVER['REQUEST_METHOD']==='POST'){
  $nombre=trim($_POST['nombre_cliente']??'');
  $correo=trim($_POST['correo']??'');
  $tel=trim($_POST['telefono']??'');
  $dir=trim($_POST['direccion']??'');
  $idPost=intval($_POST['id_cliente']??0);

  if(!$nombre) $errores[]='El nombre es obligatorio.';
  if(!$correo) $errores[]='El correo es obligatorio.';
  elseif(!filter_var($correo,FILTER_VALIDATE_EMAIL)) $errores[]='El correo no tiene formato válido.';

  if(empty($errores)){
    // Verificar duplicado
    $chk=$pdo->prepare("SELECT id_cliente FROM cliente WHERE correo=:c AND id_cliente!=:id");
    $chk->execute([':c'=>$correo,':id'=>$idPost]);
    if($chk->fetch()) $errores[]='Ya existe un cliente con ese correo.';
  }

  if(empty($errores)){
    if($idPost){
      $upd=$pdo->prepare("UPDATE cliente SET nombre_cliente=:n,correo=:c,telefono=:t,direccion=:d WHERE id_cliente=:id");
      $upd->execute([':n'=>$nombre,':c'=>$correo,':t'=>$tel?:null,':d'=>$dir?:null,':id'=>$idPost]);
      $_SESSION['msg']='Cliente actualizado correctamente.';
    }else{
      $ins=$pdo->prepare("INSERT INTO cliente(nombre_cliente,correo,telefono,direccion) VALUES(:n,:c,:t,:d)");
      $ins->execute([':n'=>$nombre,':c'=>$correo,':t'=>$tel?:null,':d'=>$dir?:null]);
      $_SESSION['msg']='Cliente registrado correctamente.';
    }
    header('Location: lista.php');exit;
  }
  $cliente=['nombre_cliente'=>$_POST['nombre_cliente'],'correo'=>$_POST['correo'],'telefono'=>$_POST['telefono'],'direccion'=>$_POST['direccion'],'id_cliente'=>$idPost];
}
$titulo=$id?'Editar Cliente':'Nuevo Cliente';
?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=$titulo?> — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
</head><body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar">
    <h1>👥 <?=$titulo?></h1>
    <div class="topbar-right"><a href="lista.php" class="btn btn-secundario btn-sm">← Volver</a></div>
  </div>
  <div class="main-body">
    <?php if($errores):?><div class="alerta alerta-error"><?=implode('<br>',$errores)?></div><?php endif;?>
    <div class="card" style="max-width:600px">
      <div class="card-body">
        <form method="POST">
          <input type="hidden" name="id_cliente" value="<?=intval($cliente['id_cliente']??0)?>">
          <div class="form-row">
            <div class="form-grupo">
              <label>Nombre completo *</label>
              <input class="form-control" type="text" name="nombre_cliente" value="<?=htmlspecialchars($cliente['nombre_cliente']??'')?>" placeholder="Ej. María González" required>
            </div>
            <div class="form-grupo">
              <label>Correo electrónico *</label>
              <input class="form-control" type="email" name="correo" value="<?=htmlspecialchars($cliente['correo']??'')?>" placeholder="correo@ejemplo.com" required>
            </div>
          </div>
          <div class="form-row">
            <div class="form-grupo">
              <label>Teléfono</label>
              <input class="form-control" type="tel" name="telefono" value="<?=htmlspecialchars($cliente['telefono']??'')?>" placeholder="555-0000">
            </div>
            <div class="form-grupo">
              <label>Dirección</label>
              <input class="form-control" type="text" name="direccion" value="<?=htmlspecialchars($cliente['direccion']??'')?>" placeholder="Calle, colonia, ciudad">
            </div>
          </div>
          <div style="display:flex;gap:.7rem;justify-content:flex-end;margin-top:.5rem">
            <a href="lista.php" class="btn btn-secundario">Cancelar</a>
            <button type="submit" class="btn btn-exito">💾 <?=$id?'Actualizar':'Guardar Cliente'?></button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <footer class="footer-sistema">Claunatura &mdash; Instituto Tecnológico de Zacatepec &mdash; 2026</footer>
</div></div>
</body></html>
