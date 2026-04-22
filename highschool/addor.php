<!-- Add -->

<div class="modal fade" id="addor">
    <div class="modal-dialog">
        <div class="modal-content">
          	<div class="modal-header">
            	<button type="button" class="close" data-dismiss="modal" aria-label="Close">
              		<span aria-hidden="true">&times;</span></button>
            	<h4 class="modal-title"><b>Enter OR Number</b></h4>
          	</div>
          	<div class="modal-body">
            	<form class="form-horizontal" method="POST" action="checkor.php">
          		  <div class="form-group">
                  	<label class="col-sm-3 control-label">Scholarship</label>

                  	<div class="col-sm-9">
                    	<select class="form-control" name="scholarship" id="scholarship" required disabled>
                        <?php 
                        
                        require_once 'includes/conn.php';
                        include 'includes/session.php';

                        $stuid = $student['s_id_no'];
                        $squery = "SELECT tbl_scholarship_status.scholar_name AS ScholarshipName, tbl_scholarship_status.scholar_id AS ScholarshipID FROM tbl_student, tbl_scholarship_status WHERE tbl_student.s_scholarship = tbl_scholarship_status.scholar_id AND tbl_student.s_id_no = '$stuid'";
                        $sresult = $conn->query($squery); 
                        while ($data = $sresult->fetch_assoc()) {
                        ?>
                            <option value="<?php echo $data['ScholarshipID'];?>"> <?php echo $data['ScholarshipName'];?> </option> 
                            <?php } ?>
                        </select>
                  	</div>
                </div>
                <div class="form-group">
                    <label for="or" class="col-sm-3 control-label">OR/Reference No.</label>

                    <div class="col-sm-9">
                      <input type="text" class="form-control" id="ornumber" name="ornumber" required>
                    </div>
                </div>
                
          	</div>
          	<div class="modal-footer">
            	<button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
            	<button type="submit" class="btn btn-primary btn-flat" name="check"><i class="fa fa-save"></i> Save</button>
            	</form>
          	</div>
        </div>
    </div>
</div>