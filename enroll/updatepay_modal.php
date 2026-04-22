<!-- Add -->

         <?php 
          include 'includes/session.php';
          $jid = $_GET['id'];


          $sql = "SELECT * FROM tickets WHERE msuid = '$jid';";
          $query = $conn->query($sql);
          $row = $query->fetch_assoc();

              ?>
          	<div class="modal-header">
               <h4 class="modal-title"><b>Update Payment</b></h4>
             </div>
              <form class="form-horizontal" method="POST" action="updatepay.php?id=<?php echo $jid;?>">
                <div class="form-group">
                    <label for="idnumber" class="col-sm-3 control-label">Ticket ID</label>

                    <div class="col-sm-6">
                      <input type="text" class="form-control" id="idnumber" name="idnumber" value="<?php echo $row['msuid'];?>" disabled>
                    </div>
                </div>

                <div class="form-group">
                    <label for="code" class="col-sm-3 control-label">Name of Ticket Holder</label>

                    <div class="col-sm-6">
                      <input type="text" class="form-control" id="code" name="code" value="<?php echo $row['first_name'].' '.$row['last_name'];?>" disabled>
                    </div>
                </div>
                  <div class="form-group">
                    <label for="promi" class="col-sm-3 control-label">Pay Status</label>
                    <div class="col-sm-6">
                      <select class="form-control" name="payment" id="payment" required>
                        <option value="1" <?php echo $row['paid'] == '1' ? 'selected': '' ?>>Paid</option>
                        <option value="0" <?php echo $row['paid'] == '0' ? 'selected': '' ?>>Not Paid</option>   
                      </select>
                    </div>
                  </div>

            </div>
          	<div class="modal-footer">
            	<button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
            	<button type="submit" class="btn btn-primary btn-flat" name="save" id="save"><i class="fa fa-save"></i> Confirm</button>
            </div>
          </form>
          	
 