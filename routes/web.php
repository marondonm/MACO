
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
Route::get('listsegmentosprod','ProductosController@segmentos');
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

Route::get('cadenas',    'CadenaController@index');
Route::get('listcadena', 'CadenaController@listar');
Route::post('cadenaadd', 'CadenaController@guardar');
Route::post('cadenadel', 'CadenaController@eliminar');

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


Route::get('/maco', function () {
    return view('inicio'); // o redirige: return redirect('/');
});

Route::get('/maco', function () {
    return redirect('/');  // Redirige a la página de inicio
});

// F1 - Configuración de Comisiones v2: Segmentos
Route::get('segmentos',    'SegmentoController@index');
Route::get('listsegmento', 'SegmentoController@listar');
Route::post('segmentoadd', 'SegmentoController@guardar');
Route::post('segmentodel', 'SegmentoController@eliminar');

// F1 - Configuración de Comisiones v2: Categorías Gerente Regional
Route::get('categoriasgr',  'CategoriaGrController@index');
Route::get('listcatgr',     'CategoriaGrController@listar');
Route::get('catgrmarcas',   'CategoriaGrController@listarMarcas');
Route::post('catgradd',     'CategoriaGrController@guardar');
Route::post('catgrdel',     'CategoriaGrController@eliminar');

// F1 - Configuración de Comisiones v2: Incentivos por Marca
Route::get('incentivos',         'IncentivoMarcaController@index');
Route::get('listincentivo',      'IncentivoMarcaController@listar');
Route::get('segmentospormarca',  'IncentivoMarcaController@segmentosPorMarca');
Route::post('incentivoadd',      'IncentivoMarcaController@guardar');
Route::post('incentivodel',      'IncentivoMarcaController@eliminar');

// F1 - Configuración de Comisiones v2: Cuotas de Tienda (entrada manual)
Route::get('cuotas',    'CuotaTiendaController@index');
Route::get('listcuota', 'CuotaTiendaController@listar');
Route::post('cuotaadd', 'CuotaTiendaController@guardar');
Route::post('cuotadel', 'CuotaTiendaController@eliminar');

// F2 - Importación masiva de Cuotas por Excel
Route::get('cuotas-importar',       'CuotaImportController@index');
Route::get('cuotas-plantilla',      'CuotaImportController@plantilla');
Route::get('cuotas-reporte',        'CuotaImportController@reporte');
Route::post('cuotas-previsualizar', 'CuotaImportController@previsualizar');
Route::post('cuotas-confirmar',     'CuotaImportController@confirmar');

// F4 - Comisiones v2 (nuevo cálculo aislado)
Route::get('comisionesv2',          'ComisionV2Controller@index');
Route::get('comisionesv2-cargar',   'ComisionV2Controller@cargar');
Route::post('comisionesv2-calcular','ComisionV2Controller@calcular');
Route::get('comisionesv2-detalle',  'ComisionV2Controller@detalle');
Route::get('comisionesv2-exportar', 'ComisionV2Controller@exportar');

// F5 - Reporte Cobertura Gerente Regional
Route::get('cobertura-gr',                 'CoberturaGRController@index');
Route::get('cobertura-gr-resumen',         'CoberturaGRController@resumen');
Route::get('cobertura-gr-detalle',         'CoberturaGRController@detalle');
Route::get('cobertura-gr-export-resumen',  'CoberturaGRController@exportarResumen');
Route::get('cobertura-gr-export-detalle',  'CoberturaGRController@exportarDetalle');

// F6 - Reporte Comisión por Compañía (para RRHH)
Route::get('comision-compania',          'ComisionCompaniaController@index');
Route::get('comision-compania-obtener',  'ComisionCompaniaController@obtener');
Route::get('comision-compania-exportar', 'ComisionCompaniaController@exportar');

// G - Validador PDF/Excel tienda vs SellOut consultora
Route::get('validador',           'ValidadorController@index');
Route::post('validador-procesar', 'ValidadorController@validar');
Route::post('validador-asociar',  'ValidadorController@asociarCodigo');

Route::get('validador-sellout-xls',           'ValidadorSelloutXlsController@index');
Route::post('validador-sellout-xls-procesar', 'ValidadorSelloutXlsController@procesar');
Route::post('validador-sellout-xls-confirmar','ValidadorSelloutXlsController@confirmar');
Route::get('validador-sellout-xls-plantilla', 'ValidadorSelloutXlsController@plantilla');

// F7 - Catálogo de Formas de Pago
Route::get('formaspago',     'FormaPagoController@index');
Route::get('listformapago',  'FormaPagoController@listar');
Route::post('formapagoadd',  'FormaPagoController@guardar');
Route::post('formapagodel',  'FormaPagoController@eliminar');