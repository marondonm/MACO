<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">>
    <head>
        <meta charset="utf-8" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
        <meta name="description" content="" />
        <meta name="author" content="" />
        <title>{{ config('app.name', 'MACOSARTO') }}</title>
        <link href="assets/css/bootstrap.css" rel="stylesheet" />  --}}
        <link href="assets/css/styles.css" rel="stylesheet" />
        <link href="assets/css/bootstrap-table.css" rel="stylesheet" />
        <link href="assets/css/fileinput.css" rel="stylesheet" />
        <link href="assets/css/select2.min.css" rel="stylesheet" />
        <link href="assets/css/sweetalert2.min.css" rel="stylesheet" />
        <!--  Fonts and icons     -->
        <link href="assets/css/font-awesome.min.css" rel="stylesheet">
        <script src="assets/js/all.min.js" ></script>
    </head>
    <body class="sb-nav-fixed">
        @php
            date_default_timezone_set('america/caracas');
            //$permisos=\Session::get('permisos');
            $d_semana=['','Lunes','Martes','Miercoles','Jueves','Viernes','Sabado','Domingo'];
            $meses=['','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septembre','Octubre','Noviembre','Diciembre'];
            $dat=getdate();
            $cad_fecha=$d_semana[$dat['wday']].", ".$dat['mday']." de ".$meses[$dat['mon']]. " de ".$dat['year'];
        @endphp
        <nav class="sb-topnav navbar navbar-expand navbar-dark bg-dark">
            <a class="navbar-brand" href="{{ url('/')}}">MACOSARTO</a>
            <button class="btn btn-link btn-sm order-1 order-lg-0" id="sidebarToggle" href="#">
                <i class="fas fa-bars"></i>
            </button>
            <!-- Navbar Search-->
{{--              <form class="d-none d-md-inline-block form-inline ml-auto mr-0 mr-md-3 my-2 my-md-0">
                <div class="input-group">
                    <input class="form-control" type="text" placeholder="Search for..." aria-label="Search" aria-describedby="basic-addon2" />
                    <div class="input-group-append">
                        <button class="btn btn-primary" type="button"><i class="fas fa-search"></i></button>
                    </div>
                </div>
            </form>  --}}
            <label href="#" class="ml-auto mr-0 my-md-0 text-white">{{ $cad_fecha }}</label>
            <!-- Navbar-->
             <ul class="navbar-nav ml-auto ml-md-0 navbar-right">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" id="userDropdown" href="#" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="fas fa-user fa-fw"></i>
                        Usuario
                    </a>
                    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="userDropdown">
                        {{-- <a class="dropdown-item" href="#">Settings</a>
                        <a class="dropdown-item" href="#">Activity Log</a>
                        <div class="dropdown-divider"></div> --}}
                        <a class="dropdown-item" href="{{url('/logout')}}">Cerrar Sesi&oacute;n</a>
                    </div>
                </li>
            </ul> 
        </nav>
        <div id="layoutSidenav">
            <div id="layoutSidenav_nav">
                @include('menu')
            </div>
            <div id="layoutSidenav_content">
                <main>
                    <div class="container-fluid">
                        @yield('content')
                    </div>
                </main>
                <footer class="py-4 bg-light mt-auto">
                    <div class="container-fluid">
                        <div class="d-flex align-items-center justify-content-between small">
                            <div class="text-muted">Copyright &copy; 2020 - <script>document.write(new Date().getFullYear())</script>
                            </div>
                            <div>
                                Desarrollado por <a href="mailto:yorianlara@gmail.com"> Yorian Lara</a>
                            </div>
                        </div>
                    </div>
                </footer>
            </div>
        </div>
        {{-- <script src="assets/js/jquery-3.5.1.slim.min.js"></script> --}}
        <script src="assets/js/jquery-3.6.0.min.js"></script>
        <script src="assets/js/bootstrap.min.js"></script>
        <script src="assets/js/scripts.js"></script>
        <script src="assets/js/Chart.min.js"></script>
        <script src="assets/demo/chart-area-demo.js"></script>
        <script src="assets/demo/chart-bar-demo.js"></script>
        <script src="assets/js/bootstrap-table.js"></script>
        <script src="assets/js/bootstrap-table-es-ES.min.js"></script>
        {{-- <script src="assets/js/dataTables.bootstrap4.min.js"></script>         --}}
        <script src="assets/js/fileinput.js"></script>
        <script src="assets/themes/fas/theme.js"></script>
        <script src="assets/js/locales/es.js"></script>
        <script src="assets/js/select2.min.js"></script>
        <script src="assets/js/sweetalert2.min.js"></script>
        @section('script')
        @show
    </body>
</html>
