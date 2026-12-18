<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Request,Response,View};
use App\Models\{Doctor,Slot};
final class DoctorController {
    public function index(Request $request,array $params,View $view): Response { $doctors=(new Doctor())->all(true); return Response::html($view->render('doctors/index',['doctors'=>$doctors])); }
    public function show(Request $request,array $params,View $view): Response { $id=(int)($params['id']??0); $doctor=(new Doctor())->find($id); if(!$doctor || !(int)$doctor['is_active']) return Response::html($view->render('errors/404'),404); $slots=(new Slot())->forDoctor($id); return Response::html($view->render('doctors/show',['doctor'=>$doctor,'slots'=>$slots])); }
}
