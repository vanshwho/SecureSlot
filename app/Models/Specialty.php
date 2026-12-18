<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
use PDO;
final class Specialty {
    private PDO $db;
    public function __construct(){ $this->db=Database::connection(); }
    public function all(): array { return $this->db->query('SELECT id,name FROM specialties ORDER BY name')->fetchAll(); }
    public function find(int $id): ?array { $s=$this->db->prepare('SELECT id,name FROM specialties WHERE id=:id'); $s->execute(['id'=>$id]); return $s->fetch() ?: null; }
}
