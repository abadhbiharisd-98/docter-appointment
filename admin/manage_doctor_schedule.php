<style>
	#uni_modal .modal-footer{
		display: none;
	}
</style>
<?php 
include 'db_connect.php';
$did = isset($_GET['did']) ? (int)$_GET['did'] : 0;
$qry = (isset($conn) && $conn instanceof mysqli && @$conn->ping()) ? @$conn->query("SELECT * FROM doctors_schedule where doctor_id =".$did) : false;
$c = ($qry && $qry instanceof mysqli_result) ? $qry->num_rows : 0;
$id = [];
$from = [];
$to = [];
if($qry && $qry instanceof mysqli_result) {
	while($row=$qry->fetch_assoc()){
		$id[$row['day']] = $row['id'];
		$from[$row['day']] = date("H:i",strtotime($row['time_from']));
		$to[$row['day']] = date("H:i",strtotime($row['time_to']));
	}
}
?>
<div class="container-fluid">
	<form  id="manage-schedule">
		<input type="hidden" name="doctor_id" value="<?php echo $did ?>">
	<div class="col-lg-12">
		<div class="row">
			<div class="col-md-12">
			<table class="table">
				<thead>
					<tr>
						<th class="text-center"></th>
						<th class="text-center">Day</th>
						<th class="text-center">From</th>
						<th class="text-center">To</th>
					</tr>
				</thead>
				<tbody>
					<?php 
					$days = array("Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday");
					for($i = 0 ; $i < 7; $i++):
					?>
					<tr>
						<td class="text-center">
							<div class="form-check">
							  <input class="form-check-input check_upt" type="checkbox" name="check[<?php echo $i ?>]" value="<?php echo isset($id[$days[$i]]) ? $id[$days[$i]] : '' ?>" id="gridCheck<?php echo $i ?>" <?php echo isset($id[$days[$i]]) ? "checked" : "" ?>>
							  <label class="form-check-label" for="gridCheck<?php echo $i ?>">
							  </label>
							</div>
						</td>
						<td class="">
							<input type="hidden" name="days[<?php echo $i ?>]" value="<?php echo $days[$i] ?>">
							<?php echo $days[$i] ?>
						</td>
						<td class="text-center">
							<input name="time_from[<?php echo $i ?>]" type="time" value="<?php echo isset($from[$days[$i]]) ? $from[$days[$i]] : '' ?>" class="form-control" id="">
						</td>
						<td class="text-center">
							<input name="time_to[<?php echo $i ?>]" type="time" value="<?php echo isset($to[$days[$i]]) ? $to[$days[$i]] : '' ?>" class="form-control" id="">
						</td>
					</tr>
					<?php endfor; ?>
				</tbody>
			</table>
			</div>
		</div>
		<hr>
		<div class="row">
			<button class="btn btn-primary btn-sm col-md-3 mr-2" type="button" id="submit_schedule">Save</button>
			<button class="btn btn-secondary btn-sm col-md-3 " type="button" data-dismiss="modal" id="">Close</button>
		</div>
	</div>
</form>
</div>
<script>
	$('#submit_schedule').click(function(){
		$('#manage-schedule').submit()
	})
	$('#manage-schedule').submit(function(e){
		e.preventDefault()
		start_load()
		$.ajax({
			url:'ajax.php?action=save_schedule',
			method:'POST',
			data:$(this).serialize(),
			success:function(resp){
				if(resp == 1){
					alert_toast("Data successfully saved.",'success')
					end_load()
					$('.modal').modal("hide")
				}
			}
		})
	})
</script>
