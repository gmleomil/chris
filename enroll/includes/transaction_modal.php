<!-- Add -->
<div class="modal fade" id="addnew">
    <div class="modal-dialog">
        <div class="modal-content">
          	<div class="modal-header">
              <?php 
              $codeid = $_GET['id'];
              ?>
            	<button type="button" class="close" data-dismiss="modal" aria-label="Close">
              		<span aria-hidden="true">&times;</span></button>
            	<h4 class="modal-title"><b>Add/Import File</b></h4>
          	</div>
          	<div class="modal-body">
            	<form class="form-horizontal" method="POST" action="import.php">
                 <div class="form-group">
                    <label for="code" class="col-sm-3 control-label">Code</label>

                    <div class="col-sm-9">
                      <input type="text" class="form-control" id="code" name="code" value="<?php echo $codeid;?>" required disabled>
                    </div>
                </div>
          		  <div class="form-group">
                  	<label for="idnumber" class="col-sm-3 control-label">CSV File</label>

                  	<div class="col-sm-9">
                    <div class="control-label">
                   
                  </div>
                    <div class="controls">
                    <input type="file" name="file" id="file" class="input-large" required>
                    </div>
                  	</div>
                </div>
               
          	</div>
          	<div class="modal-footer">
            	<button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
            	<button type="submit" class="btn btn-primary btn-flat" name="import"><i class="fa fa-save"></i> Import</button>
            	</form>
          	</div>
        </div>
    </div>
</div>
