@extends('layouts.admin')

@section('content')
@php
    $permisos=\Session::get('permisos');
    $mesActual = (int)date('m');
    $anioActual = (int)date('Y');
    $meses = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];
@endphp

<h1 class="mt-4">SellOut</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">SellOut > Comisiones v2 (Nuevo Cálculo)</li>
</ol>

<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-calculator"></i>
        Cálculo de Comisiones v2
        <small class="text-muted ml-2">Motor nuevo aislado (no afecta el cálculo anterior). Reemplaza la comisión base por el incentivo cuando la tienda cumple la cuota de la marca.</small>
    </div>
    <div class="card-body">
        <form id="formCalcular" autocomplete="off">
            @csrf
            <div class="row">
                <div class="form-group col-md-3">
                    <label for="mes">Mes</label>
                    <select name="mes" id="mes" class="form-control" required>
                        @foreach($meses as $num => $nombre)
                            <option value="{{ $num }}" @if($num==$mesActual) selected @endif>{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-3">
                    <label for="anio">Año</label>
                    <select name="anio" id="anio" class="form-control" required>
                        @foreach($anios as $a)
                            <option value="{{ $a }}" @if($a==$anioActual) selected @endif>{{ $a }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-6 d-flex align-items-end">
                    @if(in_array('addSel',$permisos))
                    <button type="submit" id="btnCalcular" class="btn btn-success">
                        <i class="fas fa-cogs"></i> Calcular Comisión
                    </button>
                    @endif
                    <button type="button" id="btnExportar" class="btn btn-info ml-2" disabled>
                        <i class="fas fa-file-excel"></i> Exportar Detalle a Excel
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<div id="resultadoArea"></div>

@endsection

@section('script')
<script type="text/javascript">

    var ultimoCalculoOK = false;

    function renderResumen(stats, info) {
        var html = '<div class="card mb-4"><div class="card-header bg-light"><i class="fas fa-chart-bar"></i> Resumen del cálculo</div><div class="card-body">';
        html += '<div class="row text-center">';
        html += '<div class="col"><div class="border rounded p-2"><h4 class="mb-0">' + (info.procesadas || 0) + '</h4><small>Filas procesadas</small></div></div>';
        html += '<div class="col"><div class="border rounded p-2 border-dark"><h4 class="mb-0">' + Number(stats.total_unidades || 0).toLocaleString('es-VE') + '</h4><small>Unidades vendidas</small></div></div>';
        html += '<div class="col"><div class="border rounded p-2 border-warning"><h4 class="mb-0 text-warning">' + (info.omitidas || 0) + '</h4><small>Omitidas (sin cuota)</small></div></div>';
        html += '<div class="col"><div class="border rounded p-2 border-success"><h4 class="mb-0 text-success">$' + Number(stats.total_base || 0).toFixed(2) + '</h4><small>Comisión Base ($)</small></div></div>';
        html += '<div class="col"><div class="border rounded p-2 border-info"><h4 class="mb-0 text-info">$' + Number(stats.total_incentivo || 0).toFixed(2) + '</h4><small>Incentivos ($)</small></div></div>';
        html += '<div class="col"><div class="border rounded p-2 border-primary"><h4 class="mb-0 text-primary">$' + Number(stats.total_usd || 0).toFixed(2) + '</h4><small>Total Pagado ($)</small></div></div>';
        html += '<div class="col"><div class="border rounded p-2"><h4 class="mb-0">Bs ' + Number(stats.total_bs || 0).toLocaleString('es-VE') + '</h4><small>Total (Bs)</small></div></div>';
        html += '</div>';
        html += '<div class="mt-3 small"><strong>Tasa aplicada:</strong> ' + Number(info.tasa_aplicada || 0).toFixed(4) + ' Bs/$  ·  ';
        html += '<strong>Filas con incentivo aplicado:</strong> ' + (stats.filas_con_incentivo || 0);
        html += '</div></div></div>';
        return html;
    }

    function renderCuotasFaltantes(faltantes) {
        if (!faltantes || !faltantes.length) return '';
        var html = '<div class="card mb-3 border-warning"><div class="card-header bg-warning"><i class="fas fa-exclamation-triangle"></i> Cuotas faltantes (' + faltantes.length + ')</div><div class="card-body">';
        html += '<p class="mb-2">Estas combinaciones (tienda, categoría) tienen ventas de marcas con incentivo pero NO tienen cuota cargada. Las ventas correspondientes NO se calcularon. Cargue las cuotas en <a href="{{url('cuotas')}}" target="_blank">Cuotas de Tienda</a> o <a href="{{url('cuotas-importar')}}" target="_blank">Importar Cuotas</a> y vuelva a calcular.</p>';
        html += '<table class="table table-sm table-bordered"><thead><tr><th>Código Tienda</th><th>Tienda</th><th>Categoría</th></tr></thead><tbody>';
        faltantes.forEach(function(f) {
            html += '<tr><td>' + f.cod_tienda + '</td><td>' + f.tienda + '</td><td>' + f.categoria + '</td></tr>';
        });
        html += '</tbody></table></div></div>';
        return html;
    }

    function renderProductosSinSegmento(prods) {
        var html = '<div class="card mb-3 border-danger"><div class="card-header bg-danger text-white"><i class="fas fa-ban"></i> Productos sin segmento — Cálculo abortado</div><div class="card-body">';
        html += '<p class="mb-2">Los siguientes productos pertenecen a marcas con incentivo activo pero NO tienen segmento asignado. El cálculo está bloqueado hasta corregir. Vaya a <a href="{{url('segmentos')}}" target="_blank">Segmentos</a> para crear los segmentos faltantes y luego edite los productos en <code>so_products</code> para asignarles el segmento. Alternativamente, al cargar el SellOut llene la columna R (Segmento) en el Excel.</p>';
        html += '<table class="table table-sm table-bordered"><thead><tr><th>Cód. Solomon</th><th>Cód. MGTA</th><th>Marca</th><th>Producto</th></tr></thead><tbody>';
        prods.forEach(function(p) {
            html += '<tr><td>' + (p.cod_solomon || '-') + '</td><td>' + (p.cod_mgta || '-') + '</td><td>' + p.marca + '</td><td>' + p.producto + '</td></tr>';
        });
        html += '</tbody></table></div></div>';
        return html;
    }

    function cargarDetalle(mes, anio) {
        $.get("{{url('comisionesv2-detalle')}}", { mes: mes, anio: anio }, function(rows) {
            var html = '<div class="card mb-4"><div class="card-header bg-light"><i class="fas fa-table"></i> Detalle por consultora</div><div class="card-body">';
            html += '<table id="tabla-detalle" class="table table-sm table-striped table-hover"><thead><tr>';
            html += '<th>Código</th><th>Consultor</th><th>Tienda</th><th class="text-right">Und.</th><th class="text-right">Base ($)</th><th class="text-right">Incentivo ($)</th><th class="text-right">Total ($)</th><th class="text-right">Tasa</th><th class="text-right">Total (Bs)</th>';
            html += '</tr></thead><tbody>';
            rows.forEach(function(r) {
                html += '<tr>';
                html += '<td>' + r.cod_consultor + '</td>';
                html += '<td>' + r.consultor + '</td>';
                html += '<td>' + r.tienda + '</td>';
                html += '<td class="text-right">' + Number(r.unidades).toLocaleString('es-VE') + '</td>';
                html += '<td class="text-right">$' + Number(r.comision_base_s).toFixed(2) + '</td>';
                html += '<td class="text-right">$' + Number(r.comision_incentivo_s).toFixed(2) + '</td>';
                html += '<td class="text-right"><strong>$' + Number(r.comision_total_s).toFixed(2) + '</strong></td>';
                html += '<td class="text-right">' + Number(r.tasa_aplicada).toFixed(4) + '</td>';
                html += '<td class="text-right">Bs ' + Number(r.comision_total_bs).toLocaleString('es-VE', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '</td>';
                html += '</tr>';
            });
            html += '</tbody></table></div></div>';
            $('#detalleArea').html(html);
        });
    }

    $('#formCalcular').submit(function(e) {
        e.preventDefault();
        $('#btnCalcular').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Procesando...');
        $('#btnExportar').prop('disabled', true);
        $('#resultadoArea').html('');
        ultimoCalculoOK = false;

        var mes = $('#mes').val();
        var anio = $('#anio').val();

        $.post("{{url('comisionesv2-calcular')}}", {
            _token: $('input[name=_token]').val(),
            mes: mes,
            anio: anio
        }, function(resp) {
            $('#btnCalcular').prop('disabled', false).html('<i class="fas fa-cogs"></i> Calcular Comisión');

            if (!resp.success) {
                var html = '';
                if (resp.tipo === 'productos_sin_segmento') {
                    html = renderProductosSinSegmento(resp.productos);
                    html += '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> ' + resp.mensaje + '</div>';
                } else {
                    html = '<div class="alert alert-danger">' + (resp.mensaje || 'Error desconocido') + '</div>';
                }
                $('#resultadoArea').html(html);
                return;
            }

            ultimoCalculoOK = true;
            var html = renderResumen(resp.stats, { procesadas: resp.procesadas, omitidas: resp.omitidas, tasa_aplicada: resp.tasa_aplicada });
            html += renderCuotasFaltantes(resp.cuotas_faltantes);
            html += '<div id="detalleArea"></div>';
            $('#resultadoArea').html(html);

            $('#btnExportar').prop('disabled', false);

            cargarDetalle(mes, anio);
        }).fail(function() {
            $('#btnCalcular').prop('disabled', false).html('<i class="fas fa-cogs"></i> Calcular Comisión');
            swal.fire({ title: 'Error', text: 'Error de comunicación con el servidor', icon: 'error' });
        });
    });

    $('#btnExportar').click(function() {
        if (!ultimoCalculoOK) {
            swal.fire({ title: 'Sin cálculo', text: 'Primero calcule la comisión.', icon: 'info' });
            return;
        }
        var mes = $('#mes').val();
        var anio = $('#anio').val();
        window.location.href = "{{url('comisionesv2-exportar')}}?mes=" + mes + "&anio=" + anio;
    });

    // Carga el último cálculo guardado del periodo (si existe)
    function cargarCalculoExistente() {
        var mes = $('#mes').val();
        var anio = $('#anio').val();
        $('#resultadoArea').html('<div class="text-center text-muted my-4"><i class="fas fa-spinner fa-spin"></i> Buscando cálculo guardado...</div>');
        $('#btnExportar').prop('disabled', true);
        ultimoCalculoOK = false;

        $.get("{{url('comisionesv2-cargar')}}", { mes: mes, anio: anio }, function(resp) {
            if (!resp.success) {
                $('#resultadoArea').html('<div class="alert alert-danger">' + (resp.mensaje || 'Error al cargar') + '</div>');
                return;
            }
            if (!resp.tiene_calculo) {
                $('#resultadoArea').html('<div class="alert alert-info"><i class="fas fa-info-circle"></i> No hay cálculo guardado para este periodo. Presione <strong>Calcular Comisión</strong> para generarlo.</div>');
                return;
            }

            ultimoCalculoOK = true;
            var html = '<div class="alert alert-secondary py-2"><small><i class="fas fa-clock"></i> Último cálculo: <strong>' + (resp.calculado_at || '-') + '</strong></small></div>';
            html += renderResumen(resp.stats, { procesadas: resp.stats.total_filas, omitidas: resp.cuotas_faltantes.length, tasa_aplicada: resp.tasa_aplicada });
            html += renderCuotasFaltantes(resp.cuotas_faltantes);
            html += '<div id="detalleArea"></div>';
            $('#resultadoArea').html(html);
            $('#btnExportar').prop('disabled', false);
            cargarDetalle(mes, anio);
        }).fail(function() {
            $('#resultadoArea').html('<div class="alert alert-danger">Error de comunicación al cargar</div>');
        });
    }

    $('#mes, #anio').change(cargarCalculoExistente);

    $(document).ready(function() {
        $('#SellO').addClass('active');
        $('#SellO').removeClass('collapsed');
        $('#collapsePages').addClass('show');

        // Cargar automáticamente lo guardado al entrar a la pantalla
        cargarCalculoExistente();
    });
</script>
@endsection
