<?php
include 'includes/session.php';
include 'includes/header.php';

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// simple admin guard (adjust to your rule)
$ua_id = (int)($user['ua_id'] ?? 0);
if($ua_id <= 0){
  $_SESSION['error'] = "Invalid session.";
  header("Location: home.php");
  exit;
}
?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>User Accounts</h1>
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">User Accounts</li>
      </ol>
    </section>

    <section class="content">

      <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?php echo h($_SESSION['error']); unset($_SESSION['error']); ?></div>
      <?php endif; ?>
      <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?php echo h($_SESSION['success']); unset($_SESSION['success']); ?></div>
      <?php endif; ?>

      <div class="box">
        <div class="box-header with-border">
          <h3 class="box-title">Manage Accounts</h3>
          <div class="box-tools pull-right">
            <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalAdd">
              <i class="fa fa-plus"></i> Add Account
            </button>
          </div>
        </div>

        <div class="box-body table-responsive">
          <table id="tblAccounts" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Username</th>
                <th>Account Type</th>
                <th>Status</th>
                <th>Log Status</th>
                <th>Office</th>
                <th>Division</th>
                <th>Department</th>
                <th>Position</th>
                <th>Registered</th>
                <th width="120">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $q = $conn->query("SELECT * FROM tbl_user_account ORDER BY ua_id DESC");
              while($r = $q->fetch_assoc()):
                $name = trim(($r['ua_first_name'] ?? '').' '.($r['ua_middle_name'] ?? '').' '.($r['ua_last_name'] ?? ''));
              ?>
              <tr>
                <td><?php echo (int)$r['ua_id']; ?></td>
                <td><?php echo h($name); ?></td>
                <td><?php echo h($r['ua_user_name']); ?></td>
                <td><?php echo h($r['ua_account_type']); ?></td>
                <td><?php echo h($r['ua_status']); ?></td>
                <td><?php echo h($r['ua_log_status']); ?></td>
                <td><?php echo h($r['ua_office_id']); ?></td>
                <td><?php echo h($r['ua_division_id']); ?></td>
                <td><?php echo h($r['ua_department_id']); ?></td>
                <td><?php echo h($r['ua_position_id']); ?></td>
                <td><?php echo h($r['ua_date_registered']); ?></td>
                <td>
                  <button class="btn btn-warning btn-xs btn-edit" data-id="<?php echo (int)$r['ua_id']; ?>">
                    <i class="fa fa-edit"></i> Edit
                  </button>
                </td>
              </tr>
              <?php endwhile; ?>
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
$(function(){
  $('#tblAccounts').DataTable({
    "order": [[0, "desc"]],
    "pageLength": 25
  });

  // Load edit data via AJAX
  $(document).on('click', '.btn-edit', function(){
    var id = $(this).data('id');
    $.ajax({
      url: 'ua_account_fetch.php',
      type: 'POST',
      dataType: 'json',
      data: { ua_id: id },
      success: function(res){
        if(!res || res.status !== true){
          alert(res && res.message ? res.message : 'Failed to load account.');
          return;
        }
        var d = res.data;

        $('#e_ua_id').val(d.ua_id);
        $('#e_ua_first_name').val(d.ua_first_name);
        $('#e_ua_middle_name').val(d.ua_middle_name);
        $('#e_ua_last_name').val(d.ua_last_name);
        $('#e_ua_address').val(d.ua_address);
        $('#e_ua_contact').val(d.ua_contact);

        $('#e_ua_office_id').val(d.ua_office_id);
        $('#e_ua_division_id').val(d.ua_division_id);
        $('#e_ua_department_id').val(d.ua_department_id);
        $('#e_ua_position_id').val(d.ua_position_id);

        $('#e_ua_status').val(d.ua_status);
        $('#e_ua_account_type').val(d.ua_account_type);
        $('#e_ua_user_name').val(d.ua_user_name);
        $('#e_ua_log_status').val(d.ua_log_status);

        // Do NOT prefill password
        $('#e_ua_password').val('');

        $('#modalEdit').modal('show');
      },
      error: function(){
        alert('AJAX error while loading account.');
      }
    });
  });
});
</script>

<!-- ADD MODAL -->
<div class="modal fade" id="modalAdd">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="POST" action="ua_account_add.php" enctype="multipart/form-data">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title">Add User Account</h4>
        </div>
        <div class="modal-body">
          <div class="row">

            <div class="col-md-4">
              <div class="form-group">
                <label>First Name *</label>
                <input type="text" name="ua_first_name" class="form-control" required>
              </div>
            </div>

            <div class="col-md-4">
              <div class="form-group">
                <label>Middle Name</label>
                <input type="text" name="ua_middle_name" class="form-control">
              </div>
            </div>

            <div class="col-md-4">
              <div class="form-group">
                <label>Last Name *</label>
                <input type="text" name="ua_last_name" class="form-control" required>
              </div>
            </div>

            <div class="col-md-6">
              <div class="form-group">
                <label>Address</label>
                <input type="text" name="ua_address" class="form-control">
              </div>
            </div>

            <div class="col-md-6">
              <div class="form-group">
                <label>Contact</label>
                <input type="text" name="ua_contact" class="form-control">
              </div>
            </div>

            <div class="col-md-3">
              <div class="form-group">
                <label>Office ID</label>
                <input type="number" name="ua_office_id" class="form-control" min="0" value="0">
              </div>
            </div>

            <div class="col-md-3">
              <div class="form-group">
                <label>Division ID</label>
                <input type="number" name="ua_division_id" class="form-control" min="0" value="0">
              </div>
            </div>

            <div class="col-md-3">
              <div class="form-group">
                <label>Department ID</label>
                <input type="number" name="ua_department_id" class="form-control" min="0" value="0">
              </div>
            </div>

            <div class="col-md-3">
              <div class="form-group">
                <label>Position ID</label>
                <input type="number" name="ua_position_id" class="form-control" min="0" value="0">
              </div>
            </div>

            <div class="col-md-4">
              <div class="form-group">
                <label>Status *</label>
                <select name="ua_status" class="form-control" required>
                  <option value="Active">Active</option>
                  <option value="Inactive">Inactive</option>
                </select>
              </div>
            </div>

            <div class="col-md-4">
              <div class="form-group">
                <label>Account Type *</label>
                <select name="ua_account_type" class="form-control" required>
                  <option value="Administrator">Administrator</option>
                  <option value="Cashier">Cashier</option>
                  <option value="Registrar">Registrar</option>
                  <option value="Department">Department</option>
                  <option value="None">None</option>
                </select>
              </div>
            </div>

            <div class="col-md-4">
              <div class="form-group">
                <label>Log Status *</label>
                <select name="ua_log_status" class="form-control" required>
                  <option value="Active">Active</option>
                  <option value="Inactive">Inactive</option>
                </select>
              </div>
            </div>

            <div class="col-md-6">
              <div class="form-group">
                <label>Username *</label>
                <input type="text" name="ua_user_name" class="form-control" required maxlength="20">
              </div>
            </div>

            <div class="col-md-6">
              <div class="form-group">
                <label>Password *</label>
                <input type="text" name="ua_password" class="form-control" required maxlength="100">
                <p class="help-block">Currently saved as plain text to match existing login behavior.</p>
              </div>
            </div>

            <div class="col-md-12">
              <div class="form-group">
                <label>Photo (optional)</label>
                <input type="file" name="ua_photo" class="form-control" accept="image/*">
                <p class="help-block">Stored as BLOB in ua_photo. If none, empty blob is saved.</p>
              </div>
            </div>

          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
          <button type="submit" name="add" class="btn btn-primary"><i class="fa fa-save"></i> Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- EDIT MODAL -->
<div class="modal fade" id="modalEdit">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="POST" action="ua_account_edit.php" enctype="multipart/form-data">
        <input type="hidden" name="ua_id" id="e_ua_id">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal">&times;</button>
          <h4 class="modal-title">Edit User Account</h4>
        </div>

        <div class="modal-body">
          <div class="row">

            <div class="col-md-4">
              <div class="form-group">
                <label>First Name *</label>
                <input type="text" name="ua_first_name" id="e_ua_first_name" class="form-control" required>
              </div>
            </div>

            <div class="col-md-4">
              <div class="form-group">
                <label>Middle Name</label>
                <input type="text" name="ua_middle_name" id="e_ua_middle_name" class="form-control">
              </div>
            </div>

            <div class="col-md-4">
              <div class="form-group">
                <label>Last Name *</label>
                <input type="text" name="ua_last_name" id="e_ua_last_name" class="form-control" required>
              </div>
            </div>

            <div class="col-md-6">
              <div class="form-group">
                <label>Address</label>
                <input type="text" name="ua_address" id="e_ua_address" class="form-control">
              </div>
            </div>

            <div class="col-md-6">
              <div class="form-group">
                <label>Contact</label>
                <input type="text" name="ua_contact" id="e_ua_contact" class="form-control">
              </div>
            </div>

            <div class="col-md-3">
              <div class="form-group">
                <label>Office ID</label>
                <input type="number" name="ua_office_id" id="e_ua_office_id" class="form-control" min="0">
              </div>
            </div>

            <div class="col-md-3">
              <div class="form-group">
                <label>Division ID</label>
                <input type="number" name="ua_division_id" id="e_ua_division_id" class="form-control" min="0">
              </div>
            </div>

            <div class="col-md-3">
              <div class="form-group">
                <label>Department ID</label>
                <input type="number" name="ua_department_id" id="e_ua_department_id" class="form-control" min="0">
              </div>
            </div>

            <div class="col-md-3">
              <div class="form-group">
                <label>Position ID</label>
                <input type="number" name="ua_position_id" id="e_ua_position_id" class="form-control" min="0">
              </div>
            </div>

            <div class="col-md-4">
              <div class="form-group">
                <label>Status *</label>
                <select name="ua_status" id="e_ua_status" class="form-control" required>
                  <option value="Active">Active</option>
                  <option value="Inactive">Inactive</option>
                </select>
              </div>
            </div>

            <div class="col-md-4">
              <div class="form-group">
                <label>Account Type *</label>
                <select name="ua_account_type" id="e_ua_account_type" class="form-control" required>
                  <option value="Administrator">Administrator</option>
                  <option value="Cashier">Cashier</option>
                  <option value="Registrar">Registrar</option>
                  <option value="Department">Department</option>
                  <option value="None">None</option>
                </select>
              </div>
            </div>

            <div class="col-md-4">
              <div class="form-group">
                <label>Log Status *</label>
                <select name="ua_log_status" id="e_ua_log_status" class="form-control" required>
                  <option value="Active">Active</option>
                  <option value="Inactive">Inactive</option>
                </select>
              </div>
            </div>

            <div class="col-md-6">
              <div class="form-group">
                <label>Username *</label>
                <input type="text" name="ua_user_name" id="e_ua_user_name" class="form-control" required maxlength="20">
              </div>
            </div>

            <div class="col-md-6">
              <div class="form-group">
                <label>New Password (leave blank to keep)</label>
                <input type="text" name="ua_password" id="e_ua_password" class="form-control" maxlength="100">
              </div>
            </div>

            <div class="col-md-12">
              <div class="form-group">
                <label>Replace Photo (optional)</label>
                <input type="file" name="ua_photo" class="form-control" accept="image/*">
              </div>
            </div>

          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close</button>
          <button type="submit" name="edit" class="btn btn-warning"><i class="fa fa-save"></i> Update</button>
        </div>
      </form>
    </div>
  </div>
</div>

</body>
</html>