@extends('layouts.admin')

@section('content')
@php
    $permisos=\Session::get('permisos');
    //dd($permisos)
@endphp
<h1 class="mt-4">Configuración</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">Configuración > Grupos</li>
</ol>
    <div class="card mb-4">
        <div class="card-header">
                <i class="fas fa-users mr-1"></i>
                Grupos                               
        </div>
        <div class="card-body">
            <div class="table-responsive" id="TabDat" >
                <div class="toolbar">
                    <!--Here you can write extra buttons/actions for the toolbar-->
                    <div class="col-xs-3">
                        @if(in_array('addCfg',$permisos))
                            <button type="button" class="btn btn-wd btn-info btn-magnify" id="agregar">
                                <span class="btn-label">
                                    <i class="fas fa-plus-circle"></i>
                                </span>
                                Crear Grupo
                            </button>
                        @endif
                    </div>
                </div>
                <table id="bootstrap-table" class="table table-hover bootstrap-table" data-url="{{ url('listgrp')}}">
                    <thead class="thead-dark">
                        <!-- <th data-field="state" data-checkbox="true"></th> -->
                        <th data-field="id" data-visible="false" >ID</th>
                        <th data-field="nombre" data-sortable="true">Nombre</th>
                        <th data-field="permisos" data-visible="false">Permisos</th>
                        <th class="td-actions text-center" data-formatter="operateFormatter"  data-events="operateEvents">Acciones</th>
                    </thead>
                </table>
            </div>
        </div>
</div>

<div class="modal" tabindex="-1" id="RegModal" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title text-center" id="titulo">Agregar Registro</h1>
            </div>
            <div class="modal-body">
                <form  id="formgpo"  name="formgpo"  method="" action="#">
                    @csrf
                    <div class="form-group">
                        <label for="group_name">Nombre del Grupo</label>
                        <input type="text" class="form-control" id="group_name" name="group_name" placeholder="Nombre del Grupo" required>
                        <input type="hidden" id="id" name="id">
                    </div>
                    <div class="form-group">
                        <label for="permisos">Permisologia</label>
                        <table class="table table-hover table-responsive" id="permisologia">
                            <thead>
                                <tr>
                                    <th>Pantalla</th>
                                    <th class="text-center">Crear</th>
                                    <th class="text-center">Actualizar</th>
                                    <th class="text-center">Ver</th>
                                    <th class="text-center">Eliminar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Registro Sanitario</td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="addReg" value="addReg" class="minimal"></td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="updReg" value="updReg" class="minimal"></td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="verReg" value="verReg" class="minimal"></td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="delReg" value="delReg" class="minimal"></td>
                                </tr>
                                <tr>
                                    <td>Ajustar SET</td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="addSet" value="addSet" class="minimal"></td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="udpSet" value="udpSet" class="minimal"></td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="verSet" value="verSet" class="minimal"></td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="delSet" value="delSet" class="minimal"></td>
                                </tr>
                                <tr>
                                    <td>Ajustar MARCAS</td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="addMarc" value="addMarc" class="minimal"></td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="udpMarc" value="udpMarc" class="minimal"></td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="verMarc" value="verMarc" class="minimal"></td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="delMarc" value="delMarc" class="minimal"></td>
                                </tr>
                                <tr>
                                    <td>Sell Out</td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="addSel" value="addSel" class="minimal"></td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="udpSel" value="udpSel" class="minimal" disabled="true"></td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="verSel" value="verSel" class="minimal"></td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="delSel" value="delSel" class="minimal" disabled="true"></td>
                                </tr>
                                <tr>
                                    <td>Tiendas</td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="addTie" value="addTie" class="minimal"></td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="udpTie" value="udpTie" class="minimal"></td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="verTie" value="verTie" class="minimal"></td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="delTie" value="delTie" class="minimal"></td>
                                </tr>
                                <tr>
                                    <td>Consultores</td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="addCon" value="addCon" class="minimal"></td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="updCom" value="updCom" class="minimal"></td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="verCon" value="verCon" class="minimal"></td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="delCon" value="delCon" class="minimal"></td>
                                </tr>
                                <tr>
                                    <td>Configurar</td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="addCfg" value="addCfg" class="minimal"></td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="updCfg" value="updCfg" class="minimal"></td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="verCfg" value="verCfg" class="minimal"></td>
                                    <td class="text-center"><input type="checkbox" name="permisos[]" id="delCfg" value="delCfg" class="minimal"></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                                
            </div>
            <div class="modal-footer">
                <button type="button" id="enviar" class="btn btn-success"><i class=" fa fa-save"></i> Guardar</button>
                <button type="button" id="cerrar" class="btn btn-danger" data-dismiss="modal"><i class="fa fa-times"></i> Cerrar</button> 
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
                    @if(in_array('updCfg',$permisos))
                    '<a rel="tooltip" title="Editar" class="btn btn-simple btn-warning btn-icon table-action edit" href="javascript:void(0)">',
                        '<i class="fa fa-edit"></i>',
                    '</a> ',
                    @endif
                    @if(in_array('delCfg',$permisos))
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

        /*$('#permisologia').bootstrapTable({
            search: true,
            //showDetails: true,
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
            }
        });*/

        window.operateEvents = {
            'click .edit': function (e, value, row, index) {
                $('#titulo').html('Editar Registro');
                $('#id').val(row.id);
                $('#group_name').val(row.nombre);
                var perm = "";
                var permiso = row.permisos;
                $.get('{{ url("/deser") }}',{perm:permiso})
                  .done(function(data){
                    //console.log(data);
                    perm = JSON.parse(data);
                    $.each(perm,function(index,permi){
                        $('#'+permi).prop('checked', true);
                    });
                });
                $('#RegModal').modal({backdrop: 'static', keyboard: false});
            },
            'click .remove': function (e, value, row, index) {
                //console.log(row);
                swal.fire({
                    title: 'Seguro de eliminar este registro?',
                    html:
                        '<b>'+ row.nombre + '</b>' +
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
                            url:  "{{url('grpdel')}}", //archivo que recibe la peticion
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
                                    swal.fire({
                                       title: 'Eliminado!',
                                       text: response.mensaje,
                                       type: 'success',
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
            },
            icons: {
                refresh: 'fa fa-refresh',
                toggle: 'fa fa-th-list',
                columns: 'fa fa-columns',
                detailOpen: 'fa fa-plus-circle',
                detailClose: 'ti-close'
            }
        });

        $(window).resize(function () {
            $table.bootstrapTable('resetView');
        });

        $('#cerrar').click(function(){
            $('#formgpo')[0].reset();
            $('#id').val('');
            $('#RegModal').modal('hide');
        });

        $('#agregar').click(function(){
            $('#titulo').html('Agregar Grupo');
            $('#RegModal').modal({backdrop: 'static', keyboard: false});
        });


        $('#enviar').click(function() {
            $("#enviar").html("");
            $("#enviar").html('<i class="fas fa-paper-plane"></i> Enviando');
            $("#enviar").attr("disabled",true);     
            var ids=$('#id').val();       
            $.ajax({ 
                type: 'post', 
                //dataType: 'json', 
                url: "{{url('grpadd')}}", 
                data: $('#formgpo').serialize(),
                async: true, 
                success: function (data1) {                    
                    console.log(data1);
                    if(data1.success)
                    {                       
                        swal.fire({
                            title: (!ids)?"Agregar":"Editar",
                            text: data1.mensaje,
                            icon: "success"
                        }).then(function() {
                            //window.location = "cuentas";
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

            $("#enviar").html('<i class="fas fa-save"></i> Guardar');
            $("#enviar").attr("disabled",false);
            $('#cerrar').trigger( "click" ); 
        });
    });
</script>
@endsection