<?php
namespace App\Kreka;
final class Http {
  public static function config():array{
    if (defined('KREKA_LARAVEL')) {
      $db=config('database.connections.mysql');
      if(config('database.default')!=='mysql') throw new \RuntimeException('Atur DB_CONNECTION=mysql pada .env');
      return ['driver'=>'mysql','host'=>$db['host'],'port'=>$db['port'],'database'=>$db['database'],'user'=>$db['username'],'password'=>$db['password']??'','admin_password'=>config('kreka.admin_password')];
    }
    $file=dirname(__DIR__,2).'/demo-config.php';return is_file($file)?require $file:['driver'=>'file','admin_password'=>''];
  }
  public static function session():void{
    if (session_status() !== PHP_SESSION_ACTIVE) {
      // PHP native sessions are independent of Laravel SESSION_DRIVER.
      $path = dirname(__DIR__, 2).'/storage/framework/php-sessions';
      if (!is_dir($path) && !@mkdir($path, 0770, true) && !is_dir($path)) {
        throw new \RuntimeException('Folder session KREKA tidak dapat dibuat. Jalankan SETUP_KREKA.cmd.');
      }
      if (!is_writable($path)) throw new \RuntimeException('Folder session KREKA tidak dapat ditulis.');
      if (headers_sent()) throw new \RuntimeException('Session tidak dapat dimulai setelah output dikirim.');
      ini_set('session.use_strict_mode', '1');
      ini_set('session.use_only_cookies', '1');
      session_save_path($path);
      session_name('KREKADEMO');
      session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'samesite'=>'Strict','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off']);
      if (!session_start()) throw new \RuntimeException('Session KREKA gagal dimulai.');
    }
    $_SESSION['owner']??=bin2hex(random_bytes(24));
  }
  public static function auth():bool{self::session();return ($_SESSION['admin']??false)===true;}
  public static function api(string $action,string $method,string $body,string $scope):array{
    try{
      self::session();$admin=$scope==='admin';$owner=$_SESSION['owner'];
      if($method==='POST'){
        $origin=$_SERVER['HTTP_ORIGIN']??'';$host=$_SERVER['HTTP_HOST']??'';
        if($origin!==''&&!in_array($origin,['http://'.$host,'https://'.$host],true))return [403,['error'=>'Origin tidak diizinkan']];
        if(!str_starts_with($_SERVER['CONTENT_TYPE']??'','application/json'))return [415,['error'=>'Gunakan JSON']];
      }
      if($action==='login'&&$method==='POST'){$a=json_decode($body,true,512,JSON_THROW_ON_ERROR);$password=(string)self::config()['admin_password'];if(strlen($password)<12)return [503,['error'=>'Kata sandi pengelola belum dikonfigurasi.']];if(!hash_equals($password,(string)($a['password']??'')))return [401,['error'=>'Password tidak cocok']];session_regenerate_id(true);$_SESSION['admin']=true;return [200,['ok'=>true]];}
      if($action==='logout'&&$method==='POST'){unset($_SESSION['admin']);session_regenerate_id(true);return [200,['ok'=>true]];}
      if($admin&&!self::auth())return [401,['error'=>'Login admin diperlukan']];
      if($action==='product-photo'){if(!$admin)return [403,['error'=>'Login admin diperlukan']];return ProductPhoto::upload($method,$body);}
      if(in_array($action,['customer-register','customer-login','customer-logout','customer-me'],true)){
        if($admin)return [403,['error'=>'Gunakan portal pelanggan']];
        return CustomerAccounts::handle($action,$method,$body);
      }
      if($action==='customer-list'){
        if(!$admin)return [403,['error'=>'Login admin diperlukan']];
        if($method!=='GET')return [405,['error'=>'Gunakan GET']];
        return [200,['data'=>CustomerAccounts::directory()]];
      }
      $customer=$admin?null:CustomerAccounts::current();
      if(!$admin){
        // Guest owner is deliberately not the old anonymous order owner.
        $owner=$customer?$customer->owner_key:'guest-disabled';
        if(!$customer&&($action==='orders'||$action==='ai-studio'||($action==='state'&&$method==='POST')))return [401,['error'=>'Masuk ke akun pelanggan terlebih dahulu']];
      }
      if($action==='health'&&$method==='GET'){(new Repository(self::config()))->transact(fn($x)=>$x);return [200,['ok'=>true,'storage'=>self::config()['driver']??'file','runtime'=>defined('KREKA_LARAVEL')?'Laravel':'PHP lokal']];}
      if($action==='ai-studio'){
        if($method!=='POST')return [405,['error'=>'Gunakan POST']];
        if(strlen($body)>400000)return [413,['error'=>'Data AI terlalu besar']];
        if(!defined('KREKA_LARAVEL')||!config('kreka.gemini_key'))return [503,['error'=>'AI Studio belum aktif. Lanjutkan custom manual atau hubungi KREKA.']];
        $recent=array_values(array_filter($_SESSION['ai_requests']??[],fn($t)=>$t>time()-60));
        if(count($recent)>=4)return [429,['error'=>'Terlalu banyak permintaan. Coba lagi dalam satu menit.']];
        $recent[]=time();$_SESSION['ai_requests']=$recent;
        $a=json_decode($body,true,512,JSON_THROW_ON_ERROR);if(!is_array($a))return [422,['error'=>'Data tidak valid']];
        if(($a['consent']??false)!==true)return [422,['error'=>'Persetujuan pemrosesan ide melalui Gemini diperlukan.']];
        $service=new Service(new Repository(self::config()));
        return [200,['data'=>GeminiStudio::analyze($a,$service->get(false,$owner)['products'])]];
      }
      if(!in_array($action,['state','products','orders'],true))return [404,['error'=>'Endpoint tidak ditemukan']];
      $service=new Service(new Repository(self::config()));
      if(in_array($action,['products','orders'],true)){if($method!=='GET')return [405,['error'=>'Metode tidak tersedia']];return [200,['data'=>$service->get($admin,$owner)[$action]]];}
      if($method==='GET'){$data=$service->get($admin,$owner);if(!$admin){$data['customer']=CustomerAccounts::profile($customer);if(!$customer)$data['orders']=[];}return [200,$data];}
      if($method==='POST'){if(strlen($body)>6000000)return [413,['error'=>'Data terlalu besar']];$a=json_decode($body,true,512,JSON_THROW_ON_ERROR);$data=$service->save($a,$admin,$owner);if(!$admin)$data['customer']=CustomerAccounts::profile($customer);return [200,$data];}
      return [405,['error'=>'Metode tidak tersedia']];
    }catch(\PDOException $e){error_log($e->getMessage());return [503,['error'=>'Database belum siap. Periksa MySQL XAMPP, konfigurasi .env dan Laravel migration.']];}
    catch(\RuntimeException|\JsonException $e){return [str_contains($e->getMessage(),'Data berubah')?409:422,['error'=>$e->getMessage()]];}
    catch(\Throwable $e){error_log($e->getMessage());return [500,['error'=>'Server gagal memproses data. Cek terminal.']];}
  }
}
