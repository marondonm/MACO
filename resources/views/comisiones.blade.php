@extends('layouts.admin')

@section('content')

<h1 class="mt-4">SellOut</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">SellOut > Configurar > Comisiones</li>
</ol>
    <div class="card mb-4">
        <div class="card-header">
                <i class="fas fa-dollar-sign"></i>
                Comisiones
        </div>
        <div class="card-body">
            <div class="table-responsive" id="TabDat" >
                <div class="toolbar">
                    <button class="btn btn-success" id="calc_comision">Calcular Comisiones</button>
                    <button class="btn btn-primary" id="update_prod_com">Actualizar Productos Comisiones</button>
                    <div class="col-xs-3">

                    </div>
                </div>
                <table
                    id="bootstrap-table"
                    data-show-fullscreen="true"
                    data-show-refresh="true"
                    data-url="{{ url('listcomi')}}"
                >
                    <thead>
                        <tr>
                            <th data-field="id" data-visible="false">ID</th>
                            <th data-field="tipo_t" data-visible="false">Tipo TF</th>
                            <th data-field="tipo_m" data-visible="false">Tipo Mg</th>
                            <th data-field="cod_solomon" data-sortable="true">COD SOLOMON</th>
                            <th data-field="cod_mgta" data-sortable="true">COD MGTA</th>
                            <th data-field="producto" data-sortable="true">PRODUCTO</th>
                            <th data-field="ml" data-sortable="true" class="text-right">ML</th>
                            <th data-field="comisiontf" class="text-right">COM TF</th>
                            <th data-field="comisionmg" class="text-right">COM MG</th>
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
                <h1 class="modal-title text-center" id="titulo"> Agregar Tasa</h1>
            </div>
            <form  id="formtasa"  name="formtasa" method="post" action="#">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="idx" id="idx">
                    <div class="row">
                        <div class="form-group col-md-2">
                            <label for="id">Cod Solomon</label>
                            <input type="text" name="codsol" id="codsol" class="form-control"  placeholder="Cod Solomon" readonly>
                        </div>
                        <div class="form-group col-md-2">
                            <label for="id">Cod Mgta</label>
                            <input type="text" name="codmgt" id="codmgt" class="form-control"  placeholder="Cod Mgta" readonly>
                        </div>
                        <div class="form-group col-md-8">
                            <label for="id">Producto</label>
                            <input type="text" name="prod" id="prod"  class="form-control"  placeholder="Producto" readonly>
                        </div>
                    </div>
                    <div class="row">
                        <div class="form-group col-md-2">
                            <label for="id">Presentacion</label>
                            <input type="text" name="mlx" id="mlx" style="text-align:right;" class="form-control"  placeholder="Presentacion" readonly>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="id">Comision T.F.</label>
                            <input type="text" name="comtf" id="comtf" style="text-align:right;" class="form-control"  placeholder="Comision" required>
                        </div>
                        <div class="form-group col-md-2">
                            <label for="">Tipo</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="com_tf" id="com_tf1" value="p" checked>
                                <label class="form-check-label" for="com_tf1">
                                  Porcentaje
                                </label>
                              </div>
                              <div class="form-check">
                                <input class="form-check-input" type="radio" name="com_tf" id="com_tf2" value="m">
                                <label class="form-check-label" for="com_tf2">
                                  Monto
                                </label>
                              </div>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="id">Com Mgta.</label>
                            <input type="text" name="commg" id="commg" style="text-align:right;" class="form-control"  placeholder="Comision" required>
                        </div>
                        <div class="form-group col-md-2">
                            <label for="">Tipo</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="com_mgt" id="com_mgt1" value="p" checked>
                                <label class="form-check-label" for="com_mgt1">
                                  Porcentaje
                                </label>
                              </div>
                              <div class="form-check">
                                <input class="form-check-input" type="radio" name="com_mgt" id="com_mgt2" value="m">
                                <label class="form-check-label" for="com_mgt2">
                                  Monto
                                </label>
                              </div>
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

<div class="modal" tabindex="-1" id="ComisionModal" role="dialog">
    <div class="modal-dialog " role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title text-center" id="titulo"> Agregar Tasa</h1>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col col-md-6">
                        @csrf
                        <label for="selrango">Mes</label>
                        <select name="mes_d" id="mes_d" required class="form-control">
                            <option value="01">Enero</option>
                            <option value="02">Febrero</option>
                            <option value="03">Marzo</option>
                            <option value="04">Abril</option>
                            <option value="05">Mayo</option>
                            <option value="06">Junio</option>
                            <option value="07">Julio</option>
                            <option value="08">Agosto</option>
                            <option value="09">Septiembre</option>
                            <option value="10">Octubre</option>
                            <option value="11">Noviembre</option>
                            <option value="11">Diciembre</option>
                        </select>
                    </div>
                    <div class="col col-md-6">
                        <label for="selrango">Año</label>
                        <select name="anio_d" id="anio_d" required class="form-control">
                            @foreach ($anios as $anio)
                                <option value="{{$anio->anio}}">{{$anio->anio}}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" id="procesa_comision" class="btn btn-success"><i class="fas fa-cog"></i> Procesar</button>
                <button type="button" class="btn btn-danger btn-fill btn-wd btn-finish pull-right" id="cerrar_comision" ><i class="fas fa-times"></i> Cerrar</button>
                <div class="clearfix"></div>
            </div>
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
                '</div>',
        ].join('');
    }

    function replaceAll(str, find, replace) {
        var escapedFind=find.replace(/([.*+?^=!:${}()|\[\]\/\\])/g, "\\$1");
        return str.replace(new RegExp(escapedFind, 'g'), replace);
    }

    $(document).ready(function() {
        $('#SellO').addClass('active');
        $('#SellO').removeClass('collapsed');
        $('#collapsePages').addClass('show');

        window.operateEvents = {
            'click .edit': function (e, value, row, index) {
                console.log(row);
                $('#titulo').html('Editar Comision');
                $('#idx').val(row.id);
                $('#codsol').val(row.cod_solomon);
                $('#codmgt').val(row.cod_mgta);
                $('#prod').val(row.producto);
                $('#mlx').val(row.ml);
                $('#comtf').val(row.comisiontf);
                $('#commg').val(row.comisionmg);
                if(row.tipo_t=='p')
                {
                    $("#com_tf1").attr("checked","checked");
                }
                else
                {
                    $("#com_tf2").attr("checked","checked");
                }
                if(row.tipo_m=='p')
                {
                    $("#com_mgt1").attr("checked","checked");
                }
                else
                {
                    $("#com_mgt2").attr("checked","checked");
                }
                $('#RegModal').modal({backdrop: 'static', keyboard: false});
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
                return "Registros: " + pageFrom + " al " + pageTo + " de " + totalRows  ;
            },
            formatRecordsPerPage: function(pageNumber){
                return " en " + pageNumber + " filas visibles";
            }
        });

        $(window).resize(function () {
            $table.bootstrapTable('resetView');
        });

        $('#cerrar').click(function(){
            $('#formtasa')[0].reset();
            $('#RegModal').modal('hide');
        });

        $('#agregar').click(function(){
            $('#titulo').html('Agregar Tasa');
            $('#RegModal').modal({backdrop: 'static', keyboard: false});
        });

        $('#calc_comision').click(function(){
            $('#ComisionModal').modal({backdrop: 'static', keyboard: false});
        });

        $('#cerrar_comision').click(function(){
            $('#ComisionModal').modal('hide');
        });


        $('#procesa_comision').click(function()
        {
            csrf_token=$("input[name=_token]").val();
            mes_c  = $('#mes_d').val();
            anio_c = $('#anio_d').val();
            $.post( "{{url('calculo_comision')}}", { mes: mes_c, anio: anio_c, _token:csrf_token })
            .done(function(data) {
                console.log(data);
                if(data.success)
                {
                    swal.fire({
                            title: "Comision",
                            text: "Calculo de la comision completado !!!",
                            icon: "success"
                        });
                }
                else
                {
                    swal.fire({
                            title: "Comision",
                            text: data.mensaje,
                            icon: "error"
                        });
                }
            });
        });

        $('#update_prod_com').click(function()
        {
            csrf_token=$("input[name=_token]").val();
            $.post( "{{url('update_prod_com')}}", { _token:csrf_token })
            .done(function(data) {
                console.log(data);
                if(data.success)
                {
                    swal.fire({
                            title: "Comision",
                            text: data.mensaje,
                            icon: "success"
                        });
                }
                else
                {
                    swal.fire({
                            title: "Comision",
                            text: data.mensaje,
                            icon: "error"
                        });
                }
            });
        });

        $('#formtasa').submit(function(e){
            e.preventDefault();
            $("#enviar").html("");
            $("#enviar").html('<i class="fas fa-paper-plane"></i> Enviando');
            $("#enviar").attr("disabled",true);
            var idx=$('#idx').val();
            $.ajax({
                type: 'post',
                //dataType: 'json',
                url: "{{url('comision_update')}}",
                data: $('#formtasa').serialize(),
                async: true,
                success: function (data1) {
                    //console.log(data1);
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
