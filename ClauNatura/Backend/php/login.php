<?php
// php/login.php — Procesa autenticación
require_once 'includes/conexion.php';
if(session_status()===PHP_SESSION_NONE) session_start();
if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location: ../index.php');exit;}

$rol=trim($_POST['rol']??'');
$pin=trim($_POST['pin']??'');
$rolesValidos=['ADMIN','VENDEDOR','INVENTARIO'];

function rError(string $msg,string $rol):void{
  $_SESSION['error_login']=$msg;
  $_SESSION['rol_seleccionado']=$rol;
  header('Location: ../pin.php');exit;
}

if(!in_array($rol,$rolesValidos,true)) rError('Rol no válido.',$rol);
if(!strlen($pin))                      rError('Ingresa tu PIN.',$rol);
if(!ctype_digit($pin))                 rError('El PIN solo debe contener números.',$rol);

if(($_SESSION['intentos']??0)>=3)      rError('Acceso bloqueado por demasiados intentos.',$rol);

try{
  $pdo=conectar();
  $st=$pdo->prepare('SELECT id_usuario,nombre_usuario,rol,pin FROM usuario WHERE rol=:rol AND activo=1 LIMIT 1');
  $st->execute([':rol'=>$rol]);
  $u=$st->fetch();
}catch(PDOException $e){
  rError('Error de base de datos. Intenta de nuevo.',$rol);
}

if(!$u||!password_verify($pin,$u['pin'])){
  $_SESSION['intentos']=($_SESSION['intentos']??0)+1;
  $rest=max(0,3-$_SESSION['intentos']);
  rError($_SESSION['intentos']>=3?'Acceso bloqueado. Contacta al administrador.':"PIN incorrecto. Intentos restantes: $rest",$rol);
}

// Éxito
session_regenerate_id(true);
$_SESSION['usuario_id']    =$u['id_usuario'];
$_SESSION['nombre_usuario']=$u['nombre_usuario'];
$_SESSION['rol']           =$u['rol'];
$_SESSION['intentos']      =0;
unset($_SESSION['error_login'],$_SESSION['rol_seleccionado']);
header('Location: menu.php');exit;
