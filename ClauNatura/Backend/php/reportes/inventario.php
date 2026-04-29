<?php
// php/reportes/inventario.php — I-23
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol('ADMIN');
$base=base_url();
$pdo=conectar();
$prods=$pdo->query("SELECT * FROM producto ORDER BY nombre_producto")->fetchAll();
$valorTotal=array_sum(array_map(fn($p)=>$p['stock']*$p['precio'],$prods));
$bajo=array_filter($prods,fn($p)=>$p['stock']<$p['stock_minimo']);
?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reporte Inventario — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
</head><body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar"><h1>📦 Reporte de Inventario</h1></div>
  <div class="main-body">
    <div class="grid-metricas">
      <div class="metrica"><div class="metrica-label">Productos</div><div class="metrica-valor"><?=count($prods)?></div></div>
      <div class="metrica"><div class="metrica-label">Valor total</div><div class="metrica-valor">$<?=number_format($valorTotal,2)?></div></div>
      <div class="metrica"><div class="metrica-label">Stock bajo</div><div class="metrica-valor" style="color:var(--rojo)"><?=count($bajo)?></div></div>
    </div>
    <div class="card">
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>Código</th><th>Producto</th><th>Stock</th><th>Mín</th><th>Precio</th><th>Valor existencia</th><th>Estado</th></tr></thead>
          <tbody>
          <?php foreach($prods as $p): $esBajo=$p['stock']<$p['stock_minimo'];?>
          <tr>
            <td><code><?=htmlspecialchars($p['codigo_producto'])?></code></td>
            <td><?=htmlspecialchars($p['nombre_producto'])?></td>
            <td style="color:<?=$esBajo?'var(--rojo)':'var(--verde)'?>;font-weight:700"><?=$p['stock']?></td>
            <td><?=$p['stock_minimo']?></td>
            <td>$<?=number_format($p['precio'],2)?></td>
            <td><strong>$<?=number_format($p['stock']*$p['precio'],2)?></strong></td>
            <td><span class="badge <?=$esBajo?'badge-bajo':'badge-ok'?>"><?=$esBajo?'⚠ Bajo':'✓ OK'?></span></td>
          </tr>
          <?php endforeach;?>
          <tr style="background:var(--azul-claro)"><td colspan="5"><strong>VALOR TOTAL DEL INVENTARIO</strong></td><td colspan="2"><strong>$<?=number_format($valorTotal,2)?></strong></td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <footer class="footer-sistema">Claunatura &mdash; 2026</footer>
</div></div>
</body></html>
