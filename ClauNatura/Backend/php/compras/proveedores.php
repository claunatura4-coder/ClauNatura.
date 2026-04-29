<?php
// php/compras/proveedores.php — I-18: Gestión de proveedores
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol(['INVENTARIO','ADMIN']);
$base=base_url();
$pdo=conectar();
$errores=[];
$editProv=null;

if(isset($_GET['editar'])){
  $st=$pdo->prepare("SELECT * FROM proveedor WHERE id_proveedor=:id");
  $st->execute([':id'=>intval($_GET['editar'])]);
  $editProv=$st->fetch();
}

if($_SERVER['REQUEST_METHOD']==='POST'){
  $nombre=trim($_POST['nombre_proveedor']??'');
  $tel=trim($_POST['telefono_prov']??'');
  $correo=trim($_POST['correo_prov']??'');
  $idP=intval($_POST['id_proveedor']??0);
  if(!$nombre) $errores[]='El nombre es obligatorio.';
  if(empty($errores)){
    if($idP){
      $pdo->prepare("UPDATE proveedor SET nombre_proveedor=:n,telefono_prov=:t,correo_prov=:c WHERE id_proveedor=:id")->execute([':n'=>$nombre,':t'=>$tel?:null,':c'=>$correo?:null,':id'=>$idP]);
      $_SESSION['msg']='Proveedor actualizado.';
    }else{
      $pdo->prepare("INSERT INTO proveedor(nombre_proveedor,telefono_prov,correo_prov) VALUES(:n,:t,:c)")->execute([':n'=>$nombre,':t'=>$tel?:null,':c'=>$correo?:null]);
      $_SESSION['msg']='Proveedor registrado.';
    }
    header('Location: proveedores.php');exit;
  }
}
$provs=$pdo->query("SELECT p.*,COUNT(o.id_orden_compra) AS ordenes FROM proveedor p LEFT JOIN orden_compra o ON o.id_proveedor=p.id_proveedor WHERE p.activo=1 GROUP BY p.id_proveedor ORDER BY p.nombre_proveedor")->fetchAll();
$msg=$_SESSION['msg']??''; unset($_SESSION['msg']);
?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Proveedores — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
</head><body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar"><h1>🚚 Gestión de Proveedores</h1><div class="topbar-right"><a href="ordenes.php" class="btn btn-primario btn-sm">📋 Ver Órdenes</a></div></div>
  <div class="main-body">
    <?php if($msg):?><div class="alerta alerta-exito"><?=htmlspecialchars($msg)?></div><?php endif;?>
    <?php if($errores):?><div class="alerta alerta-error"><?=implode('<br>',$errores)?></div><?php endif;?>
    <div style="display:grid;grid-template-columns:1.8fr 1fr;gap:1.2rem;align-items:start">
      <div class="card">
        <div class="card-header"><h2>Proveedores registrados</h2></div>
        <div class="tabla-contenedor">
          <table class="tabla">
            <thead><tr><th>Nombre</th><th>Teléfono</th><th>Correo</th><th>Órdenes</th><th>Acciones</th></tr></thead>
            <tbody>
            <?php if(empty($provs)):?>
            <tr><td colspan="5" style="text-align:center;padding:2rem;color:var(--gris-txt)">No hay proveedores registrados</td></tr>
            <?php else: foreach($provs as $p):?>
            <tr>
              <td><strong><?=htmlspecialchars($p['nombre_proveedor'])?></strong></td>
              <td><?=htmlspecialchars($p['telefono_prov']??'—')?></td>
              <td><?=htmlspecialchars($p['correo_prov']??'—')?></td>
              <td><?=$p['ordenes']?></td>
              <td style="white-space:nowrap">
                <a href="proveedores.php?editar=<?=$p['id_proveedor']?>" class="btn btn-secundario btn-sm">✏️ Editar</a>
                <a href="crear_orden.php?proveedor=<?=$p['id_proveedor']?>" class="btn btn-primario btn-sm">+ Orden</a>
              </td>
            </tr>
            <?php endforeach; endif;?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><h2><?=$editProv?'Editar Proveedor':'Nuevo Proveedor'?></h2></div>
        <div class="card-body">
          <form method="POST">
            <input type="hidden" name="id_proveedor" value="<?=intval($editProv['id_proveedor']??0)?>">
            <div class="form-grupo">
              <label>Nombre *</label>
              <input class="form-control" type="text" name="nombre_proveedor" value="<?=htmlspecialchars($editProv['nombre_proveedor']??'')?>" required>
            </div>
            <div class="form-grupo">
              <label>Teléfono</label>
              <input class="form-control" type="tel" name="telefono_prov" value="<?=htmlspecialchars($editProv['telefono_prov']??'')?>">
            </div>
            <div class="form-grupo">
              <label>Correo</label>
              <input class="form-control" type="email" name="correo_prov" value="<?=htmlspecialchars($editProv['correo_prov']??'')?>">
            </div>
            <button type="submit" class="btn btn-exito btn-bloque">💾 <?=$editProv?'Actualizar':'Guardar'?></button>
          </form>
        </div>
      </div>
    </div>
  </div>
  <footer class="footer-sistema">Claunatura &mdash; 2026</footer>
</div></div>
</body></html>
