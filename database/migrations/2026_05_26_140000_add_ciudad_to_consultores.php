<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCiudadToConsultores extends Migration
{
    public function up()
    {
        Schema::table('so_consultores', function (Blueprint $table) {
            $table->string('ciudad', 100)->nullable()->after('telefono');
        });
    }

    public function down()
    {
        Schema::table('so_consultores', function (Blueprint $table) {
            $table->dropColumn('ciudad');
        });
    }
}
