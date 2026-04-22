<?php
    require_once('../includes/conn.php');

    session_start();
    require_once('./includes/security.php');

    $sql = "SELECT * FROM `employee_timelogs_tbl` INNER JOIN `tbl_employee` ON `tbl_employee`.`emp_code`=`employee_timelogs_tbl`.`Bio_Number` ORDER BY `Date_In` DESC";
    $query = $conn->query($sql) or die($conn->error);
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
            #time-log-tab{
                background-color: rgba(0,0,0,0.3);
                color: white;
            }


            /* ---------------------------------------- */
            .add-schedule-modal-tbl{
                width: 100%;
            }
            .add-schedule-modal-tbl .day-val{
                color: red;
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
                        <h1 class="mt-4">Time Log</h1>
                        <ol class="breadcrumb mb-4">
                            <li class="breadcrumb-item active">Home</li>
                            <li class="breadcrumb-item active">Time Log</li>
                        </ol>

                        <div class="row">
                            <div class="card mb-4">
                                <div class="card-header">
                                    <i class="fas fa-table me-1"></i>
                                    Time Log List
                                </div> 

                                <div class="card-body">

                                    <div class="mb-3">
                                        <nav>
                                            <div class="nav nav-tabs" id="nav-tab" role="tablist">
                                              <button class="nav-link active" id="nav-home-tab" data-bs-toggle="tab" data-bs-target="#nav-home" type="button" role="tab" aria-controls="nav-home" aria-selected="true">Home</button>
                                              <button class="nav-link" id="nav-reset-tab" data-bs-toggle="tab" data-bs-target="#nav-reset" type="button" role="tab" aria-controls="nav-reset" aria-selected="false">Reset</button>
                                            </div>
                                        </nav>
                                    </div>

                                    <div class="tab-content" id="nav-tabContent">

                                        <!---------------------------------------- Start Home Content ------------------------------------->
                                            <div class="tab-pane fade show active" id="nav-home" role="tabpanel" aria-labelledby="nav-home-tab" tabindex="0">
                                                <table id="datatablesSimple">
                                                    <thead>
                                                        <tr>
                                                            <th>Bio_No.</th>
                                                            <th>Employee Name</th>
                                                            <th>Time_In</th>
                                                            <th>Time_Out</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php
                                                            while ($row=$query->fetch_assoc()) {
                                                        ?>

                                                        <tr>
                                                            <td><?php echo $row['Bio_Number']; ?></td>
                                                            <td><?php echo $row['emp_first_name']." ".$row['emp_middle_name']." ".$row['emp_last_name'];?></td>
                                                            <td><?php echo $row['Date_In']." ".$row['Time_In']; ?></td>
                                                            <td><?php echo $row['Date_Out']." ".$row['Time_Out']; ?></td>
                                                        </tr>
                                                            
                                                        <?php
                                                            }
                                                        ?>

                                                    </tbody>
                                                </table>
                                            </div>
                                        <!---------------------------------------- End Home Content ------------------------------------->

                                        <!---------------------------------------- Start Delete Content ------------------------------------->
                                            <div class="tab-pane fade pb-4" id="nav-reset" role="tabpanel" aria-labelledby="nav-reset-tab" tabindex="0">

                                                   <div class="col-12 mt-3" style="overflow:auto;">
                                                         <input id="date-selector" style="width:220px;float:left;" class="form-control rounded-0" type="date">
                                                         <p style="float:left;height:38px;line-height:38px;" class="text-danger px-3">Note: Please enter the precise date when the file was uploaded.</p>
                                                   </div>

                                                   <div class="col-12" style="height:412px;overflow:auto;">
                                                        <table class="table" style="font-size:0.875rem;">
                                                            <thead style="position:sticky; position:-webkit-sticky;top:0;background:#c1c1c1;">
                                                                <tr>
                                                                    <th>Bio_No.</th>
                                                                    <th>Employee Name</th>
                                                                    <th>Time_In</th>
                                                                    <th>Time_Out</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody id="time-log-tbody-reset">
                                                                <tr>
                                                                    <td class="text-center p-3" colspan="4">No data entry found.</td>
                                                                </tr>
                                                            </tbody>
                                                        </table>
                                                   </div>

                                                   <div id="reset-btn-wrapper" class="col-12 mt-4 d-none" style="overflow:auto;">
                                                     <button id="reset-btn" class="btn btn-danger rounded-0 btn-md" style="width:110px;float:right;"><i class="fa-solid fa-trash"></i> Reset</button>
                                                   </div>

                                            </div>
                                        <!---------------------------------------- End Home Content ------------------------------------->

                                    </div>

                                </div>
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
        <script src="./js/time-log.js"></script>
    </body>
</html>
