<?php
ini_set('display_errors','0');
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__.'/config.php';
function out($code,$data){while(ob_get_level())ob_end_clean();http_response_code($code);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
function body(){$raw=file_get_contents('php://input');$data=json_decode($raw,true);if(!is_array($data))out(400,['ok'=>false,'message'=>'Request JSON সঠিক নয়।']);return $data;}
function valid_uid($uid){return is_string($uid)&&preg_match('/^[A-Za-z0-9_-]{1,100}$/',$uid);}
function fb($path,$method='GET',$data=null){
 $url=rtrim(FIREBASE_DB_URL,'/').'/'.ltrim($path,'/').'.json';
 $ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_TIMEOUT=>20,CURLOPT_HTTPHEADER=>['Content-Type: application/json']]);
 if($data!==null)curl_setopt($ch,CURLOPT_POSTFIELDS,json_encode($data));
 $raw=curl_exec($ch);$err=curl_error($ch);$status=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
 if($raw===false||$status<200||$status>=300)throw new Exception('Firebase request failed: '.$err.' HTTP '.$status);
 return json_decode($raw,true);
}
function np($endpoint,$data){
 if(NAGORIKPAY_API_KEY==='PASTE_YOUR_LIVE_API_KEY_HERE')throw new Exception('API key config.php-এ বসানো হয়নি।');
 $ch=curl_init('https://api.nagorikpay.com'.$endpoint);
 curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($data),CURLOPT_HTTPHEADER=>['API-KEY: '.NAGORIKPAY_API_KEY,'Content-Type: application/json'],CURLOPT_TIMEOUT=>30]);
 $raw=curl_exec($ch);$err=curl_error($ch);$status=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
 $j=json_decode($raw?:'',true);if($raw===false)throw new Exception('NagorikPay connection failed: '.$err);
 if(!is_array($j))throw new Exception('NagorikPay খালি/ভুল JSON পাঠিয়েছে (HTTP '.$status.').');
 if($status<200||$status>=300)throw new Exception($j['message']??('NagorikPay HTTP '.$status));
 return $j;
}
