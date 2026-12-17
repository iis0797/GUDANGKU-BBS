<?php
declare(strict_types=1);
require_once __DIR__.'/../../service.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function send(int $status,array $body):never{http_response_code($status);echo json_encode($body,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
try{
 if(!loggedIn())throw new ApiError(401,'UNAUTHORIZED','Silakan login');
 $route=trim((string)($_GET['route']??($_SERVER['PATH_INFO']??'')),'/');
 $method=$_SERVER['REQUEST_METHOD'];
 $body=[];
 if(in_array($method,['POST','PUT'],true)){
   $body=json_decode(file_get_contents('php://input'),true);
   if(!is_array($body))throw new ApiError(400,'BAD_JSON','Body JSON tidak valid');
 }
 $svc=new GudangService(db());
 if($route==='bahan-baku'&&$method==='GET')send(200,$svc->listBahan($_GET));
 if($route==='bahan-baku'&&$method==='POST')send(201,$svc->saveBahan($body));
 if(preg_match('~^bahan-baku/(\d+)$~',$route,$m)&&$method==='PUT')send(200,$svc->saveBahan($body,(int)$m[1]));
 if($route==='pengeluaran'&&$method==='POST')send(201,$svc->outbound($body));
 if($route==='pengeluaran'&&$method==='GET')send(200,$svc->history());
 if(preg_match('~^pengeluaran/(\d+)$~',$route,$m)&&$method==='GET')send(200,$svc->detail((int)$m[1]));
 throw new ApiError(404,'ROUTE_NOT_FOUND','Endpoint tidak ditemukan');
}catch(ApiError $e){send($e->status,['error'=>['code'=>$e->errorCode,'message'=>$e->getMessage()]]);}
catch(Throwable $e){error_log($e->getMessage());send(500,['error'=>['code'=>'SERVER_ERROR','message'=>'Kesalahan server. Periksa koneksi database dan log PHP.']]);}
