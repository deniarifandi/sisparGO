<?php
// Run locally from CLI. Database changes are rolled back; generated fixture files are removed.
if(PHP_SAPI!=='cli') exit(1);
ob_start();define('FCPATH',dirname(__DIR__,2).'/public/');define('ENVIRONMENT','development');
require FCPATH.'../app/Config/Paths.php';$paths=new \Config\Paths();require $paths->systemDirectory.'/Boot.php';\CodeIgniter\Boot::bootConsole($paths);
$db=db_connect();$db->transBegin();$cleanup=[];
function verify($ok,$label){if(!$ok)throw new \RuntimeException($label);echo "PASS $label\n";}
function requestFor(array $post=[],?array $json=null){
 $request=new \CodeIgniter\HTTP\IncomingRequest(new \Config\App(),new \CodeIgniter\HTTP\URI('http://localhost/'),$json===null?null:json_encode($json),new \CodeIgniter\HTTP\UserAgent());
 $request->setGlobal('post',$post);return $request;
}
function controller($class,$request){\Config\Services::injectMock('request',$request);$c=new $class();service('response')->setStatusCode(200);$c->initController($request,service('response'),service('logger'));return $c;}
function fixture($db):array {
 $token=bin2hex(random_bytes(16));$nik='0000'.str_pad((string)random_int(0,999999999999),12,'0',STR_PAD_LEFT);
 $db->table('pengajuan_pendaftaran_anggota')->insert(['request_id'=>$token,'nomor_pengajuan'=>'TEST-'.$token,'payload_hash'=>str_repeat('0',64),
 'nama_lengkap'=>str_repeat('Nama ',20),'nik'=>$nik,'alamat_lengkap'=>str_repeat('Alamat lengkap ',20),
 'jenis_kelamin'=>'Perempuan','agama'=>'Islam','no_handphone'=>'08123456789','status'=>'menunggu','created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')]);
 return $db->table('pengajuan_pendaftaran_anggota')->where('id',$db->insertID())->get()->getRowArray();
}
try {
 $app=fixture($db);$id=(int)$app['id'];
 session()->set(['role'=>3,'user_id'=>1]);
 $c=controller(\App\Controllers\Admin\PendaftaranAnggotaController::class,requestFor());
 verify($c->approve($id)->getStatusCode()===403,'Non-admin cannot create account');
 session()->set('role',1);
 $folder=WRITEPATH.'uploads/pendaftaran_anggota';if(!is_dir($folder))mkdir($folder,0700,true);
 $filename='test_approval_'.bin2hex(random_bytes(12)).'.png';$source=$folder.'/'.$filename;$cleanup[]=$source;
 file_put_contents($source,base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a2S8AAAAASUVORK5CYII='));
 $db->table('pengajuan_pendaftaran_anggota')->where('id',$id)->update(['pas_foto'=>$filename,'dokumen_ktp'=>$filename,'dokumen_kk'=>$filename]);
 $response=$c->approve($id);verify($response->getStatusCode()===201,'Approval creates member and account');
 $credentials=json_decode($response->getBody(),true)['credentials'];
 $member=$db->table('dishub_anggota')->where('anggota_id',$credentials['user_id'])->get()->getRowArray();
 $cleanup[]=FCPATH.'uploads/anggota_foto/'.$member['anggota_foto'];
 verify($member['pendaftaran_id']==$id && password_verify($credentials['password'],$member['password']),'Account linked and password hashed');
 verify((bool)preg_match('/^[A-Z][a-z]+[A-Z][a-z]+[0-9]{4}$/',$credentials['password']),'Password uses two words plus four digits');
 verify($member['anggota_nama']===$app['nama_lengkap'] && $member['anggota_alamat']===$app['alamat_lengkap'],'Long name and address not truncated');
 verify($member['anggota_jnsklm']==='P' && (int)$member['anggota_staagamaid']===1,'Gender and religion mapping');
 verify(is_file(end($cleanup)) && str_starts_with($member['foto_ktp'],'pendaftaran/'),'Portrait copied and identity documents remain private');
 $after=$db->table('pengajuan_pendaftaran_anggota')->where('id',$id)->get()->getRowArray();
 verify($after['status']==='disetujui' && $after['anggota_id']==$member['anggota_id'],'Approval and member linkage saved');
 $history=$db->table('pengajuan_pendaftaran_riwayat')->where('pengajuan_id',$id)->get()->getResultArray();
 verify(!str_contains(json_encode($history),$credentials['password']) && !str_contains(json_encode($history),$member['password']),'No password or password hash in review history');
 verify($c->approve($id)->getStatusCode()===409,'Repeated approval cannot create another account or reveal password');
 verify($db->table('dishub_anggota')->where('pendaftaran_id',$id)->countAllResults()===1,'Only one member per application');
 $_SERVER['REQUEST_METHOD']='POST';
 $home=controller(\App\Controllers\Home::class,requestFor([],['username'=>$credentials['user_id'],'password'=>$credentials['password']]));
 $response=$home->loginApp();verify($response->getStatusCode()===403 && json_decode($response->getBody(),true)['code']==='PASSWORD_CHANGE_REQUIRED','Temporary password cannot enter dashboard');
 $newPassword='PasswordPribadiBaru123';
 $home=controller(\App\Controllers\Home::class,requestFor([],['username'=>$credentials['user_id'],'temporary_password'=>'wrong','new_password'=>$newPassword]));
 verify($home->changeInitialPassword()->getStatusCode()===401,'Wrong temporary password rejected');
 $home=controller(\App\Controllers\Home::class,requestFor([],['username'=>$credentials['user_id'],'temporary_password'=>$credentials['password'],'new_password'=>$newPassword]));
 verify($home->changeInitialPassword()->getStatusCode()===200,'First password changed');
 $updated=$db->table('dishub_anggota')->where('anggota_id',$credentials['user_id'])->get()->getRowArray();
 verify(!(bool)$updated['must_change_password'] && password_verify($newPassword,$updated['password']),'Password reset requirement cleared');
 $home=controller(\App\Controllers\Home::class,requestFor([],['username'=>$credentials['user_id'],'password'=>$newPassword]));
 verify($home->loginApp()->getStatusCode()===200,'New personal password can log in');
 $home=controller(\App\Controllers\Home::class,requestFor([],['username'=>$credentials['user_id'],'password'=>$credentials['password']]));
 verify($home->loginApp()->getStatusCode()===401,'Temporary password no longer accepted');
 $other=fixture($db);$db->table('dishub_anggota')->insert(['anggota_noktp'=>$other['nik'],'anggota_nama'=>'Existing fixture','password'=>password_hash('UnchangedPassword',PASSWORD_DEFAULT)]);
 $c=controller(\App\Controllers\Admin\PendaftaranAnggotaController::class,requestFor());
 verify($c->approve((int)$other['id'])->getStatusCode()===409,'Existing member NIK blocks approval');
 $missing=fixture($db);$db->table('pengajuan_pendaftaran_anggota')->where('id',$missing['id'])->update(['pas_foto'=>'missing-approval-test.png']);
 verify($c->approve((int)$missing['id'])->getStatusCode()===409,'Missing document rolls approval back');
 verify($db->table('dishub_anggota')->where('pendaftaran_id',$missing['id'])->countAllResults()===0,'No partial member after failure');
 verify($db->table('pengajuan_pendaftaran_anggota')->where('id',$missing['id'])->get()->getRowArray()['status']==='menunggu','Failed approval remains waiting');
} finally {
 $db->transRollback();
 foreach($cleanup as $file)if(is_file($file))unlink($file);
}
