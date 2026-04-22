<?php
include 'includes/session.php';

if (!function_exists('h')) {
  function h($v){
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
  }
}

if(!isset($_POST['id'])){
  echo "Missing ID";
  exit;
}

$id = (int)$_POST['id'];

$sql = "
  SELECT c.*,
         CONCAT(
           COALESCE(e.emp_last_name,''), ', ',
           COALESCE(e.emp_first_name,''),
           IF(COALESCE(e.emp_middle_name,'') <> '', CONCAT(' ', LEFT(e.emp_middle_name,1), '.'), '')
         ) AS emp_name
  FROM tbl_attendance_correction c
  LEFT JOIN tbl_employee e ON e.emp_code = c.emp_code
  WHERE c.corr_id = ?
  LIMIT 1
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$row){
  echo "Not found.";
  exit;
}

// current raw punches for that date
$raw = [];
$sqlR = "
  SELECT raw_id, punch_time, source, punch_type, is_voided
  FROM tbl_attendance_raw
  WHERE emp_code = ?
    AND DATE(punch_time) = ?
  ORDER BY punch_time ASC
";
$stmtR = $conn->prepare($sqlR);
$stmtR->bind_param("ss", $row['emp_code'], $row['att_date']);
$stmtR->execute();
$resR = $stmtR->get_result();
while($r = $resR->fetch_assoc()){
  $raw[] = $r;
}
$stmtR->close();
?>

<input type="hidden" name="corr_id" value="<?php echo (int)$row['corr_id']; ?>">

<div class="row">
  <div class="col-sm-6">
    <p><b>Employee:</b> <?php echo h($row['emp_name'] ?? ''); ?></p>
    <p><b>Emp Code:</b> <?php echo h($row['emp_code']); ?></p>
    <p><b>Attendance Date:</b> <?php echo h($row['att_date']); ?></p>
    <p><b>Status:</b> <?php echo h($row['status']); ?></p>
  </div>
  <div class="col-sm-6">
    <p><b>Requested Time In:</b> <?php echo h($row['requested_time_in']); ?></p>
    <p><b>Requested Time Out:</b> <?php echo h($row['requested_time_out']); ?></p>
  </div>
</div>

<div class="form-group">
  <label>Reason</label>
  <textarea class="form-control" rows="3" readonly><?php echo h($row['reason']); ?></textarea>
</div>

<hr>
<h4>Existing Punches (RAW)</h4>
<div class="table-responsive">
  <table class="table table-bordered">
    <thead>
      <tr>
        <th>Raw ID</th>
        <th>Punch Time</th>
        <th>Source</th>
        <th>Type</th>
        <th>Voided</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach($raw as $r): ?>
      <tr>
        <td><?php echo (int)$r['raw_id']; ?></td>
        <td><?php echo h($r['punch_time']); ?></td>
        <td><?php echo h($r['source']); ?></td>
        <td><?php echo h($r['punch_type']); ?></td>
        <td>
          <?php echo $r['is_voided'] ? "<span class='label label-danger'>YES</span>" : "<span class='label label-success'>NO</span>"; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if(empty($raw)): ?>
      <tr>
        <td colspan="5" class="text-center text-muted">No raw punches for this date.</td>
      </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php if($row['status'] === 'PENDING'): ?>
<hr>
<h4>Approval Options</h4>

<div class="checkbox">
  <label>
    <input type="checkbox" name="void_existing" value="1">
    Void existing punches on this date (recommended if wrong punches exist)
  </label>
</div>

<div class="form-group">
  <label>Void Reason (if voiding)</label>
  <input type="text" name="void_reason" class="form-control" placeholder="e.g., Wrong punch / test punch / device error">
</div>

<p class="text-muted">
  On approval, the system will insert MANUAL punches (requested time in/out) into RAW, then recompute DAILY.
</p>
<?php endif; ?>