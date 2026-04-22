<?php
include 'includes/session.php';
include 'includes/header.php';

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$doc_id = isset($_GET['doc_id']) ? (int)$_GET['doc_id'] : 0;
if($doc_id <= 0){
  $_SESSION['error'] = "Invalid document.";
  header("Location: employee_documents.php");
  exit();
}

// Load doc
$stmt = $conn->prepare("
  SELECT d.doc_id, d.emp_id, d.file_name, d.original_name, t.doc_type_name
  FROM tbl_employee_documents d
  INNER JOIN tbl_document_types t ON t.doc_type_id = d.doc_type_id
  WHERE d.doc_id = ?
  LIMIT 1
");
$stmt->bind_param("i", $doc_id);
$stmt->execute();
$doc = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$doc){
  $_SESSION['error'] = "Document not found.";
  header("Location: employee_documents.php");
  exit();
}
?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">
  <?php include 'includes/navbar.php'; ?>
  <?php include 'includes/menubar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <h1>View Document</h1>
      <ol class="breadcrumb">
        <li><a href="home.php"><i class="fa fa-dashboard"></i> Home</a></li>
        <li><a href="employee_documents.php?emp_id=<?php echo (int)$doc['emp_id']; ?>">Employee Documents</a></li>
        <li class="active">View</li>
      </ol>
    </section>

    <section class="content">
      <div class="box">
        <div class="box-header with-border">
          <div><strong>Type:</strong> <?php echo h($doc['doc_type_name']); ?></div>
          <div><strong>File:</strong> <?php echo h($doc['original_name']); ?></div>
        </div>
        <div class="box-body">
          <iframe
            src="employee_document_stream.php?doc_id=<?php echo (int)$doc_id; ?>"
            style="width:100%; height:80vh; border:1px solid #ddd;"
          ></iframe>
        </div>
      </div>
    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>
<?php include 'includes/scripts.php'; ?>
</body>
</html>
