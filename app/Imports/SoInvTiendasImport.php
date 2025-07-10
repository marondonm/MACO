<?php

namespace App\Imports;

use App\Models\SoInvTienda;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow; // Para leer encabezados como nombres de columna

class SoInvTiendasImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        return new SoInvTienda([
            'id_producto' => $row['id_producto'],
            'inventario' => $row['inventario'],
            'cod_tienda' => $row['cod_tienda'],
            'cod_consultor' => $row['cod_consultor'] ?? null,
            'fecha' => $row['fecha'],
            'id_coor_reg' => $row['id_coor_reg'] ?? null,
        ]);
    }
}