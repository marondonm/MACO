@extends('layouts.admin')

@section('content')

<h1 class="mt-4">Registro Sanitario</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">Registro Sanitario > Listar</li>
</ol>
<div class="row">
    <div class="col-xl-3 col-md-6">
        <div class="card bg-primary text-white mb-4">
            <div class="card-body">
                Por vencer <br> proximos 31 a 50 días<br><b>{{ $x_vencer2 }} registros</b>
            </div>
            <div class="card-footer d-flex align-items-center justify-content-between">
                <a rel="1" class="small text-white stretched-link" href="javascript:void(0)">Ver Detalles</a>
                <div class="small text-white"><i class="fas fa-angle-right"></i></div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card bg-warning text-white mb-4">
            <div class="card-body">
                Por vencer <br> desde hoy a 30 días <br> <b>{{ $x_vencer1 }} registros</b>
            </div>
            <div class="card-footer d-flex align-items-center justify-content-between">
                <a rel="2" class="small text-white stretched-link" href="javascript:void(0)">Ver Detalles</a>
                <div class="small text-white"><i class="fas fa-angle-right"></i></div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card bg-danger text-white mb-4">
            <div class="card-body">
                Vencidos<br>desde fecha de ayer<br><b>{{ $vencidos }} registros</b>
            </div>
            <div class="card-footer d-flex align-items-center justify-content-between">
                <a rel="3" class="small text-white stretched-link" href="javascript:void(0)">Ver Detalles</a>
                <div class="small text-white"><i class="fas fa-angle-right"></i></div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card bg-success text-white mb-4">
            <div class="card-body">
                Al dia<br>con mas de 50 dias por vencer<br><b>{{ $normales}} registros</b>
            </div>
            <div class="card-footer d-flex align-items-center justify-content-between">
                <a rel="4" class="small text-white stretched-link" href="javascript:void(0)">Ver Detalles</a>
                <div class="small text-white"><i class="fas fa-angle-right"></i></div>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-table mr-1"></i>
            <span id="tit_regsan">Registros Sanitarios</span>
        </div>
        <div class="card-body">
            <div class="table-responsive" id="TabDat" >
                <div class="toolbar">
                    <!--Here you can write extra buttons/actions for the toolbar-->
                    <a class="btn btn-success" href="{{url('exportar')}}"><i class="fa fa-file-excel"></i> exportar</a>
                </div>
                @csrf
                <table 
                    id="bootstrap-table" 
                    data-toggle="bootstrap-table"
                    class="table table-hover bootstrap-table" 
                    data-detail-view="true"
                    data-detail-view-icon="false"
                >
                    <thead>
                        <tr>
                            <th data-field="icon" class="detail text-center" data-formatter="detailIconFormatter" data-events="detailIconEvents">Hist.</th>
                            <th data-field="ID" data-visible="false">ID</th>
                            <th data-field="CODIGO" data-sortable="true">Codigo</th>
                            <th data-field="MARCA" data-sortable="true">Marca</th>
                            <th data-field="PRODUCTO1" data-width="100" data-sortable="true">Descripcion Factura</th>
                            <th data-field="REG" data-sortable="true">Reg</th>
                            <th data-field="FECHA" data-searchable="false" data-formatter="fechax" data-sortable="true">Fecha Reg</th>
                            <th data-field="EXP" data-sortable="true">Exped.</th>
                            <th data-field="FECHAE" data-searchable="false" data-formatter="fechax" data-sortable="true">Fecha Exp.</th>
                            <th data-field="STATUS" data-width="50" data-sortable="true">Estatus</th>
                            <th data-field="ILN" data-sortable="true">ILN</th>
                            <th data-field="CPE" data-sortable="true">CPE</th>
                            <th data-field="actions" data-searchable="false" class="td-actions text-center" data-events="operateEvents" data-formatter="operateFormatter">ACCIONES</th>
                        </tr>
                    </thead>
                    <tfoot>
                        <tr>
                            <th colspan="12" id="mensaje"></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script type="text/javascript">

    var $table = $('#bootstrap-table')
  
    /*function detailFormatter(index, row) {
        var parametros = {"dir" : row.REG };
        var html=[];
        $.ajax({
            method: 'GET',
            dataType: 'json',
            data:  parametros,
            url: '{{ url("listdir") }}',
            success: function(response) 
            {
                if(response.success){
                    html.push('<table>' + key + ':</b> ' + value + '</p>')
                }
                
            }
        });
    }*/

    function detailIconFormatter(value, row, index) {
        return [
          '<a class="icon i'+row.ID+' text-success" href="javascript:void(0)">',
          '<i id="icono'+row.ID+'" class="fa fa-plus-circle"></i>',
          '</a>'
        ].join('');
    }

    

    function operateFormatter(value, row, index) {
        var filedoc='{{url('inventarios/etiquetas')}}/'+row.CODIGO+'.docx';
        var bot_docx='';
        if(fileExists(filedoc)){
            bot_docx='<a rel="tooltip" target="_blank" title="DOCX" class="btn btn-simple btn-info btn-icon table-action doc" href="inventarios/etiquetas/'+row.CODIGO+'.docx">' +
                        '<i class="fas fa-file-word"></i>' +
                        '</a>';
        }else{
            bot_docx =  '';
        }
        return [
                '<div class="table-icons">'+
                    '<a rel="tooltip" title="Editar" class="btn btn-simple btn-warning btn-icon table-action edit" href="javascript:void(0)">'+
                        '<i class="fa fa-edit"></i>'+
                    '</a> '+
                    '<a rel="tooltip" title="Eliminar" class="btn btn-simple btn-danger btn-icon table-action remove" href="javascript:void(0)">'+
                        '<i class="fas fa-trash"></i>'+
                    '</a> '+
                    '<a rel="tooltip" target="_blank" title="PDF" class="btn btn-simple btn-success btn-icon table-action pdf" href="inventarios/'+row.REG+'.pdf">'+
                        '<i class="fas fa-file-pdf"></i>'+
                    '</a> '+
                    bot_docx
                    +
                '</div>'
        ].join('');
    }

    function fechax(value,row,index){
        var fech=value.split('-');
        return fech[2]+"-"+fech[1]+"-"+fech[0];
    }

    function datos_tabla(op1){
        var parametros = {"op" : op1 };
        $.ajax({
            method: 'GET',
            dataType: 'json',
            data:  parametros,
            url: '{{ url("listarreg") }}',
            success: function(response) 
            {
                //console.log(response);
                //$table.bootstrapTable('destroy');
                $table.bootstrapTable('load', response);
                $table.bootstrapTable('refresh');
            }
        });
    }

    function fileExists(url) {
        if(url){
            var req = new XMLHttpRequest();
            req.open('GET', url, false);
            req.send();
            return req.status==200;
        } else {
            return false;
        }
    }

    $(document).ready(function() {  

        $('#RegSan').addClass('active');
        $('#RegSan').removeClass('collapsed');
        $('#collapseLayouts').addClass('show');
        $('a').click(function(){
            var valor = $(this).attr('rel');
            var titulo="";
            datos_tabla(valor);
            switch(valor) {
                case "1":
                    titulo="Registros Sanitarios por vencer Prox. 31 a 50 dias";
                    break;
                case "2":
                    titulo="Registros Sanitarios por vencer desde hoy a 30 dias";
                    break;
                case "3":
                    titulo="Registros Sanitarios por vencidos desde la fecha de ayer";
                    break;
                case "4":
                    titulo="Registros Sanitarios con mas de 50 dias por vencer";
                    break;
            } 
            $('#tit_regsan').html(titulo);

        });

        datos_tabla(0);

        window.operateEvents = {
            'click .edit': function (e, value, row, index) {
               $(location).attr('href', 'registros?id=' + row.ID);
            },
            'click .remove': function (e, value, row, index) {
                //console.log(row);
                swal.fire({
                    title: 'Seguro de eliminar este registro?',
                    html:
                        '<b>'+ row.CODIGO + " | " + row.MARCA + " | " + row.PRODUCTO1 + '</b>' +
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
                            "id" : row.ID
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
                                        field: 'ID',
                                        values: [row.ID]
                                    });
                                    swal.fire({
                                       title: 'Eliminado!',
                                       text: response.mensaje,
                                       icon: 'success',
                                       confirmButtonClass: "btn btn-success btn-fill",
                                       buttonsStyling: false
                                    })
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
                $('#icono'+row.ID).toggleClass('fa-plus-circle').toggleClass('fa-minus-circle');
                $('.i'+row.ID).toggleClass('text-success').toggleClass('text-danger');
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
                urls='{{url('listdir')}}' + '?dir=' + row.CODIGO ;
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