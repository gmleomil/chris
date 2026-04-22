<?php include 'includes/session.php'; ?>
<?php include 'includes/header.php'; ?>

<style>
.policy-page{
  background: linear-gradient(135deg, #ffffff 0%, #fff7c7 45%, #ffe9e9 100%);
  min-height:100vh;
}

.policy-wrap{
  max-width: 950px;
  margin: 30px auto;
}

.policy-box{
  background:#fff;
  border-top:5px solid #e10600;
  border-radius:14px;
  box-shadow:0 10px 30px rgba(0,0,0,.10);
  overflow:hidden;
}

.policy-header{
  padding:28px 25px 18px;
  background:linear-gradient(180deg, #fffdf7 0%, #ffffff 100%);
  border-bottom:1px solid #f1f1f1;
  text-align:center;
}

.policy-logo{
  width:84px;
  height:84px;
  object-fit:contain;
  border-radius:50%;
  background:#fff;
  padding:4px;
  box-shadow:0 4px 12px rgba(0,0,0,.10);
  margin-bottom:12px;
}

.policy-title{
  color:#b30000;
  font-weight:700;
  margin:0;
}

.policy-subtitle{
  color:#666;
  font-size:14px;
  margin-top:8px;
}

.policy-body{
  padding:28px;
  line-height:1.8;
  font-size:15px;
  color:#333;
}

.policy-section{
  margin-bottom:18px;
  padding:14px 16px;
  background:#fafafa;
  border:1px solid #efefef;
  border-radius:10px;
}

.policy-section h4{
  margin-top:0;
  margin-bottom:10px;
  color:#b30000;
  font-weight:700;
}

.policy-btn{
  background: linear-gradient(90deg, #c40000, #e10600);
  color:#fff !important;
  border:none;
  border-radius:6px;
  padding:10px 18px;
  font-weight:600;
  display:inline-block;
  text-decoration:none !important;
}

.policy-btn:hover,
.policy-btn:focus{
  color:#fff !important;
  background: linear-gradient(90deg, #990000, #c40000);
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
  .policy-body{
    padding:20px;
    font-size:14px;
  }

  .policy-title{
    font-size:24px;
  }

  .policy-logo{
    width:74px;
    height:74px;
  }
}
</style>

<body class="hold-transition layout-top-nav policy-page">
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
      <div class="policy-wrap">

        <div class="policy-box">

          <div class="policy-header">
            <img src="ggggg.png" alt="Cronasia Logo" class="policy-logo">
            <h2 class="policy-title">Data Privacy Policy</h2>
            <p class="policy-subtitle">
              Cronasia Foundation College, Inc. Human Resource Information System
            </p>
          </div>

          <div class="policy-body">

            <div class="policy-section">
              <h4><i class="fa fa-database"></i> Personal Data Collected</h4>
              <p>
                The CFCI HRIS may collect, store, and process employee information such as personal
                profile details, contact information, attendance records, leave transactions,
                payroll-related data, uploaded employment documents, and other records necessary
                for legitimate human resource and institutional operations.
              </p>
            </div>

            <div class="policy-section">
              <h4><i class="fa fa-briefcase"></i> Purpose of Processing</h4>
              <p>
                Personal data is processed strictly for lawful and authorized purposes, including
                employee record management, attendance monitoring, payroll preparation, leave
                administration, document compliance, reporting, and other official HR-related
                functions of the institution.
              </p>
            </div>

            <div class="policy-section">
              <h4><i class="fa fa-lock"></i> Data Protection Measures</h4>
              <p>
                Cronasia Foundation College, Inc. implements reasonable organizational, technical,
                and physical security measures to protect personal data against unauthorized access,
                disclosure, alteration, misuse, loss, or destruction.
              </p>
            </div>

            <div class="policy-section">
              <h4><i class="fa fa-users"></i> Authorized Access</h4>
              <p>
                Access to employee personal data is limited only to authorized HR, administrative,
                finance, and management personnel who require such information in the performance
                of their official duties and responsibilities.
              </p>
            </div>

            <div class="policy-section">
              <h4><i class="fa fa-gavel"></i> Consent and Acknowledgment</h4>
              <p>
                By accessing and using the CFCI HRIS, employees acknowledge and agree to the
                collection, storage, and processing of their personal data for legitimate
                employment-related and institutional purposes in accordance with the
                Data Privacy Act of 2012.
              </p>
            </div>

            <div class="text-center" style="margin-top:28px;">
              <a href="emp_login.php" class="policy-btn">
                <i class="fa fa-arrow-left"></i> Back to Login
              </a>
            </div>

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