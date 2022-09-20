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
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use App\Http\Traits\traitLog;
use DB;

class UsrController extends Controller
{
    use traitLog;

    public function usuarios(Request $request)
    {
        $grupo  = DB::table('grupos')
                    ->get();
        $status = DB::table('usr_status')
                    ->get();
        return view('usuarios',compact('grupo','status'));
    }

    public function validauser(Request $request)
    {        
        $user   =DB::table('usuarios') 
                    ->select('usuarios.id','usuarios.nombres','usuarios.apellidos','usuarios.clave','usuarios.id_grp','grupos.permisos')
                    ->join('grupos','usuarios.id_grp','=','grupos.id')   
                    ->where([
                        ['usuario','=', strtoupper($request['usuario'])],
                        ['id_status','=',1],
                            ])
                    ->get();
        
        if(count($user)==0) return \Redirect::to('login');

        if (Hash::check(trim($request['clave']), $user[0]->clave)) 
        {
            $ape    = explode(" ",$user[0]->apellidos);
            $nom    = explode(" ",$user[0]->nombres);
            \Session::put('id', $user[0]->id);
            \Session::put('nombre', $ape[0]." ".$nom[0]);
            \Session::put('id_grp', $user[0]->id_grp);
            \Session::put('permisos', unserialize(Crypt::decryptString($user[0]->permisos)));
            /*$usuario = \Session::get('');
            return view('homea',compact('usuario'));     */
            //dd(\Session::all());
            $this->guardarLog( $user[0]->id ,'El usuario inicio sesion','A');
            return \Redirect::to('/');
        }
        
        return \Redirect::to('login');                    
    }   
    
    public function logout()
    {
        $this->guardarLog( \Session::get('id') ,'El usuario cerro la sesion','A');
        \Session::forget('id');
        \Session::forget('nombre');
        \Session::forget('tipo_usr');   
        \Session::flush();
        return \Redirect::to('login');
    }
    
    public function listarusers(Request $request) 
    {  
        if (!isset($request['id']))
        {
            $datausr=DB::table('usuarios')
                    ->select('usuarios.id','usuarios.nombres','usuarios.apellidos','usuarios.usuario','grupos.nombre as grupo')
                    ->join('grupos','usuarios.id_grp','=','grupos.id')
                    ->where('usuarios.id_status',1)
                    ->orderby('usuarios.apellidos')
                    ->get();
                        
            return $datausr;
        }
        else
        {
            $datausr=DB::table('usuarios')
                    ->select('usuarios.id','usuarios.nombres','usuarios.apellidos','grupos.nombre as grupo')
                    ->join('grupos','usuarios.id_grp','=','grupos.id')
                    ->where('usuarios.id_status',1)
                    ->where('usuarios.id',$request['id'])
                    ->get();
            if(count($datausr)>0)
            {
                $response=['success'=>true,"data" => $datausr];
            }
            else 
            {
                $response=['success'=>false,"data" => ""];
            }
            return $response;
        }
    }
    
    public function deluser(Request $request)
    {
        try{
            DB::table('usuarios')
            ->where('id', $request['id'])
            ->delete();
            $response = ["success" => true, "mensaje" => "Registro eliminado correctaente"];
        } catch (Exception $ex) {
            $response = ["success" => false, "mensaje" => $ex->getMessage()];         
        }
        return $response;
    }
    
        
    public function registrauser(Request $request) 
    {   
        try {
            $clave  = Hash::make(trim($request['clave1']));
            if(!$request['id'])
            {
                DB::table('usuarios')
                    ->insert([
                        'usuario'           => strtoupper(trim($request['usuario'])),
                        'nombres'           => ucwords(strtolower(trim($request['nombres']))),
                        'apellidos'         => ucwords(strtolower(trim($request['apellidos']))),
                        'clave'             => $clave,
                        'id_status'         => $request['estatus1'],
                        'id_grp'            => $request['grupo']
                        ]);
            }
            else
            {
                if($request['clave1']=='*****')
                {
                    DB::table('usuarios')
                    ->where('id', $request['id'])
                    ->update([
                            'usuario'   => strtoupper(trim($request['usuario'])),
                            'nombres'   => ucwords(strtolower(trim($request['nombres']))),
                            'apellidos' => ucwords(strtolower(trim($request['apellidos']))),
                            'id_status' => $request['estatus1'],
                            'id_grp'    => $request['grupo'], 
                            ]);
                }
                else
                {
                    DB::table('usuarios')
                    ->where('id', $request['id'])
                    ->update([
                            'usuario'   => strtoupper(trim($request['usuario'])),
                            'nombres'   => ucwords(strtolower(trim($request['nombres']))),
                            'apellidos' => ucwords(strtolower(trim($request['apellidos']))),
                            'clave'     => $clave,
                            'id_status' => $request['estatus1'],
                            'id_grp'    => $request['grupo'], 
                            ]);
                }
            }
            
            //dd($r_token);
            $response = ["success" => true, "mensaje" => 'Registro guardado satisfactoriamente'];
        } catch (Exception $ex) {
            $response = ["success" => false, "mensaje" => $ex->getMessage()];
            //$mensaje=['tipo'=>4,'mensaje'=> $ex->getMessage()];         
        }
        //return view('registro',$mensaje);
        return $response;
    }
    
    public function verificauser(Request $request) 
    {
        $validator = Validator::make($request->all(), [
            'usuario' => 'required'
        ]);

        if ($validator->fails())
        {
            $response = ["success" => false, "mensaje" => "Faltan parametros"];
            return $response;
        }
        else
        {
            $user = DB::table('usuarios')
                    ->where('usuario','=', strtoupper($request['usuario']))
                    ->get(); 
            if(count($user)>0)
            {
                $response = ["success" => true, "data" => $user[0]->usuario];
            }
            else
            {
                $response = ["success" => false, "data" =>""];
            }
        }
        return $response;
    }
    
    public function obtenToken(){
        $mt     = explode(".",microtime(true));
        $t1     = dechex($mt[0]);
        $t2     = dechex($mt[1]);
        $token  = md5($t1.$t2);
        return $token;
    }

}