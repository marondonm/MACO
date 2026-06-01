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
    <li class="breadcrumb-item active">SellOut > Reportes > Cobertura Gerente Regional</li>
</ol>

<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-chart-line"></i>
        Cobertura del Gerente Regional
    </div>
    <div class="card-body">
        <div class="row mb-3">
            <div class="form-group col-md-3">
                <label for="mes">Mes</label>
                <select id="mes" class="form-control">
                    @foreach($meses as $num => $nombre)
                        <option value="{{ $num }}" @if($num==$mesActual) selected @endif>{{ $nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group col-md-3">
                <label for="anio">Año</label>
                <select id="anio" class="form-control">
                    @foreach($anios as $a)
                        <option value="{{ $a }}" @if($a==$anioActual) selected @endif>{{ $a }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group col-md-6 d-flex align-items-end">
                <button class="btn btn-secondary" id="btnFiltrar">
                    <i class="fas fa-filter"></i> Aplicar Filtro
                </button>
                <button class="btn btn-success ml-2" id="btnExportar">
                    <i class="fas fa-file-excel"></i> Exportar Vista actual
                </button>
            </div>
        </div>

        <ul class="nav nav-tabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" id="tab-resumen-link" data-toggle="tab" href="#tab-resumen" role="tab">
                    <i class="fas fa-list"></i> Resumen por Gerente
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="tab-detalle-link" data-toggle="tab" href="#tab-detalle" role="tab">
                    <i class="fas fa-th"></i> Detalle por Tienda
                </a>
            </li>
        </ul>

        <div class="tab-content mt-3">
            <div class="tab-pane fade show active" id="tab-resumen" role="tabpanel">
                <div id="contResumen">
                    <div class="text-center text-muted py-5"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>
                </div>
            </div>
            <div class="tab-pane fade" id="tab-detalle" role="tabpanel">
                <div class="table-responsive">
                    <div id="contDetalle">
                        <div class="text-center text-muted py-5"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script type="text/javascript">

    function formatNum(n) {
        return Number(n || 0).toLocaleString('es-VE');
    }

    function pintarBarra(alcance) {
        var color;
        if (alcance < 70)        color = 'bg-danger';      // Rojo
        else if (alcance < 80)   color = 'bg-orange';      // Naranja
        else if (alcance < 100)  color = 'bg-warning';     // Amarillo
        else if (alcance < 130)  color = 'bg-success';     // Verde
        else                     color = 'bg-azul-brill';  // Azul brillante (≥130%)
        var ancho = Math.min(alcance, 100);
        return '<div class="progress" style="height:18px;"><div class="progress-bar ' + color + '" role="progressbar" style="width:' + ancho + '%">' + Number(alcance).toFixed(1) + '%</div></div>';
    }

    // Devuelve la clase de color de fondo según el % de alcance (mismos rangos que la barra)
    function claseColorPct(cuota, alcance) {
        if (cuota <= 0) return '';
        if (alcance < 70)       return 'bg-danger text-white';
        else if (alcance < 80)  return 'bg-orange text-white';
        else if (alcance < 100) return 'bg-warning';
        else if (alcance < 130) return 'bg-success text-white';
        else                    return 'bg-azul-brill text-white';
    }

    function celdaPct(cuota, ventas, cobertura) {
        var txt = (cuota > 0) ? Number(cobertura).toFixed(1) + '%' : (ventas > 0 ? '-' : '0%');
        var cls = claseColorPct(cuota, cobertura || 0);
        return '<td class="text-right ' + cls + '">' + txt + '</td>';
    }

    function cargarResumen() {
        var mes = $('#mes').val();
        var anio = $('#anio').val();
        $('#contResumen').html('<div class="text-center text-muted py-5"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>');

        $.get("{{url('cobertura-gr-resumen')}}", { mes: mes, anio: anio }, function(resp) {
            if (!resp.success || !resp.filas.length) {
                $('#contResumen').html('<div class="alert alert-info">No hay cuotas ni ventas cargadas para este periodo.</div>');
                return;
            }

            var html = '<table class="table table-sm table-bordered table-hover" style="font-size:0.85em;">';
            html += '<thead class="thead-dark"><tr>';
            html += '<th rowspan="2" style="vertical-align:middle;">GTE. REGIONAL</th>';
            resp.categorias.forEach(function(c) {
                html += '<th colspan="3" class="text-center">' + c.nombre + '</th>';
            });
            html += '<th colspan="3" class="text-center bg-secondary text-white">TOTAL</th>';
            html += '</tr><tr>';
            resp.categorias.forEach(function(c) {
                html += '<th class="text-right">Cuota</th><th class="text-right">Ventas</th><th class="text-right">%</th>';
            });
            html += '<th class="text-right">Cuota</th><th class="text-right">Ventas</th><th class="text-right">%</th>';
            html += '</tr></thead><tbody>';

            resp.filas.forEach(function(f) {
                html += '<tr>';
                html += '<td>' + f.gerente + '</td>';
                resp.categorias.forEach(function(c) {
                    var d = f.categorias[c.id] || { cuota:0, ventas:0, cobertura:0 };
                    html += '<td class="text-right">' + formatNum(d.cuota) + '</td>';
                    html += '<td class="text-right">' + formatNum(d.ventas) + '</td>';
                    html += celdaPct(d.cuota, d.ventas, d.cobertura);
                });
                html += '<td class="text-right bg-light"><strong>' + formatNum(f.total_cuota) + '</strong></td>';
                html += '<td class="text-right bg-light"><strong>' + formatNum(f.total_ventas) + '</strong></td>';
                html += celdaPct(f.total_cuota, f.total_ventas, f.total_alcance);
                html += '</tr>';
            });

            // Fila TOTAL
            html += '<tr class="bg-secondary text-white font-weight-bold"><td>TOTAL</td>';
            resp.categorias.forEach(function(c) {
                var t = resp.totales_categoria[c.id] || { cuota:0, ventas:0 };
                var cob = t.cuota > 0 ? (t.ventas/t.cuota*100) : 0;
                html += '<td class="text-right">' + formatNum(t.cuota) + '</td>';
                html += '<td class="text-right">' + formatNum(t.ventas) + '</td>';
                html += '<td class="text-right">' + (t.cuota > 0 ? cob.toFixed(1) + '%' : '0%') + '</td>';
            });
            html += '<td class="text-right">' + formatNum(resp.total_general.cuota) + '</td>';
            html += '<td class="text-right">' + formatNum(resp.total_general.ventas) + '</td>';
            html += '<td class="text-right">' + Number(resp.total_general.alcance).toFixed(1) + '%</td>';
            html += '</tr>';

            html += '</tbody></table>';
            $('#contResumen').html(html);
        });
    }

    function cargarDetalle() {
        var mes = $('#mes').val();
        var anio = $('#anio').val();
        $('#contDetalle').html('<div class="text-center text-muted py-5"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>');

        $.get("{{url('cobertura-gr-detalle')}}", { mes: mes, anio: anio }, function(resp) {
            if (!resp.success || !resp.filas.length) {
                $('#contDetalle').html('<div class="alert alert-info">No hay cuotas ni ventas cargadas para este periodo.</div>');
                return;
            }

            var html = '<table class="table table-sm table-bordered table-hover" style="font-size:0.85em;">';
            html += '<thead class="thead-dark"><tr>';
            html += '<th rowspan="2" style="vertical-align:middle;">GTE. REGIONAL</th>';
            html += '<th rowspan="2" style="vertical-align:middle;">REGION</th>';
            html += '<th rowspan="2" style="vertical-align:middle;">COD.</th>';
            html += '<th rowspan="2" style="vertical-align:middle;">TIENDA</th>';
            resp.categorias.forEach(function(c) {
                html += '<th colspan="3" class="text-center">' + c.nombre + '</th>';
            });
            html += '<th colspan="3" class="text-center bg-secondary text-white">TOTAL TIENDA</th>';
            html += '</tr><tr>';
            resp.categorias.forEach(function(c) {
                html += '<th class="text-right">Cuota</th><th class="text-right">Ventas</th><th class="text-right">%</th>';
            });
            html += '<th class="text-right">Cuota</th><th class="text-right">Ventas</th><th class="text-right">%</th>';
            html += '</tr></thead><tbody>';

            // Totales por categoría
            var totCol = {};
            resp.categorias.forEach(function(c) { totCol[c.id] = { cuota: 0, ventas: 0 }; });
            var totGenCuota = 0, totGenVentas = 0;

            resp.filas.forEach(function(f) {
                html += '<tr>';
                html += '<td>' + f.gerente + '</td>';
                html += '<td>' + f.region + '</td>';
                html += '<td>' + f.codigo + '</td>';
                html += '<td>' + f.tienda + '</td>';
                resp.categorias.forEach(function(c) {
                    var d = f.categorias[c.id] || { cuota:0, ventas:0, cobertura:0 };
                    var cobTxt = (d.cuota > 0) ? Number(d.cobertura).toFixed(1) + '%' : (d.ventas > 0 ? '-' : '0%');
                    html += '<td class="text-right">' + formatNum(d.cuota) + '</td>';
                    html += '<td class="text-right">' + formatNum(d.ventas) + '</td>';
                    html += '<td class="text-right">' + cobTxt + '</td>';
                    totCol[c.id].cuota += d.cuota;
                    totCol[c.id].ventas += d.ventas;
                });
                html += '<td class="text-right bg-light"><strong>' + formatNum(f.total_cuota) + '</strong></td>';
                html += '<td class="text-right bg-light"><strong>' + formatNum(f.total_ventas) + '</strong></td>';
                html += '<td class="text-right bg-light"><strong>' + Number(f.total_alcance).toFixed(1) + '%</strong></td>';
                html += '</tr>';
                totGenCuota += f.total_cuota;
                totGenVentas += f.total_ventas;
            });

            // Fila TOTAL
            html += '<tr class="bg-secondary text-white font-weight-bold"><td colspan="4">TOTAL</td>';
            resp.categorias.forEach(function(c) {
                var d = totCol[c.id];
                var cob = d.cuota > 0 ? (d.ventas/d.cuota*100).toFixed(1) + '%' : '0%';
                html += '<td class="text-right">' + formatNum(d.cuota) + '</td>';
                html += '<td class="text-right">' + formatNum(d.ventas) + '</td>';
                html += '<td class="text-right">' + cob + '</td>';
            });
            var totGenAlc = totGenCuota > 0 ? (totGenVentas/totGenCuota*100).toFixed(1) + '%' : '0%';
            html += '<td class="text-right">' + formatNum(totGenCuota) + '</td>';
            html += '<td class="text-right">' + formatNum(totGenVentas) + '</td>';
            html += '<td class="text-right">' + totGenAlc + '</td>';
            html += '</tr>';

            html += '</tbody></table>';
            $('#contDetalle').html(html);
        });
    }

    function cargarTodo() {
        cargarResumen();
        cargarDetalle();
    }

    $('#btnFiltrar').click(cargarTodo);
    $('#mes, #anio').change(cargarTodo);

    $('#btnExportar').click(function() {
        var mes = $('#mes').val();
        var anio = $('#anio').val();
        // Limitar al contenedor de pestañas del reporte (no el menú lateral)
        var tabActiva = $('.nav-tabs .nav-link.active').attr('id');
        var url = tabActiva === 'tab-detalle-link'
            ? "{{url('cobertura-gr-export-detalle')}}"
            : "{{url('cobertura-gr-export-resumen')}}";
        window.location.href = url + '?mes=' + mes + '&anio=' + anio;
    });

    $(document).ready(function() {
        $('#SellO').addClass('active');
        $('#SellO').removeClass('collapsed');
        $('#collapsePages').addClass('show');
        cargarTodo();
    });
</script>

<style>
    .bg-orange     { background-color: #f39c12 !important; color: white; }
    .bg-azul-brill { background-color: #1e90ff !important; color: white; }
    .table-sm th, .table-sm td { padding: 0.3rem 0.5rem; }
</style>
@endsection
