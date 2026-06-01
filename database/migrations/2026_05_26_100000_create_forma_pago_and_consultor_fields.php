<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFormaPagoAndConsultorFields extends Migration
{
    public function up()
    {
        // Catálogo de formas de pago
        Schema::create('so_forma_pago', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nombre', 150)->unique();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // Campos nuevos en so_consultores
        Schema::table('so_consultores', function (Blueprint $table) {
            $table->unsignedInteger('id_forma_pago')->nullable()->after('compania_id');
            $table->string('banco', 100)->nullable()->after('id_forma_pago');
            $table->string('cuenta', 50)->nullable()->after('banco');
            $table->string('telefono', 50)->nullable()->after('cuenta');

            $table->index('id_forma_pago');
            $table->foreign('id_forma_pago')->references('id')->on('so_forma_pago')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('so_consultores', function (Blueprint $table) {
            $table->dropForeign(['id_forma_pago']);
            $table->dropIndex(['id_forma_pago']);
            $table->dropColumn(['id_forma_pago', 'banco', 'cuenta', 'telefono']);
        });

        Schema::dropIfExists('so_forma_pago');
    }
}
