<?php include 'includes/session.php'; ?>
<?php include 'includes/header.php'; ?>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Positions</h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Positions</li>
      </ol>
    </section>

    <section class="content">
      <?php
        if(isset($_SESSION['error'])){
          echo "
            <div class='alert alert-danger alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert' aria-hidden='true'>&times;</button>
              <h4><i class='icon fa fa-warning'></i> Error!</h4>
              ".$_SESSION['error']."
            </div>
          ";
          unset($_SESSION['error']);
        }

        if(isset($_SESSION['success'])){
          echo "
            <div class='alert alert-success alert-dismissible'>
              <button type='button' class='close' data-dismiss='alert' aria-hidden='true'>&times;</button>
              <h4><i class='icon fa fa-check'></i> Success!</h4>
              ".$_SESSION['success']."
            </div>
          ";
          unset($_SESSION['success']);
        }
      ?>

      <div class="row">
        <div class="col-xs-12">
          <div class="box">

            <div class="box-header with-border">
              <a href="#pos_add" data-toggle="modal" class="btn btn-primary btn-sm btn-flat">
                <i class="fa fa-plus"></i> Add Position
              </a>
            </div>

            <div class="box-body">
              <table id="example1" class="table table-bordered table-striped">
                <thead>
                  <th>ID</th>
                  <th>Position Name</th>
                  <th>Level</th>
                  <th>Status</th>
                  <th>Created</th>
                  <th>Tools</th>
                </thead>
                <tbody>
                  <?php
                    $sql = "SELECT position_id, position_name, position_level, is_active, created_at
                            FROM tbl_positions
                            ORDER BY position_name ASC";
                    $query = $conn->query($sql);

                    while($row = $query->fetch_assoc()){
                      $isActive = (int)($row['is_active'] ?? 0);
                      $statusLabel = $isActive
                        ? "<span class='label label-success'>Active</span>"
                        : "<span class='label label-default'>Inactive</span>";

                      echo "
                        <tr>
                          <td>".(int)$row['position_id']."</td>
                          <td>".htmlspecialchars($row['position_name'])."</td>
                          <td>".(int)$row['position_level']."</td>
                          <td>{$statusLabel}</td>
                          <td>".htmlspecialchars($row['created_at'])."</td>
                          <td>
                            <button class='btn btn-success btn-sm pos_edit btn-flat' data-id='".(int)$row['position_id']."'>
                              <i class='fa fa-edit'></i> Edit
                            </button>
                            ".($isActive
                                ? "<button class='btn btn-warning btn-sm pos_toggle btn-flat' data-id='".(int)$row['position_id']."' data-action='deactivate'>
                                     <i class='fa fa-ban'></i> Deactivate
                                   </button>"
                                : "<button class='btn btn-info btn-sm pos_toggle btn-flat' data-id='".(int)$row['position_id']."' data-action='activate'>
                                     <i class='fa fa-check'></i> Activate
                                   </button>"
                              )."
                          </td>
                        </tr>
                      ";
                    }
                  ?>
                </tbody>
              </table>
            </div>

          </div>
        </div>
      </div>

    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
  <?php include 'includes/positions_modal.php'; ?>

</div>

<?php include 'includes/scripts.php'; ?>

<script>
$(function(){

  $(document).on('click', '.pos_edit', function(e){
    e.preventDefault();
    $('#pos_edit').modal('show');
    var id = $(this).data('id');
    getPosRow(id);
  });

  $(document).on('click', '.pos_toggle', function(e){
    e.preventDefault();
    var id = $(this).data('id');
    var action = $(this).data('action'); // activate/deactivate
    $('#pos_toggle').modal('show');
    $('#pos_toggle_id').val(id);
    $('#pos_toggle_action').val(action);
    $('#pos_toggle_text').text(action === 'activate' ? 'activate' : 'deactivate');
  });

});

function getPosRow(id){
  $.ajax({
    type: 'POST',
    url: 'positions_row.php',
    data: {id:id},
    dataType: 'json',
    success: function(res){
      if(!res || !res.position_id) return;

      $('.posid').val(res.position_id);
      $('#edit_position_name').val(res.position_name);
      $('#edit_position_level').val(res.position_level);
      $('#edit_is_active').val(String(res.is_active));
    }
  });
}
</script>

</body>
</html>
