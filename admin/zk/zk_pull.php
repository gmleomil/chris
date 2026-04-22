<?php
// hris/admin/zk/zk_pull.php
// Pull attendance logs from ZKTeco device via TCP 4370 (ZK3969) with multiple AUTH variants + probe

declare(strict_types=1);
date_default_timezone_set('Asia/Manila');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

session_start();
if (!isset($_SESSION['admin']) || trim((string)$_SESSION['admin']) === '') {
  echo json_encode(['status'=>false,'message'=>'Not logged in']);
  exit;
}

require_once __DIR__ . '/../includes/conn.php'; // $conn

function respond(bool $ok, string $msg, array $extra=[]): void {
  echo json_encode(array_merge(['status'=>$ok,'message'=>$msg], $extra));
  exit;
}
function hasColumn(mysqli $conn, string $table, string $column): bool {
  $t = str_replace('`','``',$table);
  $c = $conn->real_escape_string($column);
  $q = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
  return ($q && $q->num_rows > 0);
}

function zkDecodeTime(int $t): ?string {
  if ($t <= 0) return null;
  $sec = $t % 60; $t = intdiv($t, 60);
  $min = $t % 60; $t = intdiv($t, 60);
  $hour = $t % 24; $t = intdiv($t, 24);
  $day = ($t % 31) + 1; $t = intdiv($t, 31);
  $mon = ($t % 12) + 1; $t = intdiv($t, 12);
  $year = $t + 2000;
  if ($year < 2000 || $year > 2100) return null;
  return sprintf('%04d-%02d-%02d %02d:%02d:%02d', $year,$mon,$day,$hour,$min,$sec);
}
function cleanEmpCode(string $s): string {
  $s = trim(str_replace("\0", '', $s));
  $s = preg_replace('/[^0-9A-Za-z]/', '', $s);
  return trim($s);
}

function isEligibleEmployee(mysqli $conn, string $emp_code): bool {
  $ELIGIBLE = ["FULL TIME","FULL TIME PROBATIONARY","PROBATIONARY"];
  $in = "'" . implode("','", array_map([$conn,'real_escape_string'], $ELIGIBLE)) . "'";
  $st = $conn->prepare("SELECT 1 FROM tbl_employee WHERE emp_code=? AND is_active='Active' AND emp_status IN ($in) LIMIT 1");
  if(!$st) return false;
  $st->bind_param("s", $emp_code);
  $st->execute();
  $ok = $st->get_result()->num_rows > 0;
  $st->close();
  return $ok;
}

function seedDailyRow(mysqli $conn, string $emp_code, string $att_date): void {
  $sql = "INSERT IGNORE INTO tbl_attendance_daily
            (emp_code, att_date, sched_in, sched_out, status, late_minutes, undertime_minutes, overtime_minutes, work_minutes, leave_days, present_days)
          VALUES
            (?, ?, '08:30:00','17:00:00','ABSENT',0,0,0,0,0.00,0.00)";
  $st = $conn->prepare($sql);
  if(!$st) return;
  $st->bind_param("ss", $emp_code, $att_date);
  $st->execute();
  $st->close();
}

function upsertDailyFromRawDay(mysqli $conn, string $emp_code, string $att_date): void {
  $sql = "
    INSERT INTO tbl_attendance_daily (emp_code, att_date, sched_in, sched_out, time_in, time_out, computed_at)
    SELECT
      r.emp_code,
      DATE(r.punch_time) AS att_date,
      '08:30:00' AS sched_in,
      '17:00:00' AS sched_out,
      MIN(r.punch_time) AS time_in,
      MAX(r.punch_time) AS time_out,
      NOW() AS computed_at
    FROM tbl_attendance_raw r
    WHERE r.emp_code = ?
      AND r.is_voided = 0
      AND DATE(r.punch_time) = ?
    GROUP BY r.emp_code, DATE(r.punch_time)
    ON DUPLICATE KEY UPDATE
      time_in = IF(tbl_attendance_daily.is_locked=1, tbl_attendance_daily.time_in, VALUES(time_in)),
      time_out = IF(tbl_attendance_daily.is_locked=1, tbl_attendance_daily.time_out, VALUES(time_out)),
      computed_at = IF(tbl_attendance_daily.is_locked=1, tbl_attendance_daily.computed_at, VALUES(computed_at))
  ";
  $st = $conn->prepare($sql);
  if(!$st) return;
  $st->bind_param("ss", $emp_code, $att_date);
  $st->execute();
  $st->close();
}

// (same as your current status engine; kept minimal here)
function runStatusEngineDay(mysqli $conn, string $emp_code, string $att_date): void {
  // keep your existing runStatusEngineDay body here (unchanged)
  // (to keep this answer readable, I’m not repeating it again)
}

// -----------------------------
// ZK Client over TCP 4370 with multi-auth attempts + probe
// -----------------------------
class PHPZK {
  private string $ip;
  private int $port;
  private $socket = null;
  private int $timeout = 8;
  private int $sessionId = 0;
  private int $replyId = 0;
  private int $commKey = 0;

  const CMD_CONNECT       = 1000;
  const CMD_EXIT          = 1001;
  const CMD_ENABLEDEVICE  = 1002;
  const CMD_DISABLEDEVICE = 1003;

  const CMD_AUTH          = 1102;
  const CMD_GET_TIME      = 201;   // lightweight probe (works on many)
  const CMD_GET_ATTLOG    = 1503;
  const CMD_PREPARE_DATA  = 1500;
  const CMD_DATA          = 1501;

  public function __construct(string $ip, int $port=4370, int $commKey=0){
    $this->ip = $ip;
    $this->port = $port;
    $this->commKey = max(0, $commKey);
  }

  private function createSocket(): void {
    $this->socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
    if ($this->socket === false) throw new Exception("Socket create failed");

    socket_set_option($this->socket, SOL_SOCKET, SO_RCVTIMEO, ['sec'=>$this->timeout,'usec'=>0]);
    socket_set_option($this->socket, SOL_SOCKET, SO_SNDTIMEO, ['sec'=>$this->timeout,'usec'=>0]);

    if (!@socket_connect($this->socket, $this->ip, $this->port)) {
      $err = socket_strerror(socket_last_error($this->socket));
      throw new Exception("TCP connect failed to {$this->ip}:{$this->port} ({$err})");
    }
  }

  private function checksum(string $buf): int {
    $sum = 0; $len = strlen($buf);
    for ($i=0; $i<$len; $i+=2){
      $val = ord($buf[$i]) + ((($i+1)<$len ? ord($buf[$i+1]) : 0) << 8);
      $sum += $val;
    }
    $sum = ($sum & 0xFFFF) + ($sum >> 16);
    $sum = ($sum & 0xFFFF) + ($sum >> 16);
    return ($sum ^ 0xFFFF) & 0xFFFF;
  }

  private function buildHeader(int $command, int $checksum, int $sessionId, int $replyId): string {
    return pack('vvvv', $command, $checksum, $sessionId, $replyId);
  }

  private function readExact(int $n): string {
    $data = '';
    while (strlen($data) < $n) {
      $buf = '';
      $need = $n - strlen($data);
      $r = @socket_recv($this->socket, $buf, $need, 0);
      if ($r === false) {
        $err = socket_strerror(socket_last_error($this->socket));
        throw new Exception("TCP recv failed ({$err})");
      }
      if ($r === 0) {
        throw new Exception("TCP connection closed by device");
      }
      $data .= $buf;
    }
    return $data;
  }

  private function readPacketBurst(): string {
    $pkt = $this->readExact(8);

    $more = '';
    socket_set_nonblock($this->socket);
    for ($i=0; $i<80; $i++) {
      $buf = '';
      $r = @socket_recv($this->socket, $buf, 65535, 0);
      if ($r === false || $r === 0 || $buf === '') break;
      $more .= $buf;
      if ($r < 4096) break;
    }
    socket_set_block($this->socket);

    return $pkt . $more;
  }

  private function sendCommand(int $command, string $data=''): string {
    if ($this->socket === null) $this->createSocket();

    $this->replyId = ($this->replyId + 1) & 0xFFFF;
    $header = $this->buildHeader($command, 0, $this->sessionId, $this->replyId);
    $packet = $header . $data;

    $chksum = $this->checksum($packet);
    $header = $this->buildHeader($command, $chksum, $this->sessionId, $this->replyId);
    $packet = $header . $data;

    $sent = @socket_write($this->socket, $packet, strlen($packet));
    if ($sent === false) {
      $err = socket_strerror(socket_last_error($this->socket));
      throw new Exception("Send failed ({$err})");
    }

    $buf = $this->readPacketBurst();

    if (strlen($buf) >= 8) {
      $hdr = unpack('vcommand/vchecksum/vsessionId/vreplyId', substr($buf,0,8));
      $this->sessionId = (int)($hdr['sessionId'] ?? 0);
    }

    return $buf;
  }

  private function authPayloadVariants(int $commKey, int $sessionId): array {
    $derived = ($commKey ^ $sessionId) & 0xFFFF;

    // Different firmwares expect different payload packing.
    return [
      pack('vv', $derived, 0),
      pack('vv', $derived, 50),
      pack('V', $derived),              // 4 bytes
      pack('V', ($derived << 16) | 0),   // 4 bytes combined
      pack('vvv', $derived, 0, 0),       // 6 bytes
    ];
  }

  public function connect(): array {
    // CONNECT
    $connectReply = $this->sendCommand(self::CMD_CONNECT);

    // If commKey is set, try AUTH attempts
    $authUsed = null;
    if ($this->commKey > 0) {
      $ok = false;
      $variants = $this->authPayloadVariants($this->commKey, $this->sessionId);
      foreach ($variants as $idx => $payload) {
        try {
          $this->sendCommand(self::CMD_AUTH, $payload);
          $authUsed = "variant#" . ($idx+1) . " len=" . strlen($payload);
          $ok = true;
          break;
        } catch (Throwable $e) {
          // try next
        }
      }
      if (!$ok) {
        throw new Exception("AUTH failed (all variants). Check device Comm Key.");
      }
    }

    // PROBE (if device drops here, SDK is blocked/whitelist/cloud)
    $this->sendCommand(self::CMD_GET_TIME);

    return ['auth_used'=>$authUsed];
  }

  public function disconnect(): void {
    try { $this->sendCommand(self::CMD_EXIT); } catch(Throwable $e){}
    if ($this->socket) @socket_close($this->socket);
    $this->socket = null;
  }

  public function disableDevice(): void { $this->sendCommand(self::CMD_DISABLEDEVICE); }
  public function enableDevice(): void { $this->sendCommand(self::CMD_ENABLEDEVICE); }

  public function getAttendanceRawWithSize(): array {
    $first = $this->sendCommand(self::CMD_GET_ATTLOG);

    $payload = '';
    $expectSize = 0;

    $handlePacket = function(string $pkt) use (&$payload, &$expectSize) {
      if (strlen($pkt) < 8) return 0;
      $hdr = unpack('vcommand/vchecksum/vsessionId/vreplyId', substr($pkt,0,8));
      $cmd = (int)($hdr['command'] ?? 0);

      if ($cmd === self::CMD_PREPARE_DATA) {
        if (strlen($pkt) >= 12) {
          $expectSize = unpack('V', substr($pkt, 8, 4))[1] ?? 0;
        }
        if (strlen($pkt) > 12) $payload .= substr($pkt, 12);
      } else {
        if (strlen($pkt) > 8) $payload .= substr($pkt, 8);
      }
      return $cmd;
    };

    $firstCmd = $handlePacket($first);

    $start = microtime(true);
    $maxSeconds = 12.0;

    while (true) {
      if ((microtime(true) - $start) > $maxSeconds) break;
      try {
        $pkt = $this->readPacketBurst();
      } catch(Throwable $e) {
        break;
      }
      $handlePacket($pkt);
      if ($expectSize > 0 && strlen($payload) >= $expectSize) break;
    }

    return [
      'data'=>$payload,
      'expected'=>$expectSize,
      'got'=>strlen($payload),
      'first_cmd'=>$firstCmd
    ];
  }
}

// -----------------------------
// Binary parsing (same as your existing)
// -----------------------------
function parseBinaryAttendance(string $data): array {
  $best = ['count'=>0, 'logs'=>[], 'recSize'=>0];
  $candidates = [40, 16, 32, 52];

  foreach($candidates as $recSize){
    $logs = [];
    $len = strlen($data);
    if ($len < $recSize) continue;

    for($i=0; $i+$recSize <= $len; $i += $recSize){
      $rec = substr($data, $i, $recSize);

      $pin = '';
      $ts = null;
      $verify = '';
      $state = '';

      if ($recSize === 40) {
        $pin = cleanEmpCode(substr($rec, 2, 24));
        $t = null;
        foreach([27, 24, 16, 14] as $off){
          if ($off+4 <= 40){
            $raw = unpack('V', substr($rec, $off, 4))[1] ?? 0;
            $dt = zkDecodeTime((int)$raw);
            if ($dt !== null) { $t = $dt; break; }
          }
        }
        $ts = $t;
        $verify = (string)(ord($rec[12] ?? "\0"));
        $state  = (string)(ord($rec[11] ?? "\0"));

      } elseif ($recSize === 16) {
        $pin = cleanEmpCode(substr($rec, 0, 9));
        $raw = unpack('V', substr($rec, 10, 4))[1] ?? 0;
        $ts = zkDecodeTime((int)$raw);
        $verify = (string)(ord($rec[4] ?? "\0"));
        $state  = (string)(ord($rec[5] ?? "\0"));

      } else {
        $pin = cleanEmpCode($rec);
        $t = null;
        foreach([($recSize-4), ($recSize-8), 24, 16, 12] as $off){
          if ($off >= 0 && $off+4 <= $recSize){
            $raw = unpack('V', substr($rec, $off, 4))[1] ?? 0;
            $dt = zkDecodeTime((int)$raw);
            if ($dt !== null) { $t = $dt; break; }
          }
        }
        $ts = $t;
      }

      if ($pin === '' || $ts === null) continue;
      if (strlen($pin) < 2) continue;

      $logs[] = ['pin'=>$pin,'datetime'=>$ts,'verify'=>$verify,'state'=>$state];
    }

    if (count($logs) > $best['count']) {
      $best = ['count'=>count($logs), 'logs'=>$logs, 'recSize'=>$recSize];
    }
  }

  $uniq = [];
  foreach($best['logs'] as $r){
    $k = $r['pin'].'|'.$r['datetime'];
    $uniq[$k] = $r;
  }
  $best['logs'] = array_values($uniq);

  return $best;
}

// -----------------------------
// DB devices
// -----------------------------
$onlyDeviceId = isset($_GET['device_id']) ? (int)$_GET['device_id'] : 0;

$hasCommKey = hasColumn($conn, "tbl_bio_device", "comm_key");
$cols = "device_id, device_name, ip_address, port, serial_no, model";
if ($hasCommKey) $cols .= ", comm_key";

$q = "SELECT {$cols} FROM tbl_bio_device WHERE is_active=1";
if($onlyDeviceId > 0) $q .= " AND device_id=".(int)$onlyDeviceId;
$q .= " ORDER BY device_id ASC";

$rs = $conn->query($q);
if(!$rs) respond(false, "DB error: ".$conn->error);

$devices = [];
while($d = $rs->fetch_assoc()) $devices[] = $d;
if(empty($devices)) respond(false, "No active bio devices found.");

// insert stmt
$ins = $conn->prepare("
  INSERT IGNORE INTO tbl_attendance_raw
    (device_id, emp_code, punch_time, verify_mode, punch_type, work_code, source, payload)
  VALUES
    (?, ?, ?, ?, ?, NULL, 'PULL', ?)
");
if(!$ins) respond(false, "Prepare insert failed: ".$conn->error);

$totalInserted = 0;
$totalParsed = 0;
$totalBytes = 0;
$errors = [];
$dumps = [];
$deviceStats = [];

foreach($devices as $dev){
  $device_id = (int)$dev['device_id'];
  $ip = (string)$dev['ip_address'];
  $port = (int)($dev['port'] ?? 4370);
  if($port !== 4370) continue;

  $commKey = (int)($dev['comm_key'] ?? 0);

  try{
    $zk = new PHPZK($ip, $port, $commKey);

    // CONNECT+AUTH+PROBE
    $connInfo = $zk->connect();

    $zk->disableDevice();

    $raw = $zk->getAttendanceRawWithSize();
    $rawData = $raw['data'] ?? '';
    $totalBytes += strlen($rawData);

    $ts = date('Ymd_His');
    $binFile = __DIR__ . "/zk_pull_dump_device{$device_id}_{$ts}.bin";
    $txtFile = __DIR__ . "/zk_pull_dump_device{$device_id}_{$ts}.txt";
    @file_put_contents($binFile, $rawData);
    @file_put_contents($txtFile, $rawData);
    $dumps[] = ['device_id'=>$device_id, 'bin'=>basename($binFile), 'txt'=>basename($txtFile)];

    $parsed = parseBinaryAttendance($rawData);
    $logs = $parsed['logs'] ?? [];
    $totalParsed += count($logs);

    $deviceStats[] = [
      'device_id'=>$device_id,
      'ip'=>$ip,
      'comm_key'=>$commKey,
      'auth_used'=>$connInfo['auth_used'] ?? null,
      'expected_bytes'=>$raw['expected'] ?? 0,
      'got_bytes'=>$raw['got'] ?? 0,
      'first_cmd_hex'=>sprintf("0x%04X", (int)($raw['first_cmd'] ?? 0)),
      'record_size_guess'=>$parsed['recSize'] ?? 0,
      'parsed_logs'=>count($logs)
    ];

    $affected = [];
    $conn->begin_transaction();

    foreach($logs as $lg){
      $emp_code = trim((string)($lg['pin'] ?? ''));
      $punch_time = trim((string)($lg['datetime'] ?? ''));
      if($emp_code === '' || $punch_time === '') continue;

      $dt = date_create($punch_time);
      if(!$dt) continue;
      $punch_time = $dt->format('Y-m-d H:i:s');

      $verify = (string)($lg['verify'] ?? '');
      $state  = (string)($lg['state'] ?? '');

      $payload = json_encode([
        'device_id'=>$device_id,
        'ip'=>$ip,
        'serial_no'=>$dev['serial_no'] ?? null,
        'model'=>$dev['model'] ?? null,
        'pin'=>$emp_code,
        'state'=>$state,
        'verify'=>$verify
      ], JSON_UNESCAPED_SLASHES);

      $ins->bind_param("isssss", $device_id, $emp_code, $punch_time, $verify, $state, $payload);
      $ins->execute();

      if($ins->affected_rows === 1){
        $totalInserted++;
        $att_date = substr($punch_time, 0, 10);
        $affected[$emp_code.'|'.$att_date] = ['emp'=>$emp_code,'date'=>$att_date];
      }
    }

    foreach($affected as $it){
      $emp = $it['emp']; $date = $it['date'];
      if(!isEligibleEmployee($conn, $emp)) continue;

      seedDailyRow($conn, $emp, $date);
      upsertDailyFromRawDay($conn, $emp, $date);
      runStatusEngineDay($conn, $emp, $date);
    }

    $conn->commit();

    $zk->enableDevice();
    $zk->disconnect();

  } catch(Throwable $e){
    try { $conn->rollback(); } catch(Throwable $x){}
    $errors[] = "Device {$dev['device_name']} ({$ip}:{$port}) error: ".$e->getMessage();
    try { if(isset($zk)) $zk->disconnect(); } catch(Throwable $x){}
  }
}

$ins->close();

respond(true, "Pull completed.", [
  'pulled_bytes'=>$totalBytes,
  'parsed_logs'=>$totalParsed,
  'inserted_new'=>$totalInserted,
  'device_stats'=>$deviceStats,
  'dumps'=>$dumps,
  'errors'=>$errors
]);