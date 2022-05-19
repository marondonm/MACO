<nav class="sb-sidenav accordion sb-sidenav-dark" id="sidenavAccordion">
    <div class="sb-sidenav-menu">
        <div class="nav">
            <div class="sb-sidenav-menu-heading">Core</div>
            <a class="nav-link" href="index.html">
                <div class="sb-nav-link-icon"><i class="fas fa-tachometer-alt"></i></div>
                Dashboard
            </a>
            <div class="sb-sidenav-menu-heading">Produccion</div>
            <a class="nav-link collapsed" id="RegSan" href="#" data-toggle="collapse" data-target="#collapseLayouts" aria-expanded="false" aria-controls="collapseLayouts">
                <div class="sb-nav-link-icon">
                    <i class="fas fa-columns"></i>
                </div>
                Registros Sanitarios
                <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down"></i></div>
            </a>
            <div class="collapse" id="collapseLayouts" aria-labelledby="headingOne" data-parent="#sidenavAccordion">
                <nav class="sb-sidenav-menu-nested nav">
                    <a class="nav-link" href="{{url('registros')}}">Agregar</a>
                    <a class="nav-link" href="{{url('listreg')}}">Listar</a>
                    <a class="nav-link" href="{{url('listset')}}">Ajustar SET</a>
                </nav>
            </div>
            <a class="nav-link collapsed" href="#" data-toggle="collapse" data-target="#collapsePages" aria-expanded="false" aria-controls="collapsePages">
                <div class="sb-nav-link-icon">
                    <i class="fas fa-book-open"></i>
                </div>
                Sell Out
                <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down"></i></div>
            </a>
            <div class="collapse" id="collapsePages" aria-labelledby="headingTwo" data-parent="#sidenavAccordion">
               <nav class="sb-sidenav-menu-nested nav">
                    <a class="nav-link" href="{{url('sellout')}}">Cargar</a>
                    <a class="nav-link" href="#">Listar</a>
                    <a class="nav-link" href="#">Ajustar SET</a>
                </nav>
            </div>
            <div class="sb-sidenav-menu-heading">Configuración</div>
            <a class="nav-link" href="{{url('grupos')}}">
                <div class="sb-nav-link-icon"><i class="fas fa-users"></i></div>
                Grupos
            </a>
            <a class="nav-link" href="{{url('usuarios')}}">
                <div class="sb-nav-link-icon"><i class="fas fa-user"></i></div>
                Usuarios
            </a>
        </div>
    </div>
    {{-- <div class="sb-sidenav-footer">
        <div class="small">Logged in as:</div>
        <a href="{{url('/logout')}}">Cerrar Sesi&oacute;n</a>
    </div> --}}
</nav>