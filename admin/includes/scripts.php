<!-- jQuery 3 -->
<script src="../bower_components/jquery/dist/jquery.min.js"></script>
<!-- jQuery UI 1.11.4 -->
<script src="../bower_components/jquery-ui/jquery-ui.min.js"></script>
<!-- Bootstrap 3.3.7 -->
<script src="../bower_components/bootstrap/dist/js/bootstrap.min.js"></script>
<!-- Moment JS -->
<script src="../bower_components/moment/moment.js"></script>
<!-- DataTables -->
<script src="../bower_components/datatables.net/js/jquery.dataTables.min.js"></script>
<script src="../bower_components/datatables.net-bs/js/dataTables.bootstrap.min.js"></script>
<!-- ChartJS -->
<script src="../bower_components/chart.js/Chart.js"></script>
<!-- daterangepicker -->
<script src="../bower_components/moment/min/moment.min.js"></script>
<script src="../bower_components/bootstrap-daterangepicker/daterangepicker.js"></script>
<!-- datepicker -->
<script src="../bower_components/bootstrap-datepicker/dist/js/bootstrap-datepicker.min.js"></script>
<!-- bootstrap time picker -->
<script src="../plugins/timepicker/bootstrap-timepicker.min.js"></script>
<!-- Slimscroll -->
<script src="../bower_components/jquery-slimscroll/jquery.slimscroll.min.js"></script>
<!-- FastClick -->
<script src="../bower_components/fastclick/lib/fastclick.js"></script>
<!-- AdminLTE App -->
<script src="../dist/js/adminlte.min.js"></script>
<!-- Active Script -->
<script>
$(function(){
	/** add active class and stay opened when selected */
	var url = window.location;

	// for sidebar menu entirely but not cover treeview
	$('ul.sidebar-menu a').filter(function() {
	    return this.href == url;
	}).parent().addClass('active');

	// for treeview
	$('ul.treeview-menu a').filter(function() {
	    return this.href == url;
	}).parentsUntil(".sidebar-menu > .treeview-menu").addClass('active');

});
</script>
<!-- Data Table Initialize -->
<script>
  $(function () {
    $('#example1').DataTable({
      responsive: true
    })
    $('#example2').DataTable({
      'paging'      : true,
      'lengthChange': false,
      'searching'   : false,
      'ordering'    : true,
      'info'        : true,
      'autoWidth'   : false
    })
  })
</script>
<!-- Date and Timepicker -->
<script>
  //Date picker
  $('#datepicker_add').datepicker({
    autoclose: true,
    format: 'yyyy-mm-dd'
  })
  $('#datepicker_edit').datepicker({
    autoclose: true,
    format: 'yyyy-mm-dd'
  }) 
</script>


<script>
function loadNotifications(){
  $.ajax({
    url: 'pending_requests_live.php',
    method: 'GET',
    dataType: 'json',
    success: function(data){

      let total = data.total || 0;
      let overdue = data.overdue_total || 0;

      // Badge
      if(total > 0){
        $('#pendingBellCount').text(total).show();
      } else {
        $('#pendingBellCount').hide();
      }

      // Header
      let header = "You have " + total + " pending requests";
      if(overdue > 0){
        header += " (" + overdue + " overdue)";
      }
      $('#pendingBellHeader').text(header);

      // Menu
      let html = '';

      if(overdue > 0){
        html += `
          <li>
            <a href="report_turnaround_summary.php">
              <i class="fa fa-clock-o text-red"></i>
              <strong>${overdue} OVERDUE REQUESTS</strong>
            </a>
          </li>
        `;
      }

      data.modules.forEach(function(m){
        if(m.count > 0){
          html += `
            <li>
              <a href="${m.url}">
                <i class="fa fa-warning ${m.overdue > 0 ? 'text-red' : 'text-yellow'}"></i>
                ${m.label}: <b>${m.count}</b>
                ${m.overdue > 0 ? `<small class="label bg-red">${m.overdue} overdue</small>` : ''}
              </a>
            </li>
          `;
        }
      });

      if(html === ''){
        html = `
          <li>
            <a href="#">
              <i class="fa fa-check text-green"></i> No pending requests
            </a>
          </li>
        `;
      }

      $('#pendingBellMenu').html(html);
    }
  });
}

// Load immediately
loadNotifications();

// Refresh every 60 seconds (REAL-TIME FEEL)
setInterval(loadNotifications, 60000);
</script>