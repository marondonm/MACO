<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSoSegmentoTable extends Migration
{
    public function up()
    {
        Schema::create('so_segmento', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nombre', 150);
            $table->integer('id_marca');
            $table->date('fecha_desde')->nullable();
            $table->date('fecha_hasta')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['id_marca', 'nombre'], 'uniq_marca_segmento');
            $table->index('id_marca');
            $table->foreign('id_marca')->references('id')->on('so_marca')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('so_segmento');
    }
}
