<style>
	#uni_modal .modal-footer{
		display: none;
	}
</style>
<?php 
	include 'admin/db_connect.php';
	$did = isset($_GET['id']) ? (int)$_GET['id'] : 0;
	$qry = (isset($conn) && $conn instanceof mysqli && @$conn->ping()) ? @$conn->query("SELECT * FROM doctors_schedule where doctor_id=".$did) : false;
?>
<div class="container-fluid">
	<div class="col-lg-12">
		<div class="row">
			<table class="table table-striped table-bordered">
				<thead>
					<tr>
						<th class="text-center">Day</th>
						<th class="text-center">Schedule</th>
					</tr>
				</thead>
				<tbody>
					<?php if ($qry && $qry instanceof mysqli_result && $qry->num_rows > 0): ?>
					<?php while($row=$qry->fetch_assoc()): ?>
					<tr>
						<th class="text-center"><?php echo $row['day'] ?></th>
						<th class="text-center"><?php echo date("h:i A",strtotime($row['time_from'])).' - '.date("h:i A",strtotime($row['time_to'])) ?></th>
					</tr>
					<?php endwhile; ?>
					<?php else: ?>
					<tr>
						<td colspan="2" class="text-center text-muted">No schedule available for this doctor.</td>
					</tr>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	<hr>
		<div class="row">
			<button class="btn btn-secondary btn-sm col-md-4 offset-md-4 " type="button" data-dismiss="modal" id="">Close</button>
		</div>
	</div>
</div>
<script>
	$('#edit').click(function(){
		uni_modal("Edit "+$('#uni_modal .modal-title').html(),'manage_doctor_schedule.php?did=<?php echo $did ?>','mid-large');
	})
</script>
