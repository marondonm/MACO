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
        <form id="RegForm" name="RegForm" method="" action="#" enctype="multipart/form-data">
            @csrf
            <div class="row">
                <div class="form-group col-md-3">
                    <label for="area">Cod Prov</label>  
                    <input type="text" name="codigo" id="codigo" class="form-control" value="{{ $registro[0]->CODIGO }}" maxlength="20" required>
                    <input type="hidden" name="id" id="id" value="{{ $registro[0]->ID }}">
                    <input type="hidden" name="feven" id="feven" value="{{ $registro[0]->FECHAE }}">
                    <input type="hidden" name="regist" id="regist" value="{{ $registro[0]->REG }}">
                </div>
                <div class="form-group col-md-3">
                    <label for="departamento">Marca</label>  
                    <select name="marca" id="marca" required class="form-control">
                        <option value="">--SELECCIONE--</option>
                        @foreach($marcas as $marc)
                            @php
                                $seleccion = ($marc->id==$registro[0]->ID_MARCA)?'Selected':'';
                            @endphp
                            <option value="{{ $marc->id }}" {{ $seleccion }}> {{ $marc->marca }} </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-3">
                    <label for="area">Registro</label>  
                    <input type="text" name="registro" id="registro" class="form-control" value="{{ $registro[0]->REG }}" maxlength="100" required>
                </div>
                <div class="form-group col-md-3">
                    <label for="area">Fecha Registro</label>  
                    <input type="date" name="freg" id="freg" class="form-control" value="{{ $registro[0]->FECHA }}" required>
                </div>
            </div>
            <div class="row">
                <div class="form-group col-md-3">
                    <label for="area">Expediente</label>  
                    <input type="text" name="expe" id="expe" class="form-control" value="{{ $registro[0]->EXP }}" maxlength="40" >
                </div>
                <div class="form-group col-md-3">
                    <label for="area">CPE</label>  
                    <input type="text" name="cpe" id="cpe" class="form-control" value="{{ $registro[0]->CPE }}" maxlength="50">
                </div>
                <div class="form-group col-md-3">
                    <label for="area">Fecha Exp</label>  
                    <input type="date" name="fexp" id="fexp" class="form-control" value="{{ $registro[0]->FECHAVCPE }}">
                </div>
                <div class="form-group col-md-3">
                    <label for="departamento">Estatus</label>  
                    <select name="status" id="status" required class="form-control" required>
                        <option value="">--SELECCIONE--</option>
                        @foreach($status as $sta)
                            @php
                                $selec = ($sta->id==$registro[0]->ID_STATUS)?'Selected':'';
                            @endphp
                            <option value="{{ $sta->id }}" {{ $selec }}> {{ $sta->status}} </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="row">
                <div class="form-group col-md-4">
                    <label for="area">Cod Solomon</label>  
                    <input type="text" name="cod_s" id="cod_s" class="form-control" value="{{ $registro[0]->COD_SOLOMON }}" maxlength="50">
                </div>
                <div class="form-group col-md-4">
                    <label for="area">Fecha Vencimineto</label>  
                    <input type="date" name="fven" id="fven" class="form-control" value="{{ $registro[0]->FECHAE }}">
                </div>
                <div class="form-group col-md-4">
                    <label for="area">ILN</label>  
                    <input type="text" name="iln" id="iln" class="form-control" value="{{ $registro[0]->ILN }}" maxlength="50">
                </div>
            </div>
            <div class="row">
                <div class="form-group col-md-3">
                    <label for="fab1">Fabricante 1</label>  
                    <input type="text" name="fab1" id="fab1" class="form-control" value="{{ $registro[0]->FABRICANTE1 }}" maxlength="50">
                </div>
                <div class="form-group col-md-3">
                    <label for="fab2">Fabricante 2</label>  
                    <input type="text" name="fab2" id="fab2" class="form-control" value="{{ $registro[0]->FABRICANTE2 }}" maxlength="50">
                </div>
                <div class="form-group col-md-3">
                    <label for="fab3">Fabricante 3</label>  
                    <input type="text" name="fab3" id="fab3" class="form-control" value="{{ $registro[0]->FABRICANTE3 }}" maxlength="50">
                </div>
                <div class="form-group col-md-3">
                    <label for="departamento">SET</label>
                    <br>
                    <select name="codset[]" id="codset" class="form-control" multiple="multiple">
                        @php
                            $cod_set=(isset($registro[0]->codset))?json_decode($registro[0]->codset):'';
                            if(!is_array($cod_set)){
                                $cod_set=['x'=>0];
                            }
                        @endphp
                        <option value="">--SELECCIONE--</option>
                        @foreach($sets as $set)
                            <option value="{{ trim($set->codset) }}" {{(in_array($set->codset, $cod_set))?"selected":"" }}> {{ trim($set->codset)."-".$set->descripcion }} </option>
                        @endforeach
                    </select>
                    
                </div>
            </div>
            <div class="row">
                <div class="form-group col-md-9">
                    <label for="area">Desc. Factura</label>  
                    <input type="text" name="desc_f" id="desc_f" class="form-control"value="{{ $registro[0]->PRODUCTO1 }}" maxlength="300">
                </div>
                <div class="form-group col-md-3">
                    <label for="fab1">Contenido</label>  
                    <input type="text" name="content" id="content" class="form-control" value="{{ $registro[0]->CONTENIDO }}" maxlength="100">
                </div>
            </div> 
            <div class="row">
                <div class="form-group col-md-6">
                    <label for="fab2">Desc. Registro</label>  
                    <input type="text" name="desc_r" id="desc_r" class="form-control" value="{{ $registro[0]->PRODUCTO2 }}" maxlength="300">
                </div>
                <div class="form-group col-md-6">
                    <label for="fab3">Observacion</label>  
                    <input type="text" name="observ" id="observ" class="form-control" value="{{ $registro[0]->OBSERVACION }}" maxlength="200">
                </div>
                
            </div>
            <div class="row">                
                @php
                    $styled="";
                    $stylep="";
                @endphp
                @if($docs[0]->docx != '')
                    @php
                        $styled="style=display:none;";
                    @endphp
                    <div class="form-group col-md-3" id="show_doc">
                        <a href="{{ $docs[0]->docx }}" class="form-control btn btn-success" id="etiquetas"><i class="fas fa-eye"></i> Etiqueta</a>
                    </div>
                    <div class="form-group col-md-3" id="u_show_doc">                            
                        <button type="button" class="form-control btn btn-warning" id="u_doc">
                            <i class="fas fa-retweet"></i>
                            Actualizar Etiqueta
                        </button>
                    </div>
                @endif
                <div class="form-group col-md-6" id="carga_doc" {{ $styled }}>
                    <label>Etiqueta</label>
                    <input id="file-doc" name="file-doc" type="file">
                </div>
                @if($docs[0]->pdfx != '')
                    @php
                        $stylep="style=display:none;";
                    @endphp
                    <div class="form-group col-md-3" id="show_pdf">                            
                        <a target="_blank" href="{{ $docs[0]->pdfx }}" class="form-control btn btn-info" id="pdfs">
                            <i class="fas fa-eye"></i> 
                            PDF
                        </a>
                    </div>
                    <div class="form-group col-md-3" id="u_show_pdf">                            
                        <button type="button" class="form-control btn btn-warning" id="u_pdfs">
                            <i class="fas fa-retweet"></i>
                            Actualizar PDF
                        </button>
                    </div>
                @endif
                <div class="form-group col-md-6" id="carga_pdf" {{ $stylep }}>
                    <label>PDF</label>
                    <input id="file-pdf" name="file-pdf" type="file">
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" id="addReg" class="btn btn-primary">
                    <i class="fas fa-save"></i> 
                    Guardar
                </button>
                <button type="button" class="btn btn-danger btn-fill btn-wd btn-finish pull-right" id="cerrar" >
                    <i class="fas fa-window-close "></i> 
                    Limpiar
                </button>
                <div class="clearfix"></div>
            </div>   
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

        $('#file-doc').fileinput({
            theme: 'fas',
            language: 'es',
            showUpload: false,
            allowedFileExtensions: ['docx'],
            @if(trim($docs[0]->docx)!="")
            initialPreviewAsData: true,
            initialPreview: [
                "{{ url($docs[0]->docx) }}",
            ],
            initialPreviewConfig: [
               {type: "docx", caption: "{{ $registro[0]->CODIGO }}.docx", key: 1} 
            ],
            preferIconicPreview: true, // this will force thumbnails to display icons for following file extensions
            previewFileIconSettings: { // configure your icon file extensions
                'doc': '<i class="fas fa-file-word text-success"></i>'    
            },
            previewFileExtSettings: { // configure the logic for determining icon file extensions
                'doc': function(ext) {
                    return ext.match(/(doc|docx)$/i);
                }
            }
            @endif
        });
        
        $('#file-pdf').fileinput({
            theme: 'fas',
            language: 'es',
            showUpload: false,
            allowedFileExtensions: ['pdf'],
            @if(trim($docs[0]->pdfx)!="")
            initialPreviewAsData: true,
            initialPreview: [
                "{{ url($docs[0]->pdfx) }}",
            ],
            initialPreviewConfig: [
               {type: "pdf", caption: "{{ $registro[0]->REG }}.pdf", key: 1} 
            ]
            @endif
        });

        $("#codset").select2({
            theme: "classic",
            placeholder: "Seleccione el SET",
            allowClear: true
        });

        $("#RegForm").submit(function(e){
            e.preventDefault();
            $("#addReg").html("");
            $("#addReg").html('<i class="fas fa-paper-plane"></i> Enviando');
            $("#addReg").attr("disabled",true);
            var formData = new FormData(document.getElementById("RegForm"));
            var ids=$('#id').val();
            $.ajax({ 
                url: "{{url('guardareg')}}",
                type: 'post', 
                dataType: 'json',
                data: formData,
                cache: false,
                contentType: false,
                processData: false, 
                success: function (data1) {                                        
                    //console.log(data1);
                    if(data1.success)
                    {                       
                        swal.fire({
                            title: (ids=='')?"Agregar":"Editar",
                            text: data1.mensaje,
                            icon: "success"
                        }).then(function() {
                            window.location = "registros";
                            /*$("#addReg").html('<i class="fas fa-save"></i> Guardar');
                            $("#addReg").attr("disabled",false);
                            $("#cerrar").trigger("click");*/
                        });
                    }
                    else
                    {
                        console.log(data1);
                        swal.fire({
                            title: (ids=="")?"Agregar":"Editar",
                            text: data1.mensaje,
                            icon: "error"
                        });
                    }
                }, 
                error: function(mensaje) {
                    console.log(mensaje);
                    swal.fire({
                            title: (ids=="")?"Agregar":"Editar",
                            text: "Ocurrio un error durante el procesamiento de datos",
                            icon: "error"
                        });
                }
            });
        });
});
</script>
@endsection