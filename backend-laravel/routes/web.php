<?php
use Illuminate\Support\Facades\Route;
use App\Kreka\Http;
$root=dirname(base_path()).'/frontend';
Route::get('/',function()use($root){Http::session();return response()->file($root.'/index.html',['Cache-Control'=>'no-store']);});
Route::get('/admin',function()use($root){return response()->file($root.'/'.(Http::auth()?'admin.html':'login.html'),['Cache-Control'=>'no-store']);});
Route::get('/store.js',fn()=>response()->file($root.'/store.js',['Content-Type'=>'application/javascript']));
Route::get('/assets/{name}',function($name)use($root){
    if(!str_starts_with($name,'product-'))return response()->file($root.'/assets/'.$name);
    $path=storage_path('app/kreka-product-images/'.$name);
    abort_unless(is_file($path),404);
    $mime=['jpg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'];
    return response()->file($path,['Content-Type'=>$mime[pathinfo($name,PATHINFO_EXTENSION)],'X-Content-Type-Options'=>'nosniff','Cache-Control'=>'public, max-age=31536000, immutable']);
})->where('name','((logo|p[1-6])\.jpg|product-[a-f0-9]{64}\.(jpg|png|webp))');
