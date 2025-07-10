<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSoInvTiendasTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('so_inv_tiendas', function (Blueprint $table) {
            $table->id(); // Campo ID autoincremental
            $table->unsignedBigInteger('id_producto'); // Referencia al producto
            $table->integer('inventario'); // Cantidad de inventario
            $table->string('cod_tienda'); // Código de la tienda
            $table->string('cod_consultor')->nullable(); // Código del consultor (opcional)
            $table->date('fecha'); // Fecha del registro
            $table->unsignedBigInteger('id_coor_reg')->nullable(); // ID del coordinador (opcional)
            $table->timestamps(); // Columnas created_at y updated_at
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('so_inv_tiendas');
    }
}
