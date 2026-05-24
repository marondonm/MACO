@extends('layouts.admin')

@section('content')
@php
    $permisos=\Session::get('permisos');
@endphp

<h1 class="mt-4">SellOut</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">SellOut > Configurar > Incentivos por Marca</li>
</ol>
    <div class="card mb-4">
        <div class="card-header">
                <i class="fas fa-gift"></i>
                Incentivos por Marca y Segmento
                <small class="text-muted ml-2">Valor $/unidad que se paga cuando la tienda cumple la cuota de la marca</small>
        </div>
        <div class="card-body">
            @if($marcas->isEmpty())
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    No hay marcas con segmentos configurados. Primero cree segmentos en
                    <a href="{{ url('segmentos') }}"><strong>SellOut &gt; Configurar &gt; Segmentos</strong></a>
                    y luego regrese aquí para asignarles incentivos.
                </div>
            @endif
            <div class="table-responsive" id="TabDat" >
                <div class="toolbar">
                    <div class="col-xs-3">
                        @if(in_array('addSel',$permisos))
                        <button type="button" class="btn btn-wd btn-info btn-magnify" id="agregar" @if($marcas->isEmpty()) disabled @endif>
                            <span class="btn-label">
                                <i class="fas fa-plus"></i>
                            </span>
                            Crear Incentivo
                        </button>
                        @endif
                    </div>
                </div>
                <table
                    id="bootstrap-table"
                    data-show-fullscreen="true"
                    data-url="{{ url('listincentivo')}}"
                >
                    <thead>
                        <tr>
                            <th data-field="id" data-visible="false">ID</th>
                            <th data-field="id_marca" data-visible="false">IDM</th>
                            <th data-field="id_segmento" data-visible="false">IDS</th>
                            <th data-field="marca" data-sortable="true">MARCA</th>
                            <th data-field="segmento" data-sortable="true">SEGMENTO</th>
                            <th data-field="fecha_desde" data-sortable="true">DESDE</th>
                            <th data-field="fecha_hasta" data-sortable="true">HASTA</th>
                            <th data-field="valor_und" data-sortable="true" class="text-right" data-formatter="moneyFormatter">$ / UND</th>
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
                <h1 class="modal-title text-center" id="titulo"> Agregar Incentivo</h1>
            </div>
            <form id="formincentivo" name="formincentivo" method="post" action="#">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="idx" id="idx">
                    <div class="row">
                        <div class="form-group col-md-12">
                            <label for="marca">Marca</label>
                            <select name="marca" id="marca" required class="form-control">
                                <option value="">Seleccione marca</option>
                                @foreach($marcas as $m)
                                    <option value="{{ $m->id }}">{{ $m->marca }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-12">
                            <label for="segmento">Segmento</label>
                            <select name="segmento" id="segmento" required class="form-control" disabled>
                                <option value="">Primero seleccione una marca</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-8">
                            <label for="valor_und">Valor $ por unidad</label>
                            <input type="number" name="valor_und" id="valor_und" class="form-control" step="0.01" min="0" placeholder="Ej. 3.00" required>
                        </div>
                        <div class="form-group col-md-4">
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
        return value == 1
            ? '<span class="badge badge-success">Sí</span>'
            : '<span class="badge badge-secondary">No</span>';
    }

    function moneyFormatter(value, row, index) {
        return '$ ' + parseFloat(value).toFixed(2);
    }

    // Carga segmentos del marca seleccionada y opcionalmente selecciona uno
    function cargarSegmentos(idMarca, segmentoPreseleccionado) {
        var $seg = $('#segmento');
        $seg.html('<option value="">Cargando...</option>').prop('disabled', true);

        if (!idMarca) {
            $seg.html('<option value="">Primero seleccione una marca</option>');
            return;
        }

        $.get("{{url('segmentospormarca')}}", { id_marca: idMarca }, function(data) {
            $seg.empty().append('<option value="">Seleccione segmento</option>');
            if (data.length === 0) {
                $seg.append('<option value="" disabled>Esta marca no tiene segmentos activos</option>');
            } else {
                $.each(data, function(i, s) {
                    var label = s.nombre;
                    if (s.fecha_desde || s.fecha_hasta) {
                        label += ' (' + (s.fecha_desde || '...') + ' a ' + (s.fecha_hasta || '...') + ')';
                    }
                    $seg.append('<option value="' + s.id + '">' + label + '</option>');
                });
                if (segmentoPreseleccionado) {
                    $seg.val(segmentoPreseleccionado);
                }
            }
            $seg.prop('disabled', false);
        });
    }

    $(document).ready(function() {
        $('#SellO').addClass('active');
        $('#SellO').removeClass('collapsed');
        $('#collapsePages').addClass('show');

        $('#marca').change(function() {
            cargarSegmentos($(this).val(), null);
        });

        window.operateEvents = {
            'click .edit': function (e, value, row, index) {
                $('#titulo').html('Editar Incentivo');
                $('#idx').val(row.id);
                $('#marca').val(row.id_marca);
                $('#valor_und').val(row.valor_und);
                $('#activo').prop('checked', row.activo == 1);
                cargarSegmentos(row.id_marca, row.id_segmento);
                $('#RegModal').modal({backdrop: 'static', keyboard: false});
            },
            'click .remove': function (e, value, row, index) {
                swal.fire({
                    title: 'Seguro de eliminar este incentivo?',
                    html: '<b>' + row.marca + ' | ' + row.segmento + '</b><br>$ ' + parseFloat(row.valor_und).toFixed(2) + ' / und',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Si, eliminalo!',
                    cancelButtonText: 'No, mantenlo',
                    confirmButtonClass: "btn btn-success",
                    cancelButtonClass: "btn btn-danger",
                    buttonsStyling: false
                }).then(function(result) {
                    if(result.value){
                        var csrf_token=$("input[name=_token]").val();
                        $.ajax({
                            data: {"_token": csrf_token, "id": row.id},
                            url:  "{{url('incentivodel')}}",
                            type: 'post',
                            async: true,
                            success: function (response) {
                                if (response.success) {
                                    $table.bootstrapTable('remove', { field: 'id', values: [row.id] });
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
            $('#formincentivo')[0].reset();
            $('#idx').val('');
            $('#segmento').html('<option value="">Primero seleccione una marca</option>').prop('disabled', true);
            $('#activo').prop('checked', true);
            $('#RegModal').modal('hide');
        });

        $('#agregar').click(function(){
            $('#titulo').html('Agregar Incentivo');
            $('#idx').val('');
            $('#segmento').html('<option value="">Primero seleccione una marca</option>').prop('disabled', true);
            $('#activo').prop('checked', true);
            $('#RegModal').modal({backdrop: 'static', keyboard: false});
        });

        $('#formincentivo').submit(function(e){
            e.preventDefault();
            $("#enviar").html('<i class="fas fa-paper-plane"></i> Enviando').attr("disabled",true);
            var idx=$('#idx').val();
            $.ajax({
                type: 'post',
                url: "{{url('incentivoadd')}}",
                data: $('#formincentivo').serialize(),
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
