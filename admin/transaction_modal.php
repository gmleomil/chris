<!-- Add -->
<div class="modal fade" id="addnew">
    <div class="modal-dialog">
        <div class="modal-content">
          	<div class="modal-header">
              <?php 
              $codeid = $_GET['id'];
              $pid = $_GET['pid'];
              ?>
            	<button type="button" class="close" data-dismiss="modal" aria-label="Close">
              		<span aria-hidden="true">&times;</span></button>
            	<h4 class="modal-title"><b>Add/Import File</b></h4>
          	</div>
          	<div class="modal-body">
            	<form class="form-horizontal" method="POST" action="import.php" enctype="multipart/form-data">
                 <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="code" name="code" value="<?php echo $codeid;?>"autofocus>
                    </div>
                  </div>
                  <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="periodid" name="periodid" value="<?php echo $pid;?>"autofocus>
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
            	<button type="submit" class="btn btn-primary btn-flat" name="import" id="import"><i class="fa fa-save"></i> Import</button>
            	</form>
          	</div>
        </div>
    </div>
</div>
<!-- Add Form -->
<div class="modal fade" id="addfile">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span></button>
              <h4 class="modal-title"><b>Add/Import File</b></h4>
            </div>
            <div class="modal-body">
              <form class="form-horizontal" method="POST" action="import.php" enctype="multipart/form-data">
                 <div class="form-group">
                   <label for="idnumber" class="col-sm-3 control-label">File Name</label>
                    <div class="col-sm-9">
                      <input type="text" class="form-control" id="filename" name="filename" autofocus>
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
              <button type="submit" class="btn btn-primary btn-flat" name="import" id="import"><i class="fa fa-save"></i> Import</button>
              </form>
            </div>
        </div>
    </div>
</div>
<!-- Update Grades -->
<div class="modal fade" id="updategrades">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
              <?php 
              $codeid = $_GET['category'];
              
              ?>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span></button>
              <h4 class="modal-title"><b>Add/Import File</b></h4>
            </div>
            <div class="modal-body">
              <form class="form-horizontal" method="POST" action="importup.php" enctype="multipart/form-data">
                 <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="code" name="code" value="<?php echo $codeid;?>"autofocus>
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
              <button type="submit" class="btn btn-primary btn-flat" name="import" id="import"><i class="fa fa-save"></i> Import</button>
              </form>
            </div>
        </div>
    </div>
</div>
<!-- Update Table -->
<div class="modal fade" id="updatetable">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
              <?php 
              $codeid = $_GET['category'];
              
              ?>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span></button>
              <h4 class="modal-title"><b>Add/Import File Update Table</b></h4>
            </div>
            <div class="modal-body">
              <form class="form-horizontal" method="POST" action="importsss.php" enctype="multipart/form-data">
                 <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="code" name="code" value="<?php echo $codeid;?>"autofocus>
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
              <button type="submit" class="btn btn-primary btn-flat" name="import" id="import"><i class="fa fa-save"></i> Import</button>
              </form>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="changestatus">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span></button>
              <h4 class="modal-title"><b>Change Upload Status</b></h4>
            </div>
            <div class="modal-body">
              <?php
               $sqlu = "SELECT * FROM tbl_upload_grades_status WHERE upload_id = 1";
              $queryu = $conn->query($sqlu);
              $row = $queryu->fetch_assoc();

              $sqlus = "SELECT * FROM tbl_upload_grades_status WHERE upload_id = 2";
              $queryus = $conn->query($sqlus);
              $rows = $queryus->fetch_assoc();
              ?>
              <form class="form-horizontal" method="POST" action="changestatus.php" enctype="multipart/form-data">
                    <div class="form-group">
                    <label for="uploadstatus" class="col-sm-3 control-label">Upload Status</label>
                    <div class="col-sm-6">
                      <select class="form-control" name="status" id="status" required>
                        <option value="0" <?php echo $row['upload_status'] == '0' ? 'selected': '' ?>>Close</option>
                        <option value="1" <?php echo $row['upload_status'] == '1' ? 'selected': '' ?>>Open</option>  
                      </select>
                    </div>
                  </div>
                  <div class="form-group">
                    <label for="uploadstatus" class="col-sm-3 control-label">4th Year Upload Status</label>
                    <div class="col-sm-6">
                      <select class="form-control" name="fourthstatus" id="fourthstatus" required>
                        <option value="0" <?php echo $rows['upload_status'] == '0' ? 'selected': '' ?>>Close</option>
                        <option value="1" <?php echo $rows['upload_status'] == '1' ? 'selected': '' ?>>Open</option>  
                      </select>
                    </div>
                  </div>
                  
              
               
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
              <button type="submit" class="btn btn-primary btn-flat" name="save" id="save"><i class="fa fa-save"></i> Save</button>
              </form>
            </div>
        </div>
    </div>
</div>

<!-- RESET -->
<div class="modal fade" id="resetgrade">
    <div class="modal-dialog ">
        <div class="modal-content">
            <div class="modal-header ">
              <?php 
              $codeid = $_GET['id'];
              $pid = $_GET['pid'];
              ?>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span></button>
              <h4 class="modal-title"><b>Reset Grade</b></h4>
            </div>
            <div class="modal-body">
              <form class="form-horizontal" method="POST" action="reset.php" enctype="multipart/form-data">
                 <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="code" name="code" value="<?php echo $codeid;?>"autofocus>
                    </div>
                  </div>
                  <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="periodid" name="periodid" value="<?php echo $pid;?>"autofocus>
                    </div>
                  </div>
                    <div class="form-group">
                    <label for="period" class="col-sm-3 control-label">Examination Period</label>
                    <div class="col-sm-9">
                      <select class="form-control" name="period" id="period" required>
                        <?php 
                        
                        require_once 'includes/conn.php';
                        include 'includes/session.php';
                        $squery = "SELECT * FROM tbl_period_div;";
                        $sresult = $conn->query($squery); 
                        while ($data = $sresult->fetch_assoc()) {
                        ?>
                            <option value="<?php echo $data['id'];?>"> <?php echo $data['period_division'];?> </option> 
                            <?php } ?>
                        </select>
                    </div>
                  </div>
               
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
              <button type="submit" class="btn btn-danger btn-sm btn-flat" name="reset" id="reset"><i class="fa fa-undo"></i> Reset Grade</button>
              </form>
            </div>
        </div>
    </div>
</div>

<!-- EXPORT -->
<div class="modal fade" id="exportgrade">
    <div class="modal-dialog ">
        <div class="modal-content">
            <div class="modal-header ">
              <?php 
              $codeid = $_GET['category'];
              ?>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span></button>
              <h4 class="modal-title"><b>Export Grade</b></h4>
            </div>
            <div class="modal-body">
              <form class="form-horizontal" method="POST" action="export.php" enctype="multipart/form-data">
                 <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="code" name="code" value="<?php echo $codeid;?>"autofocus>
                    </div>
                  </div>
                 
                <div class="form-group">
                    

                    <div class="col-sm-9">
                     <h4>Are you sure  you want to export?</h4>
                    </div>
                </div>
               
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
              <button type="submit" class="btn btn-primary btn-sm btn-flat" name="export" id="export"><i class="fa fa-undo"></i> Export Grade</button>
              </form>
            </div>
        </div>
    </div>
</div>

<!-- PRINT -->
<div class="modal fade" id="printgrade">
    <div class="modal-dialog ">
        <div class="modal-content">
            <div class="modal-header ">
              <?php 
              $codeid = $_GET['category'];
              ?>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span></button>
              <h4 class="modal-title"><b>Print Grade</b></h4>
            </div>
            <div class="modal-body">
              <form class="form-horizontal" method="POST" action="grade-report-print.php" enctype="multipart/form-data">
                 <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="code" name="code" value="<?php echo $codeid;?>"autofocus>
                    </div>
                  </div>
                  <div class="form-group">
                    <label for="period" class="col-sm-3 control-label">Examination Period</label>
                    <div class="col-sm-9">
                      <select class="form-control" name="period" id="period" required>
                        <?php 
                        
                        require_once 'includes/conn.php';
                        include 'includes/session.php';
                        $squery = "SELECT * FROM tbl_period_div;";
                        $sresult = $conn->query($squery); 
                        while ($data = $sresult->fetch_assoc()) {
                        ?>
                            <option value="<?php echo $data['id'];?>"> <?php echo $data['period_division'];?> </option> 
                            <?php } ?>
                        </select>
                    </div>
                  </div>
               
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
              <button type="submit" class="btn btn-primary btn-sm btn-flat" name="print" id="print"><i class="fa fa-print"></i> Print Grade</button>
              </form>
            </div>
        </div>
    </div>
</div>

<!-- Export Masterlist -->
<div class="modal fade" id="exportmasterlist">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
              <?php 
              $codeid = $_GET['id'];
              $pid = $_GET['pid'];
              ?>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span></button>
              <h4 class="modal-title"><b>Export Masterlist</b></h4>
            </div>
            <div class="modal-body">
              <form class="form-horizontal" method="POST" action="export_grade.php" enctype="multipart/form-data">
                 <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="code" name="code" value="<?php echo $codeid;?>"autofocus>
                    </div>
                  </div>
                  <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="periodid" name="periodid" value="<?php echo $pid;?>"autofocus>
                    </div>
                  </div>
                    <div class="form-group">
                    <label for="period" class="col-sm-3 control-label">Export Grades?</label>
                    
                  </div>
               
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
              <button type="submit" class="btn btn-primary btn-flat" name="export" id="export"><i class="fa fa-download"></i> Export</button>
              </form>
            </div>
        </div>
    </div>
</div>
<!-- Update ClassSchedule -->
<div class="modal fade" id="updatesched">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
              <?php 
              $codeid = $_GET['category'];
              
              ?>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span></button>
              <h4 class="modal-title"><b>Add/Import File Update Schedule</b></h4>
            </div>
            <div class="modal-body">
              <form class="form-horizontal" method="POST" action="importsched.php" enctype="multipart/form-data">
                 <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="code" name="code" value="<?php echo $codeid;?>"autofocus>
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
              <button type="submit" class="btn btn-primary btn-flat" name="import" id="import"><i class="fa fa-save"></i> Import</button>
              </form>
            </div>
        </div>
    </div>
</div>
<!-- Update Year Level -->
<div class="modal fade" id="updateyrlevel">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
              <?php 
              $codeid = $_GET['category'];
              
              ?>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span></button>
              <h4 class="modal-title"><b>Add/Import File Update Year Level</b></h4>
            </div>
            <div class="modal-body">
              <form class="form-horizontal" method="POST" action="importyearlevel.php" enctype="multipart/form-data">
                 <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="code" name="code" value="<?php echo $codeid;?>"autofocus>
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
              <button type="submit" class="btn btn-primary btn-flat" name="import" id="import"><i class="fa fa-save"></i> Import</button>
              </form>
            </div>
        </div>
    </div>
</div>

  <!-- PRINT MONITORING -->
<div class="modal fade" id="printmonitoring">
    <div class="modal-dialog ">
        <div class="modal-content">
            <div class="modal-header ">
              <?php 
              $codeid = $_GET['id'];
              ?>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span></button>
              <h4 class="modal-title"><b>Exam Monitoring</b></h4>
            </div>
            <div class="modal-body">
              <form class="form-horizontal" method="POST" action="studentexam.php?id=<?php echo $codeid;?>" enctype="multipart/form-data">
                 <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="code" name="code" value="<?php echo $codeid;?>"autofocus>
                    </div>
                  </div>
                  <div class="form-group">
                    <label for="period" class="col-sm-3 control-label">Examination Period</label>
                    <div class="col-sm-9">
                      <select class="form-control" name="period" id="period" required>
                        <?php 
                        
                        require_once 'includes/conn.php';
                        include 'includes/session.php';
                        $squery = "SELECT * FROM tbl_period_div;";
                        $sresult = $conn->query($squery); 
                        while ($data = $sresult->fetch_assoc()) {
                        ?>
                            <option value="<?php echo $data['id'];?>"> <?php echo $data['period_division'];?> </option> 
                            <?php } ?>
                        </select>
                    </div>
                  </div>
               
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
              <button type="submit" class="btn btn-primary btn-sm btn-flat" name="print" id="print"><i class="fa fa-print"></i> See Students</button>
              </form>
            </div>
        </div>
    </div>
</div>

  <!-- PRINT MONITORING -->
<div class="modal fade" id="printpermit">
    <div class="modal-dialog ">
        <div class="modal-content">
            <div class="modal-header ">
              <?php 
              $codeid = $_GET['id'];
              $pid = $_GET['pid'];

              ?>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span></button>
              <h4 class="modal-title"><b>Permit Monitoring</b></h4>
            </div>
            <div class="modal-body">
              <form class="form-horizontal" method="POST" action="permitstudent.php?id=<?php echo $codeid;?>" enctype="multipart/form-data">
                 <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="code" name="code" value="<?php echo $codeid;?>"autofocus>
                    </div>
                  </div>
                  <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="pid" name="pid" value="<?php echo $pid;?>"autofocus>
                    </div>
                  </div>
                  <div class="form-group">
                    <label for="period" class="col-sm-3 control-label">Examination Period</label>
                    <div class="col-sm-9">
                      <select class="form-control" name="period" id="period" required>
                        <?php 
                        
                        require_once 'includes/conn.php';
                        include 'includes/session.php';
                        $squery = "SELECT * FROM tbl_period_div;";
                        $sresult = $conn->query($squery); 
                        while ($data = $sresult->fetch_assoc()) {
                        ?>
                            <option value="<?php echo $data['id'];?>"> <?php echo $data['period_division'];?> </option> 
                            <?php } ?>
                        </select>
                    </div>
                  </div>
               
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
              <button type="submit" class="btn btn-primary btn-sm btn-flat" name="print" id="print"><i class="fa fa-print"></i> See Students</button>
              </form>
            </div>
        </div>
    </div>
</div>

<!-- Export Revision -->
<div class="modal fade" id="exportmasterlistrevision">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
              <?php 
              $codeid = $_GET['id'];
              $pid = $_GET['pid'];
              ?>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span></button>
              <h4 class="modal-title"><b>Export Masterlist</b></h4>
            </div>
            <div class="modal-body">
              <form class="form-horizontal" method="POST" action="exportrevision.php" enctype="multipart/form-data">
                 <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="code" name="code" value="<?php echo $codeid;?>"autofocus>
                    </div>
                  </div>
                  <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="periodid" name="periodid" value="<?php echo $pid;?>"autofocus>
                    </div>
                  </div>
                    <div class="form-group">
                    <label for="period" class="col-sm-3 control-label">Export Grades?</label>
                    
                  </div>
               
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
              <button type="submit" class="btn btn-primary btn-flat" name="export" id="export"><i class="fa fa-download"></i> Export</button>
              </form>
            </div>
        </div>
    </div>
</div>
<!-- Add -->
<div class="modal fade" id="addnewrevision">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
              <?php 
              $codeid = $_GET['id'];
              $pid = $_GET['pid'];
              ?>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span></button>
              <h4 class="modal-title"><b>Import Revised File</b></h4>
            </div>
            <div class="modal-body">
              <form class="form-horizontal" method="POST" action="importrevision.php" enctype="multipart/form-data">
                 <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="code" name="code" value="<?php echo $codeid;?>"autofocus>
                    </div>
                  </div>
                  <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="periodid" name="periodid" value="<?php echo $pid;?>"autofocus>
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
              <button type="submit" class="btn btn-primary btn-flat" name="import" id="import"><i class="fa fa-save"></i> Import</button>
              </form>
            </div>
        </div>
    </div>
</div>

<!-- EXPORT REVISE -->
<div class="modal fade" id="exportgraderevise">
    <div class="modal-dialog ">
        <div class="modal-content">
            <div class="modal-header ">
              <?php 
              $codeid = $_GET['category'];
              ?>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span></button>
              <h4 class="modal-title"><b>Export Grade</b></h4>
            </div>
            <div class="modal-body">
              <form class="form-horizontal" method="POST" action="exportrevise.php" enctype="multipart/form-data">
                 <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="code" name="code" value="<?php echo $codeid;?>"autofocus>
                    </div>
                  </div>
                 
                <div class="form-group">
                    

                    <div class="col-sm-9">
                     <h4>Are you sure  you want to export Revised Grades?</h4>
                    </div>
                </div>
               
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
              <button type="submit" class="btn btn-primary btn-sm btn-flat" name="export" id="export"><i class="fa fa-undo"></i> Export revise Grade</button>
              </form>
            </div>
        </div>
    </div>
</div>

<!-- Update Student Schedule -->
<div class="modal fade" id="updatestudsched">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
              <?php 
              $codeid = $_GET['category'];
              
              ?>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span></button>
              <h4 class="modal-title"><b>Add/Import File Update Student Schedule</b></h4>
            </div>
            <div class="modal-body">
              <form class="form-horizontal" method="POST" action="importupschedstudent.php" enctype="multipart/form-data">
                 <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="code" name="code" value="<?php echo $codeid;?>"autofocus>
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
              <button type="submit" class="btn btn-primary btn-flat" name="import" id="import"><i class="fa fa-save"></i> Import</button>
              </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addcashiering">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
              <?php 
              $codeid = $_GET['category'];
              
              ?>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span></button>
              <h4 class="modal-title"><b>Add Data Cashiering</b></h4>
            </div>
            <div class="modal-body">
              <form class="form-horizontal" method="POST" action="importaddcashier.php" enctype="multipart/form-data">
                 <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="code" name="code" value="<?php echo $codeid;?>"autofocus>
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
              <button type="submit" class="btn btn-primary btn-flat" name="import" id="import"><i class="fa fa-save"></i> Import</button>
              </form>
            </div>
        </div>
    </div>
</div>

<!-- Add Material -->
<div class="modal fade" id="addactivity">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title"><b>Add Material</b></h4>
      </div>

      <div class="modal-body">
        <form class="form-horizontal" method="POST" action="addmaterial.php" enctype="multipart/form-data">
          
          <!-- Material Name -->
          <div class="form-group">
            <label class="col-sm-3 control-label">Material Name</label>
            <div class="col-sm-9">
              <input type="text" class="form-control" id="actname" name="actname" required>
            </div>
          </div>

          <!-- Hidden Fields -->
          <input type="hidden" name="code" value="<?php echo htmlspecialchars($class_id); ?>">
          <input type="hidden" name="periodid" value="<?php echo htmlspecialchars($p_id); ?>">

          <!-- File Upload -->
          <div class="form-group">
            <label class="col-sm-3 control-label">Upload File</label>
            <div class="col-sm-9">
              <input type="file" class="form-control" id="materialfile" name="materialfile" accept=".pdf,.doc,.docx,.ppt,.pptx,.zip,.rar,.jpg,.png,.mp4">
              <small class="text-muted">Allowed formats: PDF, DOC, PPT, ZIP, JPG, MP4 (Max 20MB)</small>
            </div>
          </div>
        
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal">
          <i class="fa fa-close"></i> Close
        </button>
        <button type="submit" class="btn btn-primary btn-flat" name="add" id="add">
          <i class="fa fa-save"></i> Add Activity
        </button>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- Add Announcement Modal -->
<div class="modal fade" id="addannouncement">
  <div class="modal-dialog">
    <div class="modal-content">
      
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" style="color:white;">&times;</button>
        <h4 class="modal-title"><b>Add Announcement</b></h4>
      </div>

     
      <form class="form-horizontal" method="POST" action="addannouncement.php" enctype="multipart/form-data">
        <div class="modal-body">

          <!-- Announcement Title -->
          <div class="form-group">
            <label class="col-sm-3 control-label">Title</label>
            <div class="col-sm-9">
              <input type="text" class="form-control" id="title" name="title" placeholder="Enter announcement title" required>
            </div>
          </div>

          <!-- Hidden Fields -->
          <input type="hidden" name="code" value="<?php echo htmlspecialchars($class_id); ?>">
          <input type="hidden" name="periodid" value="<?php echo htmlspecialchars($pid); ?>">

          <!-- Announcement Details -->
          <div class="form-group">
            <label class="col-sm-3 control-label">Details</label>
            <div class="col-sm-9">
              <textarea class="form-control" id="details" name="details" rows="4" placeholder="Enter announcement details..." required></textarea>
            </div>
          </div>

        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal">
            <i class="fa fa-close"></i> Close
          </button>
          <button type="submit" class="btn btn-primary btn-flat" name="add" id="add">
            <i class="fa fa-save"></i> Add Announcement
          </button>
        </div>
      </form>
     

    </div>
  </div>
</div>


<!-- Add Google Chat Links -->
<div class="modal fade" id="addgoogle">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span></button>
              <h4 class="modal-title"><b>Add Google Chats Link</b></h4>
            </div>
            <div class="modal-body">
              <form class="form-horizontal" method="POST" action="addlink.php" enctype="multipart/form-data">
                  <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="code" name="code" value="<?php echo $class_id;?>"autofocus>
                    </div>
                  </div>
                 <div class="form-group">
                    <div class="col-sm-9">
                      <input type="hidden" class="form-control" id="periodid" name="periodid" value="<?php echo $pid;?>"autofocus>
                    </div>
                  </div>
                <div class="form-group">
                   <label for="idnumber" class="col-sm-3 control-label">Google Chat Link</label>
                    <div class="col-sm-9">
                      <input type="text" class="form-control" id="link" name="link" autofocus>
                    </div>
                  </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
              <button type="submit" class="btn btn-primary btn-flat" name="add" id="add"><i class="fa fa-save"></i> Add Google Chat Link</button>
              </form>
            </div>
        </div>
    </div>
</div>


