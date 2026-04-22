<?php
include 'includes/session.php';
include 'includes/header.php';

if (!isset($_SESSION['emp_id'])) {
    $_SESSION['error'] = 'Please log in first.';
    header('location: emp_login.php');
    exit();
}
?>

<style>
.privacy-page{
  background: linear-gradient(135deg, #ffffff 0%, #fff7c7 45%, #ffe9e9 100%);
  min-height:100vh;
}

.privacy-wrap{
  max-width: 950px;
  margin: 30px auto;
}

.privacy-box{
  background:#fff;
  border-top:5px solid #e10600;
  border-radius:14px;
  box-shadow:0 10px 30px rgba(0,0,0,.10);
  overflow:hidden;
}

.privacy-header{
  padding:28px 25px 18px;
  background:linear-gradient(180deg, #fffdf7 0%, #ffffff 100%);
  border-bottom:1px solid #f1f1f1;
  text-align:center;
}

.privacy-logo{
  width:84px;
  height:84px;
  object-fit:contain;
  border-radius:50%;
  background:#fff;
  padding:4px;
  box-shadow:0 4px 12px rgba(0,0,0,.10);
  margin-bottom:12px;
}

.privacy-title{
  color:#b30000;
  font-weight:700;
  margin:0;
}

.privacy-subtitle{
  color:#666;
  font-size:14px;
  margin-top:8px;
}

.privacy-body{
  padding:28px;
  line-height:1.8;
  font-size:15px;
  color:#333;
}

.privacy-highlight{
  margin:18px 0;
  padding:16px 18px;
  background:#fff8e8;
  border:1px solid #f3d9a4;
  border-left:5px solid #e10600;
  border-radius:10px;
}

.privacy-checkbox{
  padding:14px 16px;
  background:#fafafa;
  border:1px solid #eee;
  border-radius:8px;
}

.privacy-btn{
  background: linear-gradient(90deg, #c40000, #e10600);
  color:#fff !important;
  border:none;
  border-radius:6px;
  padding:10px 18px;
  font-weight:600;
}

.privacy-btn:hover{
  background: linear-gradient(90deg, #990000, #c40000);
}

.privacy-btn-default{
  background:#f4f4f4;
  border:1px solid #ddd;
  border-radius:6px;
  padding:10px 18px;
  font-weight:600;
  margin-left:8px;
}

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

@media (max-width: 480px){
  .privacy-body{
    padding:20px;
    font-size:14px;
  }

  .privacy-title{
    font-size:24px;
  }

  .privacy-logo{
    width:74px;
    height:74px;
  }
}
</style>

<body class="hold-transition layout-top-nav privacy-page">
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
      <div class="privacy-wrap">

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

        <div class="privacy-box">

          <div class="privacy-header">
            <img src="ggggg.png" class="privacy-logo">
            <h2 class="privacy-title">Data Privacy Agreement</h2>
            <p class="privacy-subtitle">
              Employee Consent for Data Processing
            </p>
          </div>

          <div class="privacy-body">

            <p>
              The CFCI HRIS collects and processes your personal data for legitimate human resource
              and institutional purposes such as employee record management, attendance monitoring,
              leave processing, payroll preparation, and compliance reporting.
            </p>

            <div class="privacy-highlight">
              <strong><i class="fa fa-shield"></i> Your data may include:</strong>
              <ul>
                <li>Personal and contact information</li>
                <li>Employment and attendance records</li>
                <li>Leave and payroll-related data</li>
                <li>Uploaded documents and credentials</li>
              </ul>
            </div>

            <p>
              Your information is handled only by authorized personnel and protected through
              appropriate security measures in accordance with the
              <strong>Data Privacy Act of 2012</strong>.
            </p>

            <p>
              By clicking <strong>I Agree</strong>, you confirm that you understand and consent to
              the collection and processing of your personal data within the HRIS.
            </p>

            <form method="POST" action="privacy_consent_save.php" style="margin-top:25px;">

              <div class="privacy-checkbox">
                <label>
                  <input type="checkbox" name="agree" value="1" required>
                  I have read and agree to the Data Privacy Agreement.
                </label>
              </div>

              <div class="text-center" style="margin-top:25px;">
                <button type="submit" class="privacy-btn">
                  <i class="fa fa-check-circle"></i> I Agree
                </button>

                <!-- ✅ UPDATED CANCEL BUTTON -->
                <a href="emp_login.php" class="privacy-btn-default">
                  <i class="fa fa-sign-out"></i> Cancel / Logout
                </a>
              </div>

            </form>

          </div>
        </div>

      </div>
    </section>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
</div>
<?php include 'includes/scripts.php'; ?>
</body>
</html>