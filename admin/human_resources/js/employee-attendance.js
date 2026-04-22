$(document).ready(function(){
    $('#print-employee-attendance').on('click', function(){
        var from = $('#date-range-from').val();
        var to = $('#date-range-to').val();
        if(from == ""){
            $('#date-range-from').focus();
        }
        else if(to == ""){
            $('#date-range-to').focus();
        }
        else{
            createPopupWin("print-reports/print-employee-attendance.php?from="+from+"&to="+to);
        }
    });

    $('#go-search-btn').on('click', function(){
        var from = $('#date-range-from').val();
        var to = $('#date-range-to').val();

        $('#attendance-list-tbody').html("<td class='text-center p-3' style='font-size:16pt;' colspan='10'>Loading...</td>");

        $('#attendance-list-tbody').load(
            'ajax-process.php',
            {
                action : 'getAttendanceListWithRange',
                from : from,
                to : to
            }
        );
    });

    $('#search-input').on('keyup', function(){
        var keyword = this.value;
        var from = $('#date-range-from').val();
        var to = $('#date-range-to').val();

        $('#attendance-list-tbody').html("<td class='text-center p-3' style='font-size:16pt;' colspan='10'>Loading...</td>");

        $('#attendance-list-tbody').load(
            'ajax-process.php',
            {
                action : 'getAttendanceListWithKeyword',
                from : from,
                to : to,
                keyword : keyword
            }
        );
    });

    $('#import-time-log').on('click', function(){
        if($('#input-file').val() != ""){
            $(this).addClass('disabled');
            $('#processing-label').removeClass('d-none');
        }
    });
});

function createPopupWin(pageURL) {
    var preferedWidth = screen.width * 0.75;
    var preferedHeight = screen.height * 0.75;
    var left = (screen.width - preferedWidth) / 2;
    var top = (screen.height - preferedHeight) / 4;
    var myWindow = window.open(pageURL, "",'resizable=yes, width=' + preferedWidth + ', height=' + preferedHeight + ', top=' + top + ', left=' + left);
}
