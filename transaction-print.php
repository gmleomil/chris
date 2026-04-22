<?php include 'includes/session.php'; ?>
<?php
	if(!isset($_SESSION['student']) || trim($_SESSION['student']) == ''){
		header('index.php');
	}


	$stuid = $student['s_id_no'];
	$sql = "SELECT * FROM tbl_student WHERE s_id_no = '$stuid'";
	$query = $conn->query($sql);
	$student = $query->fetch_assoc();

	$sql1 = "SELECT * FROM tbl_student s, tbl_course c WHERE s.s_course_id = c.course_id AND s_id_no = '$stuid'";
	$query1 = $conn->query($sql1);
	$student1 = $query1->fetch_assoc();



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
h4 {text-align: center;}

.double-underline {
border-bottom: 3px solid;
text-decoration: underline;
}
table {
            margin-left: auto;
            margin-right: auto;
            font-size: 14px;
            width: 100%;
            table-layout:fixed;
            border: 1px solid black;
            border-collapse: collapse;
        }
  
        td {
            padding: 8px;
            border: 1px solid black;
            border-collapse: collapse;
        }
        th {
            padding: 8px;
            border: 1px solid black;
            border-collapse: collapse;
        }
</style>
<div class="wrapper">

	<?php include 'includes/navbar.php'; ?>
	 
	  <div class="content-wrapper">
	    <div class="container">

	      <!-- Main content -->
	      <section class="content">
	         <div class="invoice p-3 mb-3">
              <!-- title row -->
              <div class="row">
                <div class="col-12">
                  <h3>
                  	
                    <strong>Cronasia Foundation College Inc. </strong><br>
                    PRE - ENROLLMENT FORM

                  </h3>
                </div>
                <!-- /.col -->
              </div>
              <!-- info row -->
              <div class="row invoice-info">
                <address>
                    <strong>Name of Student: </strong><?php echo $student['s_fn'].' '.$student['s_ln']; ?><br>
                    <strong>ID Number: </strong><?php echo $student['s_id_no'];?><br>
                    <strong>Course/Year Level:  </strong><?php echo $student1['course_code'].' - '.$student1['s_yr_lvl'];?><br>
                    <strong>Academic Year: </strong>2021-2022<br> 
                  </address>
                <!-- /.col -->
              </div>
              <!-- /.row -->

              <!-- Table row -->
                  <div class="row">
                    <h4>STEPS ON ENROLLMENT</h4>
                <div class="col-12 table-responsive">
                  <table class="table table-striped">
                    <thead>
                    <tr>
                      <th>No.</th>
                      <th>Transaction</th>
                      <th>Date Accomplished</th>
                      <th>Person in-charge</th>
                      <th>Signature</th>
                      <th>Remarks</th>
                    </tr>
                    </thead>
                    <tbody>
                      
                    <tr height="60px">
                     <td>1</td>
                     <td>PRE-REGISTRATION/ PROFILING</td>
                     <td> </td>
                      <td>Department Heads</td>
                     <td> </td>
                     <td> </td>
                    </tr>

                    <tr height="60px">
                     <td>2</td>
                     <td>PAYMENT</td>
                     <td> </td>
                      <td>Cashier</td>
                     <td> </td>
                     <td> </td>
                    </tr>

                    
                    <tr height="60px">
                     <td>3</td>
                     <td>EVALUATION</td>
                     <td> </td>
                      <td>Department</td>
                     <td> </td>
                     <td> </td>
                    </tr>
                    <tr height="60px">
                    <td>4</td>
                     <td>ENCODING</td>
                     <td> </td>
                      <td>Department</td>
                     <td> </td>
                     <td> </td>
                    </tr>

                    <tr height="60px">
                    <td>5</td>
                     <td>REGISTRAR</td>
                     <td> </td>
                      <td>REGISTRAR</td>
                     <td> </td>
                     <td></td>
                    </tr>

                 
                    
                    </tbody>
                  </table>
                </div>
                <!-- /.col -->
              </div>
              <!-- /.row -->
              <!-- /.row -->

              <div class="row">
                <!-- accepted payments column -->
                <div class="col-6">
                  <p class="lead">Instructions:</p>

                  <p class="text-muted well well-sm shadow-none" style="margin-top: 10px;">
                   Present this to the guard when entering the school premises for verification. 
                  </p>
                </div>

                 <h3>
                    
                    <strong>YOU ARE OFFICIALLY ENROLLED!</strong><br>
                   
                  </h3>
                
                <!-- /.col -->
              </div>
              <!-- /.row -->

              <!-- this row will not appear when printing -->
              <div class="row no-print">
                <div class="col-12">
                  <a href="transaction-print.php" rel="noopener" target="_blank" class="btn btn-default"><i class="fa fa-print"></i> Print</a>
                  
                </div>
              </div>
            </div>
	      </section>
	     
	    </div>
	  </div>
  
  <script>
  window.addEventListener("load", window.print());
</script>

</div>

<?php include 'includes/scripts.php'; ?>
<script>

	$('#transelect').on('change', function(){
		var action = $(this).val();
		if(action == 'borrow'){
			window.location = 'transaction.php';
		}
		else{
			window.location = 'transaction.php?action='+action;
		}
	});
</script>
</body>
</html>