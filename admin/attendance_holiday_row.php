<?php
include 'includes/session.php';
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

if(!isset($_POST['id'])){
  echo "Missing ID";
  exit;
}

$id = (int)$_POST['id'];
$mode = $_POST['mode'] ?? 'edit';

$stmt = $conn->prepare("SELECT hol_id, hol_date, hol_name, hol_type, is_active FROM tbl_attendance_holiday WHERE hol_id=? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$row){
  echo "Not found.";
  exit;
}

if($mode === 'delete'){
?>
  <input type="hidden" name="hol_id" value="<?php echo (int)$row['hol_id']; ?>">
  <p>Are you sure you want to delete this holiday?</p>
  <p><b><?php echo h($row['hol_date']); ?></b> - <?php echo h($row['hol_name']); ?> (<?php echo h($row['hol_type']); ?>)</p>
<?php
  exit;
}
?>

<input type="hidden" name="hol_id" value="<?php echo (int)$row['hol_id']; ?>">

<div class="form-group">
  <label class="col-sm-3 control-label">Date</label>
  <div class="col-sm-9">
    <input type="date" class="form-control" name="hol_date" value="<?php echo h($row['hol_date']); ?>" required>
  </div>
</div>

<div class="form-group">
  <label class="col-sm-3 control-label">Name</label>
  <div class="col-sm-9">
    <input type="text" class="form-control" name="hol_name" value="<?php echo h($row['hol_name']); ?>" required>
  </div>
</div>

<div class="form-group">
  <label class="col-sm-3 control-label">Type</label>
  <div class="col-sm-9">
    <select class="form-control" name="hol_type" required>
      <option value="REGULAR" <?php echo ($row['hol_type']==='REGULAR')?'selected':''; ?>>REGULAR</option>
      <option value="SPECIAL" <?php echo ($row['hol_type']==='SPECIAL')?'selected':''; ?>>SPECIAL</option>
      <option value="LOCAL" <?php echo ($row['hol_type']==='LOCAL')?'selected':''; ?>>LOCAL</option>
    </select>
  </div>
</div>

<div class="form-group">
  <label class="col-sm-3 control-label">Active</label>
  <div class="col-sm-9">
    <select class="form-control" name="is_active" required>
      <option value="1" <?php echo ((int)$row['is_active']===1)?'selected':''; ?>>YES</option>
      <option value="0" <?php echo ((int)$row['is_active']===0)?'selected':''; ?>>NO</option>
    </select>
  </div>
</div>
