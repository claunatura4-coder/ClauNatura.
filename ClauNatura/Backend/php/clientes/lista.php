<?php
// php/clientes/lista.php — I-11: Lista y búsqueda de clientes
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol('ADMIN');
$base=base_url();
$pdo=conectar();
$busq=$_GET['q']??'';
if($busq){
  $st=$pdo->prepare("SELECT * FROM cliente WHERE activo=1 AND (nombre_cliente LIKE :q1 OR correo LIKE :q2 OR id_cliente LIKE :q3) ORDER BY nombre_cliente");
  $st->execute([':q1'=>"%$busq%", ':q2'=>"%$busq%", ':q3'=>"%$busq%"]);
}else{
  $st=$pdo->query("SELECT * FROM cliente WHERE activo=1 ORDER BY nombre_cliente");
}
$clientes=$st->fetchAll();
$msg=$_SESSION['msg']??''; unset($_SESSION['msg']);
?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Clientes — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
</head><body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar">
    <h1>👥 Gestión de Clientes</h1>
    <div class="topbar-right">
      <span class="badge-usuario" style="background:<?=colorRol()?>"><?=nombreRol()?></span>
    </div>
  </div>
  <div class="main-body">
    <?php if($msg):?><div class="alerta alerta-exito"><?=htmlspecialchars($msg)?></div><?php endif;?>
    <div class="toolbar">
      <form method="GET" class="buscador">
        <input type="text" name="q" placeholder="Buscar por nombre, correo o ID..." value="<?=htmlspecialchars($busq)?>" style="width:280px">
        <button type="submit" class="btn btn-primario btn-sm">🔍 Buscar</button>
        <?php if($busq):?><a href="lista.php" class="btn btn-secundario btn-sm">✕ Limpiar</a><?php endif;?>
      </form>
      <a href="registrar.php" class="btn btn-exito">+ Nuevo Cliente</a>
    </div>
    <div class="card">
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>ID</th><th>Nombre</th><th>Correo</th><th>Teléfono</th><th>Dirección</th><th>Acciones</th></tr></thead>
          <tbody>
          <?php if(empty($clientes)):?>
          <tr><td colspan="6" style="text-align:center;color:var(--gris-txt);padding:2rem">No se encontraron clientes</td></tr>
          <?php else: foreach($clientes as $c):?>
          <tr>
            <td><span class="badge" style="background:var(--azul-claro);color:var(--azul-oscuro)">CL-<?=str_pad($c['id_cliente'],3,'0',STR_PAD_LEFT)?></span></td>
            <td><strong><?=htmlspecialchars($c['nombre_cliente'])?></strong></td>
            <td><?=htmlspecialchars($c['correo'])?></td>
            <td><?=htmlspecialchars($c['telefono']??'—')?></td>
            <td><?=htmlspecialchars($c['direccion']??'—')?></td>
            <td style="white-space:nowrap">
              <a href="historial.php?id=<?=$c['id_cliente']?>" class="btn btn-outline btn-sm">📋 Historial</a>
              <a href="registrar.php?id=<?=$c['id_cliente']?>" class="btn btn-secundario btn-sm">✏️ Editar</a>
              <a href="eliminar.php?id=<?=$c['id_cliente']?>" class="btn btn-peligro btn-sm" onclick="return confirm('¿Desactivar este cliente?')">🗑</a>
            </td>
          </tr>
          <?php endforeach; endif;?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <footer class="footer-sistema">Claunatura &mdash; Instituto Tecnológico de Zacatepec &mdash; 2026</footer>
</div></div>
</body></html>
