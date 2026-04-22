<!-- Add -->

         <?php 
          include 'includes/session.php';
          $subjid = $_GET['id'];
          $sql = "SELECT cs.class_schedule_id, cs.class_schedule_code as 'CODE', s.subject_code as 'SubjCode', cs.exam_link as 'ExamLink1',cs.exam_link2 as 'ExamLink2',cs.exam_link3 as 'ExamLink3',cs.exam_link4 as 'ExamLink4', timer, timer2, timer3,timer4  FROM tbl_class_schedule cs, tbl_subject s where cs.cssubject_id = s.subject_id and class_schedule_id = '$subjid'";
          $query = $conn->query($sql);
          $row = $query->fetch_assoc();

          $timers = (int)$row['timer'];
          $hours = floor($timers / 3600);
          $minutes = floor(($timers % 3600) / 60);
          $seconds = $timers % 60;

          $timers2 = (int)$row['timer2'];
          $hours2 = floor($timers2 / 3600);
          $minutes2 = floor(($timers2 % 3600) / 60);
          $seconds2 = $timers2 % 60;

          $timers3 = (int)$row['timer3'];
          $hours3 = floor($timers3 / 3600);
          $minutes3 = floor(($timers3 % 3600) / 60);
          $seconds3 = $timers3 % 60;

          $timers4 = (int)$row['timer4'];
          $hours4 = floor($timers4 / 3600);
          $minutes4 = floor(($timers4 % 3600) / 60);
          $seconds4 = $timers4 % 60;


              ?>
          	<div class="modal-header">
               <h4 class="modal-title"><b><?php echo $row['CODE'];?> - <?php echo $row['SubjCode'];?></b></h4>
             </div>
              <form class="form-horizontal" method="POST" action="editlink.php?id=<?php echo $subjid;?>">
                
                 <div class="form-group">
                    <label for="link" class="col-sm-3 control-label">Prelim Link</label>

                    <div class="col-sm-6">
                     <textarea class="form-control" id="link1" name="link1"><?php echo $row['ExamLink1'];?></textarea>
                    </div>
                    <div class="col-sm-3">
                      <input type="text" class="form-control" id="timer1" name="timer1" value="<?php echo $hours; ?> H:  <?php echo $minutes;?> M" disabled>
                    </div>
                </div>
                <div class="form-group">
                    <label for="link" class="col-sm-3 control-label">Midterm Link</label>

                    <div class="col-sm-6">
                      <textarea class="form-control" id="link2" name="link2"><?php echo $row['ExamLink2'];?></textarea>
                    </div>
                    <div class="col-sm-3">
                      <input type="text" class="form-control" id="timer2" name="timer2" value="<?php echo $hours2; ?> H:  <?php echo $minutes2;?> M" disabled>
                    </div>
                </div>
                <div class="form-group">
                    <label for="link" class="col-sm-3 control-label">Semi Finals Link</label>

                    <div class="col-sm-6">
                      <textarea class="form-control" id="link3" name="link3"><?php echo $row['ExamLink3'];?></textarea>
                    </div>
                    <div class="col-sm-3">
                      <input type="text" class="form-control" id="timer3" name="timer3" value="<?php echo $hours3; ?> H:  <?php echo $minutes3;?> M" disabled>
                    </div>
                </div>
                <div class="form-group">
                    <label for="link" class="col-sm-3 control-label">Finals Link</label>

                    <div class="col-sm-6">
                      <textarea class="form-control" id="link4" name="link4"><?php echo $row['ExamLink4'];?></textarea>
                    </div>
                    <div class="col-sm-3">
                      <input type="text" class="form-control" id="timer4" name="timer4" value="<?php echo $hours4; ?> H:  <?php echo $minutes4;?> M" disabled>
                    </div>
                </div>
            </div>
          	<div class="modal-footer">
            	<button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
            	<button type="submit" class="btn btn-primary btn-flat" name="save" id="save"><i class="fa fa-save"></i> Save</button>
            </div>
          </form>
          	
 