<?php
// Local preflight. No secret values printed; no DB mutation (except optional creation).
$root=dirname(__DIR__);
chdir($root);
function fail(string $message):never {fwrite(STDERR,"GAGAL: $message\n");exit(1);}
if(version_compare(PHP_VERSION,'8.2.0','<'))fail('PHP minimal 8.2 diperlukan.');
foreach(['pdo_mysql','openssl','mbstring','fileinfo','session','dom','xml','ctype','tokenizer','curl'] as $ext)if(!extension_loaded($ext))fail("Extension PHP $ext belum aktif. Jalankan php --ini dan aktifkan di php.ini.");
foreach(['storage/framework/php-sessions','storage/framework/sessions','storage/framework/views','storage/framework/cache/data','storage/logs','bootstrap/cache'] as $dir){if(!is_dir($dir)&&!mkdir($dir,0770,true)&&!is_dir($dir))fail("Tidak bisa membuat $dir");if(!is_writable($dir))fail("Folder tidak dapat ditulis: $dir");}
if(!is_file('.env'))fail('File .env belum ada. Jalankan SETUP_KREKA.cmd.');
if(!is_file('vendor/autoload.php'))fail('Dependency belum terpasang. Jalankan SETUP_KREKA.cmd.');
require 'vendor/autoload.php';
try{
$app=require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!config('app.key')){if(in_array('--init',$argv,true)){echo "APP_KEY kosong; membuat kunci lokal.\n";$code=Illuminate\Support\Facades\Artisan::call('key:generate',['--force'=>true]);if($code!==0)fail('Tidak bisa membuat APP_KEY.');}else fail('APP_KEY kosong. Jalankan SETUP_KREKA.cmd.');}
if(strlen((string)config('kreka.admin_password'))<12 || config('kreka.admin_password')==='KrekaDemo!2026')fail('Atur KREKA_ADMIN_PASSWORD pada .env dengan kata sandi pribadi minimal 12 karakter, bukan sandi lama.');
if(config('database.default')!=='mysql')fail('DB_CONNECTION harus mysql.');
$d=config('database.connections.mysql');$name=(string)$d['database'];if(!preg_match('/^[A-Za-z0-9_]+$/D',$name))fail('Gunakan nama database dengan huruf, angka, underscore.');
$base='mysql:host='.$d['host'].';port='.$d['port'].';charset=utf8mb4';$opts=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION];
try{$pdo=new PDO($base.';dbname='.$name,$d['username'],$d['password']??'',$opts);}catch(PDOException $e){if((int)($e->errorInfo[1]??0)!==1049||!in_array('--init',$argv,true))throw $e;$pdo=new PDO($base,$d['username'],$d['password']??'',$opts);$pdo->exec('CREATE DATABASE IF NOT EXISTS `'.$name.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');$pdo=new PDO($base.';dbname='.$name,$d['username'],$d['password']??'',$opts);echo "Database baru dibuat.\n";}
echo 'OK PHP '.PHP_VERSION.' | Laravel '.$app->version().PHP_EOL;
echo 'OK Database '.$name.' | '.$pdo->query('SELECT VERSION()')->fetchColumn().PHP_EOL;
echo 'OK Session directory (native + Laravel) writable'.PHP_EOL;
if(!in_array('--init',$argv,true)){foreach(['products','orders','order_items','payments','expenses','inventory','inventory_movements','kreka_meta','migrations'] as $t)$pdo->query('SELECT 1 FROM `'.$t.'` LIMIT 1');echo "OK 9 tabel tersedia.\n";}
}catch(PDOException $e){fail('Koneksi/tabel database bermasalah (SQLSTATE '.$e->getCode().', driver '.($e->errorInfo[1]??'n/a').'). Cek MySQL XAMPP, DB_DATABASE, akun dan migration.');}catch(Throwable $e){fail(get_class($e).': periksa storage/logs/laravel.log dan konfigurasi Laravel.');}
