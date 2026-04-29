<?php
if(session_status()===PHP_SESSION_NONE) session_start();
if(!empty($_SESSION['usuario_id'])){header('Location: php/menu.php');exit;}
unset($_SESSION['intentos']);
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1">
<title>Claunatura — Selecciona tu rol</title>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --v1:#1B4332;--v2:#2D6A4F;--v3:#52B788;--vs:#D8F3DC;
  --cafe:#6B4226;--cafe-s:#F5EBE0;
  --azul:#1E6091;--azul-s:#E8F4FD;
  --gris:#F4F7F4;--borde:#DDE5DD;
  --txt:#1A2E1A;--txt2:#5A7A5A;
}
html,body{height:100%}
body{
  font-family:'Segoe UI',system-ui,sans-serif;
  background:linear-gradient(160deg,#071A0E 0%,#1B4332 50%,#2D6A4F 100%);
  min-height:100vh;min-height:100dvh;
  display:flex;flex-direction:column;
  align-items:center;justify-content:center;
  padding:clamp(.75rem,3vw,1.5rem);
}
.marca{text-align:center;color:#fff;margin-bottom:clamp(.9rem,3vh,1.6rem)}
.marca-ico{font-size:clamp(2rem,6vw,2.8rem);display:block;margin-bottom:.3rem;filter:drop-shadow(0 2px 8px rgba(0,0,0,.3))}
.marca-nom{font-size:clamp(1.4rem,5vw,1.9rem);font-weight:700;letter-spacing:.03em;display:block}
.marca-sub{font-size:clamp(.65rem,2.2vw,.8rem);color:rgba(255,255,255,.55);margin-top:.15rem}
.card{
  background:#fff;border-radius:clamp(16px,5vw,24px);
  padding:clamp(1.3rem,4vw,2rem) clamp(1.1rem,4vw,1.8rem);
  width:100%;max-width:380px;
  box-shadow:0 20px 60px rgba(0,0,0,.35);
}
.card h2{font-size:clamp(.95rem,3.5vw,1.1rem);color:var(--v1);font-weight:700;text-align:center;margin-bottom:.3rem}
.card p{font-size:clamp(.72rem,2.5vw,.83rem);color:var(--txt2);text-align:center;margin-bottom:clamp(1rem,3vh,1.5rem)}
.roles{display:flex;flex-direction:column;gap:clamp(.6rem,2vw,.85rem)}
.btn-rol{
  display:flex;align-items:center;gap:clamp(.7rem,2.5vw,.9rem);
  padding:clamp(.85rem,2.5vw,1rem) clamp(.9rem,3vw,1.1rem);
  border:2px solid var(--borde);border-radius:clamp(10px,3vw,14px);
  background:var(--gris);cursor:pointer;transition:all .15s ease;
  text-align:left;width:100%;font-family:inherit;
  -webkit-tap-highlight-color:transparent;touch-action:manipulation;
}
.btn-rol:hover{transform:translateY(-2px);box-shadow:0 4px 14px rgba(0,0,0,.1)}
.btn-rol:active{transform:scale(.97)}
/* Colores por rol */
.btn-rol.admin:hover    {border-color:var(--v2);background:var(--vs)}
.btn-rol.vendedor:hover {border-color:var(--azul);background:var(--azul-s)}
.btn-rol.inv:hover      {border-color:var(--cafe);background:var(--cafe-s)}
.ico-wrap{
  font-size:clamp(1.4rem,4.5vw,1.7rem);
  width:clamp(38px,10vw,46px);height:clamp(38px,10vw,46px);
  border-radius:10px;display:flex;align-items:center;justify-content:center;
  flex-shrink:0;background:var(--gris);
}
.admin    .ico-wrap{background:var(--vs)}
.vendedor .ico-wrap{background:var(--azul-s)}
.inv      .ico-wrap{background:var(--cafe-s)}
.info{flex:1}
.rol-nom{font-size:clamp(.88rem,3vw,1rem);font-weight:700;color:var(--txt);display:block}
.rol-des{font-size:clamp(.68rem,2.2vw,.78rem);color:var(--txt2);display:block;margin-top:.1rem}
.flecha{font-size:.95rem;color:var(--borde);transition:var(--trans,all .15s)}
.btn-rol:hover .flecha{color:var(--v2);transform:translateX(4px)}
.pie{color:rgba(255,255,255,.3);font-size:clamp(.58rem,2vw,.7rem);text-align:center;margin-top:1.2rem}
</style>
</head>
<body>

<div class="marca">
  <span class="marca-ico">🌿</span>
  <span class="marca-nom">Claunatura</span>
  <p class="marca-sub">Sistema de Gestión de Ventas e Inventario</p>
</div>

<div class="card">
  <h2>¿Con qué rol ingresas?</h2>
  <p>Selecciona tu perfil para continuar</p>
  <div class="roles">
    <button class="btn-rol admin" onclick="ir('ADMIN',this)">
      <span class="ico-wrap">👤</span>
      <span class="info">
        <span class="rol-nom">Administrador</span>
        <span class="rol-des">Clientes, inventario y reportes</span>
      </span>
      <span class="flecha">›</span>
    </button>
    <button class="btn-rol vendedor" onclick="ir('VENDEDOR',this)">
      <span class="ico-wrap">🛒</span>
      <span class="info">
        <span class="rol-nom">Vendedor</span>
        <span class="rol-des">Ventas, pagos y comprobantes</span>
      </span>
      <span class="flecha">›</span>
    </button>
    <button class="btn-rol inv" onclick="ir('INVENTARIO',this)">
      <span class="ico-wrap">📦</span>
      <span class="info">
        <span class="rol-nom">Encargado de Inventario</span>
        <span class="rol-des">Inventario, reposición y compras</span>
      </span>
      <span class="flecha">›</span>
    </button>
  </div>
</div>

<p class="pie">Instituto Tecnológico de Zacatepec &mdash; Ingeniería de Software &mdash; 2026</p>

<script>
function ir(rol,btn){
  document.querySelectorAll('.btn-rol').forEach(b=>b.style.opacity='.6');
  btn.style.opacity='1';
  setTimeout(()=>window.location.href='seleccionar_rol.php?rol='+encodeURIComponent(rol),160);
}
</script>
</body>
</html>
