@extends('layouts.admin')

@section('content')

<h1 class="mt-4">Sell Out</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">Sell Out > Reportes > Comision. Pto. Vta. Cons.</li>
</ol>
<div class="row">
    <div class="col col-md-12">
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-chart-pie mr-1"></i>
                Grafico
            </div>
            <div class="card-body"><canvas id="myPieChart" width="100%" height="50"></canvas></div>
            <div class="card-footer small text-muted" id="footchar">Datos del Último Mes</div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col col-md-12">
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-table mr-1"></i>
                <span id="tit_regsan">Comision. Pto. Vta. Cons.</span>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col col-md-4">
                        <input type="hidden" id="opc" name="opc">
                        <label for="selrango">Mostrar Datos Según:</label>
                        <select name="selrango" id="selrango" required class="form-control">
                            <option value=1>Último Mes</option>
                            <option value=3>Último Trimestre</option>
                            <option value=6>Último Semestre</option>
                            <option value=9>Rango de Fecha</option>
                        </select>
                    </div>
                    <div class="col col-md-4">
                        <label for="selrango"> </label>
                        <br>
                        <button id="btnbusca" class='btn btn-info btn-block' style="display: none;"><i class="fas fa-search"></i> Buscar </button>
                    </div>
                </div>    
                <div class="row" id="RanFec" style="display: none;">
                    <div class="col col-md-3">
                        <label for="selrango">Mes Desde</label>
                        <select name="mes_d" id="mes_d" required class="form-control">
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
                            <option value="11-31">Diciembre</option>
                        </select>
                    </div>
                    <div class="col col-md-3">
                        <label for="selrango">Año Desde</label>
                        <select name="anio_d" id="anio_d" required class="form-control">
                            @foreach ($anios as $anio)
                                <option value="{{$anio->anio}}">{{$anio->anio}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col col-md-3">
                        <label for="selrango">Mes Hasta</label>
                        <select name="mes_h" id="mes_h" required class="form-control">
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
                            <option value="11-31">Diciembre</option>
                        </select>
                    </div>
                    <div class="col col-md-3">
                        <label for="selrango">Año Hasta</label>
                        <select name="anio_h" id="anio_h" required class="form-control">
                            @foreach ($anios as $anio)
                                <option value="{{$anio->anio}}">{{$anio->anio}}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="table-responsive" id="TabDat" >
                    <div class="toolbar">
                        <a class="btn btn-success" id="exporta" href="{{url('com_pto_cons_xls')}}?opc=1"><i class="fa fa-file-excel"></i> exportar</a>
                    </div>
                    @csrf
                    <table 
                        id="bootstrap-table" 
                        data-toggle="bootstrap-table"
                        class="table table-hover bootstrap-table"
                        data-custom-sort="customSort" 
                        data-detail-view="true"
                        data-detail-view-icon="false"
                        data-show-footer="true"
                    >
                        <thead>
                            <tr>
                                <th data-field="icon" class="detail text-center" data-formatter="detailIconFormatter" data-events="detailIconEvents">Detalle.</th>
                                <th data-field="cod_tienda" data-visible="false">CODIGO</th>
                                <th data-field="tienda" data-sortable="true" data-footer-formatter="totalTextFormatter">TIENDA</th>
                                <th data-field="und_vendidas" data-sortable="true" class="text-right" data-footer-formatter="totalProductFormatter">UND. VENDIDAS</th>
                                <th data-field="s_vendidos" data-sortable="true" class="text-right" data-footer-formatter="totalPriceFormatter">$ VENDIDOS</th>
                                <th data-field="porcentaje" data-sortable="true" class="text-right">% DE LA VENTA</th>
                            </tr>
                        </thead>    
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script type="text/javascript">

    var   $table    = $('#bootstrap-table');
    const $grafica  = document.getElementById("myPieChart").getContext('2d');
    const labels    = [''];
    const data      = {
        labels: labels,
        datasets: [{
            backgroundColor: 'rgb(211,211,211)',
            data: [0],
        }]
    };
    var $pie = new Chart($grafica, {
                    type: 'bar',
                    data,
                    options: {
                        responsive: true,
                        plugins: {
                            datalabels: {
                                color: 'black',
                                display: function(context) 
                                {
                                    return context.dataset.data[context.dataIndex] ;
                                },
                                font: {
                                    weight: 'bold'
                                },
                                //formatter: Math.round
                            }
                        }
                    }
                });

    function detailIconFormatter(value, row, index) {
        return [
          '<a class="icon i'+index+' text-success" href="javascript:void(0)">',
          '<i id="icono'+index+'" class="fa fa-plus-circle"></i>',
          '</a>'
        ].join('');
    }

    function datos_tabla(op1)
    {
        var param = '';
        if(Array.isArray(op1)){
            param = '?opc[]=' + op1[0] + '&opc[]=' + op1[1];
        }else{            
            param = '?opc=' + op1;  
        }
        $('#opc').val(param);
        $('#exporta').prop('href',"{{url('com_pto_cons_xls')}}" + param);

        $.ajax({
            method: 'GET',
            dataType: 'json',
            //data:  param,
            url: '{{ url("vtas_tienda") }}' + param,
            success: function(response) 
            {   
                if(response.success){                    
                    //============Armado de tabla==================//
                    $table.bootstrapTable('load', response.data);
                    $table.bootstrapTable('refresh'); 
                    //============Armado de Grafico================//
                    var datosGrf = {
                        data: response.grafico.datos,
                        backgroundColor: response.grafico.color,
                    };
                    $pie.data.datasets[0]   = datosGrf;
                    $pie.data.labels        = response.grafico.etiquetas;
                    $pie.update();

                }else{
                    $('#mensaje').html('<span class="alert alert-danger">'+response.mensaje+"</span>");
                }                
            },
            error : function(xhr, status) {
                alert('Disculpe, existió un problema');
                console.log(xhr);
            }
        });
    }

    function totalTextFormatter(data) {
        return 'Totales'
    }

    function totalPriceFormatter(data) 
    {        
        var field = this.field
        return '$' + data.map(function (row) {            
            return + row[field]
        }).reduce(function (sum, i) {
            var p = sum + i;
            p = Math.round((p + Number.EPSILON) * 100) / 100;
            return p 
        }, 0)
    }

    function totalProductFormatter(data)
    {        
        var field = this.field
        return data.map(function (row) {            
            return + row[field]
        }).reduce(function (sum, i) {
            return sum + i
        }, 0)
    }

    function rango_fech()
    {
        var fechas=null;
        var f1  = $('#anio_d').val()+"-"+$('#mes_d').val();
        var f2  = $('#anio_h').val()+"-"+$('#mes_h').val();
        var date_1 = new Date(f1);
        var date_2 = new Date(f2);
        var diff = date_2 - date_1;
        if(diff < 0)
        {
            swal.fire({
                title:'Error de Fechas',
                icon: 'error',
                text: 'La fecha desde no puede ser mayor a la fecha hasta'
            });
        }
        else
        {
            fechas = [f1,f2];
        }
        return fechas;
    }

    $(document).ready(function() {  
        $('#SellO').addClass('active');
        $('#SellO').removeClass('collapsed');
        $('#collapsePages').addClass('show');

        window.detailIconEvents = {
            'click .icon': function (e, value, row, index) 
            {
                $('#icono'+index).toggleClass('fa-plus-circle').toggleClass('fa-minus-circle');
                $('.i'+index).toggleClass('text-success').toggleClass('text-danger');
                $table.bootstrapTable('toggleDetailView', index);
            }
        }

        $table.bootstrapTable({
            //locale: "es-ES",
            toolbar: ".toolbar",
            search: true,
            showDetails: true,
            pagination: true,
            pageSize: 5,
            clickToSelect: false,
            pageList: [5,10,25,50,100],
            formatShowingRows: function(pageFrom, pageTo, totalRows)
            {
                return "";
            },
            formatRecordsPerPage: function(pageNumber)
            {
                return pageNumber + " filas visibles";
            },
            onExpandRow: function(index,row,$detail)
            {
                $detail.html('<p class="text-center"><b>Cargando Data, epere por favor...</b></p>');
                urls='{{url('vtas_consultor_tienda')}}' + $('#opc').val() + '&cod_tienda=' + row.codigo;
                console.log(urls);
                $.get(urls)
                .done(function(res){
                    if(res.success){
                        $detail.html('<table class="table table-hover table-sm"></table>').find('table').bootstrapTable({
                            columns: [
                                {field: 'cod_consultor',title: 'Codigo)',visible:false}, 
                                {field: 'consultor',title: 'Consultor(a)'}, 
                                {field: 'und_vendidas',title: 'Und. Vendidas',align:'right'},
                                {field: 's_vendidos',title: '$ Vendidos',align:'right'},
                                {field: 'porcentaje',title: '% Venta Gral.',align:'right'},
                                {field: 'datos',title: 'Detalle',align:'center'}
                                    ],
                            data:res.data
                        });
                    }else{
                        $detail.html('<p class="text-center text-danger"><b>'+res.mensaje+'</b></p>');
                    }                    
                })
            }
        });

        $(window).resize(function () {
            $table.bootstrapTable('resetView');
        });

        $('#selrango').on('change',function(){
            var op = $('#selrango').val();
            if(op < 9){
                datos_tabla(op);
                $('#btnbusca').hide();
                $('#RanFec').hide();
                $('#footchar').html('Datos del ' + $('#selrango option:selected').html());
            }else{
                $('#btnbusca').show();
                $('#RanFec').show();
            }
        });

        $('#btnbusca').click(function(){
            var fechas = rango_fech();
            if(fechas != null)
            {
                datos_tabla(fechas);
                var fd = $('#mes_d option:selected').html() + ' ' + $('#anio_d').val();
                var fh = $('#mes_h option:selected').html() + ' ' + $('#anio_h').val();
                $('#footchar').html('Datos entre las fechas: ' + fd + ' y ' + fh);    
            }
        });

        datos_tabla(1);

    });
</script>
@endsection