@extends('layouts.admin')

@section('content')
@php
    if(! \Session::has('permisos')){
        echo "<script>location.href='login';</script>";
    }
    $permisos=\Session::get('permisos');        
@endphp

<h1 class="mt-4">Dashboard</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">Dashboard</li>
</ol>
<div class="row">
    <div class="col-xl-3 col-md-6">
        <div class="card bg-success text-white mb-4">
            <div class="card-body" id="normales">
                
            </div>
            <div class="card-footer d-flex align-items-center justify-content-between">
                <a rel="4" class="small text-white stretched-link" href="listreg">Ver Detalles</a>
                <div class="small text-white"><i class="fas fa-angle-right"></i></div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card bg-primary text-white mb-4">
            <div class="card-body" id="vencer2">                
            </div>
            <div class="card-footer d-flex align-items-center justify-content-between">
                <a rel="1" class="small text-white stretched-link" href="listreg">Ver Detalles</a>
                <div class="small text-white"><i class="fas fa-angle-right"></i></div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card bg-warning text-white mb-4">
            <div class="card-body" id="vencer1">
                
            </div>
            <div class="card-footer d-flex align-items-center justify-content-between">
                <a rel="2" class="small text-white stretched-link" href="listreg">Ver Detalles</a>
                <div class="small text-white"><i class="fas fa-angle-right"></i></div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card bg-danger text-white mb-4">
            <div class="card-body" id="vencidos">
                
            </div>
            <div class="card-footer d-flex align-items-center justify-content-between">
                <a rel="3" class="small text-white stretched-link" href="listreg">Ver Detalles</a>
                <div class="small text-white"><i class="fas fa-angle-right"></i></div>
            </div>
        </div>
    </div>
    
</div>
<div class="row">
    <div class="col col-md-12">
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-chart-pie mr-1"></i>
                Grafico
            </div>
            <div class="card-body"><canvas id="myPieChart" width="100%" height="50"></canvas></div>
            <div class="card-footer small text-muted" id="footchar">Datos de los Registros Sanitarios</div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script type="text/javascript">

    const $grafica  = document.getElementById("myPieChart").getContext('2d');
    const labels    = [''];
    const data      = {
        labels: labels,
        datasets: [{
            backgroundColor: 'rgb(255, 255, 255)',
            data: [0],
        }]
    };
    var $pie = new Chart($grafica, {
                    type: 'pie',
                    data,
                    options: {
                        plugins: {
                            datalabels: {
                                color: 'white',
                                display: function(context) {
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

    $(document).ready(function() {  
        $('#DashB').addClass('active');
        $('#DashB').removeClass('collapsed');
        //$('#collapseLayouts').addClass('show');
        
        $.get( "listareg")
        .done(function(response) {
            if(response.success){
                $('#normales').html('Al dia<br>+50 dias por vencer<br><b>'+response.datos.normales+' registros</b>');
                $('#vencer2').html('Por vencer <br> proximos 31 a 50 días<br><b>'+response.datos.vencer2+' registros</b>');
                $('#vencer1').html('Por vencer <br> desde hoy a 30 días <br> <b>'+response.datos.vencer1+' registros</b>');
                $('#vencidos').html('Vencidos<br>desde la fecha de ayer<br><b>'+response.datos.vencidos+' registros</b>');

                var datosGrf = {
                        data: [response.datos.normales,response.datos.vencer2,response.datos.vencer1,response.datos.vencidos],
                        backgroundColor: ['#28a745','#007bff', '#ffc107', '#dc3545'],
                    };
                    $pie.data.datasets[0]   = datosGrf;
                    $pie.data.labels        = ['Al dia +50 dias','x vencer 31 a 50 dias','x vencer de hoy a 30 dias', 'vencidos desde ayer'];
                    $pie.update();
            }
        })
        .fail(function(response) {
            swal.fire({
               title: 'Ah ocurrido un error!',
               text: response.mensaje,
               icon: 'danger',
               confirmButtonClass: "btn btn-success btn-fill",
               buttonsStyling: false
            });
        });
        

        window.operateEvents = {
            'click .edit': function (e, value, row, index) {
                //console.log(row);
               $(location).attr('href', 'registros?id=' + row.id);
            },
            'click .remove': function (e, value, row, index) {
                //console.log(row);
                swal.fire({
                    title: 'Seguro de eliminar este registro?',
                    html:
                        '<b>'+ row.codigo + " | " + row.marca + " | " + row.producto1 + '</b>' +
                        '<br> ' +
                        'esta accion no se puede reversar',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Si, eliminalo!',
                    cancelButtonText: 'No, mantenlo',
                    confirmButtonClass: "btn btn-success ",
                    cancelButtonClass: "btn btn-danger",
                    buttonsStyling: false
                }).then(function(result) {  
                    if(result.value){
                        var csrf_token=$("input[name=_token]").val();
                        var parametros = {
                            "_token": csrf_token,
                            "id" : row.id
                        };
                        //console.log(parametros);
                        $.ajax({
                            data:  parametros,//parametros, //datos que se envian a traves de ajax
                            url:  "{{url('borrareg')}}", //archivo que recibe la peticion
                            type: 'post', //método de envio
                            async: true,
                            success:  function (response) { //una vez que el archivo recibe el request lo procesa y lo devuelve
                                if (response.success)
                                {
                                    $("#mensaje").html("");
                                    $table.bootstrapTable('remove', {
                                        field: 'id',
                                        values: [row.id]
                                    });
                                    
                                }
                                else
                                {
                                    $("#mensaje").html(response.mensaje);
                                }   
                            },
                            error: function(mensaje) {
                                console.log(mensaje);
                                $("#mensaje").html("Ocurrio un error");
                            }
                        });   
                    } else if (result.dismiss === 'cancel') {
                        swal.fire({
                            title: 'Cancelado',
                            text: 'El registro no se elimino',
                            icon: 'error',
                            confirmButtonClass: "btn btn-info btn-fill",
                            buttonsStyling: false
                        })
                    }
                });
            }
        };

        window.detailIconEvents = {
            'click .icon': function (e, value, row, index) {
                $('#icono'+row.id).toggleClass('fa-plus-circle').toggleClass('fa-minus-circle');
                $('.i'+row.id).toggleClass('text-success').toggleClass('text-danger');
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

            formatShowingRows: function(pageFrom, pageTo, totalRows){
                //do nothing here, we don't want to show the text "showing x of y from..."
                return "";
            },
            formatRecordsPerPage: function(pageNumber){
                return pageNumber + " filas visibles";
            },
            onExpandRow: function(index3,row,$detail3){
                //console.log(row);
                $detail3.html('<p class="text-center"><b>Cargando Data, epere por favor...</b></p>');
                urls='{{url('listdir')}}' + '?dir=' + row.codigo ;
                $.get(urls)
                .done(function(res3){
                    //console.log(res3);
                    if(res3.success){
                        $detail3.html('<table class="table table-hover table-sm"></table>').find('table').bootstrapTable({
                            columns: [
                                {field: 'fecha',title: 'Fecha de Vencimiento'}, 
                                {field: 'registro',title: 'Nro de Registro'}, 
                                {field:'archivo',title:'Ver Archivo',align:'center'}
                                    ],
                            data:res3.datos
                        });
                    }else{
                        $detail3.html('<p class="text-center text-danger"><b>Registro sin historico...</b></p>');
                    }                    
                })
            }
        });

        $(window).resize(function () {
            $table.bootstrapTable('resetView');
        });

        

    });
</script>
@endsection