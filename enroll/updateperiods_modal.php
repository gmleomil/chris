<!-- Add -->

         <?php 
          include 'includes/session.php';
          $jid = $_GET['id'];
          $sql = "SELECT DISTINCT(p.period_id),CONCAT(p.period_name,' - ',p.period_semester) as period, `period_status` FROM tbl_period p WHERE p.period_id = '$jid';";
          $query = $conn->query($sql);
          $row = $query->fetch_assoc();

              ?>
          	<div class="modal-header">
               <h4 class="modal-title"><b>Update Period</b></h4>
             </div>
              <form class="form-horizontal" method="POST" action="updateperiod.php?id=<?php echo $jid;?>">
                <div class="form-group">
                    <label for="idnumber" class="col-sm-3 control-label">Period ID</label>

                    <div class="col-sm-6">
                      <input type="text" class="form-control" id="periodid" name="periodid" value="<?php echo $row['period_id'];?>" disabled>
                    </div>
                </div>

                <div class="form-group">
                    <label for="code" class="col-sm-3 control-label">Period</label>

                    <div class="col-sm-6">
                      <input type="text" class="form-control" id="period" name="period" value="<?php echo $row['period'];?>" disabled>
                    </div>
                </div>
                <div class="form-group">
                    <label for="yearlevel" class="col-sm-3 control-label">Period Status</label>
                    <div class="col-sm-6">
                      <select class="form-control" name="periodstatus" id="periodstatus" required>
                        <option value="Active" <?php echo $row['period_status'] == 'Active' ? 'selected': '' ?>>Active</option>
                        <option value="Inactive" <?php echo $row['period_status'] == 'Inactive' ? 'selected': '' ?>>Inactive</option>  
                      </select>
                    </div>
                  </div>
                        
            </div>
          	<div class="modal-footer">
            	<button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
            	<button type="submit" class="btn btn-primary btn-flat" name="save" id="save"><i class="fa fa-save"></i> Confirm</button>
            </div>
          </form>
          	
 