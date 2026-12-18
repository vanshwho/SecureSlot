<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\{Csrf, Database, Request, Response, Session};
use PDOException;
use Throwable;

final class BookingApiController
{
    public function store(Request $request): Response
    {
        if (!Session::check()) return Response::json(['error'=>['code'=>'unauthenticated','message'=>'Please log in to book an appointment.']], 401);
        if (!Csrf::verify($this->csrfToken($request))) return Response::json(['error'=>['code'=>'csrf_invalid','message'=>'Your session token is invalid. Refresh the page and try again.']], 403);

        $slotId = filter_var($request->input('slot_id'), FILTER_VALIDATE_INT);
        $reason = trim((string)$request->input('reason', ''));
        $errors = [];
        if (!$slotId || $slotId < 1) $errors['slot_id'] = 'A valid slot is required.';
        if (strlen($reason) > 500) $errors['reason'] = 'Reason must be 500 characters or fewer.';
        if ($errors) return Response::json(['error'=>['code'=>'validation_error','message'=>'Please correct the submitted details.','fields'=>$errors]], 422);

        $db = Database::connection();
        try {
            $db->beginTransaction();
            $query = $db->prepare('SELECT id, doctor_id, starts_at, ends_at, status FROM slots WHERE id=:id FOR UPDATE');
            $query->execute(['id'=>$slotId]);
            $slot = $query->fetch();
            if (!$slot || $slot['status'] !== 'open' || strtotime((string)$slot['starts_at']) <= time()) {
                $db->rollBack();
                return Response::json(['error'=>['code'=>'slot_unavailable','message'=>'This appointment slot is no longer available.']], 409);
            }

            $insert = $db->prepare("INSERT INTO bookings(slot_id,user_id,status,reason) VALUES(:slot,:user,'confirmed',:reason)");
            $insert->execute(['slot'=>$slotId,'user'=>(int)Session::user()['id'],'reason'=>$reason !== '' ? $reason : null]);
            $update = $db->prepare("UPDATE slots SET status='booked' WHERE id=:id AND status='open'");
            $update->execute(['id'=>$slotId]);
            if ($update->rowCount() !== 1) throw new \RuntimeException('Slot reservation conflict.');
            $bookingId = (int)$db->lastInsertId();
            $db->commit();

            return Response::json(['data'=>['id'=>$bookingId,'slot_id'=>(int)$slotId,'status'=>'confirmed','starts_at'=>$slot['starts_at'],'ends_at'=>$slot['ends_at']],'message'=>'Appointment booked successfully.'], 201);
        } catch (PDOException $exception) {
            if ($db->inTransaction()) $db->rollBack();
            if ($exception->getCode() === '23000') return Response::json(['error'=>['code'=>'slot_unavailable','message'=>'This slot has just been booked. Please choose another slot.']], 409);
            throw $exception;
        } catch (Throwable $exception) {
            if ($db->inTransaction()) $db->rollBack();
            throw $exception;
        }
    }

    public function cancel(Request $request, array $params): Response
    {
        if (!Session::check()) return Response::json(['error'=>['code'=>'unauthenticated','message'=>'Please log in to cancel an appointment.']], 401);
        if (!Csrf::verify($this->csrfToken($request))) return Response::json(['error'=>['code'=>'csrf_invalid','message'=>'Your session token is invalid. Refresh the page and try again.']], 403);

        $id = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) return Response::json(['error'=>['code'=>'validation_error','message'=>'Invalid booking ID.']], 422);

        $db = Database::connection();
        $db->beginTransaction();
        try {
            $query = $db->prepare("SELECT b.id,b.slot_id FROM bookings b JOIN slots s ON s.id=b.slot_id WHERE b.id=:id AND b.user_id=:uid AND b.status='confirmed' AND s.starts_at>NOW() FOR UPDATE");
            $query->execute(['id'=>$id,'uid'=>(int)Session::user()['id']]);
            $booking = $query->fetch();
            if (!$booking) {
                $db->rollBack();
                return Response::json(['error'=>['code'=>'booking_not_cancellable','message'=>'Booking not found, already cancelled, or appointment has passed.']], 409);
            }
            $db->prepare("UPDATE bookings SET status='cancelled',cancelled_at=NOW() WHERE id=:id")->execute(['id'=>$id]);
            $db->prepare("UPDATE slots SET status='open' WHERE id=:id AND status='booked'")->execute(['id'=>$booking['slot_id']]);
            $db->commit();
            return Response::json(['data'=>['id'=>(int)$id,'status'=>'cancelled'],'message'=>'Appointment cancelled successfully.']);
        } catch (Throwable $exception) {
            if ($db->inTransaction()) $db->rollBack();
            throw $exception;
        }
    }

    private function csrfToken(Request $request): ?string
    {
        $header = $request->header('x-csrf-token');
        $body = $request->input('_token');
        return $header ?? (is_string($body) ? $body : null);
    }
}
