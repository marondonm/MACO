<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSoIncentivoMarcaTable extends Migration
{
    public function up()
    {
        Schema::create('so_incentivo_marca', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('id_marca');
            $table->unsignedInteger('id_segmento');
            $table->decimal('valor_und', 10, 2);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['id_marca', 'id_segmento'], 'uniq_incentivo_marca_seg');
            $table->index('id_segmento');
            $table->foreign('id_marca')->references('id')->on('so_marca')->onDelete('cascade');
            $table->foreign('id_segmento')->references('id')->on('so_segmento')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('so_incentivo_marca');
    }
}
