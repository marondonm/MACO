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
            @endforeach
        @endif
        <form method="post" action="{{url('cargar')}}" enctype="multipart/form-data" id="sellout">
        @csrf
        <input id="excel" name="excel[]" type="file" required="required" multiple>
        <br><br>
        <button type="submit" value="Enviar" class="btn btn-success" id="enviar" ><i class="fas fa-paper-plane"></i> Enviar</button>
    </form>
    </div>
</div>

<div class="modal" tabindex="-1" role="dialog" id="espera">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">                
            </div>
            <div class="modal-body">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-md-8">
                            Por favor espere
                        </div>
                        <div class="col-md-4 text-center"> 
                            <i class='fa fa-spin fa-hourglass'></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">                
            </div>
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

        $('#excel').fileinput({
            theme: 'fas',
            language: 'es',
            showUpload: false,
            allowedFileExtensions: ['xlsx'],
            preferIconicPreview: true, // this will force thumbnails to display icons for following file extensions
            previewFileIconSettings: { // configure your icon file extensions
                'xls': '<i class="fas fa-file-excel text-success"></i>'    
            },
            previewFileExtSettings: { // configure the logic for determining icon file extensions
                'xls': function(ext) {
                    return ext.match(/(xls|xlsx)$/i);
                }
            }
        });

        
        $('#sellout').submit(function( event ) {
            var fileInput = $.trim($('#excel').val());            
            if (!fileInput || fileInput == '') 
            {
                event.preventDefault();
                return;                
            }
            $('#enviar').attr('disabled',true);   
            $('#espera').modal({backdrop: 'static', keyboard: false});
            $('#espera').modal('show');
        });


});
</script>
@endsection