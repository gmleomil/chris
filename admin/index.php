<?php
	session_start();
	if(isset($_SESSION['admin'])){
		header('location:home.php');
		exit();
	}
?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition login-page cfc-login-page">

<div class="login-box cfc-login-box">
  
  <div class="login-logo cfc-login-logo-wrap">
    <img src="../images/cronasia_logo.png" alt="Cronasia Logo" class="cfc-login-logo-img">
    <div class="cfc-login-title"><b>CFC HRIS</b> ADMIN</div>
    <div class="cfc-login-subtitle">Cronasia Foundation College, Inc.</div>
  </div>

  <div class="login-box-body cfc-login-box-body">
    <p class="login-box-msg">Sign in to start your session</p>

    <form action="login.php" method="POST" id="adminLoginForm" autocomplete="off">
      <div class="form-group has-feedback">
        <input type="text" class="form-control cfc-input" name="username" placeholder="Enter Username" required autofocus>
        <span class="glyphicon glyphicon-user form-control-feedback"></span>
      </div>

      <div class="form-group has-feedback">
        <input type="password" class="form-control cfc-input" name="password" placeholder="Enter Password" required>
        <span class="glyphicon glyphicon-lock form-control-feedback"></span>
      </div>

      <div class="cfc-privacy-box">
        <label class="cfc-privacy-label">
          <input type="checkbox" id="privacy_check">
          I acknowledge and agree to the
          <a href="privacy_policy.php" target="_blank">Data Privacy Agreement</a>.
        </label>
        <div class="cfc-privacy-note">
          By signing in, you acknowledge your responsibility to access and process employee data
          only for authorized HR, payroll, and administrative purposes in accordance with the
          Data Privacy Act of 2012.
        </div>
      </div>

      <div class="row">
        <div class="col-xs-12">
          <button type="submit" class="btn btn-primary btn-block btn-flat cfc-login-btn" name="login" id="loginBtn" disabled>
            <i class="fa fa-sign-in"></i> Sign In
          </button>
        </div>
      </div>
    </form>
  </div>

  <?php
    if(isset($_SESSION['error'])){
      echo "
        <div class='callout callout-danger text-center mt20 cfc-login-alert'>
          <p>".$_SESSION['error']."</p>
        </div>
      ";
      unset($_SESSION['error']);
    }
  ?>
</div>

<style>
  .cfc-login-page{
    background: linear-gradient(135deg, #ffffff 0%, #fff7c7 45%, #ffe9e9 100%) !important;
  }

  .cfc-login-box{
    width: 400px;
    max-width: 92%;
  }

  .cfc-login-logo-wrap{
    text-align:center;
    margin-bottom:18px;
  }

  .cfc-login-logo-img{
    width:90px;
    height:90px;
    object-fit:contain;
    border-radius:50%;
    background:#fff;
    padding:4px;
    box-shadow:0 4px 12px rgba(0,0,0,0.10);
    margin-bottom:10px;
  }

  .cfc-login-title{
    font-size:30px;
    font-weight:700;
    color:#b30000;
    line-height:1.2;
  }

  .cfc-login-subtitle{
    font-size:14px;
    color:#666;
    margin-top:4px;
  }

  .cfc-login-box-body{
    border-top:5px solid #e10600;
    border-radius:10px;
    box-shadow:0 8px 24px rgba(0,0,0,0.12);
    padding:28px 25px 25px 25px;
    background:#fff;
  }

  .cfc-login-box-body .login-box-msg{
    color:#444;
    font-size:15px;
    margin-bottom:20px;
  }

  .cfc-input{
    height:44px;
    border-radius:6px !important;
    border:1px solid #ddd;
    box-shadow:none !important;
  }

  .cfc-input:focus{
    border-color:#e10600 !important;
    box-shadow:none !important;
  }

  .cfc-login-btn{
    background: linear-gradient(90deg, #c40000, #e10600) !important;
    border:none !important;
    border-radius:6px !important;
    height:44px;
    font-size:16px;
    font-weight:600;
  }

  .cfc-login-btn:hover,
  .cfc-login-btn:focus{
    background: linear-gradient(90deg, #990000, #c40000) !important;
  }

  .cfc-login-btn[disabled],
  .cfc-login-btn[disabled]:hover,
  .cfc-login-btn[disabled]:focus{
    opacity:.65;
    cursor:not-allowed;
    background: linear-gradient(90deg, #c40000, #e10600) !important;
  }

  .cfc-privacy-box{
    margin:8px 0 16px 0;
    padding:12px 14px;
    background:#fff8e8;
    border:1px solid #f3d9a4;
    border-radius:8px;
    font-size:13px;
    line-height:1.5;
  }

  .cfc-privacy-label{
    font-weight:normal;
    margin:0;
    display:block;
    color:#333;
  }

  .cfc-privacy-note{
    margin-top:8px;
    font-size:12px;
    color:#666;
  }

  .cfc-login-alert{
    margin-top:15px;
    border-radius:8px;
  }

  @media (max-width: 480px){
    .cfc-login-title{
      font-size:24px;
    }

    .cfc-login-logo-img{
      width:80px;
      height:80px;
    }

    .cfc-login-box-body{
      padding:22px 18px;
    }
  }
</style>

<?php include 'includes/scripts.php' ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var privacyCheck = document.getElementById('privacy_check');
  var loginBtn = document.getElementById('loginBtn');
  var loginForm = document.getElementById('adminLoginForm');

  function toggleLoginButton() {
    loginBtn.disabled = !privacyCheck.checked;
  }

  privacyCheck.addEventListener('change', toggleLoginButton);

  loginForm.addEventListener('submit', function(e){
    if(!privacyCheck.checked){
      e.preventDefault();
      alert('Please agree to the Data Privacy Agreement before signing in.');
      return false;
    }
  });

  toggleLoginButton();
});
</script>

</body>
</html>