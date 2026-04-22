<?php include 'includes/session.php'; ?>
<?php
  if(!isset($_SESSION['emp_id'])){
    $_SESSION['error'] = "Please login first.";
    header("Location: emp_login.php");
    exit();
  }

  function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

  // helpers (safe schema detection)
  function hasTable($conn, $table){
    $t = $conn->real_escape_string($table);
    $q = $conn->query("SHOW TABLES LIKE '{$t}'");
    return ($q && $q->num_rows > 0);
  }
  function hasColumn($conn, $table, $column){
    $t = str_replace('`','``',$table);
    $c = $conn->real_escape_string($column);
    $q = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
    return ($q && $q->num_rows > 0);
  }

  $emp_id   = (int)$_SESSION['emp_id'];
  $emp_code = (string)($_SESSION['emp_code'] ?? ($user['emp_code'] ?? ''));

  // ✅ Employee photo is in /hris/admin/images/
  $photo = 'employee_photo.php?id='.(int)$emp_id;

  // --------------------------
  // Leave Requests widget
  // --------------------------
  $leavePending = 0;
  $leaveApprovedThisMonth = 0;

  if($emp_code !== ''){
    // pending count
    $stmtLP = $conn->prepare("
      SELECT COUNT(*) AS cnt
      FROM tbl_leave_request
      WHERE emp_code = ?
        AND status = 'PENDING'
    ");
    if($stmtLP){
      $stmtLP->bind_param("s", $emp_code);
      $stmtLP->execute();
      $leavePending = (int)($stmtLP->get_result()->fetch_assoc()['cnt'] ?? 0);
      $stmtLP->close();
    }

    // approved leave days this month
    $monthStart = date('Y-m-01');
    $monthEndExcl = date('Y-m-d', strtotime($monthStart.' +1 month'));

    $stmtLA = $conn->prepare("
      SELECT COALESCE(SUM(total_days),0) AS days
      FROM tbl_leave_request
      WHERE emp_code = ?
        AND status = 'APPROVED'
        AND date_from < ?
        AND date_to >= ?
    ");
    if($stmtLA){
      $stmtLA->bind_param("sss", $emp_code, $monthEndExcl, $monthStart);
      $stmtLA->execute();
      $leaveApprovedThisMonth = (float)($stmtLA->get_result()->fetch_assoc()['days'] ?? 0);
      $stmtLA->close();
    }
  }

  // --------------------------
  // Attendance widget (this month up to today)
  // --------------------------
  $attAbsent = 0;
  $attLateMin = 0;

  if($emp_code !== ''){
    $stmtA = $conn->prepare("
      SELECT
        SUM(CASE WHEN UPPER(status)='ABSENT' THEN 1 ELSE 0 END) AS absent_days,
        COALESCE(SUM(late_minutes),0) AS late_minutes
      FROM tbl_attendance_daily
      WHERE emp_code = ?
        AND att_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
        AND att_date <= CURDATE()
        AND UPPER(status) NOT IN ('REST DAY','RESTDAY','HOLIDAY','LEAVE')
    ");
    if($stmtA){
      $stmtA->bind_param("s", $emp_code);
      $stmtA->execute();
      $rowA = $stmtA->get_result()->fetch_assoc();
      if($rowA){
        $attAbsent = (int)($rowA['absent_days'] ?? 0);
        $attLateMin = (int)($rowA['late_minutes'] ?? 0);
      }
      $stmtA->close();
    }
  }

  // --------------------------
  // Announcements (PUBLISHED)
  // - New schema: tbl_announcements(ann_title, ann_body, ann_created_at, ann_status)
  // - Old schema fallback: tbl_announcements(title, content, date)
  // --------------------------
  $announcements = [];
  $annNewSchema = false;

  if(hasTable($conn,'tbl_announcements')){
    $annNewSchema = hasColumn($conn,'tbl_announcements','ann_id')
                 && hasColumn($conn,'tbl_announcements','ann_title')
                 && hasColumn($conn,'tbl_announcements','ann_body');

    if($annNewSchema){
      $stmtN = $conn->prepare("
        SELECT ann_id, ann_title, ann_body, ann_created_at, ann_priority, attachment_path
        FROM tbl_announcements
        WHERE ann_status='PUBLISHED'
        ORDER BY ann_created_at DESC, ann_id DESC
        LIMIT 5
      ");
      if($stmtN){
        $stmtN->execute();
        $resN = $stmtN->get_result();
        while($resN && ($r = $resN->fetch_assoc())){
          $announcements[] = $r;
        }
        $stmtN->close();
      }
    } else {
      // old schema fallback (no status filtering)
      $q = $conn->query("SELECT * FROM tbl_announcements ORDER BY `date` DESC LIMIT 5");
      if($q){
        while($r = $q->fetch_assoc()){
          $announcements[] = $r;
        }
      }
    }
  }

  // --------------------------
  // Birthdays widget (upcoming 30 days)
  // --------------------------
  $bdays = [];
  $stmtB = $conn->prepare("
    SELECT emp_id, emp_first_name, emp_last_name, birthdate, emp_photo
    FROM tbl_employee
    WHERE emp_id <> ?
      AND birthdate IS NOT NULL
      AND birthdate <> '0000-00-00'
      AND (
        LOWER(TRIM(is_active)) IN ('1','active','yes')
        OR is_active = 1
      )
  ");
  if($stmtB){
    $stmtB->bind_param("i", $emp_id);
    $stmtB->execute();
    $resB = $stmtB->get_result();
    $tmp = [];
    while($resB && ($r = $resB->fetch_assoc())){
      $tmp[] = $r;
    }
    $stmtB->close();

    // Filter next 30 days in PHP (handles year wrap)
    $today = new DateTime('today');
    $limit = (clone $today)->modify('+30 days');

    foreach($tmp as $r){
      $bd = $r['birthdate'];
      if(!$bd) continue;

      $dob = DateTime::createFromFormat('Y-m-d', $bd);
      if(!$dob) continue;

      $next = DateTime::createFromFormat('Y-m-d', $today->format('Y').'-'.$dob->format('m-d'));
      if(!$next) continue;

      if($next < $today){
        $next->modify('+1 year');
      }

      if($next <= $limit){
        $r['_next_bday'] = $next->format('Y-m-d');
        $r['_days_left'] = (int)$today->diff($next)->format('%a');
        $bdays[] = $r;
      }
    }

    usort($bdays, function($a,$b){
      return ($a['_days_left'] <=> $b['_days_left']);
    });

    $bdays = array_slice($bdays, 0, 8);
  }
?>
<?php include 'includes/header.php'; ?>

<body class="hold-transition skin-blue layout-top-nav">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>

  <div class="content-wrapper">
    <div class="container">

      <section class="content-header">
        <h1>Employee Dashboard</h1>
        <ol class="breadcrumb">
          <li><a href="employee_dashboard.php"><i class="fa fa-dashboard"></i> Home</a></li>
          <li class="active">Dashboard</li>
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

        <!-- Top Widgets -->
        <div class="row">

          <!-- Employee Code -->
          <div class="col-lg-3 col-xs-6">
            <div class="small-box bg-aqua">
              <div class="inner">
                <h3><?php echo h($_SESSION['emp_code'] ?? ($user['emp_code'] ?? '')); ?></h3>
                <p>Employee Code</p>
              </div>
              <div class="icon">
                <i class="fa fa-id-badge"></i>
              </div>
              <a href="employee_profile.php" class="small-box-footer">
                View Profile <i class="fa fa-arrow-circle-right"></i>
              </a>
            </div>
          </div>

          <!-- Leave Requests -->
          <div class="col-lg-3 col-xs-6">
            <div class="small-box bg-green">
              <div class="inner">
                <h3><?php echo (int)$leavePending; ?></h3>
                <p>Pending Leave Request(s)</p>
                <small style="color:rgba(255,255,255,.9);">
                  Approved leave this month: <?php echo h($leaveApprovedThisMonth); ?> day(s)
                </small>
              </div>
              <div class="icon">
                <i class="fa fa-paper-plane"></i>
              </div>
              <a href="employee_leave.php?filter=PENDING" class="small-box-footer">
                View Leave Requests <i class="fa fa-arrow-circle-right"></i>
              </a>
            </div>
          </div>

          <!-- Attendance Widget -->
          <div class="col-lg-3 col-xs-6">
            <div class="small-box bg-yellow">
              <div class="inner">
                <h3><?php echo (int)$attAbsent; ?></h3>
                <p>Absences (This Month)</p>
                <small style="color:rgba(0,0,0,.75);">
                  Late: <?php echo (int)$attLateMin; ?> minute(s)
                </small>
              </div>
              <div class="icon">
                <i class="fa fa-calendar-check-o"></i>
              </div>
              <a href="employee_attendance.php" class="small-box-footer">
                View Attendance <i class="fa fa-arrow-circle-right"></i>
              </a>
            </div>
          </div>

          <!-- Documents Widget -->
          <div class="col-lg-3 col-xs-6">
            <div class="small-box bg-red">
              <div class="inner">
                <h3><i class="fa fa-folder-open"></i></h3>
                <p>My Documents</p>
                <small style="color:rgba(255,255,255,.9);">View uploaded credentials</small>
              </div>
              <div class="icon">
                <i class="fa fa-folder"></i>
              </div>
              <a href="employee_documents.php" class="small-box-footer">
                View Documents <i class="fa fa-arrow-circle-right"></i>
              </a>
            </div>
          </div>

        </div>

        <!-- Profile + Announcements + Birthdays -->
        <div class="row">

          <!-- Profile Card -->
          <div class="col-md-4">
            <div class="box box-primary">
              <div class="box-body box-profile">
                <img class="profile-user-img img-responsive img-circle" src="<?php echo h($photo); ?>" alt="User profile picture">

                <h3 class="profile-username text-center">
                  <?php echo h(($user['emp_first_name'] ?? '').' '.($user['emp_last_name'] ?? '')); ?>
                </h3>

                <p class="text-muted text-center"><?php echo h($user['emp_status'] ?? ''); ?></p>

                <ul class="list-group list-group-unbordered">
                  <li class="list-group-item">
                    <b>Email</b> <span class="pull-right"><?php echo h($user['email'] ?? ''); ?></span>
                  </li>
                  <li class="list-group-item">
                    <b>Contact</b> <span class="pull-right"><?php echo h($user['contact_no'] ?? ''); ?></span>
                  </li>
                  <li class="list-group-item">
                    <b>Employment Date</b> <span class="pull-right"><?php echo h($user['employment_date'] ?? ''); ?></span>
                  </li>
                </ul>

                <a href="employee_profile.php" class="btn btn-primary btn-block"><b>View Full Profile</b></a>
              </div>
            </div>
          </div>

          <div class="col-md-8">

            <!-- ✅ Announcements (ABOVE Birthdays) -->
            <div class="box box-default">
              <div class="box-header with-border">
                <h3 class="box-title">Announcements</h3>
              </div>
              <div class="box-body">
                <?php if(!hasTable($conn,'tbl_announcements')): ?>
                  <p class="text-muted" style="margin:0;">No announcements yet.</p>

                <?php elseif(empty($announcements)): ?>
                  <p class="text-muted" style="margin:0;">No posted announcements yet.</p>

                <?php else: ?>
                  <?php foreach($announcements as $a): ?>
                    <?php if($annNewSchema): ?>
                      <?php
                        $annId = (int)($a['ann_id'] ?? 0);
                        $title = (string)($a['ann_title'] ?? '');
                        $body  = (string)($a['ann_body'] ?? '');
                        $prio  = (string)($a['ann_priority'] ?? 'NORMAL');
                        $dt    = $a['ann_created_at'] ?? '';
                        $when  = $dt ? date('M d, Y', strtotime($dt)) : '';

                        $preview = mb_substr($body, 0, 350);
                        if(mb_strlen($body) > 350) $preview .= '...';
                      ?>
                      <div style="margin-bottom:12px;">
                        <div>
                          <strong><?php echo h($title); ?></strong>
                          <?php if($prio): ?>
                            <span class="label label-default" style="margin-left:6px;"><?php echo h($prio); ?></span>
                          <?php endif; ?>
                          <?php if($when): ?>
                            <span class="pull-right text-muted"><?php echo h($when); ?></span>
                          <?php endif; ?>
                        </div>

                        <div style="margin-top:6px;"><?php echo nl2br(h($preview)); ?></div>

                        <div style="margin-top:8px;">
                          <a class="btn btn-xs btn-info" href="announcements_view.php?id=<?php echo $annId; ?>" target="_blank">
                            <i class="fa fa-eye"></i> View
                          </a>

                          <?php if(!empty($a['attachment_path'])): ?>
                            <a class="btn btn-xs btn-default" href="../admin/<?php echo h($a['attachment_path']); ?>" target="_blank">
                              <i class="fa fa-paperclip"></i> Attachment
                            </a>
                          <?php endif; ?>
                        </div>

                        <hr style="margin:12px 0;">
                      </div>
                    <?php else: ?>
                      <p style="margin:0;"><strong><?php echo h($a['title'] ?? ''); ?></strong>
                        <span class="pull-right text-muted"><?php echo h($a['date'] ?? ''); ?></span>
                      </p>
                      <p><?php echo nl2br(h($a['content'] ?? '')); ?></p>
                      <hr>
                    <?php endif; ?>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
            </div>

            <!-- Birthdays -->
            <div class="box box-success">
              <div class="box-header with-border">
                <h3 class="box-title">Upcoming Birthdays (Next 30 Days)</h3>
              </div>
              <div class="box-body table-responsive">
                <table class="table table-bordered table-striped">
                  <thead>
                    <tr>
                      <th>Employee</th>
                      <th style="width:160px;">Birthday</th>
                      <th style="width:120px;">In</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if(empty($bdays)): ?>
                      <tr><td colspan="3" class="text-center text-muted">No upcoming birthdays found.</td></tr>
                    <?php else: ?>
                      <?php foreach($bdays as $b): ?>
                        <?php
                          $bphoto = 'employee_photo.php?id='.(int)$b['emp_id'];
                          $name = trim(($b['emp_first_name'] ?? '').' '.($b['emp_last_name'] ?? ''));
                          $bdayMD = date('M d', strtotime($b['birthdate']));
                        ?>
                        <tr>
                          <td>
                            <img src="<?php echo h($bphoto); ?>" style="width:28px;height:28px;border-radius:50%;object-fit:cover;margin-right:8px;">
                            <?php echo h($name); ?>
                          </td>
                          <td><?php echo h($bdayMD); ?></td>
                          <td><?php echo (int)$b['_days_left']; ?> day(s)</td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>

          </div>
        </div>

      </section>

    </div>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
</body>
</html>