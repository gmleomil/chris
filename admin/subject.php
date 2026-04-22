<?php include 'includes/session.php'; ?>
<?php
  // Active period (default)
  $periodsql   = "SELECT period_id FROM tbl_period WHERE period_status = 'Active'";
  $periodquery = $conn->query($periodsql);
  $periodrow   = $periodquery ? $periodquery->fetch_assoc() : null;
  $catid       = $periodrow ? (int)$periodrow['period_id'] : 0;

  // Allow ?category= to select period
  if(isset($_GET['category'])){
    $catid = (int)$_GET['category'];
  }

  // Current division (Prelim/Midterm/Semi/Final) via ?id=
  $perid  = isset($_GET['id']) ? (int)$_GET['id'] : 0;
  $persql = "SELECT period_division FROM tbl_period_div WHERE id = ?";
  $perstmt = $conn->prepare($persql);
  $perstmt->bind_param("i", $perid);
  $perstmt->execute();
  $perrow = $perstmt->get_result()->fetch_assoc();
  $perstmt->close();

  $uid = (int)($user['emp_id'] ?? 0);

  // ===== Build status overview for this teacher, period, and division =====
  $statusRows = [];
  $sqlStatus = "
    SELECT
      cs.class_schedule_id           AS class_id,
      cb.cb_code                     AS section,
      s.subject_code                 AS subj_code,
      COALESCE(SUM(tgs.is_finalized = 0), 0) AS pending_cnt,
      COALESCE(SUM(tgs.is_finalized = 1), 0) AS approved_cnt,
      COALESCE(SUM(tgs.is_finalized = 2), 0) AS rejected_cnt,
      COALESCE(COUNT(tgs.submission_id), 0)  AS total_cnt
    FROM tbl_class_schedule cs
    JOIN tbl_class_block cb  ON cs.class_block_id = cb.cb_id
    JOIN tbl_subject     s   ON cs.cssubject_id   = s.subject_id
    LEFT JOIN tbl_grade_submissions tgs
      ON tgs.sg_class_id  = cs.class_schedule_id
     AND tgs.sg_period_id = cs.csperiod_id
     AND tgs.div_id       = ?
    WHERE cs.csperiod_id = ?
      AND cs.is_active   = 'Active'
      AND cs.csemp_id    = ?
    GROUP BY cs.class_schedule_id, cb.cb_code, s.subject_code
    ORDER BY cb.cb_code, s.subject_code
  ";
  if ($stmtStatus = $conn->prepare($sqlStatus)) {
    $stmtStatus->bind_param("iii", $perid, $catid, $uid);
    $stmtStatus->execute();
    $resStatus = $stmtStatus->get_result();
    while ($r = $resStatus->fetch_assoc()) {
      $overall = 'Not Uploaded';
      if ((int)$r['total_cnt'] > 0) {
        if ((int)$r['rejected_cnt'] > 0) {
          $overall = 'Rejected';
        } elseif ((int)$r['approved_cnt'] > 0 && (int)$r['pending_cnt'] === 0 && (int)$r['rejected_cnt'] === 0) {
          $overall = 'Approved';
        } elseif ((int)$r['pending_cnt'] > 0) {
          $overall = 'Pending';
        } else {
          $overall = 'Uploaded';
        }
      }
      $statusRows[] = [
        'section'      => $r['section'],
        'subj_code'    => $r['subj_code'],
        'pending_cnt'  => (int)$r['pending_cnt'],
        'approved_cnt' => (int)$r['approved_cnt'],
        'rejected_cnt' => (int)$r['rejected_cnt'],
        'total_cnt'    => (int)$r['total_cnt'],
        'overall'      => $overall,
      ];
    }
    $stmtStatus->close();
  }
?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>
        Subjects Handled <?php echo htmlspecialchars($perrow['period_division'] ?? ''); ?>
      </h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Subjects Handled</li>
      </ol>
    </section>

    <section class="content">
      <?php
        if(isset($_SESSION['error'])){
          echo "
            <div class='alert alert-danger alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert' aria-hidden='true'>&times;</button>
              <h4><i class='icon fa fa-warning'></i> Error!</h4>
              ".htmlspecialchars($_SESSION['error'])."
            </div>
          ";
          unset($_SESSION['error']);
        }
        if(isset($_SESSION['success'])){
          echo "
            <div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert' aria-hidden='true'>&times;</button>
              <h4><i class='icon fa fa-check'></i> Success!</h4>
              ".htmlspecialchars($_SESSION['success'])."
            </div>
          ";
          unset($_SESSION['success']);
        }
      ?>

      <div class="row">
        <div class="col-xs-12">
          <div class="box">
            <div class="box-body">

              <div class="box-body">
                <!-- INPUT GROUP: Academic Period + Status Overview button on the RIGHT -->
                <div class="input-group col-sm-6">
                  <span class="input-group-addon">Academic Period:</span>
                  <select class="form-control" id="catlist" aria-label="Academic Period">
                    <option value="0">--SELECT--</option>
                    <?php
                      $sql = "SELECT DISTINCT p.period_id, CONCAT(p.period_name,' - ',p.period_semester) AS period
                              FROM tbl_period p ORDER BY period DESC";
                      $query = $conn->query($sql);
                      while($catrow = $query->fetch_assoc()){
                        $selected = ((int)$catid === (int)$catrow['period_id']) ? " selected" : "";
                        echo "<option value='".(int)$catrow['period_id']."' ".$selected.">".htmlspecialchars($catrow['period'])."</option>";
                      }
                    ?>
                  </select>
                  <span class="input-group-btn">
  <button type="button"
          id="btnStatusOverview"
          class="btn btn-info btn-sm"
          data-toggle="modal"
          data-target="#modal-status-overview"
          title="Show subjects' grades status">
    <i class="fa fa-list" aria-hidden="true"></i>
    <span> Subjects Status</span>
  </button>
</span>

                </div>
              </div>

              <table id="example1" class="table table-bordered">
                <thead>
                  <th>Section</th>
                  <th>Subject Code</th>
                  <th>Subject Description</th>
                  <th>Day</th>
                  <th>Start Time</th>
                  <th>End Time</th>
                  <th>Action</th>
                </thead>
                <tbody>
                  <?php
                    $sql = "SELECT 
                              cs.class_schedule_id AS Code,
                              cb.cb_code           AS Section,
                              s.subject_code       AS SubjCode,
                              s.subject_description AS SubjectDescription,
                              ds.ds_code           AS Day,
                              cs.time_start_schedule AS StartTime,
                              cs.time_end_schedule   AS EndTime
                            FROM tbl_class_schedule cs
                            JOIN tbl_class_block cb ON cs.class_block_id = cb.cb_id
                            JOIN tbl_day_schedule ds ON cs.days_schedule = ds.ds_id
                            JOIN tbl_subject s ON cs.cssubject_id = s.subject_id
                            WHERE cs.csperiod_id = ?
                              AND cs.is_active = 'Active'
                              AND cs.csemp_id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ii", $catid, $uid);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    while($row = $result->fetch_assoc()){
                  ?>
                    <tr>
                      <td><?php echo htmlspecialchars($row['Section']); ?></td>
                      <td><?php echo htmlspecialchars($row['SubjCode']); ?></td>
                      <td><?php echo htmlspecialchars($row['SubjectDescription']); ?></td>
                      <td><?php echo htmlspecialchars($row['Day']); ?></td>
                      <td><?php echo htmlspecialchars($row['StartTime']); ?></td>
                      <td><?php echo htmlspecialchars($row['EndTime']); ?></td>
                      <td>
                        <button onclick="window.location='substudent.php?id=<?php echo urlencode($row['Code']); ?>&pid=<?php echo urlencode($catid); ?>&did=<?php echo urlencode($perid); ?>'"
                                class='btn btn-success btn-sm edit btn-flat'>
                          <i class='fa fa-edit'></i> View Class
                        </button>
                      </td>
                    </tr>
                  <?php } $stmt->close(); ?>
                </tbody>
              </table>

            </div>
          </div>
        </div>
      </div>
    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
  <?php include 'includes/transaction_modal.php'; ?>
</div>

<!-- ===== Modal: Grades Status Overview ===== -->
<div class="modal fade" id="modal-status-overview" tabindex="-1" role="dialog" aria-labelledby="statusOverviewTitle">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">

      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        <h4 class="modal-title" id="statusOverviewTitle">
          Grades Status Overview — <?php echo htmlspecialchars($perrow['period_division'] ?? ''); ?>
        </h4>
        <p class="text-muted" style="margin:6px 0 0;">
          Period:
          <?php
            $pname = '';
            if ($catid) {
              $st = $conn->prepare("SELECT CONCAT(period_name,' - ',period_semester) AS pname FROM tbl_period WHERE period_id = ?");
              $st->bind_param("i", $catid);
              $st->execute();
              $r = $st->get_result()->fetch_assoc();
              $pname = $r['pname'] ?? '';
              $st->close();
            }
            echo htmlspecialchars($pname);
          ?>
        </p>
      </div>

      <div class="modal-body">
        <div class="table-responsive">
          <table class="table table-bordered table-striped">
            <thead>
              <tr>
                <th style="width:150px;">Section</th>
                <th style="width:130px;">Subject</th>
                <th style="width:140px;">Overall</th>
                <th>Details (Counts)</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($statusRows)): ?>
                <tr>
                  <td colspan="4" class="text-center text-muted">No classes found for this period.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($statusRows as $sr): ?>
                  <?php
                    $overallBadge = '<span class="badge bg-gray">Not Uploaded</span>';
                    if ($sr['overall'] === 'Pending')   $overallBadge = '<span class="badge bg-yellow">Pending</span>';
                    if ($sr['overall'] === 'Approved')  $overallBadge = '<span class="badge bg-green">Approved</span>';
                    if ($sr['overall'] === 'Rejected')  $overallBadge = '<span class="badge bg-red">Rejected</span>';
                    if ($sr['overall'] === 'Uploaded')  $overallBadge = '<span class="badge bg-light-blue">Uploaded</span>';

                    $chips = [];
                    if ($sr['total_cnt'] === 0) {
                      $chips[] = '<span class="label label-default">No uploads</span>';
                    } else {
                      if ($sr['approved_cnt'] > 0) $chips[] = '<span class="label label-success" title="Approved count">Approved: '.$sr['approved_cnt'].'</span>';
                      if ($sr['pending_cnt']  > 0) $chips[] = '<span class="label label-warning" title="Pending count">Pending: '.$sr['pending_cnt'].'</span>';
                      if ($sr['rejected_cnt'] > 0) $chips[] = '<span class="label label-danger"  title="Rejected count">Rejected: '.$sr['rejected_cnt'].'</span>';
                    }
                  ?>
                  <tr>
                    <td><?php echo htmlspecialchars($sr['section']); ?></td>
                    <td><?php echo htmlspecialchars($sr['subj_code']); ?></td>
                    <td><?php echo $overallBadge; ?></td>
                    <td><?php echo implode(' &nbsp; ', $chips); ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <p class="text-muted" style="margin-top:8px;">
          <small>
            Notes: “Not Uploaded” means no grade submissions were found yet for this class in the selected division. “Pending/Approved/Rejected” are computed from per-student rows in <code>your grades submission</code>
          </small>
        </p>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Close</button>
      </div>

    </div>
  </div>
</div>

<?php include 'includes/scripts.php'; ?>
<script>
$(function(){
  // Period change: keep current division id in URL if present
  $('#catlist').on('change', function(){
    var v = $(this).val();
    var did = <?php echo json_encode($perid); ?>;
    if(!v || v == 0){
      window.location = 'subject.php' + (did ? ('?id=' + did) : '');
    } else {
      window.location = 'subject.php?category=' + v + (did ? ('&id=' + did) : '');
    }
  });

  // (Kept) modal helpers if you use them elsewhere
  $(document).on('click', '.edit', function(e){
    e.preventDefault();
    $('#edit').modal('show');
    var id = $(this).data('id');
    getRow(id);
  });
  $(document).on('click', '.delete', function(e){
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
