<?php include 'includes/session.php'; ?>
<?php
  $catid = 0;
  $where = '';
  if(isset($_GET['category'])){
    $catid = $_GET['category'];
    $where = 'WHERE books.category_id = '.$catid;
  }

?>
<?php $uid = $user['emp_id'];
//$class_id = $_GET['id'];

?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <?php 
       $sql1 = "SELECT cb.cb_code as 'CODE', CONCAT(p.period_name,' - ',p.period_semester) as period ,s.subject_code as 'Subject', s.subject_description as 'Desc' FROM tbl_class_schedule cs, tbl_subject s, tbl_period p, tbl_class_block cb WHERE cs.cssubject_id = s.subject_id and cs.csperiod_id = p.period_id and cb.cb_id = cs.class_block_id and cs.class_schedule_id = '$class_id'";
        $query1 = $conn->query($sql1);
        $row1 = $query1->fetch_assoc();

      ?>
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li><a href="subject.php"></i> Subjects Handled</a></li>
        <li class="active">Subjects</li>
      </ol>
    </section>
    <!-- Main content -->
    <section class="content">
     <style>
h1 {
  text-align: center;
}

h2 {
  text-align: center;
}

h3 {
  text-align: center;
}
h5 {
  text-align: center;
}

</style>
      <div class="row">
         <div class="invoice p-3 mb-3">
                <div class="col-12">
                  <h1 class="page-header">
                    <img src="ggggg.png" width="80" 
                    height="80" style = "position:absolute; left:110px; top:-25px;">
                    <strong>Cronasia Foundation College Inc. </strong><br>
                    <small>Andres-Dizon Bldg., Pioneer Ave., General Santos City</small> 
                  </h1>
                  </div>
                  <h3 style="line-height:10px;">
                   Assessment Report - Social Work DEPARTMENT<?php // echo $row1['period'];?>
                  </h3>
                  <h3>
                    <?php // echo $row1['CODE']." -  ".$row1['Subject']." - ".$row1['Desc'];?>
                  </h3>
              </div>
        <div class="col-xs-12">
          <div class="box">
            <div class="box-body">

                 <h4>Date Printed: <?php date_default_timezone_set('Asia/Manila');
                 echo date("Y-m-d"); ?> </h4>
              <table id="" class="table table-bordered">
                <thead>
                  <th>ID number</th>
                  <th>Last Name</th>
                  <th>First Name</th>
                  <th>Year Level</th>
                  <th>Scholarship</th>
                  <th>Current Account</th>
                  <th>Total Paid</th>
                  <th>Current Balance</th>

                  
                </thead>
                <tbody>
                  <?php
                    $sql = "SELECT s.s_id_no, s.s_fn,s.s_ln ,s.s_yr_lvl, ss.scholar_name FROM tbl_enrollment e, tbl_student s, tbl_scholarship_status ss WHERE e.estudent_id = s.s_id_no AND ss.scholar_id = s.s_scholarship AND e.eperiod_id = 142 and s.s_yr_lvl in ('4th Year', '4th Year Irreg.') AND s.s_course_id = 3 ORDER BY s.s_ln;";
                    $query = $conn->query($sql);
                    while($row = $query->fetch_assoc()){
                      $stuid = $row['s_id_no'];
                      $sql2 = "SELECT tbl_assessment_fee.af_subtotal_amount as 'Assessment', ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0) AS 'Institutional Discount', ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) as 'Discounted Assessment',tbl_pre_cashiering.amount_paid AS 'Down Payment', FORMAT(tbl_student_paid_account_breakdown.spab_add_adjusment, 2) AS 'Additional Adjustment', FORMAT(tbl_student_paid_account_breakdown.spab_less_adjusment, 2) AS 'Less Adjustment',ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment + tbl_assessment_fee.af_other_fee + tblpetition.Petition_Amount AS 'Total Assessment',((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment) * tbl_assessment_fee.af_prelim_percentage) - tbl_student_paid_account_breakdown.spab_prelim AS PRELIM,((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment) * tbl_assessment_fee.af_midterm_percentage) - tbl_student_paid_account_breakdown.spab_midterm AS MIDTERM,((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment) * tbl_assessment_fee.af_semifinal_percentage) - tbl_student_paid_account_breakdown.spab_semifinal AS SEMIFINAL,((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment) * tbl_assessment_fee.af_final_percentage) - tbl_student_paid_account_breakdown.spab_final AS FINAL,(((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment) * tbl_assessment_fee.af_prelim_percentage) - tbl_student_paid_account_breakdown.spab_prelim  + ((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment) * tbl_assessment_fee.af_midterm_percentage) - tbl_student_paid_account_breakdown.spab_midterm + ((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment) * tbl_assessment_fee.af_semifinal_percentage) - tbl_student_paid_account_breakdown.spab_semifinal + ((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_pre_cashiering.amount_paid - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment) * tbl_assessment_fee.af_final_percentage) - tbl_student_paid_account_breakdown.spab_final) as BALANCE,tblsum.total_paid - tbl_pre_cashiering.amount_paid AS TotalPaid, tbl_assessment_fee.af_other_fee, tbl_assessment_fee.af_id, tblpetition.Petition_Amount AS Petition FROM ((((tbl_assessment_fee JOIN tbl_pre_cashiering) JOIN tbl_student_paid_account_breakdown) JOIN tbl_assessment_institutional_discount) JOIN (SELECT sum(csh_total_amount) as 'total_paid', csh_stud_id, csh_period_id FROM tbl_cashiering where csh_period_id = 142 and csh_stud_id = '$stuid') as tblsum) JOIN (select t5.spab_period_id as 'AcadID',t5.spab_stud_id as 'StudID', if(t6.PetitionAmount is NULL, 0.00, t6.PetitionAmount) as 'Petition_Amount' from tbl_student_paid_account_breakdown t5 LEFT JOIN (select t3.sg_period_id as 'PeriodID', t3.sg_student_id as 'StudentID', SUM(t4.AmountPerStudent) as 'PetitionAmount' from tbl_students_grades t3 LEFT JOIN (SELECT t1.class_schedule_id as 'ClassID', t1.cs_amount as 'Amount', count(t2.sg_student_id) as 'Enrolled', t1.cs_amount/count(t2.sg_student_id) as 'AmountPerStudent' FROM tbl_class_schedule t1 LEFT JOIN tbl_students_grades t2 ON t1.class_schedule_id = t2.sg_class_id WHERE cs_is_petition = 'Yes' group by t1.`class_schedule_id`) t4 ON t3.sg_class_id = t4.ClassID where t3.sg_student_id = '$stuid' group by t3.sg_period_id) as t6 ON t5.spab_period_id = t6.PeriodID where t5.spab_stud_id = '$stuid' and t5.spab_period_id = 142) as tblpetition WHERE tbl_assessment_fee.af_id = tbl_pre_cashiering.ps_ass_id AND tbl_pre_cashiering.student_id = tbl_student_paid_account_breakdown.spab_stud_id AND tbl_pre_cashiering.period_id = tbl_student_paid_account_breakdown.spab_period_id AND tbl_assessment_fee.af_id = tbl_student_paid_account_breakdown.spab_ass_id and tbl_assessment_fee.af_id = tbl_assessment_institutional_discount.aid_assessment_id and tbl_pre_cashiering.ps_ass_id = tbl_assessment_institutional_discount.aid_assessment_id and tbl_pre_cashiering.ps_ass_id = tbl_assessment_institutional_discount.aid_assessment_id and tbl_student_paid_account_breakdown.spab_ass_id = tbl_assessment_institutional_discount.aid_assessment_id and tbl_pre_cashiering.student_id = tbl_assessment_institutional_discount.aid_student_id and tbl_student_paid_account_breakdown.spab_stud_id = tbl_assessment_institutional_discount.aid_student_id and tbl_pre_cashiering.period_id = tbl_assessment_institutional_discount.aid_period_id and tbl_student_paid_account_breakdown.spab_period_id = tbl_assessment_institutional_discount.aid_period_id and tbl_student_paid_account_breakdown.spab_stud_id = tblsum.csh_stud_id and tbl_student_paid_account_breakdown.spab_period_id = tblsum.csh_period_id and tbl_pre_cashiering.student_id = tblsum.csh_stud_id and tbl_pre_cashiering.period_id = tblsum.csh_period_id  AND tbl_student_paid_account_breakdown.spab_stud_id = tblpetition.StudID and tbl_student_paid_account_breakdown.spab_period_id = tblpetition.AcadID and tbl_student_paid_account_breakdown.spab_stud_id = '$stuid' AND tbl_assessment_fee.af_period_id = 142;";
                        $query2 = $conn->query($sql2);
                        $student2 = $query2->fetch_assoc();

                        $sql3 = "SELECT COALESCE(COALESCE(SUM((ROUND(tbl_assessment_fee.af_subtotal_amount - ROUND((tbl_assessment_fee.af_subtotal_amount * tbl_assessment_institutional_discount.aid_percentage),0),2) - tbl_student_paid_account_breakdown.spab_less_adjusment + tbl_student_paid_account_breakdown.spab_add_adjusment + tbl_assessment_fee.af_other_fee + tblpetition.Petition_Amount) ),0) - tblsum.total_paid,0) AS 'OldAccount' FROM (((((tbl_assessment_fee JOIN tbl_pre_cashiering) JOIN tbl_student_paid_account_breakdown) JOIN tbl_assessment_institutional_discount) JOIN tbl_period) JOIN (SELECT COALESCE(sum(csh_total_amount),0) as 'total_paid', csh_stud_id FROM tbl_cashiering, tbl_period where tbl_cashiering.csh_period_id = tbl_period.period_id and period_id NOT IN(142) and csh_stud_id = '$stuid') as tblsum) JOIN (select t5.spab_period_id as 'AcadID',t5.spab_stud_id as 'StudID', if(t6.PetitionAmount is NULL, 0.00, t6.PetitionAmount) as 'Petition_Amount' from tbl_student_paid_account_breakdown t5 LEFT JOIN (select t3.sg_period_id as 'PeriodID', t3.sg_student_id as 'StudentID', SUM(t4.AmountPerStudent) as 'PetitionAmount' from tbl_students_grades t3 LEFT JOIN (SELECT t1.class_schedule_id as 'ClassID', t1.cs_amount as 'Amount', count(t2.sg_student_id) as 'Enrolled', t1.cs_amount/count(t2.sg_student_id) as 'AmountPerStudent' FROM tbl_class_schedule t1 LEFT JOIN tbl_students_grades t2 ON t1.class_schedule_id = t2.sg_class_id WHERE cs_is_petition = 'Yes' group by t1.`class_schedule_id`) t4 ON t3.sg_class_id = t4.ClassID where t3.sg_student_id = '$stuid' group by t3.sg_period_id) as t6 ON t5.spab_period_id = t6.PeriodID JOIN tbl_period t7 ON t5.spab_period_id = t7.period_id where spab_stud_id = '$stuid' and t7.period_id NOT IN(142)) as tblpetition WHERE tbl_assessment_fee.af_id = tbl_pre_cashiering.ps_ass_id AND tbl_pre_cashiering.student_id = tbl_student_paid_account_breakdown.spab_stud_id AND tbl_pre_cashiering.period_id = tbl_student_paid_account_breakdown.spab_period_id AND tbl_assessment_fee.af_id = tbl_student_paid_account_breakdown.spab_ass_id AND tbl_assessment_fee.af_id = tbl_assessment_institutional_discount.aid_assessment_id AND tbl_pre_cashiering.ps_ass_id = tbl_assessment_institutional_discount.aid_assessment_id AND tbl_pre_cashiering.ps_ass_id = tbl_assessment_institutional_discount.aid_assessment_id AND tbl_student_paid_account_breakdown.spab_ass_id = tbl_assessment_institutional_discount.aid_assessment_id AND tbl_pre_cashiering.student_id = tbl_assessment_institutional_discount.aid_student_id AND tbl_student_paid_account_breakdown.spab_stud_id = tbl_assessment_institutional_discount.aid_student_id AND tbl_pre_cashiering.period_id = tbl_assessment_institutional_discount.aid_period_id AND tbl_student_paid_account_breakdown.spab_period_id = tbl_assessment_institutional_discount.aid_period_id AND tbl_pre_cashiering.period_id = tbl_period.period_id and tbl_student_paid_account_breakdown.spab_stud_id = tblsum.csh_stud_id and tbl_pre_cashiering.student_id = tblsum.csh_stud_id and tbl_student_paid_account_breakdown.spab_stud_id = tblpetition.StudID and tbl_student_paid_account_breakdown.spab_period_id = tblpetition.AcadID and tbl_student_paid_account_breakdown.spab_stud_id = '$stuid' and tbl_assessment_fee.af_period_id NOT IN(142);";
                          $query3 = $conn->query($sql3);
                          $student3 = $query3->fetch_assoc();

                        $oldacc = $student3['OldAccount'];
                        $netass = isset($student2['Discounted Assessment']) ? $student2['Discounted Assessment'] : 0;
                        $otherfee = isset($student2['af_other_fee']) ? $student2['af_other_fee'] : 0;
                        $petition = isset($student2['Petition']) ? $student2['Petition'] : 0 ;

                        $currentass = $netass + $otherfee + $oldacc;

                        $downpay = isset($student2['Down Payment']) ? $student2['Down Payment'] : 0;
                        $totalpaid = isset($student2['TotalPaid']) ? $student2['TotalPaid'] : 0;

                        $totalpayment = $downpay + $totalpaid;
                        $currentbal = $currentass - $totalpayment + $petition;

                      ?>
                        <tr>
                          <td><?php echo $row['s_id_no'];?></td>
                          <td><?php echo $row['s_ln'];?></td>
                          <td><?php echo $row['s_fn'];?></td>
                          <td><?php echo $row['s_yr_lvl'];?></td>
                          <td><?php echo $row['scholar_name'];?></td>
                          <td><?php echo number_format($currentass,2);?></td>
                          <td><?php echo number_format($totalpayment,2);?></td>
                           <td><?php echo number_format($currentbal,2);?></td>

                          
                        </tr>
                      <?php
                    }
                  ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      <div class="row">
                <!-- accepted payments column -->
                <div class="col-6">
                  <h4><strong>Prepared by: </strong></h4>
                  <h4 style="margin-top: 30px;">
                  <?php echo $user['emp_first_name'].' '.$user['emp_last_name']; ?>
                  </h4>

      </div>
    </div>
    </section>   
  </div>
  <?php include 'grade_modal.php'; ?>
  <?php include 'includes/footer.php'; ?>
  <?php include 'transaction_modal.php'; ?>
</div>
<script>
  window.addEventListener("load", window.print());
</script>
<?php include 'includes/scripts.php'; ?>
<script type="text/javascript">
  $(document).ready(function() {
    $('#editgrade').on('hide.bs.modal', function () {
        $(this).removeData('bs.modal');
    });
});
</script>
<script>
$(function(){
  $('#select_category').change(function(){
    var value = $(this).val();
    if(value == 0){
      window.location = 'book.php';
    }
    else{
      window.location = 'book.php?category='+value;
    }
  });

  $(document).on('click', '.edit', function(e){
    e.preventDefault();
    $('#edit').modal('show');
    var id = $(this).data('id');
    getRow(id);
  });

  $(document).on('click', '.edit', function(e){
    e.preventDefault();
    $('#delete').modal('show');
    var id = $(this).data('id');
    getRow(id);
  });
});

function getRow(id){
  $.ajax({
    type: 'POST',
    url: 'book_row.php',
    data: {id:id},
    dataType: 'json',
    success: function(response){
      $('.bookid').val(response.bookid);
      $('#edit_isbn').val(response.isbn);
      $('#edit_title').val(response.title);
      $('#catselect').val(response.category_id).html(response.name);
      $('#edit_author').val(response.author);
      $('#edit_publisher').val(response.publisher);
      $('#datepicker_edit').val(response.publish_date);
      $('#del_book').html(response.title);
    }
  });
}
</script>
</body>
</html>
