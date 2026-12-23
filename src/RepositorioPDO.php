<?php
namespace App;
use PDO;
final class RepositorioPDO {
    public function __construct(private PDO $pdo) {}
    public function uno(string $sql, array $params=[]): array|false {
        $s=$this->pdo->prepare($sql); $s->execute($params); return $s->fetch();
    }
    public function todos(string $sql, array $params=[]): array {
        $s=$this->pdo->prepare($sql); $s->execute($params); return $s->fetchAll();
    }
    public function ejecutar(string $sql, array $params=[]): int {
        $s=$this->pdo->prepare($sql); $s->execute($params); return $s->rowCount();
    }
    public function pdo(): PDO { return $this->pdo; }
}
