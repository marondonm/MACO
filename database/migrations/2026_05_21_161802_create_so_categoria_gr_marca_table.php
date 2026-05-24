<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSoCategoriaGrMarcaTable extends Migration
{
    public function up()
    {
        Schema::create('so_categoria_gr_marca', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('id_categoria_gr');
            $table->integer('id_marca');
            $table->timestamps();

            $table->unique(['id_categoria_gr', 'id_marca'], 'uniq_cat_marca');
            $table->index('id_marca');
            $table->foreign('id_categoria_gr')->references('id')->on('so_categoria_gr')->onDelete('cascade');
            $table->foreign('id_marca')->references('id')->on('so_marca')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('so_categoria_gr_marca');
    }
}
