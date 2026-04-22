<aside class="main-sidebar">
  <section class="sidebar">

    <!-- User panel -->
    <div class="user-panel">
      <div class="pull-left image">
        <img
          src="<?php echo (!empty($user['photo'])) ? '../images/'.$user['photo'] : '../images/profile.jpg'; ?>"
          class="img-circle"
          alt="User Image">
      </div>
      <div class="pull-left info">
        <p><?php echo ($user['ua_first_name'] ?? '').' '.($user['ua_last_name'] ?? ''); ?></p>
        <a><i class="fa fa-circle text-success"></i> Online</a>
      </div>
    </div>

    <?php
      // ----------------------------
      // ROLE / ACCESS CONTROL
      // ----------------------------
      $accountType = strtoupper(trim((string)($user['ua_account_type'] ?? '')));
      $isAdministrator = ($accountType === 'ADMINISTRATOR');
      $isHR = ($accountType === 'HUMAN RESOURCE' || $accountType === 'HUMANRESOURCES' || $accountType === 'HR');

      // For backward compatibility: your old rule can still mark admin IDs as super admins
      $isAdminId = in_array((int)($user['ua_id'] ?? 0), [1,3,4,26]);

      // final access flags
      $canSeeAllModules = ($isAdministrator || $isAdminId);
      $canSeeCoreModules = ($canSeeAllModules || $isHR);

      // System modules should be visible only to Administrator
      $canSeeSystemModules = $canSeeAllModules;

      // ----------------------------
      // HELPERS
      // ----------------------------
      if(!function_exists('sidebarTableExists')){
        function sidebarTableExists($conn, $table){
          $safe = $conn->real_escape_string($table);
          $q = $conn->query("SHOW TABLES LIKE '{$safe}'");
          return ($q && $q->num_rows > 0);
        }
      }

      // ----------------------------
      // BADGE COUNTERS (only if can see core)
      // ----------------------------
      $expiredCount = 0;
      $expiringCount = 0;

      $pendingLeaveCount = 0;
      $pendingCorrectionCount = 0;
      $pendingEmployeeUpdateCount = 0;
      $pendingEmployeeDocumentRequestCount = 0;
      $pendingOsdCount = 0;
      $pendingCoeCount = 0;

      $draftAnnouncementCount = 0;

      if($canSeeCoreModules){

        // ---- Document expiry counts
        $today = date('Y-m-d');
        $in30  = date('Y-m-d', strtotime('+30 days'));

        if(sidebarTableExists($conn, 'tbl_employee_documents') && sidebarTableExists($conn, 'tbl_employee') && sidebarTableExists($conn, 'tbl_document_types')){
          // Count expired
          $stmt = $conn->prepare("
            SELECT COUNT(*) AS cnt
            FROM tbl_employee_documents d
            INNER JOIN tbl_employee e ON e.emp_id = d.emp_id
            INNER JOIN tbl_document_types t ON t.doc_type_id = d.doc_type_id
            WHERE e.is_active='Active'
              AND d.is_active=1
              AND t.is_active=1
              AND d.expiry_date IS NOT NULL
              AND d.expiry_date <> ''
              AND d.expiry_date < ?
          ");
          if($stmt){
            $stmt->bind_param("s", $today);
            $stmt->execute();
            $expiredCount = (int)($stmt->get_result()->fetch_assoc()['cnt'] ?? 0);
            $stmt->close();
          }

          // Count expiring within 30 days
          $stmt = $conn->prepare("
            SELECT COUNT(*) AS cnt
            FROM tbl_employee_documents d
            INNER JOIN tbl_employee e ON e.emp_id = d.emp_id
            INNER JOIN tbl_document_types t ON t.doc_type_id = d.doc_type_id
            WHERE e.is_active='Active'
              AND d.is_active=1
              AND t.is_active=1
              AND d.expiry_date IS NOT NULL
              AND d.expiry_date <> ''
              AND d.expiry_date >= ?
              AND d.expiry_date <= ?
          ");
          if($stmt){
            $stmt->bind_param("ss", $today, $in30);
            $stmt->execute();
            $expiringCount = (int)($stmt->get_result()->fetch_assoc()['cnt'] ?? 0);
            $stmt->close();
          }
        }

        // ---- Pending Leave Requests
        if(sidebarTableExists($conn, 'tbl_leave_request')){
          $stmt = $conn->prepare("
            SELECT COUNT(*) AS cnt
            FROM tbl_leave_request
            WHERE status = 'PENDING'
          ");
          if($stmt){
            $stmt->execute();
            $pendingLeaveCount = (int)($stmt->get_result()->fetch_assoc()['cnt'] ?? 0);
            $stmt->close();
          }
        }

        // ---- Pending Attendance Corrections
        if(sidebarTableExists($conn, 'tbl_attendance_correction')){
          $stmt = $conn->prepare("
            SELECT COUNT(*) AS cnt
            FROM tbl_attendance_correction
            WHERE status = 'PENDING'
          ");
          if($stmt){
            $stmt->execute();
            $pendingCorrectionCount = (int)($stmt->get_result()->fetch_assoc()['cnt'] ?? 0);
            $stmt->close();
          }
        }

        // ---- Pending Employee Update Requests
        if(sidebarTableExists($conn, 'tbl_employee_update_requests')){
          $stmt = $conn->prepare("
            SELECT COUNT(*) AS cnt
            FROM tbl_employee_update_requests
            WHERE request_status = 'PENDING'
          ");
          if($stmt){
            $stmt->execute();
            $pendingEmployeeUpdateCount = (int)($stmt->get_result()->fetch_assoc()['cnt'] ?? 0);
            $stmt->close();
          }
        }

        // ---- Pending Employee Document Requests
        if(sidebarTableExists($conn, 'tbl_employee_document_requests')){
          $stmt = $conn->prepare("
            SELECT COUNT(*) AS cnt
            FROM tbl_employee_document_requests
            WHERE request_status = 'PENDING'
          ");
          if($stmt){
            $stmt->execute();
            $pendingEmployeeDocumentRequestCount = (int)($stmt->get_result()->fetch_assoc()['cnt'] ?? 0);
            $stmt->close();
          }
        }

        // ---- Pending OSD Requests
        if(sidebarTableExists($conn, 'tbl_attendance_osd')){
          $stmt = $conn->prepare("
            SELECT COUNT(*) AS cnt
            FROM tbl_attendance_osd
            WHERE status = 'PENDING'
          ");
          if($stmt){
            $stmt->execute();
            $pendingOsdCount = (int)($stmt->get_result()->fetch_assoc()['cnt'] ?? 0);
            $stmt->close();
          }
        }

        // ---- Pending COE Requests
        if(sidebarTableExists($conn, 'tbl_coe_requests')){
          $stmt = $conn->prepare("
            SELECT COUNT(*) AS cnt
            FROM tbl_coe_requests
            WHERE status = 'PENDING'
          ");
          if($stmt){
            $stmt->execute();
            $pendingCoeCount = (int)($stmt->get_result()->fetch_assoc()['cnt'] ?? 0);
            $stmt->close();
          }
        }

        // ---- Draft Announcements
        if(sidebarTableExists($conn, 'tbl_announcements')){
          $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM tbl_announcements WHERE ann_status='DRAFT'");
          if($stmt){
            $stmt->execute();
            $draftAnnouncementCount = (int)($stmt->get_result()->fetch_assoc()['cnt'] ?? 0);
            $stmt->close();
          }
        }
      }
    ?>

    <ul class="sidebar-menu" data-widget="tree">
      <li class="header">ADMIN PANEL</li>

      <li>
        <a href="home.php">
          <i class="fa fa-dashboard"></i> <span>Dashboard</span>
        </a>
      </li>

      <?php if($canSeeCoreModules): ?>

      <li class="header">CORE MODULES</li>

      <!-- Employee Records -->
      <li class="treeview">
        <a href="#">
          <i class="fa fa-id-card"></i> <span>Employee Records</span>
          <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
        </a>
        <ul class="treeview-menu">

          <li><a href="employee.php"><i class="fa fa-circle-o"></i> Employee List</a></li>

          <li>
            <a href="employee_update_requests.php">
              <i class="fa fa-circle-o"></i> Employee Update Requests
              <?php if($pendingEmployeeUpdateCount > 0): ?>
                <span class="pull-right-container">
                  <small class="label pull-right bg-red"><?php echo (int)$pendingEmployeeUpdateCount; ?></small>
                </span>
              <?php endif; ?>
            </a>
          </li>

          <li><a href="positions.php"><i class="fa fa-circle-o"></i> Positions</a></li>
          <li><a href="designations.php"><i class="fa fa-circle-o"></i> Designations</a></li>

          <li class="divider"></li>

          <!-- Credentials & Compliance -->
          <li class="treeview">
            <a href="#">
              <i class="fa fa-folder-open-o"></i> <span>Credentials & Compliance</span>
              <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
            </a>
            <ul class="treeview-menu">
              <li><a href="employee_documents.php"><i class="fa fa-file-pdf-o"></i> Employee Documents</a></li>

              <li>
                <a href="employee_document_requests.php">
                  <i class="fa fa-file-pdf-o"></i> Employee Document Requests
                  <?php if($pendingEmployeeDocumentRequestCount > 0): ?>
                    <span class="pull-right-container">
                      <small class="label pull-right bg-red"><?php echo (int)$pendingEmployeeDocumentRequestCount; ?></small>
                    </span>
                  <?php endif; ?>
                </a>
              </li>

              <li><a href="document_types.php"><i class="fa fa-tags"></i> Document Types</a></li>

              <li>
                <a href="documents_expiry_dashboard.php">
                  <i class="fa fa-clock-o"></i> <span>Expiry Monitoring</span>
                  <?php if($expiredCount > 0): ?>
                    <span class="pull-right-container">
                      <small class="label pull-right bg-red"><?php echo (int)$expiredCount; ?></small>
                    </span>
                  <?php elseif($expiringCount > 0): ?>
                    <span class="pull-right-container">
                      <small class="label pull-right bg-yellow"><?php echo (int)$expiringCount; ?></small>
                    </span>
                  <?php endif; ?>
                </a>
              </li>
            </ul>
          </li>

        </ul>
      </li>

      <!-- Attendance -->
      <li class="treeview">
        <a href="#">
          <i class="fa fa-calendar-check-o"></i> <span>Attendance</span>
          <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
        </a>
        <ul class="treeview-menu">
          <li><a href="attendance_summary.php"><i class="fa fa-bar-chart"></i> Attendance Summary</a></li>
          <li><a href="attendance_raw_daily.php"><i class="fa fa-bar-chart"></i> Attendance Daily</a></li>
          <li><a href="attendance_import.php"><i class="fa fa-bar-chart"></i> Attendance Import</a></li>

          <li class="divider"></li>

          <li><a href="attendance_holidays.php"><i class="fa fa-calendar"></i> Holidays</a></li>
          <li><a href="attendance_restdays.php"><i class="fa fa-bed"></i> Rest Days</a></li>

          <li>
            <a href="attendance_osd.php">
              <i class="fa fa-briefcase"></i> Out of School Duty
              <?php if($pendingOsdCount > 0): ?>
                <span class="pull-right-container">
                  <small class="label pull-right bg-red"><?php echo (int)$pendingOsdCount; ?></small>
                </span>
              <?php endif; ?>
            </a>
          </li>

          <li>
            <a href="attendance_corrections.php">
              <i class="fa fa-pencil"></i> Attendance Corrections
              <?php if($pendingCorrectionCount > 0): ?>
                <span class="pull-right-container">
                  <small class="label pull-right bg-red"><?php echo (int)$pendingCorrectionCount; ?></small>
                </span>
              <?php endif; ?>
            </a>
          </li>
        </ul>
      </li>

      <!-- Leave Management -->
      <li class="treeview">
        <a href="#">
          <i class="fa fa-plane"></i> <span>Leave Management</span>
          <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
        </a>
        <ul class="treeview-menu">
          <li><a href="leave_summary.php"><i class="fa fa-bar-chart"></i> Leave Summary</a></li>

          <li>
            <a href="leave_requests_admin.php">
              <i class="fa fa-inbox"></i> Leave Requests
              <?php if($pendingLeaveCount > 0): ?>
                <span class="pull-right-container">
                  <small class="label pull-right bg-red"><?php echo (int)$pendingLeaveCount; ?></small>
                </span>
              <?php endif; ?>
            </a>
          </li>
        </ul>
      </li>

      <!-- Communication -->
      <li class="treeview">
        <a href="#">
          <i class="fa fa-bullhorn"></i> <span>Communication</span>
          <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
        </a>
        <ul class="treeview-menu">
          <li>
            <a href="announcements.php">
              <i class="fa fa-bullhorn"></i> Announcements
              <?php if($draftAnnouncementCount > 0): ?>
                <span class="pull-right-container">
                  <small class="label pull-right bg-yellow"><?php echo (int)$draftAnnouncementCount; ?></small>
                </span>
              <?php endif; ?>
            </a>
          </li>
          <li><a href="notification_recipients.php"><i class="fa fa-envelope-o"></i> Notification Recipients</a></li>
          <li><a href="email_logs.php"><i class="fa fa-list-alt"></i> Email Logs</a></li>
        </ul>
      </li>

      <!-- Evaluation -->
      <li class="treeview">
        <a href="#">
          <i class="fa fa-star"></i> <span>Evaluation</span>
          <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
        </a>
        <ul class="treeview-menu">
          <li><a href="peer_eval_periods.php"><i class="fa fa-calendar"></i> Peer Eval Periods</a></li>
          <li><a href="peer_eval_results.php"><i class="fa fa-bar-chart"></i> Peer Eval Results</a></li>
        </ul>
      </li>

      <!-- Reports -->
      <li class="treeview">
        <a href="#">
          <i class="fa fa-file-text-o"></i> <span>Reports & Docs Generation</span>
          <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
        </a>
        <ul class="treeview-menu">

          <li class="treeview">
            <a href="#">
              <i class="fa fa-file-pdf-o"></i> <span>Document Generation</span>
              <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
            </a>
            <ul class="treeview-menu">
              <li>
                <a href="coe_requests_admin.php">
                  <i class="fa fa-print"></i> COE Requests
                  <?php if($pendingCoeCount > 0): ?>
                    <span class="pull-right-container">
                      <small class="label pull-right bg-red"><?php echo (int)$pendingCoeCount; ?></small>
                    </span>
                  <?php endif; ?>
                </a>
              </li>
              <li><a href="employee_coe_print.php"><i class="fa fa-print"></i> Certificate of Employment</a></li>
            </ul>
          </li>

          <li class="divider"></li>

          <li class="treeview">
            <a href="#">
              <i class="fa fa-users"></i> <span>Employee Reports</span>
              <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
            </a>
            <ul class="treeview-menu">
              <li><a href="employee_masterlist.php"><i class="fa fa-list"></i> Employee Masterlist</a></li>
              <li><a href="peer_eval_performers.php"><i class="fa fa-trophy"></i> Top Performance</a></li>
              <li><a href="employee_masterlist_gender.php"><i class="fa fa-venus-mars"></i> Masterlist by Gender</a></li>
              <li><a href="employee_birthdays_month.php"><i class="fa fa-birthday-cake"></i> Employees Birthday</a></li>
              <li><a href="employee_years_of_service.php"><i class="fa fa-clock-o"></i> Years of Service</a></li>
              <li><a href="report_postgrad_summary.php"><i class="fa fa-graduation-cap"></i> Postgrad Summary</a></li>
            </ul>
          </li>

          <li class="divider"></li>

          <li class="treeview">
            <a href="#">
              <i class="fa fa-calendar"></i> <span>Attendance Reports</span>
              <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
            </a>
            <ul class="treeview-menu">
              <li><a href="attendance_absences_report.php"><i class="fa fa-user-times"></i> Absences</a></li>
              <li><a href="attendance_no_absences_report.php"><i class="fa fa-user-times"></i> No Absences</a></li>
            </ul>
          </li>

        </ul>
      </li>

      <?php endif; // end core modules ?>

      <?php if($canSeeSystemModules): ?>
      <!-- System (ADMINISTRATOR ONLY) -->
      <li class="header">SYSTEM</li>
      <li class="treeview">
        <a href="#">
          <i class="fa fa-gear"></i> <span>Settings</span>
          <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
        </a>
        <ul class="treeview-menu">
          <li><a href="report_turnaround_summary.php"><i class="fa fa-circle-o"></i> HR Service Performance Report</a></li>
          <li><a href="ua_accounts.php"><i class="fa fa-circle-o"></i> User Accounts</a></li>
          <li><a href="audit_logs.php"><i class="fa fa-circle-o"></i> Audit Logs</a></li>
        </ul>
      </li>
      <?php endif; ?>

      <li>
        <a href="changepass.php">
          <i class="fa fa-lock"></i> <span>Change Password</span>
        </a>
      </li>

      <style>
        .sidebar-menu .divider {
          height: 1px;
          margin: 8px 0;
          overflow: hidden;
          background: rgba(255,255,255,0.12);
        }
      </style>

    </ul>
  </section>
</aside>