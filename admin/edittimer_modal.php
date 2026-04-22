<!-- Add -->

         <?php 
          include 'includes/session.php';
          $subjid = $_GET['id'];
          $sql = "SELECT cs.class_schedule_id, cs.class_schedule_code as 'CODE', s.subject_code as 'SubjCode', cs.exam_link as 'ExamLink1',cs.exam_link2 as 'ExamLink2',cs.exam_link3 as 'ExamLink3',cs.exam_link4 as 'ExamLink4'  FROM tbl_class_schedule cs, tbl_subject s where cs.cssubject_id = s.subject_id and class_schedule_id = '$subjid'";
          $query = $conn->query($sql);
          $row = $query->fetch_assoc();

              ?>
          	<div class="modal-header">
               <h4 class="modal-title"><b>Add Timer - <?php echo $row['CODE'];?> - <?php echo $row['SubjCode'];?></b></h4>
             </div>
              <form class="form-horizontal" method="POST" action="edittimer.php?id=<?php echo $subjid;?>">
                

                 <div class="form-group">
                    <label for="examdiv" class="col-sm-3 control-label">Exam</label>

                     <div class="col-sm-6">
                      <select class="form-control" name="examdiv" id="examdiv" required>
                        <option value="1"> Prelim </option>
                        <option value="2"> Midterm </option>
                        <option value="3"> Semi-final </option>
                        <option value="4"> Finals </option> 
                      </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="link" class="col-sm-3 control-label">Timer(Hours): </label>

                    <div class="col-sm-6">
                      <input type="number" class="form-control" id="hour" name="hour" min="0" >
                    </div>
                </div>
                <div class="form-group">
                    <label for="link" class="col-sm-3 control-label">Timer(Minutes):</label>

                    <div class="col-sm-6">
                      <input type="number" class="form-control" id="minute" name="minute" min="0" max="59"  >
                    </div>
                </div>
            </div>
          	<div class="modal-footer">
            	<button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
            	<button type="submit" class="btn btn-primary btn-flat" name="save" id="save"><i class="fa fa-save"></i> Save</button>
            </div>
          </form>
          	
 