<?php
// Make sure $conn exists (it should via session.php / includes)
$positions = [];
$designations = [];

if (isset($conn)) {
  // Active positions
  if ($posQ = $conn->query("SELECT position_id, position_name FROM tbl_positions WHERE is_active = 1 ORDER BY position_name ASC")) {
    while ($r = $posQ->fetch_assoc()) { $positions[] = $r; }
    $posQ->free();
  }

  // Active designations
  if ($dsgQ = $conn->query("SELECT dsg_id, dsg_name, dsg_code FROM tbl_designations WHERE is_active = 1 ORDER BY dsg_name ASC")) {
    while ($r = $dsgQ->fetch_assoc()) { $designations[] = $r; }
    $dsgQ->free();
  }
}
?>

<!-- Add Employee -->
<div class="modal fade" id="addnew">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <!-- ✅ enctype required for file upload -->
      <form class="form-horizontal" method="POST" action="employee_add.php" id="formAddEmployee" enctype="multipart/form-data">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
          <h4 class="modal-title"><b>Employee Entry</b></h4>
        </div>

        <div class="modal-body">

          <!-- ✅ PHOTO (ADD) -->
          <div class="box box-info">
            <div class="box-header with-border">
              <h3 class="box-title"><b>Photo</b></h3>
            </div>
            <div class="box-body">
              <div class="row">
                <div class="col-sm-3 text-center">
                  <img id="photo_preview_add"
                       src="images/profile.jpg"
                       class="img-circle"
                       style="width:120px;height:120px;object-fit:cover;border:1px solid #ddd;padding:2px;">
                  <div style="font-size:12px;color:#777;margin-top:6px;">Preview</div>
                </div>
                <div class="col-sm-9">
                  <div class="form-group" style="margin-bottom:0;">
                    <label class="col-sm-3 control-label">Upload Photo</label>
                    <div class="col-sm-9">
                      <input type="file" class="form-control" name="photo" id="photo_add" accept="image/*">
                      <p class="help-block" style="margin:6px 0 0;">Allowed: JPG/PNG/GIF/WEBP (Max 2MB)</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <!-- /PHOTO (ADD) -->

          <!-- PERSONAL INFORMATION -->
          <div class="box box-primary">
            <div class="box-header with-border">
              <h3 class="box-title"><b>Personal Information</b></h3>
            </div>
            <div class="box-body">

              <div class="row">
                <div class="col-sm-6">

                  <div class="form-group">
                    <label class="col-sm-4 control-label">First Name <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="text" class="form-control req-add" name="emp_first_name" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Middle Name <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="text" class="form-control req-add" name="emp_middle_name" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Last Name <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="text" class="form-control req-add" name="emp_last_name" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Civil Status <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <select class="form-control req-add" name="civil_status" required>
                        <option value="">-- Select --</option>
                        <option value="Single">Single</option>
                        <option value="Married">Married</option>
                        <option value="Separated">Separated</option>
                        <option value="Widowed">Widowed</option>
                      </select>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Sex</label>
                    <div class="col-sm-8">
                      <select class="form-control" name="emp_gender">
                        <option value="">-- Select --</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Prefer not to say">Prefer not to say</option>
                      </select>
                    </div>
                  </div>

                </div>

                <div class="col-sm-6">

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Address <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="text" class="form-control req-add" name="emp_address" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Contact No.</label>
                    <div class="col-sm-8">
                      <input type="tel" class="form-control" name="contact_no"
                             inputmode="numeric" pattern="[0-9]*" maxlength="15"
                             oninput="this.value=this.value.replace(/[^0-9]/g,'');">
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Email Address</label>
                    <div class="col-sm-8">
                      <input type="email" class="form-control" name="email">
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Place of Birth</label>
                    <div class="col-sm-8">
                      <input type="text" class="form-control" name="place_of_birth">
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Date of Birth <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="date" class="form-control req-add" id="birthdate_add" name="birthdate" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Age</label>
                    <div class="col-sm-8">
                      <input type="text" class="form-control" id="age_add" disabled>
                    </div>
                  </div>

                </div>
              </div>

            </div>
          </div>

          <!-- EDUCATIONAL INFORMATION -->
          <div class="box box-default">
            <div class="box-header with-border">
              <h3 class="box-title"><b>Educational Information</b></h3>
            </div>
            <div class="box-body">

              <div class="form-group">
                <label class="col-sm-2 control-label">Degree Attained *</label>
                <div class="col-sm-10">
                  <textarea class="form-control" name="degree_attained" rows="2" required></textarea>
                </div>
              </div>

              <hr><b>Elementary</b><hr>
              <div class="form-group">
                <label class="col-sm-2 control-label">School Attended</label>
                <div class="col-sm-6"><input type="text" class="form-control" name="elem_school_attended"></div>
                <label class="col-sm-2 control-label">Year Graduated</label>
                <div class="col-sm-2"><input type="text" class="form-control" name="elem_year_graduated"></div>
              </div>
              <div class="form-group">
                <label class="col-sm-2 control-label">Awards</label>
                <div class="col-sm-10"><input type="text" class="form-control" name="elem_awards_attained"></div>
              </div>

              <hr><b>Secondary</b><hr>
              <div class="form-group">
                <label class="col-sm-2 control-label">School Attended</label>
                <div class="col-sm-6"><input type="text" class="form-control" name="sec_school_attended"></div>
                <label class="col-sm-2 control-label">Year Graduated</label>
                <div class="col-sm-2"><input type="text" class="form-control" name="sec_year_graduated"></div>
              </div>
              <div class="form-group">
                <label class="col-sm-2 control-label">Awards</label>
                <div class="col-sm-10"><input type="text" class="form-control" name="sec_awards_attained"></div>
              </div>

              <hr><b>Tertiary</b><hr>
              <div class="form-group">
                <label class="col-sm-2 control-label">School Attended</label>
                <div class="col-sm-6"><input type="text" class="form-control" name="ter_school_attended"></div>
                <label class="col-sm-2 control-label">Year Graduated</label>
                <div class="col-sm-2"><input type="text" class="form-control" name="ter_year_graduated"></div>
              </div>
              <div class="form-group">
                <label class="col-sm-2 control-label">Awards</label>
                <div class="col-sm-10"><input type="text" class="form-control" name="ter_awards_attained"></div>
              </div>

              <hr><b>Post Graduate</b><hr>
              <div class="form-group">
                <label class="col-sm-2 control-label">School Attended</label>
                <div class="col-sm-6"><input type="text" class="form-control" name="postgrad_school_attended"></div>
                <label class="col-sm-2 control-label">Year Graduated</label>
                <div class="col-sm-2"><input type="text" class="form-control" name="postgrad_year_graduated"></div>
              </div>
              <div class="form-group">
                <label class="col-sm-2 control-label">Awards</label>
                <div class="col-sm-10"><input type="text" class="form-control" name="postgrad_awards_attained"></div>
              </div>

              <hr><b>Eligibility / Licenses</b><hr>
              <div class="form-group">
                <label class="col-sm-2 control-label">Eligibility/License</label>
                <div class="col-sm-10"><input type="text" class="form-control" name="eligibility_acquired"></div>
              </div>
              <div class="form-group">
                <label class="col-sm-2 control-label">License No.</label>
                <div class="col-sm-4"><input type="text" class="form-control" name="license_number"></div>
                <label class="col-sm-2 control-label">Valid Until</label>
                <div class="col-sm-4"><input type="date" class="form-control" name="license_valid_until"></div>
              </div>
              <div class="form-group">
                <label class="col-sm-2 control-label">Rating</label>
                <div class="col-sm-10"><input type="text" class="form-control" name="license_rating"></div>
              </div>

              <hr>

              <div class="form-group">
                <label class="col-sm-2 control-label">TESDA-Certified?</label>
                <div class="col-sm-4">
                  <select class="form-control" name="is_tesda">
                    <option value="">-- Select --</option>
                    <option value="Yes">Yes</option>
                    <option value="No">No</option>
                  </select>
                </div>

                <label class="col-sm-2 control-label">TESDA Cert No.</label>
                <div class="col-sm-4">
                  <input type="text" class="form-control" name="tesda_cert">
                </div>
              </div>

            </div>
          </div>

          <!-- GUARDIAN INFORMATION -->
          <div class="box box-default">
            <div class="box-header with-border">
              <h3 class="box-title"><b>Guardian Information</b></h3>
            </div>
            <div class="box-body">

              <div class="form-group">
                <label class="col-sm-2 control-label">Name <span class="text-danger">*</span></label>
                <div class="col-sm-10">
                  <input type="text" class="form-control req-add" name="emp_g_name" required>
                  <div class="req-hint">This field is required.</div>
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-2 control-label">Address <span class="text-danger">*</span></label>
                <div class="col-sm-10">
                  <input type="text" class="form-control req-add" name="emp_g_address" required>
                  <div class="req-hint">This field is required.</div>
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-2 control-label">Contact <span class="text-danger">*</span></label>
                <div class="col-sm-10">
                  <input type="tel" class="form-control req-add" name="emp_g_contact"
                         inputmode="numeric" pattern="[0-9]*" maxlength="15"
                         oninput="this.value=this.value.replace(/[^0-9]/g,'');" required>
                  <div class="req-hint">This field is required.</div>
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-2 control-label">Occupation <span class="text-danger">*</span></label>
                <div class="col-sm-10">
                  <input type="text" class="form-control req-add" name="emp_g_occu" required>
                  <div class="req-hint">This field is required.</div>
                </div>
              </div>

            </div>
          </div>

          <!-- BENEFICIARIES & EMPLOYMENT -->
          <div class="box box-warning">
            <div class="box-header with-border">
              <h3 class="box-title"><b>Beneficiaries and Employment Information</b></h3>
            </div>
            <div class="box-body">

              <div class="row">
                <div class="col-sm-6">

                  <div class="form-group">
                    <label class="col-sm-4 control-label">SSS No. <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="text" class="form-control req-add" name="emp_sss" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">PhilHealth No. <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="text" class="form-control req-add" name="emp_philhealth" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">PAG-IBIG No. <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="text" class="form-control req-add" name="emp_pagibig" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">TIN No. <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="text" class="form-control req-add" name="emp_tin" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Appointment <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <textarea class="form-control req-add" name="emp_designation" rows="2" required></textarea>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                </div>

                <div class="col-sm-6">

                  <div class="form-group">
                    <label class="col-sm-4 control-label">BIO No. <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="text" class="form-control req-add" name="emp_code" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Teaching Units <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="number" class="form-control req-add" name="required_subject_load" min="0" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Employment Status <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <select class="form-control req-add" name="emp_status" required>
                        <option value="" disabled selected>-- Select --</option>
                        <option value="FULL TIME">FULL TIME</option>
                        <option value="FULL TIME PROBATIONARY">FULL TIME PROBATIONARY</option>
                        <option value="PROBATIONARY">PROBATIONARY</option>
                        <option value="PART TIME">PART TIME</option>
                        <option value="RESIGNED">RESIGNED</option>
                      </select>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Date of Employment <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="date" class="form-control req-add" name="employment_date" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Status <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <select class="form-control req-add" name="is_active" required>
                        <option value="">-- Select --</option>
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                      </select>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <!-- Position dropdown -->
                  <div class="form-group">
                    <label class="col-sm-4 control-label">Position</label>
                    <div class="col-sm-8">
                      <select class="form-control" name="position_id">
                        <option value="0">-- Select Position (optional) --</option>
                        <?php foreach($positions as $p): ?>
                          <option value="<?php echo (int)$p['position_id']; ?>">
                            <?php echo htmlspecialchars($p['position_name']); ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  </div>

                  <!-- DSG dropdown -->
                  <div class="form-group">
                    <label class="col-sm-4 control-label">Office <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <select class="form-control req-add" name="dsg_id" required>
                        <option value="">-- Select Designation --</option>
                        <?php foreach($designations as $d): ?>
                          <option value="<?php echo (int)$d['dsg_id']; ?>">
                            <?php
                              $code = trim((string)($d['dsg_code'] ?? ''));
                              echo htmlspecialchars($d['dsg_name'] . ($code !== '' ? " ({$code})" : ""));
                            ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                </div>
              </div>

            </div>
          </div>

        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal">
            <i class="fa fa-close"></i> Close
          </button>
          <button type="submit" class="btn btn-primary btn-flat" name="add">
            <i class="fa fa-save"></i> Save
          </button>
        </div>

      </form>
    </div>
  </div>
</div>


<!-- Edit Employee -->
<div class="modal fade" id="edit">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <!-- ✅ enctype required for file upload -->
      <form class="form-horizontal" method="POST" action="employee_edit.php" id="formEditEmployee" enctype="multipart/form-data">
        <input type="hidden" class="empid" name="id">

        <!-- ✅ store current photo filename (filled by AJAX) -->
        <input type="hidden" name="current_photo" id="current_photo">

        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
          <h4 class="modal-title"><b>Edit Employee</b></h4>
        </div>

        <div class="modal-body">

          <!-- ✅ PHOTO (EDIT) -->
          <div class="box box-info">
            <div class="box-header with-border">
              <h3 class="box-title"><b>Photo</b></h3>
            </div>
            <div class="box-body">
              <div class="row">
                <div class="col-sm-3 text-center">
                  <img id="photo_preview_edit"
                       src="images/profile.jpg"
                       class="img-circle"
                       style="width:120px;height:120px;object-fit:cover;border:1px solid #ddd;padding:2px;">
                  <div style="font-size:12px;color:#777;margin-top:6px;">Current/Preview</div>
                </div>
                <div class="col-sm-9">
                  <div class="form-group" style="margin-bottom:0;">
                    <label class="col-sm-3 control-label">Change Photo</label>
                    <div class="col-sm-9">
                      <input type="file" class="form-control" name="photo" id="photo_edit" accept="image/*">
                      <p class="help-block" style="margin:6px 0 0;">Leave blank to keep current photo.</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <!-- /PHOTO (EDIT) -->

          <!-- PERSONAL INFORMATION -->
          <div class="box box-primary">
            <div class="box-header with-border">
              <h3 class="box-title"><b>Personal Information</b></h3>
            </div>
            <div class="box-body">

              <div class="row">
                <div class="col-sm-6">

                  <div class="form-group">
                    <label class="col-sm-4 control-label">First Name <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="text" class="form-control req-edit" id="edit_emp_first_name" name="emp_first_name" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Middle Name <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="text" class="form-control req-edit" id="edit_emp_middle_name" name="emp_middle_name" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Last Name <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="text" class="form-control req-edit" id="edit_emp_last_name" name="emp_last_name" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Civil Status <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <select class="form-control req-edit" id="edit_civil_status" name="civil_status" required>
                        <option value="">-- Select --</option>
                        <option value="Single">Single</option>
                        <option value="Married">Married</option>
                        <option value="Separated">Separated</option>
                        <option value="Widowed">Widowed</option>
                      </select>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Sex</label>
                    <div class="col-sm-8">
                      <select class="form-control" id="edit_emp_gender" name="emp_gender">
                        <option value="">-- Select --</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Prefer not to say">Prefer not to say</option>
                      </select>
                    </div>
                  </div>

                </div>

                <div class="col-sm-6">

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Address <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="text" class="form-control req-edit" id="edit_emp_address" name="emp_address" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Contact No.</label>
                    <div class="col-sm-8">
                      <input type="tel" class="form-control" id="edit_contact_no" name="contact_no"
                             inputmode="numeric" pattern="[0-9]*" maxlength="15"
                             oninput="this.value=this.value.replace(/[^0-9]/g,'');">
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Email Address</label>
                    <div class="col-sm-8">
                      <input type="email" class="form-control" id="edit_email" name="email">
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Place of Birth</label>
                    <div class="col-sm-8">
                      <input type="text" class="form-control" id="edit_place_of_birth" name="place_of_birth">
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Date of Birth <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="date" class="form-control req-edit" id="edit_birthdate" name="birthdate" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Age</label>
                    <div class="col-sm-8">
                      <input type="text" class="form-control" id="age_edit" disabled>
                    </div>
                  </div>

                </div>
              </div>

            </div>
          </div>

          <!-- EDUCATIONAL INFORMATION -->
          <div class="box box-default">
            <div class="box-header with-border">
              <h3 class="box-title"><b>Educational Information</b></h3>
            </div>
            <div class="box-body">

              <div class="form-group">
                <label class="col-sm-2 control-label">Degree Attained *</label>
                <div class="col-sm-10">
                  <textarea class="form-control" id="edit_degree_attained" name="degree_attained" rows="2" required></textarea>
                </div>
              </div>

              <hr><b>Elementary</b><hr>
              <div class="form-group">
                <label class="col-sm-2 control-label">School Attended</label>
                <div class="col-sm-6"><input type="text" class="form-control" id="edit_elem_school_attended" name="elem_school_attended"></div>
                <label class="col-sm-2 control-label">Year Graduated</label>
                <div class="col-sm-2"><input type="text" class="form-control" id="edit_elem_year_graduated" name="elem_year_graduated"></div>
              </div>
              <div class="form-group">
                <label class="col-sm-2 control-label">Awards</label>
                <div class="col-sm-10"><input type="text" class="form-control" id="edit_elem_awards_attained" name="elem_awards_attained"></div>
              </div>

              <hr><b>Secondary</b><hr>
              <div class="form-group">
                <label class="col-sm-2 control-label">School Attended</label>
                <div class="col-sm-6"><input type="text" class="form-control" id="edit_sec_school_attended" name="sec_school_attended"></div>
                <label class="col-sm-2 control-label">Year Graduated</label>
                <div class="col-sm-2"><input type="text" class="form-control" id="edit_sec_year_graduated" name="sec_year_graduated"></div>
              </div>
              <div class="form-group">
                <label class="col-sm-2 control-label">Awards</label>
                <div class="col-sm-10"><input type="text" class="form-control" id="edit_sec_awards_attained" name="sec_awards_attained"></div>
              </div>

              <hr><b>Tertiary</b><hr>
              <div class="form-group">
                <label class="col-sm-2 control-label">School Attended</label>
                <div class="col-sm-6"><input type="text" class="form-control" id="edit_ter_school_attended" name="ter_school_attended"></div>
                <label class="col-sm-2 control-label">Year Graduated</label>
                <div class="col-sm-2"><input type="text" class="form-control" id="edit_ter_year_graduated" name="ter_year_graduated"></div>
              </div>
              <div class="form-group">
                <label class="col-sm-2 control-label">Awards</label>
                <div class="col-sm-10"><input type="text" class="form-control" id="edit_ter_awards_attained" name="ter_awards_attained"></div>
              </div>

              <hr><b>Post Graduate</b><hr>
              <div class="form-group">
                <label class="col-sm-2 control-label">School Attended</label>
                <div class="col-sm-6"><input type="text" class="form-control" id="edit_postgrad_school_attended" name="postgrad_school_attended"></div>
                <label class="col-sm-2 control-label">Year Graduated</label>
                <div class="col-sm-2"><input type="text" class="form-control" id="edit_postgrad_year_graduated" name="postgrad_year_graduated"></div>
              </div>
              <div class="form-group">
                <label class="col-sm-2 control-label">Awards</label>
                <div class="col-sm-10"><input type="text" class="form-control" id="edit_postgrad_awards_attained" name="postgrad_awards_attained"></div>
              </div>

              <hr><b>Eligibility / Licenses</b><hr>
              <div class="form-group">
                <label class="col-sm-2 control-label">Eligibility/License</label>
                <div class="col-sm-10"><input type="text" class="form-control" id="edit_eligibility_acquired" name="eligibility_acquired"></div>
              </div>
              <div class="form-group">
                <label class="col-sm-2 control-label">License No.</label>
                <div class="col-sm-4"><input type="text" class="form-control" id="edit_license_number" name="license_number"></div>
                <label class="col-sm-2 control-label">Valid Until</label>
                <div class="col-sm-4"><input type="date" class="form-control" id="edit_license_valid_until" name="license_valid_until"></div>
              </div>
              <div class="form-group">
                <label class="col-sm-2 control-label">Rating</label>
                <div class="col-sm-10"><input type="text" class="form-control" id="edit_license_rating" name="license_rating"></div>
              </div>

              <hr>

              <div class="form-group">
                <label class="col-sm-2 control-label">TESDA-Certified?</label>
                <div class="col-sm-4">
                  <select class="form-control" id="edit_is_tesda" name="is_tesda">
                    <option value="">-- Select --</option>
                    <option value="Yes">Yes</option>
                    <option value="No">No</option>
                  </select>
                </div>
                <label class="col-sm-2 control-label">TESDA Cert No.</label>
                <div class="col-sm-4">
                  <input type="text" class="form-control" id="edit_tesda_cert" name="tesda_cert">
                </div>
              </div>

            </div>
          </div>

          <!-- GUARDIAN INFORMATION -->
          <div class="box box-default">
            <div class="box-header with-border">
              <h3 class="box-title"><b>Guardian Information</b></h3>
            </div>
            <div class="box-body">

              <div class="form-group">
                <label class="col-sm-2 control-label">Name <span class="text-danger">*</span></label>
                <div class="col-sm-10">
                  <input type="text" class="form-control req-edit" id="edit_emp_g_name" name="emp_g_name" required>
                  <div class="req-hint">This field is required.</div>
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-2 control-label">Address <span class="text-danger">*</span></label>
                <div class="col-sm-10">
                  <input type="text" class="form-control req-edit" id="edit_emp_g_address" name="emp_g_address" required>
                  <div class="req-hint">This field is required.</div>
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-2 control-label">Contact <span class="text-danger">*</span></label>
                <div class="col-sm-10">
                  <input type="tel" class="form-control req-edit" id="edit_emp_g_contact" name="emp_g_contact"
                         inputmode="numeric" pattern="[0-9]*" maxlength="15"
                         oninput="this.value=this.value.replace(/[^0-9]/g,'');" required>
                  <div class="req-hint">This field is required.</div>
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-2 control-label">Occupation <span class="text-danger">*</span></label>
                <div class="col-sm-10">
                  <input type="text" class="form-control req-edit" id="edit_emp_g_occu" name="emp_g_occu" required>
                  <div class="req-hint">This field is required.</div>
                </div>
              </div>

            </div>
          </div>

          <!-- BENEFICIARIES & EMPLOYMENT -->
          <div class="box box-warning">
            <div class="box-header with-border">
              <h3 class="box-title"><b>Beneficiaries and Employment Information</b></h3>
            </div>
            <div class="box-body">

              <div class="row">
                <div class="col-sm-6">

                  <div class="form-group">
                    <label class="col-sm-4 control-label">SSS No. <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="text" class="form-control req-edit" id="edit_emp_sss" name="emp_sss" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">PhilHealth No. <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="text" class="form-control req-edit" id="edit_emp_philhealth" name="emp_philhealth" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">PAG-IBIG No. <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="text" class="form-control req-edit" id="edit_emp_pagibig" name="emp_pagibig" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">TIN No. <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="text" class="form-control req-edit" id="edit_emp_tin" name="emp_tin" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Appointment <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <textarea class="form-control req-edit" id="edit_emp_designation" name="emp_designation" rows="2" required></textarea>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                </div>

                <div class="col-sm-6">

                  <div class="form-group">
                    <label class="col-sm-4 control-label">BIO No. <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="text" class="form-control req-edit" id="edit_emp_code" name="emp_code" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Teaching Units <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="number" class="form-control req-edit" id="edit_required_subject_load" name="required_subject_load" min="0" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Employment Status <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <select class="form-control req-edit" id="edit_emp_status" name="emp_status" required>
                        <option value="" disabled>-- Select --</option>
                        <option value="FULL TIME">FULL TIME</option>
                        <option value="FULL TIME PROBATIONARY">FULL TIME PROBATIONARY</option>
                        <option value="PROBATIONARY">PROBATIONARY</option>
                        <option value="PART TIME">PART TIME</option>
                        <option value="RESIGNED">RESIGNED</option>
                      </select>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Date of Employment <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <input type="date" class="form-control req-edit" id="edit_employment_date" name="employment_date" required>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-sm-4 control-label">Status <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <select class="form-control req-edit" id="edit_is_active" name="is_active" required>
                        <option value="">-- Select --</option>
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                      </select>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                  <!-- Position dropdown -->
                  <div class="form-group">
                    <label class="col-sm-4 control-label">Position</label>
                    <div class="col-sm-8">
                      <select class="form-control" id="edit_position_id" name="position_id">
                        <option value="0">-- Select Position (optional) --</option>
                        <?php foreach($positions as $p): ?>
                          <option value="<?php echo (int)$p['position_id']; ?>">
                            <?php echo htmlspecialchars($p['position_name']); ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  </div>

                  <!-- DSG dropdown -->
                  <div class="form-group">
                    <label class="col-sm-4 control-label">Office <span class="text-danger">*</span></label>
                    <div class="col-sm-8">
                      <select class="form-control req-edit" id="edit_dsg_id" name="dsg_id" required>
                        <option value="">-- Select Designation --</option>
                        <?php foreach($designations as $d): ?>
                          <option value="<?php echo (int)$d['dsg_id']; ?>">
                            <?php
                              $code = trim((string)($d['dsg_code'] ?? ''));
                              echo htmlspecialchars($d['dsg_name'] . ($code !== '' ? " ({$code})" : ""));
                            ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                      <div class="req-hint">This field is required.</div>
                    </div>
                  </div>

                </div>
              </div>

            </div>
          </div>

        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal">
            <i class="fa fa-close"></i> Close
          </button>
          <button type="submit" class="btn btn-success btn-flat" name="edit">
            <i class="fa fa-check-square-o"></i> Update
          </button>
        </div>

      </form>
    </div>
  </div>
</div>

<style>
  .req-error {
    border: 1px solid #dd4b39 !important;
    box-shadow: 0 0 0 0.2rem rgba(221,75,57,.15);
  }
  .req-hint {
    color: #dd4b39;
    font-size: 12px;
    margin-top: 4px;
    display: none;
  }
  .req-hint.show { display: block; }
</style>

<script>
(function(){
  function previewImage(inputEl, imgElId){
    const file = inputEl.files && inputEl.files[0];
    if(!file) return;

    if(!file.type || !file.type.match(/^image\//i)){
      alert('Please choose a valid image file.');
      inputEl.value = '';
      return;
    }

    const reader = new FileReader();
    reader.onload = function(e){
      const img = document.getElementById(imgElId);
      if(img) img.src = e.target.result;
    };
    reader.readAsDataURL(file);
  }

  // file input previews
  document.addEventListener('change', function(e){
    if(e.target && e.target.id === 'photo_add'){
      previewImage(e.target, 'photo_preview_add');
    }
    if(e.target && e.target.id === 'photo_edit'){
      previewImage(e.target, 'photo_preview_edit');
    }
  });

  // reset Add modal preview
  $('#addnew').on('shown.bs.modal', function(){
    $('#photo_add').val('');
    $('#photo_preview_add').attr('src', 'images/profile.jpg');
  });

  // reset Edit file input (preview image is set by getRow() from employee.php)
  $('#edit').on('shown.bs.modal', function(){
    $('#photo_edit').val('');
  });
})();
</script>
