<?php
declare(strict_types=1);
namespace App\Controllers\Admin;
use App\Core\{Csrf,Database,Request,Response,Session,View};
use App\Middleware\CsrfMiddleware;
use App\Models\{Doctor,Specialty};
final class DoctorController {
    public function index(Request $r,array $p,View $v): Response { return Response::html($v->render('admin/doctors/index',['doctors'=>(new Doctor())->all()])); }
    public function createForm(Request $r,array $p,View $v): Response { return Response::html($v->render('admin/doctors/create',['specialties'=>(new Specialty())->all(),'csrfToken'=>Csrf::token()])); }
    public function create(Request $r,array $p,View $v): Response { if($x=CsrfMiddleware::handle($r->input('_token'))) return $x; $data=$this->validated($r); if(!$data) return Response::redirect('/admin/doctors/create'); (new Doctor())->create($data); Session::flash('success','Doctor created.'); return Response::redirect('/admin/doctors'); }
    public function editForm(Request $r,array $p,View $v): Response { $doctor=(new Doctor())->find((int)$p['id']); if(!$doctor)return Response::html($v->render('errors/404'),404); return Response::html($v->render('admin/doctors/edit',['doctor'=>$doctor,'specialties'=>(new Specialty())->all(),'csrfToken'=>Csrf::token()])); }
    public function update(Request $r,array $p,View $v): Response { if($x=CsrfMiddleware::handle($r->input('_token')))return $x; $id=(int)$p['id']; if(!(new Doctor())->find($id))return Response::html('Not found',404); $data=$this->validated($r); if(!$data)return Response::redirect("/admin/doctors/{$id}/edit"); (new Doctor())->update($id,$data); Session::flash('success','Doctor updated.'); return Response::redirect('/admin/doctors'); }
    public function delete(Request $r,array $p,View $v): Response { if($x=CsrfMiddleware::handle($r->input('_token')))return $x; (new Doctor())->deactivate((int)$p['id']); Session::flash('success','Doctor deactivated.'); return Response::redirect('/admin/doctors'); }
    private function validated(Request $r): ?array { $name=trim((string)$r->input('name')); $specialty=(int)$r->input('specialty_id'); $fee=(float)$r->input('fee',0); $bio=trim((string)$r->input('bio','')); $check=Database::connection()->prepare('SELECT id FROM specialties WHERE id=:id'); $check->execute(['id'=>$specialty]); if(strlen($name)<2 || strlen($name)>150 || !$check->fetch() || $fee<0 || $fee>999999){ Session::flash('error','Please enter a valid name, specialty and fee.'); return null; } return ['name'=>$name,'specialty_id'=>$specialty,'fee'=>$fee,'bio'=>$bio,'is_active'=>isset($_POST['is_active'])?1:0]; }
}
