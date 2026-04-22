<?php
    require_once('../includes/conn.php');

    session_start();
    require_once('./includes/security.php');

    $sql = "SELECT * FROM `timelog_setup_tbl` WHERE `Id`='1'";
    $query = $conn->query($sql) or die($conn->error);
    $row = $query->fetch_assoc();
    $timeIn = $row['Time_In'];
    $timeOut = $row['Time_Out'];
    $watchIncentivesTimeIn = $row['Watch_Incentives_Time_In'];
    $id = $row['Id'];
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
        <script src="./js/message-alert.js"></script>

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
            #time-setup-tab{
                background-color: rgba(0,0,0,0.3);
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
                        <h1 class="mt-4">Time Setup</h1>
                        <ol class="breadcrumb mb-4">
                            <li class="breadcrumb-item active">Home</li>
                            <li class="breadcrumb-item active">Time Setup</li>
                        </ol>

                        <div class="row mb-5">

                            <div class="col-6 text-center">
                                <h3>Regular Time In</h3>
                                <div>
                                    <h2 class="text-danger d-inline"><?php echo $timeIn; ?></h2>
                                    <i onclick="getTimeInSchedule(<?php echo $id; ?>)" data-bs-toggle="modal" data-bs-target="#update-time-in-modal" title="Edit" class="fa-solid fa-pencil d-inline px-2 text-primary" style="font-size:22px;cursor:pointer;"></i>
                                </div>
                            </div>

                            <div class="col-6 text-center">
                                <h3>Regular Time Out</h3>
                                <div>
                                    <h2 class="text-danger d-inline"><?php echo $timeOut; ?></h2>
                                    <i onclick="getTimeOutSchedule(<?php echo $id; ?>)" data-bs-toggle="modal" data-bs-target="#update-time-out-modal" title="Edit" class="fa-solid fa-pencil d-inline px-2 text-primary" style="font-size:22px;cursor:pointer;"></i>
                                </div>
                            </div>

                        </div>

                        <div class="row mb-5">

                            <div class="col-6 text-center">
                                <h3>Watch Incentives</h3>
                                <div>
                                    <h2 class="text-danger d-inline"><?php echo $watchIncentivesTimeIn; ?></h2>
                                    <i onclick="getWatchIncentivesTimeInSchedule(<?php echo $id; ?>)" data-bs-toggle="modal" data-bs-target="#update-time-watch-incentives-modal" title="Edit" class="fa-solid fa-pencil d-inline px-2 text-primary" style="font-size:22px;cursor:pointer;"></i>
                                </div>
                            </div>

                            <div class="col-6 text-center"></div>

                        </div>

                        <div class="row">
                            <?php require_once('./modal/time-setup-modal.php'); ?>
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
        <script src="./js/time-setup.js"></script>
    </body>
</html>
