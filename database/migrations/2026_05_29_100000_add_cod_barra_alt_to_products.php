<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCodBarraAltToProducts extends Migration
{
    public function up()
    {
        Schema::table('so_products', function (Blueprint $table) {
            $table->string('cod_barra2', 20)->nullable()->after('cod_barra');
            $table->string('cod_barra3', 20)->nullable()->after('cod_barra2');
            $table->string('cod_barra4', 20)->nullable()->after('cod_barra3');
            $table->string('cod_barra5', 20)->nullable()->after('cod_barra4');
            $table->index('cod_barra2');
            $table->index('cod_barra3');
            $table->index('cod_barra4');
            $table->index('cod_barra5');
        });
    }

    public function down()
    {
        Schema::table('so_products', function (Blueprint $table) {
            $table->dropIndex(['cod_barra2']);
            $table->dropIndex(['cod_barra3']);
            $table->dropIndex(['cod_barra4']);
            $table->dropIndex(['cod_barra5']);
            $table->dropColumn(['cod_barra2', 'cod_barra3', 'cod_barra4', 'cod_barra5']);
        });
    }
}
