<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up():void{foreach(explode(';',file_get_contents(database_path('schema.sql'))) as $sql)if(trim($sql)!=='')DB::unprepared($sql);}
 public function down():void{foreach(['order_items','payments','orders','products','expenses','inventory','inventory_movements','kreka_meta'] as $table)DB::statement('DROP TABLE IF EXISTS '.$table);}
};
