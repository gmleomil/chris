<!-- Add -->

<div class="modal fade" id="addtransaction">
    <div class="modal-dialog">
        <div class="modal-content">
          	<div class="modal-header">
            	<button type="button" class="close" data-dismiss="modal" aria-label="Close">
              		<span aria-hidden="true">&times;</span></button>
            	<h4 class="modal-title"><b>Enter Transaction</b></h4>
          	</div>
          	<div class="modal-body">
            	<form class="form-horizontal" method="POST" action="add-transaction.php">
          		  <div class="form-group">
                  	<label class="col-sm-3 control-label">Transaction</label>

                  	<div class="col-sm-9">
                    	<select class="form-control" name="transaction" id="transaction" required>
                        <option value="Cashier"> Cashier </option>
                        <option value="Registrar"> Registrar </option>
                        <option value="Department Head"> Department Head </option>
                        <option value="Enrollment"> Enrollment </option>
                        </select>
                  	</div>
                </div>
                <div class="form-group">
                    <label for="datetransaction" class="col-sm-3 control-label">Date of Transaction</label>

                    <div class="col-sm-9">
                      <input type="date" class="form-control" id="datetransaction" name="datetransaction" required>
                    </div>

                </div>
                
                <div class="form-group">
                    <label class="col-sm-3 control-label">Schedule</label>

                    <div class="col-sm-9">
                      <select class="form-control" name="schedule" id="schedule" required>
                        <option value="Morning"> Morning </option>
                        <option value="Afternoon"> Afternoon </option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="name" class="col-sm-3 control-label">Name for SHS and Walk-in students only:</label>

                    <div class="col-sm-9">
                      <input type="text" class="form-control" id="name" name="name">
                    </div>
                    
                </div>
                
          	</div>
          	<div class="modal-footer">
            	<button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
            	<button type="submit" class="btn btn-primary btn-flat" name="check"><i class="fa fa-save"></i> Save</button>
            	</form>
          	</div>
        </div>
    </div>
</div>

<div class="modal fade" id="addpayment">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title"><b>Set-up Payment</b></h4>
            </div>
            <div class="modal-body">
                <form class="form-horizontal" method="POST" action="add-payment.php">
                   <div class="form-group">
                    <label for="remittance" class="col-sm-3 control-label">Remittance Center</label>

                    <div class="col-sm-9">
                        <select class="form-control" name="remittance" id="remittance" required>
                        <option value="M Lhuiller"> M Lhuiller </option>
                        <option value="Cebuana Lhuiller"> Cebuana Lhuiller </option>
                        <option value="RD"> RD </option>
                        <option value="Gcash"> Gcash </option>
                        <option value="Palawan Padala"> Palawan Padala </option>
                        <option value="BDO"> BDO </option>
                        <option value="Scholarship"> TES/CHED </option>
                        <option value="BPI"> BPI </option>
                        <option value="Unionbank"> Unionbank </option>
                        <option value="DBP"> DBP </option>
                        </select>
                    </div>
                    
                </div>
                  <div class="form-group">
                    <label for="referenceCode" class="col-sm-3 control-label">Reference Code</label>

                    <div class="col-sm-9">
                      <input type="text" class="form-control" id="referenceCode" name="referenceCode" placeholder="ex. 3422-hgssw-3422">
                    </div>
                    
                </div>
                <div class="form-group">
                    <label for="senderName" class="col-sm-3 control-label">Sender's Name</label>

                    <div class="col-sm-9">
                      <input type="text" class="form-control" id="senderName" name="senderName" placeholder="ex. Juan G. Dela Cruz"> 
                    </div>
                    
                </div>
                <div class="form-group">
                    <label for="mobileNumber" class="col-sm-3 control-label">Mobile Number</label>

                    <div class="col-sm-9">
                      <input type="text" class="form-control" id="mobileNumber" name="mobileNumber" placeholder="ex. 09995665848">
                    </div>
                    
                </div>
                <div class="form-group">
                    <label for="senderAddress" class="col-sm-3 control-label">Sender's Address</label>

                    <div class="col-sm-9">
                      <input type="text" class="form-control" id="senderAddress" name="senderAddress" placeholder="Prk. Saludin Labangal G.S.C.">
                    </div>
                    
                </div>
                <div class="form-group">
                    <label class="col-sm-3 control-label">Purpose</label>

                    <div class="col-sm-9">
                      <select class="form-control" name="purpose" id="purpose" required>
                        <option value="Downpayment"> Downpayment </option>
                        <option value="Prelim"> Prelim Payment </option>
                        <option value="Midterm"> Midterm Payment</option>
                        <option value="Semifinals"> Semifinals Payment</option>
                        <option value="Finals"> Finals Payment</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="amount" class="col-sm-3 control-label">Amount </label>

                    <div class="col-sm-9">
                      <input type="number" class="form-control" id="amount" name="amount" step="0.01">
                    </div>
                    
                </div>
                
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
                <button type="submit" class="btn btn-primary btn-flat" name="checks"><i class="fa fa-save"></i> Save</button>
                </form>
            </div>
        </div>
    </div>
</div>


<!-- View Other Fees -->
<div class="modal fade" id="viewotherfee">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
        <h4 class="modal-title"><b>Other Fees</b></h4>
      </div>

      <div class="modal-body">
        <table class="table table-responsive">
          <thead>
            <tr>
              <th>Code</th>
              <th>Particular</th>
              <th>Amount</th>
            </tr>
          </thead>
          <tbody>
            <?php
            // ---------- SAFE HELPERS ----------
            if (!function_exists('fetchRowOrDefaults')) {
              function fetchRowOrDefaults($conn, $sql, $defaults = []) {
                $res = $conn->query($sql);
                if (!$res) return $defaults;
                $row = $res->fetch_assoc();
                if (!$row) return $defaults;
                return array_merge($defaults, $row);
              }
            }

            // Prefer using the SOA computed period if available (prevents "Active period" mismatch).
            // Fallback to Active period if not set.
            if (!isset($periodid) || empty($periodid)) {
              $periodActive = fetchRowOrDefaults(
                $conn,
                "SELECT period_id, CONCAT(period_name,' - ',period_semester) AS period
                 FROM tbl_period
                 WHERE period_status = 'Active'
                 ORDER BY period_id DESC
                 LIMIT 1",
                ['period_id' => null, 'period' => 'N/A']
              );
              $periodid = $periodActive['period_id'];
            }

            $stuid = $student['s_id_no'] ?? null;

            // If still no period or no student id, show a friendly message and stop the modal from crashing
            if (empty($periodid) || empty($stuid)) {
              echo "<tr><td colspan='3' class='text-danger'>Unable to load Other Fees (missing student/period).</td></tr>";
            } else {

              // Student + assessment row (can be NULL if no assessment yet)
              $student1 = fetchRowOrDefaults(
                $conn,
                "SELECT s.s_id_no, s.s_fn, s.s_ln, s.s_mn, s.s_yr_lvl, s.s_course_id, af.af_gender
                 FROM tbl_student s
                 JOIN tbl_assessment_institutional_discount aid ON s.s_id_no = aid.aid_student_id
                 JOIN tbl_assessment_fee af ON af.af_id = aid.aid_assessment_id
                 WHERE s.s_id_no = '$stuid'
                   AND af.af_period_id = '$periodid'
                 ORDER BY af.af_id DESC
                 LIMIT 1",
                [
                  's_course_id' => null,
                  'af_gender' => null,
                  's_yr_lvl' => null
                ]
              );

              // These were causing your warning when $student1 is empty/null
              $course  = $student1['s_course_id'];
              $gender  = $student1['af_gender'];
              $yrlevel = $student1['s_yr_lvl'];

              // Guard: if there is no assessment record yet, don't query other fees
              if (empty($course) || empty($gender) || empty($yrlevel)) {
                echo "<tr><td colspan='3' class='text-warning'>No assessment record found for this period, so Other Fees cannot be displayed yet.</td></tr>";
              } else {

                // Safer year level normalization
                $yrlevelShort = substr((string)$yrlevel, 0, 8);

                $sql5 = "SELECT
                          ofsp_particular_id AS `ID`,
                          ap_particular_code AS `Code`,
                          ap_particular_name AS `Particular`,
                          ofsp_amount AS `Amount`
                        FROM tbl_assessment_ofs_particulars
                        JOIN tbl_assessment_particulars
                          ON tbl_assessment_ofs_particulars.ofsp_particular_id = tbl_assessment_particulars.ap_id
                        WHERE ofsp_period_id = '$periodid'
                          AND ofsp_course_id = '$course'
                          AND ofsp_year_level = '$yrlevelShort'
                          AND ofsp_gender = '$gender'
                        ORDER BY ap_particular_code ASC";

                $query5 = $conn->query($sql5);

                if (!$query5) {
                  echo "<tr><td colspan='3' class='text-danger'>Error loading Other Fees. Please contact MIS.</td></tr>";
                } else {
                  if ($query5->num_rows === 0) {
                    echo "<tr><td colspan='3' class='text-muted'>No Other Fees found.</td></tr>";
                  } else {
                    while ($student5 = $query5->fetch_assoc()) {
                      ?>
                      <tr>
                        <td><?php echo htmlspecialchars($student5['Code']); ?></td>
                        <td><?php echo htmlspecialchars($student5['Particular']); ?></td>
                        <td><?php echo number_format((float)$student5['Amount'], 2); ?></td>
                      </tr>
                      <?php
                    }
                  }
                }
              }
            }
            ?>
          </tbody>
        </table>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-default btn-flat pull-left" data-dismiss="modal">
          <i class="fa fa-close"></i> Close
        </button>
      </div>
    </div>
  </div>
</div>
