<?php
// php/ventas/registrar.php — Registrar Venta
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol(['VENDEDOR','ADMIN']);
$base=base_url();
$pdo=conectar();
$errores=[];

if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['confirmar'])){
  $idCliente=intval($_POST['id_cliente']??0);
  $productos=json_decode($_POST['productos_json']??'[]',true);
  if(!$idCliente)       $errores[]='Selecciona un cliente.';
  if(empty($productos)) $errores[]='Agrega al menos un producto.';

  // ── REQ-1: Verificar adeudos pendientes del cliente ───────────
  if($idCliente && empty($errores)){
    $stDeuda=$pdo->prepare("
      SELECT COUNT(*) FROM venta
      WHERE id_cliente=:id
        AND estado_venta='COMPLETADA'
        AND total > COALESCE(
          (SELECT SUM(monto_pago) FROM pago WHERE id_venta=venta.id_venta), 0
        )
    ");
    $stDeuda->execute([':id'=>$idCliente]);
    if($stDeuda->fetchColumn() > 0){
      $errores[]='⚠ Cliente con adeudos pendientes. No se puede registrar nueva venta hasta que liquide su saldo.';
    }
  }
  if(empty($errores)){
    $pdo->beginTransaction();
    try{
      $total=0; $lineas=[];
      foreach($productos as $item){
        $pid=intval($item['id']); $cant=intval($item['cantidad']);
        $st=$pdo->prepare("SELECT * FROM producto WHERE id_producto=:id FOR UPDATE");
        $st->execute([':id'=>$pid]); $prod=$st->fetch();
        if(!$prod) throw new Exception("Producto no encontrado.");
        if($prod['stock']<$cant) throw new Exception("Stock insuficiente para {$prod['nombre_producto']} (disponible: {$prod['stock']}).");
        $sub=round($cant*$prod['precio'],2); $total+=$sub;
        $lineas[]=['id'=>$pid,'cant'=>$cant,'precio'=>$prod['precio'],'sub'=>$sub];
      }
      $pdo->prepare("INSERT INTO venta(id_cliente,id_usuario,total) VALUES(:c,:u,:t)")
          ->execute([':c'=>$idCliente,':u'=>$_SESSION['usuario_id'],':t'=>$total]);
      $idVenta=$pdo->lastInsertId();
      foreach($lineas as $l){
        $pdo->prepare("INSERT INTO detalle_venta(id_venta,id_producto,cantidad,precio_unitario,subtotal) VALUES(:v,:p,:c,:pu,:s)")
            ->execute([':v'=>$idVenta,':p'=>$l['id'],':c'=>$l['cant'],':pu'=>$l['precio'],':s'=>$l['sub']]);
        $pdo->prepare("UPDATE producto SET stock=stock-:c WHERE id_producto=:p")->execute([':c'=>$l['cant'],':p'=>$l['id']]);
      }
      $pdo->prepare("INSERT INTO comprobante(id_venta,total_comprobante) VALUES(:v,:t)")->execute([':v'=>$idVenta,':t'=>$total]);
      $pdo->commit();
      header("Location: comprobante.php?id=$idVenta"); exit;
    }catch(Exception $e){ $pdo->rollBack(); $errores[]='Error: '.$e->getMessage(); }
  }
}

$clientes=$pdo->query("SELECT id_cliente,nombre_cliente,correo FROM cliente WHERE activo=1 ORDER BY nombre_cliente")->fetchAll();
$prods=$pdo->query("
  SELECT p.*,COALESCE(c.nombre_categoria,'Sin categoría') AS nombre_categoria
  FROM producto p
  LEFT JOIN categoria c ON c.id_categoria=p.id_categoria
  WHERE p.stock>0
  ORDER BY c.nombre_categoria, p.nombre_producto
")->fetchAll();
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Nueva Venta — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
<style>
.venta-wrap{display:grid;grid-template-columns:1fr 360px;gap:1.2rem;align-items:start}
@media(max-width:860px){.venta-wrap{grid-template-columns:1fr}}

/* Selector de producto con búsqueda */
.sel-prod-wrap{position:relative}
.sel-busq{
  width:100%;padding:.52rem .85rem;
  border:1.5px solid var(--gris-md);border-radius:var(--radio);
  font-size:.9rem;font-family:inherit;color:var(--texto);
  background:#fff;cursor:pointer;
  display:flex;align-items:center;justify-content:space-between;gap:.5rem;
  transition:var(--trans);
}
.sel-busq:focus-within{border-color:var(--v3);box-shadow:0 0 0 3px rgba(82,183,136,.12)}
.sel-busq input{
  flex:1;border:none;outline:none;font-size:.9rem;
  font-family:inherit;color:var(--texto);background:transparent;
  cursor:text;
}
.sel-busq input::placeholder{color:var(--gris-txt)}
.sel-busq .ico-busq{color:var(--gris-txt);font-size:.9rem;flex-shrink:0}

/* Dropdown de opciones */
.sel-dropdown{
  position:absolute;top:calc(100% + 4px);left:0;right:0;
  background:#fff;border:1.5px solid var(--gris-md);
  border-radius:var(--radio-lg);
  box-shadow:var(--sombra-md);
  max-height:300px;overflow-y:auto;
  z-index:50;display:none;
}
.sel-dropdown.abierto{display:block}
.sel-grupo-label{
  padding:.45rem .9rem .25rem;
  font-size:.68rem;font-weight:700;color:var(--gris-txt);
  text-transform:uppercase;letter-spacing:.07em;
  background:var(--gris-cl);border-bottom:1px solid var(--gris-md);
  position:sticky;top:0;
}
.sel-opcion{
  padding:.6rem .9rem;display:flex;align-items:center;
  justify-content:space-between;gap:.5rem;cursor:pointer;
  transition:background .1s;font-size:.88rem;
}
.sel-opcion:hover{background:var(--vss)}
.sel-opcion.activo{background:var(--vs)}
.sel-opcion .op-nombre{flex:1;color:var(--texto);font-weight:500}
.sel-opcion .op-precio{color:var(--v2);font-weight:700;font-size:.85rem;white-space:nowrap}
.sel-opcion .op-stock{font-size:.72rem;color:var(--gris-txt);white-space:nowrap}
.sel-opcion .op-stock.bajo{color:var(--rojo);font-weight:600}
.sel-vacio{padding:1.2rem;text-align:center;color:var(--gris-txt);font-size:.85rem}

/* Info del producto seleccionado */
.prod-info-bar{
  background:var(--vs);border:1px solid var(--v3);
  border-radius:var(--radio);padding:.7rem 1rem;
  display:none;margin-top:.5rem;
  align-items:center;justify-content:space-between;gap:.8rem;flex-wrap:wrap;
}
.prod-info-bar.visible{display:flex}
.prod-info-bar .pi-nombre{font-weight:700;color:var(--v1);font-size:.9rem}
.prod-info-bar .pi-detalle{font-size:.78rem;color:var(--gris-txt);margin-top:.1rem}

/* Control de cantidad */
.cant-row{display:flex;align-items:center;gap:.55rem;margin-top:.9rem}
.cant-row label{font-size:.82rem;font-weight:700;color:var(--v1);white-space:nowrap}
.btn-cant{width:34px;height:34px;border:1.5px solid var(--v2);border-radius:8px;
  background:#fff;font-size:1.1rem;font-weight:700;color:var(--v2);
  cursor:pointer;display:flex;align-items:center;justify-content:center;transition:var(--trans)}
.btn-cant:hover{background:var(--v2);color:#fff}
.inp-cant{width:58px;text-align:center;font-size:1rem;font-weight:700;
  border:1.5px solid var(--gris-md);border-radius:8px;
  padding:.38rem;font-family:inherit;color:var(--texto)}
.inp-cant:focus{outline:none;border-color:var(--v3)}

/* Carrito */
.total-grande{font-size:1.35rem;font-weight:700;color:var(--v1);
  text-align:right;padding:.65rem 1rem;background:var(--vss);
  border-radius:var(--radio);margin-top:.5rem}
.btn-del{background:none;border:none;color:var(--rojo);
  font-size:.95rem;cursor:pointer;padding:.15rem .35rem;
  border-radius:4px;transition:var(--trans)}
.btn-del:hover{background:var(--rojo-claro)}
.link-nc{font-size:.76rem;color:var(--v2);text-decoration:underline;
  cursor:pointer;background:none;border:none;font-family:inherit;
  margin-top:.3rem;display:inline-block}
</style>
</head>
<body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar">
    <h1>🛒 Nueva Venta</h1>
    <div class="topbar-right"><span class="badge-usuario" style="background:<?=colorRol()?>"><?=nombreRol()?></span></div>
  </div>
  <div class="main-body">
    <?php if($errores):?><div class="alerta alerta-error"><?=implode('<br>',$errores)?></div><?php endif;?>

    <form method="POST" id="fVenta">
      <input type="hidden" name="confirmar" value="1">
      <input type="hidden" name="productos_json" id="productosJson" value="[]">
      <input type="hidden" name="id_cliente" id="hidCliente" value="">

      <div class="venta-wrap">
        <!-- ── Izquierda ── -->
        <div>
          <!-- Cliente -->
          <div class="card" style="margin-bottom:1rem">
            <div class="card-header"><h2>👤 Cliente</h2></div>
            <div class="card-body">
              <div class="form-grupo" style="margin-bottom:.35rem">
                <label>Selecciona el cliente *</label>
                <select class="form-control" id="selCliente"
                        onchange="document.getElementById('hidCliente').value=this.value" required>
                  <option value="">— Selecciona un cliente —</option>
                  <?php foreach($clientes as $c):?>
                  <option value="<?=$c['id_cliente']?>"><?=htmlspecialchars($c['nombre_cliente'])?> — <?=htmlspecialchars($c['correo'])?></option>
                  <?php endforeach;?>
                </select>
              </div>
              <button type="button" class="link-nc" onclick="abrirModalCliente()">+ Cliente no está en la lista — registrar ahora</button>
            </div>
          </div>

          <!-- Selector de producto -->
          <div class="card">
            <div class="card-header"><h2>📦 Agregar Producto</h2></div>
            <div class="card-body">
              <div class="form-grupo">
                <label>Busca y selecciona un producto</label>
                <div class="sel-prod-wrap" id="selWrap">
                  <div class="sel-busq" onclick="abrirDropdown()">
                    <input type="text" id="inpBusq"
                           placeholder="Escribe el nombre o categoría..."
                           autocomplete="off"
                           oninput="filtrarOpciones()"
                           onfocus="abrirDropdown()">
                    <span class="ico-busq" id="icoBusq">▼</span>
                  </div>
                  <div class="sel-dropdown" id="selDropdown">
                    <?php
                    $catActual='';
                    foreach($prods as $p):
                      if($p['nombre_categoria']!==$catActual):
                        if($catActual!=='') echo '</div>';
                        $catActual=$p['nombre_categoria'];
                        echo '<div class="sel-grupo" data-cat="'.htmlspecialchars($catActual).'">';
                        echo '<div class="sel-grupo-label">🏷 '.htmlspecialchars($catActual).'</div>';
                      endif;
                    ?>
                    <div class="sel-opcion"
                         data-id="<?=$p['id_producto']?>"
                         data-nombre="<?=htmlspecialchars($p['nombre_producto'])?>"
                         data-codigo="<?=htmlspecialchars($p['codigo_producto'])?>"
                         data-precio="<?=$p['precio']?>"
                         data-stock="<?=$p['stock']?>"
                         data-cat="<?=htmlspecialchars($p['nombre_categoria'])?>"
                         onclick="elegirProducto(this)">
                      <span class="op-nombre"><?=htmlspecialchars($p['nombre_producto'])?></span>
                      <span class="op-precio">$<?=number_format($p['precio'],2)?></span>
                      <span class="op-stock <?=$p['stock']<=$p['stock_minimo']?'bajo':''?>">📦<?=$p['stock']?></span>
                    </div>
                    <?php endforeach; if($catActual!=='') echo '</div>';?>
                    <div class="sel-vacio" id="sinOpc" style="display:none">😕 Sin resultados</div>
                  </div>
                </div>
              </div>

              <!-- Info del producto seleccionado -->
              <div class="prod-info-bar" id="prodInfoBar">
                <div>
                  <div class="pi-nombre" id="piNombre"></div>
                  <div class="pi-detalle" id="piDetalle"></div>
                </div>
                <button type="button" class="btn btn-secundario btn-sm" onclick="limpiarSel()">✕</button>
              </div>

              <!-- Cantidad y agregar -->
              <div class="cant-row" id="cantRow" style="display:none">
                <label>Cantidad:</label>
                <button type="button" class="btn-cant" onclick="delta(-1)">−</button>
                <input type="number" class="inp-cant" id="inpCant" min="1" value="1">
                <button type="button" class="btn-cant" onclick="delta(1)">+</button>
                <button type="button" class="btn btn-exito" style="margin-left:.3rem" onclick="agregarProducto()">
                  + Agregar a la venta
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- ── Derecha: carrito ── -->
        <div class="card" style="position:sticky;top:1rem">
          <div class="card-header"><h2>🧾 Venta actual</h2></div>
          <div class="card-body" style="padding-top:.5rem">
            <div class="tabla-contenedor">
              <table class="tabla">
                <thead><tr><th>Producto</th><th>Cant</th><th>Subtotal</th><th></th></tr></thead>
                <tbody id="tbodyItems">
                  <tr id="filaVacia">
                    <td colspan="4" style="text-align:center;color:var(--gris-txt);padding:1.8rem;font-size:.84rem">
                      Agrega productos<br>para iniciar la venta
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
            <div class="total-grande" id="totalDisplay">TOTAL: $0.00</div>
            <div style="display:flex;gap:.6rem;margin-top:.9rem;justify-content:flex-end">
              <button type="button" class="btn btn-peligro btn-sm" onclick="cancelarVenta()">✕ Limpiar</button>
              <button type="submit" class="btn btn-exito" id="btnConfirmar" disabled>✅ Confirmar Venta</button>
            </div>
          </div>
        </div>
      </div>
    </form>
  </div>
  <footer class="footer-sistema">Claunatura &mdash; 2026</footer>
</div></div>

<!-- Modal cliente rápido -->
<div class="modal-overlay oculto" id="modalCliente">
  <div class="modal">
    <div class="modal-header">
      <h2>👤 Registrar Cliente Rápido</h2>
      <button class="modal-cerrar" onclick="cerrarModalCliente()">✕</button>
    </div>
    <div class="modal-body">
      <div id="alertaCliente" style="display:none;margin-bottom:.8rem"></div>
      <div class="form-grupo"><label>Nombre completo *</label><input class="form-control" type="text" id="cNombre" placeholder="Ej. María González"></div>
      <div class="form-grupo"><label>Correo electrónico *</label><input class="form-control" type="email" id="cCorreo" placeholder="correo@ejemplo.com"></div>
      <div class="form-grupo"><label>Teléfono (opcional)</label><input class="form-control" type="tel" id="cTel" placeholder="555-0000"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secundario" onclick="cerrarModalCliente()">Cancelar</button>
      <button type="button" class="btn btn-exito" onclick="guardarClienteRapido()">💾 Guardar y seleccionar</button>
    </div>
  </div>
</div>

<script>
let items=[];
let prodSel=null;

// ── Dropdown ──────────────────────────────────────────
const dropdown=document.getElementById('selDropdown');
const inpBusq=document.getElementById('inpBusq');

function abrirDropdown(){
  dropdown.classList.add('abierto');
  document.getElementById('icoBusq').textContent='▲';
}
function cerrarDropdown(){
  dropdown.classList.remove('abierto');
  document.getElementById('icoBusq').textContent='▼';
}
document.addEventListener('click',e=>{
  if(!document.getElementById('selWrap').contains(e.target)) cerrarDropdown();
});

function filtrarOpciones(){
  const q=inpBusq.value.toLowerCase().trim();
  const opciones=dropdown.querySelectorAll('.sel-opcion');
  const grupos=dropdown.querySelectorAll('.sel-grupo');
  let total=0;

  grupos.forEach(g=>{
    const cat=g.dataset.cat.toLowerCase();
    let visGrupo=0;
    g.querySelectorAll('.sel-opcion').forEach(op=>{
      const nombre=op.dataset.nombre.toLowerCase();
      const codigo=op.dataset.codigo.toLowerCase();
      const match=!q||nombre.includes(q)||codigo.includes(q)||cat.includes(q);
      op.style.display=match?'':'none';
      if(match) visGrupo++;
    });
    g.style.display=visGrupo?'':'none';
    total+=visGrupo;
  });

  document.getElementById('sinOpc').style.display=total===0?'block':'none';
  abrirDropdown();
}

function elegirProducto(op){
  prodSel={
    id    : parseInt(op.dataset.id),
    nombre: op.dataset.nombre,
    codigo: op.dataset.codigo,
    precio: parseFloat(op.dataset.precio),
    stock : parseInt(op.dataset.stock),
  };
  // Marcar activo
  dropdown.querySelectorAll('.sel-opcion').forEach(o=>o.classList.remove('activo'));
  op.classList.add('activo');

  // Mostrar info
  document.getElementById('piNombre').textContent=prodSel.nombre;
  document.getElementById('piDetalle').textContent=
    prodSel.codigo+' · $'+prodSel.precio.toFixed(2)+' c/u · '+prodSel.stock+' disponibles';
  document.getElementById('prodInfoBar').classList.add('visible');

  // Mostrar cantidad
  const inp=document.getElementById('inpCant');
  inp.value=1; inp.max=prodSel.stock;
  document.getElementById('cantRow').style.display='flex';

  // Actualizar campo de búsqueda y cerrar
  inpBusq.value=prodSel.nombre;
  cerrarDropdown();
}

function limpiarSel(){
  prodSel=null;
  inpBusq.value='';
  document.getElementById('prodInfoBar').classList.remove('visible');
  document.getElementById('cantRow').style.display='none';
  dropdown.querySelectorAll('.sel-opcion').forEach(o=>o.classList.remove('activo'));
  // Restaurar todas las opciones
  dropdown.querySelectorAll('.sel-opcion,.sel-grupo').forEach(o=>o.style.display='');
  document.getElementById('sinOpc').style.display='none';
}

function delta(d){
  const inp=document.getElementById('inpCant');
  let v=parseInt(inp.value)+d;
  if(v<1)v=1;
  if(prodSel&&v>prodSel.stock)v=prodSel.stock;
  inp.value=v;
}

function agregarProducto(){
  if(!prodSel){alert('Selecciona un producto.');return;}
  const cant=parseInt(document.getElementById('inpCant').value);
  if(cant<1||cant>prodSel.stock){alert('Cantidad inválida.');return;}
  const exist=items.find(i=>i.id===prodSel.id);
  if(exist){
    const nuevo=exist.cantidad+cant;
    if(nuevo>prodSel.stock){alert('Stock insuficiente. Disponible: '+prodSel.stock);return;}
    exist.cantidad=nuevo;
    exist.subtotal=parseFloat((nuevo*exist.precio).toFixed(2));
  }else{
    items.push({id:prodSel.id,nombre:prodSel.nombre,codigo:prodSel.codigo,
      cantidad:cant,precio:prodSel.precio,subtotal:parseFloat((cant*prodSel.precio).toFixed(2))});
  }
  renderTabla();
  limpiarSel();
}

function quitarItem(idx){items.splice(idx,1);renderTabla();}

function renderTabla(){
  document.getElementById('productosJson').value=JSON.stringify(items);
  const tbody=document.getElementById('tbodyItems');
  const btnOk=document.getElementById('btnConfirmar');
  const total=items.reduce((s,i)=>s+i.subtotal,0);
  if(!items.length){
    tbody.innerHTML='';tbody.appendChild(document.getElementById('filaVacia'));
    document.getElementById('totalDisplay').textContent='TOTAL: $0.00';
    btnOk.disabled=true;return;
  }
  tbody.innerHTML=items.map((it,i)=>`
    <tr>
      <td style="font-size:.83rem">
        <strong>${it.nombre}</strong><br>
        <span style="color:var(--gris-txt);font-size:.71rem">$${it.precio.toFixed(2)}/u</span>
      </td>
      <td><strong>${it.cantidad}</strong></td>
      <td><strong>$${it.subtotal.toFixed(2)}</strong></td>
      <td><button type="button" class="btn-del" onclick="quitarItem(${i})">✕</button></td>
    </tr>`).join('');
  document.getElementById('totalDisplay').textContent='TOTAL: $'+total.toFixed(2);
  btnOk.disabled=false;
}

function cancelarVenta(){
  if(!items.length||confirm('¿Limpiar la venta?')){
    items=[];renderTabla();
    document.getElementById('selCliente').value='';
    document.getElementById('hidCliente').value='';
    limpiarSel();
  }
}

// ── Modal cliente ─────────────────────────────────────
function abrirModalCliente(){
  document.getElementById('modalCliente').classList.remove('oculto');
  ['cNombre','cCorreo','cTel'].forEach(id=>document.getElementById(id).value='');
  document.getElementById('alertaCliente').style.display='none';
  setTimeout(()=>document.getElementById('cNombre').focus(),100);
}
function cerrarModalCliente(){document.getElementById('modalCliente').classList.add('oculto');}
document.getElementById('modalCliente').addEventListener('click',e=>{if(e.target===e.currentTarget)cerrarModalCliente();});

async function guardarClienteRapido(){
  const nombre=document.getElementById('cNombre').value.trim();
  const correo=document.getElementById('cCorreo').value.trim();
  const tel=document.getElementById('cTel').value.trim();
  const alerta=document.getElementById('alertaCliente');
  if(!nombre||!correo){alerta.className='alerta alerta-error';alerta.textContent='Nombre y correo son obligatorios.';alerta.style.display='block';return;}
  const fd=new FormData();
  fd.append('nombre_cliente',nombre);fd.append('correo',correo);fd.append('telefono',tel);
  const resp=await fetch('<?=$base?>php/clientes/registro_rapido.php',{method:'POST',body:fd});
  const data=await resp.json();
  if(data.ok&&data.cliente){
    const c=data.cliente;
    const sel=document.getElementById('selCliente');
    let opt=sel.querySelector(`option[value="${c.id_cliente}"]`);
    if(!opt){opt=document.createElement('option');opt.value=c.id_cliente;opt.textContent=c.nombre_cliente+' — '+c.correo;sel.appendChild(opt);}
    sel.value=c.id_cliente;
    document.getElementById('hidCliente').value=c.id_cliente;
    cerrarModalCliente();
  }else{alerta.className='alerta alerta-error';alerta.textContent=data.mensaje||'Error.';alerta.style.display='block';}
}
</script>
</body>
</html>
