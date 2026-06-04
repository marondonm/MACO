@extends('layouts.admin')

@section('content')
@php $permisos=\Session::get('permisos'); @endphp

<h1 class="mt-4">SellOut</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">SellOut > Validar Carga (PDF vs Excel)</li>
</ol>

<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-check-double"></i>
        Validador de Carga del SellOut
        <small class="text-muted ml-2">Compara los reportes que envía la tienda con el Excel SellOut de la consultora.</small>
    </div>
    <div class="card-body">
        <div class="alert alert-light border small">
            <strong>Pasos:</strong>
            <ol class="mb-0">
                <li>Suba uno o varios archivos de <b>la tienda</b> (PDF o Excel — puede ser por departamento/marca).</li>
                <li>Suba el <b>Excel SellOut</b> que prepara la consultora.</li>
                <li>Click en <b>Validar</b>. El sistema compara producto por producto.</li>
                <li>Si hay diferencias, revise la sección correspondiente.</li>
            </ol>
        </div>

        <form id="formValidar" enctype="multipart/form-data" autocomplete="off">
            @csrf
            <div class="row">
                <div class="form-group col-md-6">
                    <label for="tienda"><strong>Archivos de la tienda (PDF / Excel / Imagen)</strong></label>
                    <input type="file" name="tienda[]" id="tienda" multiple accept=".pdf,.xlsx,.xls,.jpg,.jpeg,.png" class="form-control-file" required>
                    <small class="text-muted">Puede subir varios a la vez (PDF, Excel, JPG, PNG). El sistema usa OCR automáticamente con imágenes y PDFs escaneados.</small>
                </div>
                <div class="form-group col-md-6">
                    <label for="excel"><strong>Excels SellOut de las consultoras</strong></label>
                    <input type="file" name="excel[]" id="excel" multiple accept=".xlsx,.xls" class="form-control-file" required>
                    <small class="text-muted">Suba TODOS los Excels de las consultoras de esa tienda. El sistema los suma y compara contra el total del PDF.</small>
                </div>
            </div>
            <button type="submit" id="btnValidar" class="btn btn-success">
                <i class="fas fa-check-double"></i> Validar
            </button>
        </form>
    </div>
</div>

<div id="resultadoArea"></div>

@endsection

@section('script')
<script type="text/javascript">

    function fmtNum(n) { return Number(n || 0).toLocaleString('es-VE'); }

    function renderResumen(r) {
        var html = '<div class="card mb-3"><div class="card-header bg-light"><i class="fas fa-chart-bar"></i> Resumen</div><div class="card-body">';
        html += '<div class="row text-center">';
        html += '<div class="col"><div class="border rounded p-2"><h4 class="mb-0">' + fmtNum(r.unidades_tienda) + '</h4><small>Unidades TIENDA</small></div></div>';
        html += '<div class="col"><div class="border rounded p-2"><h4 class="mb-0">' + fmtNum(r.unidades_consultora) + '</h4><small>Unidades CONSULTORA</small></div></div>';
        var clsDif = r.coinciden_totales ? 'border-success text-success' : 'border-danger text-danger';
        var iconDif = r.coinciden_totales ? '✓' : '✗';
        html += '<div class="col"><div class="border rounded p-2 ' + clsDif + '"><h4 class="mb-0">' + iconDif + ' ' + (r.diferencia > 0 ? '+' : '') + fmtNum(r.diferencia) + '</h4><small>Diferencia</small></div></div>';
        html += '<div class="col"><div class="border rounded p-2 border-success"><h4 class="mb-0 text-success">' + r.coincidencias + '</h4><small>Coinciden ✓</small></div></div>';
        html += '<div class="col"><div class="border rounded p-2 border-warning"><h4 class="mb-0 text-warning">' + r.discrepancias + '</h4><small>Discrepan ⚠</small></div></div>';
        html += '<div class="col"><div class="border rounded p-2 border-orange"><h4 class="mb-0" style="color:#f39c12">' + (r.matches_probables || 0) + '</h4><small>Match probable</small></div></div>';
        html += '<div class="col"><div class="border rounded p-2 border-info"><h4 class="mb-0 text-info">' + r.solo_tienda + '</h4><small>Solo tienda</small></div></div>';
        html += '<div class="col"><div class="border rounded p-2 border-info"><h4 class="mb-0 text-info">' + r.solo_consultora + '</h4><small>Solo consultora</small></div></div>';
        html += '</div></div></div>';
        return html;
    }

    function codigoYaEstaEnBD(bd, cod) {
        if (!bd || !cod) return true;
        if (cod === bd.cod_barra) return true;
        return (bd.codigos_alt || []).includes(cod);
    }

    function botonesAsociar(bd, codTienda, codConsultora) {
        if (!bd) return '';
        var html = '<div class="mt-1 small">';
        if (codTienda && !codigoYaEstaEnBD(bd, codTienda)) {
            html += '<button class="btn btn-xs btn-outline-warning btn-asociar mr-1 mb-1" data-id="' + bd.id + '" data-cod="' + codTienda + '">📌 Asociar ' + codTienda + ' (tienda)</button>';
        }
        if (codConsultora && codConsultora !== codTienda && !codigoYaEstaEnBD(bd, codConsultora)) {
            html += '<button class="btn btn-xs btn-outline-warning btn-asociar mb-1" data-id="' + bd.id + '" data-cod="' + codConsultora + '">📌 Asociar ' + codConsultora + ' (consultora)</button>';
        }
        html += '</div>';
        return html;
    }

    function renderMatchesProbables(items) {
        if (!items.length) return '';
        var html = '<div class="card mb-3" style="border-color:#f39c12"><div class="card-header text-white" style="background-color:#f39c12">';
        html += '<strong>🔍 Matches probables (' + items.length + ')</strong> <small>códigos distintos pero el nombre coincide — revisar y asociar si es el mismo producto</small></div>';
        html += '<div class="card-body p-0">';
        html += '<table class="table table-sm table-bordered mb-0" style="font-size:0.85em;">';
        html += '<thead class="thead-dark"><tr>';
        html += '<th colspan="3" class="text-center">📄 PDF TIENDA</th>';
        html += '<th colspan="3" class="text-center">📊 EXCEL CONSULTORA</th>';
        html += '<th rowspan="2" class="text-center" style="vertical-align:middle;">Diff</th>';
        html += '<th rowspan="2" class="text-center" style="vertical-align:middle;">Similitud</th>';
        html += '<th rowspan="2" class="text-center" style="vertical-align:middle;">Producto en BD + Acciones</th>';
        html += '</tr><tr>';
        html += '<th>Código</th><th>Producto</th><th>Und</th>';
        html += '<th>Código</th><th>Producto</th><th>Und</th>';
        html += '</tr></thead><tbody>';
        items.forEach(function(it) {
            var t = it.tienda, c = it.consultora, bd = it.producto_bd;
            var diff = c.cantidad - t.cantidad;
            var dcls = diff === 0 ? 'text-success' : (diff > 0 ? 'text-success' : 'text-danger');
            var bdHtml = bd ? ('<small><code>' + bd.cod_barra + '</code><br>' + bd.producto + ' <span class="badge badge-info">' + bd.similitud + '%</span></small>' + botonesAsociar(bd, t.cod_barra, c.cod_barra)) : '<em class="text-muted">No encontrado</em>';
            html += '<tr>';
            html += '<td><code>' + t.cod_barra + '</code></td><td>' + t.descripcion + '</td><td class="text-right">' + t.cantidad + '</td>';
            html += '<td><code>' + c.cod_barra + '</code></td><td>' + c.descripcion + '</td><td class="text-right">' + c.cantidad + '</td>';
            html += '<td class="text-right ' + dcls + '"><strong>' + (diff > 0 ? '+' : '') + diff + '</strong></td>';
            html += '<td class="text-center"><span class="badge badge-warning">' + it.similitud + '%</span></td>';
            html += '<td>' + bdHtml + '</td>';
            html += '</tr>';
        });
        html += '</tbody></table></div></div>';
        return html;
    }

    function renderConsultoras(consultora) {
        // Agrupar por (cod_consultor, ci) tomando el primer meta de cada uno
        var byKey = {};
        consultora.forEach(function(a) {
            if (!a.meta || !a.meta.cod_consultor) return;
            var k = a.meta.cod_consultor + '|' + a.meta.ci;
            if (!byKey[k]) {
                byKey[k] = { meta: a.meta, archivos: 0, unidades: 0 };
            }
            byKey[k].archivos++;
            byKey[k].unidades += Number(a.unidades || 0);
        });
        var keys = Object.keys(byKey);
        if (!keys.length) return '';

        var html = '<div class="card mb-3 border-info"><div class="card-header bg-info text-white"><strong><i class="fas fa-users"></i> Consultoras detectadas (' + keys.length + ')</strong></div>';
        html += '<div class="card-body p-0"><table class="table table-sm table-bordered mb-0"><thead class="thead-dark"><tr>';
        html += '<th>Cód. Tienda</th><th>Tienda</th><th>Periodo</th><th>Cód. Consultor</th><th>Consultor</th><th>Cédula</th><th class="text-right">Archivos</th><th class="text-right">Unidades</th>';
        html += '</tr></thead><tbody>';
        keys.forEach(function(k) {
            var d = byKey[k];
            var m = d.meta;
            html += '<tr>';
            html += '<td>' + (m.cod_tienda || '-') + '</td>';
            html += '<td>' + (m.nom_tienda || '-') + '</td>';
            html += '<td>' + (m.fecha_reporte || '-') + '</td>';
            html += '<td>' + (m.cod_consultor || '-') + '</td>';
            html += '<td>' + (m.nom_consultor || '-') + '</td>';
            html += '<td>' + (m.ci || '-') + '</td>';
            html += '<td class="text-right">' + d.archivos + '</td>';
            html += '<td class="text-right">' + fmtNum(d.unidades) + '</td>';
            html += '</tr>';
        });
        html += '</tbody></table></div></div>';
        return html;
    }

    function renderArchivos(tienda, consultora) {
        var html = '<div class="card mb-3"><div class="card-header bg-light"><i class="fas fa-file-alt"></i> Archivos procesados</div><div class="card-body p-0">';
        html += '<table class="table table-sm mb-0"><thead><tr><th>Lado</th><th>Archivo</th><th>Formato detectado</th><th class="text-right">Productos</th><th class="text-right">Unidades</th></tr></thead><tbody>';
        tienda.forEach(function(a) {
            html += '<tr><td><span class="badge badge-dark">TIENDA</span></td><td>' + a.nombre + '</td><td><code>' + a.formato + '</code></td><td class="text-right">' + a.cant + '</td><td class="text-right">' + fmtNum(a.unidades) + '</td></tr>';
        });
        consultora.forEach(function(a) {
            var clsFmt = a.formato === 'DESCONOCIDO' ? 'text-danger' : '';
            html += '<tr><td><span class="badge badge-info">CONSULTORA</span></td><td>' + a.nombre + '</td><td><code class="' + clsFmt + '">' + a.formato + '</code></td><td class="text-right">' + a.cant + '</td><td class="text-right">' + fmtNum(a.unidades) + '</td></tr>';
        });
        html += '</tbody></table></div></div>';
        return html;
    }

    function renderTabla(titulo, items, color, columnas, formatRow) {
        if (!items.length) return '';
        var html = '<div class="card mb-3 border-' + color + '"><div class="card-header bg-' + color + ' text-white"><strong>' + titulo + ' (' + items.length + ')</strong></div><div class="card-body p-0">';
        html += '<table class="table table-sm table-bordered table-hover mb-0"><thead class="thead-dark"><tr>';
        columnas.forEach(function(c) { html += '<th>' + c + '</th>'; });
        html += '</tr></thead><tbody>';
        items.forEach(function(it) { html += '<tr>' + formatRow(it) + '</tr>'; });
        html += '</tbody></table></div></div>';
        return html;
    }

    function renderDiscrepancias(items) {
        return renderTabla(
            '⚠️ Discrepancias en cantidad', items, 'warning',
            ['Código', 'Producto', 'Tienda', 'Consultora', 'Diferencia'],
            function(it) {
                var dcls = it.diff > 0 ? 'text-success' : 'text-danger';
                return '<td>' + it.cod_barra + '</td>' +
                       '<td>' + it.descripcion + '</td>' +
                       '<td class="text-right">' + it.tienda + '</td>' +
                       '<td class="text-right">' + it.consultora + '</td>' +
                       '<td class="text-right ' + dcls + '"><strong>' + (it.diff > 0 ? '+' : '') + it.diff + '</strong></td>';
            }
        );
    }

    function renderSoloTienda(items, candidatosConsultora) {
        if (!items.length) return '';
        // Construir <option>s con productos de Solo en consultora para el dropdown manual
        var opts = '<option value="">— Seleccione consultora para match manual —</option>';
        (candidatosConsultora || []).forEach(function(c) {
            opts += '<option value="' + c.cod_barra + '">' + c.cod_barra + ' — ' + c.descripcion + ' (' + c.cantidad + ' und)</option>';
        });

        var html = '<div class="card mb-3 border-info"><div class="card-header bg-info text-white">';
        html += '<strong>🏪 Solo en la TIENDA (consultora no los reportó) (' + items.length + ')</strong> ';
        html += '<small>Si visualmente reconoce el producto en la lista de consultora, selecciónelo y asocie con un clic.</small></div>';
        html += '<div class="card-body p-0"><table class="table table-sm table-bordered table-hover mb-0"><thead class="thead-dark"><tr>';
        html += '<th>Código</th><th>Cód. alt.</th><th>Producto</th><th>Und</th><th>Archivo(s)</th><th style="min-width:300px;">Producto en BD + Match manual</th>';
        html += '</tr></thead><tbody>';

        items.forEach(function(it, idx) {
            var bd = it.producto_bd;
            var bdHtml = '';
            if (bd) {
                bdHtml = '<small><code>' + bd.cod_barra + '</code><br>' + bd.producto + ' <span class="badge badge-info">' + bd.similitud + '%</span></small>' + botonesAsociar(bd, it.cod_barra, null);
            } else {
                bdHtml = '<em class="text-muted small">No encontrado por nombre en BD</em>';
            }
            bdHtml += '<div class="mt-2 pt-2 border-top">';
            bdHtml += '<select class="form-control form-control-sm sel-manual mb-1" data-idx="' + idx + '">' + opts + '</select>';
            bdHtml += '<button class="btn btn-xs btn-outline-warning btn-asociar-manual" data-codtienda="' + it.cod_barra + '" data-idx="' + idx + '">📌 Asociar este código de tienda al producto seleccionado</button>';
            bdHtml += '</div>';

            var archivosHtml = (it.archivos || []).map(function(a) {
                return '<small class="badge badge-light border" title="' + a + '">' + a.replace(/\.(pdf|xlsx?|jpe?g|png)$/i, '') + '</small>';
            }).join(' ');

            html += '<tr>';
            html += '<td>' + it.cod_barra + '</td>';
            html += '<td>' + (it.cod_barra_alt || '-') + '</td>';
            html += '<td>' + it.descripcion + '</td>';
            html += '<td class="text-right">' + it.cantidad + '</td>';
            html += '<td style="max-width:200px;font-size:11px;">' + archivosHtml + '</td>';
            html += '<td>' + bdHtml + '</td>';
            html += '</tr>';
        });
        html += '</tbody></table></div></div>';
        return html;
    }

    function renderSoloConsultora(items) {
        return renderTabla(
            '👤 Solo en la CONSULTORA (tienda no los reportó)', items, 'info',
            ['Código', 'Producto', 'Unidades', 'Archivo(s)'],
            function(it) {
                var archivosHtml = (it.archivos || []).map(function(a) {
                    return '<small class="badge badge-light border" title="' + a + '">' + a.replace(/\.(pdf|xlsx?|jpe?g|png)$/i, '') + '</small>';
                }).join(' ');
                return '<td>' + it.cod_barra + '</td>' +
                       '<td>' + it.descripcion + '</td>' +
                       '<td class="text-right">' + it.cantidad + '</td>' +
                       '<td style="max-width:200px;font-size:11px;">' + archivosHtml + '</td>';
            }
        );
    }

    function renderCoincidencias(items) {
        if (!items.length) return '';
        var html = '<div class="card mb-3 border-success"><div class="card-header bg-success text-white"><strong>✓ Coincidencias (' + items.length + ')</strong> <small>(clic para mostrar/ocultar)</small></div>';
        html += '<div class="card-body p-0" style="display:none;" id="cardCoincid"><table class="table table-sm table-bordered mb-0"><thead class="thead-dark"><tr><th>Código</th><th>Producto</th><th>Unidades</th></tr></thead><tbody>';
        items.forEach(function(it) {
            html += '<tr><td>' + it.cod_barra + '</td><td>' + it.descripcion + '</td><td class="text-right">' + it.tienda + '</td></tr>';
        });
        html += '</tbody></table></div></div>';
        return html;
    }

    function renderErrores(items) {
        if (!items.length) return '';
        var html = '<div class="card mb-3 border-danger"><div class="card-header bg-danger text-white"><strong>❌ Errores de lectura (' + items.length + ')</strong></div><div class="card-body"><ul class="mb-0">';
        items.forEach(function(e) { html += '<li><code>' + e + '</code></li>'; });
        html += '</ul></div></div>';
        return html;
    }

    $('#formValidar').submit(function(e) {
        e.preventDefault();
        $('#btnValidar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Procesando...');
        $('#resultadoArea').html('');

        var fd = new FormData(this);
        $.ajax({
            url: "{{url('validador-procesar')}}",
            type: 'post', data: fd, processData: false, contentType: false,
            success: function(resp) {
                $('#btnValidar').prop('disabled', false).html('<i class="fas fa-check-double"></i> Validar');
                if (!resp.success) {
                    swal.fire({ title: 'Error', text: resp.mensaje, icon: 'error' });
                    return;
                }
                var html = renderResumen(resp.resumen);
                html += renderConsultoras(resp.archivos_consultora);
                html += renderArchivos(resp.archivos_tienda, resp.archivos_consultora);
                html += renderErrores(resp.errores_lectura);
                html += renderDiscrepancias(resp.discrepancias);
                html += renderMatchesProbables(resp.matches_probables || []);
                html += renderSoloTienda(resp.solo_tienda, resp.solo_consultora);
                html += renderSoloConsultora(resp.solo_consultora);
                html += renderCoincidencias(resp.coincidencias);
                $('#resultadoArea').html(html);

                // Toggle coincidencias
                $('#resultadoArea').on('click', '.card-header.bg-success', function() {
                    $('#cardCoincid').toggle();
                });

                window.scrollTo({ top: $('#resultadoArea').offset().top - 80, behavior: 'smooth' });
            },
            error: function(xhr) {
                $('#btnValidar').prop('disabled', false).html('<i class="fas fa-check-double"></i> Validar');
                swal.fire({ title: 'Error', text: 'Error de comunicación con el servidor', icon: 'error' });
            }
        });
    });

    // Handler para "Asociar manual" desde Solo en tienda: usa código consultora elegido en dropdown
    $(document).on('click', '.btn-asociar-manual', function() {
        var btn = $(this);
        var codTienda = btn.data('codtienda');
        var idx = btn.data('idx');
        var codConsultora = $('.sel-manual[data-idx="' + idx + '"]').val();
        if (!codConsultora) {
            swal.fire({ title: 'Atención', text: 'Seleccione primero un producto de la lista de consultora.', icon: 'warning' });
            return;
        }
        swal.fire({
            title: '¿Asociar match manual?',
            html: 'Se asociará el código de tienda <code>' + codTienda + '</code> al producto que la consultora reporta como <code>' + codConsultora + '</code>. <br><br>Se buscará el producto en BD por el código de consultora y se guardará el de tienda como código alternativo.',
            icon: 'question', showCancelButton: true,
            confirmButtonText: 'Sí, asociar', cancelButtonText: 'Cancelar',
            confirmButtonClass: 'btn btn-success', cancelButtonClass: 'btn btn-secondary', buttonsStyling: false
        }).then(function(result) {
            if (!result.value) return;
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Procesando...');
            $.post("{{url('validador-asociar')}}", {
                _token: $('input[name=_token]').val(),
                cod_referencia: codConsultora,
                cod_nuevo: codTienda
            }, function(resp) {
                if (resp.success) {
                    btn.removeClass('btn-outline-warning').addClass('btn-success').prop('disabled', true)
                       .html('✓ Asociado a producto BD');
                    swal.fire({ title: 'Asociado', text: resp.mensaje, icon: 'success', timer: 2500 });
                } else {
                    btn.prop('disabled', false).html('📌 Asociar este código de tienda al producto seleccionado');
                    swal.fire({ title: 'Atención', text: resp.mensaje, icon: 'warning' });
                }
            }).fail(function() {
                btn.prop('disabled', false).html('📌 Asociar este código de tienda al producto seleccionado');
                swal.fire({ title: 'Error', text: 'Error de comunicación', icon: 'error' });
            });
        });
    });

    // Handler para los botones "Asociar" — delegado en el body para que funcione con elementos dinámicos
    $(document).on('click', '.btn-asociar', function() {
        var btn = $(this);
        var idProd = btn.data('id');
        var codNuevo = btn.data('cod');
        if (!idProd || !codNuevo) return;

        swal.fire({
            title: '¿Asociar código?',
            html: 'Se asociará <code>' + codNuevo + '</code> al producto id=<strong>' + idProd + '</strong> en un campo cod_barra alternativo disponible.<br><br>Verifica que efectivamente es el mismo producto.',
            icon: 'question', showCancelButton: true,
            confirmButtonText: 'Sí, asociar', cancelButtonText: 'Cancelar',
            confirmButtonClass: 'btn btn-success', cancelButtonClass: 'btn btn-secondary', buttonsStyling: false
        }).then(function(result) {
            if (!result.value) return;
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
            $.post("{{url('validador-asociar')}}", {
                _token: $('input[name=_token]').val(),
                id_producto: idProd,
                cod_nuevo: codNuevo
            }, function(resp) {
                if (resp.success) {
                    btn.removeClass('btn-outline-warning').addClass('btn-success').prop('disabled', true)
                       .html('✓ Guardado en ' + resp.campo);
                    swal.fire({ title: 'Asociado', text: resp.mensaje, icon: 'success', timer: 2000 });
                } else {
                    btn.prop('disabled', false).html('📌 Asociar ' + codNuevo);
                    swal.fire({ title: 'Atención', text: resp.mensaje, icon: 'warning' });
                }
            }).fail(function() {
                btn.prop('disabled', false).html('📌 Asociar ' + codNuevo);
                swal.fire({ title: 'Error', text: 'Error de comunicación', icon: 'error' });
            });
        });
    });

    $(document).ready(function() {
        $('#SellO').addClass('active');
        $('#SellO').removeClass('collapsed');
        $('#collapsePages').addClass('show');
    });
</script>
@endsection
