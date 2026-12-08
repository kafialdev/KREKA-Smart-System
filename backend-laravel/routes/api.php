<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Kreka\Http;
Route::match(['get','post'],'/v1/{action}',function(Request $r,string $action){date_default_timezone_set('Asia/Jakarta');if(!defined('KREKA_LARAVEL'))define('KREKA_LARAVEL',true);[$status,$data]=Http::api($action,$r->method(),$r->getContent(),$r->query('scope','customer'));return response()->json($data,$status)->header('Cache-Control','no-store');})->where('action','state|login|logout|health|products|orders|ai-studio|product-photo|customer-register|customer-login|customer-logout|customer-me|customer-list');
