<?php 
include 'includes/session.php';
$jid = $_GET['id'];

$sql = "SELECT r.id, r.reference_code AS 'CODE', r.remittance_center AS 'CENTER', 
        r.senders_name AS 'SENDERS', r.mobileNumber AS 'MOBILE', r.purpose AS 'PURPOSE', 
        r.amount AS 'AMOUNT', r.paymentProof AS 'IMAGE', s.s_fn AS 'FIRSTNAME', 
        s.s_ln AS 'LASTNAME' 
        FROM tbl_remittance r
        JOIN tbl_student s ON r.student_id = s.s_id_no
        WHERE r.status = 3 AND r.id = '$jid'";

$query = $conn->query($sql);
$row = $query->fetch_assoc();
?>

<div class="modal-header">
    <h4 class="modal-title"><b>VIEW DETAILS</b></h4>
</div>
<form class="form-horizontal" method="POST" action="#">
    <div class="form-group">
        <label for="Remittance Center" class="col-sm-3 control-label">Remittance Center/Scholarship</label>
        <div class="col-sm-6">
            <input type="text" class="form-control" value="<?php echo $row['CENTER'];?>" disabled>
        </div>
    </div>
    <div class="form-group">
        <label for="edit_subject" class="col-sm-3 control-label">Reference Code</label>
        <div class="col-sm-6">
            <input type="text" class="form-control" value="<?php echo $row['CODE'];?>" disabled>
        </div>
    </div>
    <div class="form-group">
        <label for="link" class="col-sm-3 control-label">Sender's Name</label>
        <div class="col-sm-6">
            <input type="text" class="form-control" value="<?php echo $row['SENDERS'];?>" disabled>
        </div>
    </div>
    <div class="form-group">
        <label for="link" class="col-sm-3 control-label">Sender's Mobile Number</label>
        <div class="col-sm-6">
            <input type="text" class="form-control" value="<?php echo $row['MOBILE'];?>" disabled>
        </div>
    </div>
    <div class="form-group">
        <label for="link" class="col-sm-3 control-label">Student's Name</label>
        <div class="col-sm-6">
            <input type="text" class="form-control" value="<?php echo $row['FIRSTNAME'].' '.$row['LASTNAME'];?>" disabled>
        </div>
    </div>
    <div class="form-group">
        <label for="link" class="col-sm-3 control-label">Purpose</label>
        <div class="col-sm-6">
            <input type="text" class="form-control" value="<?php echo $row['PURPOSE'];?>" disabled>
        </div>
    </div>
    <div class="form-group">
        <label for="link" class="col-sm-3 control-label">Amount</label>
        <div class="col-sm-6">
            <input type="text" class="form-control" value="P <?php echo $row['AMOUNT'];?>" disabled>
        </div>
    </div>

    <!-- Proof of Payment with Click-to-Enlarge -->
    <div class="form-group">
        <label class="col-sm-3 control-label">Proof of Payment</label>
        <div class="col-sm-6">
            <?php if (!empty($row['IMAGE'])): ?>
                <img src="<?php echo $row['IMAGE']; ?>" id="proofImage" alt="Proof of Payment" class="img-thumbnail" 
                     style="max-width: 150px; cursor: pointer;" data-toggle="modal" data-target="#imageModal">
            <?php else: ?>
                <p class="text-muted">No proof of payment uploaded.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="modal-footer">
        <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
    </div>
</form>

<!-- Bootstrap Modal for Enlarged Image -->
<div id="imageModal" class="modal fade" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Proof of Payment</h4>
            </div>
            <div class="modal-body text-center">
                <img src="<?php echo $row['IMAGE']; ?>" id="modalImage" class="img-responsive" style="max-width: 100%;">
            </div>
        </div>
    </div>
</div>
