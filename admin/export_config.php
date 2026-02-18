<?php
/**
 * Export Field Configuration - Single Source of Truth
 *
 * PURPOSE:
 * This file defines the ONLY fields that may appear in Excel exports.
 * It completely replaces the legacy Transport Survey field set.
 *
 * VALID QUESTIONNAIRE TYPES (current system only):
 * - drivers
 * - pedestrians
 * - vendors
 * - government_officials
 *
 * RULES:
 * - Common fields: present in ALL questionnaire forms (form.php)
 * - Questionnaire-specific: ONLY from questionnaire_definitions.php
 * - Legacy/orphan fields: NEVER exported (whitelist approach)
 *
 * DO NOT add fields that are not in the current form definitions.
 */

// -----------------------------------------------------------------------------
// COMMON FIELDS (from survey_responses table) - present in every questionnaire
// These map: DB column name => Export header label
// -----------------------------------------------------------------------------
$export_common_fields = [
    'id'                   => 'Response ID',
    'questionnaire_type'   => 'Questionnaire Type',
    'session_id'           => 'Session ID',
    'submission_time'      => 'Submission Time',
    'enumerator_name'      => 'Enumerator Name',
    'gender'               => 'Gender',
    'age'                  => 'Age Group',
    'education'            => 'Education Level',
    'survey_location'      => 'Survey Location',
    'latitude'             => 'Latitude',
    'longitude'            => 'Longitude',
    'location_accuracy'    => 'Location Accuracy (m)',
    'location_method'      => 'Location Method',
];

// -----------------------------------------------------------------------------
// EXPLICIT SELECT LIST - ONLY these columns are fetched from survey_responses
// Prevents accidental inclusion of legacy columns via SELECT *
// -----------------------------------------------------------------------------
$export_select_columns = array_keys($export_common_fields);

// -----------------------------------------------------------------------------
// LEGACY FIELDS - NEVER export these (reference only for documentation)
// These exist in survey_responses for old Transport Survey data but are NOT
// used by the current questionnaire system.
// -----------------------------------------------------------------------------
$legacy_fields_excluded = [
    'enumerator_location', 'occupation', 'occupation_other', 'income',
    'sub_county', 'ward', 'estate', 'residence_privacy',
    'car_ownership', 'bus_usage', 'walking_usage',
    'trip_origin', 'trip_destination', 'transport_mode', 'transport_mode_other',
    'transport_mode_first_mile', 'transport_mode_main_mile', 'transport_mode_last_mile',
    'general_safety', 'accident_concern', 'driver_yield', 'night_safety',
    'walkway_importance', 'obstacles_frequency', 'path_connectivity',
    'comfort_satisfaction', 'walkway_obstruction', 'street_lighting',
    'road_surface_safety', 'traffic_calming', 'income_limitation',
    'affordability_influence', 'cost_effect', 'walk_frequency',
    'safety_route_choice', 'leisure_walk', 'vehicle_speed_risk',
    'witness_accidents', 'crossing_danger', 'bus_stop_convenience',
    'path_friendliness', 'job_accessibility', 'vulnerable_accommodation',
    'children_school_safety', 'wheelchair_accessibility',
    'equal_access_effectiveness', 'barriers', 'barriers_other',
    'additional_comments', 'project_advocacy',
    'ip_address', 'user_agent', 'created_at', 'updated_at',
];

/**
 * Get export headers for the given questionnaire type.
 *
 * @param array $questionnaire_definitions From questionnaire_definitions.php
 * @param string|null $filtered_type One of: drivers, pedestrians, vendors, government_officials, or null for common-only
 * @return array [headers => [...], question_ids => [...], question_id_to_name => [...]]
 */
function getExportFieldConfig($questionnaire_definitions, $filtered_type = null) {
    global $export_common_fields;

    $headers = array_values($export_common_fields);
    $question_ids = [];
    $question_id_to_name = [];

    if ($filtered_type && isset($questionnaire_definitions[$filtered_type])) {
        $def = $questionnaire_definitions[$filtered_type];
        foreach ($def['sections'] ?? [] as $section) {
            foreach ($section['questions'] ?? [] as $q) {
                if (!empty($q['id'])) {
                    $question_ids[] = $q['id'];
                    $question_id_to_name[$q['id']] = $q['question'] ?? ucwords(str_replace('_', ' ', $q['id']));
                }
            }
        }
        sort($question_ids);
        foreach ($question_ids as $qid) {
            $headers[] = $question_id_to_name[$qid];
        }
    }

    return [
        'headers' => $headers,
        'question_ids' => $question_ids,
        'question_id_to_name' => $question_id_to_name,
    ];
}

/**
 * Build a data row for export using only whitelisted fields.
 * Ignores any keys in questionnaire_data that are not in the allowed question_ids.
 *
 * @param array $row Row from survey_responses (only whitelisted columns present if SELECT is used)
 * @param array $question_ids Allowed question IDs from questionnaire definition
 * @param array $questionnaire_data Decoded questionnaire_data JSON
 * @param array $export_common_fields Map of db_column => used for value extraction
 * @return array Flat array of values in header order
 */
function buildExportRow($row, $question_ids, $questionnaire_data, $export_common_fields) {
    $data_row = [];

    foreach (array_keys($export_common_fields) as $col) {
        $val = $row[$col] ?? '';
        if ($col === 'questionnaire_type') {
            $val = ucwords(str_replace('_', ' ', $val));
        } elseif ($col === 'gender' || $col === 'education') {
            $val = ucfirst(str_replace('_', ' ', $val));
        } elseif ($col === 'age') {
            // Pedestrians store age in questionnaire_data as age_group
            $qt = $row['questionnaire_type'] ?? '';
            if (($qt === 'pedestrians' && empty($val) && isset($questionnaire_data['age_group']))) {
                $val = is_array($questionnaire_data['age_group']) ? implode('; ', $questionnaire_data['age_group']) : ($questionnaire_data['age_group'] ?? '');
            } else {
                $val = str_replace('_', '-', $val);
            }
        } elseif ($col === 'location_method') {
            $val = ucfirst($val ?: 'manual');
        }
        $data_row[] = $val;
    }

    foreach ($question_ids as $qid) {
        $value = '';
        if (isset($questionnaire_data[$qid])) {
            $v = $questionnaire_data[$qid];
            $value = is_array($v) ? implode('; ', array_filter($v)) : (string)$v;
            // Append "Other" specify text when present
            $other_key = $qid . '_other';
            if (isset($questionnaire_data[$other_key]) && trim((string)$questionnaire_data[$other_key]) !== '') {
                $other_text = trim((string)$questionnaire_data[$other_key]);
                if (stripos($value, 'Other') !== false) {
                    $value = $value . (strlen($value) ? ': ' : '') . $other_text;
                }
            }
        }
        $data_row[] = $value;
    }

    return $data_row;
}
