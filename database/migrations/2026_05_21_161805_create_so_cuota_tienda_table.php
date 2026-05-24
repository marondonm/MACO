<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSoCuotaTiendaTable extends Migration
{
    public function up()
    {
        Schema::create('so_cuota_tienda', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_tienda');
            $table->unsignedInteger('id_categoria_gr');
            $table->unsignedTinyInteger('mes');
            $table->unsignedSmallInteger('anio');
            $table->unsignedInteger('cuota_und');
            $table->timestamps();

            $table->unique(['id_tienda', 'id_categoria_gr', 'mes', 'anio'], 'uniq_cuota_tienda_cat_periodo');
            $table->index(['anio', 'mes']);
            $table->foreign('id_categoria_gr')->references('id')->on('so_categoria_gr')->onDelete('cascade');
            $table->foreign('id_tienda')->references('id')->on('so_tiendas')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('so_cuota_tienda');
    }
}
