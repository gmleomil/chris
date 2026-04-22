<?php include 'includes/session.php'; ?>
<?php
  if(!isset($_SESSION['emp_id'])){
    $_SESSION['error'] = "Please login first.";
    header("Location: emp_login.php");
    exit();
  }

  function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

  $emp_id = (int)$_SESSION['emp_id'];

  // Filters
  $filter = $_GET['filter'] ?? 'all'; // all | valid | expiring | expired
  $q = trim($_GET['q'] ?? '');

  // date window for expiring soon
  $today = date('Y-m-d');
  $soon = date('Y-m-d', strtotime('+30 days'));

  // Build WHERE conditions
  $where = "ed.emp_id = ? AND ed.is_active = 1";
  $typesWhere = " AND dt.is_active = 1";

  if ($filter === 'valid') {
    $where .= " AND (ed.expiry_date IS NULL OR ed.expiry_date > ?)";
  } elseif ($filter === 'expiring') {
    $where .= " AND ed.expiry_date IS NOT NULL AND ed.expiry_date >= ? AND ed.expiry_date <= ?";
  } elseif ($filter === 'expired') {
    $where .= " AND ed.expiry_date IS NOT NULL AND ed.expiry_date < ?";
  }

  if ($q !== '') {
    $where .= " AND (dt.doc_type_name LIKE ? OR ed.doc_number LIKE ? OR ed.original_name LIKE ?)";
  }

  // Count badges
  $countExpired = 0;
  $countExpiring = 0;

  $stmtC1 = $conn->prepare("
    SELECT COUNT(*) AS cnt
    FROM tbl_employee_documents ed
    WHERE ed.emp_id=? AND ed.is_active=1
      AND ed.expiry_date IS NOT NULL AND ed.expiry_date < CURDATE()
  ");
  if ($stmtC1) {
    $stmtC1->bind_param("i", $emp_id);
    $stmtC1->execute();
    $countExpired = (int)($stmtC1->get_result()->fetch_assoc()['cnt'] ?? 0);
    $stmtC1->close();
  }

  $stmtC2 = $conn->prepare("
    SELECT COUNT(*) AS cnt
    FROM tbl_employee_documents ed
    WHERE ed.emp_id=? AND ed.is_active=1
      AND ed.expiry_date IS NOT NULL
      AND ed.expiry_date >= CURDATE()
      AND ed.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
  ");
  if ($stmtC2) {
    $stmtC2->bind_param("i", $emp_id);
    $stmtC2->execute();
    $countExpiring = (int)($stmtC2->get_result()->fetch_assoc()['cnt'] ?? 0);
    $stmtC2->close();
  }

  // Official approved documents
  $sql = "
    SELECT
      ed.doc_id,
      ed.doc_number,
      ed.issue_date,
      ed.expiry_date,
      ed.file_name,
      ed.original_name,
      ed.file_size,
      ed.uploaded_at,
      dt.doc_type_name,
      dt.doc_type_desc
    FROM tbl_employee_documents ed
    LEFT JOIN tbl_document_types dt ON dt.doc_type_id = ed.doc_type_id
    WHERE {$where} {$typesWhere}
    ORDER BY
      CASE
        WHEN ed.expiry_date IS NULL THEN 2
        WHEN ed.expiry_date < CURDATE() THEN 0
        WHEN ed.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1
        ELSE 2
      END,
      ed.expiry_date ASC,
      ed.uploaded_at DESC
  ";

  $stmt = $conn->prepare($sql);
  if(!$stmt){
    $_SESSION['error'] = "Server error: failed to load documents.";
    header("Location: employee_dashboard.php");
    exit();
  }

  $params = [];
  $types = "";

  $types .= "i";
  $params[] = $emp_id;

  if ($filter === 'valid') {
    $types .= "s";
    $params[] = $today;
  } elseif ($filter === 'expiring') {
    $types .= "ss";
    $params[] = $today;
    $params[] = $soon;
  } elseif ($filter === 'expired') {
    $types .= "s";
    $params[] = $today;
  }

  if ($q !== '') {
    $like = "%{$q}%";
    $types .= "sss";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
  }

  $stmt->bind_param($types, ...$params);
  $stmt->execute();
  $res = $stmt->get_result();
  $docs = [];
  if ($res) {
    while($row = $res->fetch_assoc()){
      $docs[] = $row;
    }
  }
  $stmt->close();

  // Load active document types for upload modal
  $docTypes = [];
  $typeRes = $conn->query("
    SELECT doc_type_id, doc_type_name, doc_type_desc
    FROM tbl_document_types
    WHERE is_active = 1
    ORDER BY is_system DESC, doc_type_name ASC
  ");
  if($typeRes){
    while($row = $typeRes->fetch_assoc()){
      $docTypes[] = $row;
    }
  }

  // Load document requests if table exists
  $requestTableExists = false;
  $requestCheck = $conn->query("SHOW TABLES LIKE 'tbl_employee_document_requests'");
  if($requestCheck && $requestCheck->num_rows > 0){
    $requestTableExists = true;
  }

  $docRequests = [];
  if($requestTableExists){
    $stmtReq = $conn->prepare("
      SELECT
        r.req_id,
        r.doc_number,
        r.issue_date,
        r.expiry_date,
        r.original_name,
        r.file_size,
        r.request_status,
        r.employee_remarks,
        r.admin_remarks,
        r.requested_at,
        r.reviewed_at,
        r.turnaround_hours,
        r.turnaround_days,
        dt.doc_type_name,
        dt.doc_type_desc
      FROM tbl_employee_document_requests r
      LEFT JOIN tbl_document_types dt ON dt.doc_type_id = r.doc_type_id
      WHERE r.emp_id = ?
      ORDER BY
        CASE
          WHEN r.request_status='PENDING' THEN 0
          WHEN r.request_status='REJECTED' THEN 1
          WHEN r.request_status='APPROVED' THEN 2
          ELSE 3
        END,
        r.req_id DESC
    ");
    if($stmtReq){
      $stmtReq->bind_param("i", $emp_id);
      $stmtReq->execute();
      $resReq = $stmtReq->get_result();
      while($row = $resReq->fetch_assoc()){
        $docRequests[] = $row;
      }
      $stmtReq->close();
    }
  }

  function docStatus($expiry){
    if($expiry === null || $expiry === '') return ['NO EXPIRY','label-default'];
    $exp = strtotime($expiry);
    $today = strtotime(date('Y-m-d'));
    $soon = strtotime(date('Y-m-d', strtotime('+30 days')));
    if($exp < $today) return ['EXPIRED','label-danger'];
    if($exp <= $soon) return ['EXPIRING','label-warning'];
    return ['VALID','label-success'];
  }

  function requestStatusBadge($status){
    $status = strtoupper(trim((string)$status));
    if($status === 'PENDING'){
      return '<span class="label label-warning">PENDING</span>';
    }
    if($status === 'APPROVED'){
      return '<span class="label label-success">APPROVED</span>';
    }
    if($status === 'REJECTED'){
      return '<span class="label label-danger">REJECTED</span>';
    }
    return '<span class="label label-default">'.htmlspecialchars($status).'</span>';
  }
?>
<?php include 'includes/header.php'; ?>

<body class="hold-transition skin-blue layout-top-nav">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>

  <div class="content-wrapper">
    <div class="container">

      <section class="content-header">
        <h1>My Documents</h1>
        <ol class="breadcrumb">
          <li><a href="employee_dashboard.php"><i class="fa fa-dashboard"></i> Home</a></li>
          <li class="active">My Documents</li>
        </ol>
      </section>

      <section class="content">

        <?php
          if(isset($_SESSION['error'])){
            echo "<div class='alert alert-danger'>".h($_SESSION['error'])."</div>";
            unset($_SESSION['error']);
          }
          if(isset($_SESSION['success'])){
            echo "<div class='alert alert-success'>".h($_SESSION['success'])."</div>";
            unset($_SESSION['success']);
          }
        ?>

        <?php if(!$requestTableExists): ?>
          <div class="alert alert-warning">
            Document request module is not yet ready. Please contact HR/Admin.
          </div>
        <?php endif; ?>

        <div class="box">
          <div class="box-header with-border">
            <div class="row">
              <div class="col-sm-7">
                <a href="employee_documents.php?filter=all" class="btn btn-default <?php echo ($filter==='all'?'active':''); ?>">All</a>
                <a href="employee_documents.php?filter=valid" class="btn btn-default <?php echo ($filter==='valid'?'active':''); ?>">Valid</a>
                <a href="employee_documents.php?filter=expiring" class="btn btn-warning <?php echo ($filter==='expiring'?'active':''); ?>">
                  Expiring (30 days) <span class="badge"><?php echo (int)$countExpiring; ?></span>
                </a>
                <a href="employee_documents.php?filter=expired" class="btn btn-danger <?php echo ($filter==='expired'?'active':''); ?>">
                  Expired <span class="badge"><?php echo (int)$countExpired; ?></span>
                </a>
              </div>

              <div class="col-sm-5 text-right">
                <button class="btn btn-primary" data-toggle="modal" data-target="#uploadDocumentModal" <?php echo (!$requestTableExists ? 'disabled' : ''); ?>>
                  <i class="fa fa-upload"></i> Upload Document
                </button>
              </div>
            </div>

            <div class="row" style="margin-top:10px;">
              <div class="col-sm-12">
                <form method="GET" class="pull-right" style="display:flex; gap:8px;">
                  <input type="hidden" name="filter" value="<?php echo h($filter); ?>">
                  <input type="text" name="q" class="form-control" placeholder="Search type / doc no / file..."
                         value="<?php echo h($q); ?>" style="width:240px;">
                  <button class="btn btn-primary" type="submit"><i class="fa fa-search"></i></button>
                </form>
              </div>
            </div>
          </div>

          <div class="box-body table-responsive">
            <table class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th style="width:60px;">#</th>
                  <th>Document Type</th>
                  <th>Doc No.</th>
                  <th>Issue Date</th>
                  <th>Expiry Date</th>
                  <th>Status</th>
                  <th>File</th>
                  <th>Uploaded</th>
                </tr>
              </thead>
              <tbody>
                <?php if(empty($docs)): ?>
                  <tr>
                    <td colspan="8" class="text-center text-muted">No approved documents found.</td>
                  </tr>
                <?php else: ?>
                  <?php $i=1; foreach($docs as $d): ?>
                    <?php
                      [$st, $cls] = docStatus($d['expiry_date']);
                      $fileLabel = $d['original_name'] ?: $d['file_name'];
                      $downloadUrl = "employee_document_view.php?id=".(int)$d['doc_id'];
                    ?>
                    <tr>
                      <td><?php echo $i++; ?></td>
                      <td>
                        <b><?php echo h($d['doc_type_name'] ?? ''); ?></b><br>
                        <small class="text-muted"><?php echo h($d['doc_type_desc'] ?? ''); ?></small>
                      </td>
                      <td><?php echo h($d['doc_number'] ?? ''); ?></td>
                      <td><?php echo h($d['issue_date'] ?? ''); ?></td>
                      <td><?php echo h($d['expiry_date'] ?? ''); ?></td>
                      <td><span class="label <?php echo $cls; ?>"><?php echo $st; ?></span></td>
                      <td>
                        <a class="btn btn-xs btn-default" href="<?php echo h($downloadUrl); ?>">
                          <i class="fa fa-eye"></i> View
                        </a>
                        <br>
                        <small><?php echo h($fileLabel); ?></small>
                      </td>
                      <td><?php echo h($d['uploaded_at'] ?? ''); ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <div class="box-footer">
            <p class="text-muted" style="margin:0;">
              Approved documents appear here. Newly uploaded documents from the employee portal are subject to HR/Admin verification first.
            </p>
          </div>
        </div>

        <?php if($requestTableExists): ?>
        <div class="box box-warning">
          <div class="box-header with-border">
            <h3 class="box-title">My Document Requests</h3>
          </div>

          <div class="box-body table-responsive">
            <table class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th style="width:60px;">#</th>
                  <th>Document Type</th>
                  <th>Doc No.</th>
                  <th>Issue Date</th>
                  <th>Expiry Date</th>
                  <th>Request Status</th>
                  <th>File</th>
                  <th>Date Requested</th>
                  <th>Date Reviewed</th>
                  <th>Remarks</th>
                </tr>
              </thead>
              <tbody>
                <?php if(empty($docRequests)): ?>
                  <tr>
                    <td colspan="10" class="text-center text-muted">No document requests found.</td>
                  </tr>
                <?php else: ?>
                  <?php $j=1; foreach($docRequests as $r): ?>
                    <tr>
                      <td><?php echo $j++; ?></td>
                      <td>
                        <b><?php echo h($r['doc_type_name'] ?? ''); ?></b><br>
                        <small class="text-muted"><?php echo h($r['doc_type_desc'] ?? ''); ?></small>
                      </td>
                      <td><?php echo h($r['doc_number'] ?? ''); ?></td>
                      <td><?php echo h($r['issue_date'] ?? ''); ?></td>
                      <td><?php echo h($r['expiry_date'] ?? ''); ?></td>
                      <td><?php echo requestStatusBadge($r['request_status'] ?? ''); ?></td>
                      <td>
                        <small><?php echo h($r['original_name'] ?? ''); ?></small><br>
                        <span class="text-muted" style="font-size:12px;">
                          <?php echo number_format(((int)($r['file_size'] ?? 0))/1024, 2); ?> KB
                        </span>
                      </td>
                      <td><?php echo h($r['requested_at'] ?? ''); ?></td>
                      <td><?php echo h($r['reviewed_at'] ?? '-'); ?></td>
                      <td>
                        <?php if(!empty($r['employee_remarks'])): ?>
                          <div><strong>You:</strong> <?php echo h($r['employee_remarks']); ?></div>
                        <?php endif; ?>
                        <?php if(!empty($r['admin_remarks'])): ?>
                          <div><strong>Admin:</strong> <?php echo h($r['admin_remarks']); ?></div>
                        <?php endif; ?>
                        <?php if(empty($r['employee_remarks']) && empty($r['admin_remarks'])): ?>
                          <span class="text-muted">-</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
        <?php endif; ?>

      </section>

    </div>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>

<div class="modal fade" id="uploadDocumentModal">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="employee_document_request_submit.php" method="POST" enctype="multipart/form-data">

        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
          <h4 class="modal-title"><b>Upload Document for Approval</b></h4>
        </div>

        <div class="modal-body">
          <div class="alert alert-info" style="margin-bottom:15px;">
            Uploaded documents will be reviewed by HR/Admin before they appear in your approved documents list.
          </div>

          <div class="form-group">
            <label>Document Type</label>
            <select name="doc_type_id" class="form-control" required>
              <option value="">-- Select --</option>
              <?php foreach($docTypes as $t): ?>
                <option value="<?php echo (int)$t['doc_type_id']; ?>">
                  <?php echo h($t['doc_type_name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label>Document Number</label>
            <input type="text" name="doc_number" class="form-control" maxlength="100">
          </div>

          <div class="form-group">
            <label>Issue Date</label>
            <input type="date" name="issue_date" class="form-control">
          </div>

          <div class="form-group">
            <label>Expiry Date</label>
            <input type="date" name="expiry_date" class="form-control">
          </div>

          <div class="form-group">
            <label>Remarks</label>
            <textarea name="employee_remarks" class="form-control" rows="3" placeholder="Optional note to HR/Admin"></textarea>
          </div>

          <div class="form-group">
            <label>PDF File</label>
            <input type="file" name="pdf_file" accept="application/pdf" class="form-control" required>
            <p class="help-block">PDF only. Max file size: 10MB.</p>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-primary" <?php echo empty($docTypes) ? 'disabled' : ''; ?>>
            Submit for Approval
          </button>
        </div>

      </form>
    </div>
  </div>
</div>

</body>
</html>