<?php
    require_once('../includes/conn.php');

    session_start();
    require_once('./includes/security.php');

    $sql = "SELECT * FROM `out_school_duty_tbl` INNER JOIN `tbl_employee` ON `tbl_employee`.`emp_code`=`out_school_duty_tbl`.`Bio_Number`";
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
            #out-school-tab{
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
                        <h1 class="mt-4">Out of School Duty</h1>
                        <ol class="breadcrumb mb-4">
                            <li class="breadcrumb-item active">Home</li>
                            <li class="breadcrumb-item active">Out of School Duty</li>
                        </ol>

                        <div class="row">
                            <div class="card mb-4">
                                <div class="card-header">
                                    <div style="float:right;width:80%;oveflow:auto;">
                                        <button id="add-schedule-btn" style="float:right;height:33px;" class="btn btn-primary btn-sm rounded-0 d-inline mx-2" data-bs-toggle="modal" data-bs-target="#addRecord-outSchoolDuty-modal"><i class="fa-solid fa-plus"></i> Add Record</button>
                                    </div>
                                </div> 
                                <div class="card-body">
                                    <table id="datatablesSimple">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Bio_No</th>
                                                <th>Date</th>
                                                <th>Employee_Name</th>
                                                <th>Remarks</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                                $count = 0;
                                                while ($row=$query->fetch_assoc()) {
                                                    $employeeName = $row['emp_first_name']." ".$row['emp_middle_name']." ".$row['emp_last_name'];
                                            ?>

                                            <tr>
                                                <td><?php echo ++$count; ?></td>
                                                <td><?php echo $row['Bio_Number'];?></td>
                                                <td><?php echo $row['Date']; ?></td>
                                                <td><?php echo $employeeName; ?></td>
                                                <td><?php echo $row['Remarks']; ?></td>
                                                <td>
                                                    <div onclick="updateRecord(<?php echo $row['Id'] ?>)" title="Edit" data-bs-toggle="modal" data-bs-target="#updateRecord-outSchoolDuty-modal" class="text-primary px-1" style="cursor:pointer;display:inline-block"><i class="fa-solid fa-pen-to-square"></i></div>
                                                    <div onclick="deleteRecord(<?php echo $row['Id'] ?>)" title="Remove" class="text-danger px-1" style="cursor:pointer;display:inline-block"><i class="fa-solid fa-trash-can"></i></div>
                                                </td>
                                            </tr>

                                            <?php
                                                }
                                            ?>

                                        </tbody>
                                    </table>
                                </div>
                            </div>

                        </div>

                        <!-- Modal  -->
                        <div class="row">
                            <?php require_once("./modal/out-school-modal.php"); ?>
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
        <script src="./js/out-school.js"></script>
    </body>
</html>
