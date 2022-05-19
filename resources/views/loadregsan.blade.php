@extends('layouts.admin')

@section('content')

<h1 class="mt-4">Registro Sanitario</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">Registro sanitario > Carga Masiva</li>
</ol>
<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-upload mr-1"></i>
        Carga Masiva
    </div>
    <div class="card-body">
        @if(\Session::has('resultados'))
        @php
         $res=\Session::get('resultados');
         //dd($res);
        @endphp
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
        @endif
        <form method="post" action="{{url('importar')}}" enctype="multipart/form-data">
        @csrf
        <input id="excel" name="excel" type="file" required="required">
        <br><br>
        <button type="submit" value="Enviar" class="btn btn-success"><i class="fas fa-paper-plane"></i> Enviar</button>
    </form>
    </div>
</div>

@endsection

@section('script')
<script type="text/javascript">

    $(document).ready(function() {   
        $('#RegSan').addClass('active');
        $('#RegSan').removeClass('collapsed');
        $('#collapseLayouts').addClass('show');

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
            allowedFileExtensions: ['xls', 'xlsx'],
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

});
</script>
@endsection