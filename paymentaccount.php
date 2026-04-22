<?php include 'includes/session.php'; ?>
<?php
  if(!isset($_SESSION['student']) || trim($_SESSION['student']) == ''){
    header('index.php');
  }
$periodsql = "SELECT period_id ,CONCAT(period_name,' - ',period_semester) as period FROM tbl_period WHERE period_status = 'Active'";
  $periodquery = $conn->query($periodsql);
  $periodrow = $periodquery->fetch_assoc();
  $catid = $periodrow['period_id'];
 $where = '';
  if(isset($_GET['category'])){
    $catid = $_GET['category'];
  //  $where = 'class_block_id = '.$catid;
  }

  $stuid = $student['s_id_no'];
  $sql = "SELECT * FROM tbl_student WHERE s_id_no = '$stuid'";
  $query = $conn->query($sql);
  $student = $query->fetch_assoc();

  $sql1 = "SELECT * FROM tbl_student s, tbl_course c WHERE s.s_course_id = c.course_id AND s_id_no = '$stuid'";
  $query1 = $conn->query($sql1);
  $student1 = $query1->fetch_assoc();


   $sql4 = "SELECT e.enrollment_status as ENROLL FROM tbl_student s, tbl_enroll_stat e WHERE e.enroll_stat_id = s.enrollment_stat AND s.s_id_no = '$stuid'";
   $query4 = $query4 = $conn->query($sql4);
   $student4 = $query4->fetch_assoc();





?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue layout-top-nav">
  <style>
div.f {
  
  font-size: 120%;
}
.responsive {
  width: 40px;
  height: 40px;
  display: block;
  margin-left: 280px;
  margin-right: auto;
}
h3 {text-align: center;}
.details, .fees, .payments, .schedule {
            margin-bottom: 20px;
        }
        .details p, .fees p {
            margin: 0;
        }
</style>
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
   
    <div class="content-wrapper">
      <div class="container">

        <!-- Main content -->
        <section class="content">
           <div class="invoice p-3 mb-3">
             <?php
                if(isset($_SESSION['success'])){
                  echo "
                    <div class='alert alert-success'>
                      ".$_SESSION['success']."
                    </div>
                  ";
                  unset($_SESSION['success']);
                }
              ?>
              <!-- title row -->
              <!-- title row -->
              <div class="row">
                <div class="col-12">
                  <h3>
                    
                    <strong>Cronasia Foundation College Inc. </strong><br>
                    PAYMENT ACCOUNT

                  </h3>
                </div>
                <!-- /.col -->
              </div>
              <!-- info row -->
              <div class="row invoice-info">
                <div class="col-sm-4 invoice-col">
                 
                  <address>
                    <strong>Name of Student: </strong><?php echo $student['s_fn'].' '.$student['s_ln']; ?><br>
                    <strong>ID Number: </strong><?php echo $student['s_id_no'];?><br>
                    <strong>Course/Year Level:  </strong><?php echo $student1['course_code'].' - '.$student1['s_yr_lvl'];?><br>
                    <strong>Academic Year: </strong><?php echo $periodrow['period'];?><br>
                  </address>
                </div>
              </div>
              <!-- /.row -->
             <?php

                    $sql = "SELECT * FROM tbl_student WHERE s_id_no = '$stuid'";
                    $query = $conn->query($sql);
                    $data = $query->fetch_assoc();
                    

                    $scholarship = $data['s_scholarship'];
                    $stat = $data['enrollment_stat'];


                    ?>

                <div class="row">
                <div class="box-header with-border">
                <div class="box-header with-border">
                <a href="#addpayment" data-toggle="modal" class="btn btn-primary btn-sm btn-flat"><i class="fa fa-plus"></i> Set-up Payment</a>
                </div>
                </div>
                 <div class="row invoice-info">
              </div>
                 <h3><strong>Payment History</strong></h3>
                <div class="col-12 table-responsive">
                  <div class="input-group col-sm-5">

                        <span class="input-group-addon">Academic Period:</span>
                        <select class="form-control" id="catlist">
                          <option >--SELECT--</option>
                          
                          <?php
                            $studcourse = $student1['course_id'];
                            $studyear = $student1['s_yr_lvl'];
                            $sql = "SELECT DISTINCT(p.period_id),CONCAT(p.period_name,' - ',p.period_semester) as period FROM tbl_period p , tbl_enrollment e WHERE p.period_id = e.eperiod_id AND e.estudent_id = '$stuid' ORDER BY period DESC";
                            $query = $conn->query($sql);
                            while($catrow = $query->fetch_assoc()){
                              $selected = ($catid == $catrow['period_id']) ? " selected" : "";
                              echo "
                                <option value='".$catrow['period_id']."' ".$selected.">".$catrow['period']."</option>
                              ";
                            }
                          ?>
                        </select>
                     </div>
                     <table class="table table-bordered table-striped" id="booklist">
                    <thead>
                      <th>OR Number</th>
                      <th>Amount</th>
                      <th>Date </th>
                      <th>Notes </th>
                      <th>Type</th>
                      
                      
                    </thead>
                    <tbody>
                    <?php
                    $cashieringOrNumbers = [];
                    $sqlCashiering = "SELECT csh_ornumber FROM tbl_cashiering WHERE csh_stud_id = '$stuid'";
                    $queryCashiering = $conn->query($sqlCashiering);
                    while ($rowCashiering = $queryCashiering->fetch_assoc()) {
                    $cashieringOrNumbers[] = $rowCashiering['csh_ornumber'];
                        }

                      $sql = "SELECT csh_ornumber, csh_total_amount, csh_type, csh_date, csh_notes FROM tbl_cashiering WHERE csh_stud_id = '$stuid' AND csh_period_id = '$catid'";
                      $query = $conn->query($sql);
                      while($row = $query->fetch_assoc()){
                        
                        echo "
                          <tr>
                            <td>".$row['csh_ornumber']."</td>
                            <td>".$row['csh_total_amount']."</td>
                            <td>".$row['csh_date']."</td>
                            <td>".$row['csh_notes']."</td>
                            <td>".$row['csh_type']."</td>
                          </tr>
                        ";
                    

                    }


                    ?>
                    </tbody>

                  </table>
                </div>
                
                <h3><strong>Remittance Payment History</strong></h3>
                <div class="col-12 table-responsive">
                     <table class="table table-bordered table-striped" id="booklist">
                    <thead>
                      <th>Reference Code</th>
                      <th>Remittance Center</th>
                      <th>Sender's Name</th>
                      <th>Purpose</th>
                      <th>Amount</th>
                      <th>OR Number</th>
                      <th>Date</th>
                      <th>Status</th>
                      
                    </thead>
                    <tbody>
                    <?php
                      $sql = "SELECT * FROM tbl_remittance WHERE student_id = '$stuid'";
                      $query = $conn->query($sql);
                      while($row = $query->fetch_assoc()){
                        if (in_array($row['status'], ['10', '11']) && in_array($row['ornumber'], $cashieringOrNumbers)) {
                             echo "
                          <tr>
                            <td>".$row['reference_code']."</td>
                            <td>".$row['remittance_center']."</td>
                            <td>".$row['senders_name']."</td>
                            <td>".$row['purpose']."</td>
                            <td>".$row['amount']."</td>
                            <td>".$row['ornumber']."</td>
                            <td>".$row['date']."</td>
                            <td><span class='label label-success'> Claimed</span></td>
                          </tr>
                        ";
                        }
                        elseif ($row['status'] == '9') {
                        echo "
                          <tr>
                            <td>".$row['reference_code']."</td>
                            <td>".$row['remittance_center']."</td>
                            <td>".$row['senders_name']."</td>
                            <td>".$row['purpose']."</td>
                            <td>".$row['amount']."</td>
                            <td>".$row['ornumber']."</td>
                            <td>".$row['date']."</td>
                            <td><span class='label label-danger'> To Claim</span></td>
                          </tr>
                        ";
                      }
                      elseif ($row['status'] == '3') {
                        echo "
                          <tr>
                            <td>".$row['reference_code']."</td>
                            <td>".$row['remittance_center']."</td>
                            <td>".$row['senders_name']."</td>
                            <td>".$row['purpose']."</td>
                            <td>".$row['amount']."</td>
                            <td>".$row['ornumber']."</td>
                            <td>".$row['date']."</td>
                            <td><span class='label label-danger'> To claim</span></td>
                          </tr>
                        ";
                      }
                      else
                      {
                         echo "
                          <tr>
                            <td>".$row['reference_code']."</td>
                            <td>".$row['remittance_center']."</td>
                            <td>".$row['senders_name']."</td>
                            <td>".$row['purpose']."</td>
                            <td>".$row['amount']."</td>
                            <td>".$row['ornumber']."</td>
                            <td>".$row['date']."</td>
                            <td><span class='label label-danger'> Pending</span></td>
                          </tr>
                        ";
                      }
                    }
                    ?>
                    </tbody>

                  </table>
                </div>
                
              
              </div>
              <div class="row">

                <!-- accepted payments column -->
                
                <!-- /.col -->
                <div class="col-6">
               
                </div>
                <!-- /.col -->
              </div>
              <!-- /.row -->

              <!-- this row will not appear when printing -->
              
            </div>
        </section>
       
      </div>
    </div>
      <?php include 'addtransaction.php'; ?>
    <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
<script>
$(function(){
  $('#catlist').on('change', function(){
    if($(this).val() == 0){
      window.location = 'paymentaccount.php';
    }
    else{
      window.location = 'paymentaccount.php?category='+$(this).val();
    }
    
  });
});
</script>
</body>
</html>