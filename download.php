<?php
/**
 * CSV export for the ONEE medal and ranking plugin.
 *
 * Depending on parameters this script will output a CSV file containing
 * either the activity ranking or the medal results. For now only
 * activity ranking export is implemented. Use URL parameters:
 *   id        - course ID (required)
 *   gradeitems[]  - list of grade item IDs (optional)
 *   cmids[]   - list of course module IDs without grade (optional)
 *   normalize - whether to normalise (1/0)
 *   point     - points for completion (float)
 *
 * The script requires the user to have the download capability.
 *
 * @package   local_onee_medalhas
 */

require_once(__DIR__ . '/../../config.php');

use local_onee_medalhas\service\calculator;
use local_onee_medalhas\service\repo;

// Parameters.
$courseid  = required_param('id', PARAM_INT);
$context   = context_course::instance($courseid);
$gradeitems = optional_param_array('gradeitems', [], PARAM_INT);
$cmids     = optional_param_array('cmids', [], PARAM_INT);
$normalize = optional_param('normalize', 1, PARAM_INT) == 1;
$point     = optional_param('point', 1.0, PARAM_FLOAT);

require_login($courseid);
require_capability('local/onee_medalhas:downloadcsv', $context);

// Build ranking.
$rows = calculator::build_activity_ranking($courseid, $gradeitems, $cmids, $normalize, $point);

// Output CSV headers.
$filename = 'activity_ranking_course_' . $courseid . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

// Print header line.
$out = fopen('php://output', 'w');
fputcsv($out, ['rank', 'userid', 'fullname', 'total']);

// Print rows.
foreach ($rows as $row) {
    fputcsv($out, [$row->rank, $row->userid, $row->fullname, format_float($row->total, 2)]);
}

fclose($out);
exit;