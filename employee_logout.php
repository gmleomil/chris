<?php
  session_start();
  session_unset();
  session_destroy();

  header('location: emp_login.php');
  exit();
?>
