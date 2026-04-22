$(document).ready(function(){

    $('#add-schedule-btn').on('click', function(){
        setTimeout(() => {
            $('#bioNum-input').focus();
        }, 1000);
    })

    $('#bioNum-input').on('keyup', function(){
        var bioNumber = $(this).val();
        $.ajax({
            type : 'POST',
            url : 'ajax-process.php',
            data : {
                action : 'getEmployeeName',
                bioNumber : bioNumber
            }
        }).then(function(response){
            if(response != "No data!"){
                var value = JSON.parse(response);
                $('#employee-name-label').html(value[0]+' '+value[1]+' '+value[2]);
                $('#employee-id-input').val(value[3]);
            }
            else if(response == "No data!"){
                $('#employee-name-label').html("");
            }
                 }).fail(function(response){
            alert("There was a problem found!\n"+response);
        });
    });

    $('#bioNum-input-update').on('keyup', function(){
        var bioNumber = $(this).val();
        $.ajax({
            type : 'POST',
            url : 'ajax-process.php',
            data : {
                action : 'getEmployeeName',
                bioNumber : bioNumber
            }
        }).then(function(response){
            if(response != "No data!"){
                var value = JSON.parse(response);
                $('#employee-name-label-update').html(value[0]+' '+value[1]+' '+value[2]);
                $('#employee-id-input-update').val(value[3]);
            }
            else if(response == "No data!"){
                $('#employee-name-label-update').html("");
            }
        }).fail(function(response){
            alert("There was a problem found!\n"+response);
        });
    });

});

function updateEmployeeSchedules(id){
    $.ajax({
        type : 'POST',
        url : 'ajax-process.php',
        data : {
            action : 'getEmployeeSchedule',
            id : id
        }
    }).then(function(response){
        var value = JSON.parse(response);
        $('#employee-name-label-update').html(value[0]+' '+value[1]+' '+value[2]);
        $('#employee-id-input-update').val(value[3]);
        $('#bioNum-input-update').val(value[4]);
        $('#schedules-input-update').val(value[5]);
        $('#schedule-id-input-update').val(value[6]);
    }).fail(function(response){
        alert("There was a problem found!\n"+response);
    });
}

function deleteEmployeeSchedules(id){
    swal({
      title: "Are you sure?",
      text: "Once deleted, you will not be able to recover this data!",
      icon: "warning",
      buttons: true,
      dangerMode: true,
    })
    .then((willDelete) => {
      if (willDelete) {
    	$.ajax({
            type : 'POST',
            url : 'ajax-process.php',
            data : {
                action : 'deleteEmployeeSchedule',
                id : id
            }
        }).then(function(response){
            if(response == "Deleted"){
                window.location.href="";
            }
            else{
                alert(response);
            }
        }).fail(function(response){
            alert("There was a problem found!\n"+response);
        });
      }
    });
}
 