function updateHoliday(id){
    $.ajax({
        type : 'POST',
        url : 'ajax-process.php',
        data : {
            action : 'getHoliday',
            id : id
        }
    }).then(function(response){
        var value = JSON.parse(response); 
        $('#update-holiday-id-input').val(value.Id);
        $('#update-date-input').val(value.Date);
        $('#update-holiday-input').val(value.Holiday);
    }).fail(function(response){
        alert("There was a problem found!\n"+response);
    });
}

function deleteHoliday(id){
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
                  action : 'deleteHoliday',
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