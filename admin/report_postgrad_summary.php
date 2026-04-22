<?php
include 'includes/session.php';
include 'includes/header.php';

date_default_timezone_set('Asia/Manila');
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// Active + Eligible statuses only
$ELIGIBLE = ["FULL TIME","FULL TIME PROBATIONARY","PROBATIONARY"];
$in = "'" . implode("','", array_map([$conn,'real_escape_string'], $ELIGIBLE)) . "'";

$sql = "
SELECT
  emp_code,
  emp_first_name, emp_middle_name, emp_last_name,
  emp_status,
  is_active,
  degree_attained,
  postgrad_school_attended,
  postgrad_year_graduated,
  postgrad_awards_attained
FROM tbl_employee
WHERE is_active='Active'
  AND emp_status IN ($in)
ORDER BY emp_last_name ASC, emp_first_name ASC
";
$res = $conn->query($sql);

function norm($s){
  $s = strtoupper(trim((string)$s));
  $s = preg_replace('/\s+/', ' ', $s);
  return $s;
}
function containsAny($hay, $needles){
  foreach($needles as $n){
    if($n !== '' && strpos($hay, $n) !== false) return true;
  }
  return false;
}

$MASTER_KEYS = ["MASTER","MA","M.A","MS","M.S","MBA","MEM","MED","MIT"];
$DOC_KEYS    = ["DOCTOR","DOCTORAL","PHD","PH.D","EDD","DBA","MD"];

$ONGOING_KEYS = ["ONGOING","ON GOING","IN PROGRESS","CURRENTLY","TAKING","CANDIDATE","ENROLLED"];
$GRAD_KEYS    = ["GRADUATE","GRADUATED","COMPLETED","CONFERRED","FINISHED"];

$groups = [
  'MASTER_GRAD' => [],
  'MASTER_ONGO' => [],
  'DOC_GRAD'    => [],
  'DOC_ONGO'    => [],
  'BACHELOR_GRAD' => []
];

while($r = $res->fetch_assoc()){
  $name = trim($r['emp_last_name'].', '.$r['emp_first_name'].' '.($r['emp_middle_name'] ?? ''));
  $status = $r['emp_status'];

  $deg  = norm($r['degree_attained'] ?? '');
  $pgA  = norm($r['postgrad_awards_attained'] ?? '');
  $pgS  = norm($r['postgrad_school_attended'] ?? '');
  $pgY  = trim((string)($r['postgrad_year_graduated'] ?? ''));

  $blobN = norm($deg.' | '.$pgA.' | '.$pgS.' | '.$pgY);

  $isDoc    = containsAny($blobN, $DOC_KEYS);
  $isMaster = containsAny($blobN, $MASTER_KEYS);

  $isGrad = containsAny($blobN, $GRAD_KEYS) || (preg_match('/^\d{4}$/', $pgY) && (int)$pgY > 1900);
  $isOngo = containsAny($blobN, $ONGOING_KEYS);

  // If neither is found but postgrad text exists, assume ongoing
  if(!$isGrad && !$isOngo){
    if($pgS !== '' || $pgA !== '') $isOngo = true;
  }

  $rowOut = [
    'emp_code' => $r['emp_code'],
    'employee_name' => $name,
    'emp_status' => $status,
    'degree_attained' => $r['degree_attained'],
    'postgrad_school_attended' => $r['postgrad_school_attended'],
    'postgrad_year_graduated' => $r['postgrad_year_graduated'],
    'postgrad_awards_attained' => $r['postgrad_awards_attained']
  ];

  // Doctorate wins if both detected
  if($isDoc){
    if($isGrad) $groups['DOC_GRAD'][] = $rowOut;
    else        $groups['DOC_ONGO'][] = $rowOut; // default to ongoing
  } elseif($isMaster){
    if($isGrad) $groups['MASTER_GRAD'][] = $rowOut;
    else        $groups['MASTER_ONGO'][] = $rowOut; // default to ongoing
  } else {
    // Anything not master/doctorate -> Bachelor's Graduate
    $groups['BACHELOR_GRAD'][] = $rowOut;
  }
}

$cntMasterGrad = count($groups['MASTER_GRAD']);
$cntMasterOngo = count($groups['MASTER_ONGO']);
$cntDocGrad    = count($groups['DOC_GRAD']);
$cntDocOngo    = count($groups['DOC_ONGO']);
$cntBachGrad   = count($groups['BACHELOR_GRAD']);
$total         = $cntMasterGrad + $cntMasterOngo + $cntDocGrad + $cntDocOngo + $cntBachGrad;

function renderListTable($id, $title, $rows){
  ?>
  <div class="box box-default">
    <div class="box-header with-border">
      <h3 class="box-title"><?php echo htmlspecialchars($title); ?> <small>(<?php echo (int)count($rows); ?>)</small></h3>
    </div>
    <div class="box-body">
      <div class="table-responsive">
        <table id="<?php echo htmlspecialchars($id); ?>" class="table table-bordered table-striped">
          <thead>
            <tr>
              <th>Employee Name</th>
              <th style="width:220px;">Employee Status</th>
              <th style="width:220px;">Postgrad School</th>
              <th style="width:120px;">Year</th>
              <th>Postgrad Notes</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($rows as $r): ?>
              <tr>
                <td><?php echo htmlspecialchars($r['employee_name']); ?></td>
                <td><?php echo htmlspecialchars($r['emp_status']); ?></td>
                <td><?php echo htmlspecialchars((string)$r['postgrad_school_attended']); ?></td>
                <td><?php echo htmlspecialchars((string)$r['postgrad_year_graduated']); ?></td>
                <td><?php echo htmlspecialchars((string)$r['postgrad_awards_attained']); ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if(empty($rows)): ?>
              <tr><td colspan="5" class="text-center text-muted">No records.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php
}
?>

<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>Reports <small>Educational Attainment Summary</small></h1>
    </section>

    <section class="content">

      <div class="box box-primary">
        <div class="box-header with-border">
          <div class="pull-right">
            <a class="btn btn-primary btn-sm" target="_blank" href="report_postgrad_summary_print.php">
              <i class="fa fa-print"></i> Print Report
            </a>
          </div>
          <h3 class="box-title">Master’s & Doctorate Summary (with Bachelor’s default)</h3>
        </div>
        <div class="box-body">

          <div class="row">
            <div class="col-sm-3">
              <div class="small-box bg-green">
                <div class="inner"><h3><?php echo (int)$cntMasterGrad; ?></h3><p>Master’s (Graduate)</p></div>
                <div class="icon"><i class="fa fa-graduation-cap"></i></div>
              </div>
            </div>
            <div class="col-sm-3">
              <div class="small-box bg-yellow">
                <div class="inner"><h3><?php echo (int)$cntMasterOngo; ?></h3><p>Master’s (Ongoing)</p></div>
                <div class="icon"><i class="fa fa-book"></i></div>
              </div>
            </div>
            <div class="col-sm-3">
              <div class="small-box bg-aqua">
                <div class="inner"><h3><?php echo (int)$cntDocGrad; ?></h3><p>Doctorate (Graduate)</p></div>
                <div class="icon"><i class="fa fa-trophy"></i></div>
              </div>
            </div>
            <div class="col-sm-3">
              <div class="small-box bg-red">
                <div class="inner"><h3><?php echo (int)$cntDocOngo; ?></h3><p>Doctorate (Ongoing)</p></div>
                <div class="icon"><i class="fa fa-university"></i></div>
              </div>
            </div>
          </div>

          <div class="callout callout-info">
            <b>Bachelor’s Degree (Default):</b> <?php echo (int)$cntBachGrad; ?>
            <span class="text-muted">| Total checked: <?php echo (int)$total; ?> | Source: degree_attained + postgrad_* fields</span>
          </div>

        </div>
      </div>

      <?php
        renderListTable('tblMasterGrad', "Master’s Degree — Graduated", $groups['MASTER_GRAD']);
        renderListTable('tblMasterOngo', "Master’s Degree — Ongoing", $groups['MASTER_ONGO']);
        renderListTable('tblDocGrad', "Doctorate Degree — Graduated", $groups['DOC_GRAD']);
        renderListTable('tblDocOngo', "Doctorate Degree — Ongoing", $groups['DOC_ONGO']);
        renderListTable('tblBachGrad', "Bachelor’s Degree — Graduate (Default)", $groups['BACHELOR_GRAD']);
      ?>

    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>

<?php include 'includes/scripts.php'; ?>
<script>
$(function(){
  if ($.fn.DataTable) {
    ['#tblMasterGrad','#tblMasterOngo','#tblDocGrad','#tblDocOngo','#tblBachGrad'].forEach(function(id){
      $(id).DataTable({ pageLength: 25, order: [[0,'asc']] });
    });
  }
});
</script>
</body>
</html>