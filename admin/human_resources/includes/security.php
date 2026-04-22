<?php
    if(!isset($_SESSION['user-login-approved'])){
        header("Location: login.php");
        exit;
    }
    else {
        if($_SESSION['user-login-approved'] != $_SESSION['user-Password']){
            header("Location: login.php");
            exit;
        }
    }
?>