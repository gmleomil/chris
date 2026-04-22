<?php include 'includes/session.php'; ?>
<?php
  // Employee-side full announcement view
  // URL: employee_announcements_view.php?id=#
  if(!isset($_SESSION['emp_id'])){
    $_SESSION['error'] = "Please login first.";
    header("Location: index.php");
    exit();
  }

  function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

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

  $emp_id = (int)($_SESSION['emp_id'] ?? 0);
  if($emp_id<=0){
    $_SESSION['error'] = "Invalid session.";
    header("Location: employee_dashboard.php");
    exit();
  }

  $ann_id = (int)($_GET['id'] ?? 0);
  if($ann_id<=0){
    $_SESSION['error'] = "Invalid announcement.";
    header("Location: employee_dashboard.php");
    exit();
  }

  if(!hasTable($conn,'tbl_announcements')){
    $_SESSION['error'] = "Announcements module is not available.";
    header("Location: employee_dashboard.php");
    exit();
  }

  // detect schema
  $newSchema = hasColumn($conn,'tbl_announcements','ann_id')
            && hasColumn($conn,'tbl_announcements','ann_title')
            && hasColumn($conn,'tbl_announcements','ann_body');

  // Load announcement (PUBLISHED only for new schema)
  $ann = null;

  if($newSchema){
    $stmt = $conn->prepare("
      SELECT ann_id, ann_title, ann_body, ann_created_at, ann_priority, attachment_path, ann_status
      FROM tbl_announcements
      WHERE ann_id=? AND ann_status='PUBLISHED'
      LIMIT 1
    ");
    $stmt->bind_param("i", $ann_id);
    $stmt->execute();
    $ann = $stmt->get_result()->fetch_assoc();
    $stmt->close();
  } else {
    // old schema fallback (no status restriction)
    $stmt = $conn->prepare("SELECT * FROM tbl_announcements WHERE id=? LIMIT 1");
    // if your old schema uses ann_id instead of id, change this line:
    // $stmt = $conn->prepare("SELECT * FROM tbl_announcements WHERE ann_id=? LIMIT 1");
    $stmt->bind_param("i", $ann_id);
    $stmt->execute();
    $ann = $stmt->get_result()->fetch_assoc();
    $stmt->close();
  }

  if(!$ann){
    $_SESSION['error'] = "Announcement not found or not published.";
    header("Location: employee_dashboard.php");
    exit();
  }

  // Optional access control (SELECTED recipients)
  // If tbl_announcement_recipients exists and has any rows for this ann_id,
  // only those employees can view it.
  if($newSchema && hasTable($conn,'tbl_announcement_recipients')){
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM tbl_announcement_recipients WHERE ann_id=?");
    $stmt->bind_param("i", $ann_id);
    $stmt->execute();
    $hasRecipients = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
    $stmt->close();

    if($hasRecipients > 0){
      $stmt = $conn->prepare("SELECT 1 FROM tbl_announcement_recipients WHERE ann_id=? AND emp_id=? LIMIT 1");
      $stmt->bind_param("ii", $ann_id, $emp_id);
      $stmt->execute();
      $ok = $stmt->get_result()->num_rows > 0;
      $stmt->close();

      if(!$ok){
        $_SESSION['error'] = "You are not included in the recipients of this announcement.";
        header("Location: employee_dashboard.php");
        exit();
      }
    }
  }

  // Values for display
  if($newSchema){
    $title = (string)($ann['ann_title'] ?? '');
    $body  = (string)($ann['ann_body'] ?? '');
    $prio  = (string)($ann['ann_priority'] ?? 'NORMAL');
    $createdAt = $ann['ann_created_at'] ?? '';
    $when = $createdAt ? date('F d, Y h:i A', strtotime($createdAt)) : '';
    $attach = (string)($ann['attachment_path'] ?? '');
  } else {
    // old schema mapping (adjust if your column names differ)
    $title = (string)($ann['title'] ?? ($ann['ann_title'] ?? ''));
    $body  = (string)($ann['content'] ?? ($ann['ann_body'] ?? ''));
    $prio  = (string)($ann['priority'] ?? 'NORMAL');
    $when  = (string)($ann['date'] ?? '');
    $attach = (string)($ann['attachment_path'] ?? ($ann['attachment'] ?? ''));
  }

  // Attachment link: employee side needs correct base path
  // If attachments are stored in admin/uploads/announcements/...
  // and employee portal is in /hris/employee/, use ../admin/ prefix.
  $attachUrl = '';
  if($attach !== ''){
    $attachUrl = (strpos($attach, 'uploads/') === 0) ? '../admin/'.$attach : $attach;
  }
?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue layout-top-nav">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>

  <div class="content-wrapper">
    <div class="container">
      <section class="content-header">
        <h1>Announcement</h1>
        <ol class="breadcrumb">
          <li><a href="employee_dashboard.php"><i class="fa fa-dashboard"></i> Home</a></li>
          <li class="active">Announcement</li>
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

        <div class="box box-default">
          <div class="box-header with-border">
            <a href="employee_dashboard.php" class="btn btn-default btn-sm">
              <i class="fa fa-arrow-left"></i> Back
            </a>
          </div>

          <div class="box-body">
            <h3 style="margin-top:0;"><strong><?php echo h($title); ?></strong></h3>

            <p style="margin:0 0 10px;">
              <span class="label label-default"><?php echo h($prio ?: 'NORMAL'); ?></span>
              <?php if($when): ?>
                <span class="text-muted" style="margin-left:10px;">
                  <i class="fa fa-clock-o"></i> <?php echo h($when); ?>
                </span>
              <?php endif; ?>
            </p>

            <hr style="margin:10px 0;">

            <div style="white-space:pre-wrap; font-size:14px; line-height:1.6;">
              <?php echo h($body); ?>
            </div>

            <?php if($attachUrl): ?>
              <hr>
              <p style="margin:0;">
                <strong><i class="fa fa-paperclip"></i> Attachment:</strong>
                <a href="<?php echo h($attachUrl); ?>" target="_blank">
                  <?php echo h(basename($attach)); ?>
                </a>
              </p>
            <?php endif; ?>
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