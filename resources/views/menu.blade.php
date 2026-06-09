<nav class="sb-sidenav accordion sb-sidenav-dark" id="sidenavAccordion">
    <div class="sb-sidenav-menu">
        <div class="nav">
            <div class="sb-sidenav-menu-heading">Core</div>
            <a id="DashB" class="nav-link" href="{{url('/')}}">
                <div class="sb-nav-link-icon"><i class="fas fa-tachometer-alt"></i></div>
                Dashboard
            </a>
            <div class="sb-sidenav-menu-heading">Produccion</div>
            @if(in_array('verReg', $permisos))
            <a class="nav-link collapsed" id="RegSan" href="#" data-toggle="collapse" data-target="#collapseLayouts" aria-expanded="false" aria-controls="collapseLayouts">
                <div class="sb-nav-link-icon"><i class="fas fa-columns"></i></div>
                Registros Sanitarios
                <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down"></i></div>
            </a>
            <div class="collapse" id="collapseLayouts" aria-labelledby="headingOne" data-parent="#sidenavAccordion">
                <nav class="sb-sidenav-menu-nested nav">
                    @if(in_array('addReg',$permisos))
                    <a class="nav-link" href="{{url('registros')}}">
                        <div class="sb-nav-link-icon"><i class="fas fa-plus-circle"></i></div>
                        Agregar
                    </a>
                    <a class="nav-link" href="{{url('cargamass')}}">
                        <div class="sb-nav-link-icon"><i class="fas fa-upload"></i></i></div>
                        Carga Masiva
                    </a>
                    @endif
                    <a class="nav-link" href="{{url('listreg')}}">
                        <div class="sb-nav-link-icon"><i class="fas fa-table"></i></div>
                        Listar
                    </a>
                    @if(in_array('verSet', $permisos))
                        <a class="nav-link" href="{{url('listset')}}">
                            <div class="sb-nav-link-icon"><i class="fas fa-wrench"></i></div>
                            Ajustar SET
                        </a>
                    @endif
                    @if(in_array('verMarc', $permisos))
                        <a class="nav-link" href="{{url('listmarc')}}">
                            <div class="sb-nav-link-icon"><i class="fas fa-wrench"></i></div>
                            Ajustar MARCAS
                        </a>
                    @endif
                </nav>
            </div>
            @endif
            @if(in_array('verSel',$permisos))
                <a class="nav-link collapsed" id="SellO" href="#" data-toggle="collapse" data-target="#collapsePages" aria-expanded="false" aria-controls="collapsePages">
                    <div class="sb-nav-link-icon"><i class="fas fa-chart-bar"></i></div>
                    Sell Out
                    <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down"></i></div>
                </a>
                <div class="collapse" id="collapsePages" aria-labelledby="headingTwo" data-parent="#sidenavAccordion">
                   <nav class="sb-sidenav-menu-nested nav">
                    @if (in_array('addSel',$permisos))
                        <a class="nav-link" href="{{ url('sellout') }}">
                        <div class="sb-nav-link-icon"><i class="fas fa-upload"></i></div>
                            Cargar
                        </a>
                        <a class="nav-link" href="{{ url('validador') }}">
                        <div class="sb-nav-link-icon"><i class="fas fa-check-double"></i></div>
                            Validar Carga
                        </a>
                        <a class="nav-link" href="{{ url('validador-sellout-xls') }}">
                        <div class="sb-nav-link-icon"><i class="fas fa-clipboard-check"></i></div>
                            Validador SellOut XLS
                        </a>
                    @endif
{{--                    <div class="sb-sidenav-menu-heading">Reportes</div>
                        <a class="nav-link" href="{{url('com_pto_cons')}}">
                            <div class="sb-nav-link-icon"><i class="fas fa-file"></i></div>
                            Comision. Pto. Vta. Cons.
                        </a> --}}
                        <ul class="navbar-nav ml-auto ml-md-0">
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" id="userDropdown" href="#" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fas fa-file fa-fw"></i>
                                    Reportes
                                </a>
                                <div class="dropdown-menu " aria-labelledby="userDropdown">
                                    <a class="dropdown-item small" href="{{url('sellout_view')}}">
                                        SellOut.
                                    </a>
                                    <a class="dropdown-item small" href="{{url('com_pto_cons')}}">
                                        Comi. Pto. Vta. Cons.
                                    </a>
                                    <a class="dropdown-item small" href="{{url('vtas_x_marca')}}">
                                        Ventas por Marca
                                    </a>
                                    <a class="dropdown-item small" href="{{url('vtas_tiendas_marca')}}">
                                        Ventas por Tienda y Marca
                                    </a>
                                    <a class="dropdown-item small" href="{{url('cobertura-gr')}}">
                                        Cobertura Gte. Regional
                                    </a>
                                    <a class="dropdown-item small" href="{{url('comision-compania')}}">
                                        Comisión por Compañía (RRHH)
                                    </a>
                                </div>
                            </li>
                        </ul>
                        <ul class="navbar-nav ml-auto ml-md-0">
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" id="userDropdown" href="#" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fas fa-cog fa-fw"></i>
                                    Configurar
                                </a>
                                <div class="dropdown-menu " aria-labelledby="userDropdown">
                                    <a class="dropdown-item small" href="{{url('cadenas')}}">
                                        <i class="fas fa-link"></i>
                                        Cadenas
                                    </a>
                                    <a class="dropdown-item small" href="{{url('marcas')}}">
                                        <i class="fas fa-bookmark"></i>
                                        Marcas
                                    </a>
                                    <a class="dropdown-item small" href="{{url('linea')}}">
                                        <i class="fas fa-tag"></i>
                                        Lineas
                                    </a>
                                    <a class="dropdown-item small" href="{{url('segmentos')}}">
                                        <i class="fas fa-puzzle-piece"></i>
                                        Segmentos
                                    </a>
                                    <a class="dropdown-item small" href="{{url('categoriasgr')}}">
                                        <i class="fas fa-layer-group"></i>
                                        Categorías Gte. Reg.
                                    </a>
                                    <a class="dropdown-item small" href="{{url('incentivos')}}">
                                        <i class="fas fa-gift"></i>
                                        Incentivos por Marca
                                    </a>
                                    <a class="dropdown-item small" href="{{url('cuotas')}}">
                                        <i class="fas fa-bullseye"></i>
                                        Cuotas de Tienda
                                    </a>
                                    <a class="dropdown-item small" href="{{url('cuotas-importar')}}">
                                        <i class="fas fa-file-upload"></i>
                                        Importar Cuotas (Excel)
                                    </a>
                                    <a class="dropdown-item small" href="{{url('productos')}}">
                                        <i class="fas fa-cubes"></i>
                                        Productos
                                    </a>
                                    <a class="dropdown-item small" href="{{url('tiendas')}}">
                                        <i class="fas fa-shopping-bag"></i>
                                        Tiendas
                                    </a>
                                    <a class="dropdown-item small" href="{{url('coordreg')}}">
                                        <i class="fas fa-user"></i>
                                        Coord. Regional
                                    </a>
                                    <a class="dropdown-item small" href="{{url('consultores')}}">
                                        <i class="fas fa-users"></i>
                                        Consultoras
                                    </a>
                                    <a class="dropdown-item small" href="{{url('formaspago')}}">
                                        <i class="fas fa-money-check-alt"></i>
                                        Formas de Pago
                                    </a>
                                    <a class="dropdown-item small" href="{{url('tasas')}}">
                                        <i class="fas fa-dollar-sign"></i>
                                        Tasa
                                    </a>
                                    <a class="dropdown-item small" href="{{url('comisiones')}}">
                                        <i class="fas fa-dollar-sign"></i>
                                        Comisiones
                                    </a>
                                    <a class="dropdown-item small" href="{{url('comisionesv2')}}">
                                        <i class="fas fa-calculator"></i>
                                        Comisiones v2 (Nuevo)
                                    </a>
                                </div>
                            </li>
                        </ul>
                    </nav>
                </div>
            @endif
            @if(in_array('verCfg',$permisos))
                <div class="sb-sidenav-menu-heading">Configuración  del Sistema</div>
                <a class="nav-link" href="{{url('grupos')}}">
                    <div class="sb-nav-link-icon"><i class="fas fa-users"></i></div>
                    Grupos
                </a>
                <a class="nav-link" href="{{url('usuarios')}}">
                    <div class="sb-nav-link-icon"><i class="fas fa-user"></i></div>
                    Usuarios
                </a>
            @endif
        </div>
    </div>
    {{-- <div class="sb-sidenav-footer">
        <div class="small">Logged in as:</div>
        <a href="{{url('/logout')}}">Cerrar Sesi&oacute;n</a>
    </div> --}}
</nav>
