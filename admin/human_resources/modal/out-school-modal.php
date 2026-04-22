<!-- Add  -->
<div class="modal fade" id="addRecord-outSchoolDuty-modal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="staticBackdropLabel">Add Record</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">

                <form action="./form-process.php" method="POST">

                    <div class="row">
                        <div class="col-12 mb-3">
                            <div class="form-group">
                                <label for="">Bio_No</label>
                                <input class="form-control" type="number" name="bio-number" required>
                            </div>
                        </div>

                        <div class="col-12 mb-3">
                            <div class="form-group">
                                <label for="">Date</label>
                                <input class="form-control" type="date" name="date" required>
                            </div>
                        </div>

                        <div class="col-12 mb-3">
                            <div class="form-group">
                                <label for="">Remarks</label>
                                <input class="form-control" type="text" name="remarks" required>
                            </div>
                        </div>
                    </div>
                
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger rounded-0" style="width:100px" data-bs-dismiss="modal"> Close</button>
                <button type="submit" name="addRecord-outSchoolDuty" class="btn btn-primary rounded-0" style="width:100px"> Add</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Update  -->
<div class="modal fade" id="updateRecord-outSchoolDuty-modal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="staticBackdropLabel">Update Record</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">

                <form action="./form-process.php" method="POST">

                    <div class="row">
                        <div class="col-12 mb-3 d-none">
                            <div class="form-group">
                                <label for="">Id</label>
                                <input id="update-id-input" class="form-control" type="number" name="id" required>
                            </div>
                        </div>

                        <div class="col-12 mb-3">
                            <div class="form-group">
                                <label for="">Bio_No</label>
                                <input id="update-bio-number-input" class="form-control" type="number" name="bio-number" required>
                            </div>
                        </div>

                        <div class="col-12 mb-3">
                            <div class="form-group">
                                <label for="">Date</label>
                                <input id="update-date-input" class="form-control" type="date" name="date" required>
                            </div>
                        </div>

                        <div class="col-12 mb-3">
                            <div class="form-group">
                                <label for="">Remarks</label>
                                <input id="update-remarks-input" class="form-control" type="text" name="remarks" required>
                            </div>
                        </div>
                    </div>
                
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger rounded-0" style="width:100px" data-bs-dismiss="modal"> Close</button>
                <button type="submit" name="updateRecord-outSchoolDuty" class="btn btn-primary rounded-0" style="width:100px"> Update</button>
                </form>
            </div>
        </div>
    </div>
</div>