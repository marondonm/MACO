@extends('layouts.admin')

@section('content')

<h1 class="mt-4">SellOut</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">SellOut > Tiendas</li>
</ol>
    <div class="card mb-4">
        <div class="card-header">
                <i class="fas fa-university"></i>
                Tiendas                               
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
                            Crear Tienda
                        </button>
                    </div>
                </div>
                <table 
                    id="bootstrap-table"
                    data-show-fullscreen="true"
                    data-url="{{ url('listtienda')}}"
                >
                    <thead>
                        <tr>
                            <th data-field="id" data-visible="false">ID</th>
                            <th data-field="codigo" data-sortable="true">CODIGO</th>
                            <th data-field="tienda" data-sortable="true">TIENDA</th>
                            <th data-field="cadena" data-sortable="true">CADENA</th>
                            <th data-field="region" data-sortable="true">REGIÓN</th>
                            <th data-field="coord_reg" data-sortable="true">COORDINADOR REGIONAL</th>
                            <th data-field="id_coor_reg" data-visible="false">IDCR</th>
                            <th data-field="actions" class="td-actions text-center" data-events="operateEvents" data-formatter="operateFormatter">ACCIONES</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
</div>

<div class="modal" tabindex="-1" id="RegModal" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title text-center" id="titulo"> Agregar Tienda</h1>
            </div>
            <form  id="formtienda"  name="formtienda" method="post" action="#">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="form-group col-md-6">
                            <label for="id">Codigo</label>
                            <input type="text" name="codigox" id="codigox" class="form-control" maxlength="10" placeholder="Codigo" required>
                            <input type="hidden" name="idx" id="idx">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="id">Region</label>
                            <select name="region" id="region" class="form-control" required>
                                <option value="">Seleccione</option>
                                @foreach($regiones as $region)
                                    <option value="{{$region->id}}">{{$region->region}}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-6">
                            <label for="cadena">Cadena</label>
                            <select name="cadena" id="cadena" class="form-control" required>
                                <option value="">Seleccione</option>
                                @foreach($cadenas as $cadena)
                                    <option value="{{$cadena->id}}">{{$cadena->cadena}}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="departamento">Tienda</label>
                            <input type="text" name="tiendax" id="tiendax" class="form-control" maxlength="255" placeholder="Nombre de la tienda" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-12">
                            <label for="coord_reg">Coordinador Regional (Gerente)</label>
                            <select name="coord_reg" id="coord_reg" class="form-control">
                                <option value="">-- Sin asignar --</option>
                                @foreach($coordinadores as $cr)
                                    <option value="{{$cr->id}}">{{ trim($cr->nombre_cr) }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted">El gerente regional que supervisa esta tienda. Se usa para los reportes de cobertura y validación de cuotas.</small>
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

@endsection

@section('script')
<script type="text/javascript">

    var $table = $('#bootstrap-table');

    function operateFormatter(value, row, index) {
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

    function ubicacionFormatter(value,row,index){
        return (value=="MG")?'Margarita':(value=="TF")?'Tierra Firme':'-';
    }

    $(document).ready(function() {   
        $('#SellO').addClass('active');
        $('#SellO').removeClass('collapsed');
        $('#collapsePages').addClass('show');

        window.operateEvents = {
            'click .edit': function (e, value, row, index) {
                //console.log(row);
                $('#titulo').html('Editar Tienda');
                $('#idx').val(row.id);
                $('#codigox').val(row.codigo);
                $('#tiendax').val(row.tienda);
                $("select#region option").each(function(){this.selected = (this.text == row.region);});
                $("select#cadena option").each(function(){this.selected = (this.text == row.cadena);});
                $('#coord_reg').val(row.id_coor_reg || '');
                $('#RegModal').modal({backdrop: 'static', keyboard: false});
            },
            'click .remove': function (e, value, row, index) {
                //console.log(row);
                swal.fire({
                    title: 'Seguro de eliminar este registro?',
                    html:
                        '<b>'+ row.codigo + " | " + row.tienda + '</b>' +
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

        $('#cerrar').click(function(){
            $('#formtienda')[0].reset();
            $('#idx').val('');
            $('#RegModal').modal('hide');
        });

        $('#agregar').click(function(){
            $('#titulo').html('Agregar Tienda');
            $('#RegModal').modal({backdrop: 'static', keyboard: false});
        });

        $('#codigox').blur(function(){
            var codx=$('#codigox').val();
            if(codx==""){return;}
            $.ajax({ 
                type: 'get', 
                //dataType: 'json', 
                url: "{{url('tiendafind')}}", 
                data: {codigo:codx},
                async: true, 
                success: function (data1) {  
                    //console.log(data1);                  
                    if(data1 > 0)
                    {                       
                        swal.fire({
                            title: "CODIGO",
                            text: 'Este codigo ya ha sido asignado, verifique por favor!!!',
                            icon: "error"
                        }).then(function() {
                            $('#codigox').val('').delay(3000).focus();
                            //$('#codigox').focus();
                        });
                    }
                }, 
                error: function(mensaje) {
                    console.log(mensaje);
                    swal.fire({
                            title: "Codigo",
                            text: "Ocurrio un error durante el proceso de datos",
                            icon: "error"
                        });
                }
            });
        });

        $('#formtienda').submit(function(e){
            e.preventDefault();
            $("#enviar").html("");
            $("#enviar").html('<i class="fas fa-paper-plane"></i> Enviando');
            $("#enviar").attr("disabled",true);
            var idx = $('#idx').val();
            $.ajax({ 
                type: 'post',  
                url: "{{url('tiendasadd')}}", 
                data: $('#formtienda').serialize(),
                async: true, 
                success: function (data1) 
                {                   
                    if(data1.success)
                    {                       
                        swal.fire({
                            title: (idx=='')?"Agregar":"Editar",
                            text: data1.mensaje,
                            icon: "success"
                        }).then(function() {
                            //window.location = "cuentas";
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
                    swal.fire({
                            title: (idx=="")?"Agregar":"Editar",
                            text: "Ocurrio un error durante el almacenamiento de datos",
                            icon: "error"
                        });
                }
            });
        });
    });
</script>
@endsection