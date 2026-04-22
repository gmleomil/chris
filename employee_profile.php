<?php include 'includes/session.php'; ?>
<?php
  if(!isset($_SESSION['emp_id'])){
    $_SESSION['error'] = "Please login first.";
    header("Location: emp_login.php");
    exit();
  }

  function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

  $emp_id = (int)$_SESSION['emp_id'];

  // BLOB-safe endpoint
  $photo = 'employee_photo.php?id='.$emp_id;

  // Status
  $statusRaw = isset($user['is_active']) ? trim((string)$user['is_active']) : '';
  $isActive = in_array(strtolower($statusRaw), ['1','active','yes'], true);
  $statusLabel = $isActive ? "ACTIVE" : "INACTIVE";
  $statusClass = $isActive ? "label-success" : "label-danger";

  // CSRF token
  if(empty($_SESSION['csrf_token'])){
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }

  // Personal info
  $gender = $user['emp_gender'] ?? '';
  $birthdate = $user['birthdate'] ?? '';
  $placeOfBirth = $user['place_of_birth'] ?? '';
  $address = $user['emp_address'] ?? '';
  $civilStatus = $user['civil_status'] ?? '';
  $designation = $user['emp_designation'] ?? '';

  // Contact / guardian
  $guardianName = $user['emp_g_name'] ?? '';
  $guardianAddress = $user['emp_g_address'] ?? '';
  $guardianOccupation = $user['emp_g_occu'] ?? '';
  $guardianContact = $user['emp_g_contact'] ?? '';

  // Basic education / degree
  $schoolGraduated = $user['school_graduated'] ?? '';
  $yearGraduated = $user['year_graduated'] ?? '';
  $degreeAttained = $user['degree_attained'] ?? '';

  // Extended educational background
  $elemSchoolAttended     = $user['elem_school_attended'] ?? '';
  $elemYearGraduated      = $user['elem_year_graduated'] ?? '';
  $elemAwardsAttained     = $user['elem_awards_attained'] ?? '';

  $secSchoolAttended      = $user['sec_school_attended'] ?? '';
  $secYearGraduated       = $user['sec_year_graduated'] ?? '';
  $secAwardsAttained      = $user['sec_awards_attained'] ?? '';

  $terSchoolAttended      = $user['ter_school_attended'] ?? '';
  $terYearGraduated       = $user['ter_year_graduated'] ?? '';
  $terAwardsAttained      = $user['ter_awards_attained'] ?? '';

  $postgradSchoolAttended = $user['postgrad_school_attended'] ?? '';
  $postgradYearGraduated  = $user['postgrad_year_graduated'] ?? '';
  $postgradAwardsAttained = $user['postgrad_awards_attained'] ?? '';

  $eligibilityAcquired    = $user['eligibility_acquired'] ?? '';
  $licenseNumber          = $user['license_number'] ?? '';
  $licenseValidUntil      = $user['license_valid_until'] ?? '';
  $licenseRating          = $user['license_rating'] ?? '';

  // Government / TESDA
  $isTesda = $user['is_tesda'] ?? '';
  $tesdaCert = $user['tesda_cert'] ?? '';
  $empSSS = $user['emp_sss'] ?? '';
  $empPhilhealth = $user['emp_philhealth'] ?? '';
  $empPagibig = $user['emp_pagibig'] ?? '';
  $empTin = $user['emp_tin'] ?? '';

  // Check if there is a pending request
  $pendingRequest = null;
  if(isset($conn)){
    $checkTable = $conn->query("SHOW TABLES LIKE 'tbl_employee_update_requests'");
    if($checkTable && $checkTable->num_rows > 0){
      $stmtPending = $conn->prepare("
        SELECT req_id, request_status, requested_at
        FROM tbl_employee_update_requests
        WHERE emp_id = ? AND request_status = 'PENDING'
        ORDER BY req_id DESC
        LIMIT 1
      ");
      if($stmtPending){
        $stmtPending->bind_param("i", $emp_id);
        $stmtPending->execute();
        $resultPending = $stmtPending->get_result();
        if($resultPending && $resultPending->num_rows > 0){
          $pendingRequest = $resultPending->fetch_assoc();
        }
        $stmtPending->close();
      }
    }
  }
?>
<?php include 'includes/header.php'; ?>

<style>
.profile-circle{
  width:160px;
  height:160px;
  border-radius:50%;
  object-fit:cover;
  border:4px solid #ffffff;
  box-shadow:0 4px 12px rgba(0,0,0,0.25);
  display:block;
  margin:0 auto 15px auto;
}
.profile-section-title{
  margin-top:0;
  margin-bottom:15px;
  font-weight:600;
}
</style>

<body class="hold-transition skin-blue layout-top-nav">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>

  <div class="content-wrapper">
    <div class="container">

      <section class="content-header">
        <h1>My Profile</h1>
        <ol class="breadcrumb">
          <li><a href="employee_dashboard.php"><i class="fa fa-dashboard"></i> Home</a></li>
          <li class="active">My Profile</li>
        </ol>
      </section>

      <section class="content">

        <?php
          if(isset($_SESSION['error'])){
            echo "<div class='alert alert-danger'>".h($_SESSION['error'])."</div>";
            unset($_SESSION['error']);
          }
          if(isset($_SESSION['success'])){
            echo "<div class='alert alert-success'>".h($_SESSION['success'])."</div>";
            unset($_SESSION['success']);
          }
        ?>

        <?php if($pendingRequest): ?>
          <div class="alert alert-warning">
            <i class="fa fa-info-circle"></i>
            You already have a pending profile update request submitted on
            <strong><?php echo h($pendingRequest['requested_at']); ?></strong>.
            Please wait for admin validation before submitting another request.
          </div>
        <?php endif; ?>

        <div class="row">

          <div class="col-md-4">
            <div class="box box-primary">
              <div class="box-body box-profile">

                <img class="profile-circle" src="<?php echo h($photo); ?>" alt="Profile">

                <h3 class="profile-username text-center">
                  <?php echo h(trim(($user['emp_first_name'] ?? '').' '.($user['emp_last_name'] ?? ''))); ?>
                </h3>
                <p class="text-muted text-center"><?php echo h($user['emp_status'] ?? ''); ?></p>

                <ul class="list-group list-group-unbordered">
                  <li class="list-group-item">
                    <b>Employee Code</b>
                    <span class="pull-right"><?php echo h($user['emp_code'] ?? ($_SESSION['emp_code'] ?? '')); ?></span>
                  </li>
                  <li class="list-group-item">
                    <b>Email</b>
                    <span class="pull-right"><?php echo h($user['email'] ?? ''); ?></span>
                  </li>
                  <li class="list-group-item">
                    <b>Contact</b>
                    <span class="pull-right"><?php echo h($user['contact_no'] ?? ''); ?></span>
                  </li>
                  <li class="list-group-item">
                    <b>Status</b>
                    <span class="pull-right"><span class="label <?php echo h($statusClass); ?>"><?php echo h($statusLabel); ?></span></span>
                  </li>
                </ul>

                <button
                  class="btn btn-primary btn-block"
                  data-toggle="modal"
                  data-target="#editProfile"
                  <?php echo $pendingRequest ? 'disabled' : ''; ?>
                >
                  <b><?php echo $pendingRequest ? 'Pending Request Exists' : 'Request Profile Update'; ?></b>
                </button>

              </div>
            </div>
          </div>

          <div class="col-md-8">

            <div class="box box-info">
              <div class="box-header with-border">
                <h3 class="box-title">Personal Information</h3>
              </div>
              <div class="box-body">
                <table class="table table-bordered">
                  <tr>
                    <th style="width:220px;">Full Name</th>
                    <td><?php echo h(trim(($user['emp_first_name'] ?? '').' '.($user['emp_middle_name'] ?? '').' '.($user['emp_last_name'] ?? ''))); ?></td>
                  </tr>
                  <tr>
                    <th>Gender</th>
                    <td><?php echo h($gender); ?></td>
                  </tr>
                  <tr>
                    <th>Birthdate</th>
                    <td><?php echo h($birthdate); ?></td>
                  </tr>
                  <tr>
                    <th>Place of Birth</th>
                    <td><?php echo h($placeOfBirth); ?></td>
                  </tr>
                  <tr>
                    <th>Civil Status</th>
                    <td><?php echo h($civilStatus); ?></td>
                  </tr>
                  <tr>
                    <th>Address</th>
                    <td><?php echo h($address); ?></td>
                  </tr>
                  <tr>
                    <th>Designation</th>
                    <td><?php echo h($designation); ?></td>
                  </tr>
                </table>
              </div>
            </div>

            <div class="box box-success">
              <div class="box-header with-border">
                <h3 class="box-title">Contact Information</h3>
              </div>
              <div class="box-body">
                <table class="table table-bordered">
                  <tr>
                    <th style="width:220px;">Email</th>
                    <td><?php echo h($user['email'] ?? ''); ?></td>
                  </tr>
                  <tr>
                    <th>Contact No.</th>
                    <td><?php echo h($user['contact_no'] ?? ''); ?></td>
                  </tr>
                </table>
              </div>
            </div>

            <div class="box box-primary">
              <div class="box-header with-border">
                <h3 class="box-title">Educational Background</h3>
              </div>
              <div class="box-body">
                <table class="table table-bordered">
                  <tr>
                    <th style="width:220px;">School Graduated</th>
                    <td><?php echo h($schoolGraduated); ?></td>
                  </tr>
                  <tr>
                    <th>Year Graduated</th>
                    <td><?php echo h($yearGraduated); ?></td>
                  </tr>
                  <tr>
                    <th>Degree Attained</th>
                    <td><?php echo h($degreeAttained); ?></td>
                  </tr>

                  <tr>
                    <th>Elementary School</th>
                    <td><?php echo h($elemSchoolAttended); ?></td>
                  </tr>
                  <tr>
                    <th>Elementary Year Graduated</th>
                    <td><?php echo h($elemYearGraduated); ?></td>
                  </tr>
                  <tr>
                    <th>Elementary Awards</th>
                    <td><?php echo h($elemAwardsAttained); ?></td>
                  </tr>

                  <tr>
                    <th>Secondary School</th>
                    <td><?php echo h($secSchoolAttended); ?></td>
                  </tr>
                  <tr>
                    <th>Secondary Year Graduated</th>
                    <td><?php echo h($secYearGraduated); ?></td>
                  </tr>
                  <tr>
                    <th>Secondary Awards</th>
                    <td><?php echo h($secAwardsAttained); ?></td>
                  </tr>

                  <tr>
                    <th>Tertiary School</th>
                    <td><?php echo h($terSchoolAttended); ?></td>
                  </tr>
                  <tr>
                    <th>Tertiary Year Graduated</th>
                    <td><?php echo h($terYearGraduated); ?></td>
                  </tr>
                  <tr>
                    <th>Tertiary Awards</th>
                    <td><?php echo h($terAwardsAttained); ?></td>
                  </tr>

                  <tr>
                    <th>Postgraduate School</th>
                    <td><?php echo h($postgradSchoolAttended); ?></td>
                  </tr>
                  <tr>
                    <th>Postgraduate Year Graduated</th>
                    <td><?php echo h($postgradYearGraduated); ?></td>
                  </tr>
                  <tr>
                    <th>Postgraduate Awards</th>
                    <td><?php echo h($postgradAwardsAttained); ?></td>
                  </tr>

                  <tr>
                    <th>Eligibility Acquired</th>
                    <td><?php echo h($eligibilityAcquired); ?></td>
                  </tr>
                  <tr>
                    <th>License Number</th>
                    <td><?php echo h($licenseNumber); ?></td>
                  </tr>
                  <tr>
                    <th>License Valid Until</th>
                    <td><?php echo h($licenseValidUntil); ?></td>
                  </tr>
                  <tr>
                    <th>License Rating</th>
                    <td><?php echo h($licenseRating); ?></td>
                  </tr>
                </table>
              </div>
            </div>

            <div class="box box-warning">
              <div class="box-header with-border">
                <h3 class="box-title">Emergency / Guardian Contact</h3>
              </div>
              <div class="box-body">
                <table class="table table-bordered">
                  <tr>
                    <th style="width:220px;">Name</th>
                    <td><?php echo h($guardianName); ?></td>
                  </tr>
                  <tr>
                    <th>Address</th>
                    <td><?php echo h($guardianAddress); ?></td>
                  </tr>
                  <tr>
                    <th>Occupation</th>
                    <td><?php echo h($guardianOccupation); ?></td>
                  </tr>
                  <tr>
                    <th>Contact</th>
                    <td><?php echo h($guardianContact); ?></td>
                  </tr>
                </table>
              </div>
            </div>

            <div class="box box-danger">
              <div class="box-header with-border">
                <h3 class="box-title">Government / TESDA Information</h3>
              </div>
              <div class="box-body">
                <table class="table table-bordered">
                  <tr>
                    <th style="width:220px;">TESDA</th>
                    <td><?php echo h($isTesda); ?></td>
                  </tr>
                  <tr>
                    <th>TESDA Certificate</th>
                    <td><?php echo h($tesdaCert); ?></td>
                  </tr>
                  <tr>
                    <th>SSS</th>
                    <td><?php echo h($empSSS); ?></td>
                  </tr>
                  <tr>
                    <th>PhilHealth</th>
                    <td><?php echo h($empPhilhealth); ?></td>
                  </tr>
                  <tr>
                    <th>Pag-IBIG</th>
                    <td><?php echo h($empPagibig); ?></td>
                  </tr>
                  <tr>
                    <th>TIN</th>
                    <td><?php echo h($empTin); ?></td>
                  </tr>
                </table>
              </div>
            </div>

          </div>
        </div>

      </section>

    </div>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>

<div class="modal fade" id="editProfile">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="POST" action="employee_profile_update.php" class="form-horizontal" autocomplete="off">

        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
          <h4 class="modal-title"><b>Request Profile Update</b></h4>
        </div>

        <div class="modal-body">

          <input type="hidden" name="csrf_token" value="<?php echo h($_SESSION['csrf_token']); ?>">

          <div class="alert alert-info" style="margin-bottom:15px;">
            Changes submitted here will not update your official employee record immediately.
            They will be reviewed first by HR/Admin for approval.
          </div>

          <h4 class="profile-section-title">Personal Information</h4>
          <div class="row">
            <div class="col-sm-6">
              <div class="form-group">
                <label class="col-sm-4 control-label">First Name</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="emp_first_name" value="<?php echo h($user['emp_first_name'] ?? ''); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Middle Name</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="emp_middle_name" value="<?php echo h($user['emp_middle_name'] ?? ''); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Last Name</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="emp_last_name" value="<?php echo h($user['emp_last_name'] ?? ''); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Gender</label>
                <div class="col-sm-8">
                  <select class="form-control" name="emp_gender">
                    <option value="">- Select -</option>
                    <option value="Male" <?php echo ($gender === 'Male') ? 'selected' : ''; ?>>Male</option>
                    <option value="Female" <?php echo ($gender === 'Female') ? 'selected' : ''; ?>>Female</option>
                  </select>
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Birthdate</label>
                <div class="col-sm-8">
                  <input class="form-control" type="date" name="birthdate" value="<?php echo h($birthdate); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Place of Birth</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="place_of_birth" value="<?php echo h($placeOfBirth); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Civil Status</label>
                <div class="col-sm-8">
                  <select class="form-control" name="civil_status">
                    <option value="">- Select -</option>
                    <option value="Single" <?php echo ($civilStatus === 'Single') ? 'selected' : ''; ?>>Single</option>
                    <option value="Married" <?php echo ($civilStatus === 'Married') ? 'selected' : ''; ?>>Married</option>
                    <option value="Widowed" <?php echo ($civilStatus === 'Widowed') ? 'selected' : ''; ?>>Widowed</option>
                    <option value="Separated" <?php echo ($civilStatus === 'Separated') ? 'selected' : ''; ?>>Separated</option>
                  </select>
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Address</label>
                <div class="col-sm-8">
                  <textarea class="form-control" name="emp_address" rows="2"><?php echo h($address); ?></textarea>
                </div>
              </div>
            </div>

            <div class="col-sm-6">
              <div class="form-group">
                <label class="col-sm-4 control-label">Email</label>
                <div class="col-sm-8">
                  <input class="form-control" type="email" name="email" value="<?php echo h($user['email'] ?? ''); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Contact No.</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="contact_no" value="<?php echo h($user['contact_no'] ?? ''); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">School Graduated</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="school_graduated" value="<?php echo h($schoolGraduated); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Year Graduated</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="year_graduated" value="<?php echo h($yearGraduated); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Degree Attained</label>
                <div class="col-sm-8">
                  <textarea class="form-control" name="degree_attained" rows="2"><?php echo h($degreeAttained); ?></textarea>
                </div>
              </div>
            </div>
          </div>

          <hr>
          <h4 class="profile-section-title">Educational Background</h4>

          <div class="row">
            <div class="col-sm-6">
              <div class="form-group">
                <label class="col-sm-4 control-label">Elem School</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="elem_school_attended" value="<?php echo h($elemSchoolAttended); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Elem Year</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="elem_year_graduated" value="<?php echo h($elemYearGraduated); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Elem Awards</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="elem_awards_attained" value="<?php echo h($elemAwardsAttained); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Sec School</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="sec_school_attended" value="<?php echo h($secSchoolAttended); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Sec Year</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="sec_year_graduated" value="<?php echo h($secYearGraduated); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Sec Awards</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="sec_awards_attained" value="<?php echo h($secAwardsAttained); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Tertiary School</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="ter_school_attended" value="<?php echo h($terSchoolAttended); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Tertiary Year</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="ter_year_graduated" value="<?php echo h($terYearGraduated); ?>">
                </div>
              </div>
            </div>

            <div class="col-sm-6">
              <div class="form-group">
                <label class="col-sm-4 control-label">Tertiary Awards</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="ter_awards_attained" value="<?php echo h($terAwardsAttained); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Postgrad School</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="postgrad_school_attended" value="<?php echo h($postgradSchoolAttended); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Postgrad Year</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="postgrad_year_graduated" value="<?php echo h($postgradYearGraduated); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Postgrad Awards</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="postgrad_awards_attained" value="<?php echo h($postgradAwardsAttained); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Eligibility</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="eligibility_acquired" value="<?php echo h($eligibilityAcquired); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">License No.</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="license_number" value="<?php echo h($licenseNumber); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Valid Until</label>
                <div class="col-sm-8">
                  <input class="form-control" type="date" name="license_valid_until" value="<?php echo h($licenseValidUntil); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">License Rating</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="license_rating" value="<?php echo h($licenseRating); ?>">
                </div>
              </div>
            </div>
          </div>

          <hr>
          <h4 class="profile-section-title">Emergency / Guardian Contact</h4>

          <div class="form-group">
            <label class="col-sm-3 control-label">Name</label>
            <div class="col-sm-9">
              <input class="form-control" type="text" name="emp_g_name" value="<?php echo h($guardianName); ?>">
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-3 control-label">Address</label>
            <div class="col-sm-9">
              <input class="form-control" type="text" name="emp_g_address" value="<?php echo h($guardianAddress); ?>">
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-3 control-label">Occupation</label>
            <div class="col-sm-9">
              <input class="form-control" type="text" name="emp_g_occu" value="<?php echo h($guardianOccupation); ?>">
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-3 control-label">Contact</label>
            <div class="col-sm-9">
              <input class="form-control" type="text" name="emp_g_contact" value="<?php echo h($guardianContact); ?>">
            </div>
          </div>

          <hr>
          <h4 class="profile-section-title">Government / TESDA Information</h4>

          <div class="row">
            <div class="col-sm-6">
              <div class="form-group">
                <label class="col-sm-4 control-label">TESDA</label>
                <div class="col-sm-8">
                  <select class="form-control" name="is_tesda">
                    <option value="">- Select -</option>
                    <option value="Yes" <?php echo ($isTesda === 'Yes') ? 'selected' : ''; ?>>Yes</option>
                    <option value="No" <?php echo ($isTesda === 'No') ? 'selected' : ''; ?>>No</option>
                  </select>
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">TESDA Cert</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="tesda_cert" value="<?php echo h($tesdaCert); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">SSS</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="emp_sss" value="<?php echo h($empSSS); ?>">
                </div>
              </div>
            </div>

            <div class="col-sm-6">
              <div class="form-group">
                <label class="col-sm-4 control-label">PhilHealth</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="emp_philhealth" value="<?php echo h($empPhilhealth); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Pag-IBIG</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="emp_pagibig" value="<?php echo h($empPagibig); ?>">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">TIN</label>
                <div class="col-sm-8">
                  <input class="form-control" type="text" name="emp_tin" value="<?php echo h($empTin); ?>">
                </div>
              </div>
            </div>
          </div>

          <div class="checkbox">
            <label>
              <input type="checkbox" name="confirm_info" value="1" required>
              I confirm that the information I entered is accurate and subject to admin validation.
            </label>
          </div>

          <p class="text-muted" style="margin:10px 0 0 0; font-size:12px;">
            Employment details, position, rank, payroll-related settings, account credentials, and employee status remain managed by HR/Admin.
          </p>

        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Cancel</button>
          <button type="submit" name="save" class="btn btn-primary" <?php echo $pendingRequest ? 'disabled' : ''; ?>>
            Submit for Approval
          </button>
        </div>

      </form>
    </div>
  </div>
</div>

</body>
</html>