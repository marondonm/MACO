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
    <li class="breadcrumb-item active">SellOut > Reportes > Comisión por Compañía</li>
</ol>

<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-building"></i>
        Comisión por Compañía (para RRHH)
        <small class="text-muted ml-2">Usa el cálculo v2. Asegúrese de haber corrido "Comisiones v2 (Nuevo)" para el periodo antes.</small>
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
                    <i class="fas fa-file-excel"></i> Exportar Excel (TF + IM)
                </button>
            </div>
        </div>

        <ul class="nav nav-tabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" id="tab-tf-link" data-toggle="tab" href="#tab-tf" role="tab">
                    <i class="fas fa-map"></i> Tierra Firme
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="tab-im-link" data-toggle="tab" href="#tab-im" role="tab">
                    <i class="fas fa-island-tropical"></i> Isla de Margarita
                </a>
            </li>
        </ul>

        <div class="tab-content mt-3">
            <div class="tab-pane fade show active" id="tab-tf" role="tabpanel">
                <div id="contTF">
                    <div class="text-center text-muted py-5"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>
                </div>
            </div>
            <div class="tab-pane fade" id="tab-im" role="tabpanel">
                <div id="contIM">
                    <div class="text-center text-muted py-5"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script type="text/javascript">

    function fmtNum(n) { return Number(n || 0).toLocaleString('es-VE'); }
    function fmtMoney(n) { return '$' + Number(n || 0).toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

    function renderMercado(companias, totalMercado, nombreMercado) {
        if (!companias || !companias.length) {
            return '<div class="alert alert-info">No hay datos para este periodo.</div>';
        }

        var html = '';
        companias.forEach(function(c) {
            html += '<div class="card mb-3"><div class="card-header bg-light"><strong>' + c.compania + '</strong></div><div class="card-body p-0">';
            html += '<table class="table table-sm table-bordered table-hover mb-0"><thead class="thead-dark"><tr>';
            html += '<th>MARCA</th><th class="text-right">UNIDADES</th><th class="text-right">$ VENDIDOS</th><th class="text-right">COMISIÓN</th>';
            html += '</tr></thead><tbody>';
            c.marcas.forEach(function(m) {
                html += '<tr>';
                html += '<td>' + m.marca + '</td>';
                html += '<td class="text-right">' + fmtNum(m.unidades) + '</td>';
                html += '<td class="text-right">' + fmtMoney(m.dolares) + '</td>';
                html += '<td class="text-right">' + fmtMoney(m.comision) + '</td>';
                html += '</tr>';
            });
            html += '<tr class="bg-light font-weight-bold">';
            html += '<td>TOTAL ' + c.compania + '</td>';
            html += '<td class="text-right">' + fmtNum(c.totales.unidades) + '</td>';
            html += '<td class="text-right">' + fmtMoney(c.totales.dolares) + '</td>';
            html += '<td class="text-right">' + fmtMoney(c.totales.comision) + '</td>';
            html += '</tr>';
            html += '</tbody></table></div></div>';
        });

        // Total mercado
        html += '<div class="card border-primary"><div class="card-body bg-primary text-white">';
        html += '<div class="row text-center">';
        html += '<div class="col-md-3"><h5 class="mb-0">TOTAL ' + nombreMercado + '</h5></div>';
        html += '<div class="col-md-3"><small>UNIDADES</small><br><strong>' + fmtNum(totalMercado.unidades) + '</strong></div>';
        html += '<div class="col-md-3"><small>$ VENDIDOS</small><br><strong>' + fmtMoney(totalMercado.dolares) + '</strong></div>';
        html += '<div class="col-md-3"><small>COMISIÓN</small><br><strong>' + fmtMoney(totalMercado.comision) + '</strong></div>';
        html += '</div></div></div>';

        return html;
    }

    function cargar() {
        var mes = $('#mes').val();
        var anio = $('#anio').val();
        $('#contTF, #contIM').html('<div class="text-center text-muted py-5"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>');

        $.get("{{url('comision-compania-obtener')}}", { mes: mes, anio: anio }, function(resp) {
            if (!resp.success) {
                $('#contTF, #contIM').html('<div class="alert alert-danger">Error: ' + (resp.mensaje || 'desconocido') + '</div>');
                return;
            }
            if (!resp.tiene_calculo) {
                var aviso = '<div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> No hay cálculo v2 para este periodo. Vaya a <a href="{{url('comisionesv2')}}">Comisiones v2 (Nuevo)</a> y presione "Calcular Comisión" antes de generar este reporte.</div>';
                $('#contTF, #contIM').html(aviso);
                return;
            }
            $('#contTF').html(renderMercado(resp.companias.TF, resp.total_mercado.TF, 'TIERRA FIRME'));
            $('#contIM').html(renderMercado(resp.companias.IM, resp.total_mercado.IM, 'ISLA DE MARGARITA'));
        }).fail(function() {
            $('#contTF, #contIM').html('<div class="alert alert-danger">Error de comunicación</div>');
        });
    }

    $('#btnFiltrar').click(cargar);
    $('#mes, #anio').change(cargar);

    $('#btnExportar').click(function() {
        var mes = $('#mes').val();
        var anio = $('#anio').val();
        window.location.href = "{{url('comision-compania-exportar')}}?mes=" + mes + "&anio=" + anio;
    });

    $(document).ready(function() {
        $('#SellO').addClass('active');
        $('#SellO').removeClass('collapsed');
        $('#collapsePages').addClass('show');
        cargar();
    });
</script>
@endsection
