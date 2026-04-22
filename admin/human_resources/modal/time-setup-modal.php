<!-- Update -->
<div class="modal fade" id="update-time-in-modal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="staticBackdropLabel">Update Time In</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">

                <form action="./form-process.php" method="POST">
                    <div class="row">
                        <div class="col-12 mb-3 d-none">
                            <div class="form-group">
                                <label for="">Id</label>
                                <input id="update-id-input-time-in" class="form-control" type="number" name="id" required>
                            </div>
                        </div>

                        <div class="col-12 mb-3">
                            <div class="form-group">
                                <label for="">Time In</label>
                                <input id="update-time-in-input" class="form-control" type="time" name="time-in" required>
                            </div>
                        </div>
                    </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger rounded-0" style="width:100px" data-bs-dismiss="modal"> Close</button>
                <button type="submit" name="update-time-in" class="btn btn-primary rounded-0" style="width:100px"> Update</button>
                </form>
            </div>
        </div>
    </div>
</div>


<!-- Update -->
<div class="modal fade" id="update-time-out-modal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="staticBackdropLabel">Update Time Out</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">

                <form action="./form-process.php" method="POST">
                    <div class="row">
                        <div class="col-12 mb-3 d-none">
                            <div class="form-group">
                                <label for="">Id</label>
                                <input id="update-id-input-time-out" class="form-control" type="number" name="id" required>
                            </div>
                        </div>

                        <div class="col-12 mb-3">
                            <div class="form-group">
                                <label for="">Time Out</label>
                                <input id="update-time-out-input" class="form-control" type="time" name="time-out" required>
                            </div>
                        </div>
                    </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger rounded-0" style="width:100px" data-bs-dismiss="modal"> Close</button>
                <button type="submit" name="update-time-out" class="btn btn-primary rounded-0" style="width:100px"> Update</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Update -->
<div class="modal fade" id="update-time-watch-incentives-modal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="staticBackdropLabel">Update Time In (Watch Incentives)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">

                <form action="./form-process.php" method="POST">
                    <div class="row">
                        <div class="col-12 mb-3 d-none">
                            <div class="form-group">
                                <label for="">Id</label>
                                <input id="update-id-input-watch-incentives-timeIn" class="form-control" type="number" name="id" required>
                            </div>
                        </div>

                        <div class="col-12 mb-3">
                            <div class="form-group">
                                <label for="">Time In</label>
                                <input id="update-watch-incentives-timeIn-input" class="form-control" type="time" name="time-in" required>
                            </div>
                        </div>
                    </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger rounded-0" style="width:100px" data-bs-dismiss="modal"> Close</button>
                <button type="submit" name="update-time-in-watch-incentives" class="btn btn-primary rounded-0" style="width:100px"> Update</button>
                </form>
            </div>
        </div>
    </div>
</div>