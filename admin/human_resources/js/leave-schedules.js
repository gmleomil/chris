function updateLeaveSchedule(id){
    $.ajax({
        type : 'POST',
        url : 'ajax-process.php',
        data : {
            action : 'getLeaveSchedule',
            id : id
        }
    }).then(function(response){
        var value = JSON.parse(response); 
        $('#update-leave-id-input').val(value.Id);
        $('#update-bio-number-input').val(value.Bio_Number);
        $('#update-date-input').val(value.Date);
        $('#update-reason-input').val(value.Reason);
        $('#select-update-leaveType-'+value.Leave_Type).attr('selected', true);
    }).fail(function(response){
        alert("There was a problem found!\n"+response);
    });
}

function deleteLeaveSchedule(id){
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
                  action : 'deleteLeaveSchedule',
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