<?php
/**
 * Submit Survey - Multi-Questionnaire Support
 */
date_default_timezone_set('Africa/Nairobi');
// Disable error display for production (faster)
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Database configuration
$servername = "localhost";
$username = "vxjtgclw_nairobi_survey";
$password = "FB=4x?80r=]wK;03";
$dbname = "vxjtgclw_nairobi_survey";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

// Set charset and timezone
$conn->set_charset("utf8mb4");
$conn->query("SET time_zone = '+03:00'");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Validate required fields
    $required_fields = ['enumerator_name', 'questionnaire_type'];
    $missing_fields = [];

    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            $missing_fields[] = $field;
        }
    }
    
    if (!empty($missing_fields)) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error', 
            'message' => 'Required fields missing: ' . implode(', ', $missing_fields),
            'missing_fields' => $missing_fields
        ]);
        exit;
    }
    
    // Helper function to get POST value
    function getPostValue($key, $default = '') {
        return isset($_POST[$key]) && $_POST[$key] !== '' ? $_POST[$key] : $default;
    }
    
    // Helper function to get float value  
    function getPostFloat($key) {
        return !empty($_POST[$key]) && $_POST[$key] !== '' ? (float)$_POST[$key] : null;
    }
    
    // Get basic information (optimized - direct access)
    $questionnaire_type = $_POST['questionnaire_type'] ?? '';
    $session_id = $_POST['session_id'] ?? '';
    $enumerator_name = $_POST['enumerator_name'] ?? '';
    $enumerator_location = $_POST['enumerator_location'] ?? '';
    $survey_location = $_POST['survey_location'] ?? '';
    $latitude = getPostFloat('latitude');
    $longitude = getPostFloat('longitude');
    $location_accuracy = getPostFloat('location_accuracy');
    $location_method = $_POST['location_method'] ?? 'manual';
    
    // Basic demographics
    $gender = $_POST['gender'] ?? '';
    $age = $_POST['age'] ?? '';
    $education = $_POST['education'] ?? '';
    $occupation = $_POST['occupation'] ?? '';
    $occupation_other = $_POST['occupation_other'] ?? '';
    $income = $_POST['income'] ?? '';
    $sub_county = $_POST['sub_county'] ?? '';
    $ward = $_POST['ward'] ?? '';
    $estate = $_POST['estate'] ?? '';
    $residence_privacy = isset($_POST['residence_privacy']) ? 1 : 0;
    
    // Collect questionnaire-specific data (optimized)
    $questionnaire_data = [];
    $basic_fields = [
        'questionnaire_type', 'session_id', 'enumerator_name', 'enumerator_location',
        'survey_location', 'latitude', 'longitude', 'location_accuracy', 'location_method',
        'gender', 'age', 'education', 'occupation', 'occupation_other', 'income',
        'sub_county', 'ward', 'estate', 'residence_privacy'
    ];
    
    foreach ($_POST as $key => $value) {
        if (!in_array($key, $basic_fields)) {
            $questionnaire_data[$key] = is_array($value) ? $value : $value;
        }
    }
    
    // Convert to JSON (optimized - no unnecessary encoding)
    $questionnaire_data_json = !empty($questionnaire_data) ? json_encode($questionnaire_data, JSON_UNESCAPED_UNICODE) : null;
    
    $submission_time = date('Y-m-d H:i:s');
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    $user_agent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255); // Limit length for performance
    
    try {
        // Optimized prepared statement
        $sql = "INSERT INTO survey_responses (
            questionnaire_type, session_id,
            enumerator_name, enumerator_location, survey_location,
            latitude, longitude, location_accuracy, location_method,
            gender, age, education, occupation, occupation_other, income,
            sub_county, ward, estate, residence_privacy,
            questionnaire_data,
            submission_time, ip_address, user_agent
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("sssssdddissssssssssssss",
            $questionnaire_type, $session_id,
            $enumerator_name, $enumerator_location, $survey_location,
            $latitude, $longitude, $location_accuracy, $location_method,
            $gender, $age, $education, $occupation, $occupation_other, $income,
            $sub_county, $ward, $estate, $residence_privacy,
            $questionnaire_data_json,
            $submission_time, $ip_address, $user_agent
        );
        
        // Execute and get result immediately
        $execute_result = $stmt->execute();
        
        if ($execute_result) {
            $insert_id = $conn->insert_id;
            $stmt->close();
            
            // Fast response without extra processing
            http_response_code(200);
            echo json_encode([
                'status' => 'success', 
                'message' => 'Survey submitted successfully!',
                'id' => $insert_id
            ], JSON_UNESCAPED_UNICODE);
            exit;
        } else {
            throw new Exception('Execute failed: ' . $stmt->error);
        }
        
    } catch (Exception $e) {
        if (isset($stmt)) $stmt->close();
        http_response_code(500);
        echo json_encode([
            'status' => 'error', 
            'message' => 'Failed to save survey. Please try again.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
} else {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Only POST method allowed']);
}

$conn->close();
?>
