<?php include 'includes/session.php'; ?>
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

            <div class="cfc-card">
              <div class="cfc-card-header text-center">
                <img src="../images/cronasia_logo.png" alt="Cronasia Logo" class="cfc-card-logo">
                <h2 class="cfc-card-title">Data Privacy Agreement</h2>
                <p class="cfc-card-subtitle">
                  Authorized Access and Confidentiality Acknowledgment
                </p>
              </div>

              <div class="cfc-card-body">
                <p>
                  Welcome to the <strong>CFC HRIS Admin Portal</strong>. As an authorized user,
                  you may access employee records and other confidential institutional information.
                </p>

                <p>
                  By proceeding, you acknowledge your responsibility to protect personal and sensitive
                  data accessed through this system in accordance with the
                  <strong>Data Privacy Act of 2012 (Republic Act No. 10173)</strong>.
                </p>

                <div class="cfc-highlight-box">
                  <h4><i class="fa fa-shield"></i> You agree to:</h4>
                  <ul class="cfc-list">
                    <li>Access employee information only for official and authorized purposes</li>
                    <li>Maintain the confidentiality of all employee and institutional records</li>
                    <li>Refrain from unauthorized disclosure, sharing, copying, or misuse of data</li>
                    <li>Use the system only within the scope of your assigned role and responsibilities</li>
                    <li>Comply with institutional privacy, security, and records management policies</li>
                  </ul>
                </div>

                <p>
                  Unauthorized use, disclosure, or mishandling of personal data may result in
                  administrative sanctions and other legal consequences.
                </p>

                <form method="POST" action="privacy_consent_save.php" style="margin-top:25px;">
                  <div class="checkbox cfc-checkbox">
                    <label>
                      <input type="checkbox" name="agree" required>
                      I have read, understood, and agree to this Data Privacy Agreement.
                    </label>
                  </div>

                  <div class="text-center" style="margin-top:25px;">
                    <button type="submit" class="btn cfc-btn-primary">
                      <i class="fa fa-check-circle"></i> Accept and Continue
                    </button>
                    <a href="logout.php" class="btn cfc-btn-default">
                      <i class="fa fa-sign-out"></i> Cancel / Logout
                    </a>
                  </div>
                </form>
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

  .cfc-highlight-box{
    margin:18px 0;
    padding:16px 18px;
    background:#fff8e8;
    border:1px solid #f3d9a4;
    border-left:5px solid #e10600;
    border-radius:10px;
  }

  .cfc-highlight-box h4{
    margin-top:0;
    margin-bottom:12px;
    color:#b30000;
    font-weight:700;
  }

  .cfc-list{
    padding-left:20px;
    margin-bottom:0;
  }

  .cfc-list li{
    margin-bottom:8px;
  }

  .cfc-checkbox{
    padding:14px 16px;
    background:#fafafa;
    border:1px solid #eee;
    border-radius:8px;
  }

  .cfc-checkbox label{
    font-weight:normal;
    margin:0;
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

  .cfc-btn-default{
    background:#f4f4f4;
    color:#333;
    border:1px solid #ddd;
    border-radius:6px;
    padding:10px 18px;
    font-weight:600;
    margin-left:8px;
  }

  .cfc-btn-default:hover,
  .cfc-btn-default:focus{
    background:#e9e9e9;
    color:#222;
  }

  @media (max-width: 480px){
    .cfc-card-body{
      padding:20px;
      font-size:14px;
    }

    .cfc-card-title{
      font-size:24px;
    }

    .cfc-btn-default{
      margin-left:0;
      margin-top:10px;
    }
  }
</style>

</body>
</html>