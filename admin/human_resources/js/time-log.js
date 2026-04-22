$(document).ready(function(){
    $('#date-selector').on('change', function(){
        var date = this.value;
        $('#time-log-tbody-reset').html("<tr> <td class='text-center p-3' colspan='4' style='font-size:14pt;'>Loading...</td> </tr>");

        $.ajax({
            type : 'POST',
            url : './ajax-process.php',
            data : {
                action: "getTimeLogToReset",
                date : date
            }
        }).then(function(response){
            var value = JSON.parse(response);
            if(value[1] > 0){
                $('#time-log-tbody-reset').html(value[0]);
                $('#reset-btn-wrapper').removeClass('d-none');
            }
            else{
                $('#time-log-tbody-reset').html(value[0]);
                $('#reset-btn-wrapper').addClass('d-none');
            }
        }).fail(function(response){
            alert(response.status);
        });

    });

    $('#reset-btn').on('click', function(){
        var date = $('#date-selector').val();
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
                url : './ajax-process.php',
                data : {
                    action: "resetTimeLog",
                    date : date
                }
            }).then(function(response){
                if(response == "Deleted"){
                    $('#time-log-tbody-reset').html("<tr> <td class='text-center p-3' colspan='4'>No data entry found.</td> </tr>");
                    $('#reset-btn-wrapper').addClass('d-none');
                }
                else{
                    alert(response);
                }
            }).fail(function(response){
                alert(response.status);
            });
	      }
	    });
    });
});