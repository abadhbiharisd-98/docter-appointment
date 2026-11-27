<?php 
	include 'db_connect.php';
	$doc_arr = array();
	$p_arr = array();

	$doctor = (isset($conn) && $conn instanceof mysqli && @$conn->ping()) ? @$conn->query("SELECT * FROM doctors_list ") : false;
	if($doctor && $doctor instanceof mysqli_result) {
		while($row = $doctor->fetch_assoc()){
			$doc_arr[$row['id']] = $row;
		}
	}
	$patient = (isset($conn) && $conn instanceof mysqli && @$conn->ping()) ? @$conn->query("SELECT * FROM users where type = 3 ") : false;
	if($patient && $patient instanceof mysqli_result) {
		while($row = $patient->fetch_assoc()){
			$p_arr[$row['id']] = $row;
		}
	}
?>
<div class="container-fluid">
	<div class="col-md-12">
		<div class="card">
			<div class="card-body">
				<button class="btn-primary btn btn-sm" type="button" id="new_appointment"><i class="fa fa-plus"></i> New Appointment</button>
				<br><br>
				<table class="table table-bordered">
					<thead>
						<tr>
						<th>Schedule</th>
						<th>Doctor</th>
						<th>Patient</th>
						<th>Status</th>
						<th>Action</th>
					</tr>
					</thead>
					<tbody>
					<?php 
					$where = '';
					if(isset($_SESSION['login_type']) && $_SESSION['login_type'] == 2 && isset($_SESSION['login_doctor_id']))
						$where = " where doctor_id = ".(int)$_SESSION['login_doctor_id'];
					$qry = (isset($conn) && $conn instanceof mysqli && @$conn->ping()) ? @$conn->query("SELECT * FROM appointment_list ".$where." order by id desc ") : false;
					if($qry && $qry instanceof mysqli_result):
					while($row = $qry->fetch_assoc()):
						$doc_name = isset($doc_arr[$row['doctor_id']]) ? "DR. ".$doc_arr[$row['doctor_id']]['name'].', '.$doc_arr[$row['doctor_id']]['name_pref'] : 'Unknown Doctor';
						$p_name = isset($p_arr[$row['patient_id']]) ? $p_arr[$row['patient_id']]['name'] : 'Unknown Patient';
					?>
					<tr>
						<td><?php echo date("l M d, Y h:i A",strtotime($row['schedule'])) ?></td>
						<td><?php echo $doc_name ?></td>
						<td><?php echo $p_name ?></td>
						<td>
							<?php if($row['status'] == 0): ?>
								<span class="badge badge-warning">Pending Request</span>
							<?php endif ?>
							<?php if($row['status'] == 1): ?>
								<span class="badge badge-primary">Confirmed</span>
							<?php endif ?>
							<?php if($row['status'] == 2): ?>
								<span class="badge badge-info">Rescheduled</span>
							<?php endif ?>
							<?php if($row['status'] == 3): ?>
								<span class="badge badge-success">Done</span>
							<?php endif ?>
						</td>
						<td class="text-center">
							<button  class="btn btn-primary btn-sm update_app" type="button" data-id="<?php echo $row['id'] ?>">Update</button>
							<button  class="btn btn-danger btn-sm delete_app" type="button" data-id="<?php echo $row['id'] ?>">Delete</button>
						</td>
					</tr>
				<?php endwhile; endif; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</div>
<script>
	$('.update_app').click(function(){
		uni_modal("Edit Appointment","set_appointment.php?id="+$(this).attr('data-id'),"mid-large")
	})
	$('#new_appointment').click(function(){
		uni_modal("Add Appointment","set_appointment.php","mid-large")
	})
	$('.delete_app').click(function(){
		_conf("Are you sure to delete this appointment?","delete_app",[$(this).attr('data-id')])
	})
	function delete_app($id){
		start_load()
		$.ajax({
			url:'ajax.php?action=delete_appointment',
			method:'POST',
			data:{id:$id},
			success:function(resp){
				if(resp==1){
					alert_toast("Data successfully deleted",'success')
					setTimeout(function(){
						location.reload()
					},1500)

				}
			}
		})
	}
</script>
