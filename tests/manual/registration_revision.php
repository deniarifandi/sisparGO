<?php
// Local integration test: all synthetic database writes are rolled back.
if (PHP_SAPI !== 'cli') exit(1);
ob_start();
define('FCPATH', dirname(__DIR__, 2).'/public/');
define('ENVIRONMENT','development');
require FCPATH.'../app/Config/Paths.php';
$paths=new \Config\Paths();require $paths->systemDirectory.'/Boot.php';
\CodeIgniter\Boot::bootConsole($paths);
$db=db_connect();$db->transBegin();
function check($ok,$label){if(!$ok)throw new \RuntimeException($label);echo "PASS $label\n";}
$request=new \CodeIgniter\HTTP\IncomingRequest(new \Config\App(),new \CodeIgniter\HTTP\URI('http://localhost/'),null,new \CodeIgniter\HTTP\UserAgent());
$public=new \App\Controllers\PengajuanPendaftaran();
$admin=new \App\Controllers\Admin\PendaftaranAnggotaController();
$public->initController($request,service('response'),service('logger'));
$admin->initController($request,service('response'),service('logger'));
$token=bin2hex(random_bytes(16));
$fields=['request_id'=>$token,'nama_lengkap'=>'TEST REVISION','nik'=>'0000'.str_pad((string)random_int(0,999999999999),12,'0',STR_PAD_LEFT)];
try {
 $request->setGlobal('post',$fields);
 $response=$public->store();check($response->getStatusCode()===201,'New application recorded');
 $code=json_decode($response->getBody(),true)['data']['nomor_pengajuan'];
 $row=$db->table('pengajuan_pendaftaran_anggota')->where('request_id',$token)->get()->getRowArray();$id=$row['id'];
 $get=fn()=>$db->table('pengajuan_pendaftaran_anggota')->where('id',$id)->get()->getRowArray();
 $db->table('pengajuan_pendaftaran_anggota')->where('id',$id)->update(['dokumen_ktp'=>'fixture-retained.png']);
 session()->set(['role'=>1,'user_id'=>'test-review']);
 $request->setGlobal('post',['catatan_verifikasi'=>'']);$admin->requestCorrection((int)$id);
 check($get()['status']==='menunggu','Correction requires note');
 $request->setGlobal('post',['catatan_verifikasi'=>'Perbaiki nama dan foto']);$admin->requestCorrection((int)$id);
 check($get()['status']==='perlu_perbaikan','Admin requests correction');
 $request->setGlobal('post',['nik'=>$fields['nik'],'nomor_pengajuan'=>'WRNG-CODE']);
 check($public->revisionData()->getStatusCode()===404,'Wrong credentials denied');
 $request->setGlobal('post',['nik'=>$fields['nik'],'nomor_pengajuan'=>$code]);
 service('response')->setStatusCode(200);
 $data=json_decode($public->revisionData()->getBody(),true)['data'];
 check($data['nama_lengkap']==='TEST REVISION' && $data['dokumen_ktp_tersedia']===true,'Editable data and existing document flag');
 check(!isset($data['payload_hash']) && !isset($data['dokumen_ktp']),'Private metadata not exposed');
 $revision=array_merge($fields,['request_id'=>bin2hex(random_bytes(16)),'nomor_pengajuan'=>$code,'nama_lengkap'=>'TEST REVISED']);
 $request->setGlobal('post',$revision);
 check($public->revise()->getStatusCode()===201,'Revision accepted');
 $after=$get();check($after['status']==='menunggu' && $after['nomor_pengajuan']===$code,'Same code and waiting status');
 check($after['dokumen_ktp']==='fixture-retained.png','Unchanged document preserved');
 check($after['nama_lengkap']==='TEST REVISED' && $after['catatan_verifikasi']===null,'Updated data and cleared current review');
 check($public->revise()->getStatusCode()===200,'Identical retry is idempotent');
 $revision['request_id']=bin2hex(random_bytes(16));$request->setGlobal('post',$revision);
 check($public->revise()->getStatusCode()===409,'Waiting applications cannot be edited');
 $request->setGlobal('post',['catatan_verifikasi'=>'Tidak memenuhi syarat']);$admin->reject((int)$id);
 check($get()['status']==='ditolak','Final rejection');
 $request->setGlobal('post',$revision);
 check($public->revise()->getStatusCode()===409,'Final rejection cannot be resubmitted');
 $history=$db->table('pengajuan_pendaftaran_riwayat')->where('pengajuan_id',$id)->orderBy('id')->get()->getResultArray();
 check(count($history)===4,'History includes initial submission, correction, revision, final rejection');
 $before=json_decode($history[2]['data_sebelum'],true);
 $after=json_decode($history[2]['data_sesudah'],true);
 check($before['nama_lengkap']==='TEST REVISION' && $after['nama_lengkap']==='TEST REVISED','Before and after snapshots retained');
} finally { $db->transRollback(); }
