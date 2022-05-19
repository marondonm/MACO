<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithStartRow;
/*use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;*/

class RegSanImport implements ToCollection ,WithStartRow//,WithCalculatedFormulas
{
    
	/**
     * @return int
     */
    public function startRow(): int
    {
        return 2;
    }

    /**
    * @param Collection $collection
    */
    public function collection(Collection $collection)
    {
        return $collection;
    }

}