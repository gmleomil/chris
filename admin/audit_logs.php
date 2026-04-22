<?php
include 'includes/session.php';
include 'includes/header.php';
?>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

<?php include 'includes/navbar.php'; ?>
<?php include 'includes/menubar.php'; ?>

<div class="content-wrapper">

<section class="content-header">
  <h1>
    Audit Logs
  </h1>
  <ol class="breadcrumb">
    <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
    <li class="active">Audit Logs</li>
  </ol>
</section>

<section class="content">

<?php
if(isset($_SESSION['error'])){
  echo "<div class='alert alert-danger'>".$_SESSION['error']."</div>";
  unset($_SESSION['error']);
}
if(isset($_SESSION['success'])){
  echo "<div class='alert alert-success'>".$_SESSION['success']."</div>";
  unset($_SESSION['success']);
}
?>

<div class="box">
  <div class="box-header with-border">
    <h3 class="box-title">System Activity Logs</h3>
  </div>

  <div class="box-body">

    <table id="auditTable" class="table table-bordered table-striped">
      <thead>
        <tr>
          <th>Date</th>
          <th>User</th>
          <th>Module</th>
          <th>Action</th>
          <th>Record</th>
          <th>Description</th>
          <th>IP Address</th>
        </tr>
      </thead>
      <tbody>

<?php
$sql = "
SELECT *
FROM tbl_audit_logs
ORDER BY created_at DESC
LIMIT 1000
";

$query = $conn->query($sql);

while($row = $query->fetch_assoc()){
?>
<tr>
  <td><?php echo date('Y-m-d H:i:s', strtotime($row['created_at'])); ?></td>
  <td><?php echo htmlspecialchars($row['actor_name']); ?></td>
  <td>
    <span class="label label-info">
      <?php echo htmlspecialchars($row['module']); ?>
    </span>
  </td>
  <td>
    <?php
      $action = strtoupper($row['action']);
      $label = "label-default";

      if($action == "CREATE") $label = "label-success";
      elseif($action == "UPDATE") $label = "label-warning";
      elseif($action == "DELETE") $label = "label-danger";
      elseif($action == "APPROVE") $label = "label-primary";
      elseif($action == "REJECT") $label = "label-danger";
      elseif($action == "UPLOAD") $label = "label-success";

      echo "<span class='label {$label}'>{$action}</span>";
    ?>
  </td>
  <td><?php echo htmlspecialchars($row['record_id']); ?></td>
  <td><?php echo htmlspecialchars($row['description']); ?></td>
  <td><?php echo htmlspecialchars($row['ip_address']); ?></td>
</tr>
<?php } ?>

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
$(function () {

  $('#auditTable').DataTable({
    "order": [[0, "desc"]],
    "pageLength": 25,
    dom: 'Bfrtip',
    buttons: [
      'copy',
      'excel',
      'print'
    ]
  });

});
</script>

</body>
</html>