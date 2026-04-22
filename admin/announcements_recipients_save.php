<?php
include 'includes/session.php';

$ann_id = (int)($_POST['ann_id'] ?? 0);
if($ann_id<=0){
  $_SESSION['error']="Invalid announcement.";
  header("Location: announcements.php"); exit;
}

$emp_ids = $_POST['emp_ids'] ?? [];
if(!is_array($emp_ids)) $emp_ids = [];

$conn->begin_transaction();
try{
  $del = $conn->prepare("DELETE FROM tbl_announcement_recipients WHERE ann_id=?");
  $del->bind_param("i",$ann_id);
  $del->execute();
  $del->close();

  if(count($emp_ids) > 0){
    $ins = $conn->prepare("INSERT INTO tbl_announcement_recipients (ann_id, emp_id) VALUES (?,?)");
    foreach($emp_ids as $eid){
      $eid = (int)$eid;
      if($eid<=0) continue;
      $ins->bind_param("ii",$ann_id,$eid);
      $ins->execute();
    }
    $ins->close();
  }

  $conn->commit();
  $_SESSION['success'] = "Recipients saved. (If none selected, it will be treated as ALL employees.)";
}catch(Exception $e){
  $conn->rollback();
  $_SESSION['error'] = "Failed to save recipients.";
}

header("Location: announcements.php");
exit;