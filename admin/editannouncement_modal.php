<?php
include 'includes/session.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $class_id = intval($_GET['cid']);
    $p_id = intval($_GET['pid']);

    $stmt = $conn->prepare("SELECT * FROM tbl_class_announcements WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $announcement = $result->fetch_assoc();
    $stmt->close();
}
?>

<div class="modal-dialog">
  <div class="modal-content">
    <div class="modal-header ">
      <button type="button" class="close" data-dismiss="modal" style="color:white;">&times;</button>
      <h4 class="modal-title"><b>Edit Announcement</b></h4>
    </div>

 
    <form class="form-horizontal" method="POST" action="editannouncement.php">
      <div class="modal-body">
        <?php if ($announcement): ?>
          <input type="hidden" name="id" value="<?php echo $announcement['id']; ?>">
          <input type="hidden" name="class_id" value="<?php echo $class_id; ?>">
          <input type="hidden" name="period_id" value="<?php echo $p_id; ?>">

         
          <div class="form-group">
            <label class="col-sm-3 control-label">Title</label>
            <div class="col-sm-9">
              <input type="text" name="title" class="form-control" 
                     value="<?php echo htmlspecialchars($announcement['title']); ?>" required>
            </div>
          </div>

         
          <div class="form-group">
            <label class="col-sm-3 control-label">Details</label>
            <div class="col-sm-9">
              <textarea name="content" class="form-control" rows="4" required><?php 
                echo htmlspecialchars($announcement['content']); ?></textarea>
            </div>
          </div>

          
          <div class="form-group">
            <label class="col-sm-3 control-label">Date Posted</label>
            <div class="col-sm-9">
              <input type="text" class="form-control" value="<?php echo $announcement['date_posted']; ?>" readonly>
            </div>
          </div>

        <?php else: ?>
          <p class="text-danger text-center">Announcement not found.</p>
        <?php endif; ?>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal">
          <i class="fa fa-close"></i> Cancel
        </button>
        <button type="submit" name="update" class="btn btn-primary btn-flat">
          <i class="fa fa-save"></i> Save Changes
        </button>
      </div>
    </form>
    
  </div>
</div>
