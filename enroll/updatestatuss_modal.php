<!-- Add -->

         <?php 
          include 'includes/session.php';
          $jid = $_GET['id'];

          $periodsql = "SELECT period_id FROM tbl_period  WHERE period_status = 'Active'";
          $periodquery = $conn->query($periodsql);
          $periodrow = $periodquery->fetch_assoc();
          $catid = $periodrow['period_id'];

          $sql = "SELECT s.s_id_no, s.s_fn, s.s_ln, s.s_yr_lvl, c.course_code, s.s_scholarship, s.stud_pass ,ss.scholar_name, s.promi_status, s.s_course_id FROM tbl_student s, tbl_enrollment e, tbl_course c, tbl_scholarship_status ss WHERE s.s_id_no = e.estudent_id AND s.s_course_id = c.course_id AND s.s_scholarship = ss.scholar_id AND e.eperiod_id = '$catid' AND s.s_id_no = '$jid';";
          $query = $conn->query($sql);
          $row = $query->fetch_assoc();

              ?>
          	<div class="modal-header">
               <h4 class="modal-title"><b>Update Student</b></h4>
             </div>
              <form class="form-horizontal" method="POST" action="updatestatus.php?id=<?php echo $jid;?>">
                <div class="form-group">
                    <label for="idnumber" class="col-sm-3 control-label">ID Number</label>

                    <div class="col-sm-6">
                      <input type="text" class="form-control" id="idnumber" name="idnumber" value="<?php echo $row['s_id_no'];?>" disabled>
                    </div>
                </div>

                <div class="form-group">
                    <label for="code" class="col-sm-3 control-label">Name of Student</label>

                    <div class="col-sm-6">
                      <input type="text" class="form-control" id="code" name="code" value="<?php echo $row['s_fn'].' '.$row['s_ln'];?>" disabled>
                    </div>
                </div>
                <div class="form-group">
                    <label for="yearlevel" class="col-sm-3 control-label">Year Level</label>
                    <div class="col-sm-6">
                      <select class="form-control" name="yearlevel" id="yearlevel" required>
                        <option value="1st Year" <?php echo $row['s_yr_lvl'] == '1st Year' ? 'selected': '' ?>>1st Year</option>
                        <option value="2nd Year" <?php echo $row['s_yr_lvl'] == '2nd Year' ? 'selected': '' ?>>2nd Year</option> 
                        <option value="3rd Year" <?php echo $row['s_yr_lvl'] == '3rd Year' ? 'selected': '' ?>>3rd Year</option> 
                        <option value="4th Year" <?php echo $row['s_yr_lvl'] == '4th Year' ? 'selected': '' ?>>4th Year</option> 
                        <option value="1st Year Irreg." <?php echo $row['s_yr_lvl'] == '1st Year Irreg.' ? 'selected': '' ?>>1st Year Irreg.</option> 
                        <option value="2nd Year Irreg." <?php echo $row['s_yr_lvl'] == '2nd Year Irreg.' ? 'selected': '' ?>>2nd Year Irreg.</option>  
                        <option value="3rd Year Irreg." <?php echo $row['s_yr_lvl'] == '3rd Year Irreg.' ? 'selected': '' ?>>3rd Year Irreg.</option>  
                        <option value="4th Year Irreg." <?php echo $row['s_yr_lvl'] == '4th Year Irreg.' ? 'selected': '' ?>>4th Year Irreg.</option>  
                      </select>
                    </div>
                  </div>
                   <div class="form-group">
                    <label for="course" class="col-sm-3 control-label">Course</label>
                    <div class="col-sm-6">
                      <select class="form-control" name="course" id="course" required>
                        <?php 
                        
                        require_once 'includes/conn.php';
                        include 'includes/session.php';
                        $squery = "SELECT * FROM tbl_course;";
                        $sresult = $conn->query($squery); 
                        while ($data = $sresult->fetch_assoc()) {
                        ?>
                            <option value="<?php echo $data['course_id'];?>" <?php echo $data['course_id'] == $row['s_course_id'] ? 'selected': '' ?>> <?php echo $data['course_code'];?> </option> 
                            <?php } ?>
                        </select>
                    </div>
                  </div>
                  <div class="form-group">
                    <label for="scholarship" class="col-sm-3 control-label">Scholarship</label>
                    <div class="col-sm-6">
                      <select class="form-control" name="scholarship" id="scholarship" required>
                        <?php 
                        
                        require_once 'includes/conn.php';
                        include 'includes/session.php';
                        $squery = "SELECT * FROM tbl_scholarship_status;";
                        $sresult = $conn->query($squery); 
                        while ($data = $sresult->fetch_assoc()) {
                        ?>
                            <option value="<?php echo $data['scholar_id'];?>" <?php echo $data['scholar_id'] == $row['s_scholarship'] ? 'selected': '' ?>> <?php echo $data['scholar_name'];?> </option> 
                            <?php } ?>
                        </select>
                    </div>
                  </div>
                  <div class="form-group">
                    <label for="promi" class="col-sm-3 control-label">Promissory Status</label>
                    <div class="col-sm-6">
                      <select class="form-control" name="promi" id="promi" required>
                        <option value="1" <?php echo $row['promi_status'] == '1' ? 'selected': '' ?>>Approve</option>
                        <option value="0" <?php echo $row['promi_status'] == '0' ? 'selected': '' ?>>No Promi</option>   
                      </select>
                    </div>
                  </div>

            </div>
          	<div class="modal-footer">
            	<button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
            	<button type="submit" class="btn btn-primary btn-flat" name="save" id="save"><i class="fa fa-save"></i> Confirm</button>
            </div>
          </form>
          	
 