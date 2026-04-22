<header class="main-header">
  <!-- Logo -->
  <a href="home.php" class="logo">
    <span class="logo-mini">
      <img src="../images/cronasia_logo.png" class="cfc-logo-mini">
    </span>

    <span class="logo-lg">
      <img src="../images/cronasia_logo.png" class="cfc-logo-lg">
      <span class="cfc-logo-text"><b>CH</b>RIS</span>
    </span>
  </a>

  <!-- Navbar -->
  <nav class="navbar navbar-static-top">
    
    <a href="#" class="sidebar-toggle" data-toggle="push-menu">
      <span class="sr-only">Toggle navigation</span>
    </a>

    <div class="navbar-custom-menu">
      <ul class="nav navbar-nav">

        <!-- 🔔 NOTIFICATION BELL -->
        <li class="dropdown notifications-menu">
          <a href="#" class="dropdown-toggle" data-toggle="dropdown">
            <i class="fa fa-bell-o"></i>
            <span class="label label-danger" id="pendingBellCount" style="display:none;">0</span>
          </a>

          <ul class="dropdown-menu">
            <li class="header" id="pendingBellHeader">Loading...</li>

            <li>
              <ul class="menu" id="pendingBellMenu">
                <li>
                  <a href="#">
                    <i class="fa fa-spinner fa-spin"></i> Loading...
                  </a>
                </li>
              </ul>
            </li>

            <li class="footer">
              <a href="report_turnaround_summary.php">View all</a>
            </li>
          </ul>
        </li>

        <!-- USER ACCOUNT -->
        <li class="dropdown user user-menu">
          <a href="#" class="dropdown-toggle" data-toggle="dropdown">
            <img src="<?php echo (!empty($user['photo'])) ? '../images/'.$user['photo'] : '../images/profile.jpg'; ?>" class="user-image">
            <span class="hidden-xs">
              <?php echo $user['ua_first_name'].' '.$user['ua_last_name']; ?>
            </span>
          </a>

          <ul class="dropdown-menu">
            <li class="user-header">
              <img src="<?php echo (!empty($user['photo'])) ? '../images/'.$user['photo'] : '../images/profile.jpg'; ?>" class="img-circle">
              <p>
                <?php echo $user['ua_first_name'].' '.$user['ua_last_name']; ?>
              </p>
            </li>

            <li class="user-footer">
              <div class="pull-right">
                <a href="logout.php" class="btn btn-default btn-flat">Sign out</a>
              </div>
            </li>
          </ul>
        </li>

      </ul>
    </div>
  </nav>
</header>

<?php include 'includes/profile_modal.php'; ?>