<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
        <meta name="description" content="" />
        <meta name="author" content="" />
        <title>Login | Cronasia | Human Resources</title>
        <link href="css/styles.css" rel="stylesheet" />
        <script src="js/fontawesome.com_releases_v6.1.0_js_all.js" crossorigin="anonymous"></script>

        <style>
            body{
                background-image : url('assets/img/hr-bg.jpg');
                background-size : 100% 100%;
            }
        </style>
    </head>
    <body style="background-color:rgb(233,235,238);">
        <div id="layoutAuthentication">
            <div id="layoutAuthentication_content">
                <main>
                    <div class="container">
                        <div class="row justify-content-center">
                            <div class="col-lg-5">
                                <div class="card shadow-lg border-0 rounded-lg mt-5">
                                    <div class="card-header"><h3 class="text-center font-weight-light my-4">Login</h3></div>
                                    <div class="card-body pb-5">

                                        <?php
                                            session_start();
                                            if(isset($_SESSION['login-error'])){
                                        ?>

                                        <div class="p-3 bg-danger text-center border mb-3">
                                            <span class="text-light">You have entered incorrect credentials!</span>
                                        </div>

                                        <?php
                                                unset($_SESSION['login-error']);
                                            }
                                        ?>

                                        <form action="./form-process.php" method="POST">
                                            <div class="form-floating mb-3">
                                                <input name="username" class="form-control" id="input-username" type="text" autofocus required/>
                                                <label for="input-username">Username</label>
                                            </div>
                                            <div class="form-floating mb-3">
                                                <input name="password" class="form-control" id="input-password" type="password" required/>
                                                <label for="input-password">Password</label>
                                            </div>
                                            <div class="d-flex align-items-center justify-content-between mt-3 mb-0">
                                                <button type="submit" name="login" class="btn bg-primary text-light rounded-0" style="width:180px;margin:auto;">Login</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </main>
            </div>
        </div>
        <script src="bootstrap/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
        <script src="js/scripts.js"></script>
    </body>
</html>