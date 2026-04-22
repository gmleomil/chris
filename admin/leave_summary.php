<?php
include 'includes/session.php';
include 'includes/header.php';

date_default_timezone_set('Asia/Manila');
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
if($year < 2000 || $year > 2100) $year = (int)date('Y');

// Alerts
$alertHtml = '';
if(isset($_SESSION['error'])){
  $alertHtml .= "<div class='alert alert-danger'>".h($_SESSION['error'])."</div>";
  unset($_SESSION['error']);
}
if(isset($_SESSION['success'])){
  $alertHtml .= "<div class='alert alert-success'>".h($_SESSION['success'])."</div>";
  unset($_SESSION['success']);
}

// Load rows
$rows = [];
$sql = "
  SELECT
    e.emp_code,
    CONCAT(e.emp_last_name, ', ', e.emp_first_name) AS emp_name,
    e.emp_status,

    MAX(CASE WHEN t.leave_code='ANNUAL' THEN c.total_credits END) AS annual_total,
    MAX(CASE WHEN t.leave_code='ANNUAL' THEN c.used_credits END) AS annual_used,
    MAX(CASE WHEN t.leave_code='ANNUAL' THEN c.remaining_credits END) AS annual_rem,

    MAX(CASE WHEN t.leave_code='BEREAVEMENT' THEN c.total_credits END) AS ber_total,
    MAX(CASE WHEN t.leave_code='BEREAVEMENT' THEN c.used_credits END) AS ber_used,
    MAX(CASE WHEN t.leave_code='BEREAVEMENT' THEN c.remaining_credits END) AS ber_rem

  FROM tbl_employee e
  LEFT JOIN tbl_leave_credits c
    ON c.emp_code=e.emp_code
   AND c.year_applicable=?
  LEFT JOIN tbl_leave_types t
    ON t.leave_type_id=c.leave_type_id

  WHERE e.is_active='Active'
    AND e.emp_status IN ('FULL TIME','FULL TIME PROBATIONARY')

  GROUP BY e.emp_code, emp_name, e.emp_status
  ORDER BY emp_name ASC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $year);
$stmt->execute();
$res = $stmt->get_result();
while($r=$res->fetch_assoc()) $rows[]=$r;
$stmt->close();

function showNum($v){
  if($v === null || $v === '') return "0.00";
  return number_format((float)$v, 2);
}
?>

<body class="hold-transition skin-blue sidebar-mini">
<style>
/* ✅ FIX spacing + big blank header caused by multi-row header + DataTables */
#leaveSumTable { table-layout: fixed; width: 100%; }
#leaveSumTable thead th { white-space: nowrap; vertical-align: middle; }
#leaveSumTable thead tr:first-child th { padding-top: 6px; padding-bottom: 6px; }
#leaveSumTable thead tr:nth-child(2) th { padding-top: 6px; padding-bottom: 6px; }
#leaveSumTable td { vertical-align: middle; }
#leaveSumTable td.actions { white-space: nowrap; }

/* Make DataTables header not create weird height */
table.dataTable thead th, table.dataTable thead td { border-bottom: 1px solid #ddd !important; }
.dataTables_wrapper .dataTables_filter { margin-bottom: 0; }
</style>

<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Leave <small>Summary / Monitoring</small></h1>
    </section>

    <section class="content">
      <?php echo $alertHtml; ?>

      <div class="box box-primary">
        <div class="box-header with-border">
          <h3 class="box-title">Leave Credits Summary (Year <?php echo (int)$year; ?>)</h3>

          <div class="box-tools pull-right">
            <a class="btn btn-default btn-sm" href="leave_credit_engine.php?year=<?php echo (int)$year; ?>">
              <i class="fa fa-refresh"></i> Run Credit Engine
            </a>
            <a class="btn btn-primary btn-sm" target="_blank" href="leave_summary_print.php?year=<?php echo (int)$year; ?>">
              <i class="fa fa-print"></i> Print Report
            </a>
          </div>
        </div>

        <div class="box-body">

          <form method="get" class="form-inline" style="margin-bottom:10px;">
            <label>Year</label>
            <input type="number" class="form-control" name="year" min="2000" max="2100" value="<?php echo (int)$year; ?>">
            <button type="submit" class="btn btn-primary" style="margin-left:10px;">
              <i class="fa fa-search"></i> Load
            </button>
          </form>

          <div class="table-responsive">
            <table id="leaveSumTable" class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th rowspan="2" style="width:80px;">Emp<br>Code</th>
                  <th rowspan="2" style="width:250px;">Employee Name</th>
                  <th rowspan="2" style="width:170px;">Status</th>

                  <th colspan="3" class="text-center">Annual</th>
                  <th colspan="3" class="text-center">Bereavement</th>

                  <th rowspan="2" style="width:180px;">Actions</th>
                </tr>
                <tr>
                  <th style="width:80px;">Total</th>
                  <th style="width:80px;">Used</th>
                  <th style="width:90px;">Remaining</th>

                  <th style="width:80px;">Total</th>
                  <th style="width:80px;">Used</th>
                  <th style="width:90px;">Remaining</th>
                </tr>
              </thead>

              <tbody>
                <?php foreach($rows as $r): ?>
                <tr>
                  <td><?php echo h($r['emp_code']); ?></td>
                  <td><?php echo h($r['emp_name']); ?></td>
                  <td><?php echo h($r['emp_status']); ?></td>

                  <td><?php echo h(showNum($r['annual_total'])); ?></td>
                  <td><?php echo h(showNum($r['annual_used'])); ?></td>
                  <td><b><?php echo h(showNum($r['annual_rem'])); ?></b></td>

                  <td><?php echo h(showNum($r['ber_total'])); ?></td>
                  <td><?php echo h(showNum($r['ber_used'])); ?></td>
                  <td><b><?php echo h(showNum($r['ber_rem'])); ?></b></td>

                  <td class="actions">
                    <button type="button" class="btn btn-primary btn-xs otherBtn"
                      data-emp="<?php echo h($r['emp_code']); ?>"
                      data-name="<?php echo h($r['emp_name']); ?>">
                      <i class="fa fa-folder-open"></i> Other Leaves
                    </button>

                    <a class="btn btn-info btn-xs"
                       href="leave_requests_admin.php?status=ALL&emp_code=<?php echo urlencode($r['emp_code']); ?>">
                      <i class="fa fa-eye"></i> Requests
                    </a>
                  </td>
                </tr>
                <?php endforeach; ?>

                <?php if(empty($rows)): ?>
                  <tr><td colspan="10" class="text-center text-muted">No employees found.</td></tr>
                <?php endif; ?>
              </tbody>

            </table>
          </div>

          <p class="text-muted" style="margin-top:8px;">
            Main table shows <b>Annual</b> and <b>Bereavement</b>. Click <b>Other Leaves</b> to view Maternity, Paternity, Educational, etc.
          </p>

        </div>
      </div>

    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>

<!-- OTHER LEAVES MODAL -->
<div class="modal fade" id="otherModal">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">
          <b>Other Leaves</b> - <span id="m_emp_name"></span> (<span id="m_emp_code"></span>)
        </h4>
      </div>
      <div class="modal-body">
        <p class="text-muted">Year: <b><?php echo (int)$year; ?></b></p>
        <div class="table-responsive">
          <table class="table table-bordered">
            <thead>
              <tr>
                <th>Leave</th>
                <th style="width:120px;">Total</th>
                <th style="width:120px;">Used</th>
                <th style="width:140px;">Remaining</th>
              </tr>
            </thead>
            <tbody id="otherBody">
              <tr><td colspan="4" class="text-muted">Loading...</td></tr>
            </tbody>
          </table>
        </div>
        <p class="text-muted" style="margin-top:6px;">
          Educational leave is shown as <b>UNLIMITED</b>.
        </p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<script>
function showCredit(val, isUnlimited){
  if(parseInt(isUnlimited,10) === 1) return 'UNLIMITED';
  if(val === null || val === '' || typeof val === 'undefined') return '0.00';
  // keep numeric format if possible
  var n = parseFloat(val);
  return isNaN(n) ? val : n.toFixed(2);
}

$(function(){
  // ✅ Important: orderCellsTop fixes multi-row header spacing
  var dt = $('#leaveSumTable').DataTable({
    pageLength: 25,
    orderCellsTop: true,
    autoWidth: false,
    columnDefs: [
      { orderable: false, targets: [9] } // Actions column
    ]
  });

  // ✅ Event delegation: works after search/paginate
  $(document).on('click', '.otherBtn', function(){
    var emp = $(this).data('emp');
    var name = $(this).data('name');

    $('#m_emp_code').text(emp);
    $('#m_emp_name').text(name);
    $('#otherBody').html('<tr><td colspan="4" class="text-muted">Loading...</td></tr>');

    $.post('leave_summary_row.php', { emp_code: emp, year: <?php echo (int)$year; ?> }, function(resp){
      if(!resp || !resp.status){
        $('#otherBody').html('<tr><td colspan="4" class="text-danger">Failed to load.</td></tr>');
        return;
      }

      var html = '';
      resp.data.forEach(function(r){
        if(r.leave_code === 'ANNUAL' || r.leave_code === 'BEREAVEMENT') return;

        html += '<tr>' +
          '<td><b>' + r.leave_code + '</b> - ' + r.leave_name + '</td>' +
          '<td>' + showCredit(r.total_credits, r.is_unlimited) + '</td>' +
          '<td>' + showCredit(r.used_credits, r.is_unlimited) + '</td>' +
          '<td><b>' + showCredit(r.remaining_credits, r.is_unlimited) + '</b></td>' +
        '</tr>';
      });

      if(html === '') html = '<tr><td colspan="4" class="text-muted">No other leave types found.</td></tr>';
      $('#otherBody').html(html);
    }, 'json');

    $('#otherModal').modal('show');
  });
});
</script>

</body>
</html>
