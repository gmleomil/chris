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
      <h1>Employee Document Requests</h1>
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Employee Document Requests</li>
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
              <h3 class="box-title">List of Employee Document Upload Requests</h3>

              <div class="pull-right" style="display:flex; gap:10px; align-items:center;">
                <form method="GET" action="employee_document_requests.php" style="display:flex; gap:10px; align-items:center; margin:0;">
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
                    <a href="employee_document_requests.php" class="btn btn-default btn-sm btn-flat">
                      <i class="fa fa-refresh"></i> Reset
                    </a>
                  </div>
                </form>
              </div>
            </div>

            <div class="box-body">
              <table id="example1" class="table table-bordered table-striped">
                <thead>
                  <tr>
                    <th>Request ID</th>
                    <th>Bio ID</th>
                    <th>Employee Name</th>
                    <th>Document Type</th>
                    <th>Doc No.</th>
                    <th>Status</th>
                    <th>Date Requested</th>
                    <th>Date Reviewed</th>
                    <th>Turnaround</th>
                    <th style="width:120px;">Tools</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                    $sql = "
                      SELECT
                        r.req_id,
                        r.emp_id,
                        r.emp_code,
                        r.doc_number,
                        r.request_status,
                        r.requested_at,
                        r.reviewed_at,
                        r.turnaround_hours,
                        r.turnaround_days,
                        r.original_name,
                        r.file_size,
                        r.admin_remarks,
                        dt.doc_type_name,
                        e.emp_first_name,
                        e.emp_middle_name,
                        e.emp_last_name
                      FROM tbl_employee_document_requests r
                      LEFT JOIN tbl_document_types dt ON dt.doc_type_id = r.doc_type_id
                      LEFT JOIN tbl_employee e ON e.emp_id = r.emp_id
                    ";

                    if($filter_status !== 'ALL'){
                      $sql .= " WHERE r.request_status = ? ";
                    }

                    $sql .= " ORDER BY
                                CASE WHEN r.request_status='PENDING' THEN 0 ELSE 1 END,
                                r.req_id DESC";

                    $stmt = $conn->prepare($sql);

                    if($filter_status !== 'ALL'){
                      $stmt->bind_param("s", $filter_status);
                    }

                    $stmt->execute();
                    $query = $stmt->get_result();

                    while($row = $query->fetch_assoc()){
                      $empName = trim(
                        ($row['emp_last_name'] ?? '').', '.
                        ($row['emp_first_name'] ?? '').' '.
                        ($row['emp_middle_name'] ?? '')
                      );

                      $status = strtoupper((string)$row['request_status']);
                      if($status === 'PENDING'){
                        $statusLabel = "<span class='label label-warning'>PENDING</span>";
                      }elseif($status === 'APPROVED'){
                        $statusLabel = "<span class='label label-success'>APPROVED</span>";
                      }else{
                        $statusLabel = "<span class='label label-danger'>REJECTED</span>";
                      }

                      $turnaroundText = '-';
                      if($row['turnaround_hours'] !== null && $row['turnaround_hours'] !== ''){
                        $turnaroundText = number_format((float)$row['turnaround_hours'], 2).' hrs';
                        if($row['turnaround_days'] !== null && $row['turnaround_days'] !== ''){
                          $turnaroundText .= ' / '.number_format((float)$row['turnaround_days'], 2).' days';
                        }
                      }

                      echo "
                        <tr>
                          <td>".h($row['req_id'])."</td>
                          <td>".h($row['emp_code'])."</td>
                          <td>".h($empName)."</td>
                          <td>".h($row['doc_type_name'] ?? '')."</td>
                          <td>".h($row['doc_number'] ?? '')."</td>
                          <td>".$statusLabel."</td>
                          <td>".h($row['requested_at'] ?? '')."</td>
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
      <form method="POST" action="employee_document_request_action.php">

        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
          <h4 class="modal-title"><b>Review Employee Document Request</b></h4>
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
                <tr><th>Document Type</th><td id="req_doc_type_name"></td></tr>
                <tr><th>Document No.</th><td id="req_doc_number"></td></tr>
                <tr><th>Issue Date</th><td id="req_issue_date"></td></tr>
                <tr><th>Expiry Date</th><td id="req_expiry_date"></td></tr>
                <tr><th>Status</th><td id="req_status"></td></tr>
                <tr><th>Date Requested</th><td id="req_requested_at"></td></tr>
                <tr><th>Date Reviewed</th><td id="req_reviewed_at"></td></tr>
                <tr><th>Turnaround</th><td id="req_turnaround"></td></tr>
              </table>
            </div>

            <div class="col-sm-6">
              <table class="table table-bordered">
                <tr><th colspan="2" class="text-center bg-primary">File / Review</th></tr>
                <tr><th style="width:180px;">Original File</th><td id="req_original_name"></td></tr>
                <tr><th>File Size</th><td id="req_file_size"></td></tr>
                <tr><th>Employee Remarks</th><td id="req_employee_remarks"></td></tr>
                <tr>
                  <th>View PDF</th>
                  <td><span id="req_view_link"></span></td>
                </tr>
                <tr>
                  <th>Admin Remarks</th>
                  <td>
                    <textarea class="form-control" name="admin_remarks" id="admin_remarks" rows="5" placeholder="Enter remarks here..."></textarea>
                  </td>
                </tr>
              </table>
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
      url: 'employee_document_request_row.php',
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
        $('#req_doc_type_name').text(safeVal(response.req.doc_type_name));
        $('#req_doc_number').text(safeVal(response.req.doc_number));
        $('#req_issue_date').text(safeVal(response.req.issue_date));
        $('#req_expiry_date').text(safeVal(response.req.expiry_date));
        $('#req_status').html(response.req.status_badge);
        $('#req_requested_at').text(safeVal(response.req.requested_at));
        $('#req_reviewed_at').text(safeVal(response.req.reviewed_at));
        $('#req_turnaround').text(safeVal(response.req.turnaround_text));
        $('#req_original_name').text(safeVal(response.req.original_name));
        $('#req_file_size').text(safeVal(response.req.file_size_text));
        $('#req_employee_remarks').text(safeVal(response.req.employee_remarks));
        $('#admin_remarks').val(response.req.admin_remarks || '');

        if(response.req.view_url){
          $('#req_view_link').html(
            '<a class="btn btn-info btn-sm" target="_blank" href="'+response.req.view_url+'"><i class="fa fa-eye"></i> View PDF</a>'
          );
        }else{
          $('#req_view_link').html('<span class="text-muted">No file available</span>');
        }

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