<?php
// php/clientes/eliminar.php
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol('ADMIN');
$pdo=conectar();
$id=intval($_GET['id']??0);
if(!$id){header('Location: lista.php');exit;}
$chk=$pdo->prepare("SELECT COUNT(*) FROM venta WHERE id_cliente=:id");
$chk->execute([':id'=>$id]);
if($chk->fetchColumn()>0){
  $pdo->prepare("UPDATE cliente SET activo=0 WHERE id_cliente=:id")->execute([':id'=>$id]);
  $_SESSION['msg']='El cliente tiene ventas registradas y fue desactivado en lugar de eliminado.';
}else{
  $pdo->prepare("DELETE FROM cliente WHERE id_cliente=:id")->execute([':id'=>$id]);
  $_SESSION['msg']='Cliente eliminado correctamente.';
}
header('Location: lista.php');exit;
