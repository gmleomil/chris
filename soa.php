<?php
include 'includes/session.php';

// -------------------------
// AUTH / SESSION GUARD
// -------------------------
if (!isset($_SESSION['student']) || trim($_SESSION['student']) == '') {
  header('Location: index.php');
  exit();
}

// -------------------------
// HELPERS
// -------------------------
function fetchRowOrDefaults($conn, $sql, $defaults = [])
{
  $res = $conn->query($sql);
  if (!$res) return $defaults;
  $row = $res->fetch_assoc();
  if (!$row) return $defaults;
  return array_merge($defaults, $row);
}
function n($v)
{
  return is_numeric($v) ? (float)$v : 0.0;
}

/**
 * Exam date labels:
 * - If you have a table like tbl_exam_schedule(period_id, exam_type, exam_date), it will use it.
 * - Else, it will fallback to semester-based months (not hard-coded to a fixed year).
 */
function getExamDates($conn, $periodid)
{
  $period = fetchRowOrDefaults(
    $conn,
    "SELECT period_name, period_semester FROM tbl_period WHERE period_id = " . (int)$periodid . " LIMIT 1",
    ['period_name' => '', 'period_semester' => '']
  );

  $pname = trim($period['period_name'] ?? '');
  $psem  = trim($period['period_semester'] ?? '');

  // Parse academic year like "2025-2026"
  $y1 = null; $y2 = null;
  if (preg_match('/(\d{4})\D+(\d{4})/', $pname, $m)) {
    $y1 = (int)$m[1];
    $y2 = (int)$m[2];
  } elseif (preg_match('/(\d{4})/', $pname, $m)) {
    $y1 = (int)$m[1];
    $y2 = $y1;
  }

  // Try known schedule tables (optional)
  $tablesToTry = ['tbl_exam_schedule', 'tbl_exam_dates', 'tbl_examination_schedule', 'tbl_exam_date_schedule'];
  foreach ($tablesToTry as $t) {
    $chk = $conn->query("SHOW TABLES LIKE '{$t}'");
    if ($chk && $chk->num_rows > 0) {
      $sql = "
        SELECT LOWER(TRIM(exam_type)) AS exam_type, exam_date
        FROM {$t}
        WHERE period_id = " . (int)$periodid . "
      ";
      $r = $conn->query($sql);
      if ($r && $r->num_rows > 0) {
        $map = [];
        while ($row = $r->fetch_assoc()) {
          $type = $row['exam_type'] ?? '';
          $date = $row['exam_date'] ?? '';
          if ($date) {
            $ts = strtotime($date);
            $map[$type] = $ts ? date('F Y', $ts) : (string)$date;
          }
        }
        if (!empty($map)) {
          return [
            'prelim'    => $map['prelim']    ?? '',
            'midterm'   => $map['midterm']   ?? '',
            'semifinal' => $map['semifinal'] ?? ($map['semi-final'] ?? ''),
            'final'     => $map['final']     ?? '',
          ];
        }
      }
    }
  }

  // Fallback based on semester
  $semLower = strtolower($psem);
  $is1st = (strpos($semLower, '1st') !== false) || (strpos($semLower, 'first') !== false);
  $isSummer = (strpos($semLower, 'summer') !== false);

  $yearFor1st = $y1 ?? (int)date('Y');
  $yearFor2nd = $y2 ?? $yearFor1st;

  if ($is1st) {
    return [
      'prelim'    => "September {$yearFor1st}",
      'midterm'   => "October {$yearFor1st}",
      'semifinal' => "November {$yearFor1st}",
      'final'     => "December {$yearFor1st}",
    ];
  }

  if ($isSummer) {
    $yy = $y2 ?? $yearFor1st;
    return [
      'prelim'    => "June {$yy}",
      'midterm'   => "July {$yy}",
      'semifinal' => "August {$yy}",
      'final'     => "September {$yy}",
    ];
  }

  // default 2nd sem
  return [
    'prelim'    => "February {$yearFor2nd}",
    'midterm'   => "March {$yearFor2nd}",
    'semifinal' => "April {$yearFor2nd}",
    'final'     => "May {$yearFor2nd}",
  ];
}

// -------------------------
// BASIC STUDENT INFO
// -------------------------
$stuid = $student['s_id_no'] ?? '';
if ($stuid === '') {
  $_SESSION['error'] = "Student session is invalid.";
  header('Location: index.php');
  exit();
}

// Latest enrolled period
$periodrow = fetchRowOrDefaults(
  $conn,
  "SELECT e.eperiod_id, p.period_name, p.period_semester, CONCAT(p.period_name,' - ',p.period_semester) AS period
   FROM tbl_enrollment e
   JOIN tbl_period p ON e.eperiod_id = p.period_id
   WHERE e.estudent_id = '$stuid'
   ORDER BY e.enrollment_id DESC
   LIMIT 1",
  ['eperiod_id' => null, 'period' => 'N/A', 'period_name' => 'N/A', 'period_semester' => 'N/A']
);

$periodid = $periodrow['eperiod_id'];
if (empty($periodid)) {
  $_SESSION['error'] = 'No active enrollment/academic period found for your account. Please contact the Registrar/Cashier.';
  $periodid = 0;
}
$periodid = (int)$periodid;

// Student record
$student = fetchRowOrDefaults(
  $conn,
  "SELECT * FROM tbl_student WHERE s_id_no = '$stuid' LIMIT 1",
  ['s_fn' => '', 's_ln' => '', 's_id_no' => $stuid, 's_course_id' => null, 's_yr_lvl' => '']
);

// Course info
$student1 = fetchRowOrDefaults(
  $conn,
  "SELECT * FROM tbl_student s
   JOIN tbl_course c ON s.s_course_id = c.course_id
   WHERE s.s_id_no = '$stuid'
   LIMIT 1",
  ['course_code' => '', 's_yr_lvl' => '']
);

// Scholarship info
$student9 = fetchRowOrDefaults(
  $conn,
  "SELECT * FROM tbl_student st
   LEFT JOIN tbl_scholarship_status ss ON st.s_scholarship = ss.scholar_id
   WHERE st.s_id_no = '$stuid'
   LIMIT 1",
  ['scholar_name' => 'N/A']
);

// -------------------------
// CASHIERING STATUS
// -------------------------
$studentc = fetchRowOrDefaults(
  $conn,
  "SELECT * FROM tbl_cashier_status LIMIT 1",
  ['cashiering_status' => 0]
);

// -------------------------
// CURRENT PERIOD SOA FROM VIEW (VB-PARALLEL)
// -------------------------
$soa = fetchRowOrDefaults(
  $conn,
  "SELECT
      `Assessment`                                AS assessment,
      `Institutional Discount`                    AS inst_discount,
      `Discounted Assessment`                     AS discounted_assessment,
      `Other Fees`                                AS other_fees,
      `Additional Fee (Uniforms, etc.)`           AS uniforms_fee,
      `Additional Fee (Subject Fee/Petition)`     AS petition_fee,
      `Additional Adjustment`                     AS add_adj,
      `Less Adjustment`                           AS less_adj,
      `Down Payment`                              AS down_payment,
      `Total Assessment`                          AS total_assessment,
      (`Total Paid` + `Down Payment`)             AS paid,
      `Total Balance`                             AS total_balance,
      `Discount`                                  AS discount,
      `Refund`                                    AS refund,
      spab_ass_id                                 AS ass_id
   FROM student_assessment_total
   WHERE spab_stud_id = '$stuid'
     AND spab_period_id = $periodid
   LIMIT 1",
  [
    'assessment' => 0,
    'inst_discount' => 0,
    'discounted_assessment' => 0,
    'other_fees' => 0,
    'uniforms_fee' => 0,
    'petition_fee' => 0,
    'add_adj' => 0,
    'less_adj' => 0,
    'down_payment' => 0,
    'total_assessment' => 0,
    'paid' => 0,
    'total_balance' => 0,
    'discount' => 0,
    'refund' => 0,
    'ass_id' => 0
  ]
);

// -------------------------
// OLD ACCOUNTS (from view, sum Total Balance excluding current period)
// -------------------------
$oldRow = fetchRowOrDefaults(
  $conn,
  "SELECT COALESCE(SUM(`Total Balance`),0) AS old_accounts
   FROM student_assessment_total
   WHERE spab_stud_id = '$stuid'
     AND spab_period_id <> $periodid",
  ['old_accounts' => 0]
);
$oldacc = n($oldRow['old_accounts']);

// -------------------------
// COMPUTATIONS
// -------------------------
$assessment   = n($soa['assessment']);
$instDisc     = n($soa['inst_discount']);
$netass       = n($soa['discounted_assessment']); // NET Tuition & Misc
$otherfee     = n($soa['other_fees']);
$petition     = n($soa['petition_fee']);
$additional   = n($soa['uniforms_fee']);
$downpay      = n($soa['down_payment']);

// Paid = Total Paid + Down Payment, so payments excluding DP:
$paid_total   = n($soa['paid']);
$totalpaid    = max(0, $paid_total - $downpay);

$totaldiscount = n($soa['discount']);
$currentPeriodBalance = n($soa['total_balance']);

// Current assessment includes old accounts
$currentass = $netass + $otherfee + $oldacc;

// Current balance includes old accounts + current period balance
$currentbal = $oldacc + $currentPeriodBalance;
if ($currentbal < 0) $currentbal = 0;

// Discount % display
$discPct = ($assessment > 0) ? round(($instDisc / $assessment) * 100, 0) : 0;

// -------------------------
// INSTALLMENT (build plan then deduct based on payments)
// -------------------------
$requiredDown = 2000.00;
$remainingDown = max(0, $requiredDown - $downpay);

// Plan BEFORE payments: add back payments excluding DP
$totalDueBeforePayments = $currentbal + $totalpaid;
if ($totalDueBeforePayments < 0) $totalDueBeforePayments = 0;

// remainingDown goes to prelim, rest split equally
$balanceForEqualSplit = max(0, $totalDueBeforePayments - $remainingDown);
$equal = round($balanceForEqualSplit / 4, 2);

$target_prelim    = round($equal + $remainingDown, 2);
$target_midterm   = $equal;
$target_semifinal = $equal;
$target_final     = $equal;

// Rounding fix
$sumTargets = $target_prelim + $target_midterm + $target_semifinal + $target_final;
$diff = round($totalDueBeforePayments - $sumTargets, 2);
$target_final = round($target_final + $diff, 2);

// Apply payments sequentially
$pay = $totalpaid;

$balance_prelim = ($pay >= $target_prelim) ? 0 : max(0, $target_prelim - $pay);
$pay = ($pay >= $target_prelim) ? ($pay - $target_prelim) : 0;

$balance_midterm = ($pay >= $target_midterm) ? 0 : max(0, $target_midterm - $pay);
$pay = ($pay >= $target_midterm) ? ($pay - $target_midterm) : 0;

$balance_semifinal = ($pay >= $target_semifinal) ? 0 : max(0, $target_semifinal - $pay);
$pay = ($pay >= $target_semifinal) ? ($pay - $target_semifinal) : 0;

$balance_final = ($pay >= $target_final) ? 0 : max(0, $target_final - $pay);
$pay = ($pay >= $target_final) ? ($pay - $target_final) : 0;

// Exam dates
$examDates = ($periodid > 0) ? getExamDates($conn, $periodid) : [
  'prelim' => 'N/A', 'midterm' => 'N/A', 'semifinal' => 'N/A', 'final' => 'N/A'
];

// -------------------------
// OTHER FEES DETAILS (Modal)
// -------------------------
$otherFeeItems = [];
$assId = (int)n($soa['ass_id']);

if ($periodid > 0 && $assId > 0) {
  $ctx = fetchRowOrDefaults(
    $conn,
    "SELECT af_course_id, af_year_level, af_gender
     FROM tbl_assessment_fee
     WHERE af_id = $assId
     LIMIT 1",
    ['af_course_id' => 0, 'af_year_level' => '', 'af_gender' => '']
  );

  if ((int)$ctx['af_course_id'] > 0) {
    $courseId = (int)$ctx['af_course_id'];
    $yearLvl = $conn->real_escape_string($ctx['af_year_level']);
    $gender  = $conn->real_escape_string($ctx['af_gender']);

    $res = $conn->query(
      "SELECT ap.ap_particular_name AS name, ofsp.ofsp_amount AS amount
       FROM tbl_assessment_ofs_particulars ofsp
       JOIN tbl_assessment_particulars ap ON ofsp.ofsp_particular_id = ap.ap_id
       WHERE ofsp.ofsp_period_id = $periodid
         AND ofsp.ofsp_course_id = $courseId
         AND ofsp.ofsp_year_level = '$yearLvl'
         AND ofsp.ofsp_gender = '$gender'
       ORDER BY ap.ap_particular_name ASC"
    );
    if ($res) {
      while ($r = $res->fetch_assoc()) $otherFeeItems[] = $r;
    }
  }
}
?>

<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue layout-top-nav">
<style>
  .soa-amt { text-align:right; white-space:nowrap; font-variant-numeric: tabular-nums; font-feature-settings: "tnum" 1; }
  .soa-title-wrap { text-align:center; margin-bottom: 8px; }
  .soa-title-wrap .school { font-weight:700; font-size: 18px; }
  .soa-title-wrap .title { font-weight:700; font-size: 16px; margin-top: 2px; }
  .soa-reminder {
    margin-top: 10px;
    font-size: 12px;
    color: #8a2a2a;
    background: #fcebea;
    border: 1px solid #f5c6cb;
    padding: 8px 10px;
    border-radius: 4px;
  }
</style>

<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>

  <div class="content-wrapper">
    <div class="container">
      <section class="content">

        <div class="invoice p-3 mb-3">
          <?php
          if (isset($_SESSION['error'])) {
            echo "<div class='alert alert-danger'>".htmlspecialchars($_SESSION['error'])."</div>";
            unset($_SESSION['error']);
          }
          ?>

          <!-- CENTERED HEADER -->
          <div class="soa-title-wrap">
            <div class="school">Cronasia Foundation College Inc.</div>
            <div class="title">Statement of Account</div>
          </div>

          <div class="row invoice-info">
            <div class="col-sm-6 invoice-col">
              <address>
                <strong>Name of Student: </strong><?php echo htmlspecialchars($student['s_fn'].' '.$student['s_ln']); ?><br>
                <strong>ID Number: </strong><?php echo htmlspecialchars($student['s_id_no']); ?> <br>
                <strong>Course/Year Level: </strong><?php echo htmlspecialchars($student1['course_code'].' - '.$student1['s_yr_lvl']); ?><br>
                <strong>Academic Year: </strong><?php echo htmlspecialchars($periodrow['period']); ?><br>
                <strong>Scholarship Status: </strong><?php echo htmlspecialchars($student9['scholar_name']); ?> <br>
              </address>
            </div>
          </div>

          <div class="row">
            <?php if ((int)$studentc['cashiering_status'] === 0) { ?>
              <p class="lead">Instruction:</p>
              <p class="lead" style="margin-top: 10px;">
                Your Statement of Accounts are not yet available as of the moment. It will be available 2 weeks before your PRELIM Examination.
              </p>
            <?php } else { ?>

              <div class="col-12 table-responsive">
                <table class="table table-striped">
                  <tbody>
                    <tr>
                      <td><strong>OLD ACCOUNTS:</strong></td>
                      <td></td>
                      <td class="soa-amt">P <?php echo number_format($oldacc, 2); ?></td>
                    </tr>

                    <tr>
                      <td><strong>Tuition and Misc.</strong></td>
                      <td class="soa-amt"><?php echo number_format($assessment, 2); ?></td>
                      <td></td>
                    </tr>

                    <tr>
                      <td><strong>LESS:</strong> Institutional Discount (<?php echo (int)$discPct; ?>%)</td>
                      <td class="soa-amt"><?php echo number_format($instDisc, 2); ?></td>
                      <td></td>
                    </tr>

                    <tr>
                      <td><strong>NET:</strong> Tuition and Misc.</td>
                      <td></td>
                      <td class="soa-amt"><?php echo number_format($netass, 2); ?></td>
                    </tr>

                    <tr>
                      <td>
                        <strong>ADD:</strong> Other Fees
                        <?php if (!empty($otherFeeItems)) { ?>
                          (<a href="#viewotherfee" data-toggle="modal">View Details</a>)
                        <?php } ?>
                      </td>
                      <td></td>
                      <td class="soa-amt"><?php echo number_format($otherfee, 2); ?></td>
                    </tr>

                    <tr>
                      <td></td><td></td><td class="soa-amt"><strong>------------------</strong></td>
                    </tr>

                    <tr>
                      <td><strong>CURRENT ASSESSMENT:</strong></td>
                      <td></td>
                      <td class="soa-amt"><strong><?php echo number_format($currentass, 2); ?></strong></td>
                    </tr>

                    <tr>
                      <td><strong>ADD:</strong> Petition Subjects</td>
                      <td></td>
                      <td class="soa-amt"><?php echo number_format($petition, 2); ?></td>
                    </tr>

                    <tr>
                      <td><strong>ADD:</strong> Uniforms, etc.</td>
                      <td></td>
                      <td class="soa-amt"><?php echo number_format($additional, 2); ?></td>
                    </tr>

                    <tr>
                      <td><strong>LESS:</strong> Downpayment</td>
                      <td class="soa-amt"><?php echo number_format($downpay, 2); ?></td>
                      <td></td>
                    </tr>

                    <tr>
                      <td>Less Discount</td>
                      <td class="soa-amt"><?php echo number_format($totaldiscount, 2); ?></td>
                      <td></td>
                    </tr>

                    <tr>
                      <td>Payments (<a href="paymentaccount.php">View Details</a>)</td>
                      <td class="soa-amt"><?php echo number_format($totalpaid, 2); ?></td>
                      <td></td>
                    </tr>

                    <tr>
                      <td></td><td></td><td class="soa-amt"><strong>------------------</strong></td>
                    </tr>

                    <tr>
                      <td><strong>CURRENT BALANCE:</strong></td>
                      <td></td>
                      <td class="soa-amt"><strong><?php echo number_format($currentbal, 2); ?></strong></td>
                    </tr>
                  </tbody>
                </table>

                <div class="table-responsive">
                  <table class="table">
                    <thead>
                      <tr>
                        <th>Examination</th>
                        <th>Date of Examination</th>
                        <th class="soa-amt">Payment Due</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td>Prelim</td>
                        <td><?php echo htmlspecialchars($examDates['prelim'] ?: 'N/A'); ?></td>
                        <td class="soa-amt"><?php echo number_format($balance_prelim, 2); ?></td>
                      </tr>
                      <tr>
                        <td>Midterm</td>
                        <td><?php echo htmlspecialchars($examDates['midterm'] ?: 'N/A'); ?></td>
                        <td class="soa-amt"><?php echo number_format($balance_midterm, 2); ?></td>
                      </tr>
                      <tr>
                        <td>Semi-final</td>
                        <td><?php echo htmlspecialchars($examDates['semifinal'] ?: 'N/A'); ?></td>
                        <td class="soa-amt"><?php echo number_format($balance_semifinal, 2); ?></td>
                      </tr>
                      <tr>
                        <td>Final</td>
                        <td><?php echo htmlspecialchars($examDates['final'] ?: 'N/A'); ?></td>
                        <td class="soa-amt"><?php echo number_format($balance_final, 2); ?></td>
                      </tr>
                    </tbody>
                  </table>
                </div>

                <div class="soa-reminder">
                  <strong>Reminder:</strong> This Statement of Account is for reference only and is not valid for posting.
                </div>

              </div>

            <?php } ?>
          </div>
        </div>

      </section>
    </div>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>

<!-- OTHER FEES MODAL (restored) -->
<?php if (!empty($otherFeeItems)) { ?>
<div class="modal fade" id="viewotherfee">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
        <h4 class="modal-title">Other Fees Details</h4>
      </div>
      <div class="modal-body">
        <table class="table table-bordered">
          <thead>
            <tr>
              <th>Particular</th>
              <th class="soa-amt">Amount</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($otherFeeItems as $it) { ?>
              <tr>
                <td><?php echo htmlspecialchars($it['name']); ?></td>
                <td class="soa-amt"><?php echo number_format(n($it['amount']), 2); ?></td>
              </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default pull-right" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
<?php } ?>

</body>
</html>
