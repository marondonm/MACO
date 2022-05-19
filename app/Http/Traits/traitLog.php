<?php
/* 
 * Creado por Yorian Lara
 * Sistema de Control Registros Sanitarios y SellOut
 * R&S 2021
 */
namespace App\Http\Traits;
use DB;
use Exception;

trait traitLog
{
    public function guardarLog($id_usr,$descrip,$tipo){
        try {
            switch ($tipo) {
                case 'C':
                    $tipo='ADD';
                    break;
                case 'R':
                    $tipo='READ';
                    break;
                case 'U':
                    $tipo='UPDATE';
                    break;
                case 'D':
                    $tipo='DEL';
                    break;
                case 'A':
                    $tipo='ACCESS';
                    break;
            }
            DB::table('log')
            ->insert([
                'descripcion'   => $descrip,
                'id_usuario'    => $id_usr,
                'tipo'          => $tipo
            ]);            
        } catch (Exception $e) {
            //var_dump($marca);
            dd($e);   
        }        
        
    }
}