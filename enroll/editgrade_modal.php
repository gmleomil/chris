<!-- Add -->

         <?php 
          include 'includes/session.php';
          $stuid = $_GET['id'];
          $classid = $_GET['cid'];
          $did = $_GET['did'];
          $sql = "SELECT * FROM tbl_student where s_id_no = '$stuid'";
          $query = $conn->query($sql);
          $row = $query->fetch_assoc();

          $sql1 = "SELECT * FROM tbl_inv_grades where student_id = '$stuid' and class_schedule_id = '$classid'";
          $query1 = $conn->query($sql1);
          $row1 = $query1->fetch_assoc();


              ?>
          	<div class="modal-header">
               <h4 class="modal-title"><b>Edit Student Grade</b></h4>
             </div>
              <form class="form-horizontal" method="POST" action="editgrade.php?id=<?php echo $stuid;?>&cid=<?php echo $classid;?>&did=<?php echo $did;?>">
                <div class="form-group">
                    <label for="edit_firstname" class="col-sm-3 control-label">Firstname</label>

                    <div class="col-sm-9">
                      <input type="text" class="form-control" id="edit_firstname" name="firstname" value="<?php echo $row['s_fn'];?>" disabled>
                    </div>
                </div>
                <div class="form-group">
                    <label for="edit_lastname" class="col-sm-3 control-label">Lastname</label>

                    <div class="col-sm-9">
                      <input type="text" class="form-control" id="edit_lastname" name="lastname" value = "<?php echo $row['s_ln'];?>" disabled>
                    </div>
                </div>
                 <div class="form-group">
                    <label for="grade" class="col-sm-3 control-label">Grade</label>

                    <div class="col-sm-9">
                      <input type="text" class="form-control" id="grade" name="grade" value="<?php echo $row1['grades'];?>" required>
                    </div>
                </div>
            </div>
          	<div class="modal-footer">
            	<button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
            	<button type="submit" class="btn btn-primary btn-flat" name="save" id="save"><i class="fa fa-save"></i> Save</button>
            </div>
          </form>
          	
 