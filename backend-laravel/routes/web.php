<?php
use Illuminate\Support\Facades\Route;
use App\Kreka\Http;
$root=dirname(base_path()).'/frontend';
Route::get('/',function()use($root){Http::session();return response()->file($root.'/index.html',['Cache-Control'=>'no-store']);});
Route::get('/admin',function()use($root){return response()->file($root.'/'.(Http::auth()?'admin.html':'login.html'),['Cache-Control'=>'no-store']);});
Route::get('/store.js',fn()=>response()->file($root.'/store.js',['Content-Type'=>'application/javascript']));
Route::get('/assets/{name}',fn($name)=>response()->file($root.'/assets/'.$name))->where('name','(logo|p[1-6])\.jpg');
