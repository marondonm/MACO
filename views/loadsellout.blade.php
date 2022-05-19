@extends('layouts.admin')

@section('content')

<h1 class="mt-4">Registro Sanitario</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">Registro Sanitario > Agregar</li>
</ol>
<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-table mr-1"></i>
        Registros Sanitarios
    </div>
    <div class="card-body">
        <form method="post" action="{{url('cargar')}}" enctype="multipart/form-data">
        @csrf
        <label>Excel</label>
        <input id="excel" name="excel" type="file">
        <br><br>
        <input type="submit" value="Enviar" style="padding: 10px 20px;">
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