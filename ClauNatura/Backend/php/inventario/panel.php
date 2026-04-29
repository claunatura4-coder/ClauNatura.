<?php
// php/inventario/panel.php — Panel de inventario con filtro por categoría
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol(['INVENTARIO','ADMIN']);
$base=base_url();
$pdo=conectar();

$busq=$_GET['q']??'';
$filtCat=intval($_GET['cat']??0);

$where="WHERE 1=1";
$params=[];
if($busq){
  $where.=" AND (p.nombre_producto LIKE :q1 OR p.codigo_producto LIKE :q2)";
  $params[':q1']="%$busq%";
  $params[':q2']="%$busq%";
}
if($filtCat){
  $where.=" AND p.id_categoria=:cat";
  $params[':cat']=$filtCat;
}

$st=$pdo->prepare("
  SELECT p.*,c.nombre_categoria
  FROM producto p
  LEFT JOIN categoria c ON c.id_categoria=p.id_categoria
  $where
  ORDER BY c.nombre_categoria, p.nombre_producto
");
$st->execute($params);
$prods=$st->fetchAll();
$categorias=$pdo->query("SELECT * FROM categoria WHERE activo=1 ORDER BY nombre_categoria")->fetchAll();

// Stats
$stAll=$pdo->query("SELECT stock,stock_minimo,precio FROM producto")->fetchAll();
$bajo=array_filter($stAll,fn($p)=>$p['stock']<$p['stock_minimo']);
$valorTotal=array_sum(array_map(fn($p)=>$p['stock']*$p['precio'],$stAll));
$msg=$_SESSION['msg']??''; unset($_SESSION['msg']);
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Inventario — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
</head>
<body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar">
    <h1>📦 Inventario</h1>
    <div class="topbar-right">
      <a href="registrar.php" class="btn btn-exito btn-sm">+ Producto</a>
      <a href="ajustar.php" class="btn btn-primario btn-sm">⚖ Ajustar Stock</a>
    </div>
  </div>
  <div class="main-body">
    <?php if($msg):?><div class="alerta alerta-exito"><?=htmlspecialchars($msg)?></div><?php endif;?>
    <?php if(count($bajo)>0):?>
    <div class="alerta alerta-warning">⚠ <strong><?=count($bajo)?> producto(s)</strong> con stock bajo. <a href="reposicion.php" style="color:var(--v1);font-weight:700">Ver reposición →</a></div>
    <?php endif;?>

    <!-- Métricas -->
    <div class="grid-metricas">
      <div class="metrica"><div class="metrica-label">Total Productos</div><div class="metrica-valor"><?=count($stAll)?></div></div>
      <div class="metrica"><div class="metrica-label">Stock Bajo</div><div class="metrica-valor" style="color:var(--rojo)"><?=count($bajo)?></div></div>
      <div class="metrica"><div class="metrica-label">Valor Inventario</div><div class="metrica-valor">$<?=number_format($valorTotal,2)?></div></div>
      <div class="metrica"><div class="metrica-label">Categorías</div><div class="metrica-valor"><?=count($categorias)?></div></div>
    </div>

    <!-- Filtros -->
    <form method="GET" style="margin-bottom:1rem">
      <div style="display:flex;gap:.6rem;flex-wrap:wrap;align-items:center">
        <div class="buscador">
          <input type="text" name="q" placeholder="Buscar producto..." value="<?=htmlspecialchars($busq)?>" style="width:220px">
        </div>
        <select class="form-control" name="cat" style="width:200px" onchange="this.form.submit()">
          <option value="">— Todas las categorías —</option>
          <?php foreach($categorias as $c):?>
          <option value="<?=$c['id_categoria']?>" <?=$filtCat===$c['id_categoria']?'selected':''?>>
            <?=htmlspecialchars($c['nombre_categoria'])?>
          </option>
          <?php endforeach;?>
        </select>
        <button type="submit" class="btn btn-primario btn-sm">🔍 Filtrar</button>
        <?php if($busq||$filtCat):?>
        <a href="panel.php" class="btn btn-secundario btn-sm">✕ Limpiar</a>
        <?php endif;?>
      </div>
    </form>

    <!-- Tabla -->
    <div class="card">
      <div class="card-header">
        <h2>Productos <?php if($filtCat): foreach($categorias as $c) if($c['id_categoria']===$filtCat) echo '— '.htmlspecialchars($c['nombre_categoria']); endif;?></h2>
        <span style="font-size:.8rem;color:var(--gris-txt)"><?=count($prods)?> resultado(s)</span>
      </div>
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead>
            <tr><th>Código</th><th>Producto</th><th>Categoría</th><th>Stock</th><th>Mín</th><th>Precio</th><th>Estado</th><th>Acciones</th></tr>
          </thead>
          <tbody>
          <?php if(empty($prods)):?>
          <tr><td colspan="8" style="text-align:center;padding:2rem;color:var(--gris-txt)">No hay productos con esos filtros</td></tr>
          <?php else: foreach($prods as $p): $bajo=$p['stock']<$p['stock_minimo'];?>
          <tr>
            <td><code><?=htmlspecialchars($p['codigo_producto'])?></code></td>
            <td><strong><?=htmlspecialchars($p['nombre_producto'])?></strong></td>
            <td>
              <?php if($p['nombre_categoria']):?>
              <span class="badge" style="background:var(--vs);color:var(--v1)"><?=htmlspecialchars($p['nombre_categoria'])?></span>
              <?php else:?><span style="color:var(--gris-txt);font-size:.78rem">Sin categoría</span><?php endif;?>
            </td>
            <td><strong style="color:<?=$bajo?'var(--rojo)':'var(--v2)'?>"><?=$p['stock']?></strong></td>
            <td><?=$p['stock_minimo']?></td>
            <td>$<?=number_format($p['precio'],2)?></td>
            <td><span class="badge <?=$bajo?'badge-bajo':'badge-ok'?>"><?=$bajo?'⚠ Bajo':'✓ OK'?></span></td>
            <td style="white-space:nowrap">
              <a href="registrar.php?id=<?=$p['id_producto']?>" class="btn btn-secundario btn-sm">✏️</a>
              <a href="ajustar.php?id=<?=$p['id_producto']?>" class="btn btn-outline btn-sm">⚖</a>
            </td>
          </tr>
          <?php endforeach; endif;?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <footer class="footer-sistema">Claunatura &mdash; 2026</footer>
</div></div>
</body>
</html>
