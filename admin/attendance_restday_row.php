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

$id   = (int)$_POST['id'];
$mode = $_POST['mode'] ?? 'edit';

$stmt = $conn->prepare("
  SELECT r.*,
         CONCAT(
           COALESCE(e.emp_last_name,''), ', ',
           COALESCE(e.emp_first_name,''),
           IF(COALESCE(e.emp_middle_name,'') <> '', CONCAT(' ', LEFT(e.emp_middle_name,1), '.'), '')
         ) AS emp_name
  FROM tbl_attendance_restday r
  LEFT JOIN tbl_employee e ON e.emp_code = r.emp_code
  WHERE r.rest_id = ?
  LIMIT 1
");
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

$dowNames = [
  1 => 'Monday',
  2 => 'Tuesday',
  3 => 'Wednesday',
  4 => 'Thursday',
  5 => 'Friday',
  6 => 'Saturday',
  7 => 'Sunday'
];

if($mode === 'delete'){
?>
<input type="hidden" name="rest_id" value="<?php echo (int)$row['rest_id']; ?>">
<p>Delete this additional rest day?</p>
<p>
  <b><?php echo h($row['emp_name'] ?: $row['emp_code']); ?></b>
  (<?php echo h($row['emp_code']); ?>)
  |
  DOW: <?php echo h($dowNames[(int)$row['dow']] ?? $row['dow']); ?>
  |
  <?php echo h($row['effective_from']); ?> to <?php echo h($row['effective_to'] ?: 'Ongoing'); ?>
</p>
<?php
  exit;
}
?>

<input type="hidden" name="rest_id" value="<?php echo (int)$row['rest_id']; ?>">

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
  <label class="col-sm-3 control-label">Day of Week</label>
  <div class="col-sm-9">
    <select class="form-control" name="dow" required>
      <option value="1" <?php echo ((int)$row['dow']===1)?'selected':''; ?>>Monday</option>
      <option value="2" <?php echo ((int)$row['dow']===2)?'selected':''; ?>>Tuesday</option>
      <option value="3" <?php echo ((int)$row['dow']===3)?'selected':''; ?>>Wednesday</option>
      <option value="4" <?php echo ((int)$row['dow']===4)?'selected':''; ?>>Thursday</option>
      <option value="5" <?php echo ((int)$row['dow']===5)?'selected':''; ?>>Friday</option>
      <option value="6" <?php echo ((int)$row['dow']===6)?'selected':''; ?>>Saturday</option>
      <option value="7" <?php echo ((int)$row['dow']===7)?'selected':''; ?>>Sunday</option>
    </select>
    <small class="help-block">Sunday is default rest day for all employees; only add Sunday if you have a special case.</small>
  </div>
</div>

<div class="form-group">
  <label class="col-sm-3 control-label">Effective From</label>
  <div class="col-sm-9">
    <input type="date" class="form-control" name="effective_from" value="<?php echo h($row['effective_from']); ?>" required>
  </div>
</div>

<div class="form-group">
  <label class="col-sm-3 control-label">Effective To</label>
  <div class="col-sm-9">
    <input type="date" class="form-control" name="effective_to" value="<?php echo h($row['effective_to']); ?>">
  </div>
</div>