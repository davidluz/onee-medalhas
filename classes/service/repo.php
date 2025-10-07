<?php
/**
 * Repository utilities for the ONEE medal and ranking plugin.
 *
 * Provides helper methods to query Moodle data structures such as
 * grades, completion information and user profile fields. By
 * encapsulating data access in a service class we make the
 * calculator easier to test and maintain.
 *
 * @package   local_onee_medalhas
 */

namespace local_onee_medalhas\service;

defined('MOODLE_INTERNAL') || die();

use completion_info;
use context_course;
use grade_item;
use cm_info;
use stdClass;

/**
 * Data repository for ONEE medal plugin.
 */
class repo {
    /**
     * Get all enrolled users in a course (active only).
     *
     * @param int $courseid
     * @return array List of user objects with id, firstname, lastname, email
     */
    public static function get_course_users(int $courseid): array {
        $context = context_course::instance($courseid);
        $users = get_enrolled_users($context, '', 0, 'u.id, u.firstname, u.lastname, u.email');
        return array_values($users);
    }

    /**
     * Fetch all grade items for a course as grade_item objects.
     *
     * This method wraps the underlying grade item records with the grade_item
     * class so that consumer code can call methods like get_name(). Returning
     * stdClass records directly will cause errors when attempting to use
     * grade_item API methods. See MDL-78695 for details.
     *
     * @param int $courseid
     * @return array<int, grade_item> Keyed by grade item ID
     */
    public static function get_grade_items(int $courseid): array {
        global $DB;
        $records = $DB->get_records('grade_items', ['courseid' => $courseid]);
        $items = [];
        foreach ($records as $record) {
            // Wrap each DB record into a grade_item object. This ensures
            // methods like get_name(), get_final() etc. are available.
            $gi = \grade_item::fetch(['id' => $record->id]);
            if ($gi) {
                $items[$record->id] = $gi;
            }
        }
        return $items;
    }

    /**
     * Retrieve manual phase items for a given course configuration and phase.
     *
     * Each record represents a grade item or non‑graded module selected for
     * inclusion in the phase, along with its weight. When both gradeitemid
     * and cmid are null the record is ignored.
     *
     * @param int $configid ID of the course configuration
     * @param string $phase 'gamificada' or 'escrita'
     * @return array of stdClass objects with properties id, gradeitemid, cmid, weight
     */
    public static function get_phase_items(int $configid, string $phase): array {
        global $DB;
        $records = $DB->get_records('local_onee_med_phaseitems', ['configid' => $configid, 'phase' => $phase]);
        return array_values($records);
    }

    /**
     * Save manual phase items for a given configuration and phase.
     *
     * Existing records for that configuration and phase will be removed and
     * replaced with the provided list. Each item in $items should be an
     * associative array with keys 'gradeitemid', 'cmid' and 'weight'. At
     * least one of 'gradeitemid' or 'cmid' must be provided.
     *
     * @param int   $configid ID of the course configuration
     * @param string $phase Phase name ('gamificada' or 'escrita')
     * @param array  $items Array of item definitions
     */
    public static function save_phase_items(int $configid, string $phase, array $items): void {
        global $DB;
        // Remove existing selections for this configuration and phase.
        $DB->delete_records('local_onee_med_phaseitems', ['configid' => $configid, 'phase' => $phase]);
        $now = time();
        foreach ($items as $item) {
            $giid = $item['gradeitemid'] ?? null;
            $cmid = $item['cmid'] ?? null;
            // Skip empty definitions.
            if (!$giid && !$cmid) {
                continue;
            }
            $rec = new \stdClass();
            $rec->configid = $configid;
            $rec->phase = $phase;
            $rec->gradeitemid = $giid;
            $rec->cmid = $cmid;
            $rec->weight = isset($item['weight']) ? (float)$item['weight'] : 1.0;
            $rec->timemodified = $now;
            $rec->usermodified = $item['usermodified'] ?? 0;
            $DB->insert_record('local_onee_med_phaseitems', $rec);
        }
    }

    /**
     * Fetch the grade item representing a category.
     *
     * @param int $courseid
     * @param int $categoryid
     * @return grade_item|null
     */
    public static function get_category_grade_item(int $courseid, int $categoryid): ?grade_item {
        return grade_item::fetch(['courseid' => $courseid, 'itemtype' => 'category', 'iteminstance' => $categoryid]) ?: null;
    }

    /**
     * Get a user's final grade for a grade item.
     *
     * @param grade_item $item
     * @param int $userid
     * @return float|null
     */
    public static function get_user_final_for_item(grade_item $item, int $userid): ?float {
        $final = $item->get_final($userid);
        return is_null($final) ? null : (float)$final;
    }

    /**
     * Return course modules with completion tracking enabled.
     *
     * @param int $courseid
     * @return array<int, cm_info>
     */
    public static function get_course_modules_with_completion(int $courseid): array {
        $modinfo = get_fast_modinfo($courseid);
        $result = [];
        foreach ($modinfo->cms as $cm) {
            if ($cm->uservisible && $cm->completion != COMPLETION_TRACKING_NONE) {
                $result[$cm->id] = $cm;
            }
        }
        return $result;
    }

    /**
     * Get completion time for a module and user.
     *
     * @param cm_info $cm
     * @param int $userid
     * @return int Unix timestamp of completion or 0 if incomplete
     */
    public static function get_user_cm_timecompleted(cm_info $cm, int $userid): int {
        $course = get_course($cm->course);
        $completion = new completion_info($course);
        if (!$completion->is_enabled($cm)) {
            return 0;
        }
        $data = $completion->get_data($cm, false, $userid);
        return (int)($data->timecompleted ?? 0);
    }

    /**
     * Get a user's profile field value by shortname.
     *
     * @param int $userid
     * @param string $shortname
     * @return string|null
     */
    public static function get_profile_field_value(int $userid, string $shortname): ?string {
        global $DB;
        $field = $DB->get_record('user_info_field', ['shortname' => $shortname], '*', IGNORE_MISSING);
        if (!$field) {
            return null;
        }
        $data = $DB->get_record('user_info_data', ['userid' => $userid, 'fieldid' => $field->id], '*', IGNORE_MISSING);
        return $data ? (string)$data->data : null;
    }

    /**
     * Write a value into a user profile field.
     *
     * @param int $userid
     * @param string $shortname
     * @param string $value
     */
    public static function write_profile_field_value(int $userid, string $shortname, string $value): void {
        global $DB;
        $field = $DB->get_record('user_info_field', ['shortname' => $shortname], '*', MUST_EXIST);
        $record = $DB->get_record('user_info_data', ['userid' => $userid, 'fieldid' => $field->id]);
        $now = time();
        if ($record) {
            $record->data = $value;
            $record->dataformat = 0;
            $record->timemodified = $now;
            $DB->update_record('user_info_data', $record);
        } else {
            $data = (object) [
                'userid' => $userid,
                'fieldid' => $field->id,
                'data' => $value,
                'dataformat' => 0,
                'timemodified' => $now,
            ];
            $DB->insert_record('user_info_data', $data);
        }
    }
}