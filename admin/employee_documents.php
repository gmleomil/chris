<?php
include 'includes/session.php';
include 'includes/header.php';

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// -----------------------
// Load ACTIVE employees only (is_active = 'Active')
// -----------------------
$employees = [];
$empSql = "SELECT emp_id, emp_code, emp_first_name, emp_last_name
           FROM tbl_employee
           WHERE is_active = 'Active'
           ORDER BY emp_last_name ASC, emp_first_name ASC";
$empRes = $conn->query($empSql);
if($empRes){
  while($r = $empRes->fetch_assoc()){
    $employees[] = $r;
  }
}

if(count($employees) === 0){
  $_SESSION['error'] = "No Active employees found. Please set employees to Active first.";
  header("Location: home.php");
  exit();
}

// Selected employee
$emp_id = isset($_GET['emp_id']) ? (int)$_GET['emp_id'] : (int)$employees[0]['emp_id'];

// Validate selected employee is Active
$selectedEmp = null;
$stmt = $conn->prepare("SELECT emp_id, emp_code, emp_first_name, emp_last_name
                        FROM tbl_employee
                        WHERE emp_id=? AND is_active='Active'
                        LIMIT 1");
$stmt->bind_param("i", $emp_id);
$stmt->execute();
$selectedEmp = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$selectedEmp){
  $emp_id = (int)$employees[0]['emp_id'];
  $selectedEmp = $employees[0];
}

// -----------------------
// Load ACTIVE document types only
// -----------------------
$types = [];
$typeRes = $conn->query("SELECT doc_type_id, doc_type_name
                         FROM tbl_document_types
                         WHERE is_active=1
                         ORDER BY is_system DESC, doc_type_name ASC");
if($typeRes){
  while($r = $typeRes->fetch_assoc()){
    $types[] = $r;
  }
}

// -----------------------
// Load documents for selected employee
// uploaded_by is ua_id (tbl_user_account)
// -----------------------
$docs = [];
$stmt = $conn->prepare("
  SELECT d.doc_id, d.doc_number, d.issue_date, d.expiry_date, d.original_name, d.file_size,
         d.uploaded_at, d.is_active,
         t.doc_type_name,
         ua.ua_first_name, ua.ua_last_name, ua.ua_middle_name
  FROM tbl_employee_documents d
  INNER JOIN tbl_document_types t ON t.doc_type_id = d.doc_type_id
  LEFT JOIN tbl_user_account ua ON ua.ua_id = d.uploaded_by
  WHERE d.emp_id = ?
  ORDER BY d.uploaded_at DESC
");
$stmt->bind_param("i", $emp_id);
$stmt->execute();
$res = $stmt->get_result();
while($row = $res->fetch_assoc()){
  $docs[] = $row;
}
$stmt->close();
?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Employee Credentials & Compliance Documents</h1>
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Employee Documents</li>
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

      <div class="box">
        <div class="box-header with-border">
          <div class="row" style="margin-top:8px;">
            <div class="col-md-6">
              <label>Select Active Employee</label>
              <select id="empSelect" class="form-control">
                <?php foreach($employees as $e): ?>
                  <?php $label = $e['emp_last_name'].', '.$e['emp_first_name'].' ('.$e['emp_code'].')'; ?>
                  <option value="<?php echo (int)$e['emp_id']; ?>" <?php echo ((int)$e['emp_id']===$emp_id)?'selected':''; ?>>
                    <?php echo h($label); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-6 text-right" style="margin-top:25px;">
              <button class="btn btn-primary" data-toggle="modal" data-target="#modalUploadDoc">
                <i class="fa fa-upload"></i> Upload PDF Document
              </button>
              <a class="btn btn-default" href="document_types.php">
                <i class="fa fa-cog"></i> Manage Document Types
              </a>
            </div>
          </div>

          <div style="margin-top:10px;">
            <strong>Selected:</strong>
            <?php echo h($selectedEmp['emp_first_name'].' '.$selectedEmp['emp_last_name']); ?>
            &nbsp; | &nbsp;
            <strong>BIO No:</strong> <?php echo h($selectedEmp['emp_code']); ?>
          </div>
        </div>

        <div class="box-body">
          <table id="docsTable" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th>Type</th>
                <th>Document No.</th>
                <th>Issue Date</th>
                <th>Expiry Date</th>
                <th>Status</th>
                <th>File</th>
                <th>Uploaded</th>
                <th>Uploaded By</th>
                <th style="width:150px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($docs as $d): ?>
                <?php
                  $statusLabel = ((int)$d['is_active'] === 1)
                    ? '<span class="label label-success">Active</span>'
                    : '<span class="label label-default">Inactive</span>';

                  // expiry indicators (visual only; full monitoring step later)
                  $expiryBadge = '';
                  if(!empty($d['expiry_date'])){
                    $today = date('Y-m-d');
                    if($d['expiry_date'] < $today){
                      $expiryBadge = ' <span class="label label-danger">Expired</span>';
                    } else {
                      $diff = (strtotime($d['expiry_date']) - strtotime($today)) / 86400;
                      if($diff <= 30){
                        $expiryBadge = ' <span class="label label-warning">Expiring ≤30d</span>';
                      }
                    }
                  }

                  // Uploaded by (from tbl_user_account)
                  $upBy = '';
                  if(!empty($d['ua_first_name'])){
                    $upBy = $d['ua_first_name'];
                    if(!empty($d['ua_middle_name'])){
                      $upBy .= ' '.substr($d['ua_middle_name'], 0, 1).'.';
                    }
                    if(!empty($d['ua_last_name'])){
                      $upBy .= ' '.$d['ua_last_name'];
                    }
                  } else {
                    $upBy = 'System';
                  }
                ?>
                <tr>
                  <td><?php echo h($d['doc_type_name']); ?></td>
                  <td><?php echo h($d['doc_number'] ?? ''); ?></td>
                  <td><?php echo h($d['issue_date'] ?? ''); ?></td>
                  <td><?php echo h($d['expiry_date'] ?? ''); ?><?php echo $expiryBadge; ?></td>
                  <td><?php echo $statusLabel; ?></td>
                  <td>
                    <?php echo h($d['original_name']); ?>
                    <div class="text-muted" style="font-size:12px;">
                      <?php echo number_format(((int)$d['file_size'])/1024, 2); ?> KB
                    </div>
                  </td>
                  <td><?php echo h($d['uploaded_at']); ?></td>
                  <td><?php echo h($upBy); ?></td>
                  <td>
                    <a class="btn btn-info btn-sm" target="_blank"
                       href="employee_document_view.php?doc_id=<?php echo (int)$d['doc_id']; ?>">
                      <i class="fa fa-eye"></i> View PDF
                    </a>

                    <form action="employee_document_toggle.php" method="POST" style="display:inline;">
                      <input type="hidden" name="doc_id" value="<?php echo (int)$d['doc_id']; ?>">
                      <input type="hidden" name="emp_id" value="<?php echo (int)$emp_id; ?>">
                      <input type="hidden" name="to_state" value="<?php echo ((int)$d['is_active']===1)?0:1; ?>">
                      <button type="submit"
                        class="btn btn-sm <?php echo ((int)$d['is_active']===1)?'btn-danger':'btn-success'; ?>"
                        onclick="return confirm('Are you sure?');">
                        <i class="fa <?php echo ((int)$d['is_active']===1)?'fa-ban':'fa-check'; ?>"></i>
                        <?php echo ((int)$d['is_active']===1)?'Deactivate':'Activate'; ?>
                      </button>
                    </form>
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

<!-- Upload Modal -->
<div class="modal fade" id="modalUploadDoc">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="employee_document_add.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="emp_id" value="<?php echo (int)$emp_id; ?>">

        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title">Upload PDF Document</h4>
        </div>

        <div class="modal-body">
          <div class="form-group">
            <label>Employee</label>
            <input type="text" class="form-control"
              value="<?php echo h($selectedEmp['emp_first_name'].' '.$selectedEmp['emp_last_name']); ?>" readonly>
          </div>

          <div class="form-group">
            <label>Employee ID (auto)</label>
            <input type="text" class="form-control" value="<?php echo (int)$emp_id; ?>" readonly>
          </div>

          <div class="form-group">
            <label>Document Type</label>
            <select name="doc_type_id" class="form-control" required>
              <option value="" disabled selected>-- Select --</option>
              <?php foreach($types as $t): ?>
                <option value="<?php echo (int)$t['doc_type_id']; ?>">
                  <?php echo h($t['doc_type_name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <?php if(count($types)===0): ?>
              <p class="text-danger" style="margin-top:6px;">
                No active document types found. Please add/activate document types first.
              </p>
            <?php endif; ?>
          </div>

          <div class="form-group">
            <label>Document Number (optional)</label>
            <input type="text" name="doc_number" class="form-control" maxlength="100">
          </div>

          <div class="form-group">
            <label>Issue Date (optional)</label>
            <input type="date" name="issue_date" class="form-control">
          </div>

          <div class="form-group">
            <label>Expiration Date (optional)</label>
            <input type="date" name="expiry_date" class="form-control">
          </div>

          <div class="form-group">
            <label>PDF File</label>
            <input type="file" name="pdf_file" accept="application/pdf" class="form-control" required>
            <p class="help-block">PDF only. Scanned documents recommended.</p>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-primary" <?php echo (count($types)===0)?'disabled':''; ?>>
            Upload
          </button>
        </div>

      </form>
    </div>
  </div>
</div>

<?php include 'includes/scripts.php'; ?>
<script>
$(function(){
  $('#docsTable').DataTable({
    "order": [[6, "desc"]]
  });

  $('#empSelect').on('change', function(){
    var empId = $(this).val();
    window.location = 'employee_documents.php?emp_id=' + encodeURIComponent(empId);
  });
});
</script>
</body>
</html>
