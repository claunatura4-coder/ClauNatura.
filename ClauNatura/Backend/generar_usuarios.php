<?php
/**
 * generar_usuarios.php
 * Genera los hashes reales de los PINs e inserta/actualiza usuarios.
 * ⚠ EJECUTAR UNA SOLA VEZ. Luego eliminar este archivo.
 * Acceso: http://localhost/claunatura/generar_usuarios.php
 */
if(!in_array($_SERVER['REMOTE_ADDR'],['127.0.0.1','::1'])){http_response_code(403);die('Acceso denegado.');}
require_once 'php/includes/conexion.php';

$usuarios=[
  ['nombre'=>'Admin Claunatura',     'rol'=>'ADMIN',      'pin'=>'1234'],
  ['nombre'=>'Vendedor Principal',   'rol'=>'VENDEDOR',   'pin'=>'5678'],
  ['nombre'=>'Encargado Inventario', 'rol'=>'INVENTARIO', 'pin'=>'4321'],
];
?><!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><title>Setup Usuarios</title>
<style>body{font-family:'Segoe UI',sans-serif;max-width:700px;margin:2rem auto;padding:1rem}table{width:100%;border-collapse:collapse}th,td{padding:.6rem;border:1px solid #ddd;font-size:.9rem}th{background:#1F3864;color:#fff}.ok{color:#1B7A3E;font-weight:700}.info{background:#FFF3CD;border-left:4px solid #F39C12;padding:.9rem 1rem;margin-top:1.5rem;border-radius:8px}</style>
</head><body>
<h2>🔐 Generador de Usuarios — Claunatura</h2>
<table>
<tr><th>Nombre</th><th>Rol</th><th>PIN</th><th>Resultado</th></tr>
<?php
try{
  $pdo=conectar();
  foreach($usuarios as $u){
    $hash=password_hash($u['pin'],PASSWORD_DEFAULT);
    $chk=$pdo->prepare("SELECT id_usuario FROM usuario WHERE rol=:r");
    $chk->execute([':r'=>$u['rol']]);
    if($chk->fetch()){
      $pdo->prepare("UPDATE usuario SET nombre_usuario=:n,pin=:p,activo=1 WHERE rol=:r")->execute([':n'=>$u['nombre'],':p'=>$hash,':r'=>$u['rol']]);
      $acc='Actualizado';
    }else{
      $pdo->prepare("INSERT INTO usuario(nombre_usuario,rol,pin) VALUES(:n,:r,:p)")->execute([':n'=>$u['nombre'],':r'=>$u['rol'],':p'=>$hash]);
      $acc='Creado';
    }
    echo "<tr><td>{$u['nombre']}</td><td>{$u['rol']}</td><td><code>{$u['pin']}</code></td><td class='ok'>✅ {$acc}</td></tr>";
  }
}catch(Exception $e){echo "<tr><td colspan='4' style='color:red'>Error: ".htmlspecialchars($e->getMessage())."</td></tr>";}
?>
</table>
<div class="info"><strong>✅ Listo.</strong> Ya puedes ir al sistema: <a href="index.php">index.php</a><br><br><strong>⚠ Seguridad:</strong> Elimina este archivo después de usarlo.</div>
</body></html>
