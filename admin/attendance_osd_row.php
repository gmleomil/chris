<?php
include 'includes/session.php';

if (!function_exists('h')) {
  function h($v){
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
  }
}

function hasColumn($conn, $table, $column){
  $t = str_replace('`','``',$table);
  $c = $conn->real_escape_string($column);
  $q = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
  return ($q && $q->num_rows > 0);
}

if(!isset($_POST['id'])){
  echo "Missing ID";
  exit;
}

$id = (int)$_POST['id'];
$mode = $_POST['mode'] ?? 'edit';

$hasRequestedByEmpId = hasColumn($conn, 'tbl_attendance_osd', 'requested_by_emp_id');
$hasEmployeeRemarks  = hasColumn($conn, 'tbl_attendance_osd', 'employee_remarks');
$hasTurnaroundHours  = hasColumn($conn, 'tbl_attendance_osd', 'turnaround_hours');
$hasTurnaroundDays   = hasColumn($conn, 'tbl_attendance_osd', 'turnaround_days');

$selectCols = "
  o.osd_id,
  o.emp_code,
  o.date_from,
  o.date_to,
  o.osd_type,
  o.location,
  o.remarks,
  o.status,
  o.encoded_by,
  o.approved_by,
  o.approved_at,
  o.created_at
";

if($hasRequestedByEmpId){
  $selectCols .= ", o.requested_by_emp_id";
}
if($hasEmployeeRemarks){
  $selectCols .= ", o.employee_remarks";
}
if($hasTurnaroundHours){
  $selectCols .= ", o.turnaround_hours";
}
if($hasTurnaroundDays){
  $selectCols .= ", o.turnaround_days";
}

$sql = "
  SELECT {$selectCols},
         CONCAT(
           COALESCE(e.emp_last_name,''), ', ',
           COALESCE(e.emp_first_name,''),
           IF(COALESCE(e.emp_middle_name,'') <> '', CONCAT(' ', LEFT(e.emp_middle_name,1), '.'), '')
         ) AS emp_name
";

if($hasRequestedByEmpId){
  $sql .= ",
         CONCAT(
           COALESCE(re.emp_last_name,''), ', ',
           COALESCE(re.emp_first_name,''),
           IF(COALESCE(re.emp_middle_name,'') <> '', CONCAT(' ', LEFT(re.emp_middle_name,1), '.'), '')
         ) AS requester_name
  ";
}

$sql .= "
  FROM tbl_attendance_osd o
  LEFT JOIN tbl_employee e ON e.emp_code = o.emp_code
";

if($hasRequestedByEmpId){
  $sql .= " LEFT JOIN tbl_employee re ON re.emp_id = o.requested_by_emp_id ";
}

$sql .= "
  WHERE o.osd_id = ?
  LIMIT 1
";

$stmt = $conn->prepare($sql);
if(!$stmt){
  echo "Failed to load OSD record.";
  exit;
}
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$row){
  echo "Not found.";
  exit;
}

// load active employees
$employees = [];
$sqlEmp = "
  SELECT emp_code,
         CONCAT(
           COALESCE(emp_last_name,''), ', ',
           COALESCE(emp_first_name,''),
           IF(COALESCE(emp_middle_name,'') <> '', CONCAT(' ', LEFT(emp_middle_name,1), '.'), '')
         ) AS emp_name
  FROM tbl_employee
  WHERE is_active = 'Active'
  ORDER BY emp_last_name ASC, emp_first_name ASC
";
$resEmp = $conn->query($sqlEmp);
if($resEmp){
  while($erow = $resEmp->fetch_assoc()){
    $employees[] = $erow;
  }
}

$turnaroundText = '-';
if($hasTurnaroundHours && isset($row['turnaround_hours']) && $row['turnaround_hours'] !== null && $row['turnaround_hours'] !== ''){
  $turnaroundText = number_format((float)$row['turnaround_hours'], 2) . ' hrs';
  if($hasTurnaroundDays && isset($row['turnaround_days']) && $row['turnaround_days'] !== null && $row['turnaround_days'] !== ''){
    $turnaroundText .= ' / ' . number_format((float)$row['turnaround_days'], 2) . ' days';
  }
}

if($mode === 'delete'){
?>
  <input type="hidden" name="osd_id" value="<?php echo (int)$row['osd_id']; ?>">

  <p>Are you sure you want to delete this OSD record?</p>

  <p>
    <b><?php echo h($row['emp_name'] ?: $row['emp_code']); ?></b>
    (<?php echo h($row['emp_code']); ?>)
    |
    <?php echo h($row['date_from']); ?> to <?php echo h($row['date_to']); ?>
  </p>

  <p>
    <?php echo h($row['osd_type']); ?>
    <?php echo $row['location'] !== '' ? ' - '.h($row['location']) : ''; ?>
  </p>

  <p>
    <strong>Status:</strong> <?php echo h($row['status']); ?>
  </p>

  <?php if($hasRequestedByEmpId): ?>
    <p>
      <strong>Requested By:</strong> <?php echo h($row['requester_name'] ?? '-'); ?>
    </p>
  <?php endif; ?>

  <?php if($hasEmployeeRemarks && !empty($row['employee_remarks'])): ?>
    <p>
      <strong>Employee Note:</strong> <?php echo h($row['employee_remarks']); ?>
    </p>
  <?php endif; ?>

  <?php if(($hasTurnaroundHours || $hasTurnaroundDays) && $turnaroundText !== '-'): ?>
    <p>
      <strong>Turnaround:</strong> <?php echo h($turnaroundText); ?>
    </p>
  <?php endif; ?>

<?php
  exit;
}
?>

<input type="hidden" name="osd_id" value="<?php echo (int)$row['osd_id']; ?>">

<?php if($hasRequestedByEmpId): ?>
<div class="form-group">
  <label class="col-sm-3 control-label">Requested By</label>
  <div class="col-sm-9">
    <input type="text" class="form-control" value="<?php echo h($row['requester_name'] ?? '-'); ?>" readonly>
  </div>
</div>
<?php endif; ?>

<div class="form-group">
  <label class="col-sm-3 control-label">Employee</label>
  <div class="col-sm-9">
    <select class="form-control select2" name="emp_code" required style="width:100%;">
      <option value=""></option>
      <?php foreach($employees as $emp): ?>
        <option value="<?php echo h($emp['emp_code']); ?>" <?php echo ($emp['emp_code'] == $row['emp_code']) ? 'selected' : ''; ?>>
          <?php echo h($emp['emp_name']); ?> (<?php echo h($emp['emp_code']); ?>)
        </option>
      <?php endforeach; ?>
    </select>
  </div>
</div>

<div class="form-group">
  <label class="col-sm-3 control-label">Date From</label>
  <div class="col-sm-9">
    <input type="date" class="form-control" name="date_from" value="<?php echo h($row['date_from']); ?>" required>
  </div>
</div>

<div class="form-group">
  <label class="col-sm-3 control-label">Date To</label>
  <div class="col-sm-9">
    <input type="date" class="form-control" name="date_to" value="<?php echo h($row['date_to']); ?>" required>
  </div>
</div>

<div class="form-group">
  <label class="col-sm-3 control-label">Type</label>
  <div class="col-sm-9">
    <input type="text" class="form-control" name="osd_type" value="<?php echo h($row['osd_type']); ?>" required>
  </div>
</div>

<div class="form-group">
  <label class="col-sm-3 control-label">Location</label>
  <div class="col-sm-9">
    <input type="text" class="form-control" name="location" value="<?php echo h($row['location']); ?>">
  </div>
</div>

<div class="form-group">
  <label class="col-sm-3 control-label">Remarks</label>
  <div class="col-sm-9">
    <textarea class="form-control" name="remarks" rows="3"><?php echo h($row['remarks']); ?></textarea>
  </div>
</div>

<?php if($hasEmployeeRemarks): ?>
<div class="form-group">
  <label class="col-sm-3 control-label">Employee Note</label>
  <div class="col-sm-9">
    <textarea class="form-control" rows="3" readonly><?php echo h($row['employee_remarks'] ?? ''); ?></textarea>
    <small class="help-block">Submitted from the employee portal.</small>
  </div>
</div>
<?php endif; ?>

<div class="form-group">
  <label class="col-sm-3 control-label">Status</label>
  <div class="col-sm-9">
    <select class="form-control" name="status" required>
      <option value="APPROVED" <?php echo ($row['status']==='APPROVED')?'selected':''; ?>>APPROVED</option>
      <option value="PENDING" <?php echo ($row['status']==='PENDING')?'selected':''; ?>>PENDING</option>
      <option value="REJECTED" <?php echo ($row['status']==='REJECTED')?'selected':''; ?>>REJECTED</option>
    </select>
  </div>
</div>

<div class="form-group">
  <label class="col-sm-3 control-label">Filed At</label>
  <div class="col-sm-9">
    <input type="text" class="form-control" value="<?php echo h($row['created_at'] ?? ''); ?>" readonly>
  </div>
</div>

<div class="form-group">
  <label class="col-sm-3 control-label">Approved At</label>
  <div class="col-sm-9">
    <input type="text" class="form-control" value="<?php echo h($row['approved_at'] ?? ''); ?>" readonly>
  </div>
</div>

<?php if($hasTurnaroundHours || $hasTurnaroundDays): ?>
<div class="form-group">
  <label class="col-sm-3 control-label">Turnaround</label>
  <div class="col-sm-9">
    <input type="text" class="form-control" value="<?php echo h($turnaroundText); ?>" readonly>
  </div>
</div>
<?php endif; ?>