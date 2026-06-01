<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddOrdenToCategoriaGr extends Migration
{
    public function up()
    {
        Schema::table('so_categoria_gr', function (Blueprint $table) {
            $table->unsignedSmallInteger('orden')->default(0)->after('nombre');
            $table->index('orden');
        });
    }

    public function down()
    {
        Schema::table('so_categoria_gr', function (Blueprint $table) {
            $table->dropIndex(['orden']);
            $table->dropColumn('orden');
        });
    }
}
