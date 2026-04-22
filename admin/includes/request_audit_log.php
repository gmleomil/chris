<?php
if (!function_exists('write_request_audit_log')) {
    function write_request_audit_log($conn, $data = [])
    {
        $module_name          = trim((string)($data['module_name'] ?? ''));
        $request_type         = trim((string)($data['request_type'] ?? ''));
        $request_id           = isset($data['request_id']) && $data['request_id'] !== '' ? (int)$data['request_id'] : null;
        $emp_id               = isset($data['emp_id']) && $data['emp_id'] !== '' ? (int)$data['emp_id'] : null;
        $emp_code             = isset($data['emp_code']) && $data['emp_code'] !== '' ? (int)$data['emp_code'] : null;

        $actor_type           = trim((string)($data['actor_type'] ?? ''));
        $actor_id             = isset($data['actor_id']) && $data['actor_id'] !== '' ? (int)$data['actor_id'] : null;
        $actor_name           = trim((string)($data['actor_name'] ?? ''));
        $action_taken         = trim((string)($data['action_taken'] ?? ''));
        $action_details       = trim((string)($data['action_details'] ?? ''));

        $request_submitted_at = !empty($data['request_submitted_at']) ? (string)$data['request_submitted_at'] : null;
        $request_processed_at = !empty($data['request_processed_at']) ? (string)$data['request_processed_at'] : null;
        $turnaround_hours     = (isset($data['turnaround_hours']) && $data['turnaround_hours'] !== '') ? (float)$data['turnaround_hours'] : null;
        $turnaround_days      = (isset($data['turnaround_days']) && $data['turnaround_days'] !== '') ? (float)$data['turnaround_days'] : null;

        $ip_address           = trim((string)($data['ip_address'] ?? ($_SERVER['REMOTE_ADDR'] ?? '')));

        if ($module_name === '' || $request_type === '' || $actor_type === '' || $actor_name === '' || $action_taken === '') {
            return false;
        }

        $sql = "
            INSERT INTO tbl_request_audit_logs (
                module_name,
                request_type,
                request_id,
                emp_id,
                emp_code,
                actor_type,
                actor_id,
                actor_name,
                action_taken,
                action_details,
                request_submitted_at,
                request_processed_at,
                turnaround_hours,
                turnaround_days,
                ip_address,
                action_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ";

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            return false;
        }

        $stmt->bind_param(
            "ssiiisisssssdds",
            $module_name,
            $request_type,
            $request_id,
            $emp_id,
            $emp_code,
            $actor_type,
            $actor_id,
            $actor_name,
            $action_taken,
            $action_details,
            $request_submitted_at,
            $request_processed_at,
            $turnaround_hours,
            $turnaround_days,
            $ip_address
        );

        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }
}

if (!function_exists('compute_turnaround_metrics')) {
    function compute_turnaround_metrics($requested_at, $processed_at = null)
    {
        $result = [
            'hours' => null,
            'days'  => null
        ];

        if (empty($requested_at)) {
            return $result;
        }

        try {
            $start = new DateTime((string)$requested_at);
            $end   = !empty($processed_at) ? new DateTime((string)$processed_at) : new DateTime();

            $seconds = $end->getTimestamp() - $start->getTimestamp();
            if ($seconds < 0) {
                $seconds = 0;
            }

            $result['hours'] = round($seconds / 3600, 2);
            $result['days']  = round($seconds / 86400, 2);
        } catch (Exception $e) {
            $result['hours'] = null;
            $result['days']  = null;
        }

        return $result;
    }
}

if (!function_exists('format_turnaround_text')) {
    function format_turnaround_text($hours)
    {
        if ($hours === null || $hours === '') {
            return '';
        }

        $hours = (float)$hours;
        if ($hours < 0) {
            $hours = 0;
        }

        $totalMinutes = (int)round($hours * 60);
        $days = floor($totalMinutes / 1440);
        $remainingMinutes = $totalMinutes % 1440;
        $hrs = floor($remainingMinutes / 60);
        $mins = $remainingMinutes % 60;

        $parts = [];
        if ($days > 0) {
            $parts[] = $days . ' day' . ($days > 1 ? 's' : '');
        }
        if ($hrs > 0) {
            $parts[] = $hrs . ' hour' . ($hrs > 1 ? 's' : '');
        }
        if ($mins > 0 || empty($parts)) {
            $parts[] = $mins . ' minute' . ($mins > 1 ? 's' : '');
        }

        return implode(' ', $parts);
    }
}
?>