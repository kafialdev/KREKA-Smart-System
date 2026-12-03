<?php
namespace App\Kreka;
use PDO; use RuntimeException;
final class Repository {
  private ?PDO $pdo=null; private string $file;
  public function __construct(array $cfg){
    $this->file=$cfg['file']??dirname(__DIR__,2).'/storage/demo-state.json';
    if(($cfg['driver']??'file')==='mysql'){
      $this->pdo=new PDO('mysql:host='.($cfg['host']??'127.0.0.1').';port='.($cfg['port']??3306).';dbname='.$cfg['database'].';charset=utf8mb4',$cfg['user'],$cfg['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
    }
  }
  public static function seed():array{return json_decode(file_get_contents(__DIR__.'/seed.json'),true,512,JSON_THROW_ON_ERROR);}
  private function json($x):string{return json_encode($x,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);}
  private function decode($x):array{return json_decode($x,true,512,JSON_THROW_ON_ERROR);}
  private function exec($sql,$args=[]):void{$s=$this->pdo->prepare($sql);$s->execute($args);}
  public function transact(callable $fn,bool $write=false):array{
    if(!$this->pdo){
      $dir=dirname($this->file);if(!is_dir($dir))mkdir($dir,0770,true);
      $lock=fopen($this->file.'.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('Penyimpanan terkunci');
      try{$old=is_file($this->file)?$this->decode(file_get_contents($this->file)):self::seed();$new=$fn($old);if($write||!is_file($this->file)){ $tmp=$this->file.'.tmp';if(file_put_contents($tmp,$this->json($write?$new:$old))===false||!rename($tmp,$this->file))throw new RuntimeException('Gagal menyimpan data');}return $new;}finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    $p=$this->pdo;$p->beginTransaction();try{
      $this->exec('INSERT IGNORE INTO kreka_meta(id,revision,aux) VALUES(1,0,?)',['{}']);
      $meta=$p->query('SELECT * FROM kreka_meta WHERE id=1 FOR UPDATE')->fetch(PDO::FETCH_ASSOC);
      $old=['rev'=>(int)$meta['revision'],'aux'=>$this->decode($meta['aux'])];
      foreach(['products'=>'products','orders'=>'orders','expenses'=>'expenses','materials'=>'inventory','moves'=>'inventory_movements'] as $key=>$table){$old[$key]=array_map(fn($r)=>$this->decode($r['payload']),$p->query('SELECT payload FROM '.$table.' ORDER BY '.($key==='orders'?'created_date DESC,id DESC':'id ASC'))->fetchAll(PDO::FETCH_ASSOC));}
      if(!$old['products']&&$old['rev']===0){$old['products']=self::seed()['products'];$this->persist($old);}
      $new=$fn($old);if($write)$this->persist($new);$p->commit();return $new;
    }catch(\Throwable $e){$p->rollBack();throw $e;}
  }
  private function persist(array $x):void{
    // Small local demo: rebuild relational rows atomically, not incremental production CRUD.
    foreach(['order_items','payments','orders','products','expenses','inventory','inventory_movements'] as $t)$this->exec('DELETE FROM '.$t);
    foreach($x['products'] as $v)$this->exec('INSERT INTO products VALUES(?,?,?,?,?,?)',[$v['id'],$v['name'],$v['price'],$v['cost'],$v['stock'],$this->json($v)]);
    $ids=array_column($x['products'],'id');
    foreach($x['orders'] as $o){$this->exec('INSERT INTO orders VALUES(?,?,?,?,?,?,?)',[$o['id'],$o['_owner']??'', $o['status'],$o['channel'],$o['amount'],$o['date'],$this->json($o)]);
      foreach($o['items']??[] as $i)$this->exec('INSERT INTO order_items(order_id,product_id,name,qty,price,cost,payload) VALUES(?,?,?,?,?,?,?)',[$o['id'],in_array($i['id']??null,$ids,true)?$i['id']:null,$i['name'],$i['qty'],$i['price'],$i['cost'],$this->json($i)]);
      foreach($o['payments']??[] as $v)$this->exec('INSERT INTO payments(order_id,amount,method,paid_date,payload) VALUES(?,?,?,?,?)',[$o['id'],$v['amount'],$v['method'],$v['date'],$this->json($v)]);
    }
    foreach($x['expenses'] as $v)$this->exec('INSERT INTO expenses VALUES(?,?,?,?)',[$v['id'],$v['amount'],$v['date'],$this->json($v)]);
    foreach($x['materials'] as $v)$this->exec('INSERT INTO inventory VALUES(?,?,?)',[$v['id'],$v['stock'],$this->json($v)]);
    foreach($x['moves'] as $v)$this->exec('INSERT INTO inventory_movements(payload) VALUES(?)',[$this->json($v)]);
    $this->exec('UPDATE kreka_meta SET revision=?,aux=? WHERE id=1',[$x['rev'],$this->json($x['aux'])]);
  }
}
