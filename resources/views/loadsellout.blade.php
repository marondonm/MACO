@extends('layouts.admin')

@section('content')

<h1 class="mt-4">Sell Out</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">Sell Out > Cargar</li>
</ol>
<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-upload mr-1"></i>
        Carga de Sell Out
    </div>
    <div class="card-body">
        @if(\Session::has('resultados'))
            @php
                $result=\Session::get('resultados');             
            @endphp
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Esta información se cerrara en 10 seg.
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @foreach ($result as $res)                
                @php
                    $tipo_alert = (is_array($res['error'])) ? 'alert-info' : 'alert-success';
                @endphp
                <div class="alert {{ $tipo_alert }} alert-dismissible fade show" role="alert">
                    {{ $res['archivo'] }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div> 
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ $res['sucess'] }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>                
                @if(is_array($res['error']))
                    @foreach ($res['error'] as $error)
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ $error }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    @endforeach
                @endif
                @if(isset($res['warnings']) && is_array($res['warnings']) && count($res['warnings']) > 0)
                    <div class="alert alert-warning" role="alert">
                        <strong><i class="fas fa-exclamation-triangle"></i> Advertencias (no bloquean la carga):</strong>
                        <ul class="mb-0 mt-2">
                            @foreach ($res['warnings'] as $warn)
                                <li>{{ $warn }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endforeach
        @endif
        
        <form method="post" action="{{url('cargar')}}" enctype="multipart/form-data" id="sellout">
            @csrf
            
            <!-- NUEVO: Campo de fecha de corte -->
            <div class="form-group mb-3">
                <label for="fecha_corte"><strong>Fecha del Corte:</strong></label>
                <input type="date" id="fecha_corte" name="fecha_corte" class="form-control" required 
                       max="{{ date('Y-m-d') }}" style="max-width: 300px;">
                <small class="form-text text-muted">
                    Selecciona la fecha específica del corte de ventas (ej: 15/08/2025 para corte del 15 de agosto)
                </small>
            </div>
            
            <div class="form-group">
                <label><strong>Archivos Excel:</strong></label>
                <div id="dropZone" class="drop-zone">
                    <div class="text-center py-4">
                        <i class="fas fa-cloud-upload-alt fa-3x text-secondary mb-2"></i>
                        <p class="mb-1"><strong>Arrastre y suelte aquí los archivos …</strong></p>
                        <p class="mb-2 text-muted small">o</p>
                        <button type="button" class="btn btn-primary btn-sm" id="btnExaminar">
                            <i class="fas fa-folder-open"></i> Examinar …
                        </button>
                        <input id="excel" name="excel[]" type="file" multiple accept=".xlsx,.xls" style="display:none;">
                    </div>
                </div>
                <small class="form-text text-muted mt-2">
                    Puede arrastrar archivos varias veces desde diferentes carpetas. Cada nueva selección se <strong>agrega</strong> a la lista (no reemplaza). Use la <strong>X</strong> roja para quitar archivos individuales.
                </small>
                <div id="listaArchivos" class="mt-3"></div>
            </div>

            <style>
                .drop-zone {
                    border: 2px dashed #adb5bd;
                    border-radius: 8px;
                    background-color: #f8f9fa;
                    transition: all 0.2s ease;
                    cursor: pointer;
                }
                .drop-zone:hover {
                    background-color: #e9ecef;
                    border-color: #6c757d;
                }
                .drop-zone.drag-over {
                    background-color: #d1ecf1;
                    border-color: #17a2b8;
                    border-style: solid;
                }
                .drop-zone.drag-over i,
                .drop-zone.drag-over p {
                    color: #17a2b8 !important;
                }
            </style>

            <button type="submit" value="Enviar" class="btn btn-success" id="enviar" disabled>
                <i class="fas fa-paper-plane"></i> Enviar <span id="enviarCont"></span>
            </button>
            <button type="button" class="btn btn-outline-secondary" id="limpiarTodos">
                <i class="fas fa-trash"></i> Limpiar archivos
            </button>
        </form>
    </div>
</div>

<!-- Modal de espera igual que antes... -->
<div class="modal" tabindex="-1" role="dialog" id="espera">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header"></div>
            <div class="modal-body">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-md-8">Por favor espere</div>
                        <div class="col-md-4 text-center"><i class='fa fa-spin fa-hourglass'></i></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer"></div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script type="text/javascript">
    $(document).ready(function() {
        setTimeout(function() { 
            $(".alert-success").alert('close');
            $(".alert-success").alert('dispose')
        }, 10000);
        
        $('#SellO').addClass('active');
        $('#SellO').removeClass('collapsed');
        $('#collapsePages').addClass('show');

        var $target = $('html,body'); 
        $target.animate({scrollTop: $target.height()}, 1500);

        $('#cerrar').click(function(){
            $('#RegForm')[0].reset();
            $("html, body").animate({scrollTop: 0}, 1000);
        });
        
        $('#u_pdfs').click(function(){
            $('#carga_pdf').show();
            $('#show_pdf').hide();
            $('#u_show_pdf').hide();
        });
        
        $('#u_doc').click(function(){
            $('#carga_doc').show();
            $('#show_doc').hide();
            $('#u_show_doc').hide();
        });

        // ───── Persistir la fecha en sessionStorage ─────
        // Se mantiene mientras la pestaña esté abierta, se restaura después de cada carga
        var fechaGuardada = sessionStorage.getItem('selloutFechaCorte');
        if (fechaGuardada) {
            $('#fecha_corte').val(fechaGuardada);
        }
        $('#fecha_corte').on('change', function() {
            sessionStorage.setItem('selloutFechaCorte', this.value);
        });

        // ───── Acumular archivos de varias selecciones ─────
        var archivosAcumulados = [];

        function refrescarLista() {
            // Actualizar el input.files con todos los acumulados (para que el form los mande)
            var dt = new DataTransfer();
            archivosAcumulados.forEach(function(f) { dt.items.add(f); });
            document.getElementById('excel').files = dt.files;

            // Actualizar contador del botón Enviar
            $('#enviarCont').text(archivosAcumulados.length > 0 ? '(' + archivosAcumulados.length + ')' : '');
            $('#enviar').prop('disabled', archivosAcumulados.length === 0);

            // Actualizar lista visual
            var $lista = $('#listaArchivos');
            if (archivosAcumulados.length === 0) {
                $lista.html('<small class="text-muted"><em>No hay archivos seleccionados aún.</em></small>');
                return;
            }
            var html = '<div class="card border-light"><div class="card-body p-2">';
            html += '<div class="d-flex justify-content-between mb-2"><strong><i class="fas fa-folder-open text-warning"></i> ' + archivosAcumulados.length + ' archivo(s) listo(s) para enviar</strong></div>';
            html += '<ul class="list-group list-group-flush" style="max-height: 250px; overflow-y: auto;">';
            archivosAcumulados.forEach(function(f, idx) {
                var kb = Math.round(f.size / 1024);
                html += '<li class="list-group-item d-flex justify-content-between align-items-center py-1 px-2" style="font-size: 13px;">' +
                        '<span><i class="fas fa-file-excel text-success mr-1"></i> ' + escapeHtml(f.name) + ' <small class="text-muted">(' + kb + ' KB)</small></span>' +
                        '<button type="button" class="btn btn-sm btn-link text-danger p-0 btn-quitar" data-idx="' + idx + '" title="Quitar"><i class="fas fa-times"></i></button>' +
                        '</li>';
            });
            html += '</ul></div></div>';
            $lista.html(html);
        }

        function escapeHtml(s) {
            return String(s).replace(/[&<>"']/g, function(c) {
                return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
            });
        }

        // Función común para agregar archivos a la lista (desde input o drag&drop)
        function agregarArchivos(fileList) {
            if (!fileList || fileList.length === 0) return;
            var agregados = 0;
            Array.from(fileList).forEach(function(file) {
                // Solo aceptar .xlsx / .xls
                var ext = file.name.toLowerCase().split('.').pop();
                if (ext !== 'xlsx' && ext !== 'xls') return;
                // Evitar duplicados por nombre + tamaño
                var existe = archivosAcumulados.find(function(a) {
                    return a.name === file.name && a.size === file.size;
                });
                if (!existe) {
                    archivosAcumulados.push(file);
                    agregados++;
                }
            });
            refrescarLista();
            return agregados;
        }

        // Click en "Examinar" o en cualquier parte del drop zone → abre file picker
        $('#btnExaminar, #dropZone').on('click', function(e) {
            // Si el click viene del botón Examinar, no propagar al dropZone
            if (e.target.id !== 'excel') {
                document.getElementById('excel').click();
            }
        });

        // Input file (cuando seleccionan archivos via Examinar)
        $('#excel').on('change', function() {
            agregarArchivos(this.files);
            // Resetear el input para permitir re-seleccionar mismos archivos si los quitaron
            this.value = '';
        });

        // ───── Drag & Drop ─────
        var dropZone = document.getElementById('dropZone');

        // Prevenir comportamiento por defecto del navegador (abrir archivos)
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(function(ev) {
            dropZone.addEventListener(ev, function(e) {
                e.preventDefault();
                e.stopPropagation();
            });
        });

        dropZone.addEventListener('dragenter', function() { dropZone.classList.add('drag-over'); });
        dropZone.addEventListener('dragover',  function() { dropZone.classList.add('drag-over'); });
        dropZone.addEventListener('dragleave', function() { dropZone.classList.remove('drag-over'); });
        dropZone.addEventListener('drop', function(e) {
            dropZone.classList.remove('drag-over');
            agregarArchivos(e.dataTransfer.files);
        });

        // También prevenir que el navegador abra archivos si se sueltan FUERA del drop zone
        ['dragover', 'drop'].forEach(function(ev) {
            window.addEventListener(ev, function(e) {
                if (!dropZone.contains(e.target)) {
                    e.preventDefault();
                    e.stopPropagation();
                }
            });
        });

        // Quitar un archivo individual
        $(document).on('click', '.btn-quitar', function() {
            var idx = parseInt($(this).data('idx'), 10);
            archivosAcumulados.splice(idx, 1);
            refrescarLista();
        });

        // Limpiar todos los archivos
        $('#limpiarTodos').click(function() {
            archivosAcumulados = [];
            refrescarLista();
        });

        // Inicializar lista vacía
        refrescarLista();

        $('#sellout').submit(function(event) {
            var fechaCorte = $.trim($('#fecha_corte').val());
            if (!fechaCorte) {
                event.preventDefault();
                alert('Debe seleccionar la fecha del corte');
                $('#fecha_corte').focus();
                return;
            }
            if (archivosAcumulados.length === 0) {
                event.preventDefault();
                alert('Debe seleccionar al menos un archivo Excel');
                return;
            }
            $('#enviar').attr('disabled', true);
            $('#espera').modal({backdrop: 'static', keyboard: false});
            $('#espera').modal('show');
        });
    });
</script>
@endsection