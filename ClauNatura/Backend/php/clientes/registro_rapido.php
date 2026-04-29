<?php
// php/clientes/registro_rapido.php
// Registro rápido de cliente — accesible por Vendedor y Admin
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol(['VENDEDOR','ADMIN']);
$pdo=conectar();
$resultado=['ok'=>false,'mensaje'=>'','cliente'=>null];

if($_SERVER['REQUEST_METHOD']==='POST'){
  $nombre=trim($_POST['nombre_cliente']??'');
  $correo=trim($_POST['correo']??'');
  $tel=trim($_POST['telefono']??'');

  if(!$nombre){ $resultado['mensaje']='El nombre es obligatorio.'; }
  elseif(!$correo){ $resultado['mensaje']='El correo es obligatorio.'; }
  elseif(!filter_var($correo,FILTER_VALIDATE_EMAIL)){ $resultado['mensaje']='El correo no tiene formato válido.'; }
  else{
    // Verificar duplicado
    $chk=$pdo->prepare("SELECT id_cliente,nombre_cliente FROM cliente WHERE correo=:c");
    $chk->execute([':c'=>$correo]);
    $existe=$chk->fetch();
    if($existe){
      $resultado['mensaje']='Ya existe un cliente con ese correo.';
      $resultado['cliente']=$existe; // Devolver el existente
      $resultado['ok']=true; // Permitir usar el existente
    }else{
      $pdo->prepare("INSERT INTO cliente(nombre_cliente,correo,telefono,activo) VALUES(:n,:c,:t,1)")
          ->execute([':n'=>$nombre,':c'=>$correo,':t'=>$tel?:null]);
      $id=$pdo->lastInsertId();
      $resultado['ok']=true;
      $resultado['mensaje']='Cliente registrado correctamente.';
      $resultado['cliente']=['id_cliente'=>$id,'nombre_cliente'=>$nombre,'correo'=>$correo];
    }
  }
  header('Content-Type: application/json');
  echo json_encode($resultado);
  exit;
}
