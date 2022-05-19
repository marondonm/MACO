@extends('layouts.admin')

@section('content')

<h1 class="mt-4">Configuración</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">Configuración > Usuarios</li>
</ol>
    <div class="card mb-4">
        <div class="card-header">
                <i class="fas fa-user mr-1"></i>
                Usuarios                               
        </div>
        <div class="card-body">
            <div class="table-responsive" id="TabDat" >
                <div class="toolbar">
                    <!--Here you can write extra buttons/actions for the toolbar-->
                    <div class="col-xs-3">
                        <button type="button" class="btn btn-wd btn-info btn-magnify" id="agregar">
                            <span class="btn-label">
                                <i class="fa fa-plus-circle"></i>
                            </span>
                            Crear Usuario
                        </button>
                    </div>
                </div>
                <table id="bootstrap-table" class="table table-hover bootstrap-table" data-url="{{ url('listarusers') }}">
                    <thead class="thead-dark">
                        <!-- <th data-field="state" data-checkbox="true"></th> -->
                        <th data-field="id" data-visible="false">ID</th>
                        <th data-field="apellidos" data-sortable="true">Apellidos</th>
                        <th data-field="nombres" data-sortable="true">Nombres</th>
                        <th data-field="usuario" data-sortable="true">Usuario</th>
                        <th data-field="grupo" data-sortable="true">Grupo</th>
                        <th class="td-actions text-right" data-formatter="operateFormatter"  data-events="operateEvents">Acciones</th>
                    </thead>
                    <tfoot>
                        <th colspan="5"><div id="mensaje"> </div></th>
                    </tfoot>
                </table>
            </div>
        </div>
</div>

<div class="modal" tabindex="-1" id="RegModal" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title text-center" id="titulo">Agregar Usuario</h1>
            </div>
            <form  id="UserFrom"  name="UserFrom"  method="" action="#">
                @csrf
                <div class="modal-body">
                    <input type="hidden" id="id" name="id">
                    <div class="row">
                        <div class="form-group col-md-6">
                            <label for="apellidos">Apellidos</label>
                            <input type="text" class="form-control" id="apellidos" name="apellidos" placeholder="Apellidos" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="nombres">Nombres</label>
                            <input type="text" class="form-control" id="nombres" name="nombres" placeholder="Nombres" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-6">
                            <label for="usuarios">Usuario</label>
                            <input type="text" class="form-control" id="usuario" name="usuario" placeholder="Usuario" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="grupo">Grupo</label>
                            <select name="grupo" class="form-control" id="grupo" required>
                                <option value="">Seleccione</option>
                                @foreach ($grupo as $group)
                                    <option value="{{$group->id}}">{{$group->nombre}}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <span id="msg1"></span>
                    <div class="row">
                        <div class="form-group col-md-4">
                            <label for="clave1">Clave</label>
                            <input type="password" class="form-control" id="clave1" name="clave1" placeholder="Contraseña" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="clave2">Verifique su Clave</label>
                            <input type="password" class="form-control" id="clave2" name="clave2" placeholder="Verifique Contraseña" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="grupo">Estatus</label>
                            <select name="estatus1" class="form-control" id="estatus1" disabled="true">
                                <option value="">Seleccione</option>
                                @foreach ($status as $sta)
                                    <option value="{{$sta->id}}">{{$sta->estatus}}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" id="enviar" class="btn btn-success"><i class=" fa fa-save"></i> Guardar</button>
                <button type="button" id="cerrar" class="btn btn-danger" data-dismiss="modal"><i class="fa fa-times"></i> Cerrar</button> 
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@section('script')
<script type="text/javascript">
    var $table = $('.bootstrap-table');
    
    function operateFormatter(value, row, index) {
        var botones2=[
                    '<div class="table-icons">',
                    '<a rel="tooltip" title="Editar" class="btn btn-simple btn-warning btn-icon table-action edit" href="javascript:void(0)">',
                        '<i class="fa fa-edit"></i>',
                    '</a> ',                 
                    '<a rel="tooltip" title="Remover" class="btn btn-simple btn-danger btn-icon table-action remove" href="javascript:void(0)">',
                        '<i class="fa fa-trash"></i>',
                    '</a>',
                    '</div>',
        ].join('');
        
        return botones2;
    }
    
    
    $().ready(function(){    
        $('#regusers').addClass('active');

        $("#estatus1 option[value='1']").attr("selected",true);
        //datos_tabla();
        
        window.operateEvents = {
            'click .edit': function (e, value, row, index) {
                $('#titulo').html('Editar Usuario');
                $('#msg1').html('<hr><div class="row text-center">Deje intacto para mantener la misma clave</div>');
                $("#estatus1").prop('disabled', false);
                $('#id').val(row.id);
                $('#apellidos').val(row.apellidos);
                $('#nombres').val(row.nombres);
                $('#usuario').val(row.usuario);
                $('#telefono').val(row.telefono);
                //$("#grupo option[value='"+row.grupo+"']").attr("selected",true);
                $("#grupo").find('option:contains("'+row.grupo+'")').prop('selected', true);
                $("#clave1").val('*****');
                $("#clave2").val('*****');
                $('#correo').val(row.email);
                $('#RegModal').modal({backdrop: 'static', keyboard: false});
            },
            'click .remove': function (e, value, row, index) {
                swal.fire({
                    title: 'Seguro de eliminar este registro?',
                    text: 'esta accion no se puede reversar',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Si, eliminalo!',
                    cancelButtonText: 'No, mantenlo',
                    confirmButtonClass: "btn btn-success btn-fill",
                    cancelButtonClass: "btn btn-danger btn-fill",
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
                            url:  "{{url('deluser')}}", //archivo que recibe la peticion
                            type: 'post', //método de envio
                            async: true,
                            beforeSend: function () {
                                $("#mensaje").html("Procesando, espere por favor...");
                            },
                            success:  function (response) { //una vez que el archivo recibe el request lo procesa y lo devuelve
                                if (response.success)
                                {
                                    $("#mensaje").html("");
                                    $table.bootstrapTable('remove', {
                                        field: 'id',
                                        values: [row.id]
                                    });
                                    swal({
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

        $('#cerrar').click(function(){
            $('#UserFrom')[0].reset();
            $('#id').val('');
            $('#RegModal').modal('hide');
        });

        $('#agregar').click(function(){
            $('#titulo').html('Agregar Usuario');
            $('#msg1').html('');
            $("#estatus1 option[value='1']").attr("selected",true);
            $("#estatus1").prop('disabled', true);
            $('#RegModal').modal({backdrop: 'static', keyboard: false});
        });

        $('#usuario').blur(function(){
            var usr=$('#usuario').val();
            $.ajax({
                data:  {usuario:usr},
                url:  "{{url('verificauser')}}", 
                type: 'get', 
                async: true,
                success:  function (response) { 
                    if (response.success)
                    {
                        swal.fire({
                            title: "Usuario",
                            text: 'Este usuario ya esta registrado, Verifique!!!',
                            icon: "error"
                        });
                        $('#usuario').val("");
                        $('#usuario').focus();
                    }
                },
                error: function(mensaje) {
                    console.log(mensaje);
                    swal.fire({
                        title: "Usuario",
                        text: 'Ocurrio un error al verificar el usurio',
                        icon: "error"
                    });
                }
            }); 
        });

        $table.bootstrapTable({
            toolbar: ".toolbar",
            search: true,
            showDetails: true,
            pagination: true,
            pageSize: 7,
            clickToSelect: false,
            pageList: [7,14,25,50,100],

            formatShowingRows: function(pageFrom, pageTo, totalRows){
                //do nothing here, we don't want to show the text "showing x of y from..."
                return "";
            },
            formatRecordsPerPage: function(pageNumber){
                return pageNumber + " filas visibles";
            }
        });

        $(window).resize(function () {
            $table.bootstrapTable('resetView');
        });
        

        $('#UserFrom').submit(function(e){
            e.preventDefault();
            $("#enviar").html("");
            $("#enviar").html('<i class="fas fa-paper-plane"></i> Enviando');
            $("#enviar").attr("disabled",true);
            $("#estatus1").prop('disabled', false);
            var ids=$('#id').val();
            $.ajax({ 
                type: 'post', 
                //dataType: 'json', 
                url: "{{url('registrauser')}}", 
                data: $('#UserFrom').serialize(),
                async: true, 
                success: function (data1) {                    
                    if(data1.success)
                    {                       
                        swal.fire({
                            title: (!ids)?"Agregar":"Editar",
                            text: data1.mensaje,
                            icon: "success"
                        }).then(function() {
                            $table.bootstrapTable('refresh');
                        });
                    }
                    else
                    {
                        console.log(data1);
                        swal.fire({
                            title: (ids=="")?"Agregar":"Editar",
                            text: data1.mensaje,
                            icon: "error"
                        });
                    }
                }, 
                error: function(mensaje) {
                    console.log(mensaje);
                    swal.fire({
                            title: (ids=="")?"Agregar":"Editar",
                            text: "Ocurrio un error durante el almacenamiento de datos",
                            icon: "error"
                        });
                }
            });
            $("#estatus1").prop('disabled', true);
            $("#enviar").html('<i class="fas fa-save"></i> Guardar');
            $("#enviar").attr("disabled",false);
            $('#cerrar').trigger( "click" );
        });
    });
</script>
@endsection