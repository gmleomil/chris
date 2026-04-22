<?php
if (!function_exists('h')) {
  function h($v){
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
  }
}

// make sure $conn exists from parent page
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
?>

<!-- Add Rest Day -->
<div class="modal fade" id="addRest" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form class="form-horizontal" method="POST" action="attendance_restday_add.php" autocomplete="off">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title"><b>Add Additional Rest Day</b></h4>
        </div>
        <div class="modal-body">

          <div class="form-group">
            <label class="col-sm-3 control-label">Employee</label>
            <div class="col-sm-9">
              <select class="form-control select2" name="emp_code" required style="width:100%;">
                <option value=""></option>
                <?php foreach($employees as $emp): ?>
                  <option value="<?php echo h($emp['emp_code']); ?>">
                    <?php echo h($emp['emp_name']); ?> (<?php echo h($emp['emp_code']); ?>)
                  </option>
                <?php endforeach; ?>
              </select>
              <small class="help-block">Only active employees are listed.</small>
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-3 control-label">Day of Week</label>
            <div class="col-sm-9">
              <select class="form-control" name="dow" required>
                <option value="6">Saturday</option>
                <option value="1">Monday</option>
                <option value="2">Tuesday</option>
                <option value="3">Wednesday</option>
                <option value="4">Thursday</option>
                <option value="5">Friday</option>
                <option value="7">Sunday (not needed)</option>
              </select>
              <small class="help-block">Sunday is already default rest day for all employees. Avoid adding Sunday unless needed for special cases.</small>
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-3 control-label">Effective From</label>
            <div class="col-sm-9">
              <input type="date" class="form-control" name="effective_from" required>
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-3 control-label">Effective To</label>
            <div class="col-sm-9">
              <input type="date" class="form-control" name="effective_to">
              <small class="help-block">Leave blank if still ongoing.</small>
            </div>
          </div>

        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Rest Day -->
<div class="modal fade" id="editRest" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form class="form-horizontal" method="POST" action="attendance_restday_edit.php" autocomplete="off">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title"><b>Edit Rest Day</b></h4>
        </div>
        <div class="modal-body" id="editRestBody"></div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-warning"><i class="fa fa-check-square-o"></i> Update</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Delete Rest Day -->
<div class="modal fade" id="deleteRest" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form class="form-horizontal" method="POST" action="attendance_restday_delete.php" autocomplete="off">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title"><b>Delete Rest Day</b></h4>
        </div>
        <div class="modal-body" id="deleteRestBody"></div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-danger"><i class="fa fa-trash"></i> Delete</button>
        </div>
      </form>
    </div>
  </div>
</div>