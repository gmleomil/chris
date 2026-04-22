<?php include 'includes/session.php'; ?>
<?php include 'includes/header.php'; ?>

<style>
/* ===== BACKGROUND ===== */
.login-page-bg{
  background: linear-gradient(135deg, #ffffff, #fff7c7, #ffe9e9);
  min-height:100vh;
}

/* ===== NAVBAR ===== */
.navbar{
  background: linear-gradient(90deg, #c40000, #e10600) !important;
  border:none !important;
}

.navbar-brand{
  color:#fff !important;
  font-weight:600;
  display:flex;
  align-items:center;
  gap:8px;
}

.navbar-brand img{
  width:28px;
  height:28px;
  border-radius:50%;
  background:#fff;
  padding:2px;
}

/* ===== LOGIN WRAP ===== */
.login-wrap{
  max-width:460px;
  margin:60px auto;
}

/* ===== CARD ===== */
.login-box-body{
  border-radius:12px;
  box-shadow:0 10px 30px rgba(0,0,0,0.08);
  border-top:5px solid #e10600;
  padding:25px;
  background:#fff;
}

/* ===== LOGO ===== */
.login-logo img{
  width:90px;
  margin-bottom:10px;
}

/* ===== TITLE ===== */
.login-title{
  font-weight:600;
  color:#b30000;
  margin-bottom:10px;
}

/* ===== INPUT ===== */
.form-control{
  border-radius:6px;
}

.form-control:focus{
  border-color:#e10600;
  box-shadow:none;
}

/* ===== BUTTON ===== */
.btn-primary{
  background: linear-gradient(90deg, #c40000, #e10600);
  border:none;
  border-radius:6px;
  font-weight:600;
}

.btn-primary:hover{
  background: linear-gradient(90deg, #990000, #c40000);
}

.btn-primary[disabled],
.btn-primary[disabled]:hover,
.btn-primary.disabled,
.btn-primary.disabled:hover{
  opacity:.65;
  cursor:not-allowed;
  background: linear-gradient(90deg, #c40000, #e10600);
}

/* ===== LINKS ===== */
a{
  color:#c40000;
}
a:hover{
  color:#990000;
  text-decoration:none;
}

/* ===== PRIVACY BOX ===== */
.privacy-box{
  margin-top:10px;
  margin-bottom:15px;
  padding:12px 14px;
  background:#fff8e8;
  border:1px solid #f3d9a4;
  border-radius:8px;
  font-size:13px;
  line-height:1.5;
}

.privacy-box label{
  font-weight:normal;
  margin:0;
  display:block;
}

.privacy-note{
  font-size:12px;
  color:#666;
  margin-top:8px;
}
</style>

<body class="hold-transition layout-top-nav login-page-bg">
<div class="wrapper">

<header class="main-header">
  <nav class="navbar navbar-static-top">
    <div class="container">
      <div class="navbar-header">
        <span class="navbar-brand">
          <img src="ggggg.png" alt="Cronasia Logo">
          <b>CFCI</b> HRIS
        </span>
      </div>
    </div>
  </nav>
</header>

<div class="content-wrapper" style="background:transparent;">
  <div class="container">

    <section class="content">
      <div class="login-wrap">

        <?php
          if(isset($_SESSION['error'])){
            echo "<div class='alert alert-danger'>".$_SESSION['error']."</div>";
            unset($_SESSION['error']);
          }
          if(isset($_SESSION['success'])){
            echo "<div class='alert alert-success'>".$_SESSION['success']."</div>";
            unset($_SESSION['success']);
          }
        ?>

        <div class="login-box-body">

          <div class="text-center login-logo">
            <img src="ggggg.png" alt="Cronasia Logo">
            <h4 class="login-title">Employee Portal</h4>
            <p style="margin-bottom:15px;">Sign in to continue</p>
          </div>

          <form action="employee_login.php" method="POST" autocomplete="off" id="employeeLoginForm">

            <div class="form-group has-feedback">
              <input type="text" class="form-control" name="username"
                     placeholder="Employee Code or Email" required>
              <span class="glyphicon glyphicon-user form-control-feedback"></span>
            </div>

            <div class="form-group has-feedback">
              <input type="password" class="form-control" name="password"
                     placeholder="Password" required>
              <span class="glyphicon glyphicon-lock form-control-feedback"></span>
            </div>

            <div class="privacy-box">
              <label>
                <input type="checkbox" id="privacy_check">
                I have read and agree to the
                <a href="privacy_policy.php" target="_blank">Data Privacy Agreement</a>.
              </label>
              <div class="privacy-note">
                By signing in, you acknowledge that your personal data may be processed for attendance,
                leave, payroll, and other official HR transactions of CFCI.
              </div>
            </div>

            <div class="row">
              <div class="col-xs-5">
                <button type="submit" class="btn btn-primary btn-block" id="loginBtn" disabled>
                  Sign In
                </button>
              </div>
            </div>

          </form>

          <hr>

          <p class="text-muted text-center" style="font-size:12px;">
            Use your Employee Code (e.g., CFCI-0001) or registered email
          </p>

        </div>

      </div>
    </section>

  </div>
</div>

<?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var privacyCheck = document.getElementById('privacy_check');
  var loginBtn = document.getElementById('loginBtn');
  var loginForm = document.getElementById('employeeLoginForm');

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