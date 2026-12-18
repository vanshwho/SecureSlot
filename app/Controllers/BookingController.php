<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Csrf,Database,Request,Response,Session,View};
use App\Middleware\{AuthMiddleware,CsrfMiddleware};
use PDOException;
final class BookingController {
    public function store(Request $r,array $p,View $v): Response {
        if($x=AuthMiddleware::handle())return $x;
        if($x=CsrfMiddleware::handle($r->input('_token')))return $x;
        $slotId=(int)$r->input('slot_id'); $reason=trim((string)$r->input('reason',''));
        if($slotId<1 || strlen($reason)>500){ Session::flash('error','Invalid booking details.'); return Response::redirect('/doctors'); }
        $db=Database::connection();
        try {
            $db->beginTransaction();
            $q=$db->prepare("SELECT id,doctor_id,starts_at,status FROM slots WHERE id=:id FOR UPDATE"); $q->execute(['id'=>$slotId]); $slot=$q->fetch();
            if(!$slot || $slot['status']!=='open' || strtotime($slot['starts_at'])<=time()) { $db->rollBack(); Session::flash('error','This appointment slot is no longer available.'); return Response::redirect('/doctors/'.(int)($slot['doctor_id']??0)); }
            $ins=$db->prepare("INSERT INTO bookings(slot_id,user_id,status,reason) VALUES(:slot,:user,'confirmed',:reason)");
            $ins->execute(['slot'=>$slotId,'user'=>(int)Session::user()['id'],'reason'=>$reason?:null]);
            $up=$db->prepare("UPDATE slots SET status='booked' WHERE id=:id AND status='open'"); $up->execute(['id'=>$slotId]);
            if($up->rowCount()!==1) throw new \RuntimeException('Slot was already taken.');
            $db->commit(); Session::flash('success','Appointment booked successfully.'); return Response::redirect('/my-bookings');
        } catch(PDOException $e) { if($db->inTransaction())$db->rollBack(); if($e->getCode()==='23000'){ Session::flash('error','This slot has just been booked by another patient. Choose another slot.'); return Response::redirect('/doctors'); } throw $e; }
        catch(\Throwable $e){ if($db->inTransaction())$db->rollBack(); Session::flash('error','Booking failed. Please choose another slot.'); return Response::redirect('/doctors'); }
    }
    public function mine(Request $r,array $p,View $v): Response { if($x=AuthMiddleware::handle())return $x; $s=Database::connection()->prepare("SELECT b.id,b.status,b.reason,b.created_at,sl.starts_at,sl.ends_at,d.name AS doctor_name,sp.name AS specialty FROM bookings b JOIN slots sl ON sl.id=b.slot_id JOIN doctors d ON d.id=sl.doctor_id JOIN specialties sp ON sp.id=d.specialty_id WHERE b.user_id=:uid ORDER BY sl.starts_at DESC"); $s->execute(['uid'=>Session::user()['id']]); return Response::html($v->render('bookings/index',['bookings'=>$s->fetchAll()])); }
    public function cancel(Request $r,array $p,View $v): Response { if($x=AuthMiddleware::handle())return $x; if($x=CsrfMiddleware::handle($r->input('_token')))return $x; $db=Database::connection(); $db->beginTransaction(); try { $s=$db->prepare("SELECT b.id,b.slot_id FROM bookings b JOIN slots sl ON sl.id=b.slot_id WHERE b.id=:id AND b.user_id=:uid AND b.status='confirmed' AND sl.starts_at>NOW() FOR UPDATE"); $s->execute(['id'=>(int)$p['id'],'uid'=>Session::user()['id']]); $b=$s->fetch(); if($b){ $db->prepare("UPDATE bookings SET status='cancelled',cancelled_at=NOW() WHERE id=:id")->execute(['id'=>$b['id']]); $db->prepare("UPDATE slots SET status='open' WHERE id=:id")->execute(['id'=>$b['slot_id']]); } $db->commit(); Session::flash($b?'success':'error',$b?'Appointment cancelled.':'Booking not found or already cancelled.'); } catch(\Throwable $e){$db->rollBack(); throw $e;} return Response::redirect('/my-bookings'); }
}
