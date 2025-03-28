@extends('layouts.admin')

@section('content')

<h1 class="mt-4">SellOut</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">SellOut > Venta del Consultor(a)</li>
</ol>
    <div class="card mb-4">
        <div class="card-header" id="titulo">
                <i class="fas fa-user"></i>
                {{ $res[0]->consultor }}                               
        </div>
        <div class="card-body">
            <div class="table-responsive" id="TabDat" >
               <div class="toolbar">
                    <a class="btn btn-success" id="exporta" href="{{url('com_pto_cons')}}"><i class="fa fa-arrow-left"></i> Volver</a>
                </div>
                <table id="bootstrap-table" data-show-fullscreen="true">
                    <thead>
                        <tr>
                            <th data-field="id" data-visible="false">ID</th>
                            <th data-field="cod_solomon" data-sortable="true">SOLOMON</th>
                            <th data-field="cod_mgta" data-sortable="true">MARGARITA</th>
                            <th data-field="ref_prov" data-sortable="true">REFPROV</th>
                            <th data-field="cod_barra" data-sortable="true">CODBARRA</th>
                            <th data-field="producto" data-sortable="true">PRODUCTO</th>
                            <th data-field="pvs" data-sortable="true">PV $</th>
                            <th data-field="und_vendidas" data-sortable="true">UND VENDIDAS</th>
                            <th data-field="s_vendidos" class="text-right" data-sortable="true">$ VENDIDOS</th>
                            <th data-field="comision_s" class="text-right" data-sortable="true">COMISION $</th>
                            <th data-field="tienda" data-sortable="true">TIENDA</th>
                            <th data-field="actions" class="td-actions text-center" data-events="operateEvents" data-formatter="operateFormatter">ACCIONES</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($res as $r)
                        <tr>
                            <td>{{$r->id}}</td>                            
                            <td>{{$r->cod_solomon}}</td>
                            <td>{{$r->cod_mgta}}</td>
                            <td>{{$r->ref_prov}}</td>
                            <td>{{$r->cod_barra}}</td>
                            <td>{{$r->producto}}</td>
                            <td>{{$r->pvs}}</td>
                            <td>{{$r->und_vendidas}}</td>
                            <td>{{$r->s_vendidos}}</td>
                            <td>{{$r->comision_s}}</td>
                            <td>{{$r->tienda}}</td>
                            <td></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
</div>

<div class="modal" tabindex="-1" id="RegModal" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title text-center" id="titulo"> Agregar Consultor(a)</h1>
            </div>
            <form  id="formsellout"  name="formsellout" method="post" action="{{ url('guardarset') }}">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="form-group col-md-4">
                            <label for="id">Codigo Solomon</label>
                            <input type="text" name="codigos" id="codigos" class="form-control" maxlength="10" placeholder="Codigo" readonly>
                            <input type="hidden" name="idx" id="idx">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="id">Codigo Margarita</label>
                            <input type="text" name="codigom" id="codigom" class="form-control" maxlength="10" placeholder="Codigo" readonly>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="id">Ref Proveedor</label>
                            <input type="text" name="refpro" id="refpro" class="form-control" maxlength="10" placeholder="Ref Prov" readonly>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="id">Cod Barra</label>
                            <input type="text" name="codbarra" id="codbarra" class="form-control" maxlength="10" placeholder="Cod Barra" readonly>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="id">PV $</label>
                            <input type="number" name="pvs" id="pvs" class="form-control" maxlength="10" step="0.01" placeholder="PV $" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-8">
                            <label for="departamento">Producto</label>                                 
                            <input type="text" name="prod" id="prod" class="form-control" readonly>    
                        </div>
                        <div class="form-group col-md-2">
                            <label for="departamento">U. Vend</label>                                 
                            <input type="number" name="und_vendidas" id="und_vendidas" class="form-control" required>    
                        </div>
                        <div class="form-group col-md-2">
                            <label for="id">$ Vendidos</label>
                            <input type="text" name="s_vendidos" id="s_vendidos" class="form-control" maxlength="10" step="0.01" placeholder="PV $" readonly>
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

    function calculo() 
    {
        var precio = $('#pvs').val();
        precio = precio.replace(",",".");
        var total = $('#und_vendidas').val() * precio;
        $('#s_vendidos').val(total.toFixed(2));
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
                $('#codigos').val(row.cod_solomon);
                $('#codigom').val(row.cod_mgta);
                $('#refprov').val(row.ref_prov);
                $('#codbarra').val(row.codbarra);
                $('#prod').val(row.producto);
                $('#pvs').val(row.pvs);
                $('#und_vendidas').val(row.und_vendidas);
                $('#s_vendidos').val(row.s_vendidos);
                $('#RegModal').modal({backdrop: 'static', keyboard: false});
            },
            'click .remove': function (e, value, row, index) {
                //console.log(row);
                swal.fire({
                    title: 'Seguro de eliminar este registro?',
                    html:'<b>' + $('#titulo').html() + '<b><br>' +
                        '<b>'+ row.producto + " | " + row.tienda + '</b>' +
                        '<br> ' +
                        '<span class="text-danger">esta accion no se puede reversar</span>',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Si, eliminalo!',
                    cancelButtonText: 'No, mantenlo',
                    confirmButtonClass: "btn btn-success mr-1",
                    cancelButtonClass: "btn btn-danger",
                    buttonsStyling: false
                }).then(function(result) {  
                    if(result.value){
                        var csrf_token=$("input[name=_token]").val();
                        var parametros = {
                            "_token": csrf_token,
                            "id" : row.id,
                            "opc": 1
                        };
                        //console.log(parametros);
                        $.ajax({
                            data:  parametros,//parametros, //datos que se envian a traves de ajax
                            url:  "{{url('sellout_change')}}", //archivo que recibe la peticion
                            type: 'post', //método de envio
                            async: true,
                            success:  function (response) { //una vez que el archivo recibe el request lo procesa y lo devuelve
                                if (response.success)
                                {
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
                                   swal.fire({
                                        title: 'Error',
                                        text: response.mensaje,
                                        icon: 'error',
                                        confirmButtonClass: "btn btn-info btn-fill",
                                        buttonsStyling: false
                                    })
                                }   
                            },
                            error: function(mensaje) {
                                console.log(mensaje);
                                swal.fire({
                                        title: 'Error',
                                        text: 'Ocurrio un error',
                                        icon: 'error',
                                        confirmButtonClass: "btn btn-info btn-fill",
                                        buttonsStyling: false
                                    })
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
            $('#formsellout')[0].reset();
            $('#idx').val('');
            $('#RegModal').modal('hide');
        });


        $('#pvs').change(function(){
            calculo();
        });

        $('#und_vendidas').change(function(){
            calculo();
        });

        $('#formsellout').submit(function(e){
            e.preventDefault();
            $("#enviar").html("");
            $("#enviar").html('<i class="fas fa-paper-plane"></i> Enviando');
            $("#enviar").attr("disabled",true);
            $.ajax({ 
                type: 'post',  
                url: "{{url('sellout_change')}}", 
                data: $('#formsellout').serialize() + '&opc=2',
                async: true, 
                success: function (data1) 
                {                   
                    if(data1.success)
                    {                       
                        swal.fire({
                            title: "Editar",
                            text: data1.mensaje,
                            icon: "success"
                        }).then(function() {                            
                            location.reload();
                        });
                    }
                    else
                    {
                        swal.fire({
                            title: "Editar",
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
                }
            });
        });
    });
</script>
@endsection