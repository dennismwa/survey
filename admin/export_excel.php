<?php
/**
 * Excel Export - Questionnaire System
 *
 * FLOW: Database → Explicit SELECT (whitelisted columns) → Config-driven field mapping → CSV
 *
 * This export uses ONLY fields defined in:
 * - admin/export_config.php (common fields)
 * - questionnaire_definitions.php (questionnaire-specific questions)
 *
 * Legacy Transport Survey fields are NEVER included.
 */
date_default_timezone_set('Africa/Nairobi');
ob_start();
session_start();

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

// Load export configuration (single source of truth for allowed fields)
require_once __DIR__ . '/export_config.php';

// Database connection
$servername = "localhost";
$username = "vxjtgclw_nairobi_survey";
$password = "FB=4x?80r=]wK;03";
$dbname = "vxjtgclw_nairobi_survey";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->query("SET time_zone = '+03:00'");

// Load questionnaire definitions (source of questionnaire-specific fields)
$definitions_path = dirname(__DIR__) . '/questionnaire_definitions.php';
if (!file_exists($definitions_path)) {
    die("Error: questionnaire_definitions.php not found");
}
$questionnaire_definitions = require $definitions_path;

// -----------------------------------------------------------------------------
// Build WHERE clause
// -----------------------------------------------------------------------------
$where_conditions = [];
$filename_suffix = "";
$filtered_type = null;

if (isset($_POST['selected_ids'])) {
    $selected_ids = json_decode($_POST['selected_ids'], true);
    if (!empty($selected_ids) && is_array($selected_ids)) {
        $ids_string = implode(',', array_map('intval', $selected_ids));
        $where_conditions[] = "id IN ($ids_string)";
        $filename_suffix = "_selected";
    }
}

if (isset($_GET['type']) && !empty($_GET['type'])) {
    $filtered_type = $conn->real_escape_string($_GET['type']);
    $where_conditions[] = "questionnaire_type = '$filtered_type'";
    $filename_suffix = "_" . $filtered_type;
}

if (isset($_GET['export']) && $_GET['export'] === 'current') {
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    if (!empty($search)) {
        $search_escaped = $conn->real_escape_string($search);
        $search_conditions = [
            "id LIKE '%$search_escaped%'",
            "gender LIKE '%$search_escaped%'",
            "age LIKE '%$search_escaped%'",
            "education LIKE '%$search_escaped%'",
            "survey_location LIKE '%$search_escaped%'",
            "enumerator_name LIKE '%$search_escaped%'",
            "questionnaire_type LIKE '%$search_escaped%'"
        ];
        $where_conditions[] = "(" . implode(" OR ", $search_conditions) . ")";
        $filename_suffix = "_filtered";
    }
}

if (isset($_GET['questionnaire_type']) && !empty($_GET['questionnaire_type'])) {
    $type_escaped = $conn->real_escape_string($_GET['questionnaire_type']);
    $filtered_type = $type_escaped;
    $where_conditions[] = "questionnaire_type = '$type_escaped'";
    if (empty($filename_suffix)) {
        $filename_suffix = "_" . $type_escaped;
    }
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// -----------------------------------------------------------------------------
// Explicit SELECT - ONLY whitelisted columns + questionnaire_data
// Prevents legacy columns from ever reaching the export layer
// -----------------------------------------------------------------------------
$select_list = implode(', ', array_map(function($c) use ($conn) {
    return '`' . $conn->real_escape_string($c) . '`';
}, $export_select_columns));
$select_list .= ', questionnaire_data';

$query = "SELECT $select_list FROM survey_responses $where_clause ORDER BY submission_time DESC";
$result = $conn->query($query);

if (!$result) {
    die("Query failed: " . $conn->error);
}

// -----------------------------------------------------------------------------
// Get export field config (headers, question_ids) from config
// -----------------------------------------------------------------------------
$export_config = getExportFieldConfig($questionnaire_definitions, $filtered_type);
$headers = $export_config['headers'];
$question_ids = $export_config['question_ids'];

// -----------------------------------------------------------------------------
// Build CSV rows using config-driven serializer
// -----------------------------------------------------------------------------
$csv_data = [];
$csv_data[] = $headers;
$row_count = 0;

while ($row = $result->fetch_assoc()) {
    $row_count++;

    $questionnaire_data = [];
    if (!empty($row['questionnaire_data'])) {
        $decoded = json_decode($row['questionnaire_data'], true);
        if (is_array($decoded)) {
            $questionnaire_data = $decoded;
        }
    }

    $data_row = buildExportRow($row, $question_ids, $questionnaire_data, $export_common_fields);
    $csv_data[] = $data_row;
}

// -----------------------------------------------------------------------------
// Output CSV
// -----------------------------------------------------------------------------
$timestamp = date('Y-m-d_H-i-s');
$filename = "survey_responses{$filename_suffix}_{$timestamp}_({$row_count}_records).csv";

ob_clean();
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-cache, must-revalidate');
header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

foreach ($csv_data as $r) {
    fputcsv($output, $r);
}

fclose($output);
$conn->close();
exit;
