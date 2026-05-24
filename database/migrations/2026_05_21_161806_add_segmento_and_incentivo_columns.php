<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSegmentoAndIncentivoColumns extends Migration
{
    public function up()
    {
        Schema::table('so_products', function (Blueprint $table) {
            $table->unsignedInteger('id_segmento')->nullable()->after('id_linea');
            $table->index('id_segmento');
            $table->foreign('id_segmento')->references('id')->on('so_segmento')->onDelete('set null');
        });

        Schema::table('so_marca', function (Blueprint $table) {
            $table->boolean('tiene_incentivo')->default(false)->after('companiaim_id');
        });
    }

    public function down()
    {
        Schema::table('so_products', function (Blueprint $table) {
            $table->dropForeign(['id_segmento']);
            $table->dropIndex(['id_segmento']);
            $table->dropColumn('id_segmento');
        });

        Schema::table('so_marca', function (Blueprint $table) {
            $table->dropColumn('tiene_incentivo');
        });
    }
}
