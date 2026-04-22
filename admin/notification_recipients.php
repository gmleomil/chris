<?php
include 'includes/session.php';
include 'includes/header.php';

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$rows = [];
$res = $conn->query("SELECT recipient_id, recipient_type, recipient_name, recipient_email, is_active, created_at
                     FROM tbl_hris_notification_recipients
                     ORDER BY recipient_type ASC, is_active DESC, recipient_email ASC");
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
      <h1>Notification Recipients</h1>
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Recipients</li>
      </ol>
    </section>

    <section class="content">

      <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible">
          <button type="button" class="close" data-dismiss="alert">&times;</button>
          <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
        </div>
      <?php endif; ?>

      <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible">
          <button type="button" class="close" data-dismiss="alert">&times;</button>
          <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
      <?php endif; ?>

      <div class="box">
        <div class="box-header with-border">
          <button class="btn btn-primary" data-toggle="modal" data-target="#modalAddRecipient">
            <i class="fa fa-plus"></i> Add Recipient
          </button>
        </div>

        <div class="box-body">
          <table id="recTable" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th>Type</th>
                <th>Name</th>
                <th>Email</th>
                <th>Status</th>
                <th>Created</th>
                <th style="width:160px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($rows as $r): ?>
                <tr>
                  <td><?php echo h($r['recipient_type']); ?></td>
                  <td><?php echo h($r['recipient_name'] ?? ''); ?></td>
                  <td><?php echo h($r['recipient_email']); ?></td>
                  <td>
                    <?php echo ((int)$r['is_active']===1)
                      ? '<span class="label label-success">Active</span>'
                      : '<span class="label label-default">Inactive</span>'; ?>
                  </td>
                  <td><?php echo h($r['created_at']); ?></td>
                  <td>
                    <button class="btn btn-warning btn-sm btnEdit"
                      data-id="<?php echo (int)$r['recipient_id']; ?>"
                      data-type="<?php echo h($r['recipient_type']); ?>"
                      data-name="<?php echo h($r['recipient_name'] ?? ''); ?>"
                      data-email="<?php echo h($r['recipient_email']); ?>">
                      <i class="fa fa-edit"></i> Edit
                    </button>

                    <form action="notification_recipient_toggle.php" method="POST" style="display:inline;">
                      <input type="hidden" name="recipient_id" value="<?php echo (int)$r['recipient_id']; ?>">
                      <input type="hidden" name="to_state" value="<?php echo ((int)$r['is_active']===1)?0:1; ?>">
                      <button type="submit"
                        class="btn btn-sm <?php echo ((int)$r['is_active']===1)?'btn-danger':'btn-success'; ?>"
                        onclick="return confirm('Are you sure?');">
                        <i class="fa <?php echo ((int)$r['is_active']===1)?'fa-ban':'fa-check'; ?>"></i>
                        <?php echo ((int)$r['is_active']===1)?'Deactivate':'Activate'; ?>
                      </button>
                    </form>
                  </td>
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

<!-- Add Modal -->
<div class="modal fade" id="modalAddRecipient">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="notification_recipient_add.php" method="POST">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title">Add Recipient</h4>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label>Type</label>
            <select name="recipient_type" class="form-control" required>
              <option value="HR">HR</option>
              <option value="OTHER">OTHER</option>
            </select>
          </div>
          <div class="form-group">
            <label>Name (optional)</label>
            <input type="text" name="recipient_name" class="form-control" maxlength="150">
          </div>
          <div class="form-group">
            <label>Email</label>
            <input type="email" name="recipient_email" class="form-control" required maxlength="190">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-primary">Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="modalEditRecipient">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="notification_recipient_edit.php" method="POST">
        <input type="hidden" name="recipient_id" id="edit_id">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title">Edit Recipient</h4>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label>Type</label>
            <select name="recipient_type" id="edit_type" class="form-control" required>
              <option value="HR">HR</option>
              <option value="OTHER">OTHER</option>
            </select>
          </div>
          <div class="form-group">
            <label>Name (optional)</label>
            <input type="text" name="recipient_name" id="edit_name" class="form-control" maxlength="150">
          </div>
          <div class="form-group">
            <label>Email</label>
            <input type="email" name="recipient_email" id="edit_email" class="form-control" required maxlength="190">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-warning">Update</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include 'includes/scripts.php'; ?>
<script>
$(function(){
  $('#recTable').DataTable();
  $('.btnEdit').on('click', function(){
    $('#edit_id').val($(this).data('id'));
    $('#edit_type').val($(this).data('type'));
    $('#edit_name').val($(this).data('name'));
    $('#edit_email').val($(this).data('email'));
    $('#modalEditRecipient').modal('show');
  });
});
</script>
</body>
</html>
