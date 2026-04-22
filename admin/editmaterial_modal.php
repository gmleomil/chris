<?php
include 'includes/session.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $class_id = intval($_GET['cid']);
    $p_id = intval($_GET['pid']);

    $stmt = $conn->prepare("SELECT * FROM tbl_material WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $material = $result->fetch_assoc();
    $stmt->close();
}
?>

<div class="modal-dialog modal-lg">
  <div class="modal-content">
    <div class="modal-header bg-primary text-white">
      <button type="button" class="close" data-dismiss="modal" style="color:white;">&times;</button>
      <h4 class="modal-title"><b>Edit Material</b></h4>
    </div>

    <form class="form-horizontal" method="POST" action="editmaterial.php" enctype="multipart/form-data">
      <div class="modal-body">
        <?php if ($material): ?>
          <input type="hidden" name="id" value="<?php echo $material['id']; ?>">
          <input type="hidden" name="class_id" value="<?php echo $class_id; ?>">
          <input type="hidden" name="period_id" value="<?php echo $p_id; ?>">
          <input type="hidden" name="old_file" value="<?php echo htmlspecialchars($material['materialLoc']); ?>">

          <div class="form-group">
            <label class="col-sm-3 control-label">Material Name</label>
            <div class="col-sm-9">
              <input type="text" name="materialName" class="form-control" 
                     value="<?php echo htmlspecialchars($material['materialName']); ?>" required>
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-3 control-label">Current File</label>
            <div class="col-sm-9">
              <?php 
                $filePath = $material['materialLoc'];
                if (!empty($filePath) && file_exists($filePath)):
                  $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
              ?>
                <div class="well" style="background:#f9f9f9;padding:10px;">
                  <p><strong>File:</strong> <?php echo basename($filePath); ?></p>
                  <?php if (in_array($ext, ['jpg','jpeg','png','gif'])): ?>
                    <img src="<?php echo $filePath; ?>" alt="Preview" 
                         style="max-width:100%; border:1px solid #ccc; border-radius:5px;">
                  <?php elseif ($ext == 'pdf'): ?>
                    <iframe src="<?php echo $filePath; ?>" width="100%" height="400px" 
                            style="border:1px solid #ccc;border-radius:5px;"></iframe>
                  <?php elseif (in_array($ext, ['mp4','webm'])): ?>
                    <video controls width="100%" style="border-radius:5px;">
                      <source src="<?php echo $filePath; ?>" type="video/<?php echo $ext; ?>">
                      Your browser does not support the video tag.
                    </video>
                  <?php else: ?>
                    <p class="text-muted"><i class="fa fa-file"></i> Preview not available. 
                      <a href="<?php echo $filePath; ?>" target="_blank">Open file</a></p>
                  <?php endif; ?>
                </div>
              <?php else: ?>
                <p class="text-muted">No file uploaded for this material.</p>
              <?php endif; ?>
            </div>
          </div>

      
          <div class="form-group">
            <label class="col-sm-3 control-label">Replace File</label>
            <div class="col-sm-9">
              <input type="file" name="new_file" class="form-control" 
                     accept=".pdf,.doc,.docx,.ppt,.pptx,.zip,.rar,.jpg,.png,.mp4">
              <small class="text-muted">Leave empty if you don't want to replace the file.</small>
            </div>
          </div>

        <?php else: ?>
          <p class="text-danger text-center">Material not found.</p>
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
