<?php
if(session_status()===PHP_SESSION_NONE) session_start();
if(!empty($_SESSION['usuario_id'])){header('Location: php/menu.php');exit;}
$rolSel=$_SESSION['rol_seleccionado']??'';
if(empty($rolSel)){header('Location: index.php');exit;}
$info=[
  'ADMIN'      =>['nombre'=>'Administrador',   'color'=>'#1B4332','icono'=>'👤'],
  'VENDEDOR'   =>['nombre'=>'Vendedor',         'color'=>'#2D6A4F','icono'=>'🛒'],
  'INVENTARIO' =>['nombre'=>'Enc. Inventario',  'color'=>'#52B788','icono'=>'📦'],
];
$d=$info[$rolSel]??$info['VENDEDOR'];
$err=$_SESSION['error_login']??'';
$intentos=$_SESSION['intentos']??0;
unset($_SESSION['error_login']);
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<title>Claunatura — PIN</title>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --v1:#1B4332;--v2:#2D6A4F;--v3:#52B788;--vs:#D8F3DC;
  --blanco:#fff;--gris:#F4F7F4;--borde:#DDE5DD;
  --txt:#1A2E1A;--txt2:#5A7A5A;--rojo:#DC2626;--rojo-s:#FEF2F2;
}
html,body{height:100%;overflow:hidden}
body{
  font-family:'Segoe UI',system-ui,sans-serif;
  background:linear-gradient(160deg,#071A0E 0%,#1B4332 50%,#2D6A4F 100%);
  display:flex;flex-direction:column;
  align-items:center;justify-content:center;
  padding:8px;
  height:100vh;height:100dvh;
}

/* Marca compacta arriba */
.marca{
  text-align:center;color:#fff;
  margin-bottom:6px;flex-shrink:0;
}
.marca-ico{font-size:1.4rem;display:block;line-height:1}
.marca-nom{font-size:1rem;font-weight:700;letter-spacing:.03em;display:block}

/* Tarjeta principal — ocupa el espacio disponible pero con límite */
.card{
  background:#fff;
  border-radius:20px;
  padding:14px 16px;
  width:100%;
  max-width:320px;
  max-height:calc(100dvh - 60px);
  display:flex;flex-direction:column;
  box-shadow:0 16px 48px rgba(0,0,0,.4);
  overflow:hidden;
}

/* Encabezado dentro de la tarjeta */
.pin-top{text-align:center;flex-shrink:0;margin-bottom:8px}
.badge{
  display:inline-flex;align-items:center;gap:.3rem;
  padding:.25rem .75rem;border-radius:20px;
  font-size:.75rem;font-weight:700;color:#fff;margin-bottom:6px;
}
.pin-top h2{font-size:.95rem;color:var(--v1);font-weight:700;margin-bottom:1px}
.pin-top p{font-size:.72rem;color:var(--txt2)}

/* Alerta */
.alerta-err{
  background:var(--rojo-s);border-left:3px solid var(--rojo);
  border-radius:6px;padding:5px 8px;font-size:.72rem;color:var(--rojo);
  margin-bottom:6px;flex-shrink:0;
}

/* Puntos — 4 compactos */
.puntos{
  display:flex;justify-content:center;gap:14px;
  margin:6px 0 8px;flex-shrink:0;
}
.punto{
  width:14px;height:14px;border-radius:50%;
  border:2px solid var(--borde);background:transparent;
  transition:all .15s ease;
}
.punto.on{
  background:var(--v2);border-color:var(--v2);
  transform:scale(1.2);box-shadow:0 0 0 3px rgba(45,106,79,.2);
}

/* Teclado compacto — crece para llenar espacio */
.teclado{
  display:grid;grid-template-columns:repeat(3,1fr);
  gap:6px;flex:1;
  min-height:0;/* permite que shrink funcione */
}
.tecla{
  border:1.5px solid var(--borde);
  border-radius:12px;
  background:var(--gris);
  font-size:1.3rem;font-weight:700;color:var(--txt);
  cursor:pointer;transition:all .1s ease;
  display:flex;align-items:center;justify-content:center;
  font-family:inherit;user-select:none;
  -webkit-tap-highlight-color:transparent;
  touch-action:manipulation;
  /* altura mínima y máxima para que no sea ni muy grande ni muy pequeño */
  min-height:44px;max-height:72px;
}
.tecla:hover{background:var(--vs);border-color:var(--v3);color:var(--v1)}
.tecla:active{transform:scale(.88);background:var(--v2);color:#fff;border-color:var(--v2)}
.t-del{border-color:#FECACA;background:#FEF2F2;color:var(--rojo);font-size:1rem}
.t-del:hover{background:#FEE2E2;border-color:var(--rojo)}
.t-vacia{background:transparent;border-color:transparent;pointer-events:none;cursor:default}

/* Botón ingresar */
.btn-ok{
  width:100%;padding:10px;
  border:none;border-radius:12px;
  background:var(--v2);color:#fff;
  font-size:.9rem;font-weight:700;
  cursor:pointer;transition:all .15s;
  font-family:inherit;flex-shrink:0;margin-top:8px;
}
.btn-ok:hover:not(:disabled){background:var(--v1)}
.btn-ok:active:not(:disabled){transform:scale(.97)}
.btn-ok:disabled{background:var(--borde);color:var(--txt2);cursor:not-allowed}

/* Intentos y volver */
.footer-pin{
  display:flex;align-items:center;justify-content:space-between;
  margin-top:6px;flex-shrink:0;
}
.intentos{font-size:.68rem;color:var(--rojo)}
.volver{font-size:.7rem;color:var(--txt2);text-decoration:none;transition:color .15s}
.volver:hover{color:var(--v2)}

/* Pantallas muy pequeñas en altura */
@media(max-height:500px){
  body{padding:4px}
  .marca{margin-bottom:3px}
  .marca-ico{display:none}
  .card{padding:8px 12px;border-radius:14px;max-height:calc(100dvh - 30px)}
  .puntos{margin:4px 0 6px;gap:10px}
  .teclado{gap:4px}
  .tecla{font-size:1.1rem;border-radius:8px;min-height:36px}
  .btn-ok{padding:8px;font-size:.82rem;margin-top:5px}
}
/* Pantallas anchas — centrar mejor */
@media(min-width:480px){
  .card{max-width:300px}
}
</style>
</head>
<body>

<div class="marca">
  <span class="marca-ico">🌿</span>
  <span class="marca-nom">Claunatura</span>
</div>

<div class="card">
  <div class="pin-top">
    <span class="badge" style="background:<?=htmlspecialchars($d['color'])?>"><?=$d['icono']?> <?=htmlspecialchars($d['nombre'])?></span>
    <h2>Ingresa tu PIN</h2>
    <p>4 dígitos para acceder</p>
  </div>

  <?php if($err):?>
  <div class="alerta-err" id="msgErr"><?=htmlspecialchars($err)?></div>
  <?php endif;?>

  <div class="puntos">
    <div class="punto" id="p1"></div>
    <div class="punto" id="p2"></div>
    <div class="punto" id="p3"></div>
    <div class="punto" id="p4"></div>
  </div>

  <form id="fLogin" action="php/login.php" method="POST" style="display:contents">
    <input type="hidden" name="rol" value="<?=htmlspecialchars($rolSel)?>">
    <input type="hidden" name="pin" id="iPin" value="">
  </form>

  <div class="teclado">
    <?php for($i=1;$i<=9;$i++):?>
    <button class="tecla" type="button" onclick="t('<?=$i?>')"><?=$i?></button>
    <?php endfor;?>
    <button class="tecla t-del" type="button" onclick="b()">⌫</button>
    <button class="tecla" type="button" onclick="t('0')">0</button>
    <button class="tecla t-vacia" disabled></button>
  </div>

  <button class="btn-ok" id="btnOk" type="button" onclick="enviar()" disabled>Ingresar</button>

  <div class="footer-pin">
    <?php if($intentos>0&&$intentos<3):?>
    <span class="intentos">⚠ Intentos restantes: <?=max(0,3-$intentos)?></span>
    <?php else:?><span></span><?php endif;?>
    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:.9rem">
    <a href="index.php" class="volver">← Cambiar rol</a>
    <a href="recuperar.php" class="volver" style="color:var(--rojo);font-size:.68rem">¿Olvidaste tu PIN?</a>
  </div>
  </div>
</div>

<script>
const MAX=4,MIN=4;
let pin='';
const puntos=document.querySelectorAll('.punto');
const btnOk=document.getElementById('btnOk');
function t(d){
  if(pin.length>=MAX)return;
  pin+=d;upd();
  if(pin.length===MAX)setTimeout(enviar,220);
}
function b(){if(!pin.length)return;pin=pin.slice(0,-1);upd();}
function upd(){
  document.getElementById('iPin').value=pin;
  puntos.forEach((p,i)=>p.classList.toggle('on',i<pin.length));
  btnOk.disabled=pin.length<MIN;
}
function enviar(){
  if(pin.length<MIN)return;
  btnOk.disabled=true;btnOk.textContent='Verificando...';
  document.getElementById('fLogin').submit();
}
document.addEventListener('keydown',e=>{
  if(e.key>='0'&&e.key<='9')t(e.key);
  else if(e.key==='Backspace')b();
  else if(e.key==='Enter')enviar();
});
const me=document.getElementById('msgErr');
if(me)setTimeout(()=>{me.style.transition='opacity .5s';me.style.opacity='0';setTimeout(()=>me.remove(),500);},4000);
</script>
</body>
</html>
