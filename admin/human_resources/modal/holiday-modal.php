<!-- Add  -->
<div class="modal fade" id="add-holiday-modal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="staticBackdropLabel">Add Holiday</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">

                <form action="./form-process.php" method="POST" enctype="multipart/form-data">

                    <div class="row">
                        <div class="col-12 mb-3">
                            <div class="form-group">
                                <label for="">Date</label>
                                <input class="form-control" type="date" name="date" required>
                            </div>
                        </div>

                        <div class="col-12 mb-3">
                            <div class="form-group">
                                <label for="">Holiday</label>
                                <input class="form-control" type="text" name="holiday" onkeypress="return /[0-9a-zA-Z ]/i.test(event.key)" required>
                            </div>
                        </div>
                    </div>
                
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger rounded-0" style="width:100px" data-bs-dismiss="modal"> Close</button>
                <button type="submit" name="add-holiday" class="btn btn-primary rounded-0" style="width:100px"> Add</button>
                </form>
            </div>
        </div>
    </div>
</div>


<!-- Update -->
<div class="modal fade" id="update-holiday-modal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="staticBackdropLabel">Update Holiday</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">

                <form action="./form-process.php" method="POST">

                    <div class="row">
                        <div class="col-12 mb-3 d-none">
                            <div class="form-group">
                                <label for="">Id</label>
                                <input id="update-holiday-id-input" class="form-control" type="number" name="id" required>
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
                                <label for="">Holiday</label>
                                <input id="update-holiday-input" class="form-control" type="text" name="holiday" onkeypress="return /[0-9a-zA-Z]/i.test(event.key)" required>
                            </div>
                        </div>
                    </div>
                
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger rounded-0" style="width:100px" data-bs-dismiss="modal"> Close</button>
                <button type="submit" name="update-holiday" class="btn btn-primary rounded-0" style="width:100px"> Update</button>
                </form>
            </div>
        </div>
    </div>
</div>