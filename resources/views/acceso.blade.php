<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
        <meta name="description" content="" />
        <meta name="author" content="" />
        <title>MACOSARTO</title>
        <link href="assets/css/styles.css" rel="stylesheet" />
        <script src="assets/js/all.min.js" ></script>
    </head>
    <body class="bg-primary">
        <div id="layoutAuthentication">
            <div id="layoutAuthentication_content">
                <main>
                    <div class="container">
                        <div class="row justify-content-center">
                            <div class="col-lg-5">
                                <div class="card shadow-lg border-0 rounded-lg mt-5">
                                    <div class="card-header"><h3 class="text-center font-weight-light my-4">ACCESO</h3></div>
                                    <div class="card-body">
                                        <form name="frmuser" id="frmuser" method="post" action="valida">
                                            @csrf
                                            <div class="form-group">
                                                <label class="small mb-1" for="inputEmailAddress">Usuario</label>
                                                <input class="form-control py-4" name="usuario" id="usuario" type="text" placeholder="Ingrese usuario" required />
                                            </div>
                                            <div class="form-group">
                                                <label class="small mb-1" for="inputPassword">Clave</label>
                                                <input class="form-control py-4" id="clave" name="clave" type="password" placeholder="Ingrese Clave" required />
                                            </div>
                                            <div class="form-group text-center mt-4 mb-0">
                                                <button class="btn btn-primary" href="#">
                                                    <i class="fas fa-user"></i> 
                                                    Ingresar
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                    <div class="card-footer text-center">
                                        <div class="small"><a href="#">Necesita una cuenta? Contacte al personal de sistemas</a></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </main>
            </div>
            <div id="layoutAuthentication_footer">
                <footer class="py-4 bg-light mt-auto">
                    <div class="container-fluid">
                        <div class="d-flex align-items-center justify-content-between small">
                            <div class="text-muted">Copyright &copy; 2020 - {{ date("Y") }}
                            </div>
                            <div>
                                Desarrollado por <a href="mailto:yorianlara@gmail.com"> Yorian Lara</a>
                            </div>
                        </div>
                    </div>
                </footer>
            </div>
        </div>
        <script src="assets/js/jquery-3.6.0.min.js"></script>
        <script src="assets/js/bootstrap.min.js"></script>
        <script src="assets/js/scripts.js"></script>
    </body>
</html>
