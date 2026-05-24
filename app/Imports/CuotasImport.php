<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;

/**
 * Lee el Excel completo (incluyendo fila de headers en la primera posición).
 * El parseo de headers vs filas de datos se hace en CuotaImportController.
 */
class CuotasImport implements ToCollection, WithCalculatedFormulas
{
    public $rows;

    public function collection(Collection $collection)
    {
        $this->rows = $collection;
    }
}
