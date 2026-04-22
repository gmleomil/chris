<div class="modal fade" id="import-attendance-modal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="staticBackdropLabel">Import Attendance</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <h6 class="text-danger"><i>Note: Don't forget to add header to your csv file and reformat the date into mm/dd/yyyy h:mm!</i></h6>
                <form action="./form-process.php" method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-12">
                            <div class="form-group">
                                <label for="">Choose CSV File</label>
                                <input id="input-file" type="file" name="file" accept=".csv" required>
                            </div>
                        </div>
                    </div>

                    <div id="processing-label" class="row mt-3 py-3 d-none">
                        <div class="col-12">
                            <h5 class="text-center"><span>Processing...</span></h5>
                        </div>
                    </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger rounded-0" style="width:100px" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i> Close</button>
                <button id="import-time-log" type="submit" name="import-time-log" class="btn btn-primary rounded-0" style="width:100px"><i class="fa-solid fa-upload"></i> Import</button>
                </form>
            </div>
        </div>
    </div>
</div>