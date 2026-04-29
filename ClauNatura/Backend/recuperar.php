<?php
// recuperar.php — Recuperación de PIN
// Paso 1: Seleccionar rol
// Paso 2a: Responder pregunta de seguridad
// Paso 2b: Usar código maestro como alternativa
// Paso 3: Establecer nuevo PIN

if(session_status()===PHP_SESSION_NONE) session_start();
if(!empty($_SESSION['usuario_id'])){header('Location: php/menu.php');exit;}

require_once 'php/includes/conexion.php';

$paso    = intval($_SESSION['rec_paso']   ?? 1);
$rol     = $_SESSION['rec_rol']           ?? '';
$idUser  = intval($_SESSION['rec_id']     ?? 0);
$errores = [];
$exito   = '';

// ── PROCESAR ACCIONES ────────────────────────────────────
if($_SERVER['REQUEST_METHOD']==='POST'){
  $accion = $_POST['accion'] ?? '';
  $pdo    = conectar();

  // PASO 1 — Elegir rol
  if($accion==='elegir_rol'){
    $rolSel = $_POST['rol'] ?? '';
    $rolesValidos = ['ADMIN','VENDEDOR','INVENTARIO'];
    if(!in_array($rolSel,$rolesValidos)){
      $errores[] = 'Selecciona un rol válido.';
    }else{
      // Verificar que ese usuario tiene pregunta de seguridad o existe
      $st=$pdo->prepare("SELECT id_usuario,nombre_usuario,pregunta_seguridad FROM usuario WHERE rol=:r AND activo=1 LIMIT 1");
      $st->execute([':r'=>$rolSel]);
      $u=$st->fetch();
      if(!$u){
        $errores[]='No se encontró un usuario activo con ese rol.';
      }else{
        $_SESSION['rec_rol']  = $rolSel;
        $_SESSION['rec_id']   = $u['id_usuario'];
        $_SESSION['rec_nombre']=$u['nombre_usuario'];
        $_SESSION['rec_pregunta']=$u['pregunta_seguridad']??'';
        $_SESSION['rec_paso'] = 2;
        $paso=2;
        $rol=$rolSel;
        $idUser=$u['id_usuario'];
      }
    }
  }

  // PASO 2a — Verificar respuesta de seguridad
  elseif($accion==='verificar_respuesta'){
    $respuesta = strtolower(trim($_POST['respuesta'] ?? ''));
    $st=$pdo->prepare("SELECT respuesta_seguridad FROM usuario WHERE id_usuario=:id");
    $st->execute([':id'=>$idUser]);
    $u=$st->fetch();
    $respGuardada = strtolower(trim($u['respuesta_seguridad']??''));

    if(empty($respGuardada)){
      $errores[]='Este usuario no tiene pregunta de seguridad configurada. Usa el código maestro.';
    }elseif($respuesta !== $respGuardada){
      $errores[]='Respuesta incorrecta. Intenta de nuevo o usa el código maestro.';
    }else{
      $_SESSION['rec_paso']=3;
      $paso=3;
    }
  }

  // PASO 2b — Verificar código maestro
  elseif($accion==='verificar_codigo'){
    $codigo = trim($_POST['codigo_maestro'] ?? '');
    if($codigo !== CODIGO_MAESTRO){
      $errores[]='Código maestro incorrecto.';
    }else{
      $_SESSION['rec_paso']=3;
      $paso=3;
    }
  }

  // PASO 3 — Guardar nuevo PIN
  elseif($accion==='nuevo_pin'){
    $pin  = trim($_POST['pin_nuevo']      ?? '');
    $pin2 = trim($_POST['pin_confirmar']  ?? '');
    if(strlen($pin)<4)         $errores[]='El PIN debe tener al menos 4 dígitos.';
    elseif(!ctype_digit($pin)) $errores[]='El PIN solo debe contener números.';
    elseif($pin!==$pin2)       $errores[]='Los PINs no coinciden.';
    if(empty($errores)){
      $hash=password_hash($pin,PASSWORD_DEFAULT);
      $pdo->prepare("UPDATE usuario SET pin=:p WHERE id_usuario=:id")->execute([':p'=>$hash,':id'=>$idUser]);
      // Limpiar sesión de recuperación
      unset($_SESSION['rec_paso'],$_SESSION['rec_rol'],$_SESSION['rec_id'],
            $_SESSION['rec_nombre'],$_SESSION['rec_pregunta']);
      $exito='PIN actualizado correctamente. Ya puedes iniciar sesión.';
      $paso=0; // terminado
    }
  }

  // Cancelar
  elseif($accion==='cancelar'){
    unset($_SESSION['rec_paso'],$_SESSION['rec_rol'],$_SESSION['rec_id'],
          $_SESSION['rec_nombre'],$_SESSION['rec_pregunta']);
    header('Location: index.php');exit;
  }
}

$nombreUsuario = $_SESSION['rec_nombre']  ?? '';
$pregunta      = $_SESSION['rec_pregunta']?? '';
$rolLabel      = match($rol){
  'ADMIN'=>'Administrador','VENDEDOR'=>'Vendedor','INVENTARIO'=>'Enc. Inventario',default=>''
};
$coloresRol    = ['ADMIN'=>'#1B4332','VENDEDOR'=>'#1E6091','INVENTARIO'=>'#6B4226'];
$colorRol      = $coloresRol[$rol] ?? '#1B4332';
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1">
<title>Recuperar PIN — Claunatura</title>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --v1:#1B4332;--v2:#2D6A4F;--v3:#52B788;--vs:#D8F3DC;
  --gris:#F4F7F4;--borde:#DDE5DD;--txt:#1A2E1A;--txt2:#5A7A5A;
  --rojo:#DC2626;--rojo-s:#FEF2F2;--amarillo:#D97706;--amarillo-s:#FEF3C7;
}
html,body{height:100%}
body{
  font-family:'Segoe UI',system-ui,sans-serif;
  background:linear-gradient(160deg,#071A0E 0%,#1B4332 50%,#2D6A4F 100%);
  min-height:100vh;display:flex;flex-direction:column;
  align-items:center;justify-content:center;padding:1rem;
}
.marca{text-align:center;color:#fff;margin-bottom:1rem}
.marca-ico{font-size:2rem;display:block}
.marca-nom{font-size:1.1rem;font-weight:700}
.card{
  background:#fff;border-radius:20px;
  padding:1.6rem 1.8rem;width:100%;max-width:420px;
  box-shadow:0 16px 48px rgba(0,0,0,.4);
}
.pasos{display:flex;align-items:center;justify-content:center;gap:.4rem;margin-bottom:1.3rem}
.paso-dot{
  width:28px;height:28px;border-radius:50%;
  display:flex;align-items:center;justify-content:center;
  font-size:.72rem;font-weight:700;transition:all .2s;
  border:2px solid var(--borde);color:var(--txt2);background:#fff;
}
.paso-dot.activo{background:var(--v2);border-color:var(--v2);color:#fff}
.paso-dot.listo{background:var(--v3);border-color:var(--v3);color:#fff}
.paso-linea{flex:1;height:2px;background:var(--borde);max-width:40px}
.paso-linea.listo{background:var(--v3)}
h2{font-size:1rem;color:var(--v1);font-weight:700;margin-bottom:.25rem}
p.sub{font-size:.82rem;color:var(--txt2);margin-bottom:1.1rem}
.alerta-err{background:var(--rojo-s);border-left:3px solid var(--rojo);border-radius:8px;padding:.55rem .85rem;font-size:.8rem;color:var(--rojo);margin-bottom:.9rem}
.alerta-ok{background:var(--vs);border-left:3px solid var(--v3);border-radius:8px;padding:.55rem .85rem;font-size:.8rem;color:var(--v1);margin-bottom:.9rem}
.alerta-warn{background:var(--amarillo-s);border-left:3px solid var(--amarillo);border-radius:8px;padding:.55rem .85rem;font-size:.8rem;color:var(--amarillo);margin-bottom:.9rem}
.form-grupo{margin-bottom:.85rem}
.form-grupo label{display:block;font-size:.8rem;font-weight:700;color:var(--v1);margin-bottom:.32rem}
.form-control{width:100%;padding:.5rem .75rem;border:1.5px solid var(--borde);border-radius:10px;font-size:.9rem;font-family:inherit;color:var(--txt);transition:all .15s;background:#fff}
.form-control:focus{outline:none;border-color:var(--v3);box-shadow:0 0 0 3px rgba(82,183,136,.12)}
.btn{display:block;width:100%;padding:.72rem;border:none;border-radius:12px;font-size:.9rem;font-weight:700;cursor:pointer;font-family:inherit;transition:all .15s;text-align:center}
.btn-verde{background:var(--v2);color:#fff}
.btn-verde:hover{background:var(--v1)}
.btn-gris{background:var(--borde);color:var(--txt2);margin-top:.5rem}
.btn-gris:hover{background:#C8D5C8}
.badge-rol{display:inline-flex;align-items:center;gap:.3rem;padding:.25rem .75rem;border-radius:20px;font-size:.75rem;font-weight:700;color:#fff;margin-bottom:.8rem}
.divider{display:flex;align-items:center;gap:.6rem;margin:.9rem 0;font-size:.75rem;color:var(--txt2)}
.divider::before,.divider::after{content:'';flex:1;height:1px;background:var(--borde)}
.roles-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:.5rem;margin-bottom:.9rem}
.btn-rol{padding:.7rem .4rem;border:1.5px solid var(--borde);border-radius:10px;background:var(--gris);cursor:pointer;font-family:inherit;font-size:.75rem;font-weight:600;color:var(--txt);transition:all .15s;text-align:center}
.btn-rol:hover{border-color:var(--v3);background:var(--vs);color:var(--v1)}
.btn-rol .rol-ico{font-size:1.3rem;display:block;margin-bottom:.2rem}
.pregunta-box{background:var(--gris);border-radius:10px;padding:.7rem .9rem;margin-bottom:.9rem;font-size:.85rem;color:var(--v1);font-style:italic;border-left:3px solid var(--v3)}
.link-maestro{font-size:.75rem;color:var(--txt2);text-decoration:underline;cursor:pointer;background:none;border:none;font-family:inherit;display:block;text-align:center;margin-top:.8rem}
.link-maestro:hover{color:var(--v2)}
.panel-maestro{display:none;margin-top:.9rem;padding-top:.9rem;border-top:1px solid var(--borde)}
.panel-maestro.visible{display:block}
.exito-ico{font-size:2.5rem;text-align:center;display:block;margin-bottom:.5rem}
.volver{display:block;text-align:center;margin-top:.9rem;font-size:.78rem;color:var(--txt2);text-decoration:none;transition:color .15s}
.volver:hover{color:var(--v2)}
.pie{color:rgba(255,255,255,.3);font-size:.65rem;text-align:center;margin-top:1rem}
</style>
</head>
<body>

<div class="marca">
  <span class="marca-ico">🌿</span>
  <span class="marca-nom">Claunatura</span>
</div>

<div class="card">

  <?php if($paso===0): ?>
  <!-- ── ÉXITO FINAL ── -->
  <span class="exito-ico">✅</span>
  <h2 style="text-align:center">PIN actualizado</h2>
  <p class="sub" style="text-align:center">Tu nuevo PIN quedó guardado correctamente.</p>
  <a href="index.php" class="btn btn-verde" style="display:block;text-decoration:none;margin-top:1rem">Ir al inicio de sesión</a>

  <?php elseif($paso===1): ?>
  <!-- ── PASO 1: ELEGIR ROL ── -->
  <div class="pasos">
    <div class="paso-dot activo">1</div>
    <div class="paso-linea"></div>
    <div class="paso-dot">2</div>
    <div class="paso-linea"></div>
    <div class="paso-dot">3</div>
  </div>
  <h2>¿Quién olvidó su PIN?</h2>
  <p class="sub">Selecciona el rol del usuario que necesita recuperar acceso.</p>
  <?php if($errores):?><div class="alerta-err"><?=implode('<br>',$errores)?></div><?php endif;?>
  <form method="POST">
    <input type="hidden" name="accion" value="elegir_rol">
    <div class="roles-grid">
      <button type="submit" name="rol" value="ADMIN" class="btn-rol">
        <span class="rol-ico">👤</span>Administrador
      </button>
      <button type="submit" name="rol" value="VENDEDOR" class="btn-rol">
        <span class="rol-ico">🛒</span>Vendedor
      </button>
      <button type="submit" name="rol" value="INVENTARIO" class="btn-rol">
        <span class="rol-ico">📦</span>Enc. Inventario
      </button>
    </div>
  </form>
  <a href="index.php" class="volver">← Volver al inicio de sesión</a>

  <?php elseif($paso===2): ?>
  <!-- ── PASO 2: VERIFICAR IDENTIDAD ── -->
  <div class="pasos">
    <div class="paso-dot listo">✓</div>
    <div class="paso-linea listo"></div>
    <div class="paso-dot activo">2</div>
    <div class="paso-linea"></div>
    <div class="paso-dot">3</div>
  </div>
  <span class="badge-rol" style="background:<?=$colorRol?>"><?=$rolLabel?></span>
  <h2>Verifica tu identidad</h2>
  <p class="sub">Usuario: <strong><?=htmlspecialchars($nombreUsuario)?></strong></p>
  <?php if($errores):?><div class="alerta-err"><?=implode('<br>',$errores)?></div><?php endif;?>

  <?php if($pregunta): ?>
  <!-- Pregunta de seguridad -->
  <div class="pregunta-box">❓ <?=htmlspecialchars($pregunta)?></div>
  <form method="POST">
    <input type="hidden" name="accion" value="verificar_respuesta">
    <div class="form-grupo">
      <label>Tu respuesta</label>
      <input class="form-control" type="text" name="respuesta" placeholder="Escribe tu respuesta..." autocomplete="off" autofocus required>
      <span style="font-size:.72rem;color:var(--txt2);margin-top:.25rem;display:block">No distingue mayúsculas de minúsculas</span>
    </div>
    <button type="submit" class="btn btn-verde">Verificar respuesta →</button>
  </form>
  <div class="divider">o si no recuerdas la respuesta</div>
  <?php else: ?>
  <div class="alerta-warn">⚠ Este usuario no tiene pregunta de seguridad configurada. Usa el código maestro.</div>
  <?php endif; ?>

  <!-- Código maestro (siempre disponible como alternativa) -->
  <button class="link-maestro" type="button" onclick="toggleMaestro()">
    🔑 Usar código maestro del servidor
  </button>
  <div class="panel-maestro" id="panelMaestro">
    <form method="POST">
      <input type="hidden" name="accion" value="verificar_codigo">
      <div class="form-grupo">
        <label>Código maestro</label>
        <input class="form-control" type="password" name="codigo_maestro" placeholder="Ingresa el código maestro" autocomplete="off">
        <span style="font-size:.72rem;color:var(--txt2);margin-top:.25rem;display:block">Definido en <code>php/includes/conexion.php</code></span>
      </div>
      <button type="submit" class="btn btn-verde">Verificar código →</button>
    </form>
  </div>

  <form method="POST" style="margin-top:.9rem">
    <input type="hidden" name="accion" value="cancelar">
    <button type="submit" class="btn btn-gris">Cancelar</button>
  </form>

  <?php elseif($paso===3): ?>
  <!-- ── PASO 3: NUEVO PIN ── -->
  <div class="pasos">
    <div class="paso-dot listo">✓</div>
    <div class="paso-linea listo"></div>
    <div class="paso-dot listo">✓</div>
    <div class="paso-linea listo"></div>
    <div class="paso-dot activo">3</div>
  </div>
  <span class="badge-rol" style="background:<?=$colorRol?>"><?=$rolLabel?></span>
  <h2>Establece un nuevo PIN</h2>
  <p class="sub">Ingresa el nuevo PIN para <strong><?=htmlspecialchars($nombreUsuario)?></strong>.</p>
  <?php if($errores):?><div class="alerta-err"><?=implode('<br>',$errores)?></div><?php endif;?>
  <form method="POST">
    <input type="hidden" name="accion" value="nuevo_pin">
    <div class="form-grupo">
      <label>Nuevo PIN (mínimo 4 dígitos) *</label>
      <input class="form-control" type="password" name="pin_nuevo" maxlength="8" inputmode="numeric" placeholder="Solo números" autofocus required>
    </div>
    <div class="form-grupo">
      <label>Confirmar nuevo PIN *</label>
      <input class="form-control" type="password" name="pin_confirmar" maxlength="8" inputmode="numeric" placeholder="Repite el PIN" required>
    </div>
    <button type="submit" class="btn btn-verde">💾 Guardar nuevo PIN</button>
  </form>
  <?php endif; ?>

</div>

<p class="pie">Instituto Tecnológico de Zacatepec &mdash; 2026</p>

<script>
function toggleMaestro(){
  const p=document.getElementById('panelMaestro');
  p.classList.toggle('visible');
}
// Solo números en campos PIN
document.querySelectorAll('input[inputmode="numeric"]').forEach(i=>{
  i.addEventListener('input',()=>{i.value=i.value.replace(/\D/g,'');});
});
</script>
</body>
</html>
