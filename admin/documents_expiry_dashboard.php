<?php
include 'includes/session.php';
include 'includes/header.php';

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// Only consider:
// - employee is Active
// - document record is active (d.is_active=1)
// - document type is active (t.is_active=1)
// - expiry_date is not null/empty
$today = date('Y-m-d');
$in30  = date('Y-m-d', strtotime('+30 days'));

$expiring = [];
$expired  = [];

// Expiring within 30 days (including today)
$stmt = $conn->prepare("
  SELECT d.doc_id, d.emp_id, e.emp_code, e.emp_first_name, e.emp_last_name,
         t.doc_type_name, d.doc_number, d.issue_date, d.expiry_date, d.uploaded_at,
         ua.ua_first_name AS up_fn, ua.ua_middle_name AS up_mn, ua.ua_last_name AS up_ln
  FROM tbl_employee_documents d
  INNER JOIN tbl_employee e ON e.emp_id = d.emp_id
  INNER JOIN tbl_document_types t ON t.doc_type_id = d.doc_type_id
  LEFT JOIN tbl_user_account ua ON ua.ua_id = d.uploaded_by
  WHERE e.is_active='Active'
    AND d.is_active=1
    AND t.is_active=1
    AND d.expiry_date IS NOT NULL
    AND d.expiry_date <> ''
    AND d.expiry_date >= ?
    AND d.expiry_date <= ?
  ORDER BY d.expiry_date ASC, e.emp_last_name ASC
");
$stmt->bind_param("ss", $today, $in30);
$stmt->execute();
$res = $stmt->get_result();
while($row = $res->fetch_assoc()){
  $expiring[] = $row;
}
$stmt->close();

// Already expired
$stmt = $conn->prepare("
  SELECT d.doc_id, d.emp_id, e.emp_code, e.emp_first_name, e.emp_last_name,
         t.doc_type_name, d.doc_number, d.issue_date, d.expiry_date, d.uploaded_at,
         ua.ua_first_name AS up_fn, ua.ua_middle_name AS up_mn, ua.ua_last_name AS up_ln
  FROM tbl_employee_documents d
  INNER JOIN tbl_employee e ON e.emp_id = d.emp_id
  INNER JOIN tbl_document_types t ON t.doc_type_id = d.doc_type_id
  LEFT JOIN tbl_user_account ua ON ua.ua_id = d.uploaded_by
  WHERE e.is_active='Active'
    AND d.is_active=1
    AND t.is_active=1
    AND d.expiry_date IS NOT NULL
    AND d.expiry_date <> ''
    AND d.expiry_date < ?
  ORDER BY d.expiry_date ASC, e.emp_last_name ASC
");
$stmt->bind_param("s", $today);
$stmt->execute();
$res = $stmt->get_result();
while($row = $res->fetch_assoc()){
  $expired[] = $row;
}
$stmt->close();

$expiringCount = count($expiring);
$expiredCount  = count($expired);

function uploaderName($r){
  if(!empty($r['up_fn'])){
    $name = $r['up_fn'];
    if(!empty($r['up_mn'])) $name .= ' '.substr($r['up_mn'],0,1).'.';
    if(!empty($r['up_ln'])) $name .= ' '.$r['up_ln'];
    return $name;
  }
  return 'System';
}

function daysLeft($expiry){
  if(empty($expiry)) return null;
  $d = (strtotime($expiry) - strtotime(date('Y-m-d'))) / 86400;
  return (int)floor($d);
}
?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Documents Expiry Monitoring</h1>
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Expiry Monitoring</li>
      </ol>
    </section>

    <section class="content">

      <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible">
          <button type="button" class="close" data-dismiss="alert">&times;</button>
          <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
      <?php endif; ?>

      <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible">
          <button type="button" class="close" data-dismiss="alert">&times;</button>
          <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
      <?php endif; ?>

      <!-- Summary boxes -->
      <div class="row">
        <div class="col-lg-6 col-xs-12">
          <div class="small-box bg-yellow">
            <div class="inner">
              <h3><?php echo (int)$expiringCount; ?></h3>
              <p>Expiring within 30 days</p>
            </div>
            <div class="icon"><i class="fa fa-clock-o"></i></div>
            <a href="#boxExpiring" class="small-box-footer">View list <i class="fa fa-arrow-circle-down"></i></a>
          </div>
        </div>

        <div class="col-lg-6 col-xs-12">
          <div class="small-box bg-red">
            <div class="inner">
              <h3><?php echo (int)$expiredCount; ?></h3>
              <p>Already expired</p>
            </div>
            <div class="icon"><i class="fa fa-warning"></i></div>
            <a href="#boxExpired" class="small-box-footer">View list <i class="fa fa-arrow-circle-down"></i></a>
          </div>
        </div>
      </div>

      <!-- Expiring -->
      <div class="box" id="boxExpiring">
        <div class="box-header with-border">
          <h3 class="box-title">Expiring within 30 days</h3>
          <div class="box-tools">
            <button class="btn btn-default btn-sm" data-toggle="modal" data-target="#modalEmailNotice">
              <i class="fa fa-envelope"></i> Email Notification (Optional)
            </button>
            <a class="btn btn-default btn-sm" href="notification_recipients.php">
  <i class="fa fa-users"></i> Manage HR Recipients
</a>
          </div>
        </div>
        <div class="box-body">
          <table id="tblExpiring" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th>Employee</th>
                <th>BIO No.</th>
                <th>Document Type</th>
                <th>Doc No.</th>
                <th>Expiry Date</th>
                <th>Days Left</th>
                <th>Uploaded</th>
                <th>Uploaded By</th>
                <th style="width:140px;">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($expiring as $r): ?>
                <?php
                  $emp = $r['emp_last_name'].', '.$r['emp_first_name'];
                  $left = daysLeft($r['expiry_date']);
                ?>
                <tr>
                  <td><?php echo h($emp); ?></td>
                  <td><?php echo h($r['emp_code']); ?></td>
                  <td><?php echo h($r['doc_type_name']); ?></td>
                  <td><?php echo h($r['doc_number'] ?? ''); ?></td>
                  <td><?php echo h($r['expiry_date']); ?></td>
                  <td><span class="label label-warning"><?php echo (int)$left; ?> day(s)</span></td>
                  <td><?php echo h($r['uploaded_at']); ?></td>
                  <td><?php echo h(uploaderName($r)); ?></td>
                  <td>
                    <a class="btn btn-info btn-sm" target="_blank"
                      href="employee_document_view.php?doc_id=<?php echo (int)$r['doc_id']; ?>">
                      <i class="fa fa-eye"></i> View
                    </a>
                    <a class="btn btn-primary btn-sm"
                      href="employee_documents.php?emp_id=<?php echo (int)$r['emp_id']; ?>">
                      <i class="fa fa-folder-open"></i> Profile
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Expired -->
      <div class="box" id="boxExpired">
        <div class="box-header with-border">
          <h3 class="box-title">Already expired</h3>
        </div>
        <div class="box-body">
          <table id="tblExpired" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th>Employee</th>
                <th>BIO No.</th>
                <th>Document Type</th>
                <th>Doc No.</th>
                <th>Expiry Date</th>
                <th>Days Overdue</th>
                <th>Uploaded</th>
                <th>Uploaded By</th>
                <th style="width:140px;">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($expired as $r): ?>
                <?php
                  $emp = $r['emp_last_name'].', '.$r['emp_first_name'];
                  $over = abs(daysLeft($r['expiry_date']));
                ?>
                <tr>
                  <td><?php echo h($emp); ?></td>
                  <td><?php echo h($r['emp_code']); ?></td>
                  <td><?php echo h($r['doc_type_name']); ?></td>
                  <td><?php echo h($r['doc_number'] ?? ''); ?></td>
                  <td><?php echo h($r['expiry_date']); ?></td>
                  <td><span class="label label-danger"><?php echo (int)$over; ?> day(s)</span></td>
                  <td><?php echo h($r['uploaded_at']); ?></td>
                  <td><?php echo h(uploaderName($r)); ?></td>
                  <td>
                    <a class="btn btn-info btn-sm" target="_blank"
                      href="employee_document_view.php?doc_id=<?php echo (int)$r['doc_id']; ?>">
                      <i class="fa fa-eye"></i> View
                    </a>
                    <a class="btn btn-primary btn-sm"
                      href="employee_documents.php?emp_id=<?php echo (int)$r['emp_id']; ?>">
                      <i class="fa fa-folder-open"></i> Profile
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<!-- Optional Email Notification Modal (Step 4 will implement actual sending) -->
<div class="modal fade" id="modalEmailNotice">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="documents_expiry_email_queue.php" method="POST">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title">Email Notification (Optional)</h4>
        </div>
        <div class="modal-body">
          <p>This will prepare email notifications for:</p>
          <ul>
            <li><strong><?php echo (int)$expiringCount; ?></strong> expiring within 30 days</li>
            <li><strong><?php echo (int)$expiredCount; ?></strong> already expired</li>
          </ul>
          <div class="checkbox">
            <label><input type="checkbox" name="send_to_hr" value="1" checked> Send to HR Admin</label>
          </div>
          <div class="checkbox">
            <label><input type="checkbox" name="send_to_employee" value="1"> Send to Employee (requires employee email)</label>
          </div>
          <p class="text-muted" style="margin-top:10px;">
            Note: Actual sending logic will be added in the next step (PHPMailer integration).
          </p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-primary">
            <i class="fa fa-envelope"></i> Prepare Notifications
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include 'includes/scripts.php'; ?>
<script>
$(function(){
  $('#tblExpiring').DataTable({ "order": [[4, "asc"]] });
  $('#tblExpired').DataTable({ "order": [[4, "asc"]] });
});
</script>
</body>
</html>
