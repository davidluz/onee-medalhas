<?php
/**
 * Scheduled task for recalculating medal results.
 *
 * Executes once per day (or according to admin-specified schedule) and
 * recalculates the medal standings for all courses that have enabled
 * the automatic schedule. Results are stored in the snapshot table
 * for later retrieval and profile fields are updated accordingly.
 *
 * @package   local_onee_medalhas
 */

namespace local_onee_medalhas\task;

defined('MOODLE_INTERNAL') || die();

use core\task\scheduled_task;
use local_onee_medalhas\service\calculator;

/**
 * Class recalculate_task
 */
class recalculate_task extends scheduled_task {
    /**
     * Return the task name as shown in admin screens.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task_recalculate', 'local_onee_medalhas');
    }

    /**
     * Execute the task.
     */
    public function execute() {
        global $DB;
        $courses = $DB->get_records('local_onee_med_config', ['schedule_enabled' => 1]);
        foreach ($courses as $conf) {
            try {
                $awardrules = $this->load_rules($conf->id);
                if (isset($conf->mode) && $conf->mode === 'manual') {
                    // Manual calculation uses explicit phase selections and weights.
                    $rows = calculator::calculate_medals_manual(
                        $conf->courseid,
                        $conf,
                        $conf->serie_profile_shortname,
                        $conf->medalha_profile_shortname,
                        (float)$conf->mention_threshold,
                        $awardrules
                    );
                } else {
                    // Default to category-based calculation.
                    $rows = calculator::calculate_medals(
                        $conf->courseid,
                        (int)$conf->gamificada_categoryid,
                        (int)$conf->escrita_categoryid,
                        $conf->serie_profile_shortname,
                        $conf->medalha_profile_shortname,
                        (float)$conf->mention_threshold,
                        $awardrules
                    );
                }
                $this->save_snapshot($conf->courseid, $rows);
            } catch (\Throwable $e) {
                mtrace('[local_onee_medalhas] error course ' . $conf->courseid . ': ' . $e->getMessage());
            }
        }
    }

    /**
     * Load award rules for a configuration.
     *
     * @param int $configid
     * @return array
     */
    private function load_rules(int $configid): array {
        global $DB;
        $rules = $DB->get_records('local_onee_med_awards', ['configid' => $configid]);
        $out = [];
        foreach ($rules as $r) {
            $key = $r->profilevalue ?? '_default';
            $out[$key] = [
                'mode' => $r->mode,
                'gold' => $r->gold,
                'silver' => $r->silver,
                'bronze' => $r->bronze,
            ];
        }
        return $out;
    }

    /**
     * Save the calculated results into the snapshot table.
     *
     * @param int   $courseid
     * @param array $rows
     */
    private function save_snapshot(int $courseid, array $rows): void {
        global $DB;
        $now = time();
        // Determine course context once per call.
        $coursecontextid = \context_course::instance($courseid)->id;
        foreach ($rows as $r) {
            $rec = $DB->get_record('local_onee_med_results', ['courseid' => $courseid, 'userid' => $r->userid]);
            $data = (object) [
                'courseid' => $courseid,
                'userid' => $r->userid,
                'contextid' => $coursecontextid,
                'serievalue' => $r->serie,
                'gamificada' => $r->gamificada,
                'escrita' => $r->escrita,
                'media' => $r->media,
                'rank' => $r->rank,
                'medalha' => $r->medalha,
                'tiebreak_gamificada' => $r->gamificada,
                'tiebreak_escrita' => $r->escrita,
                'tiebreak_time' => $r->tiebreak_time,
                'tiebreak_delta' => $r->tiebreak_delta,
                'calculatedat' => $now,
            ];
            if ($rec) {
                $data->id = $rec->id;
                $DB->update_record('local_onee_med_results', $data);
            } else {
                $DB->insert_record('local_onee_med_results', $data);
            }
        }
    }
}