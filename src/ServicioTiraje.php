<?php
namespace App;
use PDO;
use RuntimeException;
final class ServicioTiraje {
    public function __construct(private RepositorioPDO $repo) {}
    public function validarAlcance(array $cuenta, array $tiraje): void {
        if ((int)$cuenta['sede_id'] !== (int)$tiraje['sede_id']) throw new RuntimeException('403|No tiene acceso a la sede de este expediente.');
        if ($cuenta['rol']==='operador' && (int)$cuenta['id'] !== (int)$tiraje['creado_por']) throw new RuntimeException('403|El operador solo puede consultar sus propios tirajes.');
    }
    public function enviar(int $tirajeId, int $cuentaId, array $lineas): int {
        $p=$this->repo->pdo(); $p->beginTransaction();
        try {
            $t=$this->repo->uno('SELECT * FROM tirajes WHERE id=? FOR UPDATE',[$tirajeId]);
            if(!$t) throw new RuntimeException('No existe el tiraje.');
            if($t['estado']!=='borrador' && $t['estado']!=='devuelto') throw new RuntimeException('Solo se puede enviar un borrador o una corrección devuelta.');
            if(!$lineas) throw new RuntimeException('Agregue al menos una línea.');
            $this->repo->ejecutar('DELETE FROM partes WHERE tiraje_id=?',[$tirajeId]);
            foreach($lineas as $l) {
                $nums=['entregados','utiles','descartados','devueltos'];
                foreach($nums as $n) if(!isset($l[$n]) || filter_var($l[$n],FILTER_VALIDATE_INT)===false || (int)$l[$n]<0) throw new RuntimeException('Las cantidades deben ser enteros no negativos.');
                if((int)$l['utiles']+(int)$l['descartados']+(int)$l['devueltos'] !== (int)$l['entregados']) throw new RuntimeException('La suma de útiles, descartados y devueltos debe igualar lo entregado en cada resma.');
                if((int)$l['descartados']>0 && trim((string)($l['motivo']??''))==='') throw new RuntimeException('Cada descarte exige un motivo.');
                $this->repo->ejecutar('INSERT INTO partes(tiraje_id,resma_codigo,entregados,utiles,descartados,devueltos,motivo) VALUES(?,?,?,?,?,?,?)',
                    [$tirajeId,$l['resma_codigo'],(int)$l['entregados'],(int)$l['utiles'],(int)$l['descartados'],(int)$l['devueltos'],trim((string)($l['motivo']??''))]);
            }
            $version=(int)$t['version']+1;
            $this->repo->ejecutar("UPDATE tirajes SET estado='revision',version=?,actualizado_en=NOW() WHERE id=?",[$version,$tirajeId]);
            $this->repo->ejecutar('INSERT INTO historial(tiraje_id,cuenta_id,accion,version,detalle) VALUES(?,?,?,?,?)',[$tirajeId,$cuentaId,'enviar_revision',$version,'Solicitud enviada a revisión']);
            $p->commit(); return $version;
        } catch(\Throwable $e) { if($p->inTransaction())$p->rollBack(); throw $e; }
    }
    public function devolver(int $tirajeId,int $cuentaId,string $motivo): void {
        if(trim($motivo)==='') throw new RuntimeException('El motivo de devolución es obligatorio.');
        $p=$this->repo->pdo(); $p->beginTransaction();
        try {
            $t=$this->repo->uno('SELECT * FROM tirajes WHERE id=? FOR UPDATE',[$tirajeId]);
            if(!$t || $t['estado']!=='revision') throw new RuntimeException('El tiraje no está en revisión.');
            $this->repo->ejecutar("UPDATE tirajes SET estado='devuelto',actualizado_en=NOW() WHERE id=?",[$tirajeId]);
            $this->repo->ejecutar('INSERT INTO historial(tiraje_id,cuenta_id,accion,version,detalle) VALUES(?,?,?,?,?)',[$tirajeId,$cuentaId,'devolver',(int)$t['version'],$motivo]);
            $p->commit();
        } catch(\Throwable $e){if($p->inTransaction())$p->rollBack();throw $e;}
    }
    public function confirmar(int $tirajeId,int $cuentaId,int $sedeId,int $version,string $clave,array $lineas): array {
        if(!preg_match('/^[A-Za-z0-9-]{12,80}$/',$clave)) throw new RuntimeException('Clave de envío inválida (use 12 a 80 caracteres).');
        $huella=hash('sha256',json_encode($lineas,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
        $p=$this->repo->pdo(); $p->beginTransaction();
        try {
            $t=$this->repo->uno('SELECT * FROM tirajes WHERE id=? FOR UPDATE',[$tirajeId]);
            if(!$t) throw new RuntimeException('Tiraje inexistente.');
            if((int)$t['sede_id']!==$sedeId || (int)$t['creado_por']===$cuentaId) throw new RuntimeException('403|Permiso denegado: sede o autor no autorizado.');
            $old=$this->repo->uno('SELECT * FROM confirmaciones WHERE clave=?',[$clave]);
            if($old) {
                if((int)$old['cuenta_id']===$cuentaId && (int)$old['tiraje_id']===$tirajeId && hash_equals($old['huella'],$huella)) {
                    $p->commit(); return ['reintento'=>true,'resultado_id'=>(int)$old['resultado_id']];
                }
                throw new RuntimeException('409|La clave ya fue utilizada con otro contenido o recurso.');
            }
            if((int)$t['version']!==$version || $t['estado']!=='revision') throw new RuntimeException('409|Versión antigua o tiraje fuera de revisión.');
            $actual=$this->repo->todos('SELECT * FROM partes WHERE tiraje_id=? ORDER BY id',[$tirajeId]);
            if(!$actual || count($actual)!==count($lineas)) throw new RuntimeException('409|El detalle vigente no coincide.');
            foreach($actual as $i=>$a) {
                $l=$lineas[$i]??[];
                if((string)$a['resma_codigo'] !== (string)($l['resma_codigo']??'') || (string)$a['motivo'] !== (string)($l['motivo']??'')) throw new RuntimeException('409|El origen o motivo cambió desde el envío.');
                foreach(['entregados','utiles','descartados','devueltos'] as $k) if((int)$a[$k] !== (int)($l[$k]??-1)) throw new RuntimeException('409|Los datos cambiaron desde el envío.');
            }
            $totalD=0;$consumo=0;$totalDev=0;
            foreach($actual as $a) {
                if((int)$a['utiles']+(int)$a['descartados']+(int)$a['devueltos']!==(int)$a['entregados']) throw new RuntimeException('La suma por resma no cuadra.');
                if((int)$a['descartados']>0 && trim((string)$a['motivo'])==='') throw new RuntimeException('Falta motivo de descarte.');
                $totalD+=(int)$a['descartados']; $consumo+=(int)$a['utiles']+(int)$a['descartados']; $totalDev+=(int)$a['devueltos'];
            }
            if($consumo<=0) throw new RuntimeException('Debe existir consumo para calcular la merma.');
            $porcentaje=100*$totalD/$consumo;
            $incidencia=$porcentaje>5.0;
            $this->repo->ejecutar('INSERT INTO resultados(tiraje_id,pliegos_consumidos,descartados,devueltos,porcentaje_merma,incidencia,confirmado_por) VALUES(?,?,?,?,?,?,?)',
                [$tirajeId,$consumo,$totalD,$totalDev,$porcentaje,$incidencia?1:0,$cuentaId]);
            $rid=(int)$p->lastInsertId();
            foreach($actual as $a) if((int)$a['devueltos']>0) $this->repo->ejecutar('INSERT INTO movimientos_almacen(tiraje_id,resma_codigo,cantidad,tipo,resultado_id) VALUES(?,?,?,"devolucion",?)',[$tirajeId,$a['resma_codigo'],(int)$a['devueltos'],$rid]);
            if($incidencia) $this->repo->ejecutar('INSERT INTO incidencias(tiraje_id,resultado_id,porcentaje,descripcion) VALUES(?,?,?,?)',[$tirajeId,$rid,$porcentaje,'Merma superior al 5 %']);
            $this->repo->ejecutar('INSERT INTO confirmaciones(clave,huella,cuenta_id,tiraje_id,resultado_id) VALUES(?,?,?,?,?)',[$clave,$huella,$cuentaId,$tirajeId,$rid]);
            $this->repo->ejecutar("UPDATE tirajes SET estado='cerrado',version=version+1,actualizado_en=NOW() WHERE id=?",[$tirajeId]);
            $this->repo->ejecutar('INSERT INTO historial(tiraje_id,cuenta_id,accion,version,detalle) VALUES(?,?,?,?,?)',[$tirajeId,$cuentaId,'cerrar',(int)$t['version']+1,'Cierre confirmado; merma '.number_format($porcentaje,3,'.','').'%']);
            $p->commit(); return ['reintento'=>false,'resultado_id'=>$rid,'consumo'=>$consumo,'descartados'=>$totalD,'devueltos'=>$totalDev,'porcentaje'=>$porcentaje,'incidencia'=>$incidencia];
        } catch(\Throwable $e){if($p->inTransaction())$p->rollBack();throw $e;}
    }
}
