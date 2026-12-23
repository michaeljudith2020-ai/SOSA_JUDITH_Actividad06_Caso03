<?php
// Prueba unitaria manual de la regla matemática del caso.
function merma(int $utiles, int $descartados): float {
    $consumo = $utiles + $descartados;
    if ($consumo <= 0) throw new InvalidArgumentException('Debe existir consumo.');
    return 100 * $descartados / $consumo;
}
$casos = [
    ['P01 exacto 5%', 855, 45, 5.0, false],
    ['P02 supera 5%', 854, 46, 100*46/900, true],
    ['Variación: devolución adicional', 845, 45, 100*45/890, true],
];
foreach ($casos as [$nombre,$utiles,$descartes,$esperado,$incidencia]) {
    $real=merma($utiles,$descartes);
    $ok=abs($real-$esperado)<0.000001 && (($real>5.0)===$incidencia);
    echo ($ok?'OK':'FALLO')." | $nombre | ".number_format($real,6)."% | incidencia ".($real>5?'SI':'NO').PHP_EOL;
}
