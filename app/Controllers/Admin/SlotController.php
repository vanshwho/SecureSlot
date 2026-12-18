<?php
declare(strict_types=1);
namespace App\Controllers\Admin;
use App\Core\{Csrf,Request,Response,Session,View};
use App\Middleware\CsrfMiddleware;
use App\Models\{Doctor,Slot};
final class SlotController {
    public function index(Request $r,array $p,View $v): Response { return Response::html($v->render('admin/slots/index',['slots'=>(new Slot())->all()])); }
    public function createForm(Request $r,array $p,View $v): Response { return Response::html($v->render('admin/slots/create',['doctors'=>(new Doctor())->all(true),'csrfToken'=>Csrf::token()])); }
    public function create(Request $r,array $p,View $v): Response { if($x=CsrfMiddleware::handle($r->input('_token')))return $x; try { $count=(new Slot())->generate((int)$r->input('doctor_id'),(string)$r->input('date_from'),(string)$r->input('date_to'),(string)$r->input('start_time'),(string)$r->input('end_time'),(int)$r->input('duration',30)); Session::flash('success',"{$count} new slots generated."); } catch(\Throwable $e){ Session::flash('error',$e instanceof \InvalidArgumentException?$e->getMessage():'Could not generate slots. Check the submitted dates and doctor.'); } return Response::redirect('/admin/slots'); }
}
