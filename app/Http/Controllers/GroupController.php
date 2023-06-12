<?php
/* 
 * Creado por Yorian Lara
 * Sistema de Control Registros Sanitarios y SellOut
 * R&S 2021
 */
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Crypt;
use DB;
class GroupController extends Controller
{
    public function listgrp(Request $request){
		$sets = DB::table('grupos')
				->get();
		return $sets;
    }

    public function deser(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'perm' => 'required'
        ]);

        if ($validator->fails())
        {
            $response = ["success" => false, "mensaje" => "Faltan parametros"];
            return $response;
        }
        else
        {
            $perm   = Crypt::decryptString($request['perm']);
            $perm   = unserialize($perm);
            $jperm  = json_encode($perm);
            return $jperm;
        }
        
    }

    public function agregar(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'group_name' => 'required|max:150'
        ]);
        
        if ($validator->fails())
        {
            $response = ["success" => false, "mensaje" => $validator->errors()];
        }
        else
        {
           //return $request['permisos'];
            $permisos = serialize($request['permisos']);
            $permisos = Crypt::encryptString($permisos);
            try 
            {
                if(!$request['id'])
                {
                    DB::table('grupos')
                    ->insert([
                        'nombre'    => $request['group_name'],
                        'permisos'  => $permisos
                        ]);

                    $response = ["success" => true, "mensaje" => 'Registro guardado satisfactoriamente'];
                }
                else
                {
                    DB::table('grupos')
                    ->where('id', $request['id'])
                    ->update([
                        'nombre'    => $request['group_name'],
                        'permisos'  => $permisos
                        ]);
                
                    $response = ["success" => true, "mensaje" => 'Registro actualizado satisfactoriamente'];
                }
            } 
            catch (Exception $ex) 
            {
                $response = ["success" => false, "mensaje" => $ex->getMessage()];
            }
        }
        return $response;
    }

    
    public function eliminar(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required'
        ]);
        
        if ($validator->fails())
        {
            $response = ["success" => false, "mensaje" => $validator->errors()];
        }
        else
        {
            try 
            {
                DB::table('grupos')
                    ->where('id', $request['id'])
                    ->delete();
                
                $response = ["success" => true, "mensaje" => 'Registro eliminado satisfactoriamente'];
            } 
            catch (Exception $ex) 
            {
                $response = ["success" => false, "mensaje" => $ex->getMessage()];
            }
        }
        return $response;
    }

}