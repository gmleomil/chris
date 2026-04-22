<!-- Add  -->
<div class="modal fade" id="add-leave-schedule-modal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="staticBackdropLabel">Add Leave Schedule</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">

                <form action="./form-process.php" method="POST">

                    <div class="row">
                        <div class="col-12 mb-3">
                            <div class="form-group">
                                <label for="">Bio Number</label>
                                <input class="form-control" type="text" name="bio-number">
                            </div>
                        </div>

                        <div class="col-12 mb-3">
                            <div class="form-group">
                                <label for="">Date</label>
                                <input class="form-control" type="date" name="date">
                            </div>
                        </div>

                        <div class="col-12 mb-3">
                            <div class="form-group">
                                <label for="">Reason</label>
                                <input class="form-control" type="text" name="reason">
                            </div>
                        </div>

                        <div class="col-12 mb-3">
                            <div class="form-group">
                                <label for="">Time of Leaving</label>
                                <select name="leaveType" class="form-select">
                                    <option value="Morning">Morning</option>
                                    <option value="Afternoon">Afternoon</option>
                                    <option value="Whole_Day">Whole Day</option>
                                </select>
                            </div>
                        </div>

                    </div>
                
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger rounded-0" style="width:100px" data-bs-dismiss="modal"> Close</button>
                <button type="submit" name="add-leave-schedule" class="btn btn-primary rounded-0" style="width:100px"> Add</button>
                </form>
            </div>
        </div>
    </div>
</div>


<!-- Update  -->
<div class="modal fade" id="update-leave-schedule-modal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="staticBackdropLabel">Update Leave Schedule</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">

                <form action="./form-process.php" method="POST">

                    <div class="row">
                        <div class="col-12 mb-3 d-none">
                            <div class="form-group">
                                <label for="">Id</label>
                                <input id="update-leave-id-input" class="form-control" type="number" name="id" required>
                            </div>
                        </div>

                        <div class="col-12 mb-3">
                            <div class="form-group">
                                <label for="">Bio Number</label>
                                <input id="update-bio-number-input" class="form-control" type="text" name="bio-number" required>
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
                                <label for="">Reason</label>
                                <input id="update-reason-input" class="form-control" type="text" name="reason" required>
                            </div>
                        </div>

                        <div class="col-12 mb-3">
                            <div class="form-group">
                                <label for="">Time of Leaving</label>
                                <select name="leaveType" class="form-select">
                                    <option id="select-update-leaveType-Morning" value="Morning">Morning</option>
                                    <option id="select-update-leaveType-Afternoon" value="Afternoon">Afternoon</option>
                                    <option id="select-update-leaveType-Whole_Day" value="Whole_Day">Whole Day</option>
                                </select>
                            </div>
                        </div>

                    </div>
                
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger rounded-0" style="width:100px" data-bs-dismiss="modal"> Close</button>
                <button type="submit" name="update-leave-schedule" class="btn btn-primary rounded-0" style="width:100px"> Update</button>
                </form>
            </div>
        </div>
    </div>
</div>
