<!-- Add Position -->
<div class="modal fade" id="pos_add">
  <div class="modal-dialog">
    <div class="modal-content">
      <form class="form-horizontal" method="POST" action="positions_add.php">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
          <h4 class="modal-title"><b>Add Position</b></h4>
        </div>
        <div class="modal-body">

          <div class="form-group">
            <label class="col-sm-4 control-label">Position Name <span class="text-danger">*</span></label>
            <div class="col-sm-8">
              <input type="text" class="form-control" name="position_name" required>
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-4 control-label">Position Level</label>
            <div class="col-sm-8">
              <input type="number" class="form-control" name="position_level" value="0" min="0">
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-4 control-label">Status</label>
            <div class="col-sm-8">
              <select class="form-control" name="is_active">
                <option value="1" selected>Active</option>
                <option value="0">Inactive</option>
              </select>
            </div>
          </div>

        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal">
            <i class="fa fa-close"></i> Close
          </button>
          <button type="submit" class="btn btn-primary btn-flat" name="add">
            <i class="fa fa-save"></i> Save
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Position -->
<div class="modal fade" id="pos_edit">
  <div class="modal-dialog">
    <div class="modal-content">
      <form class="form-horizontal" method="POST" action="positions_edit.php">
        <input type="hidden" class="posid" name="id">

        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close'>&times;</button>
          <h4 class="modal-title"><b>Edit Position</b></h4>
        </div>
        <div class="modal-body">

          <div class="form-group">
            <label class="col-sm-4 control-label">Position Name <span class="text-danger">*</span></label>
            <div class="col-sm-8">
              <input type="text" class="form-control" id="edit_position_name" name="position_name" required>
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-4 control-label">Position Level</label>
            <div class="col-sm-8">
              <input type="number" class="form-control" id="edit_position_level" name="position_level" min="0">
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-4 control-label">Status</label>
            <div class="col-sm-8">
              <select class="form-control" id="edit_is_active" name="is_active">
                <option value="1">Active</option>
                <option value="0">Inactive</option>
              </select>
            </div>
          </div>

        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default btn-flat pull-left' data-dismiss='modal">
            <i class="fa fa-close"></i> Close
          </button>
          <button type="submit" class="btn btn-success btn-flat" name="edit">
            <i class="fa fa-check-square-o"></i> Update
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Activate / Deactivate -->
<div class="modal fade" id="pos_toggle">
  <div class="modal-dialog">
    <div class="modal-content">
      <form class="form-horizontal" method="POST" action="positions_toggle.php">
        <input type="hidden" id="pos_toggle_id" name="id">
        <input type="hidden" id="pos_toggle_action" name="action">

        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
          <h4 class="modal-title"><b>Confirm</b></h4>
        </div>
        <div class="modal-body">
          <p>Are you sure you want to <b id="pos_toggle_text">deactivate</b> this position?</p>
          <p class="text-muted" style="margin:0;">(This will not delete records, it only changes Active/Inactive.)</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal">
            <i class="fa fa-close"></i> Cancel
          </button>
          <button type="submit" class="btn btn-warning btn-flat" name="toggle">
            <i class="fa fa-check"></i> Yes
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
