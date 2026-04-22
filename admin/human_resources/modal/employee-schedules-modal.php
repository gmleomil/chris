<!-- Add  -->
<div class="modal fade" id="add-employeeSchedules-modal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="staticBackdropLabel">Add Schedule</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">

                <form action="./form-process.php" method="POST">

                    <div style="padding:10px;border:solid 1px rgb(210,210,210);">
                        <table class="add-schedule-modal-tbl">
                            <tbody>
                                <tr>
                                    <td>Monday</td>
                                    <td>:</td>
                                    <td class="day-val">Mon</td>
                                    <td>Tuesday</td>
                                    <td>:</td>
                                    <td class="day-val">Tue</td>
                                </tr>
                                <tr>
                                    <td>Wednesday</td>
                                    <td>:</td>
                                    <td class="day-val">Wed</td>
                                    <td>Thursday</td>
                                    <td>:</td>
                                    <td class="day-val">Thu</td>
                                </tr>
                                <tr>
                                    <td>Friday</td>
                                    <td>:</td>
                                    <td class="day-val">Fri</td>
                                    <td>Saturday</td>
                                    <td>:</td>
                                    <td class="day-val">Sat</td>
                                </tr>
                                <tr>
                                    <td>Sunday</td>
                                    <td>:</td>
                                    <td class="day-val">Sun</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <h4 class="text-center pt-4" id="employee-name-label"></h4>

                    <div class="row mt-3">
                        <div class="col-12 mb-2">
                            <div class="form-group">
                                <label for="">Employee Id</label>
                                <input id="employee-id-input" name="employee-id" type="number" class="form-control" required readonly style="background-color:white;cursor:no-drop;">
                            </div>
                        </div>

                        <div class="col-12 mb-2">
                            <div class="form-group">
                                <label for="">Bio Number</label>
                                <input id="bioNum-input" name="bio-number" type="number" class="form-control" required>
                            </div>
                        </div>

                        <div class="col-12 mb-2">
                            <div class="form-group">
                                <label for="">Schedule</label>
                                <input type="text" name="schedules" class="form-control" placeholder="Mon,Tue,Wed,Thu,Fri,Sat,Sun" onkeypress="return /[0-9a-zA-Z,]/i.test(event.key)" required>
                                <p class="text-danger"><small>Don't forget to use comma(,) as separator.</small></p>
                            </div>
                        </div>
                    </div>
                
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger rounded-0" style="width:100px" data-bs-dismiss="modal"> Close</button>
                <button type="submit" name="add-employee-schedule" class="btn btn-primary rounded-0" style="width:100px"> Add</button>
                </form>
            </div>
        </div>
    </div>
</div>


<!-- Update -->
<div class="modal fade" id="update-employeeSchedules-modal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="staticBackdropLabel">Update Schedule</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">

                <form action="./form-process.php" method="POST" enctype="multipart/form-data">

                    <div style="padding:10px;border:solid 1px rgb(210,210,210);">
                        <table class="add-schedule-modal-tbl">
                            <tbody>
                                <tr>
                                    <td>Monday</td>
                                    <td>:</td>
                                    <td class="day-val">Mon</td>
                                    <td>Tuesday</td>
                                    <td>:</td>
                                    <td class="day-val">Tue</td>
                                </tr>
                                <tr>
                                    <td>Wednesday</td>
                                    <td>:</td>
                                    <td class="day-val">Wed</td>
                                    <td>Thursday</td>
                                    <td>:</td>
                                    <td class="day-val">Thu</td>
                                </tr>
                                <tr>
                                    <td>Friday</td>
                                    <td>:</td>
                                    <td class="day-val">Fri</td>
                                    <td>Saturday</td>
                                    <td>:</td>
                                    <td class="day-val">Sat</td>
                                </tr>
                                <tr>
                                    <td>Sunday</td>
                                    <td>:</td>
                                    <td class="day-val">Sun</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <h4 class="text-center pt-4" id="employee-name-label-update"></h4>

                    <div class="row mt-3">
                        <div class="col-12 mb-2 d-none">
                            <div class="form-group">
                                <label for="">Schedule Id</label>
                                <input id="schedule-id-input-update" name="id" type="number" class="form-control" required>
                            </div>
                        </div>

                        <div class="col-12 mb-2">
                            <div class="form-group">
                                <label for="">Employee Id</label>
                                <input id="employee-id-input-update" name="employee-id" type="number" class="form-control" required readonly style="background-color:white;cursor:no-drop;">
                            </div>
                        </div>

                        <div class="col-12 mb-2">
                            <div class="form-group">
                                <label for="">Bio Number</label>
                                <input id="bioNum-input-update" name="bio-number" type="number" class="form-control" required>
                            </div>
                        </div>

                        <div class="col-12 mb-2">
                            <div class="form-group">
                                <label for="">Schedule</label>
                                <input id="schedules-input-update" type="text" name="schedules" class="form-control" placeholder="Mon,Tue,Wed,Thu,Fri,Sat,Sun" required>
                                <p class="text-danger"><small>Don't forget to use comma(,) as separator.</small></p>
                            </div>
                        </div>
                    </div>
                
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger rounded-0" style="width:100px" data-bs-dismiss="modal"> Close</button>
                <button type="submit" name="update-employee-schedule" class="btn btn-primary rounded-0" style="width:100px"> Update</button>
                </form>
            </div>
        </div>
    </div>
</div>