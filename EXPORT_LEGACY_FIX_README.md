# Export Legacy Field Fix - Technical Summary

## Problem
Excel exports (global and per-questionnaire) included empty columns from legacy Transport Survey fields that do not belong to the current questionnaire system (Drivers, Government Officials, Pedestrians, Vendors).

## Root Cause
- `survey_responses` table contains legacy columns (car_ownership, bus_usage, trip_origin, etc.) for backward compatibility
- Export used `SELECT *` and built rows from explicit keys, but field selection was scattered and could drift
- No single source of truth for "allowed export fields"

## Solution

### 1. Export Config (`admin/export_config.php`)
- **Whitelist** of allowed common fields: `id`, `questionnaire_type`, `session_id`, `submission_time`, `enumerator_name`, `gender`, `age`, `education`, `survey_location`, `latitude`, `longitude`, `location_accuracy`, `location_method`
- **Explicit SELECT list** prevents legacy columns from ever being fetched
- **Questionnaire-specific fields** pulled dynamically from `questionnaire_definitions.php` per type
- **Documented exclusion list** of legacy fields for reference

### 2. Export Logic (`admin/export_excel.php`)
- Uses `export_config.php` as single source of truth
- **Explicit SELECT**: Fetches only whitelisted columns + `questionnaire_data` (JSON)
- **Config-driven headers and row builder**: No hardcoded legacy columns
- **Global export**: Common fields only (no questionnaire columns when type not filtered)
- **Per-questionnaire export**: Common fields + that questionnaire's questions only

### 3. Data Flow
```
Database (survey_responses)
    → SELECT id, questionnaire_type, session_id, ... questionnaire_data  [explicit list]
    → getExportFieldConfig(definitions, filtered_type)
    → buildExportRow(row, question_ids, questionnaire_data, common_fields)
    → CSV output
```

### 4. SQL Migration (`migration_remove_legacy_export_fields.sql`)
- **Does NOT** delete or alter submissions
- **Does NOT** touch `survey_responses` data
- Creates `_migration_log` and records the fix
- Includes template DELETE for `export_field_mappings` if your system has it (this one does not)

## Why This Fixes Both Global and Per-Questionnaire Exports

| Export Type | Before | After |
|-------------|--------|-------|
| **Global** | Common + all questionnaire types' columns (many blank) | Common fields only |
| **Per-questionnaire** | Common + that type's questions | Same, but enforced via config whitelist |
| **Legacy columns** | Could appear if logic drifted | Impossible: explicit SELECT + whitelist |

## Files Changed/Created
- `admin/export_config.php` (new) – Export field definition
- `admin/export_excel.php` (updated) – Uses config, explicit SELECT
- `migration_remove_legacy_export_fields.sql` (new) – Safe migration
- `EXPORT_LEGACY_FIX_README.md` (this file)

## Deployment Order
1. Deploy `admin/export_config.php`
2. Deploy updated `admin/export_excel.php`
3. Run `migration_remove_legacy_export_fields.sql` (optional; logs the fix)
