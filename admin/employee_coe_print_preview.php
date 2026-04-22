<?php include 'includes/session.php'; ?>
<?php
date_default_timezone_set('Asia/Manila');
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

if(!isset($_GET['emp_id'], $_GET['date_to'], $_GET['issue_date'])){
  die('Missing parameters.');
}

$emp_id     = (int)$_GET['emp_id'];
$date_to    = $_GET['date_to'];
$issue_date = $_GET['issue_date'];

function validDate($d){ return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $d); }
if(!validDate($date_to) || !validDate($issue_date)){
  die('Invalid date format.');
}

$signName  = trim($_GET['sign_name'] ?? '');
$signTitle = trim($_GET['sign_title'] ?? '');

$stmt = $conn->prepare("
  SELECT emp_first_name, emp_middle_name, emp_last_name,
         emp_gender, emp_status, employment_date, emp_designation
  FROM tbl_employee
  WHERE emp_id=? AND is_active='Active'
  LIMIT 1
");
$stmt->bind_param("i", $emp_id);
$stmt->execute();
$emp = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$emp) die('Employee not found.');

$empName = trim($emp['emp_first_name'].' '.($emp['emp_middle_name'] ?? '').' '.$emp['emp_last_name']);
$empName = preg_replace('/\s+/', ' ', $empName);

$date_from = $emp['employment_date'] ?: $issue_date;
$dateFromText = date('F d, Y', strtotime($date_from));
$dateToText   = date('F d, Y', strtotime($date_to));

$designation = trim((string)$emp['emp_designation']);

$st = strtoupper(trim((string)$emp['emp_status']));
$employmentPhrase = (strpos($st,'PART') !== false) ? 'part-time' : 'full-time';

$g = strtoupper(trim((string)($emp['emp_gender'] ?? '')));
$isMale   = in_array($g, ['M','MALE'], true);
$isFemale = in_array($g, ['F','FEMALE'], true);

$pronoun_object = $isMale ? 'him' : ($isFemale ? 'her' : 'them');
$pronoun_poss   = $isMale ? 'his' : ($isFemale ? 'her' : 'their');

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

$hrLogo   = "hrlogo.png";
$sealLogo = "ggggg.png";
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Certificate of Employment</title>

<style>
@media print {
  @page { margin: 12mm 15mm; } /* LESS margin */
}

body{
  margin:0;
  background:#fff;
  font-family: "Times New Roman", Times, serif;
  color:#000;
}

.paper{
  width: 210mm;
  min-height: 297mm;
  margin: 0 auto;
  padding: 10mm 15mm 15mm 15mm; /* Reduced top padding */
  box-sizing: border-box;
  position: relative;
}

/* HEADER */
.header-wrap{
  display:flex;
  justify-content:space-between;
  align-items:center;
  margin-bottom: 4mm;
}

.header-left{
  display:flex;
  align-items:center;   /* keeps everything aligned vertically */
  gap:10px;
}

/* HR LOGO (BIGGER) */
.logo-small{
  width: 34mm;   /* Increased size */
  height: auto;
}

/* SCHOOL SEAL (slightly smaller for balance) */
.logo-seal{
  width: 28mm;
  height: auto;
}

.brand-text{
  line-height:1.1;
}

.brand-main{
  font-family: Arial, Helvetica, sans-serif;
  font-size: 26px;
  font-weight: 900;
  color: #000; /* BLACK now */
  letter-spacing: 1px;
}

.brand-sub{
  font-family: Arial, Helvetica, sans-serif;
  font-size: 13px;
  margin-top: 2px;
}

.brand-office{
  font-family: Arial, Helvetica, sans-serif;
  font-size: 13px;
  font-weight: 700;
  margin-top: 2px;
}

.header-right{
  text-align:right;
  font-family: Arial, Helvetica, sans-serif;
  font-size: 10px;
  line-height:1.35;
}

.header-line{
  border-bottom: 1px solid #000;
  margin: 3mm 0 10mm 0;
}

/* CONTENT */
.title{
  text-align:center;
  font-size: 26px;
  font-weight: 900;
  margin-bottom: 5mm;
}

.subtitle{
  text-align:center;
  font-size: 15px;
  margin-bottom: 10mm;
}

.empname{
  text-align:center;
  font-size: 20px;
  font-weight: 900;
  text-transform: uppercase;
  text-decoration: underline;
  margin-bottom: 12mm;
}

.p{
  font-size: 17px;
  line-height: 2;
  text-align: justify;
  text-indent: 15mm;
  margin-bottom: 6mm;
}

.signature{
  margin-top: 30mm;
  text-align:center;
}

.sign-name{
  font-size: 17px;
  font-weight: 900;
  text-transform: uppercase;
}

.sign-title{
  font-size: 14px;
  margin-top: 2mm;
}

.bottom-note{
  position:absolute;
  left: 15mm;
  bottom: 10mm;
  font-size: 11px;
  font-style: italic;
}
</style>
</head>

<body>

<div class="paper">

  <div class="header-wrap">
    <div class="header-left">
      <img src="<?php echo h($hrLogo); ?>" class="logo-small" alt="HR Logo">
      <img src="<?php echo h($sealLogo); ?>" class="logo-seal" alt="School Seal">

      <div class="brand-text">
        <div class="brand-main">CRONASIA</div>
        <div class="brand-sub">Foundation College, Inc.</div>
        <div class="brand-office">Human Resource Development Office</div>
      </div>
    </div>

    <div class="header-right">
      www.cronasia.com<br>
      hr@cronasia.com<br>
      Andres-Dizon Bldg., Pioneer Avenue,<br>
      General Santos City, Philippines
    </div>
  </div>

  <div class="header-line"></div>

  <div class="title">CERTIFICATE OF EMPLOYMENT</div>
  <div class="subtitle">This is to certify that</div>

  <div class="empname"><?php echo h($empName); ?></div>

  <p class="p">
    Is <?php echo h($employmentPhrase); ?> employee of Cronasia Foundation College, Inc.,
    Pioneer Avenue, General Santos City, from <?php echo h($dateFromText); ?> up to <?php echo h($dateToText); ?>.
  </p>

  <p class="p">
    Designation/Assignment: <b><?php echo h($designation ?: 'N/A'); ?></b>.
  </p>

  <p class="p">
    This certification is issued to <?php echo h($empName); ?> upon <?php echo h($pronoun_poss); ?> request
    and for whatever legal purpose(s) it may serve <?php echo h($pronoun_object); ?> best.
  </p>

  <p class="p">
    Given this <?php echo h($issueLong); ?> at Cronasia Foundation College, Inc.,
    General Santos City, Philippines.
  </p>

  <div class="signature">
    <div class="sign-name"><?php echo h($signName); ?></div>
    <div class="sign-title"><?php echo h($signTitle); ?></div>
  </div>

  <div class="bottom-note">Not valid without school seal</div>

</div>

<script>
window.addEventListener('load', function(){ window.print(); });
</script>

</body>
</html>