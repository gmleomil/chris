<!-- Add -->

         <?php 
          include 'includes/session.php';
          $stuid = $_GET['id'];
          $classid = $_GET['cid'];
          $periodid = $_GET['pid'];
          
          $sql = "SELECT * FROM tbl_student where s_id_no = '$stuid'";
          $query = $conn->query($sql);
          $row = $query->fetch_assoc();

          $sql1 = "SELECT s.s_id_no, CONCAT(s.s_ln, ', ',s.s_fn,' ', s.s_mn) AS 'name', c.course_code, s.s_yr_lvl FROM tbl_student_timer st, tbl_student s, tbl_course c WHERE st.student_id = s.s_id_no AND c.course_id = s.s_course_id AND st.class_id = '$classid' AND st.div_id = '$periodid' AND s.s_id_no = '$stuid'";
          $query1 = $conn->query($sql1);
          $row1 = $query1->fetch_assoc();


              ?>
          	<div class="modal-header">
               <h4 class="modal-title"><b>Reset Student Exam</b></h4>
             </div>
              <form class="form-horizontal" method="POST" action="resetexam.php?id=<?php echo $stuid;?>&cid=<?php echo $classid;?>&pid=<?php echo $periodid;?>">
                <div class="form-group">
                  <div class="col-sm-9">
                     <h4>Are you sure to reset the exam of <?php echo $row1['name']; ?>?</h4>
                  </div>
                </div>
            </div>
          	<div class="modal-footer">
            	<button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
            	<button type="submit" class="btn btn-primary btn-flat" name="save" id="save"><i class="fa fa-save"></i> Save</button>
            </div>
          </form>
          	
 