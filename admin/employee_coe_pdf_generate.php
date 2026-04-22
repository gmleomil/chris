<?php
include 'includes/session.php';
date_default_timezone_set('Asia/Manila');

if (!isset($_POST['emp_id'], $_POST['date_to'], $_POST['issue_date'])) {
  die('Missing required fields.');
}

$emp_id     = (int)$_POST['emp_id'];
$date_to    = $_POST['date_to'];
$issue_date = $_POST['issue_date'];

function validDate($d){ return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $d); }
if(!validDate($date_to) || !validDate($issue_date)){
  die('Invalid date format.');
}

$hrDirectorName  = trim($_POST['hr_director_name'] ?? '');
$hrDirectorTitle = trim($_POST['hr_director_title'] ?? '');

$stmt = $conn->prepare("
  SELECT emp_code, emp_first_name, emp_middle_name, emp_last_name,
         emp_status, employment_date, emp_designation, dsg_id
  FROM tbl_employee
  WHERE emp_id=? AND is_active='Active'
  LIMIT 1
");
$stmt->bind_param("i", $emp_id);
$stmt->execute();
$emp = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$emp){
  die('Employee not found or not active.');
}

$empName = trim($emp['emp_first_name'].' '.($emp['emp_middle_name'] ?? '').' '.$emp['emp_last_name']);
$empName = preg_replace('/\s+/', ' ', $empName);

$date_from = $emp['employment_date'];
if(!$date_from || $date_from === '0000-00-00'){
  $date_from = $issue_date; // fallback
}

$designation = trim((string)($emp['emp_designation'] ?? ''));

// OPTIONAL: if you have tbl_designations and want the official name, override designation
$hasDesignations = false;
$chk = $conn->query("SHOW TABLES LIKE 'tbl_designations'");
if($chk && $chk->num_rows > 0) $hasDesignations = true;

if($hasDesignations && !empty($emp['dsg_id'])){
  $dsg_id = (int)$emp['dsg_id'];
  // Try common column names safely
  $colName = null;
  $c1 = $conn->query("SHOW COLUMNS FROM tbl_designations LIKE 'dsg_name'");
  if($c1 && $c1->num_rows > 0) $colName = 'dsg_name';
  if(!$colName){
    $c2 = $conn->query("SHOW COLUMNS FROM tbl_designations LIKE 'designation_name'");
    if($c2 && $c2->num_rows > 0) $colName = 'designation_name';
  }

  if($colName){
    $ds = $conn->prepare("SELECT {$colName} AS dname FROM tbl_designations WHERE dsg_id=? LIMIT 1");
    $ds->bind_param("i", $dsg_id);
    $ds->execute();
    $designationDb = (string)(($ds->get_result()->fetch_assoc()['dname'] ?? ''));
    $ds->close();
    if(trim($designationDb) !== '') $designation = trim($designationDb);
  }
}

// employment type word (optional)
$st = strtoupper(trim((string)$emp['emp_status']));
$employmentType = (strpos($st, 'PART') !== false) ? 'part-time' : 'full-time';

// "Given this 9th day of December 2025"
$issueTs = strtotime($issue_date);
$dayNum = (int)date('j', $issueTs);
function ordinal($n){
  if(($n % 100) >= 11 && ($n % 100) <= 13) return $n.'th';
  switch($n % 10){
    case 1: return $n.'st';
    case 2: return $n.'nd';
    case 3: return $n.'rd';
    default: return $n.'th';
  }
}
$issueLong = ordinal($dayNum) . ' day of ' . date('F Y', $issueTs);

// Formats for body text
$dateFromText = date('F d, Y', strtotime($date_from));
$dateToText   = date('F d, Y', strtotime($date_to));

// PDF via Dompdf
require_once __DIR__ . '/../vendor/autoload.php';
use Dompdf\Dompdf;
use Dompdf\Options;

$options = new Options();
$options->set('isRemoteEnabled', true); // allow logo if needed
$options->set('defaultFont', 'DejaVu Sans'); // safe font
$dompdf = new Dompdf($options);

// IMPORTANT: Use absolute path for logo
// Put your logo file e.g. hris/admin/images/logo.png
$logoPath = __DIR__ . "/images/logo.png";
$logoDataUri = "";
if(file_exists($logoPath)){
  $type = pathinfo($logoPath, PATHINFO_EXTENSION);
  $data = file_get_contents($logoPath);
  $logoDataUri = "data:image/{$type};base64," . base64_encode($data);
}

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$html = '
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  @page { margin: 40px 45px; }
  body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12.5px; color:#111; }
  .letterhead { display:flex; align-items:center; gap:14px; border-bottom:2px solid #111; padding-bottom:10px; margin-bottom:16px; }
  .logo { width:70px; height:70px; }
  .school-title { font-size:18px; font-weight:700; }
  .school-sub { font-size:11px; color:#444; margin-top:2px; }
  .title { text-align:center; font-size:16px; font-weight:700; margin:18px 0 18px; letter-spacing:.3px; }
  .body { line-height:1.7; text-align:justify; }
  .name { font-weight:700; text-transform:uppercase; }
  .sig-wrap { margin-top:55px; }
  .sig-name { font-weight:700; margin-top:28px; }
  .sig-title { margin-top:2px; }
</style>
</head>
<body>

<div class="letterhead">
  '.($logoDataUri ? '<img class="logo" src="'.h($logoDataUri).'" />' : '').'
  <div>
    <div class="school-title">Cronasia Foundation College Inc.</div>
    <div class="school-sub">Andres-Dizon Bldg., Pioneer Ave., General Santos City</div>
  </div>
</div>

<div class="title">CERTIFICATE OF EMPLOYMENT</div>

<div class="body">
  <p>To whom it may concern:</p>

  <p>
    This is to certify that <span class="name">'.h($empName).'</span> is '.h($employmentType).'
    employee of Cronasia Foundation College, Inc., Pioneer Avenue, General Santos City,
    from <b>'.h($dateFromText).'</b> up to <b>'.h($dateToText).'</b>.
  </p>

  <p>
    Designation/Assignment: <b>'.h($designation !== '' ? $designation : 'N/A').'</b>
  </p>

  <p>
    This certification is being issued upon the request of the above-named employee
    for whatever legal purpose it may serve.
  </p>

  <p>
    Given this <b>'.h($issueLong).'</b> at Cronasia Foundation College, Inc.,
    Pioneer Avenue, General Santos City, Philippines.
  </p>

  <div class="sig-wrap">
    <div class="sig-name">'.h($hrDirectorName).'</div>
    <div class="sig-title">'.h($hrDirectorTitle).'</div>
  </div>
</div>

</body>
</html>
';

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$pdf = $dompdf->output();

$filename = "COE_".$emp['emp_code']."_".date('Ymd_His').".pdf";
header("Content-Type: application/pdf");
header("Content-Disposition: inline; filename=\"$filename\"");
header("Content-Length: ".strlen($pdf));
echo $pdf;
exit;