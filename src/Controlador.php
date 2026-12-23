<?php
namespace App;
final class Controlador {
    public function __construct(private RepositorioPDO $repo, private ServicioTiraje $servicio) {}
    public function cuenta(): array {
        if(empty($_SESSION['cuenta_id'])) throw new \RuntimeException('Inicie sesión.');
        $c=$this->repo->uno('SELECT c.*,s.nombre sede FROM cuentas c JOIN sedes s ON s.id=c.sede_id WHERE c.id=?',[(int)$_SESSION['cuenta_id']]);
        if(!$c) throw new \RuntimeException('Cuenta no válida.'); return $c;
    }
    public function tiraje(int $id,array $cuenta): array {
        $t=$this->repo->uno('SELECT t.*,s.nombre sede,c.nombre operador FROM tirajes t JOIN sedes s ON s.id=t.sede_id JOIN cuentas c ON c.id=t.creado_por WHERE t.id=?',[$id]);
        if(!$t) throw new \RuntimeException('Expediente no encontrado.');
        $this->servicio->validarAlcance($cuenta,$t); return $t;
    }
}
