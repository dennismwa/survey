<?php
date_default_timezone_set('Africa/Nairobi');
// admin/generate_report.php - Complete WOD Analysis Report with Multi-Questionnaire Support
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

// Database connection
$servername = "localhost";
$username = "vxjtgclw_nairobi_survey";
$password = "FB=4x?80r=]wK;03";
$dbname = "vxjtgclw_nairobi_survey";

$conn = null;

try {
    $conn = new mysqli($servername, $username, $password, $dbname);

    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
 $conn->query("SET time_zone = '+03:00'");
    
    // Get questionnaire type filter
    $questionnaire_type = isset($_GET['type']) ? $_GET['type'] : '';
    
    // Helper function to build WHERE clause
    function buildWhere($base_where, $additional_condition) {
        if (empty($base_where)) {
            return "WHERE " . $additional_condition;
        } else {
            return $base_where . " AND " . $additional_condition;
        }
    }
    
    $base_where = $questionnaire_type ? "WHERE questionnaire_type = '" . $conn->real_escape_string($questionnaire_type) . "'" : '';

    // Load questionnaire definitions for labels and type-specific logic
    $definitions_path = dirname(__DIR__) . '/questionnaire_definitions.php';
    $questionnaire_definitions = file_exists($definitions_path) ? require $definitions_path : [];
 
    // Get comprehensive statistics
    $stats = [
        'total_responses' => 0,
        'this_month' => 0,
        'male_count' => 0,
        'female_count' => 0,
        'no_car' => 0,
        'daily_walkers' => 0,
        'feel_safe' => 0,
        'walkway_extremely_important' => 0,
        'very_dissatisfied_comfort' => 0,
        'vulnerable_poorly_accommodated' => 0
    ];

    // Basic statistics
    $result = $conn->query("SELECT COUNT(*) as count FROM survey_responses $base_where");
    if ($result) {
        $stats['total_responses'] = $result->fetch_assoc()['count'];
    }

    $result = $conn->query("SELECT COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "MONTH(submission_time) = MONTH(NOW()) AND YEAR(submission_time) = YEAR(NOW())"));
    if ($result) {
        $stats['this_month'] = $result->fetch_assoc()['count'];
    }

    // Gender distribution (support both lowercase legacy and capitalized e.g. Pedestrians)
    $result = $conn->query("SELECT COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "(LOWER(TRIM(COALESCE(gender,''))) = 'male' OR gender = 'Male')"));
    if ($result) {
        $stats['male_count'] = $result->fetch_assoc()['count'];
    }
    $result = $conn->query("SELECT COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "(LOWER(TRIM(COALESCE(gender,''))) = 'female' OR gender = 'Female')"));
    if ($result) {
        $stats['female_count'] = $result->fetch_assoc()['count'];
    }

    // Transportation patterns
    $result = $conn->query("SELECT COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "car_ownership = 'no'"));
    if ($result) {
        $stats['no_car'] = $result->fetch_assoc()['count'];
    }

    $result = $conn->query("SELECT COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "walking_usage = 'daily'"));
    if ($result) {
        $stats['daily_walkers'] = $result->fetch_assoc()['count'];
    }

    // Safety perception
    $result = $conn->query("SELECT COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "general_safety IN ('safe', 'very_safe')"));
    if ($result) {
        $stats['feel_safe'] = $result->fetch_assoc()['count'];
    }

    // WOD-specific metrics
    $result = $conn->query("SELECT COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "walkway_importance = 'extremely_important'"));
    if ($result) {
        $stats['walkway_extremely_important'] = $result->fetch_assoc()['count'];
    }

    $result = $conn->query("SELECT COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "comfort_satisfaction IN ('very_dissatisfied', 'dissatisfied')"));
    if ($result) {
        $stats['very_dissatisfied_comfort'] = $result->fetch_assoc()['count'];
    }

    $result = $conn->query("SELECT COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "vulnerable_accommodation IN ('not_at_all', 'slightly')"));
    if ($result) {
        $stats['vulnerable_poorly_accommodated'] = $result->fetch_assoc()['count'];
    }

    // Pedestrians-specific stats from questionnaire_data (overrides legacy when type is pedestrians)
    if ($questionnaire_type === 'pedestrians') {
        $result = $conn->query("SELECT questionnaire_data FROM survey_responses WHERE questionnaire_type = 'pedestrians' AND questionnaire_data IS NOT NULL");
        if ($result) {
            $feel_safe = 0;
            $total = 0;
            while ($row = $result->fetch_assoc()) {
                $data = json_decode($row['questionnaire_data'], true);
                if ($data && isset($data['daytime_safety'])) {
                    $total++;
                    if (in_array($data['daytime_safety'], ['Safe', 'Very safe'])) {
                        $feel_safe++;
                    }
                }
            }
            $stats['feel_safe'] = $feel_safe;
        }
    }

    // Drivers-specific stats from questionnaire_data
    if ($questionnaire_type === 'drivers') {
        $result = $conn->query("SELECT questionnaire_data FROM survey_responses WHERE questionnaire_type = 'drivers' AND questionnaire_data IS NOT NULL");
        if ($result) {
            $yield_count = $clear_zones = $adequate_light = 0;
            $total = 0;
            while ($row = $result->fetch_assoc()) {
                $data = json_decode($row['questionnaire_data'], true);
                if (!$data) continue;
                $total++;
                if (isset($data['yield_to_pedestrians']) && in_array($data['yield_to_pedestrians'], ['Always', 'Often'])) $yield_count++;
                if (isset($data['pedestrian_zones_clarity']) && in_array($data['pedestrian_zones_clarity'], ['Very clear', 'Clear'])) $clear_zones++;
                if (isset($data['street_lighting_adequacy']) && in_array($data['street_lighting_adequacy'], ['Very adequate', 'Adequate'])) $adequate_light++;
            }
            $stats['feel_safe'] = $yield_count;
            $stats['walkway_extremely_important'] = $clear_zones;
            $stats['vulnerable_poorly_accommodated'] = $adequate_light;
        }
    }

    // Vendors-specific stats from questionnaire_data
    if ($questionnaire_type === 'vendors') {
        $result = $conn->query("SELECT questionnaire_data FROM survey_responses WHERE questionnaire_type = 'vendors' AND questionnaire_data IS NOT NULL");
        if ($result) {
            $adequate_light = $designated_space = $fair_enforcement = 0;
            $total = 0;
            while ($row = $result->fetch_assoc()) {
                $data = json_decode($row['questionnaire_data'], true);
                if (!$data) continue;
                $total++;
                if (isset($data['street_lighting']) && in_array($data['street_lighting'], ['Very adequate', 'Adequate'])) $adequate_light++;
                if (isset($data['designated_space']) && ($data['designated_space'] ?? '') === 'Yes') $designated_space++;
                if (isset($data['enforcement_fairness']) && in_array($data['enforcement_fairness'], ['Very fair and consistent', 'Fair and consistent'])) $fair_enforcement++;
            }
            $stats['feel_safe'] = $adequate_light;
            $stats['walkway_extremely_important'] = $designated_space;
            $stats['vulnerable_poorly_accommodated'] = $fair_enforcement;
        }
    }

    // Government Officials-specific stats from questionnaire_data
    if ($questionnaire_type === 'government_officials') {
        $result = $conn->query("SELECT questionnaire_data FROM survey_responses WHERE questionnaire_type = 'government_officials' AND questionnaire_data IS NOT NULL");
        if ($result) {
            $good_excellent = $fair_worse = $effective_enforcement = 0;
            $total = 0;
            while ($row = $result->fetch_assoc()) {
                $data = json_decode($row['questionnaire_data'], true);
                if (!$data) continue;
                $total++;
                if (isset($data['facilities_condition']) && in_array($data['facilities_condition'], ['Excellent', 'Good'])) $good_excellent++;
                if (isset($data['facilities_condition']) && in_array($data['facilities_condition'], ['Fair', 'Poor', 'Very poor'])) $fair_worse++;
                if (isset($data['enforcement_effectiveness']) && in_array($data['enforcement_effectiveness'], ['Very effective', 'Effective'])) $effective_enforcement++;
            }
            $stats['feel_safe'] = $good_excellent;
            $stats['walkway_extremely_important'] = $fair_worse;
            $stats['vulnerable_poorly_accommodated'] = $effective_enforcement;
        }
    }

    // COMPREHENSIVE DATA ANALYSIS - All Fields
    
    // 1. Demographics Analysis
    $demographics = [];
    
    // Age distribution
    $result = $conn->query("SELECT age, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "age IS NOT NULL") . " GROUP BY age");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $demographics['age'][$row['age']] = $row['count'];
        }
    }

    // Education distribution
    $result = $conn->query("SELECT education, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "education IS NOT NULL") . " GROUP BY education");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $demographics['education'][$row['education']] = $row['count'];
        }
    }

    // Occupation distribution
    $result = $conn->query("SELECT occupation, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "occupation IS NOT NULL") . " GROUP BY occupation");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $demographics['occupation'][$row['occupation']] = $row['count'];
        }
    }

    // Income distribution
    $result = $conn->query("SELECT income, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "income IS NOT NULL") . " GROUP BY income");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $demographics['income'][$row['income']] = $row['count'];
        }
    }

    // 2. Location Analysis
    $location_data = [];
    
    // Sub-county distribution
    $result = $conn->query("SELECT sub_county, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "sub_county IS NOT NULL AND sub_county != ''") . " GROUP BY sub_county ORDER BY count DESC");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $location_data['sub_county'][$row['sub_county']] = $row['count'];
        }
    }

    // Ward distribution
    $result = $conn->query("SELECT ward, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "ward IS NOT NULL AND ward != ''") . " GROUP BY ward ORDER BY count DESC LIMIT 10");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $location_data['ward'][$row['ward']] = $row['count'];
        }
    }

    // Survey location distribution
    $result = $conn->query("SELECT survey_location, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "survey_location IS NOT NULL AND survey_location != ''") . " GROUP BY survey_location ORDER BY count DESC LIMIT 10");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $location_data['survey_location'][$row['survey_location']] = $row['count'];
        }
    }

    // GPS coordinates capture count
    $result = $conn->query("SELECT COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "latitude IS NOT NULL AND longitude IS NOT NULL"));
    $location_data['with_gps_count'] = $result ? $result->fetch_assoc()['count'] : 0;

    // 3. Transportation Analysis
    $transport_data = [];
    
    // Car ownership
    $result = $conn->query("SELECT car_ownership, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "car_ownership IS NOT NULL") . " GROUP BY car_ownership");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $transport_data['car_ownership'][$row['car_ownership']] = $row['count'];
        }
    }

    // Bus usage frequency
    $result = $conn->query("SELECT bus_usage, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "bus_usage IS NOT NULL") . " GROUP BY bus_usage");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $transport_data['bus_usage'][$row['bus_usage']] = $row['count'];
        }
    }

    // Walking usage frequency
    $result = $conn->query("SELECT walking_usage, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "walking_usage IS NOT NULL") . " GROUP BY walking_usage");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $transport_data['walking_usage'][$row['walking_usage']] = $row['count'];
        }
    }

    // Transport modes
    $result = $conn->query("SELECT transport_mode, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "transport_mode IS NOT NULL") . " GROUP BY transport_mode");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $transport_data['transport_mode'][$row['transport_mode']] = $row['count'];
        }
    }

    // 4. Safety Perception Analysis
    $safety_data = [];
    
    // General safety
    $result = $conn->query("SELECT general_safety, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "general_safety IS NOT NULL") . " GROUP BY general_safety");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $safety_data['general_safety'][$row['general_safety']] = $row['count'];
        }
    }

    // Accident concern
    $result = $conn->query("SELECT accident_concern, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "accident_concern IS NOT NULL") . " GROUP BY accident_concern");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $safety_data['accident_concern'][$row['accident_concern']] = $row['count'];
        }
    }

    // Driver yield frequency
    $result = $conn->query("SELECT driver_yield, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "driver_yield IS NOT NULL") . " GROUP BY driver_yield");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $safety_data['driver_yield'][$row['driver_yield']] = $row['count'];
        }
    }

    // Night safety
    $result = $conn->query("SELECT night_safety, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "night_safety IS NOT NULL") . " GROUP BY night_safety");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $safety_data['night_safety'][$row['night_safety']] = $row['count'];
        }
    }

    // 5. Walkability Analysis
    $walkability_data = [];
    
    // Walkway importance
    $result = $conn->query("SELECT walkway_importance, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "walkway_importance IS NOT NULL") . " GROUP BY walkway_importance");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $walkability_data['walkway_importance'][$row['walkway_importance']] = $row['count'];
        }
    }

    // Obstacles frequency
    $result = $conn->query("SELECT obstacles_frequency, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "obstacles_frequency IS NOT NULL") . " GROUP BY obstacles_frequency");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $walkability_data['obstacles_frequency'][$row['obstacles_frequency']] = $row['count'];
        }
    }

    // Path connectivity
    $result = $conn->query("SELECT path_connectivity, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "path_connectivity IS NOT NULL") . " GROUP BY path_connectivity");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $walkability_data['path_connectivity'][$row['path_connectivity']] = $row['count'];
        }
    }

    // Comfort satisfaction
    $result = $conn->query("SELECT comfort_satisfaction, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "comfort_satisfaction IS NOT NULL") . " GROUP BY comfort_satisfaction");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $walkability_data['comfort_satisfaction'][$row['comfort_satisfaction']] = $row['count'];
        }
    }

    // 6. Infrastructure Quality Analysis
    $infrastructure_data = [];
    
    // Walkway obstruction
    $result = $conn->query("SELECT walkway_obstruction, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "walkway_obstruction IS NOT NULL") . " GROUP BY walkway_obstruction");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $infrastructure_data['walkway_obstruction'][$row['walkway_obstruction']] = $row['count'];
        }
    }

    // Street lighting
    $result = $conn->query("SELECT street_lighting, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "street_lighting IS NOT NULL") . " GROUP BY street_lighting");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $infrastructure_data['street_lighting'][$row['street_lighting']] = $row['count'];
        }
    }

    // Road surface safety
    $result = $conn->query("SELECT road_surface_safety, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "road_surface_safety IS NOT NULL") . " GROUP BY road_surface_safety");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $infrastructure_data['road_surface_safety'][$row['road_surface_safety']] = $row['count'];
        }
    }

    // Traffic calming
    $result = $conn->query("SELECT traffic_calming, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "traffic_calming IS NOT NULL") . " GROUP BY traffic_calming");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $infrastructure_data['traffic_calming'][$row['traffic_calming']] = $row['count'];
        }
    }

    // 7. Socioeconomic Analysis
    $socioeconomic_data = [];
    
    // Income limitation
    $result = $conn->query("SELECT income_limitation, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "income_limitation IS NOT NULL") . " GROUP BY income_limitation");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $socioeconomic_data['income_limitation'][$row['income_limitation']] = $row['count'];
        }
    }

    // Affordability influence
    $result = $conn->query("SELECT affordability_influence, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "affordability_influence IS NOT NULL") . " GROUP BY affordability_influence");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $socioeconomic_data['affordability_influence'][$row['affordability_influence']] = $row['count'];
        }
    }

    // Cost effect
    $result = $conn->query("SELECT cost_effect, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "cost_effect IS NOT NULL") . " GROUP BY cost_effect");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $socioeconomic_data['cost_effect'][$row['cost_effect']] = $row['count'];
        }
    }

    // 8. Mobility Patterns Analysis
    $mobility_data = [];
    
    // Walk frequency
    $result = $conn->query("SELECT walk_frequency, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "walk_frequency IS NOT NULL") . " GROUP BY walk_frequency");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $mobility_data['walk_frequency'][$row['walk_frequency']] = $row['count'];
        }
    }

    // Safety route choice
    $result = $conn->query("SELECT safety_route_choice, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "safety_route_choice IS NOT NULL") . " GROUP BY safety_route_choice");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $mobility_data['safety_route_choice'][$row['safety_route_choice']] = $row['count'];
        }
    }

    // Leisure walk
    $result = $conn->query("SELECT leisure_walk, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "leisure_walk IS NOT NULL") . " GROUP BY leisure_walk");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $mobility_data['leisure_walk'][$row['leisure_walk']] = $row['count'];
        }
    }

    // 9. Traffic Safety Analysis
    $traffic_safety_data = [];
    
    // Vehicle speed risk
    $result = $conn->query("SELECT vehicle_speed_risk, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "vehicle_speed_risk IS NOT NULL") . " GROUP BY vehicle_speed_risk");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $traffic_safety_data['vehicle_speed_risk'][$row['vehicle_speed_risk']] = $row['count'];
        }
    }

    // Witness accidents
    $result = $conn->query("SELECT witness_accidents, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "witness_accidents IS NOT NULL") . " GROUP BY witness_accidents");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $traffic_safety_data['witness_accidents'][$row['witness_accidents']] = $row['count'];
        }
    }

    // Crossing danger
    $result = $conn->query("SELECT crossing_danger, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "crossing_danger IS NOT NULL") . " GROUP BY crossing_danger");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $traffic_safety_data['crossing_danger'][$row['crossing_danger']] = $row['count'];
        }
    }

    // 10. Last Mile Accessibility Analysis
    $last_mile_data = [];
    
    // Bus stop convenience
    $result = $conn->query("SELECT bus_stop_convenience, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "bus_stop_convenience IS NOT NULL") . " GROUP BY bus_stop_convenience");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $last_mile_data['bus_stop_convenience'][$row['bus_stop_convenience']] = $row['count'];
        }
    }

    // Path friendliness
    $result = $conn->query("SELECT path_friendliness, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "path_friendliness IS NOT NULL") . " GROUP BY path_friendliness");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $last_mile_data['path_friendliness'][$row['path_friendliness']] = $row['count'];
        }
    }

    // Job accessibility
    $result = $conn->query("SELECT job_accessibility, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "job_accessibility IS NOT NULL") . " GROUP BY job_accessibility");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $last_mile_data['job_accessibility'][$row['job_accessibility']] = $row['count'];
        }
    }

    // 11. Vulnerable Groups Analysis
    $vulnerable_data = [];
    
    // Vulnerable accommodation
    $result = $conn->query("SELECT vulnerable_accommodation, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "vulnerable_accommodation IS NOT NULL") . " GROUP BY vulnerable_accommodation");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $vulnerable_data['vulnerable_accommodation'][$row['vulnerable_accommodation']] = $row['count'];
        }
    }

    // Children school safety
    $result = $conn->query("SELECT children_school_safety, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "children_school_safety IS NOT NULL") . " GROUP BY children_school_safety");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $vulnerable_data['children_school_safety'][$row['children_school_safety']] = $row['count'];
        }
    }

    // Wheelchair accessibility
    $result = $conn->query("SELECT wheelchair_accessibility, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "wheelchair_accessibility IS NOT NULL") . " GROUP BY wheelchair_accessibility");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $vulnerable_data['wheelchair_accessibility'][$row['wheelchair_accessibility']] = $row['count'];
        }
    }

    // Equal access effectiveness
    $result = $conn->query("SELECT equal_access_effectiveness, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "equal_access_effectiveness IS NOT NULL") . " GROUP BY equal_access_effectiveness");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $vulnerable_data['equal_access_effectiveness'][$row['equal_access_effectiveness']] = $row['count'];
        }
    }

    // 12. Barriers Analysis
    $barriers_data = [];
    $barriers_query = "SELECT barriers FROM survey_responses " . buildWhere($base_where, "barriers IS NOT NULL AND barriers != ''");
    $result = $conn->query($barriers_query);
    if ($result) {
        $barrier_counts = [];
        while ($row = $result->fetch_assoc()) {
            $barriers = explode(',', $row['barriers']);
            foreach ($barriers as $barrier) {
                $barrier = trim($barrier);
                if (!empty($barrier)) {
                    $barrier_counts[$barrier] = ($barrier_counts[$barrier] ?? 0) + 1;
                }
            }
        }
        arsort($barrier_counts);
        $barriers_data = array_slice($barrier_counts, 0, 15, true);
    }

    // 13. Weekly Trends
$weekly_trends = [];
    $weekly_query = "SELECT DATE_FORMAT(submission_time, '%Y-%u') as week, DATE_FORMAT(submission_time, '%Y-%m-%d') as week_start, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "submission_time >= DATE_SUB(NOW(), INTERVAL 8 WEEK)") . " GROUP BY DATE_FORMAT(submission_time, '%Y-%u') ORDER BY week";
    $result = $conn->query($weekly_query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $week_start = date('M j', strtotime($row['week_start'] . ' -' . (date('w', strtotime($row['week_start']))) . ' days'));
        $weekly_trends[$week_start] = $row['count'];
    }
}

    // 14. Enumerator Analysis
    $enumerator_data = [];
    $enumerator_query = "SELECT enumerator_name, COUNT(*) as count FROM survey_responses " . buildWhere($base_where, "enumerator_name IS NOT NULL AND enumerator_name != ''") . " GROUP BY enumerator_name ORDER BY count DESC";
    $result = $conn->query($enumerator_query);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $enumerator_data[] = [
                'name' => $row['enumerator_name'],
                'count' => $row['count']
            ];
        }
    }
    
    // 15. Questionnaire-specific data from JSON (for new multi-questionnaire system)
    $questionnaire_data_stats = [];
    if ($questionnaire_type) {
        $data_result = $conn->query("SELECT questionnaire_data FROM survey_responses WHERE questionnaire_type = '" . $conn->real_escape_string($questionnaire_type) . "' AND questionnaire_data IS NOT NULL");
        if ($data_result) {
            $all_data = [];
            while ($row = $data_result->fetch_assoc()) {
                $data = json_decode($row['questionnaire_data'], true);
                if ($data) {
                    foreach ($data as $key => $value) {
                        if (!isset($all_data[$key])) {
                            $all_data[$key] = [];
                        }
                        if (is_array($value)) {
                            foreach ($value as $v) {
                                $all_data[$key][$v] = ($all_data[$key][$v] ?? 0) + 1;
                            }
                        } else {
                            $all_data[$key][$value] = ($all_data[$key][$value] ?? 0) + 1;
                        }
                    }
                }
            }
            $questionnaire_data_stats = $all_data;
        }
    }

} catch (Exception $e) {
    die("System Error: Unable to generate report. Please contact administrator.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete WOD Survey Analysis - Nairobi Walkability Study</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; }
            .gradient-bg { background: #667eea !important; }
            .chart-container { break-inside: avoid; }
        }
        
        .chart-container {
            position: relative;
            height: 400px;
            margin: 20px 0;
        }

        .chart-small {
            position: relative;
            height: 300px;
            margin: 20px 0;
        }
        
        .metric-card {
            transition: transform 0.2s ease-in-out;
        }
        
        .metric-card:hover {
            transform: translateY(-2px);
        }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Navigation -->
    <nav class="gradient-bg shadow-lg no-print">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="dashboard.php" class="flex-shrink-0 flex items-center text-white hover:text-gray-200">
                        <i class="fas fa-arrow-left text-lg mr-3"></i>
                        <i class="fas fa-chart-pie text-2xl mr-3"></i>
                        <span class="text-xl font-bold">Report</span>
                    </a>
                </div>
                
                <div class="flex items-center space-x-4">
                    <div class="bg-white bg-opacity-20 rounded-lg px-4 py-2">
                        <form method="GET" class="flex items-center space-x-2">
                            <select name="type" class="bg-white bg-opacity-20 text-white border-white border-opacity-30 rounded px-3 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-white">
                                <option value="" class="text-gray-900">All Types</option>
                                <option value="drivers" <?php echo $questionnaire_type === 'drivers' ? 'selected' : ''; ?> class="text-gray-900">Drivers</option>
                                <option value="pedestrians" <?php echo $questionnaire_type === 'pedestrians' ? 'selected' : ''; ?> class="text-gray-900">Pedestrians</option>
                                <option value="vendors" <?php echo $questionnaire_type === 'vendors' ? 'selected' : ''; ?> class="text-gray-900">Vendors</option>
                                <option value="government_officials" <?php echo $questionnaire_type === 'government_officials' ? 'selected' : ''; ?> class="text-gray-900">Government Officials</option>
                            </select>
                            <button type="submit" class="bg-white bg-opacity-30 text-white px-3 py-1 rounded text-sm hover:bg-opacity-40">
                                <i class="fas fa-filter"></i>
                            </button>
                        </form>
                    </div>
                    <button onclick="window.print()" class="bg-white bg-opacity-20 text-white px-4 py-2 rounded-lg hover:bg-opacity-30 transition-all duration-200">
                        <i class="fas fa-print mr-2"></i>Print Report
                    </button>
                    <div class="text-white">
                        <i class="fas fa-user-circle mr-2"></i>
                        <?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?>
                    </div>
                    <a href="logout.php" class="bg-white bg-opacity-20 text-white px-4 py-2 rounded-lg hover:bg-opacity-30 transition-all duration-200">
                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        
        <!-- Report Header -->
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8 text-center">
            <h1 class="text-4xl font-bold text-gray-900 mb-4">
                Complete Nairobi WOD Survey Analysis Report
            </h1>
            <h2 class="text-2xl text-gray-600 mb-6">
                <?php if ($questionnaire_type): ?>
                    <?php echo ucwords(str_replace('_', ' ', $questionnaire_type)); ?> Questionnaire - Comprehensive Field-by-Field Analysis
                <?php else: ?>
                    All Questionnaires - Comprehensive Field-by-Field Analysis
                <?php endif; ?>
            </h2>
            <div class="flex justify-center items-center space-x-8 text-sm text-gray-500">
                <div>
                    <i class="fas fa-calendar mr-2"></i>
                    Generated: <?php echo date('F j, Y'); ?>
                </div>
                <div>
                    <i class="fas fa-database mr-2"></i>
                    Total Responses: <?php echo number_format($stats['total_responses']); ?>
                </div>
                <div>
                    <i class="fas fa-chart-line mr-2"></i>
                    This Month: <?php echo number_format($stats['this_month']); ?>
                </div>
            </div>
        </div>

        <!-- Executive Summary -->
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-6 flex items-center">
                <i class="fas fa-clipboard-list text-blue-600 mr-3"></i>
                Executive Summary
            </h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="bg-blue-50 p-6 rounded-lg border border-blue-200 metric-card">
                    <div class="text-3xl font-bold text-blue-600"><?php echo number_format($stats['total_responses']); ?></div>
                    <div class="text-blue-800 font-medium">Total Survey Responses</div>
                </div>
                
                <?php
                $metric2_label = 'Feel Safe Walking';
                $metric3_label = 'Rate Walkways as Extremely Important';
                $metric4_label = 'Say Vulnerable Groups Poorly Accommodated';
                if ($questionnaire_type === 'drivers') {
                    $metric2_label = 'Yield to Pedestrians (Always/Often)';
                    $metric3_label = 'Clear Pedestrian Zones';
                    $metric4_label = 'Adequate Street Lighting';
                } elseif ($questionnaire_type === 'vendors') {
                    $metric2_label = 'Adequate Street Lighting';
                    $metric3_label = 'Have Designated Space';
                    $metric4_label = 'Fair Enforcement';
                } elseif ($questionnaire_type === 'government_officials') {
                    $metric2_label = 'Rate Facilities Good/Excellent';
                    $metric3_label = 'Rate Facilities Fair or Worse';
                    $metric4_label = 'Effective Enforcement';
                }
                ?>
                <div class="bg-green-50 p-6 rounded-lg border border-green-200 metric-card">
                    <div class="text-3xl font-bold text-green-600">
                        <?php 
                        echo $stats['total_responses'] > 0 ? 
                            round(($stats['feel_safe'] / $stats['total_responses']) * 100, 1) . '%' : '0%';
                        ?>
                    </div>
                    <div class="text-green-800 font-medium"><?php echo htmlspecialchars($metric2_label); ?></div>
                </div>
                
                <div class="bg-purple-50 p-6 rounded-lg border border-purple-200 metric-card">
                    <div class="text-3xl font-bold text-purple-600">
                        <?php 
                        echo $stats['total_responses'] > 0 ? 
                            round(($stats['walkway_extremely_important'] / $stats['total_responses']) * 100, 1) . '%' : '0%';
                        ?>
                    </div>
                    <div class="text-purple-800 font-medium"><?php echo htmlspecialchars($metric3_label); ?></div>
                </div>
                
                <div class="bg-red-50 p-6 rounded-lg border border-red-200 metric-card">
                    <div class="text-3xl font-bold text-red-600">
                        <?php 
                        echo $stats['total_responses'] > 0 ? 
                            round(($stats['vulnerable_poorly_accommodated'] / $stats['total_responses']) * 100, 1) . '%' : '0%';
                        ?>
                    </div>
                    <div class="text-red-800 font-medium"><?php echo htmlspecialchars($metric4_label); ?></div>
                </div>
            </div>
        </div>

        <!-- 1. Demographics Analysis -->
        <?php if (!empty($demographics)): ?>
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-8 flex items-center">
                <i class="fas fa-users text-indigo-600 mr-3"></i>
                1. Demographics Analysis
            </h2>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Age Distribution -->
                <?php if (!empty($demographics['age'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Age Distribution</h3>
                    <div class="chart-small">
                        <canvas id="ageChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Education Distribution -->
                <?php if (!empty($demographics['education'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Education Level Distribution</h3>
                    <div class="chart-small">
                        <canvas id="educationChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mt-8">
                <!-- Occupation Distribution -->
                <?php if (!empty($demographics['occupation'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Occupation Distribution</h3>
                    <div class="chart-small">
                        <canvas id="occupationChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Income Distribution -->
                <?php if (!empty($demographics['income'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Income Distribution</h3>
                    <div class="chart-small">
                        <canvas id="incomeChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- 2. Location Analysis -->
        <?php if (!empty($location_data)): ?>
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-8 flex items-center">
                <i class="fas fa-map-marker-alt text-green-600 mr-3"></i>
                2. Geographic Distribution Analysis
            </h2>

            <?php $with_gps = $location_data['with_gps_count'] ?? 0; ?>
            <?php if ($stats['total_responses'] > 0): ?>
            <div class="mb-6 p-4 bg-emerald-50 rounded-lg border border-emerald-200 inline-flex items-center gap-3">
                <i class="fas fa-crosshairs text-emerald-600 text-xl"></i>
                <div>
                    <span class="font-semibold text-gray-800"><?php echo number_format($with_gps); ?></span>
                    <span class="text-gray-600">of <?php echo number_format($stats['total_responses']); ?> responses include GPS coordinates</span>
                    <span class="text-emerald-700 font-medium">(<?php echo $stats['total_responses'] > 0 ? round(($with_gps / $stats['total_responses']) * 100, 1) : 0; ?>%)</span>
                </div>
            </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Sub-county Distribution -->
                <?php if (!empty($location_data['sub_county'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Sub-County Distribution</h3>
                    <div class="space-y-3">
                        <?php foreach (array_slice($location_data['sub_county'], 0, 10, true) as $location => $count): ?>
                            <?php $percentage = $stats['total_responses'] > 0 ? ($count / $stats['total_responses']) * 100 : 0; ?>
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($location); ?></span>
                                <div class="flex items-center space-x-2">
                                    <div class="w-24 bg-gray-200 rounded-full h-2">
                                        <div class="bg-green-600 h-2 rounded-full" style="width: <?php echo min($percentage * 2, 100); ?>%"></div>
                                    </div>
                                    <span class="text-sm font-bold text-gray-900 w-12 text-right"><?php echo $count; ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Survey Location Distribution -->
                <?php if (!empty($location_data['survey_location'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Top Survey Collection Locations</h3>
                    <div class="space-y-3">
                        <?php foreach (array_slice($location_data['survey_location'], 0, 10, true) as $location => $count): ?>
                            <?php $percentage = $stats['total_responses'] > 0 ? ($count / $stats['total_responses']) * 100 : 0; ?>
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($location); ?></span>
                                <div class="flex items-center space-x-2">
                                    <div class="w-24 bg-gray-200 rounded-full h-2">
                                        <div class="bg-purple-600 h-2 rounded-full" style="width: <?php echo min($percentage * 2, 100); ?>%"></div>
                                    </div>
                                    <span class="text-sm font-bold text-gray-900 w-12 text-right"><?php echo $count; ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- 3. Transportation Analysis -->
        <?php if (!empty($transport_data)): ?>
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-8 flex items-center">
                <i class="fas fa-route text-blue-600 mr-3"></i>
                3. Transportation Patterns Analysis
            </h2>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Car Ownership -->
                <?php if (!empty($transport_data['car_ownership'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Car Ownership</h3>
                    <div class="chart-small">
                        <canvas id="carOwnershipChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Walking Usage -->
                <?php if (!empty($transport_data['walking_usage'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Walking Usage Frequency</h3>
                    <div class="chart-small">
                        <canvas id="walkingUsageChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mt-8">
                <!-- Bus Usage -->
                <?php if (!empty($transport_data['bus_usage'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Bus/Matatu Usage Frequency</h3>
                    <div class="chart-small">
                        <canvas id="busUsageChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Transport Mode -->
                <?php if (!empty($transport_data['transport_mode'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Primary Transport Mode</h3>
                    <div class="chart-small">
                        <canvas id="transportModeChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- 4. Safety Perception Analysis -->
        <?php if (!empty($safety_data)): ?>
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-8 flex items-center">
                <i class="fas fa-shield-alt text-red-600 mr-3"></i>
                4. Safety Perception Analysis
            </h2>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- General Safety -->
                <?php if (!empty($safety_data['general_safety'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">General Safety Perception</h3>
                    <div class="chart-small">
                        <canvas id="generalSafetyChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Night Safety -->
                <?php if (!empty($safety_data['night_safety'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Night Safety Perception</h3>
                    <div class="chart-small">
                        <canvas id="nightSafetyChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mt-8">
                <!-- Accident Concern -->
                <?php if (!empty($safety_data['accident_concern'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Accident Concern Level</h3>
                    <div class="chart-small">
                        <canvas id="accidentConcernChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Driver Yield -->
                <?php if (!empty($safety_data['driver_yield'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Driver Yield Frequency</h3>
                    <div class="chart-small">
                        <canvas id="driverYieldChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- 5. Walkability Analysis -->
        <?php if (!empty($walkability_data)): ?>
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-8 flex items-center">
                <i class="fas fa-walking text-purple-600 mr-3"></i>
                5. Walkability Assessment
            </h2>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Walkway Importance -->
                <?php if (!empty($walkability_data['walkway_importance'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Walkway Maintenance Importance</h3>
                    <div class="chart-small">
                        <canvas id="walkwayImportanceChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Comfort Satisfaction -->
                <?php if (!empty($walkability_data['comfort_satisfaction'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Comfort & Shade Satisfaction</h3>
                    <div class="chart-small">
                        <canvas id="comfortSatisfactionChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mt-8">
                <!-- Obstacles Frequency -->
                <?php if (!empty($walkability_data['obstacles_frequency'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Obstacles Encountered Frequency</h3>
                    <div class="chart-small">
                        <canvas id="obstaclesChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Path Connectivity -->
                <?php if (!empty($walkability_data['path_connectivity'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Path Connectivity Agreement</h3>
                    <div class="chart-small">
                        <canvas id="pathConnectivityChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- 6. Infrastructure Quality Analysis -->
        <?php if (!empty($infrastructure_data)): ?>
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-8 flex items-center">
                <i class="fas fa-tools text-orange-600 mr-3"></i>
                6. Infrastructure Quality Assessment
            </h2>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Street Lighting -->
                <?php if (!empty($infrastructure_data['street_lighting'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Street Lighting Adequacy</h3>
                    <div class="chart-small">
                        <canvas id="streetLightingChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Road Surface Safety -->
                <?php if (!empty($infrastructure_data['road_surface_safety'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Road Surface Safety</h3>
                    <div class="chart-small">
                        <canvas id="roadSurfaceSafetyChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mt-8">
                <!-- Traffic Calming -->
                <?php if (!empty($infrastructure_data['traffic_calming'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Traffic Calming Effectiveness</h3>
                    <div class="chart-small">
                        <canvas id="trafficCalmingChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Walkway Obstruction -->
                <?php if (!empty($infrastructure_data['walkway_obstruction'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Walkway Obstruction Freedom</h3>
                    <div class="chart-small">
                        <canvas id="walkwayObstructionChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- 7. Socioeconomic Analysis -->
        <?php if (!empty($socioeconomic_data)): ?>
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-8 flex items-center">
                <i class="fas fa-money-bill-wave text-green-600 mr-3"></i>
                7. Socioeconomic Impact Analysis
            </h2>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Income Limitation -->
                <?php if (!empty($socioeconomic_data['income_limitation'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Income Limitation on Transport</h3>
                    <div class="chart-small">
                        <canvas id="incomeLimitationChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Affordability Influence -->
                <?php if (!empty($socioeconomic_data['affordability_influence'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Affordability Influence on Walking</h3>
                    <div class="chart-small">
                        <canvas id="affordabilityInfluenceChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Cost Effect -->
                <?php if (!empty($socioeconomic_data['cost_effect'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Transport Cost Effect on Choices</h3>
                    <div class="chart-small">
                        <canvas id="costEffectChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- 8. Mobility Patterns Analysis -->
        <?php if (!empty($mobility_data)): ?>
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-8 flex items-center">
                <i class="fas fa-route text-indigo-600 mr-3"></i>
                8. Pedestrian Mobility Patterns
            </h2>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Walk Frequency -->
                <?php if (!empty($mobility_data['walk_frequency'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Walking to Facilities Frequency</h3>
                    <div class="chart-small">
                        <canvas id="walkFrequencyChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Safety Route Choice -->
                <?php if (!empty($mobility_data['safety_route_choice'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Safety Concerns Affect Route Choice</h3>
                    <div class="chart-small">
                        <canvas id="safetyRouteChoiceChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Leisure Walk -->
                <?php if (!empty($mobility_data['leisure_walk'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Leisure Walking Frequency</h3>
                    <div class="chart-small">
                        <canvas id="leisureWalkChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- 9. Traffic Safety Analysis -->
        <?php if (!empty($traffic_safety_data)): ?>
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-8 flex items-center">
                <i class="fas fa-car-crash text-red-600 mr-3"></i>
                9. Traffic-Related Safety Risks
            </h2>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Vehicle Speed Risk -->
                <?php if (!empty($traffic_safety_data['vehicle_speed_risk'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Vehicle Speed Risk Frequency</h3>
                    <div class="chart-small">
                        <canvas id="vehicleSpeedRiskChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Witness Accidents -->
                <?php if (!empty($traffic_safety_data['witness_accidents'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Witness Accidents Frequency</h3>
                    <div class="chart-small">
                        <canvas id="witnessAccidentsChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Crossing Danger -->
                <?php if (!empty($traffic_safety_data['crossing_danger'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Road Crossing Danger Level</h3>
                    <div class="chart-small">
                        <canvas id="crossingDangerChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- 10. Last Mile Accessibility -->
        <?php if (!empty($last_mile_data)): ?>
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-8 flex items-center">
                <i class="fas fa-map-signs text-teal-600 mr-3"></i>
                10. Last Mile Accessibility Assessment
            </h2>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Bus Stop Convenience -->
                <?php if (!empty($last_mile_data['bus_stop_convenience'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Bus Stop Walking Convenience</h3>
                    <div class="chart-small">
                        <canvas id="busStopConvenienceChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Path Friendliness -->
                <?php if (!empty($last_mile_data['path_friendliness'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Paths to Transport Friendliness</h3>
                    <div class="chart-small">
                        <canvas id="pathFriendlinessChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Job Accessibility -->
                <?php if (!empty($last_mile_data['job_accessibility'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Job Accessibility by Walking</h3>
                    <div class="chart-small">
                        <canvas id="jobAccessibilityChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- 11. Vulnerable Groups Analysis -->
        <?php if (!empty($vulnerable_data)): ?>
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-8 flex items-center">
                <i class="fas fa-universal-access text-purple-600 mr-3"></i>
                11. Vulnerable Groups Accessibility
            </h2>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Vulnerable Accommodation -->
                <?php if (!empty($vulnerable_data['vulnerable_accommodation'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Vulnerable Groups Accommodation</h3>
                    <div class="chart-small">
                        <canvas id="vulnerableAccommodationChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Children School Safety -->
                <?php if (!empty($vulnerable_data['children_school_safety'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Children School Walking Safety</h3>
                    <div class="chart-small">
                        <canvas id="childrenSchoolSafetyChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mt-8">
                <!-- Wheelchair Accessibility -->
                <?php if (!empty($vulnerable_data['wheelchair_accessibility'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Wheelchair Accessibility</h3>
                    <div class="chart-small">
                        <canvas id="wheelchairAccessibilityChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Equal Access Effectiveness -->
                <?php if (!empty($vulnerable_data['equal_access_effectiveness'])): ?>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Equal Access Effectiveness</h3>
                    <div class="chart-small">
                        <canvas id="equalAccessChart"></canvas>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- 12. Walking Barriers Analysis -->
        <?php if (!empty($barriers_data)): ?>
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-8 flex items-center">
                <i class="fas fa-exclamation-triangle text-red-600 mr-3"></i>
                12. Walking Barriers Analysis
            </h2>
            
            <div class="mb-8">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Top Walking Barriers</h3>
                <div class="chart-container">
                    <canvas id="barriersChart"></canvas>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="bg-red-50 p-6 rounded-lg border border-red-200">
                    <h3 class="text-lg font-semibold text-red-800 mb-4">Most Critical Barriers</h3>
                    <div class="space-y-3">
                        <?php 
                        $top_barriers = array_slice($barriers_data, 0, 8, true);
                        $barrier_labels = [
                            'poor_sidewalk' => 'Poor sidewalk conditions',
                            'unsafe_crossings' => 'Unsafe road crossings',
                            'crime_concerns' => 'Security and crime concerns',
                            'poor_lighting' => 'Inadequate street lighting',
                            'vehicle_speeds' => 'High vehicle speeds',
                            'narrow_sidewalks' => 'Narrow/crowded walkways',
                            'lack_shade' => 'Lack of shade/shelter',
                            'long_distance' => 'Long distances',
                            'lack_signals' => 'No crossing signals',
                            'no_amenities' => 'No pedestrian amenities'
                        ];
                        foreach ($top_barriers as $barrier => $count): 
                            $label = $barrier_labels[$barrier] ?? ucfirst(str_replace('_', ' ', $barrier));
                        ?>
                            <div class="flex items-center justify-between">
                                <span class="text-red-700 font-medium"><?php echo $label; ?></span>
                                <span class="bg-red-200 text-red-800 px-3 py-1 rounded-full text-sm font-bold">
                                    <?php echo $count; ?> reports
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="bg-green-50 p-6 rounded-lg border border-green-200">
                    <h3 class="text-lg font-semibold text-green-800 mb-4">WOD Implementation Priorities</h3>
                    <div class="space-y-3 text-green-700 text-sm">
                        <div class="flex items-start">
                            <i class="fas fa-check-circle text-green-600 mr-2 mt-0.5"></i>
                            <span><strong>Infrastructure:</strong> Sidewalk rehabilitation and expansion</span>
                        </div>
                        <div class="flex items-start">
                            <i class="fas fa-check-circle text-green-600 mr-2 mt-0.5"></i>
                            <span><strong>Safety:</strong> Improved lighting and secure crossing points</span>
                        </div>
                        <div class="flex items-start">
                            <i class="fas fa-check-circle text-green-600 mr-2 mt-0.5"></i>
                            <span><strong>Traffic:</strong> Speed reduction and calming measures</span>
                        </div>
                        <div class="flex items-start">
                            <i class="fas fa-check-circle text-green-600 mr-2 mt-0.5"></i>
                            <span><strong>Accessibility:</strong> Universal design for all users</span>
                        </div>
                        <div class="flex items-start">
                            <i class="fas fa-check-circle text-green-600 mr-2 mt-0.5"></i>
                            <span><strong>Security:</strong> Enhanced lighting and surveillance</span>
                        </div>
                        <div class="flex items-start">
                            <i class="fas fa-check-circle text-green-600 mr-2 mt-0.5"></i>
                            <span><strong>Comfort:</strong> Shade structures and weather protection</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- 12. Project Advocacy Analysis -->
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-8 flex items-center">
                <i class="fas fa-balance-scale text-purple-600 mr-3"></i>
                12. Project Advocacy Analysis
            </h2>
            
            <?php
            // Get project advocacy responses
            $project_advocacy_responses = [];
            $advocacy_query = "SELECT project_advocacy FROM survey_responses " . buildWhere($base_where, "project_advocacy IS NOT NULL AND project_advocacy != ''") . " ORDER BY submission_time DESC";
            $result = $conn->query($advocacy_query);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $project_advocacy_responses[] = $row['project_advocacy'];
                }
            }
            ?>
            
            <?php if (!empty($project_advocacy_responses)): ?>
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Infrastructure Priority Preferences</h3>
                <div class="bg-blue-50 p-4 rounded-lg border border-blue-200 mb-4">
                    <p class="text-blue-800 text-sm">
                        <strong><?php echo count($project_advocacy_responses); ?> respondents</strong> provided their preference between road improvement and walkway projects.
                    </p>
                </div>
                
                <div class="space-y-4 max-h-96 overflow-y-auto">
                    <?php foreach (array_slice($project_advocacy_responses, 0, 20) as $index => $advocacy): ?>
                        <div class="bg-gray-50 p-4 rounded-lg border">
                            <div class="flex items-start justify-between mb-2">
                                <span class="text-sm font-medium text-gray-600">Response #<?php echo $index + 1; ?></span>
                            </div>
                            <p class="text-gray-800 text-sm leading-relaxed">
                                "<?php echo htmlspecialchars($advocacy); ?>"
                            </p>
                        </div>
                    <?php endforeach; ?>
                    
                    <?php if (count($project_advocacy_responses) > 20): ?>
                        <div class="text-center text-gray-500 text-sm">
                            ... and <?php echo count($project_advocacy_responses) - 20; ?> more responses
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php else: ?>
            <div class="text-center text-gray-500 py-8">
                <i class="fas fa-comment-slash text-4xl text-gray-300 mb-4"></i>
                <p>No project advocacy responses available yet.</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- 13. Enumerator Performance Analysis -->
        <?php if (!empty($enumerator_data)): ?>
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-8 flex items-center">
                <i class="fas fa-user-tie text-blue-600 mr-3"></i>
                13. Survey Collection Analysis
            </h2>
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Enumerator</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Responses Collected</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Percentage</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($enumerator_data as $enumerator): ?>
                            <?php $percentage = $stats['total_responses'] > 0 ? ($enumerator['count'] / $stats['total_responses']) * 100 : 0; ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($enumerator['name']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-semibold">
                                    <?php echo $enumerator['count']; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <div class="flex items-center space-x-2">
                                        <div class="w-20 bg-gray-200 rounded-full h-2">
                                            <div class="bg-blue-600 h-2 rounded-full" style="width: <?php echo min($percentage, 100); ?>%"></div>
                                        </div>
                                        <span class="font-medium"><?php echo round($percentage, 1); ?>%</span>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- 14. Weekly Survey Collection Trends -->
        <?php if (!empty($weekly_trends)): ?>
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-8 flex items-center">
                <i class="fas fa-chart-line text-green-600 mr-3"></i>
                14. Weekly Survey Collection Trends
            </h2>
            
            <div class="chart-container">
                <canvas id="weeklyTrendsChart"></canvas>
            </div>
            
            <div class="mt-6 bg-blue-50 p-6 rounded-lg border border-blue-200">
                <h3 class="text-lg font-semibold text-blue-800 mb-4">Collection Insights</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-blue-700 text-sm">
                    <div>
                        <strong>Peak Collection Week:</strong>
                        <?php 
                        if (!empty($weekly_trends)) {
                            $peak_week = array_keys($weekly_trends, max($weekly_trends))[0];
                            echo $peak_week;
                        }
                        ?>
                    </div>
                    <div>
                        <strong>Total Collection Period:</strong>
                        <?php 
                        if (!empty($weekly_trends)) {
                            echo count($weekly_trends) . ' weeks';
                        }
                        ?>
                    </div>
                    <div>
                        <strong>Average Weekly Collection:</strong>
                        <?php 
                        if (!empty($weekly_trends)) {
                            echo round(array_sum($weekly_trends) / count($weekly_trends), 1) . ' responses';
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- WOD Recommendations -->
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-6 flex items-center">
                <i class="fas fa-lightbulb text-yellow-600 mr-3"></i>
                Walkable-Oriented Development Recommendations
            </h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="space-y-6">
                    <div class="bg-blue-50 p-6 rounded-lg border border-blue-200">
                        <h3 class="text-lg font-semibold text-blue-800 mb-3">
                            <i class="fas fa-road mr-2"></i>Infrastructure Development
                        </h3>
                        <ul class="text-blue-700 space-y-2 text-sm">
                            <li>• Complete sidewalk networks around BRT stations</li>
                            <li>• Install adequate street lighting for 24/7 safety</li>
                            <li>• Create covered waiting areas and weather protection</li>
                            <li>• Implement proper stormwater drainage systems</li>
                        </ul>
                    </div>
                    
                    <div class="bg-green-50 p-6 rounded-lg border border-green-200">
                        <h3 class="text-lg font-semibold text-green-800 mb-3">
                            <i class="fas fa-shield-alt mr-2"></i>Safety & Security
                        </h3>
                        <ul class="text-green-700 space-y-2 text-sm">
                            <li>• Traffic calming measures in pedestrian areas</li>
                            <li>• Safe crossing facilities with proper signalization</li>
                            <li>• Community policing and CCTV installation</li>
                            <li>• Clear sightlines and natural surveillance</li>
                        </ul>
                    </div>
                </div>
                
                <div class="space-y-6">
                    <div class="bg-purple-50 p-6 rounded-lg border border-purple-200">
                        <h3 class="text-lg font-semibold text-purple-800 mb-3">
                            <i class="fas fa-universal-access mr-2"></i>Universal Access
                        </h3>
                        <ul class="text-purple-700 space-y-2 text-sm">
                            <li>• Wheelchair accessible ramps and crossings</li>
                            <li>• Safe routes to schools with proper signage</li>
                            <li>• Elderly-friendly infrastructure and rest areas</li>
                            <li>• Gender-sensitive lighting and design</li>
                        </ul>
                    </div>
                    
                    <div class="bg-orange-50 p-6 rounded-lg border border-orange-200">
                        <h3 class="text-lg font-semibold text-orange-800 mb-3">
                            <i class="fas fa-users mr-2"></i>Policy & Governance
                        </h3>
                        <ul class="text-orange-700 space-y-2 text-sm">
                            <li>• Integrate WOD principles in urban planning</li>
                            <li>• Enforce sidewalk obstruction regulations</li>
                            <li>• Create pedestrian-priority zones</li>
                            <li>• Regular maintenance and monitoring systems</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Report Footer -->
        <div class="bg-gray-50 rounded-xl shadow-lg p-8 text-center">
            <div class="text-sm text-gray-600 space-y-2">
                <p><strong>Complete Nairobi Walkable-Oriented Development Study</strong></p>
                <p><strong>Report Generated:</strong> <?php echo date('F j, Y \a\t g:i A'); ?></p>
                <?php if ($stats['total_responses'] > 0): ?>
                <p><strong>Data Summary:</strong> 
                    <?php echo number_format($stats['total_responses']); ?> total responses, 
                    <?php echo number_format($stats['this_month']); ?> this month
                </p>
                <p class="text-xs text-gray-500 mt-4">
                    This comprehensive report analyzes all survey fields to inform evidence-based walkable-oriented development planning for sustainable urban mobility in Nairobi.
                </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Questionnaire-Specific Data (New Multi-Questionnaire System) -->
        <?php if (!empty($questionnaire_data_stats)): ?>
        <?php
        // Build question_id => label map from definitions
        $question_labels = [];
        if ($questionnaire_type && isset($questionnaire_definitions[$questionnaire_type]['sections'])) {
            foreach ($questionnaire_definitions[$questionnaire_type]['sections'] as $section) {
                foreach ($section['questions'] ?? [] as $q) {
                    if (!empty($q['id'])) {
                        $question_labels[$q['id']] = $q['question'] ?? ucwords(str_replace('_', ' ', $q['id']));
                    }
                }
            }
        }
        ?>
        <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-8 flex items-center">
                <i class="fas fa-clipboard-question text-purple-600 mr-3"></i>
                <?php echo ucwords(str_replace('_', ' ', $questionnaire_type)); ?> Questionnaire-Specific Analysis
            </h2>
            <div class="space-y-6">
                <?php foreach ($questionnaire_data_stats as $question_id => $responses): ?>
                <div class="border-b border-gray-200 pb-6 last:border-b-0">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">
                        <?php echo htmlspecialchars($question_labels[$question_id] ?? ucwords(str_replace('_', ' ', $question_id))); ?>
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <?php 
                        arsort($responses);
                        foreach ($responses as $answer => $count): 
                            $percentage = $stats['total_responses'] > 0 ? ($count / $stats['total_responses']) * 100 : 0;
                        ?>
                        <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm font-medium text-gray-700"><?php echo htmlspecialchars($answer); ?></span>
                                <span class="text-sm font-bold text-gray-900"><?php echo $count; ?></span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2 mb-1">
                                <div class="bg-blue-600 h-2 rounded-full" style="width: <?php echo min($percentage, 100); ?>%"></div>
                    </div>
                            <div class="text-xs text-gray-500"><?php echo number_format($percentage, 1); ?>%</div>
                </div>
            <?php endforeach; ?>
                </div>
        </div>
                        <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Export Options -->
        <div class="bg-white rounded-xl shadow-lg p-6 no-print">
            <h3 class="text-lg font-bold text-gray-900 mb-4">
                <i class="fas fa-download text-green-500 mr-2"></i>Export Reports
                        </h3>
            <div class="flex flex-wrap gap-4">
                <a href="export_excel.php?type=<?php echo urlencode($questionnaire_type); ?>" 
                   class="bg-green-600 hover:bg-green-700 text-white px-6 py-3 rounded-lg transition-colors duration-200">
                    <i class="fas fa-file-excel mr-2"></i>Export to Excel
                </a>
                <button onclick="window.print()" 
                        class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg transition-colors duration-200">
                    <i class="fas fa-print mr-2"></i>Print Report
                </button>
                    </div>
                    </div>
                </div>
                
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Chart.defaults.font.family = 'Inter, sans-serif';
            Chart.defaults.color = '#374151';

            function createChart(canvasId, type, data, options = {}) {
                const canvas = document.getElementById(canvasId);
                if (canvas) {
                    new Chart(canvas, {
                        type: type,
                        data: data,
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: { padding: 10, usePointStyle: true }
                                }
                            },
                            ...options
                        }
                    });
                }
            }

            const colors = [
                '#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', 
                '#06B6D4', '#84CC16', '#F97316', '#EC4899', '#6B7280'
            ];

            // Demographics Charts
            <?php if (!empty($demographics['age'])): ?>
            createChart('ageChart', 'doughnut', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($demographics['age']) as $key) {
                        $labels[] = '"' . ucfirst(str_replace('_', '-', $key)) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    data: [<?php echo implode(', ', array_values($demographics['age'])); ?>],
                    backgroundColor: colors,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            });
            <?php endif; ?>

            <?php if (!empty($demographics['education'])): ?>
            createChart('educationChart', 'pie', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($demographics['education']) as $key) {
                        $labels[] = '"' . ucfirst(str_replace('_', ' ', $key)) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    data: [<?php echo implode(', ', array_values($demographics['education'])); ?>],
                    backgroundColor: colors,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            });
            <?php endif; ?>

            <?php if (!empty($demographics['occupation'])): ?>
            createChart('occupationChart', 'doughnut', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($demographics['occupation']) as $key) {
                        $labels[] = '"' . ucfirst(str_replace('_', ' ', $key)) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    data: [<?php echo implode(', ', array_values($demographics['occupation'])); ?>],
                    backgroundColor: colors,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            });
            <?php endif; ?>

            <?php if (!empty($demographics['income'])): ?>
            createChart('incomeChart', 'bar', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($demographics['income']) as $key) {
                        $label = str_replace(['_', 'k'], ['-', 'K'], $key);
                        $labels[] = '"' . $label . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    label: 'Number of Respondents',
                    data: [<?php echo implode(', ', array_values($demographics['income'])); ?>],
                    backgroundColor: '#10B981',
                    borderColor: '#059669',
                    borderWidth: 1
                }]
            }, {
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            });
            <?php endif; ?>

            // Transportation Charts
            <?php if (!empty($transport_data['car_ownership'])): ?>
            createChart('carOwnershipChart', 'doughnut', {
                labels: ['Has Car', 'No Car'],
                datasets: [{
                    data: [
                        <?php echo $transport_data['car_ownership']['yes'] ?? 0; ?>,
                        <?php echo $transport_data['car_ownership']['no'] ?? 0; ?>
                    ],
                    backgroundColor: ['#22C55E', '#EF4444'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            });
            <?php endif; ?>

            <?php if (!empty($transport_data['walking_usage'])): ?>
            createChart('walkingUsageChart', 'bar', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($transport_data['walking_usage']) as $key) {
                        $labels[] = '"' . ucfirst($key) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    label: 'Frequency',
                    data: [<?php echo implode(', ', array_values($transport_data['walking_usage'])); ?>],
                    backgroundColor: '#8B5CF6',
                    borderColor: '#7C3AED',
                    borderWidth: 1
                }]
            }, {
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            });
            <?php endif; ?>

            <?php if (!empty($transport_data['bus_usage'])): ?>
            createChart('busUsageChart', 'bar', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($transport_data['bus_usage']) as $key) {
                        $labels[] = '"' . ucfirst($key) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    label: 'Frequency',
                    data: [<?php echo implode(', ', array_values($transport_data['bus_usage'])); ?>],
                    backgroundColor: '#06B6D4',
                    borderColor: '#0891B2',
                    borderWidth: 1
                }]
            }, {
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            });
            <?php endif; ?>

            <?php if (!empty($transport_data['transport_mode'])): ?>
            createChart('transportModeChart', 'pie', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($transport_data['transport_mode']) as $key) {
                        $labels[] = '"' . ucfirst(str_replace('_', '/', $key)) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    data: [<?php echo implode(', ', array_values($transport_data['transport_mode'])); ?>],
                    backgroundColor: colors,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            });
            <?php endif; ?>

            // Safety Charts
            <?php if (!empty($safety_data['general_safety'])): ?>
            createChart('generalSafetyChart', 'bar', {
                labels: ['Very Unsafe', 'Unsafe', 'Neutral', 'Safe', 'Very Safe'],
                datasets: [{
                    label: 'Responses',
                    data: [
                        <?php echo $safety_data['general_safety']['very_unsafe'] ?? 0; ?>,
                        <?php echo $safety_data['general_safety']['unsafe'] ?? 0; ?>,
                        <?php echo $safety_data['general_safety']['neutral'] ?? 0; ?>,
                        <?php echo $safety_data['general_safety']['safe'] ?? 0; ?>,
                        <?php echo $safety_data['general_safety']['very_safe'] ?? 0; ?>
                    ],
                    backgroundColor: ['#EF4444', '#F97316', '#EAB308', '#22C55E', '#16A34A'],
                    borderWidth: 1
                }]
            }, {
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            });
            <?php endif; ?>

            <?php if (!empty($safety_data['night_safety'])): ?>
            createChart('nightSafetyChart', 'bar', {
                labels: ['Very Unsafe', 'Unsafe', 'Neutral', 'Safe', 'Very Safe'],
                datasets: [{
                    label: 'Responses',
                    data: [
                        <?php echo $safety_data['night_safety']['very_unsafe'] ?? 0; ?>,
                        <?php echo $safety_data['night_safety']['unsafe'] ?? 0; ?>,
                        <?php echo $safety_data['night_safety']['neutral'] ?? 0; ?>,
                        <?php echo $safety_data['night_safety']['safe'] ?? 0; ?>,
                        <?php echo $safety_data['night_safety']['very_safe'] ?? 0; ?>
                    ],
                    backgroundColor: ['#EF4444', '#F97316', '#EAB308', '#22C55E', '#16A34A'],
                    borderWidth: 1
                }]
            }, {
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            });
            <?php endif; ?>

            // Accident Concern Chart
            <?php if (!empty($safety_data['accident_concern'])): ?>
            createChart('accidentConcernChart', 'doughnut', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($safety_data['accident_concern']) as $key) {
                        $labels[] = '"' . ucfirst(str_replace('_', ' ', $key)) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    data: [<?php echo implode(', ', array_values($safety_data['accident_concern'])); ?>],
                    backgroundColor: ['#EF4444', '#F97316', '#EAB308', '#22C55E', '#16A34A'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            });
            <?php endif; ?>

            // Driver Yield Chart
            <?php if (!empty($safety_data['driver_yield'])): ?>
            createChart('driverYieldChart', 'bar', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($safety_data['driver_yield']) as $key) {
                        $labels[] = '"' . ucfirst($key) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    label: 'Frequency',
                    data: [<?php echo implode(', ', array_values($safety_data['driver_yield'])); ?>],
                    backgroundColor: '#F59E0B',
                    borderColor: '#D97706',
                    borderWidth: 1
                }]
            }, {
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            });
            <?php endif; ?>

            // Walkability Charts
            <?php if (!empty($walkability_data['walkway_importance'])): ?>
            createChart('walkwayImportanceChart', 'pie', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($walkability_data['walkway_importance']) as $key) {
                        $labels[] = '"' . ucfirst(str_replace('_', ' ', $key)) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    data: [<?php echo implode(', ', array_values($walkability_data['walkway_importance'])); ?>],
                    backgroundColor: colors,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            });
            <?php endif; ?>

            <?php if (!empty($walkability_data['comfort_satisfaction'])): ?>
            createChart('comfortSatisfactionChart', 'bar', {
                labels: ['Very Dissatisfied', 'Dissatisfied', 'Neutral', 'Satisfied', 'Very Satisfied'],
                datasets: [{
                    label: 'Satisfaction Level',
                    data: [
                        <?php echo $walkability_data['comfort_satisfaction']['very_dissatisfied'] ?? 0; ?>,
                        <?php echo $walkability_data['comfort_satisfaction']['dissatisfied'] ?? 0; ?>,
                        <?php echo $walkability_data['comfort_satisfaction']['neutral'] ?? 0; ?>,
                        <?php echo $walkability_data['comfort_satisfaction']['satisfied'] ?? 0; ?>,
                        <?php echo $walkability_data['comfort_satisfaction']['very_satisfied'] ?? 0; ?>
                    ],
                    backgroundColor: ['#EF4444', '#F97316', '#EAB308', '#22C55E', '#16A34A'],
                    borderWidth: 1
                }]
            }, {
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            });
            <?php endif; ?>

            <?php if (!empty($walkability_data['obstacles_frequency'])): ?>
            createChart('obstaclesChart', 'doughnut', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($walkability_data['obstacles_frequency']) as $key) {
                        $labels[] = '"' . ucfirst($key) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    data: [<?php echo implode(', ', array_values($walkability_data['obstacles_frequency'])); ?>],
                    backgroundColor: ['#16A34A', '#22C55E', '#EAB308', '#F97316', '#EF4444'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            });
            <?php endif; ?>

            <?php if (!empty($walkability_data['path_connectivity'])): ?>
            createChart('pathConnectivityChart', 'bar', {
                labels: ['Strongly Disagree', 'Disagree', 'Neutral', 'Agree', 'Strongly Agree'],
                datasets: [{
                    label: 'Agreement Level',
                    data: [
                        <?php echo $walkability_data['path_connectivity']['strongly_disagree'] ?? 0; ?>,
                        <?php echo $walkability_data['path_connectivity']['disagree'] ?? 0; ?>,
                        <?php echo $walkability_data['path_connectivity']['neutral'] ?? 0; ?>,
                        <?php echo $walkability_data['path_connectivity']['agree'] ?? 0; ?>,
                        <?php echo $walkability_data['path_connectivity']['strongly_agree'] ?? 0; ?>
                    ],
                    backgroundColor: ['#EF4444', '#F97316', '#EAB308', '#22C55E', '#16A34A'],
                    borderWidth: 1
                }]
            }, {
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            });
            <?php endif; ?>

            // Infrastructure Charts
            <?php if (!empty($infrastructure_data['street_lighting'])): ?>
            createChart('streetLightingChart', 'pie', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($infrastructure_data['street_lighting']) as $key) {
                        $labels[] = '"' . ucfirst(str_replace('_', ' ', $key)) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    data: [<?php echo implode(', ', array_values($infrastructure_data['street_lighting'])); ?>],
                    backgroundColor: colors,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            });
            <?php endif; ?>

            <?php if (!empty($infrastructure_data['road_surface_safety'])): ?>
            createChart('roadSurfaceSafetyChart', 'bar', {
                labels: ['Very Unsafe', 'Unsafe', 'Neutral', 'Safe', 'Very Safe'],
                datasets: [{
                    label: 'Safety Rating',
                    data: [
                        <?php echo $infrastructure_data['road_surface_safety']['very_unsafe'] ?? 0; ?>,
                        <?php echo $infrastructure_data['road_surface_safety']['unsafe'] ?? 0; ?>,
                        <?php echo $infrastructure_data['road_surface_safety']['neutral'] ?? 0; ?>,
                        <?php echo $infrastructure_data['road_surface_safety']['safe'] ?? 0; ?>,
                        <?php echo $infrastructure_data['road_surface_safety']['very_safe'] ?? 0; ?>
                    ],
                    backgroundColor: ['#EF4444', '#F97316', '#EAB308', '#22C55E', '#16A34A'],
                    borderWidth: 1
                }]
            }, {
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            });
            <?php endif; ?>

            <?php if (!empty($infrastructure_data['traffic_calming'])): ?>
            createChart('trafficCalmingChart', 'doughnut', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($infrastructure_data['traffic_calming']) as $key) {
                        $labels[] = '"' . ucfirst(str_replace('_', ' ', $key)) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    data: [<?php echo implode(', ', array_values($infrastructure_data['traffic_calming'])); ?>],
                    backgroundColor: colors,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            });
            <?php endif; ?>

            <?php if (!empty($infrastructure_data['walkway_obstruction'])): ?>
            createChart('walkwayObstructionChart', 'bar', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($infrastructure_data['walkway_obstruction']) as $key) {
                        $labels[] = '"' . ucfirst($key) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    label: 'Frequency',
                    data: [<?php echo implode(', ', array_values($infrastructure_data['walkway_obstruction'])); ?>],
                    backgroundColor: '#8B5CF6',
                    borderColor: '#7C3AED',
                    borderWidth: 1
                }]
            }, {
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            });
            <?php endif; ?>

            // Socioeconomic Charts
            <?php if (!empty($socioeconomic_data['income_limitation'])): ?>
            createChart('incomeLimitationChart', 'pie', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($socioeconomic_data['income_limitation']) as $key) {
                        $labels[] = '"' . ucfirst($key) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    data: [<?php echo implode(', ', array_values($socioeconomic_data['income_limitation'])); ?>],
                    backgroundColor: ['#16A34A', '#22C55E', '#EAB308', '#F97316', '#EF4444'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            });
            <?php endif; ?>

            <?php if (!empty($socioeconomic_data['affordability_influence'])): ?>
            createChart('affordabilityInfluenceChart', 'doughnut', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($socioeconomic_data['affordability_influence']) as $key) {
                        $labels[] = '"' . ucfirst(str_replace('_', ' ', $key)) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    data: [<?php echo implode(', ', array_values($socioeconomic_data['affordability_influence'])); ?>],
                    backgroundColor: colors,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            });
            <?php endif; ?>

            <?php if (!empty($socioeconomic_data['cost_effect'])): ?>
            createChart('costEffectChart', 'bar', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($socioeconomic_data['cost_effect']) as $key) {
                        $labels[] = '"' . ucfirst(str_replace('_', ' ', $key)) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    label: 'Effect Level',
                    data: [<?php echo implode(', ', array_values($socioeconomic_data['cost_effect'])); ?>],
                    backgroundColor: '#10B981',
                    borderColor: '#059669',
                    borderWidth: 1
                }]
            }, {
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            });
            <?php endif; ?>

            // Mobility Patterns Charts
            <?php if (!empty($mobility_data['walk_frequency'])): ?>
            createChart('walkFrequencyChart', 'doughnut', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($mobility_data['walk_frequency']) as $key) {
                        $labels[] = '"' . ucfirst($key) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    data: [<?php echo implode(', ', array_values($mobility_data['walk_frequency'])); ?>],
                    backgroundColor: colors,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            });
            <?php endif; ?>

            <?php if (!empty($mobility_data['safety_route_choice'])): ?>
            createChart('safetyRouteChoiceChart', 'pie', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($mobility_data['safety_route_choice']) as $key) {
                        $labels[] = '"' . ucfirst($key) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    data: [<?php echo implode(', ', array_values($mobility_data['safety_route_choice'])); ?>],
                    backgroundColor: ['#EF4444', '#F97316', '#EAB308', '#22C55E', '#16A34A'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            });
            <?php endif; ?>

            <?php if (!empty($mobility_data['leisure_walk'])): ?>
            createChart('leisureWalkChart', 'bar', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($mobility_data['leisure_walk']) as $key) {
                        $labels[] = '"' . ucfirst($key) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    label: 'Frequency',
                    data: [<?php echo implode(', ', array_values($mobility_data['leisure_walk'])); ?>],
                    backgroundColor: '#06B6D4',
                    borderColor: '#0891B2',
                    borderWidth: 1
                }]
            }, {
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            });
            <?php endif; ?>

            // Traffic Safety Charts
            <?php if (!empty($traffic_safety_data['vehicle_speed_risk'])): ?>
            createChart('vehicleSpeedRiskChart', 'doughnut', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($traffic_safety_data['vehicle_speed_risk']) as $key) {
                        $labels[] = '"' . ucfirst($key) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    data: [<?php echo implode(', ', array_values($traffic_safety_data['vehicle_speed_risk'])); ?>],
                    backgroundColor: ['#EF4444', '#F97316', '#EAB308', '#22C55E', '#16A34A'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            });
            <?php endif; ?>

            <?php if (!empty($traffic_safety_data['witness_accidents'])): ?>
            createChart('witnessAccidentsChart', 'bar', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($traffic_safety_data['witness_accidents']) as $key) {
                        $labels[] = '"' . ucfirst($key) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    label: 'Frequency',
                    data: [<?php echo implode(', ', array_values($traffic_safety_data['witness_accidents'])); ?>],
                    backgroundColor: '#F59E0B',
                    borderColor: '#D97706',
                    borderWidth: 1
                }]
            }, {
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            });
            <?php endif; ?>

            <?php if (!empty($traffic_safety_data['crossing_danger'])): ?>
            createChart('crossingDangerChart', 'pie', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($traffic_safety_data['crossing_danger']) as $key) {
                        $labels[] = '"' . ucfirst(str_replace('_', ' ', $key)) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    data: [<?php echo implode(', ', array_values($traffic_safety_data['crossing_danger'])); ?>],
                    backgroundColor: ['#EF4444', '#F97316', '#EAB308', '#22C55E', '#16A34A'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            });
            <?php endif; ?>

            // Last Mile Accessibility Charts
            <?php if (!empty($last_mile_data['bus_stop_convenience'])): ?>
            createChart('busStopConvenienceChart', 'doughnut', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($last_mile_data['bus_stop_convenience']) as $key) {
                        $labels[] = '"' . ucfirst(str_replace('_', ' ', $key)) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    data: [<?php echo implode(', ', array_values($last_mile_data['bus_stop_convenience'])); ?>],
                    backgroundColor: colors,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            });
            <?php endif; ?>

            <?php if (!empty($last_mile_data['path_friendliness'])): ?>
            createChart('pathFriendlinessChart', 'bar', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($last_mile_data['path_friendliness']) as $key) {
                        $labels[] = '"' . ucfirst(str_replace('_', ' ', $key)) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    label: 'Friendliness Rating',
                    data: [<?php echo implode(', ', array_values($last_mile_data['path_friendliness'])); ?>],
                    backgroundColor: '#8B5CF6',
                    borderColor: '#7C3AED',
                    borderWidth: 1
                }]
            }, {
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            });
            <?php endif; ?>

            <?php if (!empty($last_mile_data['job_accessibility'])): ?>
            createChart('jobAccessibilityChart', 'pie', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($last_mile_data['job_accessibility']) as $key) {
                        $labels[] = '"' . ucfirst(str_replace('_', ' ', $key)) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    data: [<?php echo implode(', ', array_values($last_mile_data['job_accessibility'])); ?>],
                    backgroundColor: colors,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            });
            <?php endif; ?>

            // Vulnerable Groups Charts
            <?php if (!empty($vulnerable_data['vulnerable_accommodation'])): ?>
            createChart('vulnerableAccommodationChart', 'doughnut', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($vulnerable_data['vulnerable_accommodation']) as $key) {
                        $labels[] = '"' . ucfirst(str_replace('_', ' ', $key)) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    data: [<?php echo implode(', ', array_values($vulnerable_data['vulnerable_accommodation'])); ?>],
                    backgroundColor: ['#EF4444', '#F97316', '#EAB308', '#22C55E', '#16A34A'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            });
            <?php endif; ?>

            <?php if (!empty($vulnerable_data['children_school_safety'])): ?>
            createChart('childrenSchoolSafetyChart', 'bar', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($vulnerable_data['children_school_safety']) as $key) {
                        $labels[] = '"' . ucfirst(str_replace('_', ' ', $key)) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    label: 'Safety Rating',
                    data: [<?php echo implode(', ', array_values($vulnerable_data['children_school_safety'])); ?>],
                    backgroundColor: ['#EF4444', '#F97316', '#EAB308', '#22C55E', '#16A34A'],
                    borderWidth: 1
                }]
            }, {
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            });
            <?php endif; ?>

            <?php if (!empty($vulnerable_data['wheelchair_accessibility'])): ?>
            createChart('wheelchairAccessibilityChart', 'pie', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($vulnerable_data['wheelchair_accessibility']) as $key) {
                        $labels[] = '"' . ucfirst(str_replace('_', ' ', $key)) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    data: [<?php echo implode(', ', array_values($vulnerable_data['wheelchair_accessibility'])); ?>],
                    backgroundColor: colors,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            });
            <?php endif; ?>

            <?php if (!empty($vulnerable_data['equal_access_effectiveness'])): ?>
            createChart('equalAccessChart', 'doughnut', {
                labels: [<?php 
                    $labels = [];
                    foreach (array_keys($vulnerable_data['equal_access_effectiveness']) as $key) {
                        $labels[] = '"' . ucfirst(str_replace('_', ' ', $key)) . '"';
                    }
                    echo implode(', ', $labels);
                ?>],
                datasets: [{
                    data: [<?php echo implode(', ', array_values($vulnerable_data['equal_access_effectiveness'])); ?>],
                    backgroundColor: colors,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            });
            <?php endif; ?>

            // Barriers Chart
            <?php if (!empty($barriers_data)): ?>
            const barrier_labels = {
                'poor_sidewalk': 'Poor sidewalk conditions',
                'unsafe_crossings': 'Unsafe road crossings',
                'crime_concerns': 'Security concerns',
                'poor_lighting': 'Poor lighting',
                'vehicle_speeds': 'High vehicle speeds',
                'narrow_sidewalks': 'Narrow walkways',
                'lack_shade': 'Lack of shade',
                'long_distance': 'Long distances',
                'lack_signals': 'No crossing signals',
                'no_amenities': 'No amenities'
            };

            createChart('barriersChart', 'bar', {
                labels: [<?php 
                    $barrier_chart_labels = [];
                    foreach (array_keys($barriers_data) as $key) {
                        $barrier_chart_labels[] = '"' . (isset($barrier_labels[$key]) ? $barrier_labels[$key] : ucfirst(str_replace('_', ' ', $key))) . '"';
                    }
                    echo implode(', ', $barrier_chart_labels);
                ?>],
                datasets: [{
                    label: 'Number of Reports',
                    data: [<?php echo implode(', ', array_values($barriers_data)); ?>],
                    backgroundColor: '#EF4444',
                    borderColor: '#DC2626',
                    borderWidth: 1
                }]
            }, {
                indexAxis: 'y',
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            });
            <?php endif; ?>

            // Weekly Trends Chart
            <?php if (!empty($weekly_trends)): ?>
            createChart('weeklyTrendsChart', 'line', {
                labels: [<?php 
                    $week_labels = [];
                    foreach (array_keys($weekly_trends) as $week) {
                        $week_labels[] = '"Week of ' . $week . '"';
                    }
                    echo implode(', ', $week_labels);
                ?>],
                datasets: [{
                    label: 'Survey Responses',
                    data: [<?php echo implode(', ', array_values($weekly_trends)); ?>],
                    borderColor: '#3B82F6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            }, {
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            });
            <?php endif; ?>
        });
    </script>
</body>
</html>

<?php if (isset($conn)) $conn->close(); ?>
