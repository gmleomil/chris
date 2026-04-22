<?php include 'includes/session.php'; ?>
<?php
include 'includes/header.php';
include 'includes/timezone.php';

$uid = (int)($user['ua_id'] ?? 0);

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

if(!hasTable($conn,'tbl_announcements')){
  $_SESSION['error'] = "tbl_announcements not found. Please run the SQL table creation script.";
}

$rows = [];
$hasUpdatedCols = false;

if(hasTable($conn,'tbl_announcements')){

  // Optional columns if you added them later
  $hasUpdatedCols = hasColumn($conn,'tbl_announcements','ann_updated_by') || hasColumn($conn,'tbl_announcements','ann_updated_at');

  // Prefer tbl_user_account (based on your screenshot)
  $hasUserAccount =
    hasTable($conn,'tbl_user_account')
    && hasColumn($conn,'tbl_user_account','ua_id')
    && hasColumn($conn,'tbl_user_account','ua_first_name')
    && hasColumn($conn,'tbl_user_account','ua_last_name');

  // Fallback: tbl_users_admin (older builds)
  $hasUsersAdmin =
    hasTable($conn,'tbl_users_admin')
    && hasColumn($conn,'tbl_users_admin','ua_id')
    && hasColumn($conn,'tbl_users_admin','ua_first_name')
    && hasColumn($conn,'tbl_users_admin','ua_last_name');

  // build name expression (supports middle name if available)
  $nameExpr_user_account = "
    TRIM(CONCAT(
      COALESCE(u.ua_first_name,''),' ',
      COALESCE(u.ua_middle_name,''),' ',
      COALESCE(u.ua_last_name,'')
    ))
  ";

  $nameExpr_users_admin = "
    TRIM(CONCAT(
      COALESCE(u.ua_first_name,''),' ',
      COALESCE(u.ua_last_name,'')
    ))
  ";

  // base select
  if($hasUserAccount){

    $sql = "
      SELECT a.*,
        {$nameExpr_user_account} AS created_by_name
      FROM tbl_announcements a
      LEFT JOIN tbl_user_account u ON u.ua_id=a.ann_created_by
      ORDER BY a.ann_created_at DESC, a.ann_id DESC
    ";

    // If your announcements has ann_updated_by, show updated_by_name too
    if($hasUpdatedCols && hasColumn($conn,'tbl_announcements','ann_updated_by')){
      $sql = "
        SELECT a.*,
          {$nameExpr_user_account} AS created_by_name,
          TRIM(CONCAT(
            COALESCE(uu.ua_first_name,''),' ',
            COALESCE(uu.ua_middle_name,''),' ',
            COALESCE(uu.ua_last_name,'')
          )) AS updated_by_name
        FROM tbl_announcements a
        LEFT JOIN tbl_user_account u  ON u.ua_id=a.ann_created_by
        LEFT JOIN tbl_user_account uu ON uu.ua_id=a.ann_updated_by
        ORDER BY a.ann_created_at DESC, a.ann_id DESC
      ";
    }

  } elseif($hasUsersAdmin){

    $sql = "
      SELECT a.*,
        {$nameExpr_users_admin} AS created_by_name
      FROM tbl_announcements a
      LEFT JOIN tbl_users_admin u ON u.ua_id=a.ann_created_by
      ORDER BY a.ann_created_at DESC, a.ann_id DESC
    ";

    if($hasUpdatedCols && hasColumn($conn,'tbl_announcements','ann_updated_by')){
      $sql = "
        SELECT a.*,
          {$nameExpr_users_admin} AS created_by_name,
          TRIM(CONCAT(COALESCE(uu.ua_first_name,''),' ',COALESCE(uu.ua_last_name,''))) AS updated_by_name
        FROM tbl_announcements a
        LEFT JOIN tbl_users_admin u  ON u.ua_id=a.ann_created_by
        LEFT JOIN tbl_users_admin uu ON uu.ua_id=a.ann_updated_by
        ORDER BY a.ann_created_at DESC, a.ann_id DESC
      ";
    }

  } else {

    // no users table found -> show UA#id
    $sql = "
      SELECT a.*, CONCAT('UA#', a.ann_created_by) AS created_by_name
      FROM tbl_announcements a
      ORDER BY a.ann_created_at DESC, a.ann_id DESC
    ";

    if($hasUpdatedCols && hasColumn($conn,'tbl_announcements','ann_updated_by')){
      $sql = "
        SELECT a.*,
          CONCAT('UA#', a.ann_created_by) AS created_by_name,
          CONCAT('UA#', a.ann_updated_by) AS updated_by_name
        FROM tbl_announcements a
        ORDER BY a.ann_created_at DESC, a.ann_id DESC
      ";
    }
  }

  $q = $conn->query($sql);
  if($q){ while($r=$q->fetch_assoc()) $rows[] = $r; }
}
?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Announcements</h1>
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

      <div class="box">
        <div class="box-header with-border">
          <button class="btn btn-primary" data-toggle="modal" data-target="#modalAdd">
            <i class="fa fa-plus"></i> New Announcement
          </button>
        </div>

        <div class="box-body table-responsive">
          <table class="table table-bordered table-striped">
            <thead>
              <tr>
                <th>Date</th>
                <th>Title</th>
                <th>Priority</th>
                <th>Status</th>
                <th>Email?</th>
                <th>Created By</th>
                <?php if($hasUpdatedCols): ?>
                  <th>Last Updated</th>
                <?php endif; ?>
                <th width="260">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($rows as $r): ?>
                <tr>
                  <td><?=h(date("Y-m-d H:i", strtotime($r['ann_created_at'] ?? 'now')))?></td>
                  <td><?=h($r['ann_title'] ?? '')?></td>
                  <td><?=h($r['ann_priority'] ?? 'NORMAL')?></td>
                  <td><?=h($r['ann_status'] ?? 'DRAFT')?></td>
                  <td><?=((int)($r['ann_is_email'] ?? 0)===1)?'YES':'NO'?></td>
                  <td><?=h($r['created_by_name'] ?? '')?></td>

                  <?php if($hasUpdatedCols): ?>
                    <td>
                      <?php
                        $ua = $r['updated_by_name'] ?? '';
                        $ut = $r['ann_updated_at'] ?? '';
                        if($ua || $ut){
                          echo h(trim($ua ?: '')) . ($ut ? "<br><small class='text-muted'>".h(date("Y-m-d H:i", strtotime($ut)))."</small>" : "");
                        } else {
                          echo "<span class='text-muted'>-</span>";
                        }
                      ?>
                    </td>
                  <?php endif; ?>

                  <td>
                    <a class="btn btn-xs btn-info" href="announcements_view.php?id=<?=(int)$r['ann_id']?>">
                      <i class="fa fa-eye"></i> View
                    </a>

                    <?php if(($r['ann_status'] ?? '') === 'DRAFT'): ?>
                      <a class="btn btn-xs btn-warning" href="announcements_recipients.php?id=<?=(int)$r['ann_id']?>">
                        <i class="fa fa-users"></i> Recipients
                      </a>
                      <a class="btn btn-xs btn-success"
                         href="announcements_publish.php?id=<?=(int)$r['ann_id']?>"
                         onclick="return confirm('Publish this announcement? If Email is enabled, it will send now.');">
                        <i class="fa fa-bullhorn"></i> Publish
                      </a>
                    <?php endif; ?>

                    <a class="btn btn-xs btn-danger"
                       href="announcements_delete.php?id=<?=(int)$r['ann_id']?>"
                       onclick="return confirm('Delete this announcement?');">
                      <i class="fa fa-trash"></i> Delete
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>

              <?php if(!$rows): ?>
                <tr>
                  <td colspan="<?= $hasUpdatedCols ? 8 : 7 ?>" class="text-center">No announcements found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<!-- Add Modal -->
<div class="modal fade" id="modalAdd">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form action="announcements_create.php" method="post" enctype="multipart/form-data">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title">New Announcement</h4>
        </div>
        <div class="modal-body">

          <div class="row">
            <div class="col-md-8">
              <div class="form-group">
                <label>Title *</label>
                <input type="text" name="ann_title" class="form-control" required maxlength="200">
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label>Priority</label>
                <select name="ann_priority" class="form-control">
                  <option value="NORMAL">NORMAL</option>
                  <option value="IMPORTANT">IMPORTANT</option>
                  <option value="URGENT">URGENT</option>
                </select>
              </div>
            </div>
          </div>

          <div class="form-group">
            <label>Body *</label>
            <textarea name="ann_body" class="form-control" rows="8" required></textarea>
          </div>

          <div class="form-group">
            <label>Attachment (optional)</label>
            <input type="file" name="attachment" class="form-control">
            <p class="help-block">Allowed: PDF/JPG/PNG/DOC/DOCX</p>
          </div>

          <div class="form-group">
            <label>Recipients</label>
            <div class="radio">
              <label><input type="radio" name="recipient_mode" value="ALL" checked> All employees</label>
            </div>
            <div class="radio">
              <label><input type="radio" name="recipient_mode" value="SELECTED"> Selected employees</label>
            </div>
            <p class="help-block">If Selected employees, you will pick recipients after saving the draft.</p>
          </div>

          <div class="checkbox">
            <label><input type="checkbox" name="ann_is_email" value="1"> Also send as email upon publishing</label>
          </div>

        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-primary">Save Draft</button>
          <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include 'includes/scripts.php'; ?>
</body>
</html>