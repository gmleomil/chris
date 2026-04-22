<!-- Add -->

         <?php 
          include 'includes/session.php';
          $jid = $_GET['id'];
          $sql = "SELECT * FROM tbl_period_div WHERE id  = '$jid';";
          $query = $conn->query($sql);
          $row = $query->fetch_assoc();

              ?>
          	<div class="modal-header">
               <h4 class="modal-title"><b>Update Examination Period</b></h4>
             </div>
              <form class="form-horizontal" method="POST" action="updateexperiod.php?id=<?php echo $jid;?>">
                <div class="form-group">
                    <label for="idnumber" class="col-sm-3 control-label">Period ID</label>

                    <div class="col-sm-6">
                      <input type="text" class="form-control" id="periodid" name="periodid" value="<?php echo $row['id'];?>" disabled>
                    </div>
                </div>

                <div class="form-group">
                    <label for="code" class="col-sm-3 control-label">Exam Division</label>

                    <div class="col-sm-6">
                      <input type="text" class="form-control" id="examdivision" name="examdivision" value="<?php echo $row['period_division'];?>" disabled>
                    </div>
                </div>
                <div class="form-group">
                    <label for="yearlevel" class="col-sm-3 control-label">Period Status</label>
                    <div class="col-sm-6">
                      <select class="form-control" name="status" id="status" required>
                        <option value="0" <?php echo $row['status'] == '0' ? 'selected': '' ?>>Close</option>
                        <option value="1" <?php echo $row['status'] == '1' ? 'selected': '' ?>>Open</option>  
                      </select>
                    </div>
                  </div>
                   <div class="form-group">
                    <label for="yearlevel" class="col-sm-3 control-label">Exam Status</label>
                    <div class="col-sm-6">
                      <select class="form-control" name="examstatus" id="examstatus" required>
                        <option value="0" <?php echo $row['exam_status'] == '0' ? 'selected': '' ?>>Close</option>
                        <option value="1" <?php echo $row['exam_status'] == '1' ? 'selected': '' ?>>Open</option>  
                      </select>
                    </div>
                  </div>
                  <div class="form-group">
                    <label for="code" class="col-sm-3 control-label">Exam Date Start</label>
                    <div class="col-sm-6">
                      <input type="date" class="form-control" id="examstart" name="examstart" value="<?php echo $row['exam_start'];?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="code" class="col-sm-3 control-label">Exam Date End</label>
                    <div class="col-sm-6">
                      <input type="date" class="form-control" id="examend" name="examend" value="<?php echo $row['exam_end'];?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="code" class="col-sm-3 control-label">Exam Date</label>
                    <div class="col-sm-6">
                      <input type="date" class="form-control" id="examdate" name="examdate" value="<?php echo $row['exam_date'];?>">
                    </div>
                </div>
                        
            </div>
          	<div class="modal-footer">
            	<button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
            	<button type="submit" class="btn btn-primary btn-flat" name="save" id="save"><i class="fa fa-save"></i> Confirm</button>
            </div>
          </form>
          	
 