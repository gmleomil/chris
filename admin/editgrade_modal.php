<!-- Add -->

         <?php 
          include 'includes/session.php';
          $stuid = $_GET['id'];
          $sid = $_GET['sid'];
          
          $sql = "SELECT CONCAT(s_fn, ' ', s_ln) AS Name FROM tbl_student where s_id_no = '$stuid'";
          $query = $conn->query($sql);
          $row = $query->fetch_assoc();

          $sql1 = "SELECT submission_id, sg_student_id, sg_class_id, sg_grade as grade, div_id, sg_period_id FROM tbl_grade_submissions WHERE submission_id = '$sid'";
          $query1 = $conn->query($sql1);
          $row1 = $query1->fetch_assoc();
          $grade = isset($row1['grade']) ? $row1['grade'] : '';

              ?>
          	<div class="modal-header">
               <h4 class="modal-title"><b>Edit Student Grade</b></h4>
             </div>
              <form class="form-horizontal" method="POST" action="editgrade.php?sid=<?php echo $sid;?>">
                <div class="form-group">
                    <div class="col-sm-6">
                      <input type="hidden" class="form-control" id="classid" name="classid" value="<?php echo $row1['sg_class_id'];?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="edit_firstname" class="col-sm-3 control-label">Student Name</label>

                    <div class="col-sm-6">
                      <input type="text" class="form-control" id="edit_name" name="name" value="<?php echo $row['Name'];?>" disabled>
                    </div>
                </div>
                 <div class="form-group">
                    <label for="grade1" class="col-sm-3 control-label">Uploaded Grade</label>

                    <div class="col-sm-6">
                      <input type="text" class="form-control" id="grade1" name="grade1" value="<?php echo $grade;?>" required>
                    </div>
                </div>
                    <div class="col-sm-6">
                      <input type="hidden" class="form-control" id="periodid" name="periodid" value="<?php echo $row1['sg_period_id'];?>">
                    </div>
               
                
                    <div class="col-sm-6">
                      <input type="hidden" class="form-control" id="divid" name="divid" value="<?php echo $row1['div_id'];?>">
                    </div>
                
            </div>
          	<div class="modal-footer">
            	<button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
            	<button type="submit" class="btn btn-primary btn-flat" name="save" id="save"><i class="fa fa-save"></i> Save</button>
            </div>
          </form>
          	
 