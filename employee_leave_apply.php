<?php include 'includes/session.php'; ?>
<?php
if(!isset($_SESSION['emp_id'])){
  $_SESSION['error'] = "Please login first.";
  header("Location: index.php");
  exit();
}
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$emp_code = (string)($_SESSION['emp_code'] ?? ($user['emp_code'] ?? ''));
if($emp_code === ''){
  $_SESSION['error'] = "Missing employee code session.";
  header("Location: employee_dashboard.php");
  exit();
}

if(empty($_SESSION['csrf_token'])){
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Load active leave types
$types = [];
$q = $conn->query("SELECT leave_type_id, leave_code, leave_name, is_paid, is_unlimited, max_days
                   FROM tbl_leave_types
                   WHERE is_active=1
                   ORDER BY leave_name ASC");
if($q){
  while($r = $q->fetch_assoc()) $types[] = $r;
}
?>
<?php include 'includes/header.php'; ?>

<body class="hold-transition skin-blue layout-top-nav">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>

  <div class="content-wrapper">
    <div class="container">

      <section class="content-header">
        <h1>File Leave</h1>
        <ol class="breadcrumb">
          <li><a href="employee_dashboard.php"><i class="fa fa-dashboard"></i> Home</a></li>
          <li><a href="employee_leave.php">Leave</a></li>
          <li class="active">File</li>
        </ol>
      </section>

      <section class="content">
        <?php
          if(isset($_SESSION['error'])){ echo "<div class='alert alert-danger'>".h($_SESSION['error'])."</div>"; unset($_SESSION['error']); }
          if(isset($_SESSION['success'])){ echo "<div class='alert alert-success'>".h($_SESSION['success'])."</div>"; unset($_SESSION['success']); }
        ?>

        <div class="box box-primary">
          <div class="box-header with-border">
            <h3 class="box-title">Leave Request Form</h3>
          </div>

          <form method="POST" action="employee_leave_save.php" id="leaveForm" class="form-horizontal" autocomplete="off">
            <div class="box-body">

              <input type="hidden" name="csrf_token" value="<?php echo h($_SESSION['csrf_token']); ?>">

              <div id="leaveValidationBox" class="alert alert-warning" style="display:none;"></div>

              <div class="form-group">
                <label class="col-sm-3 control-label">Leave Type</label>
                <div class="col-sm-8">
                  <select name="leave_type_id" class="form-control" required>
                    <option value="">-- Select --</option>
                    <?php foreach($types as $t): ?>
                      <option value="<?php echo (int)$t['leave_type_id']; ?>">
                        <?php echo h($t['leave_name']); ?> (<?php echo h($t['leave_code']); ?>)
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-3 control-label">Date From</label>
                <div class="col-sm-3">
                  <input type="date" name="date_from" id="date_from" class="form-control" required>
                </div>
                <label class="col-sm-2 control-label">Time From</label>
                <div class="col-sm-3">
                  <input type="time" name="time_from" id="time_from" class="form-control" min="08:00" max="17:00">
                  <small class="text-muted">Allowed working hours: 08:00 to 17:00</small>
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-3 control-label">Date To</label>
                <div class="col-sm-3">
                  <input type="date" name="date_to" id="date_to" class="form-control" required>
                </div>
                <label class="col-sm-2 control-label">Time To</label>
                <div class="col-sm-3">
                  <input type="time" name="time_to" id="time_to" class="form-control" min="08:00" max="17:00">
                  <small class="text-muted">Allowed working hours: 08:00 to 17:00</small>
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-3 control-label">Total Days</label>
                <div class="col-sm-3">
                  <input type="number" name="total_days" id="total_days"
                         step="0.5" min="0.5" value="1"
                         class="form-control" required readonly>
                  <small class="text-muted">Auto-computed from working days only. Sundays are excluded.</small>
                </div>
                <div class="col-sm-5">
                  <label style="font-weight:normal;">
                    <input type="checkbox" name="leave_without_pay" value="1"> Leave without pay
                  </label>
                  <br>
                  <label style="font-weight:normal;">
                    <input type="checkbox" name="early_departure" value="1"> Early departure
                  </label>
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-3 control-label">Reason</label>
                <div class="col-sm-8">
                  <textarea name="reason" class="form-control" rows="3" placeholder="Enter reason"></textarea>
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-3 control-label">Other Leave Specify</label>
                <div class="col-sm-8">
                  <input type="text" name="other_leave_specify" class="form-control" placeholder="Optional">
                </div>
              </div>

              <hr>

              <div class="form-group">
                <label class="col-sm-3 control-label">Class Arrangements</label>
                <div class="col-sm-8">
                  <label style="font-weight:normal;">
                    <input type="checkbox" name="arrange_classes_notified" value="1"> Classes notified
                  </label><br>
                  <label style="font-weight:normal;">
                    <input type="checkbox" name="arrange_classworks_left" value="1"> Classworks left
                  </label><br>
                  <label style="font-weight:normal;">
                    Location of classwork:
                  </label>
                  <input type="text" name="arrange_location_of_classwork" class="form-control" placeholder="e.g., Google Classroom / Office / with co-teacher">
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-3 control-label">Supervisor Name</label>
                <div class="col-sm-8">
                  <input type="text" name="supervisor_name" class="form-control" placeholder="Optional">
                </div>
              </div>

            </div>

            <div class="box-footer">
              <a href="employee_leave.php" class="btn btn-default">Cancel</a>
              <button type="submit" name="submit" id="submitBtn" class="btn btn-primary pull-right">Submit</button>
            </div>

          </form>
        </div>

      </section>

    </div>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>

<script>
(function(){
  const WORK_START = '08:00';
  const WORK_END   = '17:00';

  const form = document.getElementById('leaveForm');
  const dateFromEl = document.getElementById('date_from');
  const dateToEl = document.getElementById('date_to');
  const timeFromEl = document.getElementById('time_from');
  const timeToEl = document.getElementById('time_to');
  const totalDaysEl = document.getElementById('total_days');
  const validationBox = document.getElementById('leaveValidationBox');

  function parseDate(val){
    if(!val) return null;
    const parts = val.split('-');
    if(parts.length !== 3) return null;
    const y = parseInt(parts[0],10);
    const m = parseInt(parts[1],10);
    const d = parseInt(parts[2],10);
    if(!y || !m || !d) return null;
    return new Date(y, m - 1, d);
  }

  function formatDate(d){
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return y + '-' + m + '-' + day;
  }

  function compareTime(a, b){
    if(!a || !b) return 0;
    return a.localeCompare(b);
  }

  function eachDateInclusive(start, end){
    const dates = [];
    if(!start || !end || end < start) return dates;
    let cur = new Date(start.getFullYear(), start.getMonth(), start.getDate());
    const last = new Date(end.getFullYear(), end.getMonth(), end.getDate());

    while(cur <= last){
      dates.push(new Date(cur.getFullYear(), cur.getMonth(), cur.getDate()));
      cur.setDate(cur.getDate() + 1);
    }
    return dates;
  }

  function isSunday(d){
    return d.getDay() === 0;
  }

  function countWorkingDaysInclusive(start, end){
    const dates = eachDateInclusive(start, end);
    let count = 0;
    dates.forEach(function(d){
      if(!isSunday(d)){
        count++;
      }
    });
    return count;
  }

  function showMessages(messages){
    if(!messages || messages.length === 0){
      validationBox.style.display = 'none';
      validationBox.innerHTML = '';
      return;
    }
    validationBox.style.display = 'block';
    validationBox.innerHTML = messages.map(function(msg){
      return '<div>' + msg + '</div>';
    }).join('');
  }

  function updateTotal(){
    const df = parseDate(dateFromEl.value);
    const dt = parseDate(dateToEl.value);

    if(!df || !dt){
      totalDaysEl.value = 1;
      return;
    }

    if(dt < df){
      totalDaysEl.value = 1;
      return;
    }

    const workingDays = countWorkingDaysInclusive(df, dt);
    totalDaysEl.value = workingDays > 0 ? workingDays : 0.5;
  }

  function validateForm(showUI){
    const errors = [];
    const warnings = [];

    const df = parseDate(dateFromEl.value);
    const dt = parseDate(dateToEl.value);
    const tf = timeFromEl.value.trim();
    const tt = timeToEl.value.trim();

    if(!df || !dt){
      errors.push('Please enter valid Date From and Date To.');
    } else {
      if(dt < df){
        errors.push('Date To must not be earlier than Date From.');
      }

      const allDates = eachDateInclusive(df, dt);
      const sundayDates = allDates.filter(isSunday).map(formatDate);

      if(sundayDates.length > 0){
        errors.push('Leave dates must not include Sundays. Sunday found on: ' + sundayDates.join(', '));
      }

      const workingDays = countWorkingDaysInclusive(df, dt);
      if(workingDays <= 0){
        errors.push('Selected leave period has no valid working day.');
      }
    }

    if(tf){
      if(compareTime(tf, WORK_START) < 0 || compareTime(tf, WORK_END) > 0){
        errors.push('Time From must be within working hours only (08:00 to 17:00).');
      }
    }

    if(tt){
      if(compareTime(tt, WORK_START) < 0 || compareTime(tt, WORK_END) > 0){
        errors.push('Time To must be within working hours only (08:00 to 17:00).');
      }
    }

    if(tf && tt && df && dt && dateFromEl.value === dateToEl.value){
      if(compareTime(tt, tf) < 0){
        errors.push('For the same date, Time To must not be earlier than Time From.');
      }
    }

    if((tf && !tt) || (!tf && tt)){
      warnings.push('You entered only one time value. For partial-day leave, fill both Time From and Time To.');
    }

    if(showUI){
      const msgs = [];
      errors.forEach(function(e){ msgs.push('<strong>Error:</strong> ' + e); });
      warnings.forEach(function(w){ msgs.push('<strong>Warning:</strong> ' + w); });
      showMessages(msgs);
    }

    return {
      valid: errors.length === 0,
      errors: errors,
      warnings: warnings
    };
  }

  dateFromEl.addEventListener('change', function(){
    const fromVal = this.value;
    if(fromVal && !dateToEl.value){
      dateToEl.value = fromVal;
    }
    updateTotal();
    validateForm(true);
  });

  dateToEl.addEventListener('change', function(){
    updateTotal();
    validateForm(true);
  });

  timeFromEl.addEventListener('change', function(){
    validateForm(true);
  });

  timeToEl.addEventListener('change', function(){
    validateForm(true);
  });

  form.addEventListener('submit', function(e){
    updateTotal();
    const check = validateForm(true);
    if(!check.valid){
      e.preventDefault();
      return false;
    }
  });

  updateTotal();
})();
</script>

</body>
</html>