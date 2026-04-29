<?php
// php/admin/usuarios.php — Gestión de usuarios del sistema
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
requireRol('ADMIN');
$base=base_url();
$pdo=conectar();
$errores=[];
$exito='';
$accion=$_GET['accion']??'lista';
$idEdit=intval($_GET['id']??0);

// Preguntas predefinidas
$preguntasDisponibles=[
  '¿Cuál es el nombre de tu mascota?',
  '¿En qué ciudad naciste?',
  '¿Cuál es el nombre de tu escuela primaria?',
  '¿Cuál es el apellido de soltera de tu madre?',
  '¿Cuál es tu película favorita?',
  '¿Cuál es el nombre de tu mejor amigo de la infancia?',
];

if($_SERVER['REQUEST_METHOD']==='POST'){
  $tipo=$_POST['tipo']??'';

  // ── Cambiar PIN ──────────────────────────────────────
  if($tipo==='cambiar_pin'){
    $id=intval($_POST['id_usuario']);
    $pin=trim($_POST['pin_nuevo']??'');
    $pin2=trim($_POST['pin_confirmar']??'');
    if(strlen($pin)<4)         $errores[]='El PIN debe tener al menos 4 dígitos.';
    elseif(!ctype_digit($pin)) $errores[]='El PIN solo debe contener números.';
    elseif($pin!==$pin2)       $errores[]='Los PINs no coinciden.';
    if(empty($errores)){
      $hash=password_hash($pin,PASSWORD_DEFAULT);
      $pdo->prepare("UPDATE usuario SET pin=:p WHERE id_usuario=:id")->execute([':p'=>$hash,':id'=>$id]);
      $exito='PIN actualizado correctamente.';
      $accion='lista';
    }
  }

  // ── Configurar pregunta de seguridad ─────────────────
  elseif($tipo==='pregunta'){
    $id=intval($_POST['id_usuario']);
    $pregunta=trim($_POST['pregunta_seguridad']??'');
    $respuesta=strtolower(trim($_POST['respuesta_seguridad']??''));
    $respuesta2=strtolower(trim($_POST['respuesta_confirmar']??''));
    if(!$pregunta)               $errores[]='Selecciona una pregunta.';
    if(strlen($respuesta)<3)     $errores[]='La respuesta debe tener al menos 3 caracteres.';
    elseif($respuesta!==$respuesta2) $errores[]='Las respuestas no coinciden.';
    if(empty($errores)){
      $pdo->prepare("UPDATE usuario SET pregunta_seguridad=:p,respuesta_seguridad=:r WHERE id_usuario=:id")
          ->execute([':p'=>$pregunta,':r'=>$respuesta,':id'=>$id]);
      $exito='Pregunta de seguridad guardada correctamente.';
      $accion='lista';
    }
  }

  // ── Agregar usuario ──────────────────────────────────
  elseif($tipo==='agregar'){
    $nombre=trim($_POST['nombre_usuario']??'');
    $rol=trim($_POST['rol']??'');
    $pin=trim($_POST['pin']??'');
    $pin2=trim($_POST['pin_confirmar']??'');
    $pregunta=trim($_POST['pregunta_seguridad']??'');
    $respuesta=strtolower(trim($_POST['respuesta_seguridad']??''));
    $rolesValidos=['ADMIN','VENDEDOR','INVENTARIO'];
    if(!$nombre)                      $errores[]='El nombre es obligatorio.';
    if(!in_array($rol,$rolesValidos)) $errores[]='Selecciona un rol válido.';
    if(strlen($pin)<4)                $errores[]='El PIN debe tener al menos 4 dígitos.';
    elseif(!ctype_digit($pin))        $errores[]='El PIN solo debe contener números.';
    elseif($pin!==$pin2)              $errores[]='Los PINs no coinciden.';
    if(empty($errores)){
      $hash=password_hash($pin,PASSWORD_DEFAULT);
      $pdo->prepare("INSERT INTO usuario(nombre_usuario,rol,pin,pregunta_seguridad,respuesta_seguridad,activo) VALUES(:n,:r,:p,:preg,:resp,1)")
          ->execute([':n'=>$nombre,':r'=>$rol,':p'=>$hash,
                     ':preg'=>$pregunta?:null,':resp'=>$respuesta?:null]);
      $exito='Usuario creado correctamente.';
      $accion='lista';
    }
  }

  // ── Editar nombre/rol ────────────────────────────────
  elseif($tipo==='editar'){
    $id=intval($_POST['id_usuario']);
    $nombre=trim($_POST['nombre_usuario']??'');
    $rol=trim($_POST['rol']??'');
    if(!$nombre) $errores[]='El nombre es obligatorio.';
    if(empty($errores)){
      $pdo->prepare("UPDATE usuario SET nombre_usuario=:n,rol=:r WHERE id_usuario=:id")
          ->execute([':n'=>$nombre,':r'=>$rol,':id'=>$id]);
      $exito='Usuario actualizado correctamente.';
      $accion='lista';
    }
  }

  // ── Activar / Desactivar ─────────────────────────────
  elseif($tipo==='toggle'){
    $id=intval($_POST['id_usuario']);
    $activo=intval($_POST['activo']);
    if($id===$_SESSION['usuario_id']){
      $errores[]='No puedes desactivar tu propia cuenta.';
    }else{
      $pdo->prepare("UPDATE usuario SET activo=:a WHERE id_usuario=:id")->execute([':a'=>$activo,':id'=>$id]);
      $exito=$activo?'Usuario activado.':'Usuario desactivado.';
    }
    $accion='lista';
  }
}

// ── CARGAR DATOS ─────────────────────────────────────────
$usuarios=$pdo->query("SELECT * FROM usuario ORDER BY rol,nombre_usuario")->fetchAll();
$usuarioEdit=null;
if(in_array($accion,['editar','pin','pregunta'])&&$idEdit){
  foreach($usuarios as $u){ if($u['id_usuario']===$idEdit){ $usuarioEdit=$u; break; } }
}

$coloresRol=['ADMIN'=>'#1B4332','VENDEDOR'=>'#1E6091','INVENTARIO'=>'#6B4226'];
$nombresRol=['ADMIN'=>'Administrador','VENDEDOR'=>'Vendedor','INVENTARIO'=>'Enc. Inventario'];
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Gestión de Usuarios — Claunatura</title>
<link rel="stylesheet" href="<?=$base?>css/estilos.css">
<style>
.usuario-card{background:#fff;border:1px solid var(--gris-md);border-radius:var(--radio-lg);padding:1rem 1.3rem;margin-bottom:.8rem;display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;box-shadow:var(--sombra-sm)}
.u-info{display:flex;align-items:center;gap:.9rem;flex:1;min-width:180px}
.u-avatar{width:42px;height:42px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1rem;font-weight:700;color:#fff;flex-shrink:0}
.u-nombre{font-size:.95rem;font-weight:700;color:var(--v1)}
.u-meta{font-size:.73rem;color:var(--gris-txt);margin-top:.15rem;display:flex;align-items:center;gap:.4rem;flex-wrap:wrap}
.u-acciones{display:flex;gap:.4rem;flex-wrap:wrap;align-items:center}
.badge-preg{font-size:.68rem;padding:.15rem .5rem;border-radius:20px;font-weight:600}
.badge-preg.con{background:var(--vs);color:var(--v1)}
.badge-preg.sin{background:#FEF3C7;color:#92400E}
</style>
</head>
<body>
<div class="layout">
<?php require_once '../includes/sidebar.php';?>
<div class="main-content">
  <div class="topbar">
    <h1>👤 Gestión de Usuarios</h1>
    <div class="topbar-right">
      <?php if($accion==='lista'):?>
      <button class="btn btn-exito" onclick="document.getElementById('formAgregar').classList.toggle('oculto')">+ Nuevo Usuario</button>
      <?php else:?>
      <a href="usuarios.php" class="btn btn-secundario">← Volver</a>
      <?php endif;?>
    </div>
  </div>
  <div class="main-body">
    <?php if($exito):?><div class="alerta alerta-exito">✅ <?=htmlspecialchars($exito)?></div><?php endif;?>
    <?php if($errores):?><div class="alerta alerta-error"><?=implode('<br>',$errores)?></div><?php endif;?>

    <?php if($accion==='lista'): ?>

    <!-- Form agregar -->
    <div id="formAgregar" class="card oculto" style="margin-bottom:1.2rem">
      <div class="card-header"><h2>+ Agregar nuevo usuario</h2></div>
      <div class="card-body">
        <form method="POST">
          <input type="hidden" name="tipo" value="agregar">
          <div class="form-row">
            <div class="form-grupo">
              <label>Nombre *</label>
              <input class="form-control" type="text" name="nombre_usuario" placeholder="Ej. Vendedor 2" required>
            </div>
            <div class="form-grupo">
              <label>Rol *</label>
              <select class="form-control" name="rol" required>
                <option value="">— Selecciona —</option>
                <option value="ADMIN">Administrador</option>
                <option value="VENDEDOR">Vendedor</option>
                <option value="INVENTARIO">Encargado de Inventario</option>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="form-grupo">
              <label>PIN *</label>
              <input class="form-control" type="password" name="pin" maxlength="8" inputmode="numeric" placeholder="••••" required>
            </div>
            <div class="form-grupo">
              <label>Confirmar PIN *</label>
              <input class="form-control" type="password" name="pin_confirmar" maxlength="8" inputmode="numeric" placeholder="••••" required>
            </div>
          </div>
          <div class="form-grupo">
            <label>Pregunta de seguridad (recomendado)</label>
            <select class="form-control" name="pregunta_seguridad">
              <option value="">— Sin pregunta de seguridad —</option>
              <?php foreach($preguntasDisponibles as $p):?>
              <option value="<?=htmlspecialchars($p)?>"><?=htmlspecialchars($p)?></option>
              <?php endforeach;?>
            </select>
          </div>
          <div class="form-grupo">
            <label>Respuesta</label>
            <input class="form-control" type="text" name="respuesta_seguridad" placeholder="Tu respuesta (no distingue mayúsculas)">
            <span class="form-hint">Se guardará en minúsculas automáticamente</span>
          </div>
          <div style="display:flex;gap:.7rem;justify-content:flex-end">
            <button type="button" class="btn btn-secundario" onclick="document.getElementById('formAgregar').classList.add('oculto')">Cancelar</button>
            <button type="submit" class="btn btn-exito">💾 Crear Usuario</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Lista -->
    <div class="alerta alerta-info" style="margin-bottom:1rem">
      ℹ Se recomienda que cada usuario configure su pregunta de seguridad para poder recuperar su PIN si lo olvida.
    </div>

    <?php foreach($usuarios as $u):
      $color=$coloresRol[$u['rol']]??'#555';
      $inicial=mb_strtoupper(mb_substr($u['nombre_usuario'],0,1,'UTF-8'),'UTF-8');
      $activo=intval($u['activo']);
      $esMismo=$u['id_usuario']===$_SESSION['usuario_id'];
      $tienePreg=!empty($u['pregunta_seguridad']);
    ?>
    <div class="usuario-card" style="<?=!$activo?'opacity:.6':''?>">
      <div class="u-info">
        <div class="u-avatar" style="background:<?=$color?>"><?=$inicial?></div>
        <div>
          <div class="u-nombre"><?=htmlspecialchars($u['nombre_usuario'])?></div>
          <div class="u-meta">
            <span class="badge" style="background:<?=$color?>1A;color:<?=$color?>;border:1px solid <?=$color?>33"><?=$nombresRol[$u['rol']]??$u['rol']?></span>
            <span class="badge-preg <?=$tienePreg?'con':'sin'?>"><?=$tienePreg?'🔒 Pregunta configurada':'⚠ Sin pregunta'?></span>
            <?php if(!$activo):?><span style="font-size:.68rem;color:var(--gris-txt)">Inactivo</span><?php endif;?>
            <?php if($esMismo):?><span style="font-size:.68rem;color:var(--v3)">● Tú</span><?php endif;?>
          </div>
        </div>
      </div>
      <div class="u-acciones">
        <a href="usuarios.php?accion=editar&id=<?=$u['id_usuario']?>" class="btn btn-secundario btn-sm">✏️ Editar</a>
        <a href="usuarios.php?accion=pin&id=<?=$u['id_usuario']?>" class="btn btn-outline btn-sm">🔑 PIN</a>
        <a href="usuarios.php?accion=pregunta&id=<?=$u['id_usuario']?>" class="btn btn-outline btn-sm" style="border-color:var(--v3);color:var(--v2)">🔒 Pregunta</a>
        <?php if(!$esMismo):?>
        <form method="POST" style="display:inline" onsubmit="return confirm('<?=$activo?'¿Desactivar':'¿Activar'?> este usuario?')">
          <input type="hidden" name="tipo" value="toggle">
          <input type="hidden" name="id_usuario" value="<?=$u['id_usuario']?>">
          <input type="hidden" name="activo" value="<?=$activo?0:1?>">
          <button type="submit" class="btn btn-sm <?=$activo?'btn-peligro':'btn-exito'?>"><?=$activo?'🔴':'🟢'?></button>
        </form>
        <?php endif;?>
      </div>
    </div>
    <?php endforeach;?>

    <?php elseif($accion==='editar'&&$usuarioEdit): ?>
    <!-- Editar nombre/rol -->
    <div class="card" style="max-width:520px">
      <div class="card-header"><h2>✏️ Editar — <?=htmlspecialchars($usuarioEdit['nombre_usuario'])?></h2></div>
      <div class="card-body">
        <form method="POST">
          <input type="hidden" name="tipo" value="editar">
          <input type="hidden" name="id_usuario" value="<?=$usuarioEdit['id_usuario']?>">
          <div class="form-grupo">
            <label>Nombre *</label>
            <input class="form-control" type="text" name="nombre_usuario" value="<?=htmlspecialchars($usuarioEdit['nombre_usuario'])?>" required>
          </div>
          <div class="form-grupo">
            <label>Rol *</label>
            <select class="form-control" name="rol" required>
              <option value="ADMIN" <?=$usuarioEdit['rol']==='ADMIN'?'selected':''?>>Administrador</option>
              <option value="VENDEDOR" <?=$usuarioEdit['rol']==='VENDEDOR'?'selected':''?>>Vendedor</option>
              <option value="INVENTARIO" <?=$usuarioEdit['rol']==='INVENTARIO'?'selected':''?>>Encargado de Inventario</option>
            </select>
          </div>
          <div style="display:flex;gap:.7rem;justify-content:flex-end">
            <a href="usuarios.php" class="btn btn-secundario">Cancelar</a>
            <button type="submit" class="btn btn-exito">💾 Guardar</button>
          </div>
        </form>
      </div>
    </div>

    <?php elseif($accion==='pin'&&$usuarioEdit): ?>
    <!-- Cambiar PIN -->
    <div class="card" style="max-width:420px">
      <div class="card-header"><h2>🔑 Cambiar PIN — <?=htmlspecialchars($usuarioEdit['nombre_usuario'])?></h2></div>
      <div class="card-body">
        <div class="alerta alerta-warning" style="margin-bottom:1rem">⚠ El PIN actual no se puede ver porque está encriptado. Al guardar se reemplazará.</div>
        <form method="POST">
          <input type="hidden" name="tipo" value="cambiar_pin">
          <input type="hidden" name="id_usuario" value="<?=$usuarioEdit['id_usuario']?>">
          <div class="form-grupo">
            <label>Nuevo PIN *</label>
            <input class="form-control" type="password" name="pin_nuevo" maxlength="8" inputmode="numeric" placeholder="Mínimo 4 dígitos" required autofocus>
          </div>
          <div class="form-grupo">
            <label>Confirmar nuevo PIN *</label>
            <input class="form-control" type="password" name="pin_confirmar" maxlength="8" inputmode="numeric" placeholder="Repite el PIN" required>
          </div>
          <div style="display:flex;gap:.7rem;justify-content:flex-end">
            <a href="usuarios.php" class="btn btn-secundario">Cancelar</a>
            <button type="submit" class="btn btn-exito">🔑 Actualizar PIN</button>
          </div>
        </form>
      </div>
    </div>

    <?php elseif($accion==='pregunta'&&$usuarioEdit): ?>
    <!-- Configurar pregunta de seguridad -->
    <div class="card" style="max-width:520px">
      <div class="card-header"><h2>🔒 Pregunta de Seguridad — <?=htmlspecialchars($usuarioEdit['nombre_usuario'])?></h2></div>
      <div class="card-body">
        <?php if($usuarioEdit['pregunta_seguridad']):?>
        <div class="alerta alerta-info" style="margin-bottom:1rem">
          Pregunta actual: <strong><?=htmlspecialchars($usuarioEdit['pregunta_seguridad'])?></strong><br>
          Al guardar, la pregunta y respuesta anterior se reemplazarán.
        </div>
        <?php else:?>
        <div class="alerta alerta-warning" style="margin-bottom:1rem">⚠ Este usuario aún no tiene pregunta de seguridad. Se recomienda configurarla para poder recuperar el PIN si se olvida.</div>
        <?php endif;?>
        <form method="POST">
          <input type="hidden" name="tipo" value="pregunta">
          <input type="hidden" name="id_usuario" value="<?=$usuarioEdit['id_usuario']?>">
          <div class="form-grupo">
            <label>Pregunta de seguridad *</label>
            <select class="form-control" name="pregunta_seguridad" required>
              <option value="">— Selecciona una pregunta —</option>
              <?php foreach($preguntasDisponibles as $p):?>
              <option value="<?=htmlspecialchars($p)?>" <?=$usuarioEdit['pregunta_seguridad']===$p?'selected':''?>><?=htmlspecialchars($p)?></option>
              <?php endforeach;?>
            </select>
          </div>
          <div class="form-grupo">
            <label>Respuesta *</label>
            <input class="form-control" type="text" name="respuesta_seguridad" placeholder="Tu respuesta" required autofocus>
            <span class="form-hint">Se guardará en minúsculas — no distingue mayúsculas al verificar</span>
          </div>
          <div class="form-grupo">
            <label>Confirmar respuesta *</label>
            <input class="form-control" type="text" name="respuesta_confirmar" placeholder="Repite la respuesta" required>
          </div>
          <div style="display:flex;gap:.7rem;justify-content:flex-end">
            <a href="usuarios.php" class="btn btn-secundario">Cancelar</a>
            <button type="submit" class="btn btn-exito">🔒 Guardar Pregunta</button>
          </div>
        </form>
      </div>
    </div>
    <?php endif;?>

  </div>
  <footer class="footer-sistema">Claunatura &mdash; 2026</footer>
</div></div>

<script>
document.querySelectorAll('input[inputmode="numeric"]').forEach(i=>{
  i.addEventListener('input',()=>{i.value=i.value.replace(/\D/g,'');});
});
</script>
</body>
</html>
