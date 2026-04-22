<?php include 'includes/session.php'; ?>
<?php include 'includes/header.php'; ?>

<?php
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$allowedStatus = ['PENDING', 'APPROVED', 'REJECTED', 'ALL'];
$filter_status = isset($_GET['status']) ? trim($_GET['status']) : 'PENDING';
if(!in_array($filter_status, $allowedStatus, true)){
  $filter_status = 'PENDING';
}
?>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Employee Information Requests</h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Employee Information Requests</li>
      </ol>
    </section>

    <section class="content">
      <?php
        if(isset($_SESSION['error'])){
          echo "
            <div class='alert alert-danger alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert' aria-hidden='true'>&times;</button>
              <h4><i class='icon fa fa-warning'></i> Error!</h4>
              ".h($_SESSION['error'])."
            </div>
          ";
          unset($_SESSION['error']);
        }

        if(isset($_SESSION['success'])){
          echo "
            <div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert' aria-hidden='true'>&times;</button>
              <h4><i class='icon fa fa-check'></i> Success!</h4>
              ".h($_SESSION['success'])."
            </div>
          ";
          unset($_SESSION['success']);
        }
      ?>

      <div class="row">
        <div class="col-xs-12">
          <div class="box">

            <div class="box-header with-border">
              <h3 class="box-title">List of Employee Update Requests</h3>

              <div class="pull-right" style="display:flex; gap:10px; align-items:center;">
                <form method="GET" action="employee_update_requests.php" style="display:flex; gap:10px; align-items:center; margin:0;">
                  <div>
                    <label style="margin:0; font-weight:600;">Status:</label>
                    <select name="status" class="form-control input-sm" style="width:150px;">
                      <option value="PENDING" <?php echo ($filter_status==='PENDING') ? 'selected' : ''; ?>>PENDING</option>
                      <option value="APPROVED" <?php echo ($filter_status==='APPROVED') ? 'selected' : ''; ?>>APPROVED</option>
                      <option value="REJECTED" <?php echo ($filter_status==='REJECTED') ? 'selected' : ''; ?>>REJECTED</option>
                      <option value="ALL" <?php echo ($filter_status==='ALL') ? 'selected' : ''; ?>>ALL</option>
                    </select>
                  </div>

                  <div style="padding-top:18px;">
                    <button type="submit" class="btn btn-default btn-sm btn-flat">
                      <i class="fa fa-filter"></i> Apply
                    </button>
                    <a href="employee_update_requests.php" class="btn btn-default btn-sm btn-flat">
                      <i class="fa fa-refresh"></i> Reset
                    </a>
                  </div>
                </form>
              </div>
            </div>

            <div class="box-body">
              <table id="example1" class="table table-bordered table-striped">
                <thead>
                  <th>Request ID</th>
                  <th>Bio ID</th>
                  <th>Employee Name</th>
                  <th>Status</th>
                  <th>Date Requested</th>
                  <th>Date Reviewed</th>
                  <th>Turnaround</th>
                  <th>Tools</th>
                </thead>
                <tbody>
                  <?php
                    $sql = "
                      SELECT
                        r.req_id,
                        r.emp_id,
                        r.emp_code,
                        r.request_status,
                        r.requested_at,
                        r.reviewed_at,
                        r.turnaround_hours,
                        r.turnaround_days,
                        r.admin_remarks,

                        e.emp_first_name AS current_first_name,
                        e.emp_middle_name AS current_middle_name,
                        e.emp_last_name AS current_last_name,

                        ua.ua_first_name,
                        ua.ua_last_name

                      FROM tbl_employee_update_requests r
                      LEFT JOIN tbl_employee e ON e.emp_id = r.emp_id
                      LEFT JOIN tbl_user_account ua ON ua.ua_id = r.reviewed_by
                    ";

                    if($filter_status !== 'ALL'){
                      $sql .= " WHERE r.request_status = ? ";
                    }

                    $sql .= " ORDER BY 
                                CASE WHEN r.request_status = 'PENDING' THEN 0 ELSE 1 END,
                                r.req_id DESC";

                    $stmt = $conn->prepare($sql);
                    if($filter_status !== 'ALL'){
                      $stmt->bind_param("s", $filter_status);
                    }
                    $stmt->execute();
                    $query = $stmt->get_result();

                    while($row = $query->fetch_assoc()){
                      $empName = trim(($row['current_last_name'] ?? '').', '.($row['current_first_name'] ?? '').' '.($row['current_middle_name'] ?? ''));
                      $reviewedBy = trim(($row['ua_first_name'] ?? '').' '.($row['ua_last_name'] ?? ''));

                      $status = strtoupper((string)$row['request_status']);
                      if($status === 'PENDING'){
                        $statusLabel = "<span class='label label-warning'>PENDING</span>";
                      }elseif($status === 'APPROVED'){
                        $statusLabel = "<span class='label label-success'>APPROVED</span>";
                      }else{
                        $statusLabel = "<span class='label label-danger'>REJECTED</span>";
                      }

                      $turnaroundText = '';
                      if($row['turnaround_hours'] !== null && $row['turnaround_hours'] !== ''){
                        $turnaroundText = number_format((float)$row['turnaround_hours'], 2).' hrs';
                        if($row['turnaround_days'] !== null && $row['turnaround_days'] !== ''){
                          $turnaroundText .= ' / '.number_format((float)$row['turnaround_days'], 2).' days';
                        }
                      }else{
                        $turnaroundText = '-';
                      }

                      echo "
                        <tr>
                          <td>".h($row['req_id'])."</td>
                          <td>".h($row['emp_code'])."</td>
                          <td>".h($empName)."</td>
                          <td>".$statusLabel."</td>
                          <td>".h($row['requested_at'])."</td>
                          <td>".h($row['reviewed_at'] ?: '-')."</td>
                          <td>".h($turnaroundText)."</td>
                          <td>
                            <button class='btn btn-info btn-sm btn-flat view-request' data-id='".(int)$row['req_id']."'>
                              <i class='fa fa-search'></i> View
                            </button>
                          </td>
                        </tr>
                      ";
                    }
                    $stmt->close();
                  ?>
                </tbody>
              </table>
            </div>

          </div>
        </div>
      </div>

    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>

<div class="modal fade" id="viewRequestModal">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="POST" action="employee_request_action.php" class="form-horizontal">

        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
          <h4 class="modal-title"><b>Review Employee Information Request</b></h4>
        </div>

        <div class="modal-body">
          <input type="hidden" name="req_id" id="req_id">

          <div class="row">
            <div class="col-sm-6">
              <table class="table table-bordered">
                <tr><th colspan="2" class="text-center bg-primary">Request Details</th></tr>
                <tr><th style="width:180px;">Request ID</th><td id="req_req_id"></td></tr>
                <tr><th>Bio ID</th><td id="req_emp_code"></td></tr>
                <tr><th>Employee Name</th><td id="req_emp_name"></td></tr>
                <tr><th>Status</th><td id="req_status"></td></tr>
                <tr><th>Date Requested</th><td id="req_requested_at"></td></tr>
                <tr><th>Date Reviewed</th><td id="req_reviewed_at"></td></tr>
                <tr><th>Turnaround</th><td id="req_turnaround"></td></tr>
              </table>
            </div>

            <div class="col-sm-6">
              <table class="table table-bordered">
                <tr><th colspan="2" class="text-center bg-primary">Admin Review</th></tr>
                <tr>
                  <th style="width:180px;">Admin Remarks</th>
                  <td>
                    <textarea class="form-control" name="admin_remarks" id="admin_remarks" rows="6" placeholder="Enter remarks here..."></textarea>
                  </td>
                </tr>
              </table>
            </div>
          </div>

          <div class="nav-tabs-custom">
            <ul class="nav nav-tabs">
              <li class="active"><a href="#tab_personal" data-toggle="tab">Personal</a></li>
              <li><a href="#tab_education" data-toggle="tab">Education</a></li>
              <li><a href="#tab_guardian" data-toggle="tab">Guardian</a></li>
              <li><a href="#tab_government" data-toggle="tab">Government</a></li>
            </ul>

            <div class="tab-content">

              <div class="active tab-pane" id="tab_personal">
                <table class="table table-bordered table-striped">
                  <thead>
                    <tr>
                      <th style="width:220px;">Field</th>
                      <th>Current Value</th>
                      <th>Requested Value</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr><th>First Name</th><td id="cur_emp_first_name"></td><td id="new_emp_first_name"></td></tr>
                    <tr><th>Middle Name</th><td id="cur_emp_middle_name"></td><td id="new_emp_middle_name"></td></tr>
                    <tr><th>Last Name</th><td id="cur_emp_last_name"></td><td id="new_emp_last_name"></td></tr>
                    <tr><th>Gender</th><td id="cur_emp_gender"></td><td id="new_emp_gender"></td></tr>
                    <tr><th>Birthdate</th><td id="cur_birthdate"></td><td id="new_birthdate"></td></tr>
                    <tr><th>Place of Birth</th><td id="cur_place_of_birth"></td><td id="new_place_of_birth"></td></tr>
                    <tr><th>Civil Status</th><td id="cur_civil_status"></td><td id="new_civil_status"></td></tr>
                    <tr><th>Address</th><td id="cur_emp_address"></td><td id="new_emp_address"></td></tr>
                    <tr><th>Email</th><td id="cur_email"></td><td id="new_email"></td></tr>
                    <tr><th>Contact No.</th><td id="cur_contact_no"></td><td id="new_contact_no"></td></tr>
                  </tbody>
                </table>
              </div>

              <div class="tab-pane" id="tab_education">
                <table class="table table-bordered table-striped">
                  <thead>
                    <tr>
                      <th style="width:220px;">Field</th>
                      <th>Current Value</th>
                      <th>Requested Value</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr><th>School Graduated</th><td id="cur_school_graduated"></td><td id="new_school_graduated"></td></tr>
                    <tr><th>Year Graduated</th><td id="cur_year_graduated"></td><td id="new_year_graduated"></td></tr>
                    <tr><th>Degree Attained</th><td id="cur_degree_attained"></td><td id="new_degree_attained"></td></tr>

                    <tr><th>Elem School</th><td id="cur_elem_school_attended"></td><td id="new_elem_school_attended"></td></tr>
                    <tr><th>Elem Year</th><td id="cur_elem_year_graduated"></td><td id="new_elem_year_graduated"></td></tr>
                    <tr><th>Elem Awards</th><td id="cur_elem_awards_attained"></td><td id="new_elem_awards_attained"></td></tr>

                    <tr><th>Sec School</th><td id="cur_sec_school_attended"></td><td id="new_sec_school_attended"></td></tr>
                    <tr><th>Sec Year</th><td id="cur_sec_year_graduated"></td><td id="new_sec_year_graduated"></td></tr>
                    <tr><th>Sec Awards</th><td id="cur_sec_awards_attained"></td><td id="new_sec_awards_attained"></td></tr>

                    <tr><th>Tertiary School</th><td id="cur_ter_school_attended"></td><td id="new_ter_school_attended"></td></tr>
                    <tr><th>Tertiary Year</th><td id="cur_ter_year_graduated"></td><td id="new_ter_year_graduated"></td></tr>
                    <tr><th>Tertiary Awards</th><td id="cur_ter_awards_attained"></td><td id="new_ter_awards_attained"></td></tr>

                    <tr><th>Postgrad School</th><td id="cur_postgrad_school_attended"></td><td id="new_postgrad_school_attended"></td></tr>
                    <tr><th>Postgrad Year</th><td id="cur_postgrad_year_graduated"></td><td id="new_postgrad_year_graduated"></td></tr>
                    <tr><th>Postgrad Awards</th><td id="cur_postgrad_awards_attained"></td><td id="new_postgrad_awards_attained"></td></tr>

                    <tr><th>Eligibility</th><td id="cur_eligibility_acquired"></td><td id="new_eligibility_acquired"></td></tr>
                    <tr><th>License Number</th><td id="cur_license_number"></td><td id="new_license_number"></td></tr>
                    <tr><th>License Valid Until</th><td id="cur_license_valid_until"></td><td id="new_license_valid_until"></td></tr>
                    <tr><th>License Rating</th><td id="cur_license_rating"></td><td id="new_license_rating"></td></tr>
                  </tbody>
                </table>
              </div>

              <div class="tab-pane" id="tab_guardian">
                <table class="table table-bordered table-striped">
                  <thead>
                    <tr>
                      <th style="width:220px;">Field</th>
                      <th>Current Value</th>
                      <th>Requested Value</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr><th>Guardian Name</th><td id="cur_emp_g_name"></td><td id="new_emp_g_name"></td></tr>
                    <tr><th>Guardian Address</th><td id="cur_emp_g_address"></td><td id="new_emp_g_address"></td></tr>
                    <tr><th>Guardian Occupation</th><td id="cur_emp_g_occu"></td><td id="new_emp_g_occu"></td></tr>
                    <tr><th>Guardian Contact</th><td id="cur_emp_g_contact"></td><td id="new_emp_g_contact"></td></tr>
                  </tbody>
                </table>
              </div>

              <div class="tab-pane" id="tab_government">
                <table class="table table-bordered table-striped">
                  <thead>
                    <tr>
                      <th style="width:220px;">Field</th>
                      <th>Current Value</th>
                      <th>Requested Value</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr><th>TESDA</th><td id="cur_is_tesda"></td><td id="new_is_tesda"></td></tr>
                    <tr><th>TESDA Certificate</th><td id="cur_tesda_cert"></td><td id="new_tesda_cert"></td></tr>
                    <tr><th>SSS</th><td id="cur_emp_sss"></td><td id="new_emp_sss"></td></tr>
                    <tr><th>PhilHealth</th><td id="cur_emp_philhealth"></td><td id="new_emp_philhealth"></td></tr>
                    <tr><th>Pag-IBIG</th><td id="cur_emp_pagibig"></td><td id="new_emp_pagibig"></td></tr>
                    <tr><th>TIN</th><td id="cur_emp_tin"></td><td id="new_emp_tin"></td></tr>
                  </tbody>
                </table>
              </div>

            </div>
          </div>

        </div>

        <div class="modal-footer">
          <button type="submit" name="action" value="reject" class="btn btn-danger btn-flat">
            <i class="fa fa-times"></i> Reject
          </button>
          <button type="submit" name="action" value="approve" class="btn btn-success btn-flat">
            <i class="fa fa-check"></i> Approve
          </button>
          <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal">Close</button>
        </div>

      </form>
    </div>
  </div>
</div>

<script>
function safeVal(v){
  return (v === null || v === undefined || v === '') ? '-' : v;
}

$(function(){
  $(document).on('click', '.view-request', function(e){
    e.preventDefault();
    var req_id = $(this).data('id');

    $.ajax({
      type: 'POST',
      url: 'employee_update_request_row.php',
      data: {req_id:req_id},
      dataType: 'json',
      success: function(response){
        if(response.error){
          alert(response.error);
          return;
        }

        $('#req_id').val(response.req.req_id);
        $('#req_req_id').text(safeVal(response.req.req_id));
        $('#req_emp_code').text(safeVal(response.req.emp_code));
        $('#req_emp_name').text(safeVal(response.req.emp_name));
        $('#req_status').html(response.req.status_badge);
        $('#req_requested_at').text(safeVal(response.req.requested_at));
        $('#req_reviewed_at').text(safeVal(response.req.reviewed_at));
        $('#req_turnaround').text(safeVal(response.req.turnaround_text));
        $('#admin_remarks').val(response.req.admin_remarks || '');

        // personal
        $('#cur_emp_first_name').text(safeVal(response.current.emp_first_name));
        $('#new_emp_first_name').text(safeVal(response.request.emp_first_name));

        $('#cur_emp_middle_name').text(safeVal(response.current.emp_middle_name));
        $('#new_emp_middle_name').text(safeVal(response.request.emp_middle_name));

        $('#cur_emp_last_name').text(safeVal(response.current.emp_last_name));
        $('#new_emp_last_name').text(safeVal(response.request.emp_last_name));

        $('#cur_emp_gender').text(safeVal(response.current.emp_gender));
        $('#new_emp_gender').text(safeVal(response.request.emp_gender));

        $('#cur_birthdate').text(safeVal(response.current.birthdate));
        $('#new_birthdate').text(safeVal(response.request.birthdate));

        $('#cur_place_of_birth').text(safeVal(response.current.place_of_birth));
        $('#new_place_of_birth').text(safeVal(response.request.place_of_birth));

        $('#cur_civil_status').text(safeVal(response.current.civil_status));
        $('#new_civil_status').text(safeVal(response.request.civil_status));

        $('#cur_emp_address').text(safeVal(response.current.emp_address));
        $('#new_emp_address').text(safeVal(response.request.emp_address));

        $('#cur_email').text(safeVal(response.current.email));
        $('#new_email').text(safeVal(response.request.email));

        $('#cur_contact_no').text(safeVal(response.current.contact_no));
        $('#new_contact_no').text(safeVal(response.request.contact_no));

        // education
        $('#cur_school_graduated').text(safeVal(response.current.school_graduated));
        $('#new_school_graduated').text(safeVal(response.request.school_graduated));

        $('#cur_year_graduated').text(safeVal(response.current.year_graduated));
        $('#new_year_graduated').text(safeVal(response.request.year_graduated));

        $('#cur_degree_attained').text(safeVal(response.current.degree_attained));
        $('#new_degree_attained').text(safeVal(response.request.degree_attained));

        $('#cur_elem_school_attended').text(safeVal(response.current.elem_school_attended));
        $('#new_elem_school_attended').text(safeVal(response.request.elem_school_attended));

        $('#cur_elem_year_graduated').text(safeVal(response.current.elem_year_graduated));
        $('#new_elem_year_graduated').text(safeVal(response.request.elem_year_graduated));

        $('#cur_elem_awards_attained').text(safeVal(response.current.elem_awards_attained));
        $('#new_elem_awards_attained').text(safeVal(response.request.elem_awards_attained));

        $('#cur_sec_school_attended').text(safeVal(response.current.sec_school_attended));
        $('#new_sec_school_attended').text(safeVal(response.request.sec_school_attended));

        $('#cur_sec_year_graduated').text(safeVal(response.current.sec_year_graduated));
        $('#new_sec_year_graduated').text(safeVal(response.request.sec_year_graduated));

        $('#cur_sec_awards_attained').text(safeVal(response.current.sec_awards_attained));
        $('#new_sec_awards_attained').text(safeVal(response.request.sec_awards_attained));

        $('#cur_ter_school_attended').text(safeVal(response.current.ter_school_attended));
        $('#new_ter_school_attended').text(safeVal(response.request.ter_school_attended));

        $('#cur_ter_year_graduated').text(safeVal(response.current.ter_year_graduated));
        $('#new_ter_year_graduated').text(safeVal(response.request.ter_year_graduated));

        $('#cur_ter_awards_attained').text(safeVal(response.current.ter_awards_attained));
        $('#new_ter_awards_attained').text(safeVal(response.request.ter_awards_attained));

        $('#cur_postgrad_school_attended').text(safeVal(response.current.postgrad_school_attended));
        $('#new_postgrad_school_attended').text(safeVal(response.request.postgrad_school_attended));

        $('#cur_postgrad_year_graduated').text(safeVal(response.current.postgrad_year_graduated));
        $('#new_postgrad_year_graduated').text(safeVal(response.request.postgrad_year_graduated));

        $('#cur_postgrad_awards_attained').text(safeVal(response.current.postgrad_awards_attained));
        $('#new_postgrad_awards_attained').text(safeVal(response.request.postgrad_awards_attained));

        $('#cur_eligibility_acquired').text(safeVal(response.current.eligibility_acquired));
        $('#new_eligibility_acquired').text(safeVal(response.request.eligibility_acquired));

        $('#cur_license_number').text(safeVal(response.current.license_number));
        $('#new_license_number').text(safeVal(response.request.license_number));

        $('#cur_license_valid_until').text(safeVal(response.current.license_valid_until));
        $('#new_license_valid_until').text(safeVal(response.request.license_valid_until));

        $('#cur_license_rating').text(safeVal(response.current.license_rating));
        $('#new_license_rating').text(safeVal(response.request.license_rating));

        // guardian
        $('#cur_emp_g_name').text(safeVal(response.current.emp_g_name));
        $('#new_emp_g_name').text(safeVal(response.request.emp_g_name));

        $('#cur_emp_g_address').text(safeVal(response.current.emp_g_address));
        $('#new_emp_g_address').text(safeVal(response.request.emp_g_address));

        $('#cur_emp_g_occu').text(safeVal(response.current.emp_g_occu));
        $('#new_emp_g_occu').text(safeVal(response.request.emp_g_occu));

        $('#cur_emp_g_contact').text(safeVal(response.current.emp_g_contact));
        $('#new_emp_g_contact').text(safeVal(response.request.emp_g_contact));

        // gov
        $('#cur_is_tesda').text(safeVal(response.current.is_tesda));
        $('#new_is_tesda').text(safeVal(response.request.is_tesda));

        $('#cur_tesda_cert').text(safeVal(response.current.tesda_cert));
        $('#new_tesda_cert').text(safeVal(response.request.tesda_cert));

        $('#cur_emp_sss').text(safeVal(response.current.emp_sss));
        $('#new_emp_sss').text(safeVal(response.request.emp_sss));

        $('#cur_emp_philhealth').text(safeVal(response.current.emp_philhealth));
        $('#new_emp_philhealth').text(safeVal(response.request.emp_philhealth));

        $('#cur_emp_pagibig').text(safeVal(response.current.emp_pagibig));
        $('#new_emp_pagibig').text(safeVal(response.request.emp_pagibig));

        $('#cur_emp_tin').text(safeVal(response.current.emp_tin));
        $('#new_emp_tin').text(safeVal(response.request.emp_tin));

        if(response.req.request_status !== 'PENDING'){
          $('button[name="action"]').prop('disabled', true);
          $('#admin_remarks').prop('readonly', true);
        }else{
          $('button[name="action"]').prop('disabled', false);
          $('#admin_remarks').prop('readonly', false);
        }

        $('#viewRequestModal').modal('show');
      },
      error: function(){
        alert('Failed to load request details.');
      }
    });
  });
});
</script>

</body>
</html>