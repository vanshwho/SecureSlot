<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
use PDO;
final class Slot {
    private PDO $db;
    public function __construct(){ $this->db=Database::connection(); }
    public function forDoctor(int $doctorId, bool $futureOnly=true): array { $sql="SELECT sl.*,d.name AS doctor_name FROM slots sl JOIN doctors d ON d.id=sl.doctor_id WHERE sl.doctor_id=:doctor".($futureOnly?' AND sl.starts_at>=NOW()':'').' ORDER BY sl.starts_at'; $s=$this->db->prepare($sql); $s->execute(['doctor'=>$doctorId]); return $s->fetchAll(); }
    public function all(): array { return $this->db->query('SELECT sl.*,d.name AS doctor_name FROM slots sl JOIN doctors d ON d.id=sl.doctor_id ORDER BY sl.starts_at DESC LIMIT 300')->fetchAll(); }
    public function generate(int $doctorId,string $from,string $to,string $start,string $end,int $minutes): int {
        if($minutes<10 || $minutes>240 || $end<=$start || $to<$from) throw new \InvalidArgumentException('Invalid slot schedule.');
        $insert=$this->db->prepare("INSERT IGNORE INTO slots(doctor_id,starts_at,ends_at,status) VALUES(:doctor,:starts,:ends,'open')");
        $count=0; $day=new \DateTimeImmutable($from); $last=new \DateTimeImmutable($to); $tz=new \DateTimeZone(date_default_timezone_get());
        while($day <= $last){ $cursor=new \DateTimeImmutable($day->format('Y-m-d').' '.$start,$tz); $finish=new \DateTimeImmutable($day->format('Y-m-d').' '.$end,$tz); while($cursor->modify("+{$minutes} minutes") <= $finish){ $next=$cursor->modify("+{$minutes} minutes"); $insert->execute(['doctor'=>$doctorId,'starts'=>$cursor->format('Y-m-d H:i:s'),'ends'=>$next->format('Y-m-d H:i:s')]); $count += $insert->rowCount(); $cursor=$next; } $day=$day->modify('+1 day'); }
        return $count;
    }
}
