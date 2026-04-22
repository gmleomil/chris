<?php
    session_start();
    if(isset($_SESSION['Message-Alert'])){
        $message = $_SESSION['Message-Alert'];
        unset($_SESSION['Message-Alert']);
        echo json_encode($message);
    }
?>