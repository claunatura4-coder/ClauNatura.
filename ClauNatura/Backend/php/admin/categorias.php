<?php
// php/admin/categorias.php — Gestión de categorías
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol('ADMIN');
$base=base_url();
$pdo=conectar();
$errores=[];
$exito='';
$idEdit=intval($_GET['id']??0);

if($_SERVER['REQUEST_METHOD']==='POST'){
  $tipo=$_POST['tipo']??'';
  $nombre=trim($_POST['nombre_categoria']??'');
  $desc=trim($_POST['descripcion']??'');
  $id=intval($_POST['id_categoria']??0);

  if(!$nombre) $errores[]='El nombre es obligatorio.';

  if(empty($errores)){
    if($tipo==='editar'&&$id){
      $pdo->prepare("UPDATE categoria SET nombre_categoria=:n,descripcion=:d WHERE id_categoria=:id")
          ->execute([':n'=>$nombre,':d'=>$desc?:null,':id'=>$id]);
      $exito='Categoría actualizada.';
    }elseif($tipo==='agregar'){
      $pdo->prepare("INSERT INTO categoria(nombre_categoria,descripcion) VALUES(:n,:d)")
          ->execute([':n'=>$nombre,':d'=>$desc?:null]);
      $exito='Categoría creada.';
    }elseif($tipo==='toggle'){
      $activo=intval($_POST['activo']);
      $pdo->prepare("UPDATE categoria SET activo=:a WHERE id_categoria=:id")->execute([':a'=>$activo,':id'=>$id]);
      $exito=$activo?'Categoría activada.':'Categoría desactivada.';
    }
    $idEdit=0;
  }
}

$categorias=$pdo->query("SELECT c.*,COUNT(p.id_producto) AS num_productos FROM categoria c LEFT JOIN producto p ON p.id_categoria=c.id_categoria GROUP BY c.id_categoria ORDER BY c.nombre_categoria")->fetchAll();
$catEdit=null;
if($idEdit) foreach($categorias as $c){ if($c['id_categoria']===$idEdit){$catEdit=$c;break;} }
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Categorías — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
</head>
<body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar">
    <h1>🏷 Categorías de Productos</h1>
    <div class="topbar-right">
      <a href="usuarios.php" class="btn btn-secundario btn-sm">👤 Usuarios</a>
    </div>
  </div>
  <div class="main-body">
    <?php if($exito):?><div class="alerta alerta-exito">✅ <?=htmlspecialchars($exito)?></div><?php endif;?>
    <?php if($errores):?><div class="alerta alerta-error"><?=implode('<br>',$errores)?></div><?php endif;?>

    <div style="display:grid;grid-template-columns:1.6fr 1fr;gap:1.2rem;align-items:start">
      <!-- Lista -->
      <div class="card">
        <div class="card-header"><h2>Categorías registradas</h2></div>
        <div class="tabla-contenedor">
          <table class="tabla">
            <thead><tr><th>Nombre</th><th>Descripción</th><th>Productos</th><th>Estado</th><th>Acciones</th></tr></thead>
            <tbody>
            <?php foreach($categorias as $c):?>
            <tr style="<?=!$c['activo']?'opacity:.5':''?>">
              <td><strong><?=htmlspecialchars($c['nombre_categoria'])?></strong></td>
              <td style="font-size:.8rem;color:var(--gris-txt)"><?=htmlspecialchars($c['descripcion']??'—')?></td>
              <td><span class="badge badge-ok"><?=$c['num_productos']?></span></td>
              <td><span class="badge <?=$c['activo']?'badge-ok':'badge-cancelado'?>"><?=$c['activo']?'Activa':'Inactiva'?></span></td>
              <td style="white-space:nowrap">
                <a href="categorias.php?id=<?=$c['id_categoria']?>" class="btn btn-secundario btn-sm">✏️ Editar</a>
                <form method="POST" style="display:inline">
                  <input type="hidden" name="tipo" value="toggle">
                  <input type="hidden" name="id_categoria" value="<?=$c['id_categoria']?>">
                  <input type="hidden" name="activo" value="<?=$c['activo']?0:1?>">
                  <button type="submit" class="btn btn-sm <?=$c['activo']?'btn-peligro':'btn-exito'?>">
                    <?=$c['activo']?'🔴':'🟢'?>
                  </button>
                </form>
              </td>
            </tr>
            <?php endforeach;?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Formulario -->
      <div class="card">
        <div class="card-header"><h2><?=$catEdit?'✏️ Editar':'+ Nueva'?> Categoría</h2></div>
        <div class="card-body">
          <form method="POST">
            <input type="hidden" name="tipo" value="<?=$catEdit?'editar':'agregar'?>">
            <?php if($catEdit):?><input type="hidden" name="id_categoria" value="<?=$catEdit['id_categoria']?>"><?php endif;?>
            <div class="form-grupo">
              <label>Nombre *</label>
              <input class="form-control" type="text" name="nombre_categoria"
                     value="<?=htmlspecialchars($catEdit['nombre_categoria']??'')?>"
                     placeholder="Ej. Jabones" required>
            </div>
            <div class="form-grupo">
              <label>Descripción</label>
              <input class="form-control" type="text" name="descripcion"
                     value="<?=htmlspecialchars($catEdit['descripcion']??'')?>"
                     placeholder="Descripción breve (opcional)">
            </div>
            <div style="display:flex;gap:.6rem;justify-content:flex-end">
              <?php if($catEdit):?>
              <a href="categorias.php" class="btn btn-secundario">Cancelar</a>
              <?php endif;?>
              <button type="submit" class="btn btn-exito btn-bloque">💾 <?=$catEdit?'Actualizar':'Guardar'?></button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
  <footer class="footer-sistema">Claunatura &mdash; 2026</footer>
</div></div>
</body>
</html>
