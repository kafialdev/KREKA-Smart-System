<?php
require __DIR__.'/../backend-laravel/app/Kreka/GeminiStudio.php';
use App\Kreka\GeminiStudio as G;
function check($condition,$label){if(!$condition)throw new RuntimeException($label);echo 'PASS '.$label.PHP_EOL;}
function rejects($fn){try{$fn();return false;}catch(RuntimeException){return true;}}
check(G::input(['idea'=>'25 keychain logo','qty'=>25,'budget'=>15000])['qty']===25,'valid input');
check(rejects(fn()=>G::input(['idea'=>'x'])),'reject short idea');
check(rejects(fn()=>G::input(['idea'=>'custom keychain','qty'=>-1])),'reject invalid qty');
check(rejects(fn()=>G::input(['idea'=>'custom keychain','budget'=>-5])),'reject invalid budget');
check(rejects(fn()=>G::input(['idea'=>'custom keychain','image'=>'test'])),'reject photo without consent');
check(rejects(fn()=>G::input(['idea'=>'custom keychain','image'=>'test','consent'=>true])),'reject malformed image');
$catalog=[['id'=>1,'name'=>'Produk A','price'=>15000],['id'=>2,'name'=>'Produk B','price'=>20000]];
$r=G::normalize(['summary'=>'Usulan desain','concepts'=>[['title'=>'A','description'=>'Bentuk bulat','shape'=>'Bulat','colors'=>'Biru','size'=>'5 cm','material'=>'PLA','notes'=>'Periksa kekuatan']], 'questions'=>['Ukuran?'],'risks'=>['Toleransi'],'product_ids'=>[1,999]],$catalog);
check(count($r['concepts'])===1&&count($r['products'])===1&&$r['products'][0]['id']===1,'validate model output and catalog ids');
check(rejects(fn()=>G::normalize(['summary'=>'a','concepts'=>[]],$catalog)),'reject empty model output');
check(G::schema()['type']==='OBJECT','structured response schema');
