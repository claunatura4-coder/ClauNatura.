<?php
// php/includes/auth.php
if(session_status()===PHP_SESSION_NONE) session_start();

function requireLogin():void{
  if(empty($_SESSION['usuario_id'])){header('Location: '.base_url().'index.php');exit;}
}
function requireRol(string|array $roles):void{
  requireLogin();
  $r=is_array($roles)?$roles:[$roles];
  if(!in_array($_SESSION['rol']??'',$r,true)){header('Location: '.base_url().'php/menu.php');exit;}
}
function cerrarSesion():void{
  session_unset();session_destroy();
  header('Location: '.base_url().'index.php');exit;
}
function nombreRol():string{
  return match($_SESSION['rol']??''){
    'ADMIN'=>'Administrador','VENDEDOR'=>'Vendedor','INVENTARIO'=>'Enc. Inventario',default=>'Usuario'
  };
}
function colorRol():string{
  return match($_SESSION['rol']??''){
    'ADMIN'=>'#1F3864','VENDEDOR'=>'#1B6CA8','INVENTARIO'=>'#843C0C',default=>'#555'
  };
}
function base_url():string{
  // Detecta la ruta base del proyecto dinámicamente
  $script=str_replace('\\','/',$_SERVER['SCRIPT_FILENAME']);
  $root=str_replace('\\','/',$_SERVER['DOCUMENT_ROOT']);
  $rel=str_replace($root,'',$script);
  $parts=explode('/',$rel);
  // Proyecto es la carpeta raíz (claunatura)
  return '/'.$parts[1].'/';
}
