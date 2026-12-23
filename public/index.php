<?php
declare(strict_types=1);
session_start();
require dirname(__DIR__).'/vendor/autoload.php';
use App\RepositorioPDO; use App\ServicioTiraje; use App\Controlador;
$pdo=require dirname(__DIR__).'/config/database.php';
$repo=new RepositorioPDO($pdo); $servicio=new ServicioTiraje($repo); $ctl=new Controlador($repo,$servicio);
function h($v):string{return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function go(string $url):never{header('Location: '.$url);exit;}
$action=$_POST['action']??$_GET['action']??'home'; $error=''; $notice='';
try {
 if($action==='login' && $_SERVER['REQUEST_METHOD']==='POST'){
  $c=$repo->uno('SELECT * FROM cuentas WHERE usuario=? AND activo=1', [trim($_POST['usuario']??'')]);
  if($c && password_verify($_POST['password']??'',$c['password_hash'])) {session_regenerate_id(true);$_SESSION['cuenta_id']=(int)$c['id'];go('index.php');}
  throw new RuntimeException('Usuario o contraseña incorrectos.');
 }
 if($action==='logout'){$_SESSION=[];session_destroy();go('index.php');}
 if(empty($_SESSION['cuenta_id'])) { $action='login_view'; }
 else {
  $cuenta=$ctl->cuenta();
  if($action==='crear' && $_SERVER['REQUEST_METHOD']==='POST'){
   if($cuenta['rol']!=='operador') throw new RuntimeException('Solo el operador crea tirajes.');
   $repo->ejecutar('INSERT INTO tirajes(codigo,sede_id,creado_por,estado,version,origen) VALUES(?,?,?,"borrador",0,?)',
    [trim($_POST['codigo']),$cuenta['sede_id'],$cuenta['id'],trim($_POST['origen'])]);
   $id=(int)$pdo->lastInsertId();$repo->ejecutar('INSERT INTO historial(tiraje_id,cuenta_id,accion,version,detalle) VALUES(?,?,?,?,?)',[$id,$cuenta['id'],'crear',0,'Tiraje creado']);go('index.php?action=detalle&id='.$id);
  }
  if($action==='enviar' && $_SERVER['REQUEST_METHOD']==='POST'){
   $t=$ctl->tiraje((int)$_POST['id'],$cuenta);
   if($cuenta['rol']!=='operador') throw new RuntimeException('Solo el operador envía la solicitud.');
   $lineas=[];foreach(($_POST['lineas']??[]) as $l)$lineas[]=$l;
   $servicio->enviar((int)$t['id'],(int)$cuenta['id'],$lineas);go('index.php?action=detalle&id='.$t['id'].'&ok=enviado');
  }
  if($action==='devolver' && $_SERVER['REQUEST_METHOD']==='POST'){
   $t=$ctl->tiraje((int)$_POST['id'],$cuenta);
   if($cuenta['rol']!=='jefe' || (int)$t['sede_id']!==(int)$cuenta['sede_id'] || (int)$t['creado_por']===(int)$cuenta['id']) throw new RuntimeException('403|No puede devolver esta solicitud.');
   $servicio->devolver((int)$t['id'],(int)$cuenta['id'],trim($_POST['motivo']));go('index.php?action=detalle&id='.$t['id'].'&ok=devuelto');
  }
  if($action==='confirmar' && $_SERVER['REQUEST_METHOD']==='POST'){
   $t=$ctl->tiraje((int)$_POST['id'],$cuenta);
   if($cuenta['rol']!=='jefe' || (int)$t['creado_por']===(int)$cuenta['id']) throw new RuntimeException('403|El jefe no puede aprobar sus propias solicitudes.');
   $lineas=$repo->todos('SELECT resma_codigo,entregados,utiles,descartados,devueltos,motivo FROM partes WHERE tiraje_id=? ORDER BY id',[$t['id']]);
   $r=$servicio->confirmar((int)$t['id'],(int)$cuenta['id'],(int)$cuenta['sede_id'],(int)$_POST['version'],trim($_POST['clave']),$lineas);
   go('index.php?action=detalle&id='.$t['id'].'&ok=cerrado');
  }
  if($action==='reporte'){
   if(!in_array($cuenta['rol'],['jefe','auditoria'],true)) throw new RuntimeException('403|No tiene permiso para consultar el resumen.');
   $desde=$_GET['desde']??date('Y-m-01');$hasta=$_GET['hasta']??date('Y-m-d');
   $params=[$cuenta['sede_id'],$desde,$hasta];
   $sql="SELECT t.codigo,s.nombre sede,DATE(r.creado_en) fecha,r.pliegos_consumidos,r.descartados,r.devueltos,r.porcentaje_merma,r.incidencia FROM resultados r JOIN tirajes t ON t.id=r.tiraje_id JOIN sedes s ON s.id=t.sede_id WHERE t.sede_id=? AND DATE(r.creado_en) BETWEEN ? AND ? ORDER BY r.creado_en DESC";
   $filas=$repo->todos($sql,$params);
   if(($_GET['formato']??'')==='csv'){header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="resumen_merma.csv"');$o=fopen('php://output','w');fwrite($o,"\xEF\xBB\xBF");fputcsv($o,['Tiraje','Sede','Fecha','Consumidos','Descartados','Devueltos','Merma %','Incidencia']);foreach($filas as $f)fputcsv($o,$f);exit;}
  }
  if($action==='detalle'){$t=$ctl->tiraje((int)($_GET['id']??0),$cuenta);$partes=$repo->todos('SELECT * FROM partes WHERE tiraje_id=? ORDER BY id',[$t['id']]);$hist=$repo->todos('SELECT h.*,c.nombre cuenta FROM historial h JOIN cuentas c ON c.id=h.cuenta_id WHERE tiraje_id=? ORDER BY h.id DESC',[$t['id']]);$resultado=$repo->uno('SELECT * FROM resultados WHERE tiraje_id=? ORDER BY id DESC LIMIT 1',[$t['id']]);}
 }
} catch(Throwable $e){$error=$e->getMessage();if(str_starts_with($error,'403|'))http_response_code(403);elseif(str_starts_with($error,'409|'))http_response_code(409);$error=preg_replace('/^(403|409)\|/','',$error);}
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Control de merma - Imprenta</title><link rel="stylesheet" href="estilos.css"></head><body><header><h1>Control de merma de papel</h1><?php if(!empty($cuenta)):?><p><?=h($cuenta['nombre'])?> · <?=h($cuenta['rol'])?> · Sede <?=h($cuenta['sede'])?> | <a href="?action=logout">Salir</a></p><?php endif;?></header><main>
<?php require dirname(__DIR__).'/vistas/partials/alerta.php'; ?>
<?php if($action==='login_view'):?><section><h2>Iniciar sesión</h2><form method="post"><input type="hidden" name="action" value="login"><label>Usuario <input name="usuario" required></label><label>Contraseña <input type="password" name="password" required></label><button>Ingresar</button></form><p class="muted">Cuentas de demostración: operador.centro / jefe.centro / auditor.centro (contraseña: password)</p></section>
<?php elseif($action==='home'||$action==='login'):?><section><h2>Expedientes de tu sede</h2><?php if($cuenta['rol']==='operador'):?><a class="button" href="?action=nuevo">Crear tiraje</a><?php endif;?><?php if(in_array($cuenta['rol'],['jefe','auditoria'])):?><a class="button" href="?action=reporte">Resumen por fechas</a><?php endif;?><table><tr><th>Código</th><th>Origen</th><th>Estado</th><th>Versión</th><th></th></tr><?php foreach($repo->todos('SELECT * FROM tirajes WHERE sede_id=? AND (?="jefe" OR ?="auditoria" OR creado_por=?) ORDER BY id DESC',[$cuenta['sede_id'],$cuenta['rol'],$cuenta['rol'],$cuenta['id']]) as $x):?><tr><td><?=h($x['codigo'])?></td><td><?=h($x['origen'])?></td><td><?=h($x['estado'])?></td><td><?=h($x['version'])?></td><td><a href="?action=detalle&id=<?=$x['id']?>">Abrir</a></td></tr><?php endforeach;?></table></section>
<?php elseif($action==='nuevo'):?><section><h2>Nuevo tiraje</h2><form method="post"><input type="hidden" name="action" value="crear"><label>Código <input name="codigo" required></label><label>Origen / orden de producción <input name="origen" required></label><button>Crear expediente</button></form></section>
<?php elseif($action==='detalle'):?><section><h2>Expediente <?=h($t['codigo'])?></h2><p>Sede: <?=h($t['sede'])?> · Operador: <?=h($t['operador'])?> · Origen: <?=h($t['origen'])?> · Estado: <b><?=h($t['estado'])?></b> · Versión: <?=h($t['version'])?></p><h3>Detalle por resma</h3><table><tr><th>Resma</th><th>Entregados</th><th>Útiles</th><th>Descartados</th><th>Devueltos</th><th>Motivo</th></tr><?php foreach($partes as $p):?><tr><?php foreach(['resma_codigo','entregados','utiles','descartados','devueltos','motivo'] as $k):?><td><?=h($p[$k])?></td><?php endforeach;?></tr><?php endforeach;?></table>
<?php if($cuenta['rol']==='operador' && in_array($t['estado'],['borrador','devuelto'])):?><h3>Enviar a revisión / corregir</h3><form method="post"><input type="hidden" name="action" value="enviar"><input type="hidden" name="id" value="<?=$t['id']?>"><?php for($i=0;$i<2;$i++):?><fieldset><legend>Resma <?=$i+1?></legend><?php foreach(['resma_codigo'=>'Código resma','entregados'=>'Entregados','utiles'=>'Útiles','descartados'=>'Descartados','devueltos'=>'Devueltos','motivo'=>'Motivo de descarte'] as $k=>$lab):?><label><?=$lab?><input name="lineas[<?=$i?>][<?=$k?>]" <?=in_array($k,['resma_codigo','entregados','utiles','descartados','devueltos'])?'required':''?>></label><?php endforeach;?></fieldset><?php endfor;?><button>Enviar a revisión</button></form><?php endif;?>
<?php if($cuenta['rol']==='jefe' && $t['estado']==='revision' && (int)$t['creado_por']!==(int)$cuenta['id']):?><h3>Decisión del jefe</h3><form method="post"><input type="hidden" name="action" value="confirmar"><input type="hidden" name="id" value="<?=$t['id']?>"><input type="hidden" name="version" value="<?=$t['version']?>"><label>Clave única de este envío <input name="clave" minlength="12" maxlength="80" value="<?=h(bin2hex(random_bytes(8)))?>" required></label><button>Confirmar cierre</button></form><form method="post"><input type="hidden" name="action" value="devolver"><input type="hidden" name="id" value="<?=$t['id']?>"><label>Motivo de devolución <input name="motivo" required></label><button class="secondary">Devolver para corrección</button></form><?php endif;?>
<?php if($resultado):?><h3>Resultado del cierre</h3><p>Consumo: <?=h($resultado['pliegos_consumidos'])?> · Descartes: <?=h($resultado['descartados'])?> · Devoluciones: <?=h($resultado['devueltos'])?> · Merma: <?=h($resultado['porcentaje_merma'])?>% · Incidencia: <?=((int)$resultado['incidencia']?'Sí':'No')?></p><?php endif;?><h3>Historial</h3><ul><?php foreach($hist as $hrow):?><li><?=h($hrow['creado_en'])?> — <?=h($hrow['cuenta'])?> — <?=h($hrow['accion'])?> — <?=h($hrow['detalle'])?></li><?php endforeach;?></ul></section>
<?php elseif($action==='reporte'):?><section><h2>Resumen de merma y devolución</h2><form method="get"><input type="hidden" name="action" value="reporte"><label>Desde <input type="date" name="desde" value="<?=h($desde)?>"></label><label>Hasta <input type="date" name="hasta" value="<?=h($hasta)?>"></label><button>Filtrar</button><a class="button" href="?action=reporte&desde=<?=h($desde)?>&hasta=<?=h($hasta)?>&formato=csv">Exportar CSV</a></form><table><tr><th>Tiraje</th><th>Fecha</th><th>Consumidos</th><th>Descartados</th><th>Devueltos</th><th>Merma %</th><th>Incidencia</th></tr><?php $td=$tc=$tv=0;foreach($filas as $f):$td+=$f['descartados'];$tc+=$f['pliegos_consumidos'];$tv+=$f['devueltos'];?><tr><td><?=h($f['codigo'])?></td><td><?=h($f['fecha'])?></td><td><?=h($f['pliegos_consumidos'])?></td><td><?=h($f['descartados'])?></td><td><?=h($f['devueltos'])?></td><td><?=h($f['porcentaje_merma'])?></td><td><?=((int)$f['incidencia']?'Sí':'No')?></td></tr><?php endforeach;?></table><p>Totales: consumo <?=h($tc)?> · descartes <?=h($td)?> · devoluciones <?=h($tv)?> · merma global <?=($tc?number_format(100*$td/$tc,3):'0')?>%</p></section><?php endif;?>
</main><footer>IESTP Benjamín Franklin · Actividad 06 / Caso 03 · SOSA JUDITH</footer></body></html>
