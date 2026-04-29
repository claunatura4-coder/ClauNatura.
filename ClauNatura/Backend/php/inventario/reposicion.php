<?php
// php/inventario/reposicion.php — I-16 y I-17: Alertas y lista de compra
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol(['INVENTARIO','ADMIN']);
$base=base_url();
$pdo=conectar();
$errores=[];

if($_SERVER['REQUEST_METHOD']==='POST'){
  $pid=intval($_POST['id_producto']??0);
  $cant=intval($_POST['cantidad_pedido']??0);
  $prov=intval($_POST['id_proveedor']??0)||null;
  if($cant<=0){ $errores[]='La cantidad debe ser mayor a 0.'; }
  else{
    // Verificar que no hay pedido PENDIENTE para el mismo producto
    $chk=$pdo->prepare("SELECT id_pedido_repo FROM pedido_reposicion WHERE id_producto=:p AND estado_pedido='PENDIENTE'");
    $chk->execute([':p'=>$pid]);
    if($chk->fetch()){ $errores[]='Ya existe un pedido pendiente para ese producto.'; }
    else{
      $pdo->prepare("INSERT INTO pedido_reposicion(id_producto,id_proveedor,cantidad_pedido) VALUES(:p,:pr,:c)")
          ->execute([':p'=>$pid,':pr'=>$prov,':c'=>$cant]);
      $_SESSION['msg']='Pedido de reposición generado.';
      header('Location: reposicion.php');exit;
    }
  }
}

// Productos bajo mínimo
$bajos=$pdo->query("SELECT p.*,pr.id_pedido_repo FROM producto p LEFT JOIN pedido_reposicion pr ON pr.id_producto=p.id_producto AND pr.estado_pedido='PENDIENTE' WHERE p.stock<p.stock_minimo ORDER BY p.nombre_producto")->fetchAll();
// Pedidos pendientes
$pedidos=$pdo->query("SELECT pr.*,p.nombre_producto,p.codigo_producto,pv.nombre_proveedor FROM pedido_reposicion pr JOIN producto p ON p.id_producto=pr.id_producto LEFT JOIN proveedor pv ON pv.id_proveedor=pr.id_proveedor WHERE pr.estado_pedido='PENDIENTE' ORDER BY pr.fecha_pedido DESC")->fetchAll();
$proveedores=$pdo->query("SELECT * FROM proveedor WHERE activo=1 ORDER BY nombre_proveedor")->fetchAll();
$msg=$_SESSION['msg']??''; unset($_SESSION['msg']);
?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reposición — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
</head><body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar"><h1>⚠️ Control de Reposición</h1></div>
  <div class="main-body">
    <?php if($msg):?><div class="alerta alerta-exito"><?=htmlspecialchars($msg)?></div><?php endif;?>
    <?php if($errores):?><div class="alerta alerta-error"><?=implode('<br>',$errores)?></div><?php endif;?>

    <!-- I-16: Alertas de bajo stock -->
    <div class="card" style="margin-bottom:1.4rem">
      <div class="card-header"><h2>⚠️ Productos por debajo del mínimo (<?=count($bajos)?>)</h2></div>
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>Código</th><th>Producto</th><th>Stock</th><th>Mínimo</th><th>Faltante</th><th>Estado pedido</th><th>Acción</th></tr></thead>
          <tbody>
          <?php if(empty($bajos)):?>
          <tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--verde)">✅ Todos los productos tienen stock suficiente</td></tr>
          <?php else: foreach($bajos as $p): $faltante=$p['stock_minimo']-$p['stock'];?>
          <tr>
            <td><code><?=htmlspecialchars($p['codigo_producto'])?></code></td>
            <td><strong><?=htmlspecialchars($p['nombre_producto'])?></strong></td>
            <td><strong style="color:var(--rojo)"><?=$p['stock']?></strong></td>
            <td><?=$p['stock_minimo']?></td>
            <td><span class="badge badge-bajo">-<?=$faltante?></span></td>
            <td><?=$p['id_pedido_repo']?"<span class='badge badge-pendiente'>Pedido activo</span>":"<span class='badge' style='background:#F1F5F9;color:var(--gris-txt)'>Sin pedido</span>"?></td>
            <td>
              <?php if(!$p['id_pedido_repo']):?>
              <button class="btn btn-primario btn-sm" onclick="abrirModal(<?=$p['id_producto']?>,<?=$faltante?>,<?=json_encode($p['nombre_producto'])?>)">📋 Generar pedido</button>
              <?php else:?>
              <span style="font-size:.78rem;color:var(--gris-txt)">Pedido en curso</span>
              <?php endif;?>
            </td>
          </tr>
          <?php endforeach; endif;?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- I-17: Lista de compra -->
    <div class="card">
      <div class="card-header"><h2>📋 Lista de Compra Automática (<?=count($pedidos)?>)</h2></div>
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>Código</th><th>Producto</th><th>Cantidad pedida</th><th>Proveedor</th><th>Fecha pedido</th><th>Estado</th></tr></thead>
          <tbody>
          <?php if(empty($pedidos)):?>
          <tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--gris-txt)">No hay pedidos de reposición pendientes</td></tr>
          <?php else: foreach($pedidos as $p):?>
          <tr>
            <td><code><?=htmlspecialchars($p['codigo_producto'])?></code></td>
            <td><strong><?=htmlspecialchars($p['nombre_producto'])?></strong></td>
            <td><strong><?=$p['cantidad_pedido']?> unidades</strong></td>
            <td><?=htmlspecialchars($p['nombre_proveedor']??'—')?></td>
            <td><?=date('d/m/Y',strtotime($p['fecha_pedido']))?></td>
            <td><span class="badge badge-pendiente"><?=$p['estado_pedido']?></span></td>
          </tr>
          <?php endforeach; endif;?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <footer class="footer-sistema">Claunatura &mdash; 2026</footer>
</div></div>

<!-- Modal generar pedido -->
<div class="modal-overlay oculto" id="modalPedido">
  <div class="modal">
    <div class="modal-header">
      <h2>📋 Generar Pedido de Reposición</h2>
      <button class="modal-cerrar" onclick="cerrarModal()">✕</button>
    </div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="id_producto" id="mPid">
        <p id="mNombre" style="font-weight:600;color:var(--azul-oscuro);margin-bottom:1rem"></p>
        <div class="form-grupo">
          <label>Cantidad a pedir *</label>
          <input class="form-control" type="number" name="cantidad_pedido" id="mCant" min="1" required>
        </div>
        <div class="form-grupo">
          <label>Proveedor (opcional)</label>
          <select name="id_proveedor" class="form-control">
            <option value="">— Sin asignar —</option>
            <?php foreach($proveedores as $pv):?>
            <option value="<?=$pv['id_proveedor']?>"><?=htmlspecialchars($pv['nombre_proveedor'])?></option>
            <?php endforeach;?>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secundario" onclick="cerrarModal()">Cancelar</button>
        <button type="submit" class="btn btn-exito">✅ Generar Pedido</button>
      </div>
    </form>
  </div>
</div>
<script>
function abrirModal(pid,cant,nombre){
  document.getElementById('mPid').value=pid;
  document.getElementById('mCant').value=cant;
  document.getElementById('mNombre').textContent='Producto: '+nombre;
  document.getElementById('modalPedido').classList.remove('oculto');
}
function cerrarModal(){ document.getElementById('modalPedido').classList.add('oculto'); }
document.getElementById('modalPedido').addEventListener('click',e=>{ if(e.target===e.currentTarget)cerrarModal(); });
</script>
</body></html>
