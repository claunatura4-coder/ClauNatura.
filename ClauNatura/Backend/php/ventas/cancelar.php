<?php
// php/ventas/cancelar.php — Cancelar venta y revertir stock
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol(['VENDEDOR','ADMIN']);

$id = intval($_GET['id'] ?? 0);
if(!$id){ header('Location: comprobantes.php'); exit; }

$pdo = conectar();

// Verificar que la venta existe y está COMPLETADA
$stV = $pdo->prepare("SELECT * FROM venta WHERE id_venta=:id AND estado_venta='COMPLETADA'");
$stV->execute([':id' => $id]);
$venta = $stV->fetch();

if(!$venta){
  $_SESSION['msg_error'] = 'La venta no existe o ya fue cancelada.';
  header('Location: comprobantes.php'); exit;
}

// Verificar que no tenga pagos registrados
$stP = $pdo->prepare("SELECT COALESCE(SUM(monto_pago),0) AS pagado FROM pago WHERE id_venta=:id");
$stP->execute([':id' => $id]);
$pagado = floatval($stP->fetchColumn());
if($pagado > 0){
  $_SESSION['msg_error'] = 'No se puede cancelar una venta que ya tiene pagos registrados.';
  header('Location: comprobante.php?id='.$id); exit;
}

try {
  $pdo->beginTransaction();

  // Obtener detalle de la venta para revertir stock
  $stDet = $pdo->prepare("SELECT id_producto, cantidad FROM detalle_venta WHERE id_venta=:id");
  $stDet->execute([':id' => $id]);
  $detalles = $stDet->fetchAll();

  // Revertir stock: sumar de nuevo la cantidad a cada producto
  foreach($detalles as $d){
    $pdo->prepare("UPDATE producto SET stock = stock + :cant WHERE id_producto = :pid")
        ->execute([':cant' => $d['cantidad'], ':pid' => $d['id_producto']]);

    // Registrar en bitácora de ajuste_inventario
    $pdo->prepare("INSERT INTO ajuste_inventario
      (id_producto, id_usuario, tipo_ajuste, cantidad_ajuste, motivo)
      VALUES(:p, :u, 'ENTRADA', :c, :m)")
      ->execute([
        ':p' => $d['id_producto'],
        ':u' => $_SESSION['usuario_id'],
        ':c' => $d['cantidad'],
        ':m' => 'Devolución por cancelación de venta V-'.str_pad($id,6,'0',STR_PAD_LEFT)
      ]);
  }

  // Cancelar la venta
  $pdo->prepare("UPDATE venta SET estado_venta='CANCELADA' WHERE id_venta=:id")
      ->execute([':id' => $id]);

  $pdo->commit();
  $_SESSION['msg'] = 'Venta V-'.str_pad($id,6,'0',STR_PAD_LEFT).' cancelada. El stock fue revertido automáticamente.';
  header('Location: comprobantes.php'); exit;

} catch(Exception $e){
  $pdo->rollBack();
  $_SESSION['msg_error'] = 'Error al cancelar: '.$e->getMessage();
  header('Location: comprobante.php?id='.$id); exit;
}
