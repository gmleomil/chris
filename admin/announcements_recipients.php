<?php include 'includes/session.php'; ?>
<?php
include 'includes/header.php';
include 'includes/timezone.php';

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function hasColumn($conn, $table, $column){
  $t = str_replace('`','``',$table);
  $c = $conn->real_escape_string($column);
  $q = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
  return ($q && $q->num_rows > 0);
}

$ann_id = (int)($_GET['id'] ?? 0);
if($ann_id<=0){
  $_SESSION['error']="Invalid announcement.";
  header("Location: announcements.php"); exit;
}

$st = $conn->prepare("SELECT ann_title, ann_status FROM tbl_announcements WHERE ann_id=? LIMIT 1");
$st->bind_param("i",$ann_id);
$st->execute();
$ann = $st->get_result()->fetch_assoc();
$st->close();

if(!$ann){
  $_SESSION['error']="Announcement not found.";
  header("Location: announcements.php"); exit;
}
if(($ann['ann_status'] ?? '') !== 'DRAFT'){
  $_SESSION['error']="Only DRAFT announcements can edit recipients.";
  header("Location: announcements.php"); exit;
}

$activeFilter = "";
if(hasColumn($conn,'tbl_employee','is_active')){
  $activeFilter = "WHERE (is_active=1 OR is_active='1' OR is_active='Active' OR is_active='Yes')";
} elseif(hasColumn($conn,'tbl_employee','emp_status')){
  $activeFilter = "WHERE emp_status='Active'";
}

$emps = [];
$q = $conn->query("SELECT emp_id, emp_code, emp_first_name, emp_last_name, email
                   FROM tbl_employee
                   {$activeFilter}
                   ORDER BY emp_last_name, emp_first_name");
if($q){ while($r=$q->fetch_assoc()) $emps[]=$r; }

$selected = [];
$qs = $conn->prepare("SELECT emp_id FROM tbl_announcement_recipients WHERE ann_id=?");
$qs->bind_param("i",$ann_id);
$qs->execute();
$rs = $qs->get_result();
while($r=$rs->fetch_assoc()) $selected[(int)$r['emp_id']] = true;
$qs->close();
?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Select Announcement Recipients</h1>
      <small><?=h($ann['ann_title'] ?? '')?></small>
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
        <form method="post" action="announcements_recipients_save.php">
          <input type="hidden" name="ann_id" value="<?=$ann_id?>">
          <div class="box-header with-border">
            <button class="btn btn-primary" type="submit"><i class="fa fa-save"></i> Save Recipients</button>
            <a class="btn btn-default" href="announcements.php">Back</a>
            <button class="btn btn-warning pull-right" type="button" onclick="toggleAll(true)">Select All</button>
            <button class="btn btn-default pull-right" style="margin-right:6px;" type="button" onclick="toggleAll(false)">Clear</button>
          </div>

          <div class="box-body table-responsive">
            <table class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th width="70">Pick</th>
                  <th>Emp Code</th>
                  <th>Name</th>
                  <th>Email</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach($emps as $e): $eid=(int)$e['emp_id']; ?>
                  <tr>
                    <td class="text-center">
                      <input type="checkbox" class="chkEmp" name="emp_ids[]" value="<?=$eid?>" <?=isset($selected[$eid])?'checked':''?>>
                    </td>
                    <td><?=h($e['emp_code'] ?? '')?></td>
                    <td><?=h(($e['emp_last_name'] ?? '').', '.($e['emp_first_name'] ?? ''))?></td>
                    <td><?=h($e['email'] ?? '')?></td>
                  </tr>
                <?php endforeach; ?>
                <?php if(!$emps): ?>
                  <tr><td colspan="4" class="text-center">No employees found.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </form>
      </div>
    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<script>
function toggleAll(val){
  document.querySelectorAll('.chkEmp').forEach(ch => ch.checked = val);
}
</script>

<?php include 'includes/scripts.php'; ?>
</body>
</html>