<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void {
        Schema::create('customers',function(Blueprint $t){
            $t->id();$t->string('name',150);$t->string('email',254)->unique();$t->string('phone',40);$t->string('password_hash',255);$t->string('owner_key',64)->unique();$t->boolean('active')->default(true);$t->timestamps();
        });
    }
    public function down():void {Schema::dropIfExists('customers');}
};
