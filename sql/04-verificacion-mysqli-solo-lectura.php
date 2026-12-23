<?php
// Ejecutar desde consola: php sql/04-verificacion-mysqli-solo-lectura.php
// Solo SELECT: no modifica datos.
$mysqli=new mysqli('127.0.0.1','root','','merma_imprenta',3306);
if($mysqli->connect_errno) die("Error de conexión: ".$mysqli->connect_error.PHP_EOL);
$mysqli->set_charset('utf8mb4');
$sql="SELECT t.codigo,s.nombre sede,r.pliegos_consumidos,r.descartados,r.devueltos,r.porcentaje_merma,r.incidencia
      FROM resultados r JOIN tirajes t ON t.id=r.tiraje_id JOIN sedes s ON s.id=t.sede_id ORDER BY r.id DESC";
$res=$mysqli->query($sql);
if(!$res) die("Error SQL: ".$mysqli->error.PHP_EOL);
while($f=$res->fetch_assoc()) printf("%s | %s | consumo %d | descartes %d | devoluciones %d | merma %.3f%% | incidencia %d\n",
$f['codigo'],$f['sede'],$f['pliegos_consumidos'],$f['descartados'],$f['devueltos'],$f['porcentaje_merma'],$f['incidencia']);
$res->free();$mysqli->close();
