@extends('layouts.admin')

@section('content')
@php $permisos = \Session::get('permisos'); @endphp

<h1 class="mt-4">SellOut</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">SellOut > Validador SellOut XLS</li>
</ol>

<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-clipboard-check"></i>
        Validador del Excel SellOut <small class="text-muted">— Prevalida la plantilla antes de enviársela a la consultora</small>
    </div>
    <div class="card-body">

        <div class="alert alert-light border">
            <strong>Cómo funciona:</strong>
            <ul class="mb-0 small">
                <li>Busca cada producto del Excel en BD por <strong>Cod. Barra → Cod. Solomon → Cod. MGTA → Ref. Prov</strong> (en ese orden).</li>
                <li>Si no está → producto NUEVO (se puede agregar en bloque).</li>
                <li>Para productos OLLE: sincroniza el segmento de la col R con BD; si no trae segmento ni lo tiene en BD, lo reporta.</li>
                <li>Reporta marcas y líneas que no existen en BD (no se puede insertar — créalas primero).</li>
                <li><strong>NO carga ventas</strong>, solo prevalida el catálogo.</li>
            </ul>
        </div>

        <div class="alert alert-success border-success">
            <strong><i class="fas fa-magic"></i> ¿Necesitas generar la plantilla?</strong>
            Descarga una plantilla SellOut <strong>pre-llenada desde la BD</strong> (códigos, marcas, líneas y segmentos garantizados sin errores).
            La consultora solo llena las Unidades Vendidas.
            <button type="button" class="btn btn-success btn-sm float-right" data-toggle="modal" data-target="#modalPlantilla">
                <i class="fas fa-download"></i> Generar plantilla SellOut
            </button>
        </div>

        <form id="formValidarXls" enctype="multipart/form-data" autocomplete="off">
            @csrf
            <div class="row">
                <div class="form-group col-md-8">
                    <label for="excel"><strong>Excel SellOut de la consultora (.xlsx)</strong></label>
                    <input type="file" name="excel" id="excel" accept=".xlsx,.xls" class="form-control-file" required>
                    <small class="text-muted">Formato estándar (header "REPORTE UNIDADES VENDIDAS" en D5, datos desde fila 17).</small>
                </div>
                <div class="form-group col-md-4 d-flex align-items-end">
                    <button type="submit" id="btnValidar" class="btn btn-info">
                        <i class="fas fa-search"></i> Validar
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- ── Modal para generar plantilla pre-llenada ── --}}
<div class="modal fade" id="modalPlantilla" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-magic"></i> Generar plantilla SellOut pre-llenada</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <form method="GET" action="{{ url('validador-sellout-xls-plantilla') }}">
                <div class="modal-body">
                    <p class="small text-muted">Genera la plantilla con todos los productos activos, ordenados por marca. Tienda y consultor son <strong>opcionales</strong> — si los dejas vacíos, esos campos quedan en blanco para llenarlos a mano.</p>

                    <div class="form-group">
                        <label><strong>Tienda</strong> <small class="text-muted">(opcional)</small></label>
                        <select name="tienda" class="form-control">
                            <option value="">— Dejar en blanco —</option>
                            @foreach($tiendas as $t)
                                <option value="{{ $t->id }}">{{ $t->codigo }} — {{ $t->tienda }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label><strong>Consultor(a)</strong> <small class="text-muted">(opcional)</small></label>
                        <select name="consultor" class="form-control">
                            <option value="">— Dejar en blanco —</option>
                            @foreach($consultores as $c)
                                <option value="{{ $c->id }}">{{ $c->codigo }} — {{ $c->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="form-group col-6">
                            <label><strong>Mes</strong></label>
                            <select name="mes" class="form-control" required>
                                @php
                                    $meses = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];
                                    $mesAct = (int)date('m');
                                @endphp
                                @foreach($meses as $n => $nom)
                                    <option value="{{ $n }}" @if($n==$mesAct) selected @endif>{{ $nom }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-6">
                            <label><strong>Año</strong></label>
                            <select name="anio" class="form-control" required>
                                @foreach($anios as $a)
                                    <option value="{{ $a }}" @if($a==date('Y')) selected @endif>{{ $a }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-download"></i> Generar y descargar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="resultadoArea"></div>

@endsection

@section('script')
<script>
let cacheKeyGlobal = null;

$(document).ready(function() {
    $('#SellO').addClass('active').removeClass('collapsed');
    $('#collapsePages').addClass('show');

    $('#formValidarXls').submit(function(e) {
        e.preventDefault();
        const $btn = $('#btnValidar');
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Procesando…');

        const fd = new FormData(this);
        $.ajax({
            url: "{{ url('validador-sellout-xls-procesar') }}",
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            success: function(r) {
                $btn.prop('disabled', false).html('<i class="fas fa-search"></i> Validar');
                if (!r.success) {
                    swal.fire({ title: 'Error', text: r.mensaje, icon: 'error' });
                    return;
                }
                cacheKeyGlobal = r.cacheKey;
                renderResultado(r);
            },
            error: function(xhr) {
                $btn.prop('disabled', false).html('<i class="fas fa-search"></i> Validar');
                swal.fire({ title: 'Error', text: 'Falló la petición. Status ' + xhr.status, icon: 'error' });
            }
        });
    });
});

function renderResultado(r) {
    const s = r.stats;
    let html = '';

    // Resumen
    html += '<div class="card mb-4"><div class="card-header"><i class="fas fa-chart-pie"></i> Resumen</div><div class="card-body">';
    html += '<div class="row text-center">';
    html += stat('Filas Excel', s.total_filas, 'secondary');
    html += stat('Ya en BD', s.ya_en_bd, 'success');
    html += stat('Productos NUEVOS', s.productos_nuevos, 'warning');
    html += stat('Segmentos nuevos', s.segmentos_nuevos, 'info');
    html += stat('Actualiza segmento', s.actualizaciones_segmento, 'info');
    html += stat('Filas con problemas', s.filas_con_problemas, s.filas_con_problemas > 0 ? 'danger' : 'success');
    html += '</div></div></div>';

    // Botón aplicar
    if (s.productos_nuevos > 0 || s.segmentos_nuevos > 0 || s.actualizaciones_segmento > 0) {
        html += '<div class="text-center mb-4">';
        html += '<button id="btnConfirmar" class="btn btn-success btn-lg">';
        html += '<i class="fas fa-check-double"></i> Aplicar cambios a la BD';
        html += '</button>';
        html += '<div class="small text-muted mt-1">Se agregarán productos nuevos, se crearán segmentos faltantes y se actualizarán segmentos OLLE existentes.</div>';
        html += '</div>';
    }

    // Tabla de filas con problemas
    if (r.filas_con_problemas && r.filas_con_problemas.length > 0) {
        html += '<div class="card mb-4 border-warning">';
        html += '<div class="card-header bg-warning"><i class="fas fa-list-ul"></i> Detalle de filas con observaciones (' + r.filas_con_problemas.length + ')</div>';
        html += '<div class="card-body p-0">';
        html += '<div class="table-responsive"><table class="table table-sm table-hover mb-0" style="font-size: 12px;">';
        html += '<thead class="thead-dark"><tr>';
        html += '<th style="width: 50px;">Fila</th>';
        html += '<th>Cod. Barra</th>';
        html += '<th>Cod. Solomon</th>';
        html += '<th>Ref. Prov</th>';
        html += '<th>Producto</th>';
        html += '<th>Marca</th>';
        html += '<th>Línea</th>';
        html += '<th>Segmento Excel</th>';
        html += '<th>Observaciones</th>';
        html += '<th style="width: 90px;">Acción</th>';
        html += '</tr></thead><tbody>';
        r.filas_con_problemas.forEach(f => {
            let badgeAccion = '<span class="badge badge-secondary">Solo info</span>';
            if (f.accion === 'nuevo') badgeAccion = '<span class="badge badge-warning">Se agregará</span>';
            else if (f.accion === 'actualiza_segmento') badgeAccion = '<span class="badge badge-info">Actualiza seg.</span>';
            else if (!f.accion && f.problemas.some(p => p.indexOf('no existe') >= 0)) badgeAccion = '<span class="badge badge-danger">Bloqueado</span>';

            const probs = f.problemas.map(p => '<li>' + escapeHtml(p) + '</li>').join('');
            html += '<tr>';
            html += `<td class="text-center"><strong>${f.fila}</strong></td>`;
            html += `<td>${escapeHtml(f.cod_barra) || '<span class="text-muted">—</span>'}</td>`;
            html += `<td>${escapeHtml(f.cod_solomon) || '<span class="text-muted">—</span>'}</td>`;
            html += `<td>${escapeHtml(f.ref_prov) || '<span class="text-muted">—</span>'}</td>`;
            html += `<td>${escapeHtml(f.producto)}</td>`;
            html += `<td>${escapeHtml(f.marca)}</td>`;
            html += `<td>${escapeHtml(f.linea) || '<span class="text-muted">—</span>'}</td>`;
            html += `<td>${escapeHtml(f.segmento) || '<span class="text-muted">—</span>'}</td>`;
            html += `<td><ul class="mb-0 pl-3">${probs}</ul></td>`;
            html += `<td>${badgeAccion}</td>`;
            html += '</tr>';
        });
        html += '</tbody></table></div></div></div>';
    }

    // Segmentos nuevos
    if (s.segmentos_nuevos > 0) {
        html += '<div class="card mb-3 border-info"><div class="card-header bg-info text-white"><i class="fas fa-tag"></i> Segmentos NUEVOS a crear (' + s.segmentos_nuevos + ')</div><div class="card-body">';
        html += '<table class="table table-sm table-bordered"><thead class="thead-light"><tr><th>Marca</th><th>Segmento</th></tr></thead><tbody>';
        r.segmentos_nuevos.forEach(s => {
            html += `<tr><td>${escapeHtml(s.marca)}</td><td>${escapeHtml(s.nombre)}</td></tr>`;
        });
        html += '</tbody></table></div></div>';
    }

    // Caso todo OK
    if (s.filas_con_problemas === 0) {
        html += '<div class="alert alert-success"><i class="fas fa-check-circle"></i> <strong>¡Excel completamente validado!</strong> Todos los productos están en BD, los segmentos están sincronizados y no hay errores.</div>';
    }

    $('#resultadoArea').html(html);

    $('#btnConfirmar').click(function() {
        const $btn = $(this);
        swal.fire({
            title: '¿Aplicar cambios?',
            html: 'Se agregarán <b>' + s.productos_nuevos + '</b> productos nuevos, <b>' + s.segmentos_nuevos + '</b> segmentos nuevos y se actualizarán <b>' + s.actualizaciones_segmento + '</b> segmentos. Esta acción no se puede deshacer.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, aplicar',
            cancelButtonText: 'Cancelar',
            buttonsStyling: false,
            confirmButtonClass: 'btn btn-success mr-2',
            cancelButtonClass: 'btn btn-secondary',
        }).then(result => {
            if (!result.value) return;
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Aplicando…');
            $.post("{{ url('validador-sellout-xls-confirmar') }}", {
                _token: $('input[name=_token]').val(),
                cacheKey: cacheKeyGlobal,
            }, function(res) {
                if (res.success) {
                    swal.fire({ title: 'Listo', text: res.mensaje, icon: 'success' }).then(() => {
                        $('#resultadoArea').html('');
                        $('#formValidarXls')[0].reset();
                    });
                } else {
                    swal.fire({ title: 'Error', text: res.mensaje, icon: 'error' });
                    $btn.prop('disabled', false).html('<i class="fas fa-check-double"></i> Aplicar cambios a la BD');
                }
            }, 'json').fail(() => {
                swal.fire({ title: 'Error', text: 'Falló la petición', icon: 'error' });
                $btn.prop('disabled', false).html('<i class="fas fa-check-double"></i> Aplicar cambios a la BD');
            });
        });
    });
}

function stat(label, val, color) {
    return `<div class="col">
        <div class="card border-${color}"><div class="card-body p-2">
            <div class="h3 text-${color} mb-0">${val}</div>
            <small class="text-muted">${label}</small>
        </div></div>
    </div>`;
}

function escapeHtml(s) {
    if (s === null || s === undefined) return '';
    return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}
</script>
@endsection
