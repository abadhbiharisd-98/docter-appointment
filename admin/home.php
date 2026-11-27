<style>
</style>

<div class="container-fluid">
	<div class="row mt-3 ml-1 mr-1">
		<div class="col-lg-12">
			<div class="card shadow-sm">
				<div class="card-body">
					<h4>
					<?php 
					$name = isset($_SESSION['login_name']) ? $_SESSION['login_name'] : 'Administrator';
					$type = isset($_SESSION['login_type']) ? $_SESSION['login_type'] : 1;
					$pref = isset($_SESSION['login_name_pref']) ? $_SESSION['login_name_pref'] : '';
					echo "Welcome back, " . htmlspecialchars($type == 3 ? "Dr. " . $name . ($pref ? ', ' . $pref : '') : $name) . "!";
					?>
					</h4>
					<p class="text-muted mb-0">Doctor's Appointment Management Dashboard</p>
				</div>
				<hr class="m-0">
				<div class="row p-3">
					<div class="col-md-4 mb-3">
						<div class="card bg-primary text-white p-3 shadow-sm" style="border-radius: 8px;">
							<h5><i class="fa fa-calendar-check mr-2"></i> Appointments</h5>
							<p class="mb-0">Manage patient bookings</p>
							<a href="index.php?page=appointments" class="text-white font-weight-bold mt-2 d-inline-block">View Appointments &rarr;</a>
						</div>
					</div>
					<div class="col-md-4 mb-3">
						<div class="card bg-success text-white p-3 shadow-sm" style="border-radius: 8px;">
							<h5><i class="fa fa-user-md mr-2"></i> Doctors</h5>
							<p class="mb-0">Manage doctor profiles & schedules</p>
							<a href="index.php?page=doctors" class="text-white font-weight-bold mt-2 d-inline-block">View Doctors &rarr;</a>
						</div>
					</div>
					<div class="col-md-4 mb-3">
						<div class="card bg-info text-white p-3 shadow-sm" style="border-radius: 8px;">
							<h5><i class="fa fa-book-medical mr-2"></i> Specialties</h5>
							<p class="mb-0">Medical departments</p>
							<a href="index.php?page=categories" class="text-white font-weight-bold mt-2 d-inline-block">View Specialties &rarr;</a>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
<script>
</script>
