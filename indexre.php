<?php
// Update this if your logo is stored in another folder
$logo = "images/cronasia_logo.png";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cronasia Foundation College HRIS</title>
  <style>
    :root{
      --primary-red:#e10600;
      --dark-red:#b30000;
      --gold:#f4e300;
      --black:#111111;
      --white:#ffffff;
      --gray:#f5f5f5;
      --text:#222222;
      --shadow:0 10px 25px rgba(0,0,0,0.15);
      --radius:18px;
    }

    *{
      margin:0;
      padding:0;
      box-sizing:border-box;
    }

    html{
      scroll-behavior:smooth;
    }

    body{
      font-family: Arial, Helvetica, sans-serif;
      background: linear-gradient(135deg, #fff 0%, #fff7c7 45%, #ffe9e9 100%);
      color:var(--text);
      min-height:100vh;
    }

    a{
      text-decoration:none;
    }

    .topbar{
      width:100%;
      background:var(--primary-red);
      color:var(--white);
      padding:14px 0;
      box-shadow:0 2px 8px rgba(0,0,0,0.12);
      position:sticky;
      top:0;
      z-index:1000;
    }

    .container{
      width:90%;
      max-width:1200px;
      margin:0 auto;
    }

    .topbar .wrap{
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:20px;
      flex-wrap:wrap;
    }

    .brand{
      display:flex;
      align-items:center;
      gap:14px;
    }

    .brand img{
      width:58px;
      height:58px;
      object-fit:contain;
      border-radius:50%;
      background:#fff;
      padding:3px;
    }

    .brand-text h1{
      font-size:22px;
      line-height:1.2;
      font-weight:700;
      margin-bottom:2px;
    }

    .brand-text p{
      font-size:13px;
      opacity:0.95;
    }

    .nav-actions{
      display:flex;
      gap:12px;
      flex-wrap:wrap;
      align-items:center;
    }

    .btn{
      display:inline-block;
      padding:12px 22px;
      border-radius:999px;
      font-weight:700;
      transition:0.25s ease;
      border:2px solid transparent;
      font-size:15px;
      cursor:pointer;
    }

    .btn-light{
      background:var(--white);
      color:var(--primary-red);
    }

    .btn-light:hover{
      background:#fff3f3;
      transform:translateY(-2px);
    }

    .btn-outline{
      background:transparent;
      color:var(--white);
      border-color:var(--white);
    }

    .btn-outline:hover{
      background:rgba(255,255,255,0.12);
      transform:translateY(-2px);
    }

    .btn-primary{
      background:var(--primary-red);
      color:var(--white);
    }

    .btn-primary:hover{
      background:var(--dark-red);
      transform:translateY(-2px);
    }

    .btn-secondary{
      background:var(--gold);
      color:var(--black);
    }

    .btn-secondary:hover{
      background:#fff36a;
      transform:translateY(-2px);
    }

    .hero{
      padding:70px 0 40px;
    }

    .hero-grid{
      display:grid;
      grid-template-columns:1.15fr 0.85fr;
      gap:35px;
      align-items:center;
    }

    .hero-text{
      background:rgba(255,255,255,0.72);
      backdrop-filter:blur(4px);
      padding:40px;
      border-radius:var(--radius);
      box-shadow:var(--shadow);
      border-left:8px solid var(--primary-red);
    }

    .hero-text .badge{
      display:inline-block;
      background:var(--gold);
      color:var(--black);
      font-weight:700;
      padding:8px 16px;
      border-radius:999px;
      margin-bottom:20px;
      font-size:14px;
    }

    .hero-text h2{
      font-size:48px;
      line-height:1.15;
      margin-bottom:18px;
      color:var(--dark-red);
    }

    .hero-text p{
      font-size:18px;
      line-height:1.7;
      margin-bottom:28px;
    }

    .hero-buttons{
      display:flex;
      flex-wrap:wrap;
      gap:14px;
      align-items:center;
    }

    .hero-card{
      background:var(--white);
      border-radius:28px;
      padding:35px;
      box-shadow:var(--shadow);
      text-align:center;
      border:4px solid var(--primary-red);
      position:relative;
      overflow:hidden;
    }

    .hero-card::before{
      content:"";
      position:absolute;
      top:-60px;
      right:-60px;
      width:180px;
      height:180px;
      background:rgba(244,227,0,0.25);
      border-radius:50%;
    }

    .hero-card::after{
      content:"";
      position:absolute;
      bottom:-60px;
      left:-60px;
      width:180px;
      height:180px;
      background:rgba(225,6,0,0.10);
      border-radius:50%;
    }

    .hero-card img{
      width:180px;
      max-width:100%;
      height:auto;
      margin-bottom:20px;
      position:relative;
      z-index:1;
    }

    .hero-card h3{
      font-size:28px;
      color:var(--dark-red);
      margin-bottom:10px;
      position:relative;
      z-index:1;
    }

    .hero-card p{
      font-size:16px;
      line-height:1.6;
      position:relative;
      z-index:1;
    }

    .section{
      padding:30px 0 70px;
    }

    .section-title{
      text-align:center;
      margin-bottom:35px;
    }

    .section-title h3{
      font-size:34px;
      color:var(--dark-red);
      margin-bottom:10px;
    }

    .section-title p{
      font-size:17px;
      color:#555;
    }

    .features{
      display:grid;
      grid-template-columns:repeat(4, 1fr);
      gap:22px;
    }

    .feature-card{
      background:var(--white);
      border-radius:20px;
      padding:28px 22px;
      box-shadow:0 8px 18px rgba(0,0,0,0.08);
      text-align:center;
      transition:0.25s ease;
      border-top:6px solid var(--gold);
    }

    .feature-card:hover{
      transform:translateY(-6px);
    }

    .feature-icon{
      width:64px;
      height:64px;
      margin:0 auto 16px;
      border-radius:50%;
      background:linear-gradient(135deg, var(--primary-red), var(--dark-red));
      color:var(--white);
      display:flex;
      align-items:center;
      justify-content:center;
      font-size:28px;
      font-weight:700;
    }

    .feature-card h4{
      font-size:20px;
      margin-bottom:10px;
      color:var(--black);
    }

    .feature-card p{
      font-size:15px;
      line-height:1.6;
      color:#555;
    }

    .cta{
      margin-top:50px;
      background:linear-gradient(135deg, var(--primary-red), var(--dark-red));
      border-radius:28px;
      padding:40px;
      color:var(--white);
      text-align:center;
      box-shadow:var(--shadow);
    }

    .cta h3{
      font-size:32px;
      margin-bottom:12px;
    }

    .cta p{
      font-size:17px;
      line-height:1.7;
      margin-bottom:22px;
      max-width:800px;
      margin-left:auto;
      margin-right:auto;
    }

    .footer{
      background:var(--black);
      color:#ddd;
      padding:22px 0;
      text-align:center;
      font-size:14px;
    }

    .footer strong{
      color:var(--gold);
    }

    /* Dropdown */
    .dropdown{
      position:relative;
      display:inline-block;
    }

    .dropdown-toggle{
      border:none;
      outline:none;
    }

    .dropdown-menu{
      position:absolute;
      top:110%;
      right:0;
      min-width:220px;
      background:#ffffff;
      border-radius:14px;
      box-shadow:0 12px 30px rgba(0,0,0,0.18);
      overflow:hidden;
      display:none;
      z-index:9999;
      border:1px solid rgba(0,0,0,0.08);
    }

    .dropdown-menu a{
      display:block;
      padding:14px 18px;
      color:#222;
      font-weight:600;
      transition:0.2s ease;
      border-bottom:1px solid #f1f1f1;
    }

    .dropdown-menu a:last-child{
      border-bottom:none;
    }

    .dropdown-menu a:hover{
      background:#fff8cc;
      color:var(--primary-red);
    }

    .dropdown.show .dropdown-menu{
      display:block;
    }

    @media (max-width: 992px){
      .hero-grid{
        grid-template-columns:1fr;
      }

      .features{
        grid-template-columns:repeat(2, 1fr);
      }

      .hero-text h2{
        font-size:38px;
      }
    }

    @media (max-width: 576px){
      .brand{
        align-items:flex-start;
      }

      .brand-text h1{
        font-size:18px;
      }

      .hero{
        padding-top:40px;
      }

      .hero-text{
        padding:28px 22px;
      }

      .hero-text h2{
        font-size:30px;
      }

      .hero-text p{
        font-size:16px;
      }

      .features{
        grid-template-columns:1fr;
      }

      .cta{
        padding:30px 20px;
      }

      .cta h3{
        font-size:26px;
      }

      .nav-actions{
        width:100%;
      }

      .dropdown,
      .nav-actions a{
        width:100%;
      }

      .dropdown .btn,
      .nav-actions .btn{
        width:100%;
        text-align:center;
      }

      .dropdown-menu{
        left:0;
        right:0;
        min-width:100%;
      }

      .hero-buttons{
        flex-direction:column;
        align-items:stretch;
      }

      .hero-buttons .dropdown,
      .hero-buttons .btn{
        width:100%;
      }
    }
  </style>
</head>
<body>

  <header class="topbar">
    <div class="container wrap">
      <div class="brand">
        <img src="<?php echo htmlspecialchars($logo, ENT_QUOTES, 'UTF-8'); ?>" alt="Cronasia Foundation College Logo">
        <div class="brand-text">
          <h1>Cronasia Foundation College, Inc.</h1>
          <p>Human Resource Information System</p>
        </div>
      </div>

      <div class="nav-actions">
        <div class="dropdown" id="topLoginDropdown">
          <button type="button" class="btn btn-light dropdown-toggle">
            Login Portal ▾
          </button>
          <div class="dropdown-menu">
            <a href="admin/login.php">Admin Portal</a>
            <a href="employee/login.php">Employee Portal</a>
          </div>
        </div>

        <a href="#features" class="btn btn-outline">Explore</a>
      </div>
    </div>
  </header>

  <main>
    <section class="hero">
      <div class="container hero-grid">
        <div class="hero-text">
          <span class="badge">Welcome to CFC HRIS</span>
          <h2>Smart, Reliable, and Efficient Human Resource Management</h2>
          <p>
            Streamline employee records, attendance, leave management, payroll support,
            and HR reporting with a system designed for the needs of
            <strong>Cronasia Foundation College</strong>.
          </p>

          <div class="hero-buttons">
            <div class="dropdown" id="heroLoginDropdown">
              <button type="button" class="btn btn-primary dropdown-toggle">
                Access HRIS ▾
              </button>
              <div class="dropdown-menu">
                <a href="admin/login.php">Admin Portal</a>
                <a href="employee/login.php">Employee Portal</a>
              </div>
            </div>

            <a href="#features" class="btn btn-secondary">View Features</a>
          </div>
        </div>

        <div class="hero-card">
          <img src="<?php echo htmlspecialchars($logo, ENT_QUOTES, 'UTF-8'); ?>" alt="CFC Logo">
          <h3>CFC HRIS Portal</h3>
          <p>
            Empowering HR operations through digital transformation, accuracy,
            transparency, and faster service delivery.
          </p>
        </div>
      </div>
    </section>

    <section class="section" id="features">
      <div class="container">
        <div class="section-title">
          <h3>Core HRIS Features</h3>
          <p>Built to support modern, organized, and responsive HR services.</p>
        </div>

        <div class="features">
          <div class="feature-card">
            <div class="feature-icon">1</div>
            <h4>Employee Records</h4>
            <p>Maintain complete and centralized employee profiles for faster retrieval and better record management.</p>
          </div>

          <div class="feature-card">
            <div class="feature-icon">2</div>
            <h4>Attendance Monitoring</h4>
            <p>Track daily attendance, manage logs, and support accurate workforce monitoring and verification.</p>
          </div>

          <div class="feature-card">
            <div class="feature-icon">3</div>
            <h4>Leave Management</h4>
            <p>Process leave requests with a digital workflow for easier filing, approval, and documentation.</p>
          </div>

          <div class="feature-card">
            <div class="feature-icon">4</div>
            <h4>Reports and Insights</h4>
            <p>Generate HR reports and summaries that support decision-making, compliance, and operational efficiency.</p>
          </div>
        </div>

        <div class="cta">
          <h3>Committed to Excellence in Human Resource Services</h3>
          <p>
            This Human Resource Information System reflects Cronasia Foundation College’s commitment
            to innovation, efficiency, and service excellence for administrators, HR personnel, faculty,
            and staff.
          </p>

          <div class="dropdown" id="bottomLoginDropdown">
            <button type="button" class="btn btn-secondary dropdown-toggle">
              Proceed to Login ▾
            </button>
            <div class="dropdown-menu">
              <a href="admin/login.php">Admin Portal</a>
              <a href="employee/login.php">Employee Portal</a>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>

  <footer class="footer">
    <div class="container">
      &copy; <?php echo date('Y'); ?> <strong>Cronasia Foundation College, Inc.</strong> — Human Resource Information System
    </div>
  </footer>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const dropdowns = document.querySelectorAll('.dropdown');

      dropdowns.forEach(function(dropdown){
        const toggle = dropdown.querySelector('.dropdown-toggle');

        toggle.addEventListener('click', function(e){
          e.stopPropagation();

          dropdowns.forEach(function(otherDropdown){
            if(otherDropdown !== dropdown){
              otherDropdown.classList.remove('show');
            }
          });

          dropdown.classList.toggle('show');
        });
      });

      document.addEventListener('click', function(){
        dropdowns.forEach(function(dropdown){
          dropdown.classList.remove('show');
        });
      });
    });
  </script>

</body>
</html>