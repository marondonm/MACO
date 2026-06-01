@extends('layouts.admin')

@section('content')
@php
    $permisos=\Session::get('permisos');
@endphp

<h1 class="mt-4">SellOut</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">SellOut > Configurar > Formas de Pago</li>
</ol>
    <div class="card mb-4">
        <div class="card-header">
                <i class="fas fa-money-check-alt"></i>
                Formas de Pago
        </div>
        <div class="card-body">
            <div class="table-responsive" id="TabDat" >
                <div class="toolbar">
                    <div class="col-xs-3">
                        @if(in_array('addSel',$permisos))
                        <button type="button" class="btn btn-wd btn-info btn-magnify" id="agregar">
                            <span class="btn-label"><i class="fas fa-plus"></i></span>
                            Crear Forma de Pago
                        </button>
                        @endif
                    </div>
                </div>
                <table id="bootstrap-table" data-show-fullscreen="true" data-url="{{ url('listformapago')}}">
                    <thead>
                        <tr>
                            <th data-field="id" data-visible="false">ID</th>
                            <th data-field="nombre" data-sortable="true">FORMA DE PAGO</th>
                            <th data-field="activo" data-formatter="activoFormatter" class="text-center">ACTIVO</th>
                            <th data-field="actions" class="td-actions text-center" data-events="operateEvents" data-formatter="operateFormatter">ACCIONES</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
</div>

<div class="modal" tabindex="-1" id="RegModal" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title text-center" id="titulo"> Agregar Forma de Pago</h1>
            </div>
            <form id="formfp" name="formfp" method="post" action="#">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="idx" id="idx">
                    <div class="row">
                        <div class="form-group col-md-9">
                            <label for="nombre">Nombre</label>
                            <input type="text" name="nombre" id="nombre" class="form-control" maxlength="150" placeholder="Ej. TEBCA MACOSARTO, TRANSFERENCIA TESORERIA" required>
                        </div>
                        <div class="form-group col-md-3">
                            <label>&nbsp;</label>
                            <div class="form-check pt-2">
                                <input type="checkbox" name="activo" id="activo" class="form-check-input" checked>
                                <label class="form-check-label" for="activo">Activo</label>
                            </div>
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
        var html = ['<div class="table-icons">'];
        @if(in_array('addSel',$permisos))
        html.push('<a rel="tooltip" title="Editar" class="btn btn-simple btn-warning btn-icon table-action edit" href="javascript:void(0)"><i class="fa fa-edit"></i></a> ');
        html.push('<a rel="tooltip" title="Eliminar" class="btn btn-simple btn-danger btn-icon table-action remove" href="javascript:void(0)"><i class="fas fa-trash"></i></a>');
        @endif
        html.push('</div>');
        return html.join('');
    }

    function activoFormatter(value, row, index) {
        return value == 1 ? '<span class="badge badge-success">Sí</span>' : '<span class="badge badge-secondary">No</span>';
    }

    $(document).ready(function() {
        $('#SellO').addClass('active');
        $('#SellO').removeClass('collapsed');
        $('#collapsePages').addClass('show');

        window.operateEvents = {
            'click .edit': function (e, value, row, index) {
                $('#titulo').html('Editar Forma de Pago');
                $('#idx').val(row.id);
                $('#nombre').val(row.nombre);
                $('#activo').prop('checked', row.activo == 1);
                $('#RegModal').modal({backdrop: 'static', keyboard: false});
            },
            'click .remove': function (e, value, row, index) {
                swal.fire({
                    title: 'Seguro de eliminar?',
                    html: '<b>' + row.nombre + '</b>',
                    icon: 'question', showCancelButton: true,
                    confirmButtonText: 'Si, eliminala!', cancelButtonText: 'No',
                    confirmButtonClass: "btn btn-success", cancelButtonClass: "btn btn-danger", buttonsStyling: false
                }).then(function(result) {
                    if(result.value){
                        $.ajax({
                            data: {"_token": $("input[name=_token]").val(), "id": row.id},
                            url: "{{url('formapagodel')}}", type: 'post', async: true,
                            success: function (response) {
                                if (response.success) {
                                    $table.bootstrapTable('remove', { field: 'id', values: [row.id] });
                                    swal.fire({ title: 'Eliminado!', text: response.mensaje, icon: 'success' });
                                } else {
                                    swal.fire({ title: 'Atención', text: response.mensaje, icon: 'warning' });
                                }
                            },
                            error: function() { swal.fire({ title: 'Error', text: 'Ocurrio un error', icon: 'error' }); }
                        });
                    }
                });
            }
        };

        $table.bootstrapTable({
            toolbar: ".toolbar", search: true, pagination: true, pageSize: 10, clickToSelect: false, pageList: [10,25,50],
            formatShowingRows: function(f,t,tr){ return "Registros: " + f + " al " + t + " de " + tr; },
            formatRecordsPerPage: function(n){ return n + " filas visibles"; }
        });

        $(window).resize(function () { $table.bootstrapTable('resetView'); });

        $('#cerrar').click(function(){ $('#formfp')[0].reset(); $('#idx').val(''); $('#activo').prop('checked', true); $('#RegModal').modal('hide'); });
        $('#agregar').click(function(){ $('#titulo').html('Agregar Forma de Pago'); $('#idx').val(''); $('#activo').prop('checked', true); $('#RegModal').modal({backdrop: 'static', keyboard: false}); });

        $('#formfp').submit(function(e){
            e.preventDefault();
            $("#enviar").html('<i class="fas fa-paper-plane"></i> Enviando').attr("disabled",true);
            var idx=$('#idx').val();
            $.ajax({
                type: 'post', url: "{{url('formapagoadd')}}", data: $('#formfp').serialize(), async: true,
                success: function (data1) {
                    if(data1.success) {
                        swal.fire({ title: (idx=='')?"Agregar":"Editar", text: data1.mensaje, icon: "success" }).then(function() {
                            $("#enviar").html('<i class="fas fa-save"></i> Guardar').attr("disabled",false);
                            $("#cerrar").trigger("click"); $table.bootstrapTable('refresh');
                        });
                    } else {
                        $("#enviar").html('<i class="fas fa-save"></i> Guardar').attr("disabled",false);
                        swal.fire({ title: "Atención", text: data1.mensaje, icon: "error" });
                    }
                },
                error: function() {
                    $("#enviar").html('<i class="fas fa-save"></i> Guardar').attr("disabled",false);
                    swal.fire({ title: "Error", text: "Ocurrio un error", icon: "error" });
                }
            });
        });
    });
</script>
@endsection
