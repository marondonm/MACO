<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSoComisionV2Table extends Migration
{
    public function up()
    {
        Schema::create('so_comision_v2', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedBigInteger('id_sellout')->unique();
            $table->unsignedTinyInteger('mes');
            $table->unsignedSmallInteger('anio');
            $table->decimal('comision_base_s', 12, 4)->default(0)->comment('Comisión base en USD (lógica antigua: % o monto/und por region)');
            $table->decimal('comision_incentivo_s', 12, 4)->default(0)->comment('Comisión por incentivo en USD (cuando tienda cumple cuota y marca tiene incentivo)');
            $table->decimal('comision_total_s', 12, 4)->default(0)->comment('Total efectivamente cobrado: incentivo REEMPLAZA base cuando aplica');
            $table->decimal('tasa_aplicada', 10, 4)->default(0);
            $table->decimal('comision_total_bs', 14, 2)->default(0);
            $table->boolean('cumple_cuota')->default(false);
            $table->unsignedInteger('id_categoria_gr')->nullable();
            $table->timestamp('calculado_at')->useCurrent();

            $table->index(['anio', 'mes']);
            $table->index('id_categoria_gr');
        });
    }

    public function down()
    {
        Schema::dropIfExists('so_comision_v2');
    }
}
