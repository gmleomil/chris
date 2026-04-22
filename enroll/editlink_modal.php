<!-- Add -->

         <?php 
          include 'includes/session.php';
          $subjid = $_GET['id'];
          $sql = "SELECT cs.class_schedule_id, cs.class_schedule_code as 'CODE', s.subject_code as 'SubjCode', cs.exam_link as 'ExamLink1',cs.exam_link2 as 'ExamLink2',cs.exam_link3 as 'ExamLink3',cs.exam_link4 as 'ExamLink4'  FROM tbl_class_schedule cs, tbl_subject s where cs.cssubject_id = s.subject_id and class_schedule_id = '$subjid'";
          $query = $conn->query($sql);
          $row = $query->fetch_assoc();

              ?>
          	<div class="modal-header">
               <h4 class="modal-title"><b>Edit LInk</b></h4>
             </div>
              <form class="form-horizontal" method="POST" action="editlink.php?id=<?php echo $subjid;?>">
                <div class="form-group">
                    <label for="edit_schedule_code" class="col-sm-3 control-label">Class Schedule Code</label>

                    <div class="col-sm-9">
                      <input type="text" class="form-control" id="edit_firstname" name="firstname" value="<?php echo $row['CODE'];?>" disabled>
                    </div>
                </div>
                <div class="form-group">
                    <label for="edit_subject" class="col-sm-3 control-label">Subject</label>

                    <div class="col-sm-9">
                      <input type="text" class="form-control" id="subject" name="subject" value = "<?php echo $row['SubjCode'];?>" disabled>
                    </div>
                </div>
                 <div class="form-group">
                    <label for="link" class="col-sm-3 control-label">Prelim Link</label>

                    <div class="col-sm-9">
                      <input type="text" class="form-control" id="link1" name="link1" value="<?php echo $row['ExamLink1'];?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="link" class="col-sm-3 control-label">Midterm Link</label>

                    <div class="col-sm-9">
                      <input type="text" class="form-control" id="link2" name="link2" value="<?php echo $row['ExamLink2'];?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="link" class="col-sm-3 control-label">Semi Finals Link</label>

                    <div class="col-sm-9">
                      <input type="text" class="form-control" id="link3" name="link3" value="<?php echo $row['ExamLink3'];?>" >
                    </div>
                </div>
                <div class="form-group">
                    <label for="link" class="col-sm-3 control-label">Finals Link</label>

                    <div class="col-sm-9">
                      <input type="text" class="form-control" id="link4" name="link4" value="<?php echo $row['ExamLink4'];?>" >
                    </div>
                </div>
            </div>
          	<div class="modal-footer">
            	<button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
            	<button type="submit" class="btn btn-primary btn-flat" name="save" id="save"><i class="fa fa-save"></i> Save</button>
            </div>
          </form>
          	
 