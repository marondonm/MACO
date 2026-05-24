@extends('layouts.admin')

@section('content')
@php
    $permisos=\Session::get('permisos');
@endphp

<h1 class="mt-4">SellOut</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">SellOut > Configurar > Categorías Gerente Regional</li>
</ol>
    <div class="card mb-4">
        <div class="card-header">
                <i class="fas fa-layer-group"></i>
                Categorías Gerente Regional
        </div>
        <div class="card-body">
            <div class="table-responsive" id="TabDat" >
                <div class="toolbar">
                    <div class="col-xs-3">
                        @if(in_array('addSel',$permisos))
                        <button type="button" class="btn btn-wd btn-info btn-magnify" id="agregar">
                            <span class="btn-label">
                                <i class="fas fa-plus"></i>
                            </span>
                            Crear Categoría
                        </button>
                        @endif
                    </div>
                </div>
                <table
                    id="bootstrap-table"
                    data-show-fullscreen="true"
                    data-url="{{ url('listcatgr')}}"
                    data-detail-view="true"
                    data-detail-formatter="detailFormatter"
                >
                    <thead>
                        <tr>
                            <th data-field="id" data-visible="false">ID</th>
                            <th data-field="marcas" data-visible="false">MARCAS</th>
                            <th data-field="nombre" data-sortable="true">CATEGORÍA</th>
                            <th data-field="cant_marcas" data-sortable="true" class="text-center">CANT. MARCAS</th>
                            <th data-field="activo" data-formatter="activoFormatter" class="text-center">ACTIVO</th>
                            <th data-field="actions" class="td-actions text-center" data-events="operateEvents" data-formatter="operateFormatter">ACCIONES</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
</div>

<div class="modal" tabindex="-1" id="RegModal" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title text-center" id="titulo"> Agregar Categoría</h1>
            </div>
            <form id="formcatgr" name="formcatgr" method="post" action="#">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="idx" id="idx">
                    <div class="row">
                        <div class="form-group col-md-9">
                            <label for="nombre">Nombre de la Categoría</label>
                            <input type="text" name="nombre" id="nombre" class="form-control" maxlength="150" placeholder="Ej. FRAGANCIAS PUIG PRESTIGE, OLLE, CLINIQUE" required>
                        </div>
                        <div class="form-group col-md-3">
                            <label>&nbsp;</label>
                            <div class="form-check pt-2">
                                <input type="checkbox" name="activo" id="activo" class="form-check-input" checked>
                                <label class="form-check-label" for="activo">Activo</label>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-12">
                            <label for="marcas">Marcas que pertenecen a esta categoría</label>
                            <select name="marcas[]" id="marcas" class="form-control" multiple required style="width:100%;">
                                @foreach($marcas as $m)
                                    <option value="{{ $m->id }}">{{ $m->marca }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Puede asignar varias marcas. Una marca solo puede pertenecer a una categoría.</small>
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
        return value == 1
            ? '<span class="badge badge-success">Sí</span>'
            : '<span class="badge badge-secondary">No</span>';
    }

    function detailFormatter(index, row) {
        if (!row.marcas) return '<em>Sin marcas asignadas</em>';
        return '<strong>Marcas:</strong> ' + row.marcas;
    }

    $(document).ready(function() {
        $('#SellO').addClass('active');
        $('#SellO').removeClass('collapsed');
        $('#collapsePages').addClass('show');

        // Inicializar select2 con el modal como dropdownParent (sino se queda atrás)
        $('#marcas').select2({
            dropdownParent: $('#RegModal'),
            placeholder: 'Seleccione las marcas',
            allowClear: true,
            width: '100%'
        });

        window.operateEvents = {
            'click .edit': function (e, value, row, index) {
                $('#titulo').html('Editar Categoría');
                $('#idx').val(row.id);
                $('#nombre').val(row.nombre);
                $('#activo').prop('checked', row.activo == 1);

                // Cargar marcas asignadas vía AJAX
                $.get("{{url('catgrmarcas')}}", { id: row.id }, function(ids) {
                    $('#marcas').val(ids).trigger('change');
                });

                $('#RegModal').modal({backdrop: 'static', keyboard: false});
            },
            'click .remove': function (e, value, row, index) {
                swal.fire({
                    title: 'Seguro de eliminar esta categoría?',
                    html: '<b>' + row.nombre + '</b><br>Se quitarán también las asignaciones de marcas',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Si, eliminala!',
                    cancelButtonText: 'No, mantenla',
                    confirmButtonClass: "btn btn-success",
                    cancelButtonClass: "btn btn-danger",
                    buttonsStyling: false
                }).then(function(result) {
                    if(result.value){
                        var csrf_token=$("input[name=_token]").val();
                        $.ajax({
                            data: {"_token": csrf_token, "id": row.id},
                            url:  "{{url('catgrdel')}}",
                            type: 'post',
                            async: true,
                            success: function (response) {
                                if (response.success) {
                                    $table.bootstrapTable('refresh');
                                    swal.fire({ title: 'Eliminado!', text: response.mensaje, icon: 'success' });
                                } else {
                                    swal.fire({ title: 'Atención', text: response.mensaje, icon: 'warning' });
                                }
                            },
                            error: function() {
                                swal.fire({ title: 'Error', text: 'Ocurrio un error', icon: 'error' });
                            }
                        });
                    }
                });
            }
        };

        $table.bootstrapTable({
            toolbar: ".toolbar",
            search: true,
            pagination: true,
            pageSize: 10,
            clickToSelect: false,
            pageList: [10,25,50,100],
            formatShowingRows: function(pageFrom, pageTo, totalRows){
                return "Registros: " + pageFrom + " al " + pageTo + " de " + totalRows;
            },
            formatRecordsPerPage: function(pageNumber){
                return pageNumber + " filas visibles";
            }
        });

        $(window).resize(function () { $table.bootstrapTable('resetView'); });

        $('#cerrar').click(function(){
            $('#formcatgr')[0].reset();
            $('#idx').val('');
            $('#marcas').val(null).trigger('change');
            $('#activo').prop('checked', true);
            $('#RegModal').modal('hide');
        });

        $('#agregar').click(function(){
            $('#titulo').html('Agregar Categoría');
            $('#idx').val('');
            $('#marcas').val(null).trigger('change');
            $('#activo').prop('checked', true);
            $('#RegModal').modal({backdrop: 'static', keyboard: false});
        });

        $('#formcatgr').submit(function(e){
            e.preventDefault();
            $("#enviar").html('<i class="fas fa-paper-plane"></i> Enviando').attr("disabled",true);
            var idx=$('#idx').val();
            $.ajax({
                type: 'post',
                url: "{{url('catgradd')}}",
                data: $('#formcatgr').serialize(),
                async: true,
                success: function (data1) {
                    if(data1.success) {
                        swal.fire({
                            title: (idx=='')?"Agregar":"Editar",
                            text: data1.mensaje,
                            icon: "success"
                        }).then(function() {
                            $("#enviar").html('<i class="fas fa-save"></i> Guardar').attr("disabled",false);
                            $("#cerrar").trigger("click");
                            $table.bootstrapTable('refresh');
                        });
                    } else {
                        $("#enviar").html('<i class="fas fa-save"></i> Guardar').attr("disabled",false);
                        swal.fire({ title: (idx=="")?"Agregar":"Editar", text: data1.mensaje, icon: "error" });
                    }
                },
                error: function() {
                    $("#enviar").html('<i class="fas fa-save"></i> Guardar').attr("disabled",false);
                    swal.fire({ title: "Error", text: "Ocurrio un error durante el almacenamiento de datos", icon: "error" });
                }
            });
        });
    });
</script>
@endsection
