@extends('layouts.admin')

@section('content')
@php
    $permisos=\Session::get('permisos');
    $mesActual = (int)date('m');
    $anioActual = (int)date('Y');
    $meses = [
        1=>'Enero', 2=>'Febrero', 3=>'Marzo', 4=>'Abril', 5=>'Mayo', 6=>'Junio',
        7=>'Julio', 8=>'Agosto', 9=>'Septiembre', 10=>'Octubre', 11=>'Noviembre', 12=>'Diciembre'
    ];
@endphp

<h1 class="mt-4">SellOut</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">SellOut > Configurar > Cuotas de Tienda</li>
</ol>
    <div class="card mb-4">
        <div class="card-header">
                <i class="fas fa-bullseye"></i>
                Cuotas de Tienda por Categoría
                <small class="text-muted ml-2">Unidades meta por mes. La carga masiva por Excel se hará en una pantalla aparte.</small>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="form-group col-md-3">
                    <label for="filtro_mes">Mes</label>
                    <select id="filtro_mes" class="form-control">
                        @foreach($meses as $num => $nombre)
                            <option value="{{ $num }}" @if($num==$mesActual) selected @endif>{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-3">
                    <label for="filtro_anio">Año</label>
                    <select id="filtro_anio" class="form-control">
                        @foreach($anios as $a)
                            <option value="{{ $a }}" @if($a==$anioActual) selected @endif>{{ $a }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-3 d-flex align-items-end">
                    <button class="btn btn-secondary" id="btn_filtrar">
                        <i class="fas fa-filter"></i> Aplicar Filtro
                    </button>
                </div>
            </div>

            <div class="table-responsive" id="TabDat" >
                <div class="toolbar">
                    <div class="col-xs-3">
                        @if(in_array('addSel',$permisos))
                        <button type="button" class="btn btn-wd btn-info btn-magnify" id="agregar">
                            <span class="btn-label">
                                <i class="fas fa-plus"></i>
                            </span>
                            Crear Cuota
                        </button>
                        @endif
                    </div>
                </div>
                <table
                    id="bootstrap-table"
                    data-show-fullscreen="true"
                >
                    <thead>
                        <tr>
                            <th data-field="id" data-visible="false">ID</th>
                            <th data-field="id_tienda" data-visible="false">IDT</th>
                            <th data-field="id_categoria_gr" data-visible="false">IDC</th>
                            <th data-field="mes" data-visible="false">MES</th>
                            <th data-field="anio" data-visible="false">ANIO</th>
                            <th data-field="cod_tienda" data-sortable="true">CÓDIGO</th>
                            <th data-field="tienda" data-sortable="true">TIENDA</th>
                            <th data-field="categoria" data-sortable="true">CATEGORÍA</th>
                            <th data-field="cuota_und" data-sortable="true" class="text-right" data-formatter="numFormatter">CUOTA (UND)</th>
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
                <h1 class="modal-title text-center" id="titulo"> Agregar Cuota</h1>
            </div>
            <form id="formcuota" name="formcuota" method="post" action="#">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="idx" id="idx">
                    <div class="row">
                        <div class="form-group col-md-12">
                            <label for="tienda">Tienda</label>
                            <select name="tienda" id="tienda" required class="form-control" style="width:100%;">
                                <option value="">Seleccione tienda</option>
                                @foreach($tiendas as $t)
                                    <option value="{{ $t->id }}">{{ $t->codigo }} — {{ $t->tienda }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-12">
                            <label for="categoria">Categoría</label>
                            <select name="categoria" id="categoria" required class="form-control">
                                <option value="">Seleccione categoría</option>
                                @foreach($categorias as $c)
                                    <option value="{{ $c->id }}">{{ $c->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-4">
                            <label for="mes">Mes</label>
                            <select name="mes" id="mes" required class="form-control">
                                @foreach($meses as $num => $nombre)
                                    <option value="{{ $num }}">{{ $nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="anio">Año</label>
                            <select name="anio" id="anio" required class="form-control">
                                @foreach($anios as $a)
                                    <option value="{{ $a }}">{{ $a }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="cuota_und">Cuota (Unidades)</label>
                            <input type="number" name="cuota_und" id="cuota_und" class="form-control" min="0" step="1" placeholder="Ej. 150" required>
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

    function numFormatter(value, row, index) {
        return new Intl.NumberFormat('es-VE').format(value);
    }

    function cargarTabla() {
        var mes = $('#filtro_mes').val();
        var anio = $('#filtro_anio').val();
        $table.bootstrapTable('refresh', {
            url: "{{url('listcuota')}}?mes=" + mes + "&anio=" + anio
        });
    }

    $(document).ready(function() {
        $('#SellO').addClass('active');
        $('#SellO').removeClass('collapsed');
        $('#collapsePages').addClass('show');

        // select2 para tienda (con buscador)
        $('#tienda').select2({
            dropdownParent: $('#RegModal'),
            placeholder: 'Buscar tienda por código o nombre',
            allowClear: true,
            width: '100%'
        });

        window.operateEvents = {
            'click .edit': function (e, value, row, index) {
                $('#titulo').html('Editar Cuota');
                $('#idx').val(row.id);
                $('#tienda').val(row.id_tienda).trigger('change');
                $('#categoria').val(row.id_categoria_gr);
                $('#mes').val(row.mes);
                $('#anio').val(row.anio);
                $('#cuota_und').val(row.cuota_und);
                $('#RegModal').modal({backdrop: 'static', keyboard: false});
            },
            'click .remove': function (e, value, row, index) {
                swal.fire({
                    title: 'Seguro de eliminar esta cuota?',
                    html: '<b>' + row.tienda + ' | ' + row.categoria + '</b><br>Cuota: ' + row.cuota_und + ' und',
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
                            url:  "{{url('cuotadel')}}",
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
            url: "{{url('listcuota')}}?mes=" + $('#filtro_mes').val() + "&anio=" + $('#filtro_anio').val(),
            toolbar: ".toolbar",
            search: true,
            pagination: true,
            pageSize: 25,
            clickToSelect: false,
            pageList: [25,50,100,200],
            formatShowingRows: function(pageFrom, pageTo, totalRows){
                return "Registros: " + pageFrom + " al " + pageTo + " de " + totalRows;
            },
            formatRecordsPerPage: function(pageNumber){
                return pageNumber + " filas visibles";
            },
            formatNoMatches: function() {
                return "No hay cuotas cargadas para este periodo. Use 'Crear Cuota'.";
            }
        });

        $(window).resize(function () { $table.bootstrapTable('resetView'); });

        $('#btn_filtrar').click(cargarTabla);
        $('#filtro_mes, #filtro_anio').change(cargarTabla);

        $('#cerrar').click(function(){
            $('#formcuota')[0].reset();
            $('#idx').val('');
            $('#tienda').val(null).trigger('change');
            $('#RegModal').modal('hide');
        });

        $('#agregar').click(function(){
            $('#titulo').html('Agregar Cuota');
            $('#idx').val('');
            $('#tienda').val(null).trigger('change');
            // Defaultear mes y año al filtro actual
            $('#mes').val($('#filtro_mes').val());
            $('#anio').val($('#filtro_anio').val());
            $('#cuota_und').val('');
            $('#RegModal').modal({backdrop: 'static', keyboard: false});
        });

        $('#formcuota').submit(function(e){
            e.preventDefault();
            $("#enviar").html('<i class="fas fa-paper-plane"></i> Enviando').attr("disabled",true);
            var idx=$('#idx').val();
            $.ajax({
                type: 'post',
                url: "{{url('cuotaadd')}}",
                data: $('#formcuota').serialize(),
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
                            // Si la cuota guardada coincide con el filtro activo, refrescamos
                            cargarTabla();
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
