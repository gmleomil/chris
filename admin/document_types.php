<?php
include 'includes/session.php';
include 'includes/header.php';

// Fetch doc types
$types = [];
$res = $conn->query("SELECT doc_type_id, doc_type_name, doc_type_desc, is_active, is_system, created_at
                     FROM tbl_document_types
                     ORDER BY is_system DESC, doc_type_name ASC");
if($res){
  while($row = $res->fetch_assoc()){
    $types[] = $row;
  }
}
?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Document Types</h1>
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Document Types</li>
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
          <button class="btn btn-primary" data-toggle="modal" data-target="#modalAddType">
            <i class="fa fa-plus"></i> Add Document Type
          </button>
        </div>

        <div class="box-body">
          <table id="typesTable" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th>Type Name</th>
                <th>Description</th>
                <th>System</th>
                <th>Status</th>
                <th>Created</th>
                <th style="width:160px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($types as $t): ?>
                <tr>
                  <td><?php echo htmlspecialchars($t['doc_type_name']); ?></td>
                  <td><?php echo htmlspecialchars($t['doc_type_desc'] ?? ''); ?></td>
                  <td>
                    <?php echo ($t['is_system'] ? '<span class="label label-info">Predefined</span>' : '<span class="label label-default">Custom</span>'); ?>
                  </td>
                  <td>
                    <?php echo ($t['is_active'] ? '<span class="label label-success">Active</span>' : '<span class="label label-danger">Inactive</span>'); ?>
                  </td>
                  <td><?php echo htmlspecialchars($t['created_at']); ?></td>
                  <td>
                    <button class="btn btn-warning btn-sm btnEditType"
                      data-id="<?php echo (int)$t['doc_type_id']; ?>"
                      data-name="<?php echo htmlspecialchars($t['doc_type_name'], ENT_QUOTES); ?>"
                      data-desc="<?php echo htmlspecialchars($t['doc_type_desc'] ?? '', ENT_QUOTES); ?>">
                      <i class="fa fa-edit"></i> Edit
                    </button>

                    <form action="document_types_toggle.php" method="POST" style="display:inline;">
                      <input type="hidden" name="doc_type_id" value="<?php echo (int)$t['doc_type_id']; ?>">
                      <input type="hidden" name="to_state" value="<?php echo $t['is_active'] ? 0 : 1; ?>">
                      <button type="submit" class="btn btn-sm <?php echo $t['is_active'] ? 'btn-danger' : 'btn-success'; ?>"
                        onclick="return confirm('Are you sure?');">
                        <i class="fa <?php echo $t['is_active'] ? 'fa-ban' : 'fa-check'; ?>"></i>
                        <?php echo $t['is_active'] ? 'Deactivate' : 'Activate'; ?>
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
<div class="modal fade" id="modalAddType">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="document_types_add.php" method="POST">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title">Add Document Type</h4>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label>Type Name</label>
            <input type="text" name="doc_type_name" class="form-control" required maxlength="150">
          </div>
          <div class="form-group">
            <label>Description (optional)</label>
            <input type="text" name="doc_type_desc" class="form-control" maxlength="255">
          </div>
          <p class="help-block">Custom types can be edited and deactivated anytime.</p>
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
<div class="modal fade" id="modalEditType">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="document_types_edit.php" method="POST">
        <input type="hidden" name="doc_type_id" id="edit_doc_type_id">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title">Edit Document Type</h4>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label>Type Name</label>
            <input type="text" name="doc_type_name" id="edit_doc_type_name" class="form-control" required maxlength="150">
          </div>
          <div class="form-group">
            <label>Description (optional)</label>
            <input type="text" name="doc_type_desc" id="edit_doc_type_desc" class="form-control" maxlength="255">
          </div>
          <p class="help-block">Predefined types can be edited if you want naming adjustments (optional).</p>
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
  $('#typesTable').DataTable();

  $('.btnEditType').on('click', function(){
    $('#edit_doc_type_id').val($(this).data('id'));
    $('#edit_doc_type_name').val($(this).data('name'));
    $('#edit_doc_type_desc').val($(this).data('desc'));
    $('#modalEditType').modal('show');
  });
});
</script>
</body>
</html>
