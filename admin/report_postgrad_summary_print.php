<?php include 'includes/session.php'; ?>
<?php
date_default_timezone_set('Asia/Manila');
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$printedAt   = date("Y-m-d H:i:s");
$generatedBy = trim(($user['ua_first_name'] ?? '').' '.($user['ua_last_name'] ?? ''));

$ELIGIBLE = ["FULL TIME","FULL TIME PROBATIONARY","PROBATIONARY"];
$in = "'" . implode("','", array_map([$conn,'real_escape_string'], $ELIGIBLE)) . "'";

$sql = "
SELECT
  emp_first_name, emp_middle_name, emp_last_name,
  emp_status, degree_attained, postgrad_school_attended, postgrad_year_graduated, postgrad_awards_attained
FROM tbl_employee
WHERE is_active='Active'
  AND emp_status IN ($in)
ORDER BY emp_last_name ASC, emp_first_name ASC
";
$res = $conn->query($sql);

function norm($s){ $s=strtoupper(trim((string)$s)); $s=preg_replace('/\s+/', ' ', $s); return $s; }
function containsAny($hay, $needles){ foreach($needles as $n){ if($n!=='' && strpos($hay,$n)!==false) return true; } return false; }

$MASTER_KEYS = ["MASTER","MA","M.A","MS","M.S","MBA","MEM","MED","MIT"];
$DOC_KEYS    = ["DOCTOR","DOCTORAL","PHD","PH.D","EDD","DBA","MD"];
$ONGOING_KEYS= ["ONGOING","ON GOING","IN PROGRESS","CURRENTLY","TAKING","CANDIDATE","ENROLLED"];
$GRAD_KEYS   = ["GRADUATE","GRADUATED","COMPLETED","CONFERRED","FINISHED"];

$groups = ['MASTER_GRAD'=>[], 'MASTER_ONGO'=>[], 'DOC_GRAD'=>[], 'DOC_ONGO'=>[], 'BACHELOR_GRAD'=>[]];

while($r=$res->fetch_assoc()){
  $name = trim($r['emp_last_name'].', '.$r['emp_first_name'].' '.($r['emp_middle_name'] ?? ''));

  $deg  = norm($r['degree_attained'] ?? '');
  $pgA  = norm($r['postgrad_awards_attained'] ?? '');
  $pgS  = norm($r['postgrad_school_attended'] ?? '');
  $pgY  = trim((string)($r['postgrad_year_graduated'] ?? ''));

  $blobN = norm($deg.' | '.$pgA.' | '.$pgS.' | '.$pgY);

  $isDoc    = containsAny($blobN, $DOC_KEYS);
  $isMaster = containsAny($blobN, $MASTER_KEYS);

  $isGrad = containsAny($blobN, $GRAD_KEYS) || (preg_match('/^\d{4}$/', $pgY) && (int)$pgY > 1900);
  $isOngo = containsAny($blobN, $ONGOING_KEYS);

  if(!$isGrad && !$isOngo){
    if($pgS !== '' || $pgA !== '') $isOngo = true;
  }

  $rowOut = [
    'employee_name'=>$name,
    'emp_status'=>$r['emp_status'],
    'postgrad_school_attended'=>$r['postgrad_school_attended'],
    'postgrad_year_graduated'=>$r['postgrad_year_graduated']
  ];

  if($isDoc){
    if($isGrad) $groups['DOC_GRAD'][] = $rowOut;
    else        $groups['DOC_ONGO'][] = $rowOut;
  } elseif($isMaster){
    if($isGrad) $groups['MASTER_GRAD'][] = $rowOut;
    else        $groups['MASTER_ONGO'][] = $rowOut;
  } else {
    $groups['BACHELOR_GRAD'][] = $rowOut;
  }
}

$cntMasterGrad = count($groups['MASTER_GRAD']);
$cntMasterOngo = count($groups['MASTER_ONGO']);
$cntDocGrad    = count($groups['DOC_GRAD']);
$cntDocOngo    = count($groups['DOC_ONGO']);
$cntBachGrad   = count($groups['BACHELOR_GRAD']);

function renderPrintSection($title, $rows){
  ?>
  <h4 style="margin-top:16px; margin-bottom:6px;"><?php echo htmlspecialchars($title); ?> <span class="muted">(<?php echo (int)count($rows); ?>)</span></h4>
  <table class="table">
    <thead>
      <tr>
        <th style="width:45px;">#</th>
        <th>Employee Name</th>
        <th style="width:190px;">Status</th>
        <th style="width:240px;">Postgrad School</th>
        <th style="width:70px;">Year</th>
      </tr>
    </thead>
    <tbody>
      <?php $i=0; foreach($rows as $r): $i++; ?>
        <tr>
          <td><?php echo (int)$i; ?></td>
          <td><?php echo htmlspecialchars($r['employee_name']); ?></td>
          <td><?php echo htmlspecialchars($r['emp_status']); ?></td>
          <td><?php echo htmlspecialchars((string)$r['postgrad_school_attended']); ?></td>
          <td><?php echo htmlspecialchars((string)$r['postgrad_year_graduated']); ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if(empty($rows)): ?>
        <tr><td colspan="5" class="muted" style="text-align:center;">No records.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  <?php
}
?>
<?php include 'includes/header.php'; ?>
<body class="hold-transition skin-blue sidebar-mini">

<style>
  @media print {
    @page { margin: 18mm 14mm; }
    .no-print { display: none !important; }
    thead { display: table-header-group; }
    tfoot { display: table-footer-group; }
    .table { font-size: 11px; }
  }
  body { background:#fff !important; }
  .letterhead{ display:flex; align-items:center; gap:16px; border-bottom:2px solid #222; padding-bottom:12px; margin-bottom:10px; }
  .letterhead img{ width:80px; height:80px; object-fit:contain; }
  .school-text{ line-height:1.2; }
  .school-title{ font-size:22px; font-weight:700; letter-spacing:.3px; }
  .school-sub{ font-size:12px; color:#444; }
  .report-title{ text-align:center; margin:6px 0 2px; font-size:18px; font-weight:600; }
  .report-subtitle{ text-align:center; margin:0 0 14px; font-size:14px; color:#333; }
  .meta{ display:flex; justify-content:space-between; gap:16px; margin:10px 0 8px; font-size:12px; }
  .table{ width:100%; border-collapse:collapse; background:#fff; }
  .table thead th{ background:#f4f6f9; border:1px solid #ccc; padding:6px 6px; font-weight:600; font-size:11px; text-transform:uppercase; }
  .table tbody td{ border:1px solid #ddd; padding:5px 6px; vertical-align:middle; font-size:11px; }
  .table tbody tr:nth-child(odd) td{ background:#fafafa; }
  .footer-signatures{ margin-top:28px; display:grid; grid-template-columns:1fr 1fr; gap:22px; }
  .signature-line{ margin-top:42px; border-top:1px solid #333; padding-top:6px; display:inline-block; min-width:260px; }
  .muted{ color:#666; }
</style>

<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper" style="background:#fff;">
    <section class="content" style="margin-top:0;">
      <div class="invoice p-3" style="box-shadow:none; margin:0;">

        <div class="letterhead">
          <div class="brand" style="display:flex; align-items:center; gap:16px;">
            <img src="ggggg.png" alt="School logo">
            <div class="school-text">
              <div class="school-title">Cronasia Foundation College Inc.</div>
              <div class="school-sub">Andres-Dizon Bldg., Pioneer Ave., General Santos City</div>
            </div>
          </div>
        </div>

        <div class="report-title">Educational Attainment Summary Report</div>
        <div class="report-subtitle">Master’s & Doctorate (Bachelor’s default)</div>

        <div class="meta">
          <div><b>Date Printed:</b> <?php echo h($printedAt); ?></div>
          <div class="muted">Generated by: <?php echo h($generatedBy); ?></div>
        </div>

        <div style="border:1px solid #ddd; padding:10px; margin-bottom:12px;">
          <div><b>Master’s (Graduate):</b> <?php echo (int)$cntMasterGrad; ?></div>
          <div><b>Master’s (Ongoing):</b> <?php echo (int)$cntMasterOngo; ?></div>
          <div><b>Doctorate (Graduate):</b> <?php echo (int)$cntDocGrad; ?></div>
          <div><b>Doctorate (Ongoing):</b> <?php echo (int)$cntDocOngo; ?></div>
          <div><b>Bachelor’s (Graduate - Default):</b> <?php echo (int)$cntBachGrad; ?></div>
        </div>

        <?php
          renderPrintSection("Master’s Degree — Graduated", $groups['MASTER_GRAD']);
          renderPrintSection("Master’s Degree — Ongoing", $groups['MASTER_ONGO']);
          renderPrintSection("Doctorate Degree — Graduated", $groups['DOC_GRAD']);
          renderPrintSection("Doctorate Degree — Ongoing", $groups['DOC_ONGO']);
          renderPrintSection("Bachelor’s Degree — Graduate (Default)", $groups['BACHELOR_GRAD']);
        ?>

        <div class="footer-signatures">
          <div>
            <div class="muted">Prepared by</div>
            <div class="signature-line"><?php echo h($generatedBy); ?></div>
          </div>
          <div style="text-align:right;">
            <div class="muted">Checked by</div>
            <div class="signature-line">&nbsp;</div>
          </div>
        </div>

      </div>
    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
<script>window.addEventListener('load', function(){ window.print(); });</script>
</body>
</html>