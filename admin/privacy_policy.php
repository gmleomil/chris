<?php include 'includes/header.php'; ?>

<body class="hold-transition layout-top-nav cfc-privacy-page">
<div class="wrapper">

  <header class="main-header">
    <nav class="navbar navbar-static-top cfc-navbar">
      <div class="container">
        <div class="navbar-header">
          <span class="navbar-brand cfc-brand">
            <img src="../images/cronasia_logo.png" alt="Cronasia Logo" class="cfc-brand-logo">
            <b>CFC HRIS</b> ADMIN
          </span>
        </div>
      </div>
    </nav>
  </header>

  <div class="content-wrapper cfc-content-wrapper">
    <div class="container">

      <section class="content" style="padding-top:25px;">
        <div class="row">
          <div class="col-md-10 col-md-offset-1 col-lg-8 col-lg-offset-2">

            <div class="cfc-card">
              <div class="cfc-card-header text-center">
                <img src="../images/cronasia_logo.png" alt="Cronasia Logo" class="cfc-card-logo">
                <h2 class="cfc-card-title">Data Privacy Policy</h2>
                <p class="cfc-card-subtitle">
                  Cronasia Foundation College, Inc. Human Resource Information System
                </p>
              </div>

              <div class="cfc-card-body">

                <div class="cfc-section">
                  <h4><i class="fa fa-database"></i> Personal Data Collected</h4>
                  <p>
                    The CFC HRIS may collect, store, and process employee information such as personal
                    details, contact information, attendance records, leave transactions, payroll data,
                    employment records, uploaded documents, and other related HR information necessary
                    for lawful institutional operations.
                  </p>
                </div>

                <div class="cfc-section">
                  <h4><i class="fa fa-briefcase"></i> Purpose of Processing</h4>
                  <p>
                    Personal data is processed strictly for legitimate and authorized purposes, including
                    employee management, attendance monitoring, payroll processing, leave administration,
                    compliance documentation, reporting, and other official human resource and administrative
                    functions.
                  </p>
                </div>

                <div class="cfc-section">
                  <h4><i class="fa fa-lock"></i> Data Protection Measures</h4>
                  <p>
                    The institution implements reasonable organizational, technical, and physical security
                    measures to protect personal data against unauthorized access, disclosure, misuse,
                    alteration, or destruction. Access is limited only to authorized users based on their
                    assigned roles and responsibilities.
                  </p>
                </div>

                <div class="cfc-section">
                  <h4><i class="fa fa-user-secret"></i> Responsibilities of Authorized Users</h4>
                  <p>
                    Authorized HRIS users, especially administrators and staff with elevated access, are
                    required to maintain confidentiality, use data only for official purposes, and comply
                    with applicable institutional rules and the Data Privacy Act of 2012.
                  </p>
                </div>

                <div class="cfc-section">
                  <h4><i class="fa fa-gavel"></i> Compliance</h4>
                  <p>
                    By accessing and using the CFC HRIS, users acknowledge their duty to protect employee
                    information and to uphold privacy, confidentiality, and responsible data handling at
                    all times.
                  </p>
                </div>

                <div class="text-center" style="margin-top:28px;">
                  <a href="index.php" class="btn cfc-btn-primary">
                    <i class="fa fa-arrow-left"></i> Back to Login
                  </a>
                </div>

              </div>
            </div>

          </div>
        </div>
      </section>

    </div>
  </div>

</div>

<style>
  .cfc-privacy-page{
    background: linear-gradient(135deg, #ffffff 0%, #fff7c7 45%, #ffe9e9 100%) !important;
    min-height:100vh;
  }

  .cfc-navbar{
    background: linear-gradient(90deg, #c40000, #e10600) !important;
    border:none !important;
  }

  .cfc-brand{
    color:#fff !important;
    font-weight:700;
    display:flex;
    align-items:center;
    gap:8px;
  }

  .cfc-brand-logo{
    width:28px;
    height:28px;
    border-radius:50%;
    background:#fff;
    padding:2px;
    object-fit:contain;
  }

  .cfc-content-wrapper{
    background:transparent !important;
    min-height:calc(100vh - 50px);
  }

  .cfc-card{
    background:#fff;
    border-radius:14px;
    box-shadow:0 10px 30px rgba(0,0,0,0.12);
    overflow:hidden;
    border-top:5px solid #e10600;
  }

  .cfc-card-header{
    padding:28px 25px 18px;
    background:linear-gradient(180deg, #fffdf7 0%, #ffffff 100%);
    border-bottom:1px solid #f1f1f1;
  }

  .cfc-card-logo{
    width:84px;
    height:84px;
    object-fit:contain;
    border-radius:50%;
    background:#fff;
    padding:4px;
    box-shadow:0 4px 12px rgba(0,0,0,0.10);
    margin-bottom:12px;
  }

  .cfc-card-title{
    margin:0;
    color:#b30000;
    font-weight:700;
  }

  .cfc-card-subtitle{
    margin-top:8px;
    color:#666;
    font-size:14px;
  }

  .cfc-card-body{
    padding:28px;
    font-size:15px;
    line-height:1.8;
    color:#333;
  }

  .cfc-section{
    margin-bottom:18px;
    padding:14px 16px;
    background:#fafafa;
    border:1px solid #efefef;
    border-radius:10px;
  }

  .cfc-section h4{
    margin-top:0;
    margin-bottom:10px;
    color:#b30000;
    font-weight:700;
  }

  .cfc-btn-primary{
    background: linear-gradient(90deg, #c40000, #e10600);
    color:#fff;
    border:none;
    border-radius:6px;
    padding:10px 18px;
    font-weight:600;
  }

  .cfc-btn-primary:hover,
  .cfc-btn-primary:focus{
    color:#fff;
    background: linear-gradient(90deg, #990000, #c40000);
  }

  @media (max-width: 480px){
    .cfc-card-body{
      padding:20px;
      font-size:14px;
    }

    .cfc-card-title{
      font-size:24px;
    }
  }
</style>

</body>
</html>