<?php
    require_once('../includes/conn.php');

    require_once('./methods.php');
    $method = new Methods('../includes/conn.php');

    session_start();
    require_once('./includes/security.php');
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
        <meta name="description" content="" />
        <meta name="author" content="" />
        <?php require_once('./includes/title.php'); ?>
        <?php require_once('./includes/system_logo.php'); ?>
        <link rel="stylesheet" href="./bootstrap/css/table.style.css">
        <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
        <link rel="stylesheet" href="css/styles.css">
        <link rel="stylesheet" href="css/all.min.css">
        <script src="js/jquery.min.js"></script>
        <script src="./js/sweetalert.min.js"></script>

        <style>
            a{
                text-decoration: none;
            }
            .menu-tab{
                color: rgb(150,150,150);
            }
            .menu-tab:hover{
                color: white;
            }
        </style>

   </head>
    <body class="sb-nav-fixed">

        <?php require_once('./includes/top-bar.php'); ?>

        <div id="layoutSidenav">

            <!-- Navigation Bar -->
            <?php require_once('./includes/navbar.php'); ?>

            <div id="layoutSidenav_content">
                <main>
                    <div class="container-fluid px-4 mb-5">
                        <h1 class="mt-4">Account Settings</h1>
                        <ol class="breadcrumb mb-4">
                            <li class="breadcrumb-item active">Home</li>
                            <li class="breadcrumb-item active">Account Settings</li>
                        </ol>

                        <div class="row">
                            <div class="col-12 bg-light p-4">
                                <form action="./form-process.php" method="POST">

                                    <div class="row mb-3">
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="">First Name</label>
                                                <input name="firstname" type="text" class="form-control" value="<?php echo $_SESSION['user-First_Name']; ?>">
                                            </div>
                                        </div>

                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="">Last Name</label>
                                                <input name="lastname" type="text" class="form-control" value="<?php echo $_SESSION['user-Last_Name']; ?>">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="">Username</label>
                                                <input name="username" type="text" class="form-control" value="<?php echo $_SESSION['user-Username']; ?>">
                                            </div>
                                        </div>

                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="">Password</label>
                                                <input id="password" name="password" type="password" class="form-control" value="<?php echo $method->decryptthis($_SESSION['user-Password']); ?>">
                                            </div>
                                        </div>

                                        <div class="col-6">

                                        </div>
                                        
                                        <div class="col-6">
                                            <input id="show-password" type="checkbox">
                                            <label for="show-password">Show Password</label>
                                        </div>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="">User Type</label>
                                                <input name="userType" type="text" class="form-control" value="<?php echo $_SESSION['user-User_Type']; ?>" readonly style="cursor:no-drop;background-color:white;">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-12">
                                            <button name="update-user-account" type="submit" class="btn btn-primary w-100">Update Now</button>
                                        </div>
                                    </div>

                                </form>
                            </div>

                        </div>

                    </div>
                </main>
            </div>
        </div>


        <!-- Javascript -->
        <script src="./bootstrap/js/datatables-simple-demo.js"></script>
        <script src="./bootstrap/js/simple-datatables@latest.js"></script>
        <script src="bootstrap/js/bootstrap.min.js"></script>
        <script src="js/scripts.js"></script>
        <script src="./js/message-alert.js"></script>
        <script src="./js/account-settings.js"></script>
    </body>
</html>
