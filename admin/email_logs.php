<?php
include 'includes/session.php';
include 'includes/header.php';

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$rows = [];
$res = $conn->query("SELECT log_id, mail_context, recipient_type, recipient_email, subject, status, error_message, sent_at
                     FROM tbl_hris_email_logs
                     ORDER BY log_id DESC
                     LIMIT 500");
if($res){
  while($r = $res->fetch_assoc()) $rows[] = $r;
}
?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Email Logs</h1>
    </section>

    <section class="content">
      <div class="box">
        <div class="box-body">
          <table id="logTable" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th>Date</th>
                <th>Context</th>
                <th>Type</th>
                <th>Recipient</th>
                <th>Subject</th>
                <th>Status</th>
                <th>Error</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($rows as $r): ?>
                <tr>
                  <td><?php echo h($r['sent_at']); ?></td>
                  <td><?php echo h($r['mail_context']); ?></td>
                  <td><?php echo h($r['recipient_type']); ?></td>
                  <td><?php echo h($r['recipient_email']); ?></td>
                  <td><?php echo h($r['subject']); ?></td>
                  <td>
                    <?php echo ($r['status']==='SENT')
                      ? '<span class="label label-success">SENT</span>'
                      : '<span class="label label-danger">FAILED</span>'; ?>
                  </td>
                  <td><?php echo h($r['error_message'] ?? ''); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
<script>
$(function(){ $('#logTable').DataTable({ "order": [[0,"desc"]] }); });
</script>
</body>
</html>
