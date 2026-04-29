<?php
// php/pagos/saldos.php — Consulta de saldos pendientes por cliente
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol(['VENDEDOR','ADMIN']);
$base=base_url();
$pdo=conectar();

$busq=trim($_GET['q']??'');

// Siempre carga TODOS los clientes
$stTodos=$pdo->query("
  SELECT
    c.id_cliente, c.nombre_cliente, c.correo, c.telefono,
    COUNT(DISTINCT v.id_venta)                           AS total_ventas,
    COALESCE(SUM(v.total),0)                             AS monto_total,
    COALESCE(SUM(pg.pagado),0)                           AS monto_pagado,
    COALESCE(SUM(v.total),0)-COALESCE(SUM(pg.pagado),0) AS saldo_pendiente
  FROM cliente c
  LEFT JOIN venta v ON v.id_cliente=c.id_cliente AND v.estado_venta='COMPLETADA'
  LEFT JOIN (
    SELECT id_venta, SUM(monto_pago) AS pagado FROM pago GROUP BY id_venta
  ) pg ON pg.id_venta=v.id_venta
  WHERE c.activo=1
  GROUP BY c.id_cliente
  ORDER BY saldo_pendiente DESC, c.nombre_cliente
");
$todosClientes=$stTodos->fetchAll();

// Si hay búsqueda, filtrar sobre la lista ya cargada
if($busq){
  $busqLower=mb_strtolower($busq,'UTF-8');
  $clientes=array_values(array_filter($todosClientes, function($c) use($busqLower){
    return str_contains(mb_strtolower($c['nombre_cliente'],'UTF-8'), $busqLower)
        || str_contains(mb_strtolower($c['correo'],'UTF-8'), $busqLower)
        || str_contains((string)$c['id_cliente'], $busqLower);
  }));
}else{
  $clientes=$todosClientes;
}

// Detalle de ventas de un cliente específico
$detalle=null;
$clienteDetalle=null;
$idVer=intval($_GET['ver']??0);
if($idVer){
  $stC=$pdo->prepare("SELECT * FROM cliente WHERE id_cliente=:id AND activo=1");
  $stC->execute([':id'=>$idVer]);
  $clienteDetalle=$stC->fetch();

  if($clienteDetalle){
    $stV=$pdo->prepare("
      SELECT
        v.*,
        COALESCE(SUM(p.monto_pago),0)         AS pagado,
        v.total-COALESCE(SUM(p.monto_pago),0) AS saldo,
        GROUP_CONCAT(pr.nombre_producto,' x',dv.cantidad ORDER BY pr.nombre_producto SEPARATOR ', ') AS productos
      FROM venta v
      LEFT JOIN pago p           ON p.id_venta=v.id_venta
      LEFT JOIN detalle_venta dv ON dv.id_venta=v.id_venta
      LEFT JOIN producto pr      ON pr.id_producto=dv.id_producto
      WHERE v.id_cliente=:id AND v.estado_venta='COMPLETADA'
      GROUP BY v.id_venta
      ORDER BY v.fecha_venta DESC
    ");
    $stV->execute([':id'=>$idVer]);
    $detalle=$stV->fetchAll();
  }
}
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Saldos de Clientes — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
<style>
.saldo-cero  {color:var(--v2);font-weight:700}
.saldo-deuda {color:var(--rojo);font-weight:700}
.cliente-card{
  background:#fff;border:1px solid var(--gris-md);border-radius:var(--radio-lg);
  padding:1rem 1.3rem;display:flex;align-items:center;justify-content:space-between;
  gap:1rem;flex-wrap:wrap;margin-bottom:.7rem;
  transition:var(--trans);box-shadow:var(--sombra-sm);
}
.cliente-card:hover{box-shadow:var(--sombra-md);border-color:var(--v3)}
.cliente-info{flex:1;min-width:160px}
.cliente-nombre{font-size:.97rem;font-weight:700;color:var(--v1)}
.cliente-sub{font-size:.75rem;color:var(--gris-txt);margin-top:.15rem}
.cliente-nums{display:flex;gap:1.2rem;align-items:center;flex-wrap:wrap}
.num-bloque{text-align:center}
.num-label{font-size:.65rem;color:var(--gris-txt);text-transform:uppercase;letter-spacing:.05em;font-weight:600}
.num-valor{font-size:1rem;font-weight:700;color:var(--v1);display:block;margin-top:.1rem}
.buscador-grande{
  display:flex;gap:.6rem;align-items:center;
  background:#fff;border:1.5px solid var(--gris-md);border-radius:var(--radio-lg);
  padding:.6rem 1rem;box-shadow:var(--sombra-sm);margin-bottom:1rem;
}
.buscador-grande input{
  flex:1;border:none;outline:none;font-size:.97rem;
  font-family:inherit;color:var(--texto);background:transparent;
}
.buscador-grande input::placeholder{color:var(--gris-txt)}
.buscador-grande button{
  background:var(--v2);color:#fff;border:none;border-radius:var(--radio);
  padding:.42rem .9rem;font-size:.86rem;font-weight:600;cursor:pointer;
  font-family:inherit;transition:var(--trans);white-space:nowrap;
}
.buscador-grande button:hover{background:var(--v1)}
.alerta-saldo{background:#FEF2F2;border-left:4px solid var(--rojo);border-radius:var(--radio);padding:.75rem 1rem;font-size:.86rem;color:var(--rojo);margin-bottom:1rem;font-weight:600}
.sin-deuda{background:var(--vs);border-left:4px solid var(--v3);border-radius:var(--radio);padding:.75rem 1rem;font-size:.86rem;color:var(--v1);margin-bottom:1rem;font-weight:600}
</style>
</head>
<body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar">
    <h1>💰 Saldos de Clientes</h1>
    <div class="topbar-right">
      <span class="badge-usuario" style="background:<?=colorRol()?>"><?=nombreRol()?></span>
    </div>
  </div>
  <div class="main-body">

    <!-- Buscador -->
    <form method="GET">
      <?php if($idVer):?><input type="hidden" name="ver" value="<?=$idVer?>"><?php endif;?>
      <div class="buscador-grande">
        <span style="font-size:1.1rem">🔍</span>
        <input type="text" name="q"
               value="<?=htmlspecialchars($busq)?>"
               placeholder="Busca por nombre, correo o número de cliente..."
               autocomplete="off">
        <button type="submit">Buscar</button>
        <?php if($busq):?>
        <a href="saldos.php" class="btn btn-secundario btn-sm">✕ Todos</a>
        <?php endif;?>
      </div>
    </form>

    <!-- Contador de resultados -->
    <p style="font-size:.8rem;color:var(--gris-txt);margin-bottom:.9rem">
      <?php if($busq):?>
        <strong><?=count($clientes)?></strong> resultado(s) para "<em><?=htmlspecialchars($busq)?></em>"
      <?php else:?>
        <strong><?=count($clientes)?></strong> cliente(s) — ordenados por mayor saldo pendiente
      <?php endif;?>
    </p>

    <!-- Lista de clientes -->
    <?php if(empty($clientes)): ?>
    <div style="text-align:center;padding:2.5rem;color:var(--gris-txt)">
      <div style="font-size:2.5rem;margin-bottom:.6rem">😕</div>
      <p style="font-weight:600;color:var(--v1)">No se encontró ningún cliente</p>
      <p style="font-size:.85rem;margin-top:.3rem">Intenta con otro nombre o correo.</p>
    </div>
    <?php else: foreach($clientes as $c):
      $saldo=floatval($c['saldo_pendiente']);
      $tieneDeuda=$saldo>0.009;
    ?>
    <div class="cliente-card">
      <div class="cliente-info">
        <div class="cliente-nombre">
          <?=htmlspecialchars($c['nombre_cliente'])?>
          <span style="font-size:.7rem;color:var(--gris-txt);font-weight:400;margin-left:.4rem">
            CL-<?=str_pad($c['id_cliente'],3,'0',STR_PAD_LEFT)?>
          </span>
        </div>
        <div class="cliente-sub">
          <?=htmlspecialchars($c['correo'])?>
          <?php if($c['telefono']):?>&nbsp;·&nbsp;<?=htmlspecialchars($c['telefono'])?><?php endif;?>
        </div>
      </div>
      <div class="cliente-nums">
        <div class="num-bloque">
          <span class="num-label">Compras</span>
          <span class="num-valor"><?=$c['total_ventas']?></span>
        </div>
        <div class="num-bloque">
          <span class="num-label">Total</span>
          <span class="num-valor">$<?=number_format($c['monto_total'],2)?></span>
        </div>
        <div class="num-bloque">
          <span class="num-label">Pagado</span>
          <span class="num-valor" style="color:var(--v2)">$<?=number_format($c['monto_pagado'],2)?></span>
        </div>
        <div class="num-bloque">
          <span class="num-label">Saldo pendiente</span>
          <span class="num-valor <?=$tieneDeuda?'saldo-deuda':'saldo-cero'?>">
            $<?=number_format($saldo,2)?>
          </span>
        </div>
        <div style="display:flex;gap:.45rem;align-items:center">
          <a href="saldos.php?q=<?=urlencode($busq)?>&ver=<?=$c['id_cliente']?>"
             class="btn btn-outline btn-sm">📋 Detalle</a>
          <?php if($tieneDeuda):?>
          <a href="registrar.php?cliente=<?=$c['id_cliente']?>"
             class="btn btn-primario btn-sm">💳 Cobrar</a>
          <?php endif;?>
        </div>
      </div>
    </div>
    <?php endforeach; endif;?>

    <!-- Detalle de un cliente específico -->
    <?php if($clienteDetalle && $detalle!==null):
      $totalDeuda=array_sum(array_column($detalle,'saldo'));
      $totalPagado=array_sum(array_column($detalle,'pagado'));
      $totalCompras=array_sum(array_column($detalle,'total'));
    ?>
    <div class="card" style="margin-top:1.3rem">
      <div class="card-header">
        <div>
          <h2>📋 Detalle — <?=htmlspecialchars($clienteDetalle['nombre_cliente'])?></h2>
          <p style="font-size:.76rem;color:var(--gris-txt);margin-top:.2rem">
            <?=htmlspecialchars($clienteDetalle['correo'])?>
            <?php if($clienteDetalle['telefono']):?>· <?=htmlspecialchars($clienteDetalle['telefono'])?><?php endif;?>
          </p>
        </div>
        <a href="saldos.php?q=<?=urlencode($busq)?>" class="btn btn-secundario btn-sm">← Volver</a>
      </div>

      <!-- Resumen del cliente -->
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:.8rem;padding:1rem 1.3rem;border-bottom:1px solid var(--gris-md)">
        <div class="metrica">
          <div class="metrica-label">Total comprado</div>
          <div class="metrica-valor">$<?=number_format($totalCompras,2)?></div>
        </div>
        <div class="metrica">
          <div class="metrica-label">Total pagado</div>
          <div class="metrica-valor" style="color:var(--v2)">$<?=number_format($totalPagado,2)?></div>
        </div>
        <div class="metrica">
          <div class="metrica-label">Saldo pendiente</div>
          <div class="metrica-valor" style="color:<?=$totalDeuda>0.009?'var(--rojo)':'var(--v2)'?>">
            $<?=number_format($totalDeuda,2)?>
          </div>
        </div>
      </div>

      <div style="padding:.9rem 1.3rem 0">
        <?php if($totalDeuda>0.009):?>
        <div class="alerta-saldo">⚠ Saldo pendiente de $<?=number_format($totalDeuda,2)?></div>
        <?php else:?>
        <div class="sin-deuda">✅ Cliente al corriente — sin saldo pendiente</div>
        <?php endif;?>
      </div>

      <!-- Tabla de ventas -->
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead>
            <tr><th>#Venta</th><th>Fecha</th><th>Productos</th><th>Total</th><th>Pagado</th><th>Saldo</th><th>Acción</th></tr>
          </thead>
          <tbody>
          <?php if(empty($detalle)):?>
          <tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--gris-txt)">Este cliente no tiene ventas registradas</td></tr>
          <?php else: foreach($detalle as $v):
            $s=floatval($v['saldo']);
          ?>
          <tr>
            <td><strong>V-<?=str_pad($v['id_venta'],6,'0',STR_PAD_LEFT)?></strong></td>
            <td><?=date('d/m/Y',strtotime($v['fecha_venta']))?></td>
            <td style="font-size:.76rem;max-width:180px;color:var(--gris-txt)"><?=htmlspecialchars($v['productos']??'—')?></td>
            <td>$<?=number_format($v['total'],2)?></td>
            <td style="color:var(--v2)">$<?=number_format($v['pagado'],2)?></td>
            <td class="<?=$s>0.009?'saldo-deuda':'saldo-cero'?>">$<?=number_format($s,2)?></td>
            <td>
              <?php if($s>0.009):?>
              <a href="registrar.php?id_venta=<?=$v['id_venta']?>" class="btn btn-primario btn-sm">💳 Pagar</a>
              <?php else:?>
              <span class="badge badge-ok">✓ Liquidada</span>
              <?php endif;?>
            </td>
          </tr>
          <?php endforeach; endif;?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif;?>

  </div>
  <footer class="footer-sistema">Claunatura &mdash; 2026</footer>
</div></div>
</body>
</html>
