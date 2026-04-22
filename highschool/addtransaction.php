<!-- Add -->

<div class="modal fade" id="addtransaction">
    <div class="modal-dialog">
        <div class="modal-content">
          	<div class="modal-header">
            	<button type="button" class="close" data-dismiss="modal" aria-label="Close">
              		<span aria-hidden="true">&times;</span></button>
            	<h4 class="modal-title"><b>Enter Transaction</b></h4>
          	</div>
          	<div class="modal-body">
            	<form class="form-horizontal" method="POST" action="add-transaction.php">
          		  <div class="form-group">
                  	<label class="col-sm-3 control-label">Transaction</label>

                  	<div class="col-sm-9">
                    	<select class="form-control" name="transaction" id="transaction" required>
                        <option value="Cashier"> Cashier </option>
                        <option value="Registrar"> Registrar </option>
                        <option value="Department Head"> Department Head </option>
                        <option value="Enrollment"> Enrollment </option>
                        </select>
                  	</div>
                </div>
                <div class="form-group">
                    <label for="datetransaction" class="col-sm-3 control-label">Date of Transaction</label>

                    <div class="col-sm-9">
                      <input type="date" class="form-control" id="datetransaction" name="datetransaction" required>
                    </div>

                </div>
                
                <div class="form-group">
                    <label class="col-sm-3 control-label">Schedule</label>

                    <div class="col-sm-9">
                      <select class="form-control" name="schedule" id="schedule" required>
                        <option value="Morning"> Morning </option>
                        <option value="Afternoon"> Afternoon </option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="name" class="col-sm-3 control-label">Name for SHS and Walk-in students only:</label>

                    <div class="col-sm-9">
                      <input type="text" class="form-control" id="name" name="name">
                    </div>
                    
                </div>
                
          	</div>
          	<div class="modal-footer">
            	<button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
            	<button type="submit" class="btn btn-primary btn-flat" name="check"><i class="fa fa-save"></i> Save</button>
            	</form>
          	</div>
        </div>
    </div>
</div>