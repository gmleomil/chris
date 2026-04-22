<?php include 'includes/session.php'; ?>
<?php
include 'includes/header.php';
include 'includes/timezone.php';

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$ann_id = (int)($_GET['id'] ?? 0);
if($ann_id<=0){
  $_SESSION['error']="Invalid announcement.";
  header("Location: announcements.php"); exit;
}

$st = $conn->prepare("SELECT * FROM tbl_announcements WHERE ann_id=? LIMIT 1");
$st->bind_param("i",$ann_id);
$st->execute();
$ann = $st->get_result()->fetch_assoc();
$st->close();

if(!$ann){
  $_SESSION['error']="Announcement not found.";
  header("Location: announcements.php"); exit;
}

?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Announcement</h1>
    </section>

    <section class="content">

      <?php
        if(isset($_SESSION['error'])){
          echo "<div class='alert alert-danger'>".h($_SESSION['error'])."</div>";
          unset($_SESSION['error']);
        }
        if(isset($_SESSION['success'])){
          echo "<div class='alert alert-success'>".h($_SESSION['success'])."</div>";
          unset($_SESSION['success']);
        }
      ?>

      <div class="box">
        <div class="box-header with-border">
          <a class="btn btn-default" href="announcements.php"><i class="fa fa-arrow-left"></i> Back</a>
        </div>
        <div class="box-body">
          <h3 style="margin-top:0;"><strong><?=h($ann['ann_title'] ?? '')?></strong></h3>
          <p>
            <span class="label label-primary"><?=h($ann['ann_priority'] ?? 'NORMAL')?></span>
            <span class="label label-default"><?=h($ann['ann_status'] ?? 'DRAFT')?></span>
            <span class="pull-right"><?=h(date("Y-m-d H:i", strtotime($ann['ann_created_at'] ?? 'now')))?></span>
          </p>
          <hr>
          <div style="white-space:pre-wrap;"><?=h($ann['ann_body'] ?? '')?></div>

          <?php if(!empty($ann['attachment_path'])): ?>
            <hr>
            <p>
              <strong>Attachment:</strong>
              <a href="<?=h($ann['attachment_path'])?>" target="_blank">
                <?=h(basename($ann['attachment_path']))?>
              </a>
            </p>
          <?php endif; ?>
        </div>
      </div>

    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
</body>
</html>