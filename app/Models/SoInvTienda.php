<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SoInvTienda extends Model
{
    use HasFactory;

    protected $table = 'so_inv_tiendas'; // Nombre de la tabla
    protected $fillable = [
        'id_producto',
        'inventario',
        'cod_tienda',
        'cod_consultor',
        'fecha',
        'id_coor_reg'
    ];
}