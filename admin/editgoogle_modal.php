<!-- Add -->

         <?php 
          include 'includes/session.php';
          $subjid = $_GET['id'];
          $sql = "SELECT cs.class_schedule_id, cs.class_schedule_code as 'CODE', s.subject_code as 'SubjCode', cs.googleclassroom as 'GOOGLE', cs.messenger as 'MESSENGER' FROM tbl_class_schedule cs, tbl_subject s where cs.cssubject_id = s.subject_id and class_schedule_id = '$subjid'";
          $query = $conn->query($sql);
          $row = $query->fetch_assoc();

              ?>
          	<div class="modal-header">
               <h4 class="modal-title"><b>Edit Google Classroom Link</b></h4>
             </div>
              <form class="form-horizontal" method="POST" action="editgoogle.php?id=<?php echo $subjid;?>">
                <div class="form-group">
                    <label for="edit_schedule_code" class="col-sm-3 control-label">Class Schedule Code</label>

                    <div class="col-sm-6">
                      <input type="text" class="form-control" id="edit_firstname" name="firstname" value="<?php echo $row['CODE'];?>" disabled>
                    </div>
                </div>
                <div class="form-group">
                    <label for="edit_subject" class="col-sm-3 control-label">Subject</label>

                    <div class="col-sm-6">
                      <input type="text" class="form-control" id="subject" name="subject" value = "<?php echo $row['SubjCode'];?>" disabled>
                    </div>
                </div>
                 <div class="form-group">
                    <label for="link" class="col-sm-3 control-label">Google Classroom Link</label>

                    <div class="col-sm-6">
                      <input type="text" class="form-control" id="glink" name="glink" value="<?php echo $row['GOOGLE'];?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="messlink" class="col-sm-3 control-label">Messenger Link</label>

                    <div class="col-sm-6">
                      <input type="text" class="form-control" id="mlink" name="mlink" value="<?php echo $row['MESSENGER'];?>">
                    </div>
                </div>
            </div>
          	<div class="modal-footer">
            	<button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
            	<button type="submit" class="btn btn-primary btn-flat" name="save" id="save"><i class="fa fa-save"></i> Save</button>
            </div>
          </form>
          	
 