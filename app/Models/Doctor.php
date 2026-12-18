<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
use PDO;
final class Doctor {
    private PDO $db;
    public function __construct(){ $this->db=Database::connection(); }
    public function all(bool $activeOnly=false): array { $sql='SELECT d.*,s.name AS specialty FROM doctors d JOIN specialties s ON s.id=d.specialty_id'.($activeOnly?' WHERE d.is_active=1':'').' ORDER BY d.name'; return $this->db->query($sql)->fetchAll(); }
    public function find(int $id): ?array { $s=$this->db->prepare('SELECT d.*,s.name AS specialty FROM doctors d JOIN specialties s ON s.id=d.specialty_id WHERE d.id=:id'); $s->execute(['id'=>$id]); return $s->fetch() ?: null; }
    public function create(array $data): int { $s=$this->db->prepare('INSERT INTO doctors(name,specialty_id,bio,fee,is_active) VALUES(:name,:specialty_id,:bio,:fee,:active)'); $s->execute(['name'=>$data['name'],'specialty_id'=>$data['specialty_id'],'bio'=>$data['bio'] ?: null,'fee'=>$data['fee'],'active'=>$data['is_active'] ?? 1]); return (int)$this->db->lastInsertId(); }
    public function update(int $id,array $data): void { $s=$this->db->prepare('UPDATE doctors SET name=:name,specialty_id=:specialty_id,bio=:bio,fee=:fee,is_active=:active WHERE id=:id'); $s->execute(['name'=>$data['name'],'specialty_id'=>$data['specialty_id'],'bio'=>$data['bio'] ?: null,'fee'=>$data['fee'],'active'=>$data['is_active'] ?? 1,'id'=>$id]); }
    public function deactivate(int $id): void { $s=$this->db->prepare('UPDATE doctors SET is_active=0 WHERE id=:id'); $s->execute(['id'=>$id]); }
}
