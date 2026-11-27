<!DOCTYPE html>
<html lang="en">
    <?php
    session_start();
    ob_start();
    include('header.php');
    include('admin/db_connect.php');

    if (isset($conn) && $conn instanceof mysqli && @$conn->ping()) {
        $settings_res = @$conn->query("SELECT * FROM system_settings limit 1");
        if ($settings_res && $settings_res instanceof mysqli_result) {
            $query = $settings_res->fetch_array();
            if ($query) {
                foreach ($query as $key => $value) {
                    if(!is_numeric($key))
                        $_SESSION['setting_'.$key] = $value;
                }
            }
        }
    }

    // Default safe fallbacks if not populated
    if (empty($_SESSION['setting_name'])) $_SESSION['setting_name'] = "Doctor's Appointment System";
    if (empty($_SESSION['setting_email'])) $_SESSION['setting_email'] = "info@sample.com";
    if (empty($_SESSION['setting_contact'])) $_SESSION['setting_contact'] = "+1234567890";
    if (!isset($_SESSION['setting_cover_img'])) $_SESSION['setting_cover_img'] = "";
    if (!isset($_SESSION['setting_about_content'])) $_SESSION['setting_about_content'] = "";

    ob_end_flush();
    ?>

    <style>
    	header.masthead {
		  background: url(assets/img/<?php echo !empty($_SESSION['setting_cover_img']) ? $_SESSION['setting_cover_img'] : 'medical-appointment-cover.jpg' ?>);
		  background-repeat: no-repeat;
		  background-size: cover;
		}
    </style>
    <body id="page-top">
        <?php if (isset($GLOBALS['db_config']) && !$GLOBALS['db_config']['connected']): ?>
        <div class="alert alert-warning text-center m-0" style="position:relative; z-index:99999; border-radius:0;">
            <i class="fa fa-exclamation-triangle mr-1"></i> <strong>Aiven DB Notice:</strong> Database connection is not established yet. 
            <a href="db_setup.php" class="btn btn-sm btn-primary ml-2 font-weight-bold"><i class="fa fa-database"></i> Run 1-Click Database Setup</a>
        </div>
        <?php endif; ?>

        <!-- Navigation-->
        <div class="toast" id="alert_toast" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="toast-body text-white">
        </div>
      </div>
        <nav class="navbar navbar-expand-lg navbar-light fixed-top py-3" id="mainNav">
            <div class="container">
                <a class="navbar-brand js-scroll-trigger" href="index.php"><?php echo $_SESSION['setting_name'] ?></a>
                <button class="navbar-toggler navbar-toggler-right" type="button" data-toggle="collapse" data-target="#navbarResponsive" aria-controls="navbarResponsive" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
                <div class="collapse navbar-collapse" id="navbarResponsive">
                    <ul class="navbar-nav ml-auto my-2 my-lg-0">
                        <li class="nav-item"><a class="nav-link js-scroll-trigger" href="index.php?page=home">Home</a></li>
                        <li class="nav-item"><a class="nav-link js-scroll-trigger" href="index.php?page=doctors">Doctors</a></li>
                        <li class="nav-item"><a class="nav-link js-scroll-trigger" href="index.php?page=about">About</a></li>
                        <?php if(isset($_SESSION['login_id'])): ?>
                        <li class="nav-item"><a class="nav-link js-scroll-trigger" href="admin/ajax.php?action=logout2"><?php echo "Welcome ".(isset($_SESSION['login_name']) ? $_SESSION['login_name'] : 'User') ?> <i class="fa fa-power-off"></i></a></li>
                      <?php else: ?>
                        <li class="nav-item"><a class="nav-link js-scroll-trigger" href="javascript:void(0)" id="login_now">Patient Login</a></li>
                        <li class="nav-item"><a class="nav-link js-scroll-trigger" href="admin/login.php">Admin Login</a></li>
                      <?php endif; ?>
                      <li class="nav-item"><a class="nav-link js-scroll-trigger text-info font-weight-bold" href="db_setup.php" title="Aiven MySQL Installer"><i class="fa fa-database"></i> DB Setup</a></li>
                    </ul>
                </div>
            </div>
        </nav>
       
        <?php 
        $page = isset($_GET['page']) ? $_GET['page'] : "home";
        $allowed_pages = ['home', 'doctors', 'about', 'set_appointment', 'signup', 'view_doctor_schedule'];
        if (in_array($page, $allowed_pages) && file_exists($page.'.php')) {
            include $page.'.php';
        } else {
            include 'home.php';
        }
        ?>
       

<div class="modal fade" id="confirm_modal" role='dialog'>
    <div class="modal-dialog modal-md" role="document">
      <div class="modal-content">
        <div class="modal-header">
        <h5 class="modal-title">Confirmation</h5>
      </div>
      <div class="modal-body">
        <div id="delete_content"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" id='confirm' onclick="">Continue</button>
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
      </div>
      </div>
    </div>
  </div>
  <div class="modal fade" id="uni_modal" role='dialog'>
    <div class="modal-dialog modal-md" role="document">
      <div class="modal-content">
        <div class="modal-header">
        <h5 class="modal-title"></h5>
      </div>
      <div class="modal-body">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" id='submit' onclick="$('#uni_modal form').submit()">Save</button>
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
      </div>
      </div>
    </div>
  </div>
  <div class="modal fade" id="uni_modal_right" role='dialog'>
    <div class="modal-dialog modal-full-height  modal-md" role="document">
      <div class="modal-content">
        <div class="modal-header">
        <h5 class="modal-title"></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span class="fa fa-arrow-right"></span>
        </button>
      </div>
      <div class="modal-body">
      </div>
      </div>
    </div>
  </div>
        <footer class="bg-light py-5">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-8 text-center">
                        <h2 class="mt-0">Contact us</h2>
                        <hr class="divider my-4" />
                    </div>
                </div>
                <div class="row">
                    <div class="col-lg-4 ml-auto text-center mb-5 mb-lg-0">
                        <i class="fas fa-phone fa-3x mb-3 text-muted"></i>
                        <div><?php echo !empty($_SESSION['setting_contact']) ? $_SESSION['setting_contact'] : '+1234567890' ?></div>
                    </div>
                    <div class="col-lg-4 mr-auto text-center">
                        <i class="fas fa-envelope fa-3x mb-3 text-muted"></i>
                        <a class="d-block" href="mailto:<?php echo !empty($_SESSION['setting_email']) ? $_SESSION['setting_email'] : 'info@sample.com' ?>"><?php echo !empty($_SESSION['setting_email']) ? $_SESSION['setting_email'] : 'info@sample.com' ?></a>
                    </div>
                </div>
            </div>
            <br>
            <div class="container"><div class="small text-center text-muted">Copyright &copy; <?php echo date('Y') ?> - <?php echo $_SESSION['setting_name'] ?> | <a href="admin/login.php">Admin Panel</a> | <a href="db_setup.php">Database Status</a></div></div>
        </footer>
        
       <?php include('footer.php') ?>
    </body>

    <?php 
    if (isset($conn) && $conn instanceof mysqli) {
        @$conn->close();
    }
    ?>

</html>
