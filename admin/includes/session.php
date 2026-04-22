<?php
	session_start();
	include 'includes/conn.php';

	if(!isset($_SESSION['admin']) || trim((string)$_SESSION['admin']) == ''){
		header('location: index.php');
		exit();
	}

	$admin_id = (int)$_SESSION['admin'];

	$stmt = $conn->prepare("
		SELECT
			ua_id,
			ua_user_name,
			ua_password,
			ua_first_name,
			ua_last_name,
			ua_account_type,
			ua_log_status,
			privacy_accepted,
			privacy_accepted_at,
			privacy_ip
		FROM tbl_user_account
		WHERE ua_id = ?
		LIMIT 1
	");

	if(!$stmt){
		session_unset();
		session_destroy();
		header('location: index.php');
		exit();
	}

	$stmt->bind_param("i", $admin_id);
	$stmt->execute();
	$result = $stmt->get_result();
	$user = $result ? $result->fetch_assoc() : null;
	$stmt->close();

	if(!$user){
		session_unset();
		session_destroy();
		header('location: index.php');
		exit();
	}

	// allow only active admin accounts
	$logStatus = trim((string)($user['ua_log_status'] ?? ''));
	if(strcasecmp($logStatus, 'Active') !== 0){
		session_unset();
		session_destroy();
		header('location: index.php');
		exit();
	}

	// refresh some session values if needed
	$_SESSION['admin'] = (int)$user['ua_id'];

	// -------------------------------
	// CENTRALIZED ADMIN PRIVACY GUARD
	// -------------------------------
	$currentPage = basename($_SERVER['PHP_SELF']);

	$allowedPages = [
		'index.php',
		'login.php',
		'privacy_policy.php',
		'privacy_consent.php',
		'privacy_consent_save.php',
		'logout.php'
	];

	$privacyAccepted = (int)($user['privacy_accepted'] ?? 0);

	if($privacyAccepted !== 1 && !in_array($currentPage, $allowedPages, true)){
		$_SESSION['error'] = 'Please accept the Data Privacy Agreement first.';
		header('location: privacy_consent.php');
		exit();
	}
?>