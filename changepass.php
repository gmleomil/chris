<?php include 'includes/session.php'; ?>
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

	      <!-- Main content -->
	      <section class="content">
	        <div class="row">
	        	<div class="col-sm-8 col-sm-offset-2">
	        		<?php
	        			if(isset($_SESSION['error'])){
	        				echo "
	        					<div class='alert alert-danger'>
	        						".$_SESSION['error']."
	        					</div>
	        				";
	        				unset($_SESSION['error']);
	        			}
	        			if(isset($_SESSION['success'])){
	        				echo "
	        					<div class='alert alert-success'>
	        						".$_SESSION['success']."
	        					</div>
	        				";
	        				unset($_SESSION['success']);
	        			}
	        		?>
	        		
	        			
            <div class="box-body">
               <div class="box box-primary">
               <div class="box-header with-border">
               <h3 class="box-title">Change Password</h3>
            </div>
            <!-- /.box-header -->
            <!-- form start -->
            <form role="form" method="POST" action="change.php">
              <div class="box-body">
                <div class="form-group">
                  <label for="exampleInputEmail1">New Password</label>
                  <input type="password" class="form-control" id="password1" name="password1" placeholder="Enter Password">
                  <input type="checkbox" onclick="myFunction()">      Show New Password
                </div>
                <div class="form-group">
                  <label for="exampleInputPassword1">Verify New Password</label>
                  <input type="password" class="form-control" id="password2"  name="password2" placeholder="Verify New Password">  
                  <input type="checkbox" onclick="myFunction1()">      Show Verify New Password
                </div>
                <div class="form-group">
                  <label for="exampleInputPassword1">Current/Old Password</label>
                  <input type="password" class="form-control" id="password3"  name="password3" placeholder="Current Password">
                  <input type="checkbox" onclick="myFunction2()">      Show Verify Current/Old Password
                </div>
              </div>
              <!-- /.box-body -->

              <div class="box-footer">
                <button type="submit" id="submit" name="submit" class="btn btn-primary">Submit</button>
              </div>
            </form>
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
<script>
$(function(){
	$('#catlist').on('change', function(){
		if($(this).val() == 0){
			window.location = 'index.php';
		}
		else{
			window.location = 'index.php?category='+$(this).val();
		}
		
	});
});
function myFunction() {
  var x = document.getElementById("password1");
  if (x.type === "password") {
    x.type = "text";
  } else {
    x.type = "password";
  }
}
function myFunction1() {
  var x = document.getElementById("password2");
  if (x.type === "password") {
    x.type = "text";
  } else {
    x.type = "password";
  }
}
function myFunction2() {
  var x = document.getElementById("password3");
  if (x.type === "password") {
    x.type = "text";
  } else {
    x.type = "password";
  }
}
</script>

</body>
</html>