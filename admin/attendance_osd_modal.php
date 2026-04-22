<?php
if (!function_exists('h')) {
  function h($v){
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
  }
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
?>

<!-- Add OSD -->
<div class="modal fade" id="addOSD" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form class="form-horizontal" method="POST" action="attendance_osd_add.php" autocomplete="off">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title"><b>Add OSD</b></h4>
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
            <label class="col-sm-3 control-label">Date From</label>
            <div class="col-sm-9">
              <input type="date" class="form-control" name="date_from" required>
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-3 control-label">Date To</label>
            <div class="col-sm-9">
              <input type="date" class="form-control" name="date_to" required>
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-3 control-label">Type</label>
            <div class="col-sm-9">
              <input type="text" class="form-control" name="osd_type" value="OFFICIAL" required>
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-3 control-label">Location</label>
            <div class="col-sm-9">
              <input type="text" class="form-control" name="location">
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-3 control-label">Remarks</label>
            <div class="col-sm-9">
              <textarea class="form-control" name="remarks" rows="3"></textarea>
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-3 control-label">Status</label>
            <div class="col-sm-9">
              <select class="form-control" name="status" required>
                <option value="APPROVED" selected>APPROVED</option>
                <option value="PENDING">PENDING</option>
                <option value="REJECTED">REJECTED</option>
              </select>
              <small class="help-block">If admin encodes OSD, you may keep APPROVED.</small>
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

<!-- Edit OSD -->
<div class="modal fade" id="editOSD" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form class="form-horizontal" method="POST" action="attendance_osd_edit.php" autocomplete="off">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title"><b>Edit OSD</b></h4>
        </div>
        <div class="modal-body" id="editOSDBody"></div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-warning"><i class="fa fa-check-square-o"></i> Update</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Delete OSD -->
<div class="modal fade" id="deleteOSD" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form class="form-horizontal" method="POST" action="attendance_osd_delete.php" autocomplete="off">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title"><b>Delete OSD</b></h4>
        </div>
        <div class="modal-body" id="deleteOSDBody"></div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-danger"><i class="fa fa-trash"></i> Delete</button>
        </div>
      </form>
    </div>
  </div>
</div>