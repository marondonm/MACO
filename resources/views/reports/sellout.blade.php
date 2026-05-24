@extends('layouts.admin')

@section('content')

<h1 class="mt-4">Sell Out</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">Sell Out > Reportes > SELLOUT</li>
</ol>
<div class="row">
    <div class="col col-md-12">
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-table mr-1"></i>
                <span id="tit_regsan">Ventas por Marca y Producto</span>
            </div>
            <div class="card-body">
                <div id="mensaje" class="mb-3"></div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <input type="hidden" id="opc" name="opc">
                        <label for="selrango"><strong>Mostrar Datos Según:</strong></label>
                        <select name="selrango" id="selrango" required class="form-control">
                            <option value="1">Último Mes</option>
                            <option value="3">Último Trimestre</option>
                            <option value="6">Último Semestre</option>
                            <option value="10">Rango por Mes (Selección)</option> 
                            <option value="9">Rango por Fecha (Manual)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label>&nbsp;</label>
                        <button id="btnbusca" class='btn btn-info btn-block' style="display: none;">
                            <i class="fas fa-search"></i> Buscar
                        </button>
                    </div>
                </div>

                <div class="row">
                    <div id="RanMes" class="col-12" style="display: none;">
                        <div class="row">
                            <div class="col-md-3">
                                <label>Mes Desde</label>
                                <select id="mes_d" class="form-control">
                                    <option value="01-31">Enero</option>
                                    <option value="02-28">Febrero</option>
                                    <option value="03-31">Marzo</option>
                                    <option value="04-30">Abril</option>
                                    <option value="05-31">Mayo</option>
                                    <option value="06-30">Junio</option>
                                    <option value="07-31">Julio</option>
                                    <option value="08-31">Agosto</option>
                                    <option value="09-30">Septiembre</option>
                                    <option value="10-31">Octubre</option>
                                    <option value="11-30">Noviembre</option>
                                    <option value="12-31">Diciembre</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label>Año Desde</label>
                                <select id="anio_d" class="form-control">
                                    @foreach ($anios as $anio)
                                        <option value="{{$anio->anio}}">{{$anio->anio}}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label>Mes Hasta</label>
                                <select id="mes_h" class="form-control">
                                    <option value="01-31">Enero</option>
                                    <option value="02-28">Febrero</option>
                                    <option value="03-31">Marzo</option>
                                    <option value="04-30">Abril</option>
                                    <option value="05-31">Mayo</option>
                                    <option value="06-30">Junio</option>
                                    <option value="07-31">Julio</option>
                                    <option value="08-31">Agosto</option>
                                    <option value="09-30">Septiembre</option>
                                    <option value="10-31">Octubre</option>
                                    <option value="11-30">Noviembre</option>
                                    <option value="12-31">Diciembre</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label>Año Hasta</label>
                                <select id="anio_h" class="form-control">
                                    @foreach ($anios as $anio)
                                        <option value="{{$anio->anio}}">{{$anio->anio}}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div id="RanFecManual" class="col-12" style="display: none;">
                        <div class="row">
                            <div class="col-md-3">
                                <label>Desde:</label>
                                <input type="date" id="f_desde_manual" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label>Hasta:</label>
                                <input type="date" id="f_hasta_manual" class="form-control">
                            </div>
                        </div>
                    </div>
                </div>

                <hr>

                <div class="row">
                    <div class="col-md-12">
                        <div class="table-responsive" id="TabDat" style="width: 100% !important;">
                            <div class="toolbar">
                                <a class="btn btn-success" id="exporta" href="#"><i class="fa fa-file-excel"></i> Exportar</a>
                                <a class="btn btn-success" id="inventario" href="#"><i class="fa fa-file-excel"></i> Inventario</a>
                            </div>
                            
                            <table 
                                id="bootstrap-table" 
                                data-toggle="bootstrap-table"
                                class="table table-hover table-striped table-bordered"
                                data-custom-sort="customSort" 
                                data-detail-view="true"
                                data-detail-view-icon="false"
                                data-show-footer="true"
                                style="width: 100% !important;">
                                <thead>
                                    <tr>
                                        <th data-field="cod_mgta" data-sortable="true" data-footer-formatter="totalTextFormatter">COD. MAGTA</th>
                                        <th data-field="cod_solomon" data-sortable="true">COD. SOLOMON</th>
                                        <th data-field="marca" data-sortable="true">MARCA</th>
                                        <th data-field="linea" data-sortable="true">LINEA</th>
                                        <th data-field="producto" data-sortable="true">PRODUCTO</th>
                                        <th data-field="s_vendidos" data-sortable="true" data-footer-formatter="totalPriceFormatter">$ VENDIDOS</th>
                                        <th data-field="und_vendidas" data-sortable="true" data-footer-formatter="totalProductFormatter">UNID. VENDIDAS</th>
                                        <th data-field="tienda" data-sortable="true">TIENDA</th>
                                        <th data-field="nombres" data-sortable="true">NOM. CONSULTOR</th>
                                        <th data-field="apellidos" data-sortable="true">APE. CONSULTOR</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div> </div> </div> </div> </div> 


@endsection

@section('script')
<script type="text/javascript">
    var $table = $('#bootstrap-table');

    function detailIconFormatter(value, row, index) {
        return [
          '<a class="icon i'+index+' text-success" href="javascript:void(0)">',
          '<i id="icono'+index+'" class="fa fa-plus-circle"></i>',
          '</a>'
        ].join('');
    }

    // Función actualizada para manejar fechas y opción de reporte
    function datos_tabla(op1, opc_manual = null) {   
        var param = '';
        var opc_final = opc_manual || $('#selrango').val();

        $('#mensaje').html('');

        // Construcción de la cadena de parámetros
        if (Array.isArray(op1)) {
            // Si es rango manual: ?f1=2026-04-01&f2=2026-04-30&opc=9
            param = '?f1=' + op1[0] + '&f2=' + op1[1] + '&opc=' + opc_final;
        } else {            
            // Si es opción rápida: ?opc=1
            param = '?opc=' + op1;  
        }
        
        // --- ESTA ES LA PARTE QUE CORRIGE EL EXCEL ---
        var url_excel = "{{ url('sellout_xls') }}" + param;
        var url_inv = "{{ url('inventario_xls') }}" + param;
        
        $('#exporta').attr('href', url_excel);
        $('#inventario').attr('href', url_inv);
        // ---------------------------------------------

        var url_reporte = '{{ url("reporte_sellout") }}' + param;

        $.ajax({
            method: 'GET',
            url: url_reporte,
            dataType: 'json',
            success: function(response) {   
                if(response.success){                    
                    $table.bootstrapTable('load', response.data);
                    $table.bootstrapTable('resetView');
                } else {
                    $table.bootstrapTable('removeAll');
                    $('#mensaje').html('<div class="alert alert-warning">'+response.mensaje+"</div>");
                }                
            },
            error: function(xhr) {
                swal.fire('Error', 'No se pudieron obtener los datos para la tabla', 'error');
            }
        });
    }

    function totalTextFormatter(data) {
        return 'Totales';
    }

    function totalPriceFormatter(data) {        
        var field = this.field;
        return '$' + data.map(function (row) {            
            return + row[field];
        }).reduce(function (sum, i) {
            var p = sum + i;
            p = Math.round((p + Number.EPSILON) * 100) / 100;
            return p;
        }, 0);
    }

    function totalProductFormatter(data) {        
        var field = this.field;
        return data.map(function (row) {            
            return + row[field];
        }).reduce(function (sum, i) {
            return sum + i;
        }, 0);
    }

    $(document).ready(function() {  
        $('#SellO').addClass('active');
        $('#SellO').removeClass('collapsed');
        $('#collapsePages').addClass('show');

        window.detailIconEvents = {
            'click .icon': function (e, value, row, index) {
                $('#icono'+index).toggleClass('fa-plus-circle').toggleClass('fa-minus-circle');
                $('.i'+index).toggleClass('text-success').toggleClass('text-danger');
                $table.bootstrapTable('toggleDetailView', index);
            }
        };

        $table.bootstrapTable({
            toolbar: ".toolbar",
            search: true,
            showDetails: true,
            pagination: true,
            pageSize: 5,
            clickToSelect: false,
            pageList: [5,10,25,50,100],
            formatShowingRows: function(pageFrom, pageTo, totalRows) { return ""; },
            formatRecordsPerPage: function(pageNumber) {
                return pageNumber + " filas visibles";
            }
        });

        $(window).resize(function () {
            $table.bootstrapTable('resetView');
        });

        // Lógica para mostrar/ocultar paneles y el botón buscar
        $('#selrango').on('change', function() {
            var opc = $(this).val();
            $('#btnbusca').show();

            // Ocultar todos primero
            $('#RanMes, #RanFecManual').hide();

            if (opc == '10') {
                $('#RanMes').fadeIn();
            } else if (opc == '9') {
                $('#RanFecManual').fadeIn();
            } else {
                // Si es automático (1, 3, 6) disparamos la búsqueda directo
                datos_tabla(opc);
            }
            
            // Forzar a la tabla a ocupar el 100% después de mostrar/ocultar divs
            $table.bootstrapTable('resetView');
        });

        $('#btnbusca').click(function() {
            var opc = $('#selrango').val(); 
            var f1, f2, fd, fh;

            if (opc == '9') {
                f1 = $('#f_desde_manual').val();
                f2 = $('#f_hasta_manual').val();

                if (!f1 || !f2) {
                    swal.fire({ icon: 'warning', text: 'Por favor seleccione ambas fechas' });
                    return;
                }
                fd = f1;
                fh = f2;

            } else if (opc == '10') {
                var mes_d_val = $('#mes_d').val(); 
                var anio_d = $('#anio_d').val();   
                var mes_h_val = $('#mes_h').val(); 
                var anio_h = $('#anio_h').val();   
                
                var mes_d_num = mes_d_val.substring(0, 2); 
                var mes_h_num = mes_h_val.substring(0, 2); 
                
                f1 = anio_d + '-' + mes_d_num + '-01';
                f2 = anio_h + '-' + mes_h_num + '-' + mes_h_val.substring(3, 5);
                
                fd = $('#mes_d option:selected').html() + ' ' + anio_d;
                fh = $('#mes_h option:selected').html() + ' ' + anio_h;

            } else {
                f1 = null; f2 = null;
                fd = "Periodo Automático";
                fh = "";
                datos_tabla(opc);
                return;
            }

            // Validación de orden
            if (f1 && f2 && new Date(f2) < new Date(f1)) {
                swal.fire({
                    title: 'Error de Fechas',
                    icon: 'error',
                    text: 'La fecha "Desde" no puede ser mayor a la fecha "Hasta"'
                });
                return;
            }

            var fechas_envio = [f1, f2];
            datos_tabla(fechas_envio, opc);
            
            $('#footchar').html('Datos entre: ' + fd + ' y ' + fh);
        });

        // Carga inicial por defecto
        datos_tabla(1);
    });
</script>
@endsection