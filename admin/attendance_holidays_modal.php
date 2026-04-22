<!-- Add Holiday -->
<div class="modal fade" id="addHoliday">
  <div class="modal-dialog">
    <div class="modal-content">
      <form class="form-horizontal" method="POST" action="attendance_holiday_add.php">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title"><b>Add Holiday</b></h4>
        </div>
        <div class="modal-body">

          <div class="form-group">
            <label class="col-sm-3 control-label">Date</label>
            <div class="col-sm-9">
              <input type="date" class="form-control" name="hol_date" required>
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-3 control-label">Name</label>
            <div class="col-sm-9">
              <input type="text" class="form-control" name="hol_name" required>
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-3 control-label">Type</label>
            <div class="col-sm-9">
              <select class="form-control" name="hol_type" required>
                <option value="REGULAR">REGULAR</option>
                <option value="SPECIAL">SPECIAL</option>
                <option value="LOCAL">LOCAL</option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-3 control-label">Active</label>
            <div class="col-sm-9">
              <select class="form-control" name="is_active" required>
                <option value="1">YES</option>
                <option value="0">NO</option>
              </select>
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

<!-- Edit Holiday -->
<div class="modal fade" id="editHoliday">
  <div class="modal-dialog">
    <div class="modal-content">
      <form class="form-horizontal" method="POST" action="attendance_holiday_edit.php">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title"><b>Edit Holiday</b></h4>
        </div>
        <div class="modal-body" id="editHolidayBody">
          <!-- ajax loads content -->
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-warning"><i class="fa fa-check-square-o"></i> Update</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Delete Holiday -->
<div class="modal fade" id="deleteHoliday">
  <div class="modal-dialog">
    <div class="modal-content">
      <form class="form-horizontal" method="POST" action="attendance_holiday_delete.php">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title"><b>Delete Holiday</b></h4>
        </div>
        <div class="modal-body" id="deleteHolidayBody">
          <!-- ajax loads content -->
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-danger"><i class="fa fa-trash"></i> Delete</button>
        </div>
      </form>
    </div>
  </div>
</div>
