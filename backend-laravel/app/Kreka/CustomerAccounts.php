<?php
namespace App\Kreka;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Database\QueryException;
use RuntimeException;

final class CustomerAccounts {
    private static function publicRow($r): array {
        return ['id'=>(int)$r->id,'name'=>$r->name,'email'=>$r->email,'phone'=>$r->phone];
    }
    public static function current(): ?object {
        if (empty($_SESSION['customer_id'])) return null;
        $r=DB::table('customers')->where('id',$_SESSION['customer_id'])->where('active',1)->first();
        if (!$r) unset($_SESSION['customer_id']);
        return $r;
    }
    public static function profile(?object $r): ?array { return $r ? self::publicRow($r) : null; }
    public static function handle(string $action,string $method,string $body): array {
        if ($action==='customer-me') return $method==='GET' ? [200,['customer'=>self::profile(self::current())]] : [405,['error'=>'Gunakan GET']];
        if ($method!=='POST') return [405,['error'=>'Gunakan POST']];
        if ($action==='customer-logout') {unset($_SESSION['customer_id']);session_regenerate_id(true);return [200,['ok'=>true]];}
        if (strlen($body)>8192) return [413,['error'=>'Data akun terlalu besar']];
        $a=json_decode($body,true,512,JSON_THROW_ON_ERROR);
        if (!is_array($a)) return [422,['error'=>'Data tidak valid']];
        $email=is_string($a['email']??null)?strtolower(trim($a['email'])):'';
        $pass=is_string($a['password']??null)?$a['password']:'';
        $key='kreka-account:'.hash('sha256',($_SERVER['REMOTE_ADDR']??'local').'|'.$action);
        if (RateLimiter::tooManyAttempts($key,12)) return [429,['error'=>'Terlalu banyak percobaan. Coba lagi dalam satu menit.']];
        RateLimiter::hit($key,60);
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254||strlen($pass)>72||strlen($pass)<1) return [422,['error'=>'Email atau kata sandi tidak valid']];
        if ($action==='customer-register') {
            $name=is_string($a['name']??null)?trim($a['name']):'';
            $phone=is_string($a['phone']??null)?trim($a['phone']):'';
            if ($name===''||strlen($name)>150||!preg_match('/^\+?[0-9][0-9 ()-]{7,24}$/D',$phone)||strlen($pass)<8) return [422,['error'=>'Isi nama, nomor WhatsApp yang valid dan kata sandi minimal 8 karakter']];
            if (DB::table('customers')->where('email',$email)->exists()) return [409,['error'=>'Email sudah terdaftar. Silakan masuk.']];
            try {$id=DB::table('customers')->insertGetId(['name'=>$name,'email'=>$email,'phone'=>$phone,'password_hash'=>Hash::make($pass),'owner_key'=>'customer-'.bin2hex(random_bytes(24)),'active'=>1,'created_at'=>now(),'updated_at'=>now()]);}
            catch(QueryException $e){if (($e->errorInfo[1]??0)==1062)return [409,['error'=>'Email sudah terdaftar. Silakan masuk.']];throw $e;}
            $r=DB::table('customers')->where('id',$id)->first();
        } else {
            $r=DB::table('customers')->where('email',$email)->where('active',1)->first();
            if (!$r||!Hash::check($pass,$r->password_hash)) return [401,['error'=>'Email atau kata sandi tidak cocok']];
            if (Hash::needsRehash($r->password_hash)) DB::table('customers')->where('id',$r->id)->update(['password_hash'=>Hash::make($pass),'updated_at'=>now()]);
        }
        session_regenerate_id(true);$_SESSION['customer_id']=(int)$r->id;
        return [200,['ok'=>true,'customer'=>self::publicRow($r)]];
    }
    public static function directory(): array {
        $customers=DB::table('customers')->select('id','name','email','phone','active','created_at','owner_key')->orderByDesc('id')->get();
        $stats=DB::table('orders')->selectRaw('owner_key, COUNT(*) AS order_count')->groupBy('owner_key')->pluck('order_count','owner_key');
        return array_map(function($r)use($stats){$v=(array)$r;$v['order_count']=(int)($stats[$r->owner_key]??0);unset($v['owner_key']);return $v;},$customers->all());
    }
}
