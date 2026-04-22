<?php include 'includes/session.php'; ?>
<?php include 'includes/header.php'; ?>

<?php
// -----------------------------
// FILTERS (defaults)
// -----------------------------
$allowedActive = ['Active', 'Inactive'];
$allowedStatus = ['FULL TIME', 'FULL TIME PROBATIONARY', 'PROBATIONARY', 'PART TIME', 'RESIGNED'];

// default values
$filter_is_active  = isset($_GET['is_active']) ? trim($_GET['is_active']) : 'Active';
$filter_emp_status = isset($_GET['emp_status']) ? trim($_GET['emp_status']) : 'FULL TIME';

// sanitize to allowed values
if(!in_array($filter_is_active, $allowedActive, true)){
  $filter_is_active = 'Active';
}
if(!in_array($filter_emp_status, $allowedStatus, true)){
  $filter_emp_status = 'FULL TIME';
}
?>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Employee List</h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Employees</li>
      </ol>
    </section>

    <section class="content">
      <?php
        if(isset($_SESSION['error'])){
          echo "
            <div class='alert alert-danger alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert' aria-hidden='true'>&times;</button>
              <h4><i class='icon fa fa-warning'></i> Error!</h4>
              ".$_SESSION['error']."
            </div>
          ";
          unset($_SESSION['error']);
        }

        if(isset($_SESSION['success'])){
          echo "
            <div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert' aria-hidden='true'>&times;</button>
              <h4><i class='icon fa fa-check'></i> Success!</h4>
              ".$_SESSION['success']."
            </div>
          ";
          unset($_SESSION['success']);
        }
      ?>

      <div class="row">
        <div class="col-xs-12">
          <div class="box">

            <div class="box-header with-border">
              <a href="#addnew" data-toggle="modal" class="btn btn-primary btn-sm btn-flat">
                <i class="fa fa-plus"></i>Add New Employee
              </a>

              <!-- FILTERS -->
              <div class="pull-right" style="display:flex; gap:10px; align-items:center;">
                <form id="filterForm" method="GET" action="employee.php" style="display:flex; gap:10px; align-items:center; margin:0;">
                  <div>
                    <label style="margin:0; font-weight:600;">Active:</label>
                    <select name="is_active" id="filter_is_active" class="form-control input-sm" style="width:130px;">
                      <option value="Active"   <?php echo ($filter_is_active==='Active')?'selected':''; ?>>Active</option>
                      <option value="Inactive" <?php echo ($filter_is_active==='Inactive')?'selected':''; ?>>Inactive</option>
                    </select>
                  </div>

                  <div>
                    <label style="margin:0; font-weight:600;">Employment Status:</label>
                    <select name="emp_status" id="filter_emp_status" class="form-control input-sm" style="width:220px;">
                      <?php foreach($allowedStatus as $st): ?>
                        <option value="<?php echo htmlspecialchars($st); ?>" <?php echo ($filter_emp_status===$st)?'selected':''; ?>>
                          <?php echo htmlspecialchars($st); ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div style="padding-top:18px;">
                    <button type="submit" class="btn btn-default btn-sm btn-flat">
                      <i class="fa fa-filter"></i> Apply
                    </button>
                    <a href="employee.php" class="btn btn-default btn-sm btn-flat">
                      <i class="fa fa-refresh"></i> Reset
                    </a>
                  </div>
                </form>
              </div>
              <!-- /FILTERS -->
            </div>

            <div class="box-body">
              <table id="example1" class="table table-bordered table-striped">
                <thead>
                  <th>Photo</th>
                  <th>BIO ID</th>
                  <th>Last Name</th>
                  <th>First Name</th>
                  <th>Middle Name</th>
                  <th>Position</th>
                  <th>Designation</th>
                  <th>Status</th>
                  <th>Required Subject Load</th>
                  <th>Tools</th>
                </thead>
                <tbody>
                  <?php
                    $sql = "SELECT
                              e.emp_id,
                              e.emp_code,
                              e.emp_last_name,
                              e.emp_first_name,
                              e.emp_middle_name,
                              e.emp_status,
                              e.required_subject_load,
                              e.emp_photo,
                              p.position_name,
                              d.dsg_name
                            FROM tbl_employee e
                            LEFT JOIN tbl_positions p ON p.position_id = e.position_id
                            LEFT JOIN tbl_designations d ON d.dsg_id = e.dsg_id
                            WHERE e.is_active = ?
                              AND e.emp_status = ?
                            ORDER BY e.emp_last_name ASC, e.emp_first_name ASC";

                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ss", $filter_is_active, $filter_emp_status);
                    $stmt->execute();
                    $query = $stmt->get_result();

                    while($row = $query->fetch_assoc()){

                      $statusText = trim($row['emp_status'] ?? '');
                      $statusLower = strtolower($statusText);

                      if($statusLower === 'resigned'){
                        $statusLabel = "<span class='label label-danger'>".htmlspecialchars($statusText)."</span>";
                      }
                      elseif(in_array($statusLower, ['full time','part time','full time probationary','probationary'], true)){
                        $statusLabel = "<span class='label label-success'>".htmlspecialchars($statusText)."</span>";
                      }
                      else{
                        $statusLabel = "<span class='label label-warning'>".htmlspecialchars($statusText ?: 'N/A')."</span>";
                      }

                      // ✅ Images are in /admin/images/
                      $photoFile = trim((string)($row['emp_photo'] ?? ''));
                      $photoSrc  = (!empty($photoFile)) ? "images/".htmlspecialchars($photoFile) : "images/profile.jpg";

                      echo "
                        <tr>
                          <td class='text-center'>
                            <img src='{$photoSrc}' class='img-circle' style='width:40px;height:40px;object-fit:cover;border:1px solid #ddd;padding:1px;'>
                          </td>
                          <td>".htmlspecialchars($row['emp_code'])."</td>
                          <td>".htmlspecialchars($row['emp_last_name'])."</td>
                          <td>".htmlspecialchars($row['emp_first_name'])."</td>
                          <td>".htmlspecialchars($row['emp_middle_name'])."</td>
                          <td>".htmlspecialchars($row['position_name'] ?? '')."</td>
                          <td>".htmlspecialchars($row['dsg_name'] ?? '')."</td>
                          <td>".$statusLabel."</td>
                          <td>".htmlspecialchars($row['required_subject_load'])."</td>
                          <td>
                            <button class='btn btn-success btn-sm edit btn-flat' data-id='".$row['emp_id']."'>
                              <i class='fa fa-edit'></i> Edit
                            </button>
                          </td>
                        </tr>
                      ";
                    }
                    $stmt->close();
                  ?>
                </tbody>
              </table>
            </div>

          </div>
        </div>
      </div>

    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
  <?php include 'includes/employee_modal.php'; ?>

</div>

<?php include 'includes/scripts.php'; ?>

<script>
function computeAge(dateStr){
  if(!dateStr) return '';
  const dob = new Date(dateStr);
  if(isNaN(dob.getTime())) return '';
  const today = new Date();
  let age = today.getFullYear() - dob.getFullYear();
  const m = today.getMonth() - dob.getMonth();
  if (m < 0 || (m === 0 && today.getDate() < dob.getDate())) age--;
  return (age >= 0) ? age : '';
}

function isEmptyVal(el){
  const v = (el.value || '').trim();
  return v === '';
}

function markInvalid(el){
  $(el).addClass('req-error');
  const hint = $(el).closest('.col-sm-8, .col-sm-10').find('.req-hint');
  if(hint.length) hint.addClass('show');
}

function clearInvalid(el){
  $(el).removeClass('req-error');
  const hint = $(el).closest('.col-sm-8, .col-sm-10').find('.req-hint');
  if(hint.length) hint.removeClass('show');
}

function validateRequired(scopeSelector){
  let ok = true;
  $(scopeSelector).each(function(){
    if(this.disabled) return;
    if(isEmptyVal(this)){
      ok = false;
      markInvalid(this);
    }else{
      clearInvalid(this);
    }
  });
  return ok;
}

$(function(){

  $(document).on('click', '.edit', function(e){
    e.preventDefault();
    $('#edit').modal('show');
    var id = $(this).data('id');
    getRow(id);
  });

  $(document).on('change', '#birthdate_add', function(){
    $('#age_add').val(computeAge($(this).val()));
  });
  $(document).on('change', '#edit_birthdate', function(){
    $('#age_edit').val(computeAge($(this).val()));
  });

  $('#addnew').on('shown.bs.modal', function(){
    $('#age_add').val(computeAge($('#birthdate_add').val()));
  });
  $('#edit').on('shown.bs.modal', function(){
    $('#age_edit').val(computeAge($('#edit_birthdate').val()));
  });

  $(document).on('input change', '.req-add, .req-edit', function(){
    if(!isEmptyVal(this)) clearInvalid(this);
  });

  $('#formAddEmployee').on('submit', function(e){
    const ok = validateRequired('#addnew .req-add');
    if(!ok){
      e.preventDefault();
      alert('Please fill in all required fields (*) highlighted in red.');
      const first = $('#addnew .req-error').first();
      if(first.length) first.focus();
    }
  });

  $('#formEditEmployee').on('submit', function(e){
    const ok = validateRequired('#edit .req-edit');
    if(!ok){
      e.preventDefault();
      alert('Please fill in all required fields (*) highlighted in red.');
      const first = $('#edit .req-error').first();
      if(first.length) first.focus();
    }
  });

  $('#addnew').on('shown.bs.modal', function(){
    $('#addnew .req-error').removeClass('req-error');
    $('#addnew .req-hint').removeClass('show');
  });
  $('#edit').on('shown.bs.modal', function(){
    $('#edit .req-error').removeClass('req-error');
    $('#edit .req-hint').removeClass('show');
  });

});

function getRow(id){
  $.ajax({
    type: 'POST',
    url: 'employee_row.php',
    data: {id:id},
    dataType: 'json',
    success: function(response){

      $('.empid').val(response.emp_id);

      $('#edit_emp_code').val(response.emp_code);
      $('#edit_emp_first_name').val(response.emp_first_name);
      $('#edit_emp_middle_name').val(response.emp_middle_name);
      $('#edit_emp_last_name').val(response.emp_last_name);

      $('#edit_emp_gender').val(response.emp_gender);
      $('#edit_birthdate').val(response.birthdate);
      $('#edit_place_of_birth').val(response.place_of_birth);
      $('#edit_is_active').val(response.is_active);
      $('#edit_civil_status').val(response.civil_status);

      $('#edit_emp_address').val(response.emp_address);
      $('#edit_email').val(response.email);
      $('#edit_contact_no').val(response.contact_no);

      $('#edit_is_tesda').val(response.is_tesda);
      $('#edit_tesda_cert').val(response.tesda_cert);

      $('#edit_position_id').val(response.position_id ? response.position_id : 0);
      $('#edit_dsg_id').val(response.dsg_id ? response.dsg_id : '');

      $('#edit_employment_date').val(response.employment_date);

      $('#edit_emp_sss').val(response.emp_sss);
      $('#edit_emp_philhealth').val(response.emp_philhealth);
      $('#edit_emp_pagibig').val(response.emp_pagibig);
      $('#edit_emp_tin').val(response.emp_tin);

      $('#edit_emp_g_name').val(response.emp_g_name);
      $('#edit_emp_g_address').val(response.emp_g_address);
      $('#edit_emp_g_occu').val(response.emp_g_occu);
      $('#edit_emp_g_contact').val(response.emp_g_contact);

      $('#edit_required_subject_load').val(response.required_subject_load);
      $('#edit_emp_status').val(response.emp_status);
      $('#edit_emp_designation').val(response.emp_designation);

      $('#edit_degree_attained').val(response.degree_attained);

      $('#edit_elem_school_attended').val(response.elem_school_attended);
      $('#edit_elem_year_graduated').val(response.elem_year_graduated);
      $('#edit_elem_awards_attained').val(response.elem_awards_attained);

      $('#edit_sec_school_attended').val(response.sec_school_attended);
      $('#edit_sec_year_graduated').val(response.sec_year_graduated);
      $('#edit_sec_awards_attained').val(response.sec_awards_attained);

      $('#edit_ter_school_attended').val(response.ter_school_attended);
      $('#edit_ter_year_graduated').val(response.ter_year_graduated);
      $('#edit_ter_awards_attained').val(response.ter_awards_attained);

      $('#edit_postgrad_school_attended').val(response.postgrad_school_attended);
      $('#edit_postgrad_year_graduated').val(response.postgrad_year_graduated);
      $('#edit_postgrad_awards_attained').val(response.postgrad_awards_attained);

      $('#edit_eligibility_acquired').val(response.eligibility_acquired);
      $('#edit_license_number').val(response.license_number);
      $('#edit_license_valid_until').val(response.license_valid_until);
      $('#edit_license_rating').val(response.license_rating);

      $('#age_edit').val(computeAge(response.birthdate));

      // ✅ PHOTO preview on edit (admin/images)
      $('#current_photo').val(response.emp_photo || '');
      var photoPath = (response.emp_photo && response.emp_photo.trim() !== '')
        ? 'images/' + response.emp_photo
        : 'images/profile.jpg';
      $('#photo_preview_edit').attr('src', photoPath);
    }
  });
}
</script>

</body>
</html>
