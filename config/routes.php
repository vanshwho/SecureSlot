<?php
declare(strict_types=1);
use App\Controllers\{AuthController,BookingController,DoctorController};
use App\Controllers\Admin\{DoctorController as AdminDoctorController,SlotController as AdminSlotController};
use App\Core\{Config,Database,Request,Response,Router,Session,View};
use App\Middleware\{AuthMiddleware,RoleMiddleware};
/** @var Router $router */
$auth=new AuthController(); $doctors=new DoctorController(); $booking=new BookingController();
$adminDoctors=new AdminDoctorController(); $adminSlots=new AdminSlotController();
$router->get('/',static function(Request $r,array $p,View $v):Response { return Response::html($v->render('home',['appName'=>Config::get('name','SecureSlot'),'user'=>Session::user()])); });
$router->get('/health',static fn():Response=>Response::json(['status'=>'ok','service'=>'secureslot-php']));
$router->get('/register',[$auth,'registerForm']); $router->post('/register',[$auth,'register']);
$router->get('/login',[$auth,'loginForm']); $router->post('/login',[$auth,'login']); $router->post('/logout',[$auth,'logout']);
$router->get('/my-account',static function(Request $r,array $p,View $v):Response { if($x=AuthMiddleware::handle())return $x; return Response::redirect(Session::user()['role']==='admin'?'/admin':'/my-bookings'); });
$router->get('/doctors',[$doctors,'index']); $router->get('/doctors/{id}',[$doctors,'show']);
$router->get('/api/doctors',static function():Response { return Response::json(['data'=>(new \App\Models\Doctor())->all(true)]); });
$router->get('/api/doctors/{id}/slots',static function(Request $r,array $p):Response { return Response::json(['data'=>(new \App\Models\Slot())->forDoctor((int)$p['id'])]); });
$router->post('/bookings',[$booking,'store']); $router->get('/my-bookings',[$booking,'mine']); $router->post('/my-bookings/{id}/cancel',[$booking,'cancel']);
$router->get('/admin',static function(Request $r,array $p,View $v):Response { if($x=RoleMiddleware::handle('admin'))return $x; $db=Database::connection(); $stats=[]; foreach(['doctors','specialties','slots','bookings'] as $t)$stats[$t]=(int)$db->query("SELECT COUNT(*) FROM {$t}")->fetchColumn(); return Response::html($v->render('admin/dashboard',['stats'=>$stats])); });
$router->get('/admin/doctors',static function(Request $r,array $p,View $v)use($adminDoctors):Response {if($x=RoleMiddleware::handle('admin'))return $x;return $adminDoctors->index($r,$p,$v);});
$router->get('/admin/doctors/create',static function(Request $r,array $p,View $v)use($adminDoctors):Response {if($x=RoleMiddleware::handle('admin'))return $x;return $adminDoctors->createForm($r,$p,$v);});
$router->post('/admin/doctors',static function(Request $r,array $p,View $v)use($adminDoctors):Response {if($x=RoleMiddleware::handle('admin'))return $x;return $adminDoctors->create($r,$p,$v);});
$router->get('/admin/doctors/{id}/edit',static function(Request $r,array $p,View $v)use($adminDoctors):Response {if($x=RoleMiddleware::handle('admin'))return $x;return $adminDoctors->editForm($r,$p,$v);});
$router->post('/admin/doctors/{id}',static function(Request $r,array $p,View $v)use($adminDoctors):Response {if($x=RoleMiddleware::handle('admin'))return $x;return $adminDoctors->update($r,$p,$v);});
$router->post('/admin/doctors/{id}/delete',static function(Request $r,array $p,View $v)use($adminDoctors):Response {if($x=RoleMiddleware::handle('admin'))return $x;return $adminDoctors->delete($r,$p,$v);});
$router->get('/admin/slots',static function(Request $r,array $p,View $v)use($adminSlots):Response {if($x=RoleMiddleware::handle('admin'))return $x;return $adminSlots->index($r,$p,$v);});
$router->get('/admin/slots/create',static function(Request $r,array $p,View $v)use($adminSlots):Response {if($x=RoleMiddleware::handle('admin'))return $x;return $adminSlots->createForm($r,$p,$v);});
$router->post('/admin/slots',static function(Request $r,array $p,View $v)use($adminSlots):Response {if($x=RoleMiddleware::handle('admin'))return $x;return $adminSlots->create($r,$p,$v);});
