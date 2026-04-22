<!-- Add -->

         <?php 
          include 'includes/session.php';
          $did = $_GET['id'];
          $classid = $_GET['cid'];

          $stuid = $student['s_id_no'];

          $sql1 = "SELECT (class_schedule_id) As 'ClassSchedule_ID', (cb_code) as 'Class', (subject_code) as 'Subject Code', (subject_description) as 'Subject Desc.', CONCAT(e.emp_first_name,' ',e.emp_last_name) as 'Instructor', exam_link, exam_link2, exam_link3, exam_link4 from tbl_class_schedule, tbl_class_block, tbl_subject, tbl_employee e where tbl_class_schedule.class_block_id = tbl_class_block.cb_id and tbl_class_schedule.cssubject_id = tbl_subject.subject_id and tbl_class_schedule.csemp_id = e.emp_id and class_schedule_id = '$classid'";
          $query1 = $conn->query($sql1);
          $row1 = $query1->fetch_assoc();


              ?>
          	<div class="modal-header">
               <h4 class="modal-title"><b><?php echo $row1['Subject Desc.']; ?></b></h4>
             </div>
              <form class="form-horizontal" method="POST" action="saveexam.php?id=<?php echo $did;?>&cid=<?php echo $classid;?>">
               
                  
                 <h3>
                  <b>Exam Reminder: </b> Ensure stable internet connection before starting. Timer begins upon clicking "Take Exam."
                  </h3>

            </div>
          	<div class="modal-footer">
            	<button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
            	<button type="submit" class="btn btn-primary btn-flat" name="save" id="save"><i class="fa fa-save"></i> Take Exam</button>
            </div>
          </form>
          	
 