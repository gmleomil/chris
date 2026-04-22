<?php include 'includes/session.php'; ?>
<?php
  if(!isset($_SESSION['emp_id'])){
    $_SESSION['error'] = "Please login first.";
    header("Location: emp_login.php");
    exit();
  }
?>
<?php include 'includes/header.php'; ?>

<style>
.responsive {
  width: auto;
  max-width: 400px;
  height: auto;
}
</style>

<body class="hold-transition skin-blue layout-top-nav">
<div class="wrapper">

  <?php include 'includes/navbar.php'; ?>

  <div class="content-wrapper">
    <div class="container">

      <section class="content">
        <div class="row">
          <div class="col-sm-8 col-sm-offset-2">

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

            <div class="box box-primary">
              <div class="box-header with-border">
                <h3 class="box-title">Change Password</h3>
              </div>

              <form role="form" method="POST" action="employee_change.php" autocomplete="off">
                <div class="box-body">

                  <div class="form-group">
                    <label>New Password</label>
                    <input type="password" class="form-control" id="password1" name="password1" placeholder="Enter New Password" required>
                    <label style="font-weight:normal;">
                      <input type="checkbox" onclick="togglePass('password1')"> Show New Password
                    </label>
                  </div>

                  <div class="form-group">
                    <label>Verify New Password</label>
                    <input type="password" class="form-control" id="password2" name="password2" placeholder="Verify New Password" required>
                    <label style="font-weight:normal;">
                      <input type="checkbox" onclick="togglePass('password2')"> Show Verify Password
                    </label>
                  </div>

                  <div class="form-group">
                    <label>Current/Old Password</label>
                    <input type="password" class="form-control" id="password3" name="password3" placeholder="Current Password" required>
                    <label style="font-weight:normal;">
                      <input type="checkbox" onclick="togglePass('password3')"> Show Current Password
                    </label>
                    <p class="text-muted" style="margin-top:8px; font-size:12px;">
                      If this is your first login, enter your temporary password (or the password provided by HR/MIS).
                    </p>
                  </div>

                </div>

                <div class="box-footer">
                  <button type="submit" name="submit" class="btn btn-primary">Submit</button>
                  <a href="logout.php" class="btn btn-default">Cancel</a>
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
<script>
function togglePass(id){
  var x = document.getElementById(id);
  if(x.type === "password"){ x.type = "text"; }
  else { x.type = "password"; }
}
</script>

</body>
</html>