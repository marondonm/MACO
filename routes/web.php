
<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('login', function () {
    return view('acceso');
});

Route::get('/', function () {
    return view('inicio');
});


Route::get('grupos', function () {
     return view('grupos');
});


Route::get('/registros', 'RegSanController@datosreg');
Route::get('/listarreg', 'RegSanController@listarreg');
Route::get('/listreg', 'RegSanController@listar');
Route::get('/listareg', 'RegSanController@listarajax');
Route::get('/datosreg', 'RegSanController@datosreg');
Route::get('/marcas', 'RegSanController@marcas');
//Route::post('guardareg', [RegSanController::class, 'guardar']);
Route::post('/guardareg', 'RegSanController@guardar');
Route::post('/borrareg', 'RegSanController@borrar');
Route::get('/listdir', 'RegSanController@listfiles');
Route::get('/exportar', 'RegSanController@exportexcel');
Route::post('/importar', 'RegSanController@carga_mass');
Route::get('/cargamass', function () {
     return view('loadregsan');
});

Route::get('/listarset', 'SetsController@listarset')->name('listarset');
Route::post('/guardarset', 'SetsController@guardarset');
Route::post('/delset', 'SetsController@delset');
Route::get('/listset', 'SetsController@verset');
Route::get('/download/{xfile}','RegSanController@downloadFile');

Route::get('listarmarc', 'MarcasController@listar')->name('listarmarc');
Route::post('guardarmarc', 'MarcasController@guardar');
Route::post('delmarc', 'MarcasController@eliminar');
Route::get('listmarc', 'MarcasController@ver');
Route::get('listmarc', function () {
     return view('listmarc');
});

Route::get('listgrp','GroupController@listgrp');
Route::post('grpadd','GroupController@agregar');
Route::post('grpdel','GroupController@eliminar');
Route::get('deser','GroupController@deser');

Route::post('valida', 'UsrController@validauser');
Route::get('verificauser', 'UsrController@verificauser');
Route::get('logout', 'UsrController@logout');
Route::get('usuarios', 'UsrController@usuarios');
Route::get('listarusers', 'UsrController@listarusers');
Route::post('registrauser', 'UsrController@registrauser');
Route::post('deluser', 'UsrController@deluser');

Route::post('cargar','SellOutController@leer');
Route::get('sellout', function () {
     return view('loadsellout');
});
Route::get('listso', function () {
     return view('listso');
});
Route::get('listarso','SellOutController@listar');
Route::get('com_pto_cons','SellOutController@view_ComPtoCons');
Route::get('vtas_tienda','SellOutController@vtas_tienda');
Route::get('vtas_consultor_tienda','SellOutController@vtas_consultor_tienda');
Route::get('com_pto_cons_xls','SellOutController@com_pto_cons_xls');

Route::get('/so-inv-tienda/upload', 'SoInvTiendaController@uploadForm')->name('so-inv-tienda.upload-form');
Route::post('/so-inv-tienda/upload', 'SoInvTiendaController@upload')->name('so-inv-tienda.upload');
Route::get('vtas_x_marca','SellOutController@view_VtasMarcas');
Route::get('sellout_view','SellOutController@view_SellOut');
Route::get('reporte_sellout','SellOutController@reporte_sellout');
Route::get('sellout_xls','SellOutController@reporte_sellout_xls');
Route::get('inventario_xls','SellOutController@reporte_inventario_xls');
Route::get('dat_vtas_marca','SellOutController@vtas_marca');
Route::get('dat_vtas_marca_detalle','SellOutController@vtas_marca_detalle');
Route::get('vtas_x_marca_xls','SellOutController@vtas_x_marca_xls');
Route::get('sellout_consultor','SellOutController@sellout_consultor');
Route::post('sellout_change','SellOutController@sellout_change');

Route::get('vtas_tiendas_marca','SellOutController@view_VtasTiendasMarcas');
Route::get('dat_vtas_tienda_marca','SellOutController@vtas_tienda_marca');
Route::get('dat_vtas_tienda_marca_datelle','SellOutController@vtas_tienda_marca_detalle');
Route::get('vtas_tienda_marca_xls','SellOutController@vtas_tienda_marca_xls');

Route::get('listconsul','ConsultorController@listar');
Route::get('consultores','ConsultorController@ver');
Route::post('consultoradd','ConsultorController@guardar');
Route::post('consultordel','ConsultorController@eliminar');
Route::get('consultfind','ConsultorController@buscar');

Route::get('listcorreg','CoordRegController@listar');
Route::get('coordreg','CoordRegController@ver');
Route::post('coordregsave','CoordRegController@guardar');

Route::get('listtienda','TiendaController@listar');
Route::get('tiendas','TiendaController@tiendas');
Route::post('tiendasadd','TiendaController@guardar');
Route::post('tiendasdel','TiendaController@eliminar');
Route::get('tiendafind','TiendaController@buscar');

Route::get('listlineap','ProductosController@linea');
Route::get('listproductos','ProductosController@listar');
Route::get('productos','ProductosController@productos');
Route::post('productadd','ProductosController@guardar');
Route::get('precios','ProductosController@precios');
Route::post('act_precios','ProductosController@act_precios');
Route::get('act_products','ProductosController@act_productos');


Route::get('marcas','MarcasController@somarca');
Route::get('listmarcas','MarcasController@solistar');
Route::post('marcasdel','MarcasController@soeliminar');
Route::post('marcasadd','MarcasController@soguardar');

Route::get('linea','LineaController@linea');
Route::get('listlinea','LineaController@listar');
Route::post('lineadel','LineaController@eliminar');
Route::post('lineaadd','LineaController@guardar');



Route::get('tasas', function () {
     return view('tasa');
});
Route::get('listtasa','TasaController@listar');
Route::post('tasaadd','TasaController@guardar');

/*Route::get('comisiones', function () {
     return view('comisiones');
});*/


Route::get('comisiones','ComisionController@index');
Route::get('listcomi','ComisionController@listar');
Route::post('calculo_comision','ComisionController@calculo_comision');
Route::post('update_prod_com','ComisionController@update_prod_com');
Route::post('comision_update','ComisionController@guardar');
