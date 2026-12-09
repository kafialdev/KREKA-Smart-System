<?php
namespace App\Kreka;
use RuntimeException;
final class Service {
  public function __construct(private Repository $repo){}
  private static function check($ok,$msg):void{if(!$ok)throw new RuntimeException($msg);}
  private static function money($v):int{self::check(is_numeric($v)&&$v>=0&&$v<=1000000000000&&floor((float)$v)==(float)$v,'Nominal tidak valid');return (int)$v;}
  private static function str($v,$max=500):string{self::check(is_string($v)&&strlen($v)<=$max,'Teks tidak valid');return trim($v);}
  private static function image($v):string{
    if($v===null||$v==='')return '';
    self::check(is_string($v)&&strlen($v)<=360000&&preg_match('~^data:image/(png|jpeg|webp);base64,([A-Za-z0-9+/=]+)$~D',$v,$m),'Pilih PNG, JPEG atau WebP maksimal 250 KB');
    $raw=base64_decode($m[2],true);self::check($raw!==false&&strlen($raw)<=250000,'Gambar terlalu besar');$info=@getimagesizefromstring($raw);self::check($info!==false&&($info['mime']??'')==='image/'.$m[1],'Format gambar tidak valid');return $v;
  }
  private static function date():string{return date('Y-m-d');}
  private static function log(&$o,$s):void{$o['status']=$s;$o['logs'][]=['status'=>$s,'date'=>date(DATE_ATOM)];}
  private static function due($o):int{return max(0,($o['amount']??0)-($o['discount']??0)+($o['shipping']??0)-array_sum(array_column($o['payments']??[],'amount')));}
  public static function view(array $x,bool $admin,string $owner):array{
    foreach($x['orders'] as &$o){if($admin){unset($o['_owner']);} }unset($o);
    if($admin)return $x;
    $x['products']=array_values(array_filter($x['products'],fn($p)=>$p['active']??false));foreach($x['products'] as &$p)unset($p['cost']);unset($p);
    $x['orders']=array_values(array_filter($x['orders'],fn($o)=>($o['_owner']??'')===$owner));
    foreach($x['orders'] as &$o){unset($o['_owner'],$o['shippingActual'],$o['fee']);foreach($o['items']??[] as $i=>$v)unset($o['items'][$i]['cost']);}unset($o);
    foreach(['expenses','materials','moves','aux'] as $k)$x[$k]=[];return $x;
  }
  public function get(bool $admin,string $owner):array{return self::view($this->repo->transact(fn($x)=>$x),$admin,$owner);}
  public function save(array $payload,bool $admin,string $owner):array{
    $new=$this->repo->transact(function($old)use($payload,$admin,$owner){
      self::check(isset($payload['rev'])&&(int)$payload['rev']===$old['rev'],'Data berubah di portal lain. Muat ulang lalu ulangi tindakan.');
      $next=$admin?$this->adminSave($old,$payload):$this->customerSave($old,$payload,$owner);
      $next['rev']=$old['rev']+1;return $next;
    },true);return self::view($new,$admin,$owner);
  }
  private function customerSave($old,$input,$owner):array{
    self::check(is_array($input['orders']??null),'Data pesanan tidak valid');
    $map=[];foreach($old['orders'] as $idx=>$o)$map[$o['id']]=$idx;
    foreach($input['orders'] as $o){
      $id=self::str($o['id']??'',64);self::check(preg_match('/^(KC|CR)-[A-Z0-9-]+$/D',$id),'Nomor pesanan tidak valid');
      if(!isset($map[$id])){
        $kind=$o['kind']??'';self::check(in_array($kind,['catalog','custom'],true),'Jenis pesanan tidak valid');
        $v=['id'=>$id,'kind'=>$kind,'channel'=>'Website','_owner'=>$owner,'customer'=>self::str($o['customer']??'Pelanggan website',150),'phone'=>self::str($o['phone']??'',40),'address'=>self::str($o['address']??'',1000),'date'=>self::date(),'payments'=>[],'logs'=>[],'discount'=>0,'shipping'=>0,'shippingActual'=>0];
        if($kind==='custom'){
          $b=$o['brief']??[];$qty=self::money($b['qty']??0);self::check($qty>=1&&$qty<=10000,'Jumlah tidak valid');
          $idea=self::str($b['idea']??'',5000);self::check($idea!=='','Ide wajib diisi');$v['name']=self::str($b['type']??'Custom',200);$v['qty']=$qty;$v['amount']=null;$v['dpRate']=50;$v['brief']=['type'=>$v['name'],'qty'=>$qty,'idea'=>$idea,'date'=>self::str($b['date']??'',30),'file'=>self::str($b['file']??'',255),'customer'=>$v['customer'],'image'=>self::image($b['image']??'')];self::log($v,'Menunggu review');
        }else{
          self::check($v['customer']!==''&&$v['phone']!=='','Nama dan kontak wajib diisi');$v['delivery']=$o['delivery']??'';self::check(in_array($v['delivery'],['pickup','courier'],true),'Pengiriman tidak valid');self::check($v['delivery']==='pickup'||$v['address']!=='','Alamat wajib diisi');
          $v['items']=[];$v['amount']=0;$totQty=[];self::check(!empty($o['items'])&&count($o['items'])<=100,'Keranjang kosong atau terlalu banyak');
          foreach($o['items'] as $i){$p=null;foreach($old['products'] as $product)if($product['id']==($i['id']??null)&&$product['active']){$p=$product;break;}self::check($p!==null,'Produk tidak tersedia');$qty=self::money($i['qty']??0);self::check($qty>=1&&$qty<=10000,'Jumlah tidak valid');$conf=self::str($i['config']??'Desain standar',500);$price=$p['price'];/* KREKA_STOCK_POLICY_V1 */ self::check($p['stock']>0,'Stok produk habis');$totQty[$p['id']]=($totQty[$p['id']]??0)+$qty;self::check($totQty[$p['id']]<=$p['stock'],'Stok tidak cukup');if($conf!=='Desain standar'){self::check($p['custom'],'Produk tidak mendukung personalisasi');$parts=explode(' · ',$conf);self::check(count($parts)>=3&&in_array($parts[1],['Standar','Besar'],true),'Konfigurasi tidak valid');if($parts[1]==='Besar')$price+=5000;}
            $v['items'][]=['id'=>$p['id'],'name'=>$p['name'],'qty'=>$qty,'price'=>$price,'cost'=>$p['cost'],'config'=>$conf];$v['amount']+=$price*$qty;
          }$v['name']=implode(', ',array_column($v['items'],'name'));self::log($v,$v['delivery']==='pickup'?'Menunggu pembayaran':'Menunggu konfirmasi ongkir');
        }array_unshift($old['orders'],$v);$map=[];foreach($old['orders'] as $idx=>$ord)$map[$ord['id']]=$idx;continue;
      }
      $k=$map[$id];$v=$old['orders'][$k];self::check(($v['_owner']??'')===$owner,'Pesanan bukan milik sesi ini');
      $before=$v['status'];$after=$o['status']??'';
      if($before!==$after){
        if($before==='Menunggu persetujuan harga'&&$after==='Menunggu desain')self::log($v,$after);
        elseif($before==='Menunggu persetujuan desain'&&$after==='Menunggu pembayaran'){$v['approvedVersion']=$v['designVersion'];self::log($v,$after);}
        elseif($before==='Menunggu persetujuan desain'&&$after==='Revisi desain'){$v['revisionNote']=self::str($o['revisionNote']??'',1000);self::log($v,$after);}
        else self::check(false,'Perubahan status pelanggan tidak diizinkan');
      }
      if(!empty($o['pending'])&&empty($v['pending'])){self::check(in_array($v['status'],['Menunggu pembayaran','DP belum cukup','Siap diproses','Printing','Finishing','QC','Siap dikirim'],true),'Tahap pembayaran tidak valid');$a=self::money($o['pending']['amount']??0);self::check($a>0&&$a<=self::due($v),'Pembayaran melebihi tagihan');$m=$o['pending']['method']??'';self::check(in_array($m,['Transfer','QRIS'],true),'Metode tidak valid');$v['pending']=['amount'=>$a,'method'=>$m,'date'=>self::date()];}
      $old['orders'][$k]=$v;
    }return $old;
  }
  private function adminSave($old,$input):array{
    // Admin demo is trusted but totals, numeric fields, owner and completion are checked.
    foreach(['products','orders','expenses','materials','moves'] as $k)self::check(isset($input[$k])&&is_array($input[$k]),'Struktur data tidak valid');
    $owners=[];$previous=[];foreach($old['orders'] as $o){$owners[$o['id']]=$o['_owner']??'';$previous[$o['id']]=$o;}
    $seen=[];foreach($input['products'] as &$p){$id=filter_var($p['id'],FILTER_VALIDATE_INT);self::check($id>0&&!isset($seen[$id]),'ID produk ganda');$seen[$id]=true;$p['name']=self::str($p['name'],255);foreach(['price','cost','stock'] as $k)$p[$k]=self::money($p[$k]);self::check($p['price']>0,'Harga produk harus positif');self::check(preg_match('~^(assets/[a-zA-Z0-9_.-]+|data:image/(png|jpeg|webp);base64,[A-Za-z0-9+/=]+)$~D',$p['img']??'')===1,'Gambar produk tidak valid');}unset($p);
        // Protect products referenced by order history.
    $remaining=array_column($input['products'],'id');
    foreach(array_merge($old['orders'],$input['orders']) as $order){
      foreach($order['items']??[] as $item){
        $pid=$item['id']??null;
        if($pid!==null && in_array($pid,array_column($old['products'],'id'))){
          self::check(in_array($pid,$remaining),'Produk memiliki riwayat pesanan. Gunakan Nonaktif.');
        }
      }
    }
$newlyCompleted=[];$seen=[];foreach($input['orders'] as &$o){$id=self::str($o['id'],64);self::check(preg_match('/^(KC|CR)-[A-Z0-9-]+$/D',$id)&&!isset($seen[$id]),'ID pesanan tidak valid');$seen[$id]=true;$o['_owner']=$owners[$id]??'';
      $prior=$previous[$id]??null;
      $status=$o['status']??'';
      $allowed=['Menunggu review'=>['Menunggu persetujuan harga'],'Menunggu persetujuan harga'=>[], 'Menunggu desain'=>['Menunggu persetujuan desain'],'Revisi desain'=>['Menunggu persetujuan desain'],'Menunggu persetujuan desain'=>[], 'Menunggu konfirmasi ongkir'=>['Menunggu pembayaran'],'Menunggu pembayaran'=>['DP belum cukup','Siap diproses'],'DP belum cukup'=>['Siap diproses'],'Siap diproses'=>['Printing'],'Printing'=>['Finishing'],'Finishing'=>['QC'],'QC'=>['Siap dikirim'],'Siap dikirim'=>['Dikirim','Selesai'],'Dikirim'=>['Selesai'],'Selesai'=>[],'Dibatalkan'=>[]];
      self::check(isset($allowed[$status]),'Status pesanan tidak valid');
      self::check(in_array($o['kind']??'', ['catalog','custom','manual'],true),'Jenis pesanan tidak valid');
      if($prior){
        self::check($o['kind']===$prior['kind'],'Jenis pesanan tidak boleh diubah');
        if(in_array($prior['status'],['Selesai','Dibatalkan'],true))self::check($o==$prior,'Pesanan final tidak dapat diubah');
        self::check($status===$prior['status']||in_array($status,$allowed[$prior['status']]??[],true),'Perubahan status tidak diizinkan');
        if($status==='Selesai'&&$prior['status']==='Siap dikirim')self::check(($o['delivery']??'')==='pickup','Tandai paket dikirim dahulu');
        self::check(($o['approvedVersion']??null)===($prior['approvedVersion']??null),'Persetujuan desain hanya oleh pelanggan');
        $previousPayments=$prior['payments']??[];
        self::check(array_slice($o['payments']??[],0,count($previousPayments))==$previousPayments,'Riwayat pembayaran tidak boleh diubah');
      }else self::check($o['kind']==='manual'&&in_array($status,['Menunggu pembayaran','DP belum cukup','Siap diproses','Selesai'],true),'Pesanan baru admin harus melalui kasir');
      if($status==='Selesai'&&(!$prior||$prior['status']!=='Selesai')){$newlyCompleted[]=$o;$o['completed']=self::date();}
      if(isset($o['designImage']))$o['designImage']=self::image($o['designImage']);if($o['amount']!==null){$o['amount']=self::money($o['amount']);$sum=0;$o['items']=$o['items']??[];foreach($o['items'] as &$i){foreach(['qty','price','cost'] as $k)$i[$k]=self::money($i[$k]);self::check($i['qty']>0,'Jumlah tidak valid');$sum+=$i['qty']*$i['price'];}unset($i);self::check($sum===$o['amount'],'Subtotal tidak cocok');}
      foreach(['discount','shipping','shippingActual'] as $k)$o[$k]=self::money($o[$k]??0);self::check($o['discount']<=($o['amount']??0),'Diskon tidak valid');$paid=0;$o['payments']=$o['payments']??[];foreach($o['payments'] as &$p){$p['amount']=self::money($p['amount']);self::check($p['amount']>0,'Pembayaran kosong');$p['method']=self::str($p['method']??'',50);self::check(in_array($p['method'],['Tunai','Transfer','QRIS'],true),'Metode pembayaran tidak valid');$p['date']=self::str($p['date']??'',10);self::check(preg_match('/^\d{4}-\d{2}-\d{2}$/D',$p['date']),'Tanggal pembayaran tidak valid');$paid+=$p['amount'];}unset($p);self::check($paid<=($o['amount']??0)-$o['discount']+$o['shipping'],'Pembayaran melebihi tagihan');if(isset($o['dpRate'])){self::check(is_numeric($o['dpRate'])&&$o['dpRate']>=1&&$o['dpRate']<=100,'Persentase DP tidak valid');}if($o['status']==='Selesai')self::check($o['amount']!==null&&self::due($o)===0,'Pesanan belum lunas');if($o['kind']==='catalog'&&in_array($o['status'],['Siap diproses','Printing','Finishing','QC','Siap dikirim','Dikirim','Selesai'],true))self::check($o['amount']!==null&&self::due($o)===0,'Pembayaran katalog belum lunas');if($o['kind']==='manual'&&in_array($o['status'],['Siap diproses','Printing','Finishing','QC','Siap dikirim','Dikirim','Selesai'],true))self::check($paid>=ceil(($o['amount']-$o['discount'])*($o['dpRate']??100)/100),'Pembayaran minimum belum terpenuhi');if($o['kind']==='custom'&&in_array($o['status'],['Siap diproses','Printing','Finishing','QC','Siap dikirim','Dikirim','Selesai'],true)){self::check(!empty($o['designVersion'])&&($o['approvedVersion']??null)===$o['designVersion'],'Desain belum disetujui');self::check($paid>=ceil(($o['amount']-$o['discount'])*($o['dpRate']??50)/100),'DP belum cukup');}
    }unset($o);foreach($previous as $id=>$o)self::check(isset($seen[$id]),'Riwayat pesanan tidak boleh dihapus');
    // Validate stock delta against previous server snapshot, not browser alone.
    $needed=[];foreach($newlyCompleted as $o)foreach($o['items']??[] as $i)if(!empty($i['id'])&&($i['config']??'')==='Desain standar')$needed[$i['id']]=($needed[$i['id']]??0)+self::money($i['qty']);
    $oldStock=array_column($old['products'],'stock','id');$newStock=array_column($input['products'],'stock','id');
    foreach($needed as $pid=>$qty){self::check(isset($oldStock[$pid],$newStock[$pid])&&$oldStock[$pid]>=$qty&&$newStock[$pid]===$oldStock[$pid]-$qty,'Stok transaksi tidak cocok atau tidak cukup');}
    foreach($input['expenses'] as &$e)$e['amount']=self::money($e['amount']);unset($e);
    foreach($input['materials'] as $m)self::check(is_numeric($m['stock']??null)&&$m['stock']>=0&&$m['stock']<=1000000000,'Stok bahan tidak valid');
    foreach(['products','orders','expenses','materials','moves'] as $k)$old[$k]=array_values($input[$k]);$old['aux']=is_array($input['aux']??null)?$input['aux']:$old['aux'];return $old;
  }
}
