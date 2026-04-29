<?php
// php/includes/conexion.php
define('DB_HOST','localhost');
define('DB_NAME','claunatura_db');
define('DB_USER','root');
define('DB_PASS','luis3939');
define('DB_CHARSET','utf8mb4');

// ── Código maestro de recuperación ───────────────────────
// Úsalo SOLO si olvidaste el PIN y la respuesta de seguridad.
// Cámbialo por uno que solo tú conozcas.
// Nunca lo compartas ni lo dejes en el valor por defecto.
define('CODIGO_MAESTRO', 'CLAUNATURA-2026');

function conectar():PDO{
  static $pdo=null;
  if($pdo===null){
    $dsn='mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset='.DB_CHARSET;
    $opt=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false];
    try{$pdo=new PDO($dsn,DB_USER,DB_PASS,$opt);}
    catch(PDOException $e){die('Error BD: '.$e->getMessage());}
  }
  return $pdo;
}

function conectar():PDO{
  static $pdo=null;
  if($pdo===null){
    $dsn='mysql:host='.DB_HOST.';port=3306;dbname='.DB_NAME.';charset='.DB_CHARSET;
    $opt=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false];
    try{$pdo=new PDO($dsn,DB_USER,DB_PASS,$opt);}
    catch(PDOException $e){die('Error BD: '.$e->getMessage());}
  }
  return $pdo;
}
