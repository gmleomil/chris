<?php include 'includes/session.php'; ?>
<?php
  // Get default active period (fallback)
  $periodsql = "SELECT period_id FROM tbl_period WHERE period_status = 'Active' LIMIT 1";
  $periodquery = $conn->query($periodsql);
  $periodrow = $periodquery ? $periodquery->fetch_assoc() : null;
  $catid = $periodrow ? (int)$periodrow['period_id'] : 0;

  // Allow preselecting a period via ?category=
  if (isset($_GET['category'])) {
    $catid = (int)$_GET['category'];
  }

  // ✅ Preselect division + status from URL (for returning after approve/reject)
  $preDivId  = isset($_GET['div_id']) ? (int)$_GET['div_id'] : 0;
  $preStatus = isset($_GET['status']) ? trim($_GET['status']) : 'all';

  // Session user id if needed later
  $uid = isset($user['ua_id']) ? (int)$user['ua_id'] : 0;
?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Grade Approval - Submitted Grades</h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Grade Approval</li>
      </ol>
    </section>

    <section class="content">
      <?php
        if(isset($_SESSION['error'])){
          echo "<div class='alert alert-danger alert-dismissible'>
                  <button type='button' class='close' data-dismiss='alert'>&times;</button>
                  <h4><i class='icon fa fa-warning'></i> Error!</h4>"
                  . htmlspecialchars($_SESSION['error']) .
               "</div>";
          unset($_SESSION['error']);
        }
        if(isset($_SESSION['success'])){
          echo "<div class='alert alert-success alert-dismissible'>
                  <button type='button' class='close' data-dismiss='alert'>&times;</button>
                  <h4><i class='icon fa fa-check'></i> Success!</h4>"
                  . htmlspecialchars($_SESSION['success']) .
               "</div>";
          unset($_SESSION['success']);
        }
      ?>

      <div class="row">
        <div class="col-xs-12">
          <div class="box">
            <div class="box-header">
              <div class="row">
                <div class="col-sm-4">
                  <div class="input-group">
                    <span class="input-group-addon">Academic Period:</span>
                    <select class="form-control" id="catlist">
                      <option value="">--SELECT--</option>
                      <?php
                        $sql = "SELECT DISTINCT p.period_id, CONCAT(p.period_name,' - ',p.period_semester) AS period
                                FROM tbl_period p
                                ORDER BY period DESC";
                        if ($q = $conn->query($sql)) {
                          while ($catrow = $q->fetch_assoc()) {
                            $selected = ((int)$catid === (int)$catrow['period_id']) ? " selected" : "";
                            echo "<option value='".(int)$catrow['period_id']."' ".$selected.">".htmlspecialchars($catrow['period'])."</option>";
                          }
                        }
                      ?>
                    </select>
                  </div>
                </div>

                <div class="col-sm-4">
                  <div class="input-group">
                    <span class="input-group-addon">Division:</span>
                    <select class="form-control" id="divlist">
                      <option value="">--SELECT--</option>
                      <?php
                        $divsql = "SELECT id, period_division FROM tbl_period_div ORDER BY id ASC";
                        if ($divquery = $conn->query($divsql)) {
                          while ($divrow = $divquery->fetch_assoc()) {
                            $did = (int)$divrow['id'];
                            $sel = ($preDivId === $did) ? " selected" : "";
                            echo "<option value='{$did}'{$sel}>".htmlspecialchars($divrow['period_division'])."</option>";
                          }
                        }
                      ?>
                    </select>
                  </div>
                </div>

                <div class="col-sm-4">
                  <div class="input-group">
                    <span class="input-group-addon">Status:</span>
                    <select class="form-control" id="statuslist">
                      <option value="all" <?php echo ($preStatus==='all'?'selected':''); ?>>All</option>
                      <option value="Pending" <?php echo ($preStatus==='Pending'?'selected':''); ?>>Pending</option>
                      <option value="Approved" <?php echo ($preStatus==='Approved'?'selected':''); ?>>Approved</option>
                      <option value="Rejected" <?php echo ($preStatus==='Rejected'?'selected':''); ?>>Rejected</option>
                    </select>
                  </div>
                </div>
              </div>
            </div>

            <div class="box-body">
              <table id="example1" class="table table-bordered table-striped">
                <thead>
                  <tr>
                    <th>Class Code</th>
                    <th>Subject</th>
                    <th>Employee</th>
                    <th>Status</th>
                    <th>Remarks</th>
                    <th style="width:260px;">Actions</th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
              <small class="text-muted">
                Tip: Select Academic Period + Division first.
              </small>
            </div>

          </div>
        </div>
      </div>

    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>

<!-- View Modal -->
<div class="modal fade" id="modal-grade-view" tabindex="-1" role="dialog" aria-labelledby="gradeModalLabel">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h4 class="modal-title" id="gradeModalLabel">View Grades</h4>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
      </div>
      <div class="modal-body"><div class="text-center">Loading...</div></div>
    </div>
  </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="modal-reject" tabindex="-1" role="dialog" aria-labelledby="rejectModalLabel">
  <div class="modal-dialog" role="document">
    <form method="POST" action="grade_action.php" autocomplete="off">
      <div class="modal-content">
        <div class="modal-header">
          <h4 class="modal-title">Reject Grades</h4>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="action" value="reject">
          <input type="hidden" name="period" id="reject-period" value="<?php echo (int)$catid; ?>">
          <input type="hidden" id="reject-classid" name="classid">
          <input type="hidden" id="reject-divid" name="div_id">

          <!-- ✅ added: return_url -->
          <input type="hidden" name="return_url" id="return_url_reject" value="">

          <div class="form-group">
            <label>Remarks <small class="text-danger">*</small></label>
            <textarea name="remarks" class="form-control" rows="4" required></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger">Submit Rejection</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Hidden Approve Form -->
<form id="approveForm" method="POST" action="grade_action.php" style="display:none;">
  <input type="hidden" name="action" value="approve">
  <input type="hidden" name="period" id="approve-period" value="<?php echo (int)$catid; ?>">
  <input type="hidden" id="approve-classid" name="classid">
  <input type="hidden" id="approve-divid" name="div_id">

  <!-- ✅ added: return_url -->
  <input type="hidden" name="return_url" id="return_url" value="">
</form>

<script>
$(function(){

  const LS_KEY = 'gradeApprovalFilters';

  function saveFilters(){
    const payload = {
      period: $('#catlist').val() || '',
      division: $('#divlist').val() || '',
      status: $('#statuslist').val() || 'all'
    };
    localStorage.setItem(LS_KEY, JSON.stringify(payload));
  }

  function restoreFilters(){
    const url = new URL(window.location.href);
    const urlPeriod = url.searchParams.get('category') || '';
    const urlDiv    = url.searchParams.get('div_id') || '';
    const urlStatus = url.searchParams.get('status') || '';

    let saved = null;
    try { saved = JSON.parse(localStorage.getItem(LS_KEY) || 'null'); } catch(e){ saved = null; }

    const period  = urlPeriod || (saved && saved.period) || $('#catlist').val() || '';
    const division= urlDiv    || (saved && saved.division) || $('#divlist').val() || '';
    const status  = urlStatus || (saved && saved.status) || $('#statuslist').val() || 'all';

    if (period)   $('#catlist').val(period);
    if (division) $('#divlist').val(division);
    if (status)   $('#statuslist').val(status);
  }

  function updateActionButtons() {
    $('#example1 tbody tr').each(function () {
      const statusText = ($(this).find('td').eq(3).text() || '').trim().toLowerCase();
      const $approveBtn = $(this).find('.approve');
      const $rejectBtn  = $(this).find('.reject');

      if (statusText.indexOf('approved') !== -1) {
        $rejectBtn.prop('disabled', true).addClass('disabled').hide();
        $approveBtn.prop('disabled', true).addClass('disabled').hide();
      } else if (statusText.indexOf('rejected') !== -1) {
        $approveBtn.prop('disabled', false).show();
        $rejectBtn.prop('disabled', true).hide();
      } else {
        $approveBtn.prop('disabled', false).show();
        $rejectBtn.prop('disabled', false).show();
      }
    });
  }

  function syncHiddenInputs(){
    const period   = $('#catlist').val() || '';
    const division = $('#divlist').val() || '';
    $('#approve-period').val(period);
    $('#reject-period').val(period);
    $('#approve-divid').val(division);
    $('#reject-divid').val(division);
  }

  function buildReturnUrl(){
    const period   = $('#catlist').val() || '';
    const division = $('#divlist').val() || '';
    const status   = $('#statuslist').val() || 'all';
    return 'grade_approval.php?category=' + encodeURIComponent(period)
         + '&div_id=' + encodeURIComponent(division)
         + '&status=' + encodeURIComponent(status);
  }

  // ✅ restore saved/url filters before table loads
  restoreFilters();
  syncHiddenInputs();

  // ✅ Option B: prevent "Cannot reinitialise DataTable"
  if ($.fn.DataTable.isDataTable('#example1')) {
    $('#example1').DataTable().clear().destroy();
  }

  const dt = $('#example1').DataTable({
    processing: true,
    serverSide: true,
    searching: true,
    lengthChange: true,
    pageLength: 10,
    order: [[0, 'asc']],
    ajax: {
      url: 'grade_table_fetch_dt.php',
      type: 'POST',
      data: function(d){
        d.period   = $('#catlist').val() || '';
        d.division = $('#divlist').val() || '';
        d.status   = $('#statuslist').val() || 'all';
      }
    },
    columnDefs: [
      { orderable: false, targets: 5 }
    ],
    language: {
      emptyTable: "Select Academic Period and Division to view data.",
      zeroRecords: "No matching records found."
    },
    drawCallback: function(){
      updateActionButtons();
    }
  });

  function reloadIfReady(resetPaging=true){
    const period   = $('#catlist').val();
    const division = $('#divlist').val();

    syncHiddenInputs();

    if (!period || !division) {
      dt.clear().draw();
      return;
    }
    dt.ajax.reload(null, resetPaging);
  }

  // Initial
  reloadIfReady(true);

  // Filters
  $('#catlist, #divlist, #statuslist').on('change', function(){
    saveFilters();
    reloadIfReady(true);
  });

  // View
  $(document).on('click', '.view', function(e){
    e.preventDefault();
    var classid = $(this).data('id');

    $('#modal-grade-view').modal('show');
    $('#modal-grade-view .modal-body').html('<div class="text-center">Loading...</div>');

    $.ajax({
      type: 'POST',
      url: 'grade_modal_view.php',
      data: {
        classid: classid,
        period: $('#catlist').val(),
        division: $('#divlist').val()
      },
      success: function(data){
        $('#modal-grade-view .modal-body').html(data);
      },
      error: function(){
        $('#modal-grade-view .modal-body').html('<div class="text-danger text-center">Failed to load grade details.</div>');
      }
    });
  });

  // Reject
  $(document).on('click', '.reject', function(e){
    const statusText = ($(this).closest('tr').find('td').eq(3).text() || '').trim().toLowerCase();
    if (statusText.indexOf('approved') !== -1) {
      e.preventDefault();
      alert('These grades are already approved and cannot be rejected.');
      return;
    }

    const period   = $('#catlist').val();
    const division = $('#divlist').val();

    if (!period || !division) {
      e.preventDefault();
      alert('Please select Academic Period and Division first.');
      return;
    }

    saveFilters();

    var classid = $(this).data('id');
    $('#reject-classid').val(classid);
    $('#reject-divid').val(division);

    // ✅ send return_url so page stays filtered after action
    $('#return_url_reject').val(buildReturnUrl());

    $('#modal-reject').modal('show');
  });

  // Approve
  $(document).on('click', '.approve', function(){
    var classid  = $(this).data('id');
    var period   = $('#catlist').val();
    var division = $('#divlist').val();

    if (!period)   { alert('Please select an Academic Period.'); return; }
    if (!division) { alert('Please select a Division.'); return; }

    saveFilters();

    $('#approve-classid').val(classid);
    $('#approve-period').val(period);
    $('#approve-divid').val(division);

    // ✅ send return_url so page stays filtered after action
    $('#return_url').val(buildReturnUrl());

    $('#approveForm').submit();
  });

});
</script>
</body>
</html>
