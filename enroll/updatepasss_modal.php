<!-- Add -->

         <?php 
          include 'includes/session.php';
          $jid = $_GET['id'];

          $periodsql = "SELECT period_id FROM tbl_period  WHERE period_status = 'Active'";
          $periodquery = $conn->query($periodsql);
          $periodrow = $periodquery->fetch_assoc();
          $catid = $periodrow['period_id'];

          $sql = "SELECT s.s_id_no, s.s_fn, s.s_ln, s.s_scholarship, s.stud_pass FROM tbl_student s, tbl_enrollment e WHERE s.s_id_no = e.estudent_id AND e.eperiod_id = '$catid' AND s.s_id_no = '$jid';";
          $query = $conn->query($sql);
          $row = $query->fetch_assoc();

              ?>
          	<div class="modal-header">
               <h4 class="modal-title"><b>Update Student</b></h4>
             </div>
              <form class="form-horizontal" method="POST" action="updatepass.php?id=<?php echo $jid;?>">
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
                    <label for="password" class="col-sm-3 control-label">New Password</label>

                    <div class="col-sm-6">
                      <input type="password" class="form-control" id="password1" name="password1" required>
                      <input type="checkbox" onclick="myFunction()">      Show Password
                    </div>
                </div>
                <div class="form-group">
                    <label for="confirm" class="col-sm-3 control-label">Confirmation Code</label>

                    <div class="col-sm-6">
                      <input type="password" class="form-control" id="confirm" name="confirm" required>
                    </div>
                </div>
            </div>
          	<div class="modal-footer">
            	<button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
            	<button type="submit" class="btn btn-primary btn-flat" name="save" id="save"><i class="fa fa-save"></i> Confirm</button>
            </div>
          </form>      	
 <script>
function myFunction() {
  var x = document.getElementById("password1");
  if (x.type === "password") {
    x.type = "text";
  } else {
    x.type = "password";
  }
}
</script>