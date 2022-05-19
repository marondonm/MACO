@extends('layouts.admin')

@section('content')
@php
    if(! \Session::has('permisos')){
        echo "<script>location.href='login';</script>";
    }
    $permisos=\Session::get('permisos');        
@endphp
<h1 class="mt-4">Registro Sanitario</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">Registro Sanitario > Ajustar SET</li>
</ol>
    <div class="card mb-4">
        <div class="card-header">
                <i class="fas fa-table mr-1"></i>
                SET                               
        </div>
        <div class="card-body">
            <div class="table-responsive" id="TabDat" >
                <div class="toolbar">
                    <!--Here you can write extra buttons/actions for the toolbar-->
                    <div class="col-xs-3">
                        @if(in_array('addSet',$permisos))
                            <button type="button" class="btn btn-wd btn-info btn-magnify" id="agregar">
                                <span class="btn-label">
                                    <i class="fas fa-plus"></i>
                                </span>
                                Crear Registro
                            </button>
                        @endif
                    </div>
                </div>
                <table 
                    id="bootstrap-table"
                    data-show-fullscreen="true"                                     
                    data-show-footer="true"
                    data-url="{{ url('listarset')}}" 
                    >
                    <thead>
                        <tr>
                            <th data-field="codset" data-sortable="true">CODSET</th>
                            <th data-field="descripcion" data-sortable="true">DESCRIPCION</th>
                            <th data-field="id_marca" data-visible="false">ID MARCA</th>
                            <th data-field="marca" data-sortable="true">MARCA</th>
                            <th data-field="actions" class="td-actions text-center" data-events="operateEvents" data-formatter="operateFormatter">ACCIONES</th>
                        </tr>
                    </thead>
                    <tfoot>
                        <tr>
                            <th>CODSET</th>
                            <th>DESCRIPCION</th>
                            <th>ID MARCA</th>
                            <th>MARCA</th>
                            <th>ACCIONES</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
</div>

<div class="modal" tabindex="-1" id="RegModal" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title text-center" id="titulo"> Agregar SET</h1>
            </div>
            <form  id="formset"  name="formset" method="post" action="{{ url('guardarset') }}">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="form-group col-md-6">
                            <label for="id">Cod Set</label>
                            <input type="text" name="codset" id="codset" class="form-control"  placeholder="Codigo SET" required>
                            <input type="hidden" name="tipo" id="tipo">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="departamento">Marca</label>  
                            <select name="marcax" id="marcax" required class="form-control">
                                <option value="">--SELECCIONE--</option>
                                @foreach($marcas as $marca)
                                    <option value="{{ $marca->id }}"> {{ $marca->marca}} </option>
                                @endforeach 
                            </select>                               
                                
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-12">
                            <label for="area1">Descripcion</label>
                            <input type="text" name="descrip" class="form-control" id="descrip" placeholder="Descripcion" maxlength="255" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" id="enviar" class="btn btn-success"><i class="fas fa-save"></i> Guardar</button>
                    <button type="button" class="btn btn-danger btn-fill btn-wd btn-finish pull-right" id="cerrar" ><i class="fas fa-times"></i> Cerrar</button>
                    <div class="clearfix"></div>
                </div>
            </form> 
        </div>
    </div>
</div>

@endsection

@section('script')
<script type="text/javascript">

    var $table = $('#bootstrap-table');

    function operateFormatter(value, row, index) {
        return [
                '<div class="table-icons">',
                    @if(in_array('udpSet',$permisos))
                    '<a rel="tooltip" title="Editar" class="btn btn-simple btn-warning btn-icon table-action edit" href="javascript:void(0)">',
                        '<i class="fa fa-edit"></i>',
                    '</a> ',
                    @endif
                    @if(in_array('delSet',$permisos))
                    '<a rel="tooltip" title="Eliminar" class="btn btn-simple btn-danger btn-icon table-action remove" href="javascript:void(0)">',
                        '<i class="fas fa-trash"></i>',
                    '</a>',
                    @endif
                '</div>',
        ].join('');
    }

    $(document).ready(function() {   
        $('#RegSan').addClass('active');
        $('#RegSan').removeClass('collapsed');
        $('#collapseLayouts').addClass('show');
        window.operateEvents = {
            'click .edit': function (e, value, row, index) {
                //console.log(row);
                $('#titulo').html('Editar SET');
                $('#tipo').val('E');
                $('#codset').val(row.codset);
                $('#descrip').val(row.descripcion);
                //$("select#marcax option").each(function(){this.selected = (this.text == row.marca);});
                $("#marcax option[value='"+ row.id_marca+"']").attr("selected",true);
                $('#titulo').html('Editar SET');
                $('#RegModal').modal({backdrop: 'static', keyboard: false});
            },
            'click .remove': function (e, value, row, index) {
                //console.log(row);
                swal.fire({
                    title: 'Seguro de eliminar este registro?',
                    html:
                        '<b>'+ row.Codset + " | " + row.Descripcion + '</b>' +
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
                            "codset" : row.codset
                        };
                        console.log(parametros);
                        $.ajax({
                            data:  parametros,//parametros, //datos que se envian a traves de ajax
                            url:  "{{url('delset')}}", //archivo que recibe la peticion
                            type: 'post', //método de envio
                            async: true,
                            success:  function (response) { //una vez que el archivo recibe el request lo procesa y lo devuelve
                                console.log(response);
                                if (response.success)
                                {
                                    $("#mensaje").html("");
                                    $table.bootstrapTable('remove', {
                                        field: 'codset',
                                        values: [row.codset]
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

        $table.bootstrapTable({
            //locale: "es-ES",
            toolbar: ".toolbar",
            search: true,
            showDetails: true,
            pagination: true,
            pageSize: 7,
            clickToSelect: false,
            pageList: [7,14,25,50,100],
            formatShowingRows: function(pageFrom, pageTo, totalRows){
                //do nothing here, we don't want to show the text "showing x of y from..."
                return "Registros: " + pageFrom + " al " + pageTo + " de " + totalRows + " en";
            },
            formatRecordsPerPage: function(pageNumber){
                return pageNumber + " filas visibles";
            },
        });

        $(window).resize(function () {
            $table.bootstrapTable('resetView');
        });

        $('#cerrar').click(function(){
            $('#formset')[0].reset();
            $("#marcax").find('option:selected').removeAttr("selected");
            $('#RegModal').modal('hide');
        });

        $('#agregar').click(function(){
            $('#tipo').val('A');
            $('#titulo').html('Agregar SET');
            $('#RegModal').modal({backdrop: 'static', keyboard: false});
        });


        $('#formset').submit(function(e){
            e.preventDefault();
            $("#enviar").html("");
            $("#enviar").html('<i class="fas fa-paper-plane"></i> Enviando');
            $("#enviar").attr("disabled",true);
            var ids=$('#tipo').val();
            $.ajax({ 
                type: 'post', 
                //dataType: 'json', 
                url: "{{url('guardarset')}}", 
                data: $('#formset').serialize(),
                async: true, 
                success: function (data1) {  
                    //console.log(data1);                  
                    if(data1.success)
                    {                       
                        swal.fire({
                            title: (ids=='A')?"Agregar":"Editar",
                            text: data1.mensaje,
                            icon: "success"
                        }).then(function() {
                            //window.location = "cuentas";
                            $("#enviar").html('<i class="fas fa-save"></i> Guardar');
                            $("#enviar").attr("disabled",false);
                            $("#cerrar").trigger("click");
                            $table.bootstrapTable('refresh');
                        });
                    }
                    else
                    {
                        console.log(data1);
                        swal.fire({
                            title: (ids=="A")?"Agregar":"Editar",
                            text: data1.mensaje,
                            icon: "error"
                        });
                    }
                }, 
                error: function(mensaje) {
                    console.log(mensaje);
                    swal.fire({
                            title: (ids=="A")?"Agregar":"Editar",
                            text: "Ocurrio un error durante el almacenamiento de datos",
                            icon: "error"
                        });
                }
            });
        });
    });
</script>
@endsection