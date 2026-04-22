<?php include 'includes/session.php'; ?>
<?php
  $catid = 0;
  $where = '';
  if(isset($_GET['category'])){
    $catid = $_GET['category'];
    $where = 'WHERE books.category_id = '.$catid;
  }

?>
<?php $uid = $user['emp_id']; ?>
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
        Announcements
      </h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Announcements</li>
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
            <div class="box-body">
               <!-- Button to open the modal for creating an announcement -->
               <button class="btn btn-primary" data-toggle="modal" data-target="#createAnnouncementModal">Create Announcement</button>

               <!-- Table displaying the announcements -->
               <table class="table table-bordered">
                  <thead>
                    <tr>
                      <th>ID</th>
                      <th>Title</th>
                      <th>Date Posted</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                      // Fetch announcements
                      $sql = "SELECT * FROM tbl_announcements ORDER BY date DESC";
                      $query = $conn->query($sql);
                      
                      if ($query->num_rows > 0) {
                        // Display announcements if available
                        while ($row = $query->fetch_assoc()) {
                          echo "<tr>
                                  <td>" . $row['id'] . "</td>
                                  <td>" . $row['title'] . "</td>
                                  <td>" . $row['date'] . "</td>
                                  <td>
                                    <button class='btn btn-warning edit' data-id='" . $row['id'] . "' data-toggle='modal' data-target='#editAnnouncementModal'>Edit</button>
                                    <form action='delete_announcement.php' method='POST' style='display:inline'>
                                      <input type='hidden' name='id' value='" . $row['id'] . "'>
                                      <button type='submit' class='btn btn-danger' onclick='return confirm(\"Are you sure you want to delete this announcement?\")'>Delete</button>
                                    </form>
                                  </td>
                                </tr>";
                        }
                      } else {
                        // If no announcements are available
                        echo "<tr><td colspan='4' class='text-center'>No Announcements Available</td></tr>";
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
  
  <!-- Create Announcement Modal -->
  <div class="modal fade" id="createAnnouncementModal" tabindex="-1" role="dialog" aria-labelledby="createAnnouncementModalLabel">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="createAnnouncementModalLabel">Create Announcement</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <form method="POST" action="create_announcement.php">
            <div class="form-group">
                <label for="announcement_title">Title</label>
                <input type="text" class="form-control" name="announcement_title" id="announcement_title" required>
            </div>
            <div class="form-group">
                <label for="announcement_date">Date</label>
                <input type="date" class="form-control" name="announcement_date" id="announcement_date" required>
            </div>
            <div class="form-group">
                <label for="announcement_content">Content</label>
                <textarea class="form-control" name="announcement_content" id="announcement_content" rows="5" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Post Announcement</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Edit Announcement Modal -->
  <div class="modal fade" id="editAnnouncementModal" tabindex="-1" role="dialog" aria-labelledby="editAnnouncementModalLabel">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="editAnnouncementModalLabel">Edit Announcement</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <form method="POST" action="edit_announcement.php">
            <input type="hidden" name="id" id="edit_announcement_id">
            <div class="form-group">
                <label for="edit_announcement_title">Title</label>
                <input type="text" class="form-control" name="announcement_title" id="edit_announcement_title" required>
            </div>
            <div class="form-group">
                <label for="edit_announcement_date">Date</label>
                <input type="date" class="form-control" name="announcement_date" id="edit_announcement_date" required>
            </div>
            <div class="form-group">
                <label for="edit_announcement_content">Content</label>
                <textarea class="form-control" name="announcement_content" id="edit_announcement_content" rows="5" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Update Announcement</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <?php include 'includes/footer.php'; ?>
  <?php include 'includes/transaction_modal.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>

<script>
// When the Edit button is clicked, fetch the announcement data via AJAX
$(document).on('click', '.edit', function() {
  var id = $(this).data('id');  // Get the ID of the selected announcement

  // Make an AJAX request to fetch the announcement data by ID
  $.ajax({
    type: 'POST',
    url: 'get_announcement.php',  // This file fetches announcement data based on ID
    data: {id: id},
    dataType: 'json',
    success: function(response) {
      // If the data is found, populate the modal fields
      if (response) {
        $('#edit_announcement_id').val(response.id); // Set the hidden ID field
        $('#edit_announcement_title').val(response.title); // Set the title
        $('#edit_announcement_date').val(response.date); // Set the date
        $('#edit_announcement_content').val(response.content); // Set the content
      } else {
        alert('Error: Announcement not found!');
      }
    }
  });
});
</script>

</body>
</html>
