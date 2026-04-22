<!-- Add -->

         <?php 
          include 'includes/session.php';
          $jid = $_GET['id'];
          $sql = "SELECT (cs.class_schedule_id) as 'ID', (cb_code) as 'Class', (subject_code) as 'Subject Code', (subject_description) as 'Subject Desc.', (subject_units) as 'Units', (ds_code) as 'Days', (time_start_schedule) as 'Start Time', (time_end_schedule) as 'End Time', (room_code) as 'Room' from tbl_class_schedule cs, tbl_class_block, tbl_subject, tbl_day_schedule, tbl_room, tbl_enrollment_sub s where cs.class_block_id = tbl_class_block.cb_id and cs.cssubject_id = tbl_subject.subject_id and cs.days_schedule = tbl_day_schedule.ds_id and cs.csroom_id = tbl_room.room_id and csperiod_id = 23 and cs.class_schedule_id =  s.class_schedule_id and s.student_id = '$jid'";
          $query = $conn->query($sql);
          $row = $query->fetch_assoc();

              ?>
            
          	<div class="modal-header">
               <h4 class="modal-title"><b>VIEW REGISTERED SUBJECTS</b></h4>
             </div>
              <form class="form-horizontal" method="POST" action="#">
              <div class="row">
                
                  <table class="table table-striped">
                    <thead>
                    <tr>
                      <th>No.</th>
                      <th>Class</th>
                      <th>Code</th>
                      <th>Days</th>
                      <th>Start Time</th>
                      <th>End Time</th>
                    </tr>
                    </thead>
                    <tbody>
                      <?php
                      $sql = "SELECT (cs.class_schedule_id) as 'ID', (cb_code) as 'Class', (subject_code) as 'Subject Code', (subject_description) as 'Subject Desc.', (subject_units) as 'Units', (ds_code) as 'Days', (time_start_schedule) as 'Start Time', (time_end_schedule) as 'End Time', (room_code) as 'Room' from tbl_class_schedule cs, tbl_class_block, tbl_subject, tbl_day_schedule, tbl_room, tbl_enrollment_sub s where cs.class_block_id = tbl_class_block.cb_id and cs.cssubject_id = tbl_subject.subject_id and cs.days_schedule = tbl_day_schedule.ds_id and cs.csroom_id = tbl_room.room_id and csperiod_id = 110 and cs.class_schedule_id =  s.class_schedule_id and s.student_id = '$jid'";
                      $query = $conn->query($sql);
                      while($row = $query->fetch_assoc()){
                        echo "
                          <tr>
                            <td>".$row['ID']."</td>
                            <td>".$row['Class']."</td>
                            <td>".$row['Subject Code']."</td>
                            <td>".$row['Days']."</td>
                            <td>".$row['Start Time']."</td>
                            <td>".$row['End Time']."</td>
                          </tr>
                        ";
                      }
                    ?>
                    </tbody>
                  </table>
                
                <!-- /.col -->
              </div>
               
              
               
               
                
            </div>
          	<div class="modal-footer">
            	<button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
            </div>
          </form>
          	
 