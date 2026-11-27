<?php 
include 'admin/db_connect.php'; 
?>
<style>
#portfolio .img-fluid{
    width:100%
}
</style>
        <header class="masthead">
            <div class="container h-100">
                <div class="row h-100 align-items-center justify-content-center text-center">
                    <div class="col-lg-10 align-self-end mb-4 page-title">
                    	<h3 class="text-white">Welcome to <?php echo !empty($_SESSION['setting_name']) ? $_SESSION['setting_name'] : "Doctor's Appointment System"; ?></h3>
                        <hr class="divider my-4" />
                        <a class="btn btn-primary btn-xl js-scroll-trigger" href="index.php?page=doctors">Find a Doctor</a>
                    </div>
                </div>
            </div>
        </header>
	<section class="page-section" id="menu">
    </section>
    <div id="portfolio" class="container">
            <div class="container-fluid p-0">
                <div class="row">
                    <div class="col-lg-12 text-center">
                    <h2 class="mb-4">Medical Specialties</h2>
                    <hr class="divider">
                    </div>
                </div>
                <div class="row no-gutters">
                    <?php
                    $cats = (isset($conn) && $conn instanceof mysqli && @$conn->ping()) ? @$conn->query("SELECT * FROM medical_specialty order by id asc") : false;
                    if ($cats && $cats instanceof mysqli_result):
                        while($row=$cats->fetch_assoc()):
                    ?>
                    <div class="col-lg-4 col-sm-6">
                        <a class="portfolio-box" href="index.php?page=doctors&sid=<?php echo $row['id'] ?>">
                            <img class="img-fluid" src="assets/img/<?php echo $row['img_path'] ?>" alt="" />
                            <div class="portfolio-box-caption">
                                <div class="project-name"><?php echo $row['name'] ?></div>
                                <div class="project-category text-white">Find Doctor</div>
                            </div>
                        </a>
                    </div>
                    <?php 
                        endwhile;
                    else:
                    ?>
                    <div class="col-12 text-center py-5">
                        <p class="text-muted">No medical specialties loaded yet.</p>
                        <a href="db_setup.php" class="btn btn-outline-primary btn-sm"><i class="fa fa-database"></i> Setup Aiven Database</a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <script>
        $('.view_prod').click(function(){
            uni_modal_right('Product','view_prod.php?id='+$(this).attr('data-id'))
        })
    </script>
