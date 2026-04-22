<?php
include 'includes/session.php';
include 'includes/header.php';

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

/*
|--------------------------------------------------------------------------
| Generate Random Balanced Peer Assignments
|--------------------------------------------------------------------------
| Rules:
| - Max evaluatees per evaluator = 3
| - Target evaluators per employee = 3
| - Same dsg_id prioritized
| - Fallback to other active employees if not enough candidates
| - Exclude self
| - Exclude inactive employees
| - Do not regenerate if submitted evaluations already exist
*/
function generate_peer_assignments(mysqli $conn, int $eval_period_id, int $maxPerEvaluator = 3, int $targetEvaluators = 3): array
{
    // Check if submitted evaluations already exist
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS cnt
        FROM tbl_peer_eval
        WHERE eval_period_id = ?
          AND is_submitted = 1
    ");
    $stmt->bind_param("i", $eval_period_id);
    $stmt->execute();
    $submittedCnt = (int)($stmt->get_result()->fetch_assoc()['cnt'] ?? 0);
    $stmt->close();

    if($submittedCnt > 0){
        return [
            'ok' => false,
            'msg' => 'Cannot generate assignments because submitted evaluations already exist for this period.'
        ];
    }

    // Delete old unsubmitted assignments for this period
    $stmt = $conn->prepare("
        DELETE a
        FROM tbl_peer_eval_answer a
        INNER JOIN tbl_peer_eval pe ON pe.peer_eval_id = a.peer_eval_id
        WHERE pe.eval_period_id = ?
          AND pe.is_submitted = 0
    ");
    $stmt->bind_param("i", $eval_period_id);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("
        DELETE FROM tbl_peer_eval
        WHERE eval_period_id = ?
          AND is_submitted = 0
    ");
    $stmt->bind_param("i", $eval_period_id);
    $stmt->execute();
    $stmt->close();

    // Load active employees only
    $employees = [];
    $q = $conn->query("
        SELECT emp_id, dsg_id, emp_status
        FROM tbl_employee
        WHERE is_active = 'Active'
        ORDER BY emp_id ASC
    ");

    while($r = $q->fetch_assoc()){
        $employees[] = [
            'emp_id' => (int)$r['emp_id'],
            'dsg_id' => (int)$r['dsg_id'],
            'emp_status' => trim((string)$r['emp_status'])
        ];
    }

    $totalEmployees = count($employees);
    if($totalEmployees < 2){
        return [
            'ok' => false,
            'msg' => 'Not enough active employees to generate peer assignments.'
        ];
    }

    // Adjust in very small populations
    $maxPerEvaluator  = min($maxPerEvaluator, max(0, $totalEmployees - 1));
    $targetEvaluators = min($targetEvaluators, max(0, $totalEmployees - 1));

    if($maxPerEvaluator <= 0 || $targetEvaluators <= 0){
        return [
            'ok' => false,
            'msg' => 'Not enough active employees to generate peer assignments.'
        ];
    }

    // Lookup maps
    $empMap = [];
    $assignedOut = []; // evaluator_emp_id => [evaluatee_emp_id => true]
    $receivedCnt = []; // evaluatee_emp_id => total evaluators assigned

    foreach($employees as $e){
        $empId = (int)$e['emp_id'];
        $empMap[$empId] = $e;
        $assignedOut[$empId] = [];
        $receivedCnt[$empId] = 0;
    }

    // Shuffle evaluators for randomness
    $evaluators = $employees;
    shuffle($evaluators);

    /*
    |--------------------------------------------------------------------------
    | PASS 1
    | Fill each evaluator up to maxPerEvaluator
    | Prefer same dsg_id first
    | Prefer evaluatees with fewer received assignments
    |--------------------------------------------------------------------------
    */
    foreach($evaluators as $evaluator){
        $evaluatorId  = (int)$evaluator['emp_id'];
        $evaluatorDsg = (int)$evaluator['dsg_id'];

        $sameDsg = [];
        $fallback = [];

        foreach($employees as $candidate){
            $candidateId = (int)$candidate['emp_id'];

            // Exclude self
            if($candidateId === $evaluatorId){
                continue;
            }

            // Avoid duplicate pair
            if(isset($assignedOut[$evaluatorId][$candidateId])){
                continue;
            }

            // Candidate bucket
            if((int)$candidate['dsg_id'] === $evaluatorDsg){
                $sameDsg[] = $candidateId;
            } else {
                $fallback[] = $candidateId;
            }
        }

        // Randomize within buckets
        shuffle($sameDsg);
        shuffle($fallback);

        // Sort by lower received count first, then random order already applied
        usort($sameDsg, function($a, $b) use ($receivedCnt){
            return $receivedCnt[$a] <=> $receivedCnt[$b];
        });

        usort($fallback, function($a, $b) use ($receivedCnt){
            return $receivedCnt[$a] <=> $receivedCnt[$b];
        });

        $pool = array_merge($sameDsg, $fallback);

        foreach($pool as $candidateId){
            if(count($assignedOut[$evaluatorId]) >= $maxPerEvaluator){
                break;
            }

            // Try to distribute evenly first
            if($receivedCnt[$candidateId] >= $targetEvaluators){
                continue;
            }

            $assignedOut[$evaluatorId][$candidateId] = true;
            $receivedCnt[$candidateId]++;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PASS 2
    | If some evaluators still have less than maxPerEvaluator,
    | fill remaining slots even if candidate already reached targetEvaluators
    |--------------------------------------------------------------------------
    */
    foreach($evaluators as $evaluator){
        $evaluatorId  = (int)$evaluator['emp_id'];
        $evaluatorDsg = (int)$evaluator['dsg_id'];

        if(count($assignedOut[$evaluatorId]) >= $maxPerEvaluator){
            continue;
        }

        $sameDsg = [];
        $fallback = [];

        foreach($employees as $candidate){
            $candidateId = (int)$candidate['emp_id'];

            if($candidateId === $evaluatorId){
                continue;
            }

            if(isset($assignedOut[$evaluatorId][$candidateId])){
                continue;
            }

            if((int)$candidate['dsg_id'] === $evaluatorDsg){
                $sameDsg[] = $candidateId;
            } else {
                $fallback[] = $candidateId;
            }
        }

        shuffle($sameDsg);
        shuffle($fallback);

        usort($sameDsg, function($a, $b) use ($receivedCnt){
            return $receivedCnt[$a] <=> $receivedCnt[$b];
        });

        usort($fallback, function($a, $b) use ($receivedCnt){
            return $receivedCnt[$a] <=> $receivedCnt[$b];
        });

        $pool = array_merge($sameDsg, $fallback);

        foreach($pool as $candidateId){
            if(count($assignedOut[$evaluatorId]) >= $maxPerEvaluator){
                break;
            }

            $assignedOut[$evaluatorId][$candidateId] = true;
            $receivedCnt[$candidateId]++;
        }
    }

    // Insert generated assignments
    $inserted = 0;
    $stmtIns = $conn->prepare("
        INSERT INTO tbl_peer_eval
            (eval_period_id, evaluator_emp_id, evaluatee_emp_id, dsg_id, is_submitted, submitted_at, overall_comment)
        VALUES
            (?, ?, ?, ?, 0, NULL, NULL)
    ");

    foreach($assignedOut as $evaluatorId => $evaluatees){
        $evaluatorDsg = (int)($empMap[$evaluatorId]['dsg_id'] ?? 0);

        foreach(array_keys($evaluatees) as $evaluateeId){
            $stmtIns->bind_param("iiii", $eval_period_id, $evaluatorId, $evaluateeId, $evaluatorDsg);
            if($stmtIns->execute()){
                $inserted++;
            }
        }
    }
    $stmtIns->close();

    // Stats
    $minReceived = null;
    $maxReceived = null;
    foreach($receivedCnt as $cnt){
        if($minReceived === null || $cnt < $minReceived) $minReceived = $cnt;
        if($maxReceived === null || $cnt > $maxReceived) $maxReceived = $cnt;
    }

    return [
        'ok' => true,
        'msg' => "Assignments generated successfully. Total inserted: {$inserted}. Received range: {$minReceived} to {$maxReceived}.",
        'inserted' => $inserted,
        'received' => $receivedCnt
    ];
}

// -------------------------
// Handle POST Actions
// -------------------------

if(isset($_POST['add'])){
    $period_name = trim($_POST['period_name']);
    $date_from   = !empty($_POST['date_from']) ? $_POST['date_from'] : NULL;
    $date_to     = !empty($_POST['date_to']) ? $_POST['date_to'] : NULL;

    if($period_name == ''){
        $_SESSION['error'] = "Period name is required.";
    } else {
        $stmt = $conn->prepare("INSERT INTO tbl_eval_period (period_name, date_from, date_to) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $period_name, $date_from, $date_to);
        if($stmt->execute()){
            $_SESSION['success'] = "Evaluation Period added successfully.";
        } else {
            $_SESSION['error'] = "Database error.";
        }
        $stmt->close();
    }
    header('location: peer_eval_periods.php');
    exit();
}

if(isset($_POST['edit'])){
    $id          = (int)$_POST['id'];
    $period_name = trim($_POST['period_name']);
    $date_from   = !empty($_POST['date_from']) ? $_POST['date_from'] : NULL;
    $date_to     = !empty($_POST['date_to']) ? $_POST['date_to'] : NULL;

    $stmt = $conn->prepare("UPDATE tbl_eval_period SET period_name=?, date_from=?, date_to=? WHERE eval_period_id=?");
    $stmt->bind_param("sssi", $period_name, $date_from, $date_to, $id);

    if($stmt->execute()){
        $_SESSION['success'] = "Evaluation Period updated successfully.";
    } else {
        $_SESSION['error'] = "Update failed.";
    }
    $stmt->close();
    header('location: peer_eval_periods.php');
    exit();
}

if(isset($_POST['toggle'])){
    $id = (int)$_POST['id'];

    $stmt = $conn->prepare("UPDATE tbl_eval_period SET is_active = IF(is_active=1,0,1) WHERE eval_period_id=?");
    $stmt->bind_param("i",$id);
    $stmt->execute();
    $stmt->close();

    $_SESSION['success'] = "Status updated.";
    header('location: peer_eval_periods.php');
    exit();
}

if(isset($_POST['delete'])){
    $id = (int)$_POST['id'];

    $stmt = $conn->prepare("DELETE FROM tbl_eval_period WHERE eval_period_id=?");
    $stmt->bind_param("i",$id);

    if($stmt->execute()){
        $_SESSION['success'] = "Evaluation Period deleted.";
    } else {
        $_SESSION['error'] = "Delete failed.";
    }
    $stmt->close();
    header('location: peer_eval_periods.php');
    exit();
}

if(isset($_POST['generate_assignments'])){
    $id = (int)$_POST['id'];

    $conn->begin_transaction();
    try{
        $result = generate_peer_assignments($conn, $id, 3, 3);

        if(!$result['ok']){
            throw new Exception($result['msg']);
        }

        $conn->commit();
        $_SESSION['success'] = $result['msg'];
    } catch(Exception $e){
        $conn->rollback();
        $_SESSION['error'] = $e->getMessage();
    }

    header('location: peer_eval_periods.php');
    exit();
}
?>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

<?php include 'includes/navbar.php'; ?>
<?php include 'includes/menubar.php'; ?>

<div class="content-wrapper">
<section class="content-header">
  <h1>Peer Evaluation Periods</h1>
</section>

<section class="content">

<?php
if(isset($_SESSION['error'])){
    echo "<div class='alert alert-danger'>".$_SESSION['error']."</div>";
    unset($_SESSION['error']);
}
if(isset($_SESSION['success'])){
    echo "<div class='alert alert-success'>".$_SESSION['success']."</div>";
    unset($_SESSION['success']);
}
?>

<div class="box">
  <div class="box-header with-border">
    <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addModal">
      <i class="fa fa-plus"></i> New Period
    </button>
  </div>

  <div class="box-body">
    <table id="example1" class="table table-bordered">
      <thead>
        <th>ID</th>
        <th>Period Name</th>
        <th>Date From</th>
        <th>Date To</th>
        <th>Status</th>
        <th>Action</th>
      </thead>
      <tbody>
      <?php
        $sql = "SELECT * FROM tbl_eval_period ORDER BY created_at DESC";
        $query = $conn->query($sql);
        while($row = $query->fetch_assoc()){
      ?>
        <tr>
          <td><?php echo $row['eval_period_id']; ?></td>
          <td><?php echo htmlspecialchars($row['period_name']); ?></td>
          <td><?php echo $row['date_from']; ?></td>
          <td><?php echo $row['date_to']; ?></td>
          <td>
            <?php if($row['is_active']==1){ ?>
              <span class="label label-success">Active</span>
            <?php } else { ?>
              <span class="label label-default">Inactive</span>
            <?php } ?>
          </td>
          <td>
            <button class="btn btn-success btn-xs editBtn"
              data-id="<?php echo $row['eval_period_id']; ?>"
              data-name="<?php echo htmlspecialchars($row['period_name']); ?>"
              data-from="<?php echo $row['date_from']; ?>"
              data-to="<?php echo $row['date_to']; ?>">
              <i class="fa fa-edit"></i>
            </button>

            <form method="POST" style="display:inline;">
              <input type="hidden" name="id" value="<?php echo $row['eval_period_id']; ?>">
              <button type="submit" name="toggle" class="btn btn-warning btn-xs" title="Toggle Status">
                <i class="fa fa-refresh"></i>
              </button>
            </form>

            <form method="POST" style="display:inline;" onsubmit="return confirm('Generate random peer assignments for this period? Existing unsubmitted assignments for this period will be replaced.');">
              <input type="hidden" name="id" value="<?php echo $row['eval_period_id']; ?>">
              <button type="submit" name="generate_assignments" class="btn btn-info btn-xs" title="Generate Assignments">
                <i class="fa fa-random"></i>
              </button>
            </form>

            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this period?');">
              <input type="hidden" name="id" value="<?php echo $row['eval_period_id']; ?>">
              <button type="submit" name="delete" class="btn btn-danger btn-xs">
                <i class="fa fa-trash"></i>
              </button>
            </form>
          </td>
        </tr>
      <?php } ?>
      </tbody>
    </table>
  </div>
</div>

<div class="alert alert-info">
  <b>Assignment Rule:</b> Maximum evaluatees per evaluator = 3, target evaluators per employee = 3, same office/designation is prioritized first, then fallback to other active employees when needed.
</div>

</section>
</div>

<?php include 'includes/footer.php'; ?>
<?php include 'includes/scripts.php'; ?>

<script>
$(function(){
  $('#example1').DataTable();

  $('.editBtn').click(function(){
      $('#edit_id').val($(this).data('id'));
      $('#edit_period_name').val($(this).data('name'));
      $('#edit_date_from').val($(this).data('from'));
      $('#edit_date_to').val($(this).data('to'));
      $('#editModal').modal('show');
  });
});
</script>

</div>

<!-- ADD MODAL -->
<div class="modal fade" id="addModal">
<div class="modal-dialog">
<div class="modal-content">
<form method="POST">
<div class="modal-header">
  <h4 class="modal-title">Add Evaluation Period</h4>
</div>
<div class="modal-body">
  <div class="form-group">
    <label>Period Name</label>
    <input type="text" name="period_name" class="form-control" required>
  </div>
  <div class="form-group">
    <label>Date From</label>
    <input type="date" name="date_from" class="form-control">
  </div>
  <div class="form-group">
    <label>Date To</label>
    <input type="date" name="date_to" class="form-control">
  </div>
</div>
<div class="modal-footer">
  <button type="submit" name="add" class="btn btn-primary">Save</button>
  <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
</div>
</form>
</div>
</div>
</div>

<!-- EDIT MODAL -->
<div class="modal fade" id="editModal">
<div class="modal-dialog">
<div class="modal-content">
<form method="POST">
<div class="modal-header">
  <h4 class="modal-title">Edit Evaluation Period</h4>
</div>
<div class="modal-body">
  <input type="hidden" name="id" id="edit_id">
  <div class="form-group">
    <label>Period Name</label>
    <input type="text" name="period_name" id="edit_period_name" class="form-control" required>
  </div>
  <div class="form-group">
    <label>Date From</label>
    <input type="date" name="date_from" id="edit_date_from" class="form-control">
  </div>
  <div class="form-group">
    <label>Date To</label>
    <input type="date" name="date_to" id="edit_date_to" class="form-control">
  </div>
</div>
<div class="modal-footer">
  <button type="submit" name="edit" class="btn btn-success">Update</button>
  <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
</div>
</form>
</div>
</div>
</div>