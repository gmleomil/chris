<header class="main-header">
  <nav class="navbar navbar-static-top">
    <div class="container">

      <div class="navbar-header">
       <a href="<?php echo (isset($_SESSION['emp_id'])) ? 'employee_dashboard.php' : 'index.php'; ?>" class="navbar-brand cfc-navbar-brand">
  
  <img src="images/cronasia_logo.png" class="cfc-navbar-logo">
  
  <span class="cfc-navbar-text">
    <b>CFCI</b> HRIS
  </span>

</a>
      </div>

      <?php if(isset($_SESSION['emp_id'])): ?>

      <!-- LEFT MENU -->
      <div class="collapse navbar-collapse pull-left">
        <ul class="nav navbar-nav">
          <li><a href="employee_dashboard.php">HOME</a></li>

          <li class="dropdown">
            <a href="#" class="dropdown-toggle" data-toggle="dropdown">
              MY MENU <span class="caret"></span>
            </a>
            <ul class="dropdown-menu">
              <li><a href="employee_profile.php">My Profile</a></li>
              <li><a href="employee_documents.php">My Documents</a></li>
              <li><a href="employee_leave.php">Leave Requests</a></li>
              <li><a href="employee_osd.php">Out of School Duty</a></li>
              <li><a href="employee_coe.php">COE Request</a></li>
              <li><a href="peer_eval_list.php">Peer to Peer Evaluation</a></li>
              <li><a href="employee_attendance.php">Time Logs</a></li>
            </ul>
          </li>
        </ul>
      </div>

      <!-- RIGHT USER MENU -->
      <div class="navbar-custom-menu">
        <ul class="nav navbar-nav">
          <?php
            // ✅ Same logic as admin: filename in emp_photo, images stored in /hris/admin/images/
            $photoFile = trim((string)($user['emp_photo'] ?? ''));
            $photo = (!empty($photoFile)) ? 'admin/images/'.$photoFile : 'admin/images/profile.jpg';
          ?>

          <li class="dropdown user user-menu">
            <a href="#" class="dropdown-toggle" data-toggle="dropdown">
              <img src="<?php echo htmlspecialchars($photo); ?>" class="user-image" style="object-fit:cover;">
              <span class="hidden-xs">
                <?php echo htmlspecialchars(($user['emp_first_name'] ?? '').' '.($user['emp_last_name'] ?? '')); ?>
              </span>
            </a>

            <ul class="dropdown-menu">
              <li class="user-header">
                <img src="<?php echo htmlspecialchars($photo); ?>" class="img-circle" style="object-fit:cover;">
                <p>
                  <?php echo htmlspecialchars(($user['emp_first_name'] ?? '').' '.($user['emp_last_name'] ?? '')); ?>
                  <small><?php echo htmlspecialchars($user['emp_code'] ?? ''); ?></small>
                </p>
              </li>

              <li class="user-footer">
                <div class="pull-left">
                  <a href="employee_change_password.php" class="btn btn-default btn-flat">CHANGE PASSWORD</a>
                </div>
                <div class="pull-right">
                  <a href="employee_logout.php" class="btn btn-default btn-flat">LOGOUT</a>
                </div>
              </li>
            </ul>
          </li>

        </ul>
      </div>

      <?php endif; ?>

    </div>
  </nav>
</header>