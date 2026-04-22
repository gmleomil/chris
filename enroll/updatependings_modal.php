<!-- Add -->

         <?php 
          include 'includes/session.php';
          $jid = $_GET['id'];
          $sql = "SELECT r.id,r.reference_code AS 'CODE', r.remittance_center AS 'CENTER', r.senders_name AS 'SENDERS', r.mobileNumber AS 'MOBILE', r.purpose AS 'PURPOSE', r.amount AS 'AMOUNT', s.s_fn AS 'FIRSTNAME', s.s_ln AS 'LASTNAME' FROM tbl_remittance r, tbl_student s WHERE r.student_id = s.s_id_no AND r.status = 3 AND r.id = '$jid'";
          $query = $conn->query($sql);
          $row = $query->fetch_assoc();

              ?>
          	<div class="modal-header">
               <h4 class="modal-title"><b>Confirm Pending Update?</b></h4>
             </div>
              <form class="form-horizontal" method="POST" action="updatepending.php?id=<?php echo $jid;?>">


                <div class="form-group">
                    <label for="ornumber" class="col-sm-3 control-label">Student Name</label>

                    <div class="col-sm-6">
                      <input type="text" class="form-control" id="ornumber" name="ornumber" value = "<?php echo $row['FIRSTNAME'].' '.$row['LASTNAME'];?>" disabled>
                    </div>
                </div>
                <div class="form-group">
                    <label for="code" class="col-sm-3 control-label">Reference Code</label>

                    <div class="col-sm-6">
                      <input type="text" class="form-control" id="code" name="code" value="<?php echo $row['CODE'];?>" disabled>
                    </div>
                </div>
            </div>
          	<div class="modal-footer">
            	<button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
            	<button type="submit" class="btn btn-primary btn-flat" name="save" id="save"><i class="fa fa-save"></i> Claimed</button>
            </div>
          </form>
          	
 