<!-- Add -->

         <?php 
          include 'includes/session.php';
          $jid = $_GET['id'];



          $sql = "SELECT emp_id,emp_code,emp_first_name,emp_last_name, evaluation_link, email FROM tbl_employee WHERE emp_id = '$jid' ";
          $query = $conn->query($sql);
          $row = $query->fetch_assoc();

              ?>
          	<div class="modal-header">
               <h4 class="modal-title"><b>Update Teacher</b></h4>
             </div>
              <form class="form-horizontal" method="POST" action="updateteacher.php?id=<?php echo $jid;?>">
                <div class="form-group">
                    <label for="idnumber" class="col-sm-3 control-label">ID Number</label>

                    <div class="col-sm-6">
                      <input type="text" class="form-control" id="idnumber" name="idnumber" value="<?php echo $row['emp_id'];?>" disabled>
                    </div>
                </div>

                <div class="form-group">
                    <label for="code" class="col-sm-3 control-label">Name of Teacher</label>

                    <div class="col-sm-6">
                      <input type="text" class="form-control" id="code" name="code" value="<?php echo $row['emp_first_name'].' '.$row['emp_last_name'];?>" disabled>
                    </div>
                </div>
               <div class="form-group">
                    <label for="code" class="col-sm-3 control-label">Evaluation Link</label>

                    <div class="col-sm-6">
                      <input type="text" class="form-control" id="eval_link" name="eval_link" value="<?php echo $row['evaluation_link'];?>" >
                    </div>
                </div>
                <div class="form-group">
                    <label for="email" class="col-sm-3 control-label">Email</label>

                    <div class="col-sm-6">
                      <input type="email" class="form-control" id="email" name="email" value="<?php echo $row['email'];?>" >
                    </div>
                </div>
                  
            </div>
          	<div class="modal-footer">
            	<button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
            	<button type="submit" class="btn btn-primary btn-flat" name="save" id="save"><i class="fa fa-save"></i> Confirm</button>
            </div>
          </form>
          	
 