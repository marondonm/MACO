@extends('layouts.admin')

@section('content')
@php
    $meses = [
        1=>'Enero', 2=>'Febrero', 3=>'Marzo', 4=>'Abril', 5=>'Mayo', 6=>'Junio',
        7=>'Julio', 8=>'Agosto', 9=>'Septiembre', 10=>'Octubre', 11=>'Noviembre', 12=>'Diciembre'
    ];
    // Agrupar filas por gerente para el render
    $filasPorGerente = [];
    foreach ($filas as $f) {
        $filasPorGerente[$f->gerente][] = $f;
    }
@endphp

<h1 class="mt-4">SellOut</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item"><a href="{{ url('cuotas-importar') }}">Importar Cuotas</a></li>
    <li class="breadcrumb-item active">Reporte de Cuotas Cargadas</li>
</ol>

<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-table"></i>
        Reporte de Cuotas Cargadas — {{ $meses[$mes] }} {{ $anio }}
    </div>
    <div class="card-body">

        <form method="GET" action="{{ url('cuotas-reporte') }}" class="form-inline mb-3">
            <label class="mr-2"><strong>Mes:</strong></label>
            <select name="mes" class="form-control mr-3">
                @foreach($meses as $num => $nombre)
                    <option value="{{ $num }}" @if($num==$mes) selected @endif>{{ $nombre }}</option>
                @endforeach
            </select>

            <label class="mr-2"><strong>Año:</strong></label>
            <select name="anio" class="form-control mr-3">
                @foreach($anios as $a)
                    <option value="{{ $a }}" @if($a==$anio) selected @endif>{{ $a }}</option>
                @endforeach
            </select>

            <label class="mr-2"><strong>Gerente Regional:</strong></label>
            <select name="id_gte_reg" class="form-control mr-3">
                <option value="">— Todos —</option>
                @foreach($gerentes as $g)
                    <option value="{{ $g->id }}" @if($idGteReg==$g->id) selected @endif>{{ trim($g->nombre) }}</option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-info">
                <i class="fas fa-search"></i> Consultar
            </button>
            <a href="{{ url('cuotas-importar') }}" class="btn btn-secondary ml-2">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </form>

        @if(count($filas) === 0)
            <div class="alert alert-warning">
                No hay cuotas cargadas para <strong>{{ $meses[$mes] }} {{ $anio }}</strong>
                @if($idGteReg) con el gerente seleccionado @endif.
            </div>
        @else
            <div class="alert alert-light border">
                <strong>{{ count($filas) }}</strong> tienda(s) con cuotas cargadas |
                <strong>Total general de unidades:</strong> {{ number_format($totalGeneral, 0, ',', '.') }}
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-sm table-hover" style="font-size: 12px;">
                    <thead class="thead-dark text-center">
                        <tr>
                            <th style="min-width: 180px;">GERENTE REGIONAL</th>
                            <th style="min-width: 90px;">CÓDIGO</th>
                            <th style="min-width: 200px;">TIENDA</th>
                            @foreach($categorias as $c)
                                <th>{{ $c->nombre }}</th>
                            @endforeach
                            <th style="background:#1F4E78;">TOTAL</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($filasPorGerente as $gerente => $tiendasGte)
                            @foreach($tiendasGte as $i => $f)
                                <tr>
                                    @if($i === 0)
                                        <td rowspan="{{ count($tiendasGte) }}" class="align-middle font-weight-bold" style="background:#EAF2F8;">
                                            {{ $gerente }}
                                        </td>
                                    @endif
                                    <td class="text-center">{{ str_pad($f->codigo, 6, '0', STR_PAD_LEFT) }}</td>
                                    <td>{{ $f->tienda }}</td>
                                    @foreach($categorias as $c)
                                        @php $v = $f->valores[$c->id] ?? 0; @endphp
                                        <td class="text-right {{ $v == 0 ? 'text-muted' : '' }}">
                                            {{ $v == 0 ? '—' : number_format($v, 0, ',', '.') }}
                                        </td>
                                    @endforeach
                                    <td class="text-right font-weight-bold" style="background:#EAF2F8;">
                                        {{ number_format($f->total, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                    <tfoot class="text-center" style="background:#1F4E78; color:#fff; font-weight:bold;">
                        <tr>
                            <td colspan="3" class="text-right">TOTAL POR CATEGORÍA</td>
                            @foreach($categorias as $c)
                                <td class="text-right">{{ number_format($totCol[$c->id] ?? 0, 0, ',', '.') }}</td>
                            @endforeach
                            <td class="text-right">{{ number_format($totalGeneral, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif

    </div>
</div>
@endsection

@section('script')
<script>
    $(document).ready(function() {
        $('#SellO').addClass('active');
        $('#SellO').removeClass('collapsed');
        $('#collapsePages').addClass('show');
    });
</script>
@endsection
