<?php include 'includes/session.php'; ?>
<?php
  $periodsql = "SELECT period_id FROM tbl_period  WHERE period_status = 'Active'";
  $periodquery = $conn->query($periodsql);
  $periodrow = $periodquery->fetch_assoc();
  $catid = $periodrow['period_id'];
  $where = '';
  if(isset($_GET['category'])){
    $catid = $_GET['category'];
   // $where = 'WHERE books.category_id = '.$catid;
  }

?>
<?php $uid = $user['emp_id'];
?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <h1>
        Employee Notifications
      </h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">employee notifications</li>
      </ol>
    </section>
    <!-- Main content -->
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
              <a href="#addannouncement" data-toggle="modal" class="btn btn-primary btn-sm btn-flat"><i class="fa fa-plus"></i> Add new Announcement</a>
            </div>
            <div class="box-body">
              <div class="box-body">
                
              </div>
              <table id="example1" class="table table-bordered">
                <thead>
                  <th>Announcement Code</th>
                  <th>Announcement Title</th>
                  <th>Announcement Description</th>
                  <th>Date Created</th>
                  <th>Date Sent</th>
                  <th>Created by</th>
                  <th>Status</th>
                  <th>Action</th>
                </thead>
                <tbody>
                  <?php
                    $sql = "SELECT 
              a.ann_id,
              a.ann_code, 
              a.ann_title, 
              a.ann_desc, 
              a.date_created, 
              a.date_sent, 
              CONCAT(e.emp_first_name, ' ', e.emp_last_name) AS created_by,
              CASE 
                  WHEN a.status = 0 THEN 'Not Sent'
                  WHEN a.status = 1 THEN 'Sent'
                  ELSE 'Unknown'
              END AS status
          FROM tbl_announcement a
          LEFT JOIN tbl_employee e ON a.created_by = e.emp_id
          ORDER BY a.date_created DESC";
                    $query = $conn->query($sql);
                    while($row = $query->fetch_assoc()){
                      ?>
                        <tr>
                          <td><?php echo $row['ann_code'];?></td>
                          <td><?php echo $row['ann_title'];?></td>
                          <td><?php echo $row['ann_desc'];?></td>
                          <td><?php echo $row['date_created'];?></td>
                          <td><?php echo $row['date_sent'];?></td>
                          <td><?php echo $row['created_by'];?></td>
                          <td><?php echo $row['status'];?></td>
                          <td>
                            <button onclick="window.location='substudent.php?id=<?php echo $row['ann_id'];?>&pid=<?php echo $catid;?>'" class='btn btn-success btn-sm edit btn-flat'><i class='fa fa-edit'></i>View Announcement</button>
                          </td>
                        </tr>
                      <?php 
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
    <!-- Add New Announcement Modal -->
  <div class="modal fade" id="addannouncement" tabindex="-1" role="dialog" aria-labelledby="addnewLabel">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="addnewLabel">Add New Announcement</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form action="saveannouncement.php" method="POST">
          <div class="modal-body">
            <div class="form-group">
              <label for="announcement_code">Announcement Code</label>
              <input type="text" name="announcement_code" class="form-control" required>
            </div>
            <div class="form-group">
              <label for="announcement_title">Announcement Title</label>
              <input type="text" name="announcement_title" class="form-control" required>
            </div>
            <div class="form-group">
              <label for="announcement_description">Announcement Description</label>
              <textarea name="announcement_description" class="form-control" rows="4" required></textarea>
            </div>
            <input type="hidden" name="created_by" value="<?php echo $user['emp_id']; ?>">
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            <button type="submit" name="save_announcement" class="btn btn-primary">Save Announcement</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <?php include 'includes/footer.php'; ?>
  <?php include 'includes/transaction_modal.php'; ?>
</div>
<?php include 'includes/scripts.php'; ?>
<script>
$(function(){
    $('#catlist').on('change', function(){
    if($(this).val() == 0){
      window.location = 'subject.php';
    }
    else{
      window.location = 'subject.php?category='+$(this).val();
    }
    
  });

  $(document).on('click', '.edit', function(e){
    e.preventDefault();
    $('#edit').modal('show');
    var id = $(this).data('id');
    getRow(id);
  });

  $(document).on('click', '.edit', function(e){
    e.preventDefault();
    $('#delete').modal('show');
    var id = $(this).data('id');
    getRow(id);
  });
});

function getRow(id){
  $.ajax({
    type: 'POST',
    url: 'book_row.php',
    data: {id:id},
    dataType: 'json',
    success: function(response){
      $('.bookid').val(response.bookid);
      $('#edit_isbn').val(response.isbn);
      $('#edit_title').val(response.title);
      $('#catselect').val(response.category_id).html(response.name);
      $('#edit_author').val(response.author);
      $('#edit_publisher').val(response.publisher);
      $('#datepicker_edit').val(response.publish_date);
      $('#del_book').html(response.title);
    }
  });
}
</script>
</body>
</html>
