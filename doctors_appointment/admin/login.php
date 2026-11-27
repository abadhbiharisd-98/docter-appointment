<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">

  <title>Admin | Doctor's Appointment System</title>
 	

<?php include('./header.php'); ?>
<?php include('./db_connect.php'); ?>
<?php 
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if(isset($_SESSION['login_id'])) {
    header("location:index.php?page=home");
    exit;
}
?>

</head>
<style>
	body{
		width: 100%;
	    height: calc(100%);
	}
	main#main{
		width:100%;
		height: calc(100%);
		background:white;
	}
	#login-right{
		position: absolute;
		right:0;
		width:40%;
		height: calc(100%);
		background:white;
		display: flex;
		align-items: center;
	}
	#login-left{
		position: absolute;
		left:0;
		width:60%;
		height: calc(100%);
		background:#59b6ec61;
		display: flex;
		align-items: center;
		background: url(../assets/img/medical-appointment-cover.jpg);
	    background-repeat: no-repeat;
	    background-size: cover;
	}
	#login-right .card{
		margin: auto
	}
	.logo {
    margin: auto;
    font-size: 8rem;
    background: #90ffff87;
    padding: .5em 0.7em;
    border-radius: 50% 50%;
    color: #000000b3;
}
@media (max-width: 768px) {
    #login-left { display: none; }
    #login-right { width: 100%; position: relative; }
}
</style>

<body>

  <main id="main" class="bg-dark">
  		<div id="login-left">
  			<div class="logo">
  				<span class="fa fa-laptop-medical"></span>
  			</div>
  		</div>
  		<div id="login-right">
  			<div class="card col-md-8 shadow-sm">
  				<div class="card-body">
                    <h4 class="text-center font-weight-bold mb-2">Admin Login</h4>
                    
                    <div class="alert alert-info py-2 small mb-3 text-center">
                        <strong>Default Admin Login:</strong><br>
                        Username: <code>admin</code> &nbsp;|&nbsp; Password: <code>admin123</code>
                    </div>

                    <?php if (isset($GLOBALS['db_config']) && !$GLOBALS['db_config']['connected']): ?>
                    <div class="alert alert-warning text-center small mb-3">
                        <i class="fa fa-exclamation-triangle"></i> <strong>Aiven DB Not Connected</strong><br>
                        <a href="../db_setup.php" class="font-weight-bold alert-link">Click here to run DB Setup</a>
                    </div>
                    <?php endif; ?>

  					<form id="login-form">
  						<div class="form-group">
  							<label for="username" class="control-label font-weight-bold">Username</label>
  							<input type="text" id="username" name="username" class="form-control" value="admin" required>
  						</div>
  						<div class="form-group">
  							<label for="password" class="control-label font-weight-bold">Password</label>
  							<input type="password" id="password" name="password" class="form-control" value="admin123" placeholder="••••••••" required>
  						</div>
  						<center><button class="btn btn-block btn-wave btn-primary font-weight-bold">Login</button></center>
  					</form>
                    
                    <div class="text-center mt-3 small">
                        <a href="../index.php" class="text-secondary"><i class="fa fa-arrow-left"></i> Back to Website</a>
                        <span class="mx-2">|</span>
                        <a href="../db_setup.php" class="text-info font-weight-bold"><i class="fa fa-database"></i> DB Setup</a>
                    </div>
  				</div>
  			</div>
  		</div>
   
  </main>

  <a href="#" class="back-to-top"><i class="icofont-simple-up"></i></a>

</body>
<script>
	$('#login-form').submit(function(e){
		e.preventDefault()
		$('#login-form button').attr('disabled',true).html('<i class="fa fa-spinner fa-spin"></i> Logging in...');
		if($(this).find('.alert-danger, .alert-warning').length > 0 )
			$(this).find('.alert-danger, .alert-warning').remove();
		$.ajax({
			url:'ajax.php?action=login',
			method:'POST',
			data:$(this).serialize(),
			error:err=>{
				console.log(err)
				$('#login-form button').removeAttr('disabled').html('Login');
				$('#login-form').prepend('<div class="alert alert-danger"><i class="fa fa-exclamation-triangle"></i> Network or server error. Please check database connection.</div>')
			},
			success:function(resp){
				resp = resp.toString().trim();
				if(resp == '1'){
					location.href ='index.php?page=home';
				}else if(resp == '2'){
					location.href ='voting.php';
				}else if(resp == '4'){
					$('#login-form').prepend('<div class="alert alert-warning"><i class="fa fa-exclamation-triangle"></i> <b>Database Not Connected:</b> Cannot reach MySQL server.<br><a href="../db_setup.php" class="font-weight-bold text-dark alert-link"><u>Click here to run DB Setup</u></a></div>');
					$('#login-form button').removeAttr('disabled').html('Login');
				}else{
					$('#login-form').prepend('<div class="alert alert-danger"><i class="fa fa-times-circle"></i> Username or password is incorrect.<br><small>Default: <b>admin</b> / <b>admin123</b></small><br><a href="../db_setup.php" class="small alert-link"><u>Check DB Setup</u></a></div>');
					$('#login-form button').removeAttr('disabled').html('Login');
				}
			}
		})
	})
</script>	
</html>
