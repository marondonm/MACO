@extends('layouts.admin')

@section('content')

<h1 class="mt-4">SellOut</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">SellOut > Configurar > Consultores</li>
</ol>
    <div class="card mb-4">
        <div class="card-header">
                <i class="fas fa-users"></i>
                Consultores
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
                    </div>
                </div>
                <table id="bootstrap-table" class="table table-hover bootstrap-table" data-url="{{ url('listconsul')}}">
                    <thead>
                        <tr>
                            <th data-field="id" data-visible="false">ID</th>
                            <th data-field="codigo" data-sortable="true" class="text-right">CODIGO</th>
                            <th data-field="ci" data-sortable="true" class="text-right">CEDULA</th>
                            <th data-field="apellidos" data-sortable="true">APELLIDOS</th>
                            <th data-field="nombres" data-sortable="true">NOMBRES</th>
                            <th data-field="nombre_cr" data-sortable="true">COORD. REG.</th>
                            <th data-field="compania" data-sortable="true">COMPAÑIA</th>
                            <th data-field="forma_pago" data-sortable="true">FORMA PAGO</th>
                            <th data-field="id_forma_pago" data-visible="false">IDFP</th>
                            <th data-field="banco" data-visible="false">BANCO</th>
                            <th data-field="cuenta" data-visible="false">CUENTA</th>
                            <th data-field="telefono" data-visible="false">TELEFONO</th>
                            <th data-field="ciudad" data-visible="false">CIUDAD</th>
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
                <h1 class="modal-title text-center" id="titulo"> Agregar Consultor(a)</h1>
            </div>
            <form  id="formconsul"  name="formconsul" method="post" action="{{ url('guardarset') }}">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="form-group col-md-3">
                            <label for="id">Codigo</label>
                            <input type="text" name="codigox" id="codigox" class="form-control" maxlength="10" placeholder="Codigo" required>
                            <input type="hidden" name="idx" id="idx">
                        </div>
                        <div class="form-group col-md-3">
                            <label for="area1">Cedula</label>
                            <input type="number" name="cix" class="form-control" id="cix" placeholder="Cedula" required>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="departamento">Coord. Reg.</label>
                            <select name="coord_r" id="coord_r" required class="form-control">
                                <option value="">--SELECCIONE--</option>
                                @foreach($coord as $cr)
                                    <option value="{{ $cr->id }}"> {{ $cr->nombre_cr }} </option>
                                @endforeach
                            </select>

                        </div>
                        <div class="form-group col-md-3">
                            <label for="compania">Compañia</label>
                            <select name="compania" id="compania" required class="form-control">
                                <option value="">--SELECCIONE--</option>
                                @foreach($companias as $compania)
                                    <option value="{{ $compania->id }}"> {{ $compania->compania }} </option>
                                @endforeach
                            </select>

                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-6">
                            <label for="area1">Nombres</label>
                            <input type="text" name="nombresx" class="form-control" id="nombresx" placeholder="Nombres" maxlength="100" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="area1">Apellidos</label>
                            <input type="text" name="apellidosx" class="form-control" id="apellidosx" placeholder="Apellidos" maxlength="100" required>
                        </div>
                    </div>
                    <hr>
                    <h6 class="text-muted"><i class="fas fa-money-check-alt"></i> Datos de Pago</h6>
                    <div class="row">
                        <div class="form-group col-md-4">
                            <label for="forma_pago">Forma de Pago</label>
                            <select name="forma_pago" id="forma_pago" class="form-control">
                                <option value="">--SELECCIONE--</option>
                                @foreach($formas_pago as $fp)
                                    <option value="{{ $fp->id }}">{{ $fp->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="banco">Banco</label>
                            <input type="text" name="banco" id="banco" class="form-control" maxlength="100" placeholder="Banco (opcional)">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="telefono">Teléfono</label>
                            <input type="text" name="telefono" id="telefono" class="form-control" maxlength="50" placeholder="Teléfono (opcional)">
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-8">
                            <label for="cuenta">Cuenta N°</label>
                            <input type="text" name="cuenta" id="cuenta" class="form-control" maxlength="50" placeholder="Número de cuenta (opcional)">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="ciudad">Ciudad</label>
                            <input type="text" name="ciudad" id="ciudad" class="form-control" maxlength="100" placeholder="Ciudad (opcional)">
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

    var $table = $('.bootstrap-table');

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

    $(document).ready(function() {
        $('#SellO').addClass('active');
        $('#SellO').removeClass('collapsed');
        $('#collapsePages').addClass('show');
        window.operateEvents = {
            'click .edit': function (e, value, row, index) {
                //console.log(row);
                var ci=row.ci.replace('.', '');
                $('#titulo').html('Editar Consultor');
                $('#idx').val(row.id);
                $('#codigox').val(row.codigo);
                $('#cix').val(ci.replace('.', ''));
                $('#nombresx').val(row.nombres);
                $('#apellidosx').val(row.apellidos);
                $("select#coord_r option").each(function(){this.selected = (this.text == row.nombre_cr);});
                $("select#compania option").each(function(){this.selected = (this.text == row.compania);});
                $('#forma_pago').val(row.id_forma_pago || '');
                $('#banco').val(row.banco || '');
                $('#cuenta').val(row.cuenta || '');
                $('#telefono').val(row.telefono || '');
                $('#ciudad').val(row.ciudad || '');
                $('#titulo').html('Editar Consultor');
                $('#RegModal').modal({backdrop: 'static', keyboard: false});
            },
            'click .remove': function (e, value, row, index) {
                //console.log(row);
                swal.fire({
                    title: 'Seguro de eliminar este registro?',
                    html:
                        '<b>'+ row.codigo + " | " + row.nombres + " " + row.apellidos + '</b>' +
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
                            url:  "{{url('consultordel')}}", //archivo que recibe la peticion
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
            //locale: "es-ES",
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
            $('#formconsul')[0].reset();
            $('#RegModal').modal('hide');
        });

        $('#agregar').click(function(){
            $('#titulo').html('Agregar Consultor');
            $('#RegModal').modal({backdrop: 'static', keyboard: false});
        });

        $('#codigox').blur(function(){
            var codx=$('#codigox').val();
            if(codx==""){return;}
            $.ajax({
                type: 'get',
                //dataType: 'json',
                url: "{{url('consultfind')}}",
                data: {codigo:codx},
                async: true,
                success: function (data1) {
                    console.log(data1);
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

        $('#formconsul').submit(function(e){
            e.preventDefault();
            $("#enviar").html("");
            $("#enviar").html('<i class="fas fa-paper-plane"></i> Enviando');
            $("#enviar").attr("disabled",true);
            var idx=$('#idx').val();
            $.ajax({
                type: 'post',
                //dataType: 'json',
                url: "{{url('consultoradd')}}",
                data: $('#formconsul').serialize(),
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
                            //window.location = "cuentas";
                            $("#enviar").html('<i class="fas fa-save"></i> Guardar');
                            $("#enviar").attr("disabled",false);
                            $("#cerrar").trigger("click");
                            $table.bootstrapTable('refresh');
                        });
                    }
                    else
                    {
                        //console.log(data1);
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
                }
            });
        });
    });
</script>
@endsection
