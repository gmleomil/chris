<aside class="main-sidebar">
  <!-- sidebar: style can be found in sidebar.less -->
  <section class="sidebar">
    <!-- Sidebar user panel -->
    <div class="user-panel">
      <div class="pull-left image">
        <img src="<?php echo (!empty($user['photo'])) ? '../images/'.$user['photo'] : '../images/profile.jpg'; ?>" class="img-circle" alt="User Image">
      </div>
      <div class="pull-left info">
        <p><?php echo $user['ua_first_name'].' '.$user['ua_last_name']; ?></p>
        <a><i class="fa fa-circle text-success"></i> Online</a>
      </div>
    </div>
    <!-- sidebar menu: : style can be found in sidebar.less -->
    <ul class="sidebar-menu" data-widget="tree">
      <li class="header">REPORTS</li>
      <li class=""><a href="home.php"><i class="fa fa-dashboard"></i> <span>Dashboard</span></a></li>
      <li class="header">MANAGE</li>
      <?php 
      if ($_SESSION['account_type'] == 'Cashier') {
       
      ?>
      <li class="treeview">
        <a href="#">
          <i class="fa fa-money"></i>
          <span>Cashiering</span>
          <span class="pull-right-container">
            <i class="fa fa-angle-left pull-right"></i>
          </span>
        </a>
        <ul class="treeview-menu">
          <li><a href="pendingremittance.php"><i class="fa fa-circle-o"></i>Pending</a></li>
          <li><a href="toclaim.php"><i class="fa fa-circle-o"></i>To Claim</a></li>
          <li><a href="receiveclaim.php"><i class="fa fa-circle-o"></i>Received</a></li>
        </ul>
      </li>
    <?php }
      elseif ($_SESSION['account_type'] == 'Administrator') {
        
        ?>
        <li class="treeview">
        <a href="#">
          <i class="fa fa-money"></i>
          <span>Enrolled</span>
          <span class="pull-right-container">
            <i class="fa fa-angle-left pull-right"></i>
          </span>
        </a>
        
      </li>
       
    <?php
      }
      else{
    ?>
    <li class="treeview">
        <a href="#">
          <i class="fa fa-graduation-cap"></i>
          <span>Students</span>
          <span class="pull-right-container">
            <i class="fa fa-angle-left pull-right"></i>
          </span>
        </a>
        <ul class="treeview-menu">
          <li><a href="enrollstudents.php"><i class="fa fa-circle-o"></i>Enrolled</a>
          </li>
        </ul>
      </li>

       <li class="treeview">
        <a href="#">
          <i class="fa fa-gear"></i>
          <span>Manage Settings</span>
          <span class="pull-right-container">
            <i class="fa fa-angle-left pull-right"></i>
          </span>
        </a>
        <ul class="treeview-menu">
          <li><a href="teachers.php"><i class="fa fa-circle-o"></i>Teachers</a></li>
          <li><a href="period.php"><i class="fa fa-circle-o"></i>Period</a></li>
          <li><a href="perioddiv.php"><i class="fa fa-circle-o"></i>Exam Division</a></li>
          <li><a href="grade_approval.php"><i class="fa fa-circle-o"></i>Grade Approval</a></li>
          <li><a href="gradereport.php"><i class="fa fa-circle-o"></i>Grade Report</a></li>
        </ul>
      </li>
    <?php }?>
        

      <style type="text/css">
        .disabled {
        pointer-events:none; 
        opacity:0.6;         
                  }
      </style>
      
    </ul>
  </section>
  <!-- /.sidebar -->
</aside>