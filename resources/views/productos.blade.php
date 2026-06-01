@extends('layouts.admin')

@section('content')

<h1 class="mt-4">SellOut</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">SellOut > Configurar > Productos</li>
</ol>
    <div class="card mb-4">
        <div class="card-header">
                <i class="fas fa-cubes"></i>
                Productos                               
        </div>
        <div class="card-body">
            <div class="table-responsive" id="TabDat" >
                <div class="toolbar">
                    <!--Here you can write extra buttons/actions for the toolbar-->
                    <div class="col-xs-3">
                        <button type="button" class="btn btn-wd btn-info btn-magnify" id="agregar">
                            <span class="btn-label">
                                <i class="fas fa-plus"></i>
                            </span>
                            Crear Registro
                        </button>
                        <button type="button" class="btn btn-wd btn-warning btn-magnify" id="actualiza">
                            <span class="btn-label">
                                <i class="fas fa-dollar-sign"></i>
                            </span>
                            Actualizar Precios
                        </button>
                        <button type="button" class="btn btn-wd btn-success btn-magnify" id="actualizam" disabled> 
                            <span class="btn-label">
                                <i class="fas fa-dollar-sign"></i>
                            </span>
                            Actualizacion Manual
                        </button>
                        <button type="button" class="btn btn-wd btn-primary btn-magnify" id="actualizap">
                            <span class="btn-label">
                                <i class="fas fa-cubes"></i>
                            </span>
                            Actualizar Productos
                        </button>
                        <button type="button" class="btn btn-wd btn-secondary btn-magnify" id="actualizapm" disabled> 
                            <span class="btn-label">
                                <i class="fas fa-cubes"></i>
                            </span>
                            Actualizacion Manual
                        </button>
                    </div>
                </div>
                <table 
                    id="bootstrap-table"
                    data-show-fullscreen="true"
                    data-url="{{ url('listproductos')}}"
                >
                    <thead>
                        <tr>
                            <th data-field="id" >ID</th>
                            <th data-field="cod_solomon" data-sortable="true">COD SOLOMON</th>
                            <th data-field="cod_mgta" data-sortable="true">COD MGTA</th>
                            <th data-field="ref_prov" data-sortable="true">REF PROV</th>
                            <th data-field="cod_barra" data-sortable="true">COD BARRA</th>
                            <th data-field="cod_barra2" data-visible="false">CB2</th>
                            <th data-field="cod_barra3" data-visible="false">CB3</th>
                            <th data-field="cod_barra4" data-visible="false">CB4</th>
                            <th data-field="cod_barra5" data-visible="false">CB5</th>
                            <th data-field="marca" data-sortable="true">MARCA</th>
                            <th data-field="linea" data-sortable="true">LINEA</th>
                            <th data-field="segmento" data-sortable="true">SEGMENTO</th>
                            <th data-field="id_segmento" data-visible="false">IDSEG</th>
                            <th data-field="producto" data-sortable="true">PRODUCTO</th>
                            <th data-field="pvs" data-sortable="true" class="text-right">PV T $</th>
                            <th data-field="pvm" data-sortable="true" class="text-right">PV M $</th>
                            <th data-field="ml" data-sortable="true" lass="text-right">ML</th>
                            <th data-field="actions" class="td-actions text-center" data-events="operateEvents" data-formatter="operateFormatter">ACCIONES</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
</div>

<div class="modal" tabindex="-1" id="RegModal" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title text-center" id="titulo"> Agregar Producto</h1>
            </div>
            <form  id="formprod"  name="formprod" method="post" action="{{ url('guardarset') }}">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="form-group col-md-3">
                            <label for="id">Cod Solomon</label>
                            <input type="text" name="cod_sol" id="cod_sol" class="form-control" maxlength="20" placeholder="Cod Solomon" required>
                            <input type="hidden" name="idx" id="idx">
                        </div>
                        <div class="form-group col-md-3">
                            <label for="id">Cod Margarita</label>
                            <input type="text" name="cod_mgt" id="cod_mgt" class="form-control" maxlength="20" placeholder="Cod Margarita" required>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="id">Ref Proveedor</label>
                            <input type="text" name="ref_pro" id="ref_pro" class="form-control" maxlength="20" placeholder="Ref Proveedor" required>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="id">Cod Barra</label>
                            <input type="text" name="cod_bar" id="cod_bar" class="form-control" maxlength="20" placeholder="Cod Barra" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-12">
                            <label class="small text-muted"><i class="fas fa-info-circle"></i> Códigos de barra alternativos (versiones anteriores que aún existen en tiendas)</label>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-3">
                            <label for="cod_bar2" class="small">Cod Barra Alt. 2</label>
                            <input type="text" name="cod_bar2" id="cod_bar2" class="form-control" maxlength="20" placeholder="Opcional">
                        </div>
                        <div class="form-group col-md-3">
                            <label for="cod_bar3" class="small">Cod Barra Alt. 3</label>
                            <input type="text" name="cod_bar3" id="cod_bar3" class="form-control" maxlength="20" placeholder="Opcional">
                        </div>
                        <div class="form-group col-md-3">
                            <label for="cod_bar4" class="small">Cod Barra Alt. 4</label>
                            <input type="text" name="cod_bar4" id="cod_bar4" class="form-control" maxlength="20" placeholder="Opcional">
                        </div>
                        <div class="form-group col-md-3">
                            <label for="cod_bar5" class="small">Cod Barra Alt. 5</label>
                            <input type="text" name="cod_bar5" id="cod_bar5" class="form-control" maxlength="20" placeholder="Opcional">
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-4">
                            <label for="id">Marca</label>
                            <select name="marca" id="marca" class="form-control" required>
                                <option value="">Seleccione</option>
                                @foreach($marca as $marc)
                                    <option value="{{ $marc->id }}">{{ $marc->marca }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="id">Linea</label>
                            <select name="linea" id="linea" class="form-control" required>
                                <option value="">Seleccione</option>
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="id">Segmento <small class="text-muted">(solo marcas con incentivo)</small></label>
                            <select name="segmento" id="segmento" class="form-control">
                                <option value="">Sin segmento</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-12">
                             <label for="id">Producto</label>
                            <input type="text" name="product" id="product" class="form-control" maxlength="255" placeholder="Producto" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-4">
                            <label for="id">PV T $</label>
                            <input type="number" name="pvs" id="pvs" class="form-control" min="0" value="0" step="0.01" placeholder="PV TF $" pattern="^\d*(\.\d{0,2})?$" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="id">PV M $</label>
                            <input type="number" name="pvm" id="pvm" class="form-control" min="0" value="0" step="0.01" placeholder="PV MGTA $" pattern="^\d*(\.\d{0,2})?$" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="id">Presentación</label>
                            <input type="text" name="ml" id="ml" class="form-control" maxlength="20" placeholder="ml" required>
                        </div> 
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" id="enviar" class="btn btn-success"><i class="fas fa-save"></i> Guardar</button>
                    <button type="button" class="btn btn-danger btn-fill btn-wd btn-finish pull-right" id="cerrar" ><i class="fas fa-times"></i> Cerrar</button>
                    <div class="clearfix"></div>
                </div>
            </form> 
        </div>
    </div>
</div>

<div class="modal" tabindex="-1" id="ActModal" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title text-center" id="titulo"> Actualizacion Manual</h1>
            </div>
            <form id="formactprod"  name="formactprod" method="post" action="{{url('act_precios')}}" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="form-group col-md-12">
                            @csrf
                            <input id="csv" name="csv" type="file" required="required">                            
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" id="envia2" value="Enviar" class="btn btn-success"><i class="fas fa-paper-plane"></i> Enviar</button>
                    <button type="button" class="btn btn-danger btn-fill btn-wd btn-finish pull-right" id="cerra2" ><i class="fas fa-times"></i> Cerrar</button>
                    <div class="clearfix"></div>
                </div>
            </form> 
        </div>
    </div>
</div>

@endsection

@section('script')
<script type="text/javascript">

    var $table = $('#bootstrap-table');

    function operateFormatter(value, row, index) 
    {
        return [
                '<div class="table-icons">',
                    '<a rel="tooltip" title="Editar" class="btn btn-simple btn-warning btn-icon table-action edit" href="javascript:void(0)">',
                        '<i class="fa fa-edit"></i>',
                    '</a> ',
                    '<a rel="tooltip" title="Eliminar" class="btn btn-simple btn-danger btn-icon table-action remove" href="javascript:void(0)">',
                        '<i class="fas fa-trash"></i>',
                    '</a>',
                '</div>',
        ].join('');
    }

    $(document).ready(function() {   
        $('#SellO').addClass('active');
        $('#SellO').removeClass('collapsed');
        $('#collapsePages').addClass('show');
        $('#actualizam').attr("disabled",true);

        window.operateEvents = 
        {
            'click .edit': function (e, value, row, index) {
                //console.log(row);
                $('#titulo').html('Editar Producto');
                $('#idx').val(row.id);
                $('#cod_sol').val(row.cod_solomon);
                $('#cod_mgt').val(row.cod_mgta);
                $('#ref_pro').val(row.ref_prov);
                $('#cod_bar').val(row.cod_barra);
                $('#cod_bar2').val(row.cod_barra2 || '');
                $('#cod_bar3').val(row.cod_barra3 || '');
                $('#cod_bar4').val(row.cod_barra4 || '');
                $('#cod_bar5').val(row.cod_barra5 || '');
                $("select#marca option").each(function(){this.selected = (this.text == row.marca);});
                $("#marca").change();
                setTimeout(function() {
                       $("select#linea option").each(function(){this.selected = (this.text == row.linea);});
                       $('#segmento').val(row.id_segmento || '');
                }, 700);
                $('#product').val(row.producto);
                $('#pvs').val(row.pvs);
                $('#pvm').val(row.pvm);
                $('#ml').val(row.ml);
                $('#RegModal').modal({backdrop: 'static', keyboard: false});
            },
            'click .remove': function (e, value, row, index) {
                //console.log(row);
                swal.fire({
                    title: 'Seguro de eliminar este registro?',
                    html:
                        '<b>'+ row.cod_solomon + " | " + row.cod_mgta + '<br>' + row.producto + '</b>' +
                        '<br> ' +
                        'esta accion no se puede reversar',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Si, eliminalo!',
                    cancelButtonText: 'No, mantenlo',
                    confirmButtonClass: "btn btn-success ",
                    cancelButtonClass: "btn btn-danger",
                    buttonsStyling: false
                }).then(function(result) {  
                    if(result.value){
                        var csrf_token=$("input[name=_token]").val();
                        var parametros = {
                            "_token": csrf_token,
                            "id" : row.id
                        };
                        //console.log(parametros);
                        $.ajax({
                            data:  parametros,//parametros, //datos que se envian a traves de ajax
                            url:  "{{url('tiendasdel')}}", //archivo que recibe la peticion
                            type: 'post', //método de envio
                            async: true,
                            success:  function (response) { //una vez que el archivo recibe el request lo procesa y lo devuelve
                                if (response.success)
                                {
                                    $("#mensaje").html("");
                                    $table.bootstrapTable('remove', {
                                        field: 'id',
                                        values: [row.id]
                                    });
                                    swal.fire({
                                       title: 'Eliminado!',
                                       text: response.mensaje,
                                       icon: 'success',
                                       confirmButtonClass: "btn btn-success btn-fill",
                                       buttonsStyling: false
                                    })
                                }
                                else
                                {
                                    $("#mensaje").html(response.mensaje);
                                }   
                            },
                            error: function(mensaje) {
                                console.log(mensaje);
                                $("#mensaje").html("Ocurrio un error");
                            }
                        });   
                    } else if (result.dismiss === 'cancel') {
                        swal.fire({
                            title: 'Cancelado',
                            text: 'El registro no se elimino',
                            icon: 'error',
                            confirmButtonClass: "btn btn-info btn-fill",
                            buttonsStyling: false
                        })
                    }
                });
            }
        };

        $table.bootstrapTable({
            toolbar: ".toolbar",
            search: true,
            showDetails: true,
            pagination: true,
            pageSize: 7,
            clickToSelect: false,
            pageList: [7,14,25,50,100],
            formatShowingRows: function(pageFrom, pageTo, totalRows){
                //do nothing here, we don't want to show the text "showing x of y from..."
                return "Registros: " + pageFrom + " al " + pageTo + " de " + totalRows + " en";
            },
            formatRecordsPerPage: function(pageNumber){
                return pageNumber + " filas visibles";
            }
        });

        $(window).resize(function () {
            $table.bootstrapTable('resetView');
        });

        $('#marca').on('change',function()
        {
            var idMarca = $('#marca').val();
            $('#linea').empty();
            $('#linea').html('cargando...');
            $.get("listlineap", {id_m:idMarca})
            .done(function( data ) {
                $("#linea").append('<option selected value="">Seleccione</option>');
                $.each(data,function(key, registro) {
                    $("#linea").append('<option value='+registro.id+'>'+registro.linea+'</option>');
                });
            })
            .fail(function(data) {
                console.log(data);
                alert( "error" );
            });

            // Cargar segmentos de la marca (solo aplican a marcas con incentivo)
            $('#segmento').empty().append('<option value="">Sin segmento</option>');
            $.get("{{url('listsegmentosprod')}}", {id_m:idMarca})
            .done(function( data ) {
                $.each(data,function(key, registro) {
                    $("#segmento").append('<option value='+registro.id+'>'+registro.nombre+'</option>');
                });
            });
        });

        $('#cerrar').click(function()
        {
            $('#formprod')[0].reset();
            $("#marca").find('option:selected').removeAttr("selected");            
            $('#RegModal').modal('hide');
        });

        $('#cerra2').click(function()
        {
            $('#formactprod')[0].reset();
            $('#ActModal').modal('hide');
        });

        $('#agregar').click(function()
        {
            $('#titulo').html('Agregar Producto');
            $('#RegModal').modal({backdrop: 'static', keyboard: false});
        });
        
        $('#actualiza').click(function() //Actualiza Precios
        {            
            $("#actualiza").html('<i class="fas fa-hourglass"></i> Procesando');
            $('#actualiza').attr("disabled",true);
            $.get( "{{url('precios')}}", function(data) {
              if(data.success)
                {                       
                    swal.fire({
                        title: "Precios",
                        text: data.mensaje,
                        icon: "success"
                    }).then(function() {
                        $("#actualiza").html('<i class="fas fa-dollar-sign"></i> Actualizar Precios');
                        $('#actualiza').attr("disabled",false);
                        $table.bootstrapTable('refresh');
                    });
                }
                else
                {
                    //console.log(data1);
                    swal.fire({
                        title: "Precios",
                        html: data.mensaje,
                        icon: "error"
                    }).then(function() {
                        $("#actualiza").html('<i class="fas fa-dollar-sign"></i> Actualizar Precios');
                        $('#actualiza').attr("disabled",true);
                        $('#actualizam').attr("disabled",false);
                    });
                }
            })            
            .fail(function(mensaje) {
                console.log(mensaje);
                swal.fire({
                    title:"Precios",
                    text: "Ocurrio un error durante la actualizacion de precios",
                    icon: "error"
                });
            })                  
        });
        
        $('#actualizap').click(function() //Actualiza Productos
        {            
            $("#actualizap").html('<i class="fas fa-hourglass"></i> Procesando');
            $('#actualizap').attr("disabled",true);
            $.get( "{{url('act_products')}}", function(data) {
              if(data.success)
                {                       
                    swal.fire({
                        title: "Productos",
                        text: data.mensaje,
                        icon: "success"
                    }).then(function() {
                        $("#actualizap").html('<i class="fas fa-cubes"></i> Actualizar Productos');
                        $('#actualizap').attr("disabled",false);
                        $table.bootstrapTable('refresh');
                    });
                }
                else
                {
                    //console.log(data1);
                    swal.fire({
                        title: "Productos",
                        html: data.mensaje,
                        icon: "error"
                    }).then(function() {
                        $("#actualizap").html('<i class="fas fa-cubes"></i> Actualizar Productos');
                        $('#actualizap').attr("disabled",true);
                        $('#actualizapm').attr("disabled",false);
                    });
                }
            })            
            .fail(function(mensaje) {
                console.log(mensaje);
                swal.fire({
                    title:"Productos",
                    text: "Ocurrio un error durante la actualizacion de Productos",
                    icon: "error"
                });
            })                  
        });

        $('#actualizam').click(function(){            
            $('#ActModal').modal({backdrop: 'static', keyboard: false});
        });

        $('#csv').fileinput({
            theme: 'fas',
            language: 'es',
            showUpload: false,
            allowedFileExtensions: ['csv'],
            preferIconicPreview: true, // this will force thumbnails to display icons for following file extensions
            previewFileIconSettings: { // configure your icon file extensions
                'csv': '<i class="fas fa-file-excel text-success"></i>'    
            },
            previewFileExtSettings: { // configure the logic for determining icon file extensions
                'csv': function(ext) {
                    return ext.match(/(csv)$/i);
                }
            }
        });

        $('#formprod').submit(function(e){
            e.preventDefault();
            $("#enviar").html("");
            $("#enviar").html('<i class="fas fa-paper-plane"></i> Enviando');
            $("#enviar").attr("disabled",true);
            var idx=$('#idx').val();
            $.ajax({ 
                type: 'post', 
                url: "{{url('productadd')}}", 
                data: $('#formprod').serialize(),
                async: true, 
                success: function (data1) {  
                    console.log(data1);                  
                    if(data1.success)
                    {                       
                        swal.fire({
                            title: (idx=='')?"Agregar":"Editar",
                            text: data1.mensaje,
                            icon: "success"
                        }).then(function() {                            
                            $("#enviar").html('<i class="fas fa-save"></i> Guardar');
                            $("#enviar").attr("disabled",false);
                            $("#cerrar").trigger("click");
                            $table.bootstrapTable('refresh');
                        });
                    }
                    else
                    {
                        swal.fire({
                            title: (idx=="")?"Agregar":"Editar",
                            text: data1.mensaje,
                            icon: "error"
                        });
                    }
                }, 
                error: function(mensaje) {
                    console.log(mensaje);
                    swal.fire({
                        title: (idx=="")?"Agregar":"Editar",
                        text: "Ocurrio un error durante el almacenamiento de datos",
                        icon: "error"
                    });
                    $("#enviar").html('<i class="fas fa-save"></i> Guardar');
                    $("#enviar").attr("disabled",false);
                }
            });
        });

        $('#formactprod').submit(function(e){
            e.preventDefault();
            $("#envia2").html("");
            $("#envia2").html('<i class="fas fa-paper-plane"></i> Enviando');
            $("#envia2").attr("disabled",true);

            var formData = new FormData(document.getElementById("formactprod"));
            formData.append("dato", "valor");
            $.ajax({
                url: "{{url('act_precios')}}",
                type: "post",
                dataType: "html",
                data: formData,
                cache: false,
                contentType: false,
                processData: false
            })
            .done(function(data1){
                data1=JSON.parse(data1);
                console.log(data1);                  
                if(data1.success)
                {                       
                    swal.fire({
                        title: "Productos",
                        text: data1.mensaje,
                        icon: "success"
                    }).then(function() {
                        $("#envia2").html('<i class="fas fa-save"></i> Guardar');
                        $("#envia2").attr("disabled",false);
                        $('#actualiza').attr("disabled",false);
                        $('#actualizam').attr("disabled",true);
                        $("#cerra2").trigger("click");
                        $table.bootstrapTable('refresh');
                    });
                }
                else
                {
                    //console.log(data1);
                    swal.fire({
                        title: "Productos",
                        text: data1.mensaje,
                        icon: "error"
                    });
                }
            })
            .fail(function() {
                console.log(mensaje);
                swal.fire({
                    title:"Productos",
                    text: "Ocurrio un error durante el almacenamiento de datos",
                    icon: "error"
                });
            })
        });

    });
</script>
@endsection