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
    <li class="breadcrumb-item active">SellOut > Configurar > Importar Cuotas</li>
</ol>

<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-file-upload"></i>
        Importar Cuotas de Tienda desde Excel
    </div>
    <div class="card-body">

        <div class="alert alert-light border">
            <strong>Pasos:</strong>
            <ol class="mb-0">
                <li>Descargue la plantilla y compártala con Mercadeo.</li>
                <li>Mercadeo llena las cuotas por (tienda, categoría) y devuelve el archivo.</li>
                <li>Seleccione el mes/año al que corresponden esas cuotas y suba el Excel.</li>
                <li>Revise la vista previa: si hay errores, corríjalos en el archivo antes de confirmar.</li>
                <li>Confirme la importación.</li>
            </ol>
            <hr>
            <div>
                <strong>Categorías esperadas en el Excel (headers exactos):</strong>
                <code>{{ implode(' | ', $categorias) }}</code>
            </div>
        </div>

        <form id="formImport" enctype="multipart/form-data" autocomplete="off">
            @csrf
            <div class="row">
                <div class="form-group col-md-12">
                    <label class="mr-3"><strong>Tipo de cuotas:</strong></label>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="tipo" id="tipoRegular" value="regular" checked>
                        <label class="form-check-label" for="tipoRegular">
                            <strong>Regular</strong> <small class="text-muted">(formato bloqueado con todas las categorías por gerente regional)</small>
                        </label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="tipo" id="tipoPropias" value="propias">
                        <label class="form-check-label" for="tipoPropias">
                            <strong>Tiendas propias</strong> <small class="text-muted">(GLAM/ECLAT, solo cuota OLLE)</small>
                        </label>
                    </div>
                </div>
            </div>
            <hr class="my-2">
            <div class="row">
                <div class="form-group col-md-3">
                    <label for="mes">Mes de las cuotas</label>
                    <select name="mes" id="mes" class="form-control" required>
                        @foreach($meses as $num => $nombre)
                            <option value="{{ $num }}" @if($num==$mesActual) selected @endif>{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-3">
                    <label for="anio">Año de las cuotas</label>
                    <select name="anio" id="anio" class="form-control" required>
                        @foreach($anios as $a)
                            <option value="{{ $a }}" @if($a==$anioActual) selected @endif>{{ $a }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-6">
                    <label for="excel">Archivo Excel (.xlsx, .xls)</label>
                    <input type="file" name="excel" id="excel" accept=".xlsx,.xls" class="form-control-file" required>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <a href="#" id="btnPlantilla" class="btn btn-secondary">
                        <i class="fas fa-download"></i> Descargar plantilla
                    </a>
                    <a href="#" id="btnVerCuotas" class="btn btn-primary">
                        <i class="fas fa-table"></i> Ver cuotas cargadas
                    </a>
                    @if(in_array('addSel',$permisos))
                    <button type="submit" id="btnPrev" class="btn btn-info">
                        <i class="fas fa-eye"></i> Vista previa
                    </button>
                    <button type="button" id="btnConfirmar" class="btn btn-success" disabled>
                        <i class="fas fa-check"></i> Confirmar importación
                    </button>
                    @endif
                </div>
            </div>
        </form>
    </div>
</div>

<div id="resultadoArea"></div>

@endsection

@section('script')
<script type="text/javascript">

    var importToken = null;

    function renderResumen(an) {
        var s = an.resumen || {};
        var html = '<div class="card mb-4"><div class="card-header bg-light"><i class="fas fa-clipboard-list"></i> Resumen del análisis</div><div class="card-body">';
        html += '<div class="row text-center">';
        html += '<div class="col"><div class="border rounded p-2"><h4 class="mb-0">' + (s.hojas_procesadas || 0) + '</h4><small>Hojas procesadas</small></div></div>';
        html += '<div class="col"><div class="border rounded p-2 border-secondary"><h4 class="mb-0 text-secondary">' + (s.hojas_omitidas || 0) + '</h4><small>Hojas omitidas</small></div></div>';
        html += '<div class="col"><div class="border rounded p-2"><h4 class="mb-0">' + (s.filas_leidas || 0) + '</h4><small>Filas leídas</small></div></div>';
        html += '<div class="col"><div class="border rounded p-2 border-success"><h4 class="mb-0 text-success">' + (s.tiendas_ok || 0) + '</h4><small>Tiendas OK</small></div></div>';
        html += '<div class="col"><div class="border rounded p-2 border-info"><h4 class="mb-0 text-info">' + (s.cuotas_nuevas || 0) + '</h4><small>Cuotas nuevas</small></div></div>';
        html += '<div class="col"><div class="border rounded p-2 border-warning"><h4 class="mb-0 text-warning">' + (s.cuotas_a_sobrescribir || 0) + '</h4><small>A sobrescribir</small></div></div>';
        html += '</div>';

        if (s.categorias_detectadas && s.categorias_detectadas.length) {
            html += '<div class="mt-3"><strong>Categorías detectadas:</strong> ' + s.categorias_detectadas.join(', ') + '</div>';
        }
        html += '</div></div>';
        return html;
    }

    function renderHojasProcesadas(arr) {
        if (!arr || !arr.length) return '';
        var html = '<div class="card mb-3"><div class="card-header bg-light"><i class="fas fa-file-alt"></i> Hojas procesadas</div><div class="card-body p-0">';
        html += '<table class="table table-sm mb-0"><thead><tr><th>Hoja</th><th class="text-right">Tiendas</th><th>Categorías detectadas</th></tr></thead><tbody>';
        arr.forEach(function(h) {
            html += '<tr><td><strong>' + h.hoja + '</strong></td><td class="text-right">' + h.tiendas + '</td><td><small>' + (h.categorias || []).join(', ') + '</small></td></tr>';
        });
        html += '</tbody></table></div></div>';
        return html;
    }

    function renderHojasOmitidas(arr) {
        if (!arr || !arr.length) return '';
        var html = '<div class="card mb-3 border-secondary"><div class="card-header bg-secondary text-white"><i class="fas fa-info-circle"></i> Hojas omitidas (' + arr.length + ')</div><div class="card-body">';
        html += '<p class="mb-2 small">Estas hojas del archivo no se procesaron por no tener el formato esperado. La gerente las actualizará al mismo formato que la hoja modelo y se procesarán al volver a subir.</p>';
        html += '<table class="table table-sm table-bordered"><thead><tr><th>Hoja</th><th>Motivo</th></tr></thead><tbody>';
        arr.forEach(function(h) {
            html += '<tr><td><strong>' + h.hoja + '</strong></td><td>' + h.motivo + '</td></tr>';
        });
        html += '</tbody></table></div></div>';
        return html;
    }

    function renderErroresTiendas(errs) {
        if (!errs || !errs.length) return '';
        var html = '<div class="card mb-3 border-danger"><div class="card-header bg-danger text-white"><i class="fas fa-exclamation-triangle"></i> Tiendas no encontradas en BD (' + errs.length + ')</div><div class="card-body">';
        html += '<p class="mb-2">Las siguientes tiendas están en el Excel pero no existen en el sistema. Créelas en <a href="{{url('tiendas')}}" target="_blank">SellOut > Configurar > Tiendas</a> y vuelva a intentar.</p>';
        html += '<table class="table table-sm table-bordered"><thead><tr><th>Hoja</th><th>Fila</th><th>Código</th><th>Tienda</th></tr></thead><tbody>';
        errs.forEach(function(e) {
            html += '<tr><td>' + (e.hoja || '-') + '</td><td>' + e.fila + '</td><td>' + e.codigo + '</td><td>' + e.tienda + '</td></tr>';
        });
        html += '</tbody></table></div></div>';
        return html;
    }

    function renderErroresCategorias(errs) {
        if (!errs || !errs.length) return '';
        var html = '<div class="card mb-3 border-danger"><div class="card-header bg-danger text-white"><i class="fas fa-exclamation-triangle"></i> Headers de categoría no reconocidos (' + errs.length + ')</div><div class="card-body">';
        html += '<p class="mb-2">Los siguientes headers están en el Excel pero no coinciden con ninguna categoría en BD. Use exactamente los nombres listados arriba.</p>';
        html += '<ul class="mb-0">';
        errs.forEach(function(e) { html += '<li><code>' + e + '</code></li>'; });
        html += '</ul></div></div>';
        return html;
    }

    function renderErroresGerentes(errs) {
        if (!errs || !errs.length) return '';
        var html = '<div class="card mb-3 border-danger"><div class="card-header bg-danger text-white"><i class="fas fa-exclamation-triangle"></i> Gerentes Regionales que no coinciden (' + errs.length + ')</div><div class="card-body">';
        html += '<p class="mb-2">En estas tiendas el gerente del Excel no coincide con el asignado en BD. <strong>Para asignar el gerente regional vaya a:</strong> <a href="{{url('tiendas')}}" target="_blank">SellOut &gt; Configurar &gt; Tiendas</a>, busque la tienda, dele <em>Editar</em> y seleccione el <strong>Coordinador Regional</strong> correcto. También puede corregir el nombre en el Excel.</p>';
        html += '<table class="table table-sm table-bordered"><thead><tr><th>Hoja</th><th>Fila</th><th>Código</th><th>Tienda</th><th>Gerente (Excel)</th><th>Gerente (BD)</th></tr></thead><tbody>';
        errs.forEach(function(e) {
            html += '<tr><td>' + (e.hoja || '-') + '</td><td>' + e.fila + '</td><td>' + e.codigo + '</td><td>' + e.tienda + '</td><td>' + e.gerente_xls + '</td><td>' + e.gerente_bd + '</td></tr>';
        });
        html += '</tbody></table></div></div>';
        return html;
    }

    // Botón descargar plantilla: usa el mes/año/tipo seleccionados del formulario
    $('#btnPlantilla').click(function(e) {
        e.preventDefault();
        var mes = $('#mes').val();
        var anio = $('#anio').val();
        var tipo = $('input[name="tipo"]:checked').val() || 'regular';
        window.location.href = "{{url('cuotas-plantilla')}}?mes=" + mes + "&anio=" + anio + "&tipo=" + tipo;
    });

    // Cambiar texto del botón "Descargar plantilla" según el tipo seleccionado
    $('input[name="tipo"]').change(function() {
        var tipo = $(this).val();
        if (tipo === 'propias') {
            $('#btnPlantilla').html('<i class="fas fa-download"></i> Descargar plantilla Tiendas Propias');
        } else {
            $('#btnPlantilla').html('<i class="fas fa-download"></i> Descargar plantilla');
        }
    });

    // Botón ver cuotas cargadas: abre el reporte con el mes/año seleccionados
    $('#btnVerCuotas').click(function(e) {
        e.preventDefault();
        var mes = $('#mes').val();
        var anio = $('#anio').val();
        window.location.href = "{{url('cuotas-reporte')}}?mes=" + mes + "&anio=" + anio;
    });

    $('#formImport').submit(function(e) {
        e.preventDefault();
        importToken = null;
        $('#btnConfirmar').prop('disabled', true);
        $('#btnPrev').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Procesando...');
        $('#resultadoArea').html('');

        var fd = new FormData(this);

        $.ajax({
            url: "{{ url('cuotas-previsualizar') }}",
            type: 'post',
            data: fd,
            processData: false,
            contentType: false,
            success: function(resp) {
                $('#btnPrev').prop('disabled', false).html('<i class="fas fa-eye"></i> Vista previa');

                if (!resp.success && !resp.analisis) {
                    swal.fire({ title: 'Error', text: resp.mensaje || 'Error desconocido', icon: 'error' });
                    return;
                }

                var an = resp.analisis;
                var html = renderResumen(an);
                html += renderHojasProcesadas(an.hojas_procesadas);
                html += renderHojasOmitidas(an.hojas_omitidas);
                html += renderErroresTiendas(an.errores_tiendas);
                html += renderErroresCategorias(an.errores_categorias);
                html += renderErroresGerentes(an.errores_gerentes);

                if (an.ok) {
                    html += '<div class="alert alert-success"><i class="fas fa-check-circle"></i> El archivo está listo para importar. Revise el resumen y haga clic en <strong>Confirmar importación</strong>.</div>';
                    importToken = an.token;
                    $('#btnConfirmar').prop('disabled', false);
                } else {
                    html += '<div class="alert alert-danger"><i class="fas fa-ban"></i> Hay errores que deben resolverse. La importación NO se ejecutará hasta corregirlos.</div>';
                }

                $('#resultadoArea').html(html);
                window.scrollTo({ top: $('#resultadoArea').offset().top - 80, behavior: 'smooth' });
            },
            error: function(xhr) {
                $('#btnPrev').prop('disabled', false).html('<i class="fas fa-eye"></i> Vista previa');
                var msg = 'Error al procesar el archivo';
                if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
                swal.fire({ title: 'Error', text: msg, icon: 'error' });
            }
        });
    });

    $('#btnConfirmar').click(function() {
        if (!importToken) {
            swal.fire({
                title: 'Vista previa requerida',
                text: 'Primero suba el archivo y haga clic en "Vista previa" para validar antes de confirmar.',
                icon: 'info'
            });
            return;
        }

        swal.fire({
            title: 'Confirmar importación?',
            text: 'Esto sobrescribirá las cuotas existentes para el periodo seleccionado.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, importar',
            cancelButtonText: 'Cancelar',
            confirmButtonClass: 'btn btn-success',
            cancelButtonClass: 'btn btn-danger',
            buttonsStyling: false
        }).then(function(result) {
            if (!result.value) return;

            $('#btnConfirmar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Importando...');
            $.post("{{ url('cuotas-confirmar') }}", {
                _token: $('input[name=_token]').val(),
                token: importToken
            }, function(resp) {
                if (resp.success) {
                    swal.fire({
                        title: '¡Importación exitosa!',
                        html: '<p>Cuotas nuevas: <strong>' + resp.insertados + '</strong></p><p>Cuotas actualizadas: <strong>' + resp.actualizados + '</strong></p>',
                        icon: 'success'
                    }).then(function() {
                        $('#resultadoArea').html('');
                        $('#formImport')[0].reset();
                        $('#btnConfirmar').prop('disabled', true).html('<i class="fas fa-check"></i> Confirmar importación');
                        importToken = null;
                    });
                } else {
                    $('#btnConfirmar').prop('disabled', false).html('<i class="fas fa-check"></i> Confirmar importación');
                    swal.fire({ title: 'Error', text: resp.mensaje, icon: 'error' });
                }
            }).fail(function() {
                $('#btnConfirmar').prop('disabled', false).html('<i class="fas fa-check"></i> Confirmar importación');
                swal.fire({ title: 'Error', text: 'Error de comunicación', icon: 'error' });
            });
        });
    });

    $(document).ready(function() {
        $('#SellO').addClass('active');
        $('#SellO').removeClass('collapsed');
        $('#collapsePages').addClass('show');

        // Asegurar estado inicial deshabilitado (por si el atributo HTML no se respeta)
        $('#btnConfirmar').prop('disabled', true);

        // Si el usuario cambia mes/año/archivo después de la vista previa,
        // invalidamos el token porque ya no corresponde al análisis previo.
        $('#mes, #anio, #excel').change(function() {
            if (importToken) {
                importToken = null;
                $('#btnConfirmar').prop('disabled', true);
                $('#resultadoArea').html('<div class="alert alert-warning"><i class="fas fa-info-circle"></i> Cambió algún parámetro. Haga una nueva vista previa antes de confirmar.</div>');
            }
        });
    });
</script>
@endsection
