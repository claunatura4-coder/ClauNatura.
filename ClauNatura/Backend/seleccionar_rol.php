<?php
// seleccionar_rol.php
if(session_status()===PHP_SESSION_NONE) session_start();
$rolesValidos=['ADMIN','VENDEDOR','INVENTARIO'];
$rol=$_GET['rol']??'';
if(!in_array($rol,$rolesValidos,true)){header('Location: index.php');exit;}
$_SESSION['rol_seleccionado']=$rol;
header('Location: pin.php');exit;
