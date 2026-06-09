@extends('layouts.admin')

@section('content')

<h1 class="mt-4">SellOut</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">SellOut > Configurar > Cadenas</li>
</ol>

<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-link"></i> Cadenas
    </div>
    <div class="card-body">
        <div class="table-responsive" id="TabDat">
            <div class="toolbar">
                <div class="col-xs-3">
                    <button type="button" class="btn btn-wd btn-info btn-magnify" id="agregar">
                        <span class="btn-label"><i class="fas fa-plus"></i></span>
                        Crear Cadena
                    </button>
                </div>
            </div>
            <table
                id="bootstrap-table"
                data-show-fullscreen="true"
                data-url="{{ url('listcadena') }}"
            >
                <thead>
                    <tr>
                        <th data-field="id" data-visible="false">ID</th>
                        <th data-field="cadena" data-sortable="true">CADENA</th>
                        <th data-field="num_tiendas" data-sortable="true" data-align="center">N° TIENDAS</th>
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
                <h1 class="modal-title text-center" id="titulo">Agregar Cadena</h1>
            </div>
            <form id="formcadena" name="formcadena" method="post" action="#">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="form-group col-md-12">
                            <label for="cadenax">Nombre de la cadena</label>
                            <input type="text" name="cadenax" id="cadenax" class="form-control" maxlength="100" placeholder="Ej: GLAM ECLAT" required style="text-transform: uppercase;">
                            <input type="hidden" name="idx" id="idx">
                            <small class="text-muted">El nombre se guarda en mayúsculas. No puede repetirse.</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" id="enviar" class="btn btn-success"><i class="fas fa-save"></i> Guardar</button>
                    <button type="button" class="btn btn-danger btn-fill btn-wd btn-finish pull-right" id="cerrar"><i class="fas fa-times"></i> Cerrar</button>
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
                '<a rel="tooltip" title="Editar" class="btn btn-simple btn-warning btn-icon table-action edit" href="javascript:void(0)"><i class="fa fa-edit"></i></a> ',
                '<a rel="tooltip" title="Eliminar" class="btn btn-simple btn-danger btn-icon table-action remove" href="javascript:void(0)"><i class="fas fa-trash"></i></a>',
            '</div>',
        ].join('');
    }

    $(document).ready(function() {
        $('#SellO').addClass('active').removeClass('collapsed');
        $('#collapsePages').addClass('show');

        window.operateEvents = {
            'click .edit': function(e, value, row, index) {
                $('#titulo').html('Editar Cadena');
                $('#idx').val(row.id);
                $('#cadenax').val(row.cadena);
                $('#RegModal').modal({backdrop: 'static', keyboard: false});
            },
            'click .remove': function(e, value, row, index) {
                if (row.num_tiendas > 0) {
                    swal.fire({
                        title: 'No se puede eliminar',
                        html: 'La cadena <b>' + row.cadena + '</b> tiene <b>' + row.num_tiendas + '</b> tienda(s) asociada(s).<br>Reasigne las tiendas a otra cadena primero.',
                        icon: 'warning',
                        confirmButtonClass: 'btn btn-info btn-fill',
                        buttonsStyling: false,
                    });
                    return;
                }
                swal.fire({
                    title: '¿Eliminar esta cadena?',
                    html: '<b>' + row.cadena + '</b><br>Esta acción no se puede reversar',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'No, mantener',
                    confirmButtonClass: 'btn btn-success',
                    cancelButtonClass: 'btn btn-danger',
                    buttonsStyling: false,
                }).then(function(result) {
                    if (result.value) {
                        $.ajax({
                            data: {_token: $('input[name=_token]').val(), id: row.id},
                            url: "{{ url('cadenadel') }}",
                            type: 'post',
                            success: function(response) {
                                if (response.success) {
                                    $table.bootstrapTable('refresh');
                                    swal.fire({title: 'Eliminado', text: response.mensaje, icon: 'success', confirmButtonClass: 'btn btn-success btn-fill', buttonsStyling: false});
                                } else {
                                    swal.fire({title: 'Error', text: response.mensaje, icon: 'error'});
                                }
                            },
                            error: function() {
                                swal.fire({title: 'Error', text: 'Ocurrió un error', icon: 'error'});
                            }
                        });
                    }
                });
            }
        };

        $table.bootstrapTable({
            toolbar: '.toolbar',
            search: true,
            pagination: true,
            pageSize: 10,
            clickToSelect: false,
            pageList: [10, 25, 50],
            formatShowingRows: function(pageFrom, pageTo, totalRows) {
                return 'Registros: ' + pageFrom + ' al ' + pageTo + ' de ' + totalRows + ' en';
            },
            formatRecordsPerPage: function(pageNumber) {
                return pageNumber + ' filas visibles';
            }
        });

        $(window).resize(function() { $table.bootstrapTable('resetView'); });

        $('#cerrar').click(function() {
            $('#formcadena')[0].reset();
            $('#idx').val('');
            $('#RegModal').modal('hide');
        });

        $('#agregar').click(function() {
            $('#titulo').html('Agregar Cadena');
            $('#idx').val('');
            $('#cadenax').val('');
            $('#RegModal').modal({backdrop: 'static', keyboard: false});
        });

        $('#formcadena').submit(function(e) {
            e.preventDefault();
            var idx = $('#idx').val();
            $('#enviar').attr('disabled', true).html('<i class="fas fa-paper-plane"></i> Enviando');
            $.ajax({
                type: 'post',
                url: "{{ url('cadenaadd') }}",
                data: $('#formcadena').serialize(),
                success: function(data1) {
                    $('#enviar').attr('disabled', false).html('<i class="fas fa-save"></i> Guardar');
                    if (data1.success) {
                        swal.fire({
                            title: idx === '' ? 'Agregar' : 'Editar',
                            text: data1.mensaje,
                            icon: 'success',
                        }).then(function() {
                            $('#cerrar').trigger('click');
                            $table.bootstrapTable('refresh');
                        });
                    } else {
                        swal.fire({title: 'Error', text: data1.mensaje, icon: 'error'});
                    }
                },
                error: function() {
                    $('#enviar').attr('disabled', false).html('<i class="fas fa-save"></i> Guardar');
                    swal.fire({title: 'Error', text: 'Ocurrió un error durante el almacenamiento', icon: 'error'});
                }
            });
        });
    });
</script>
@endsection
