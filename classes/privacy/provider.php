<?php
/**
 * Privacy provider for the ONEE medal and ranking plugin.
 *
 * This provider declares what personal data the plugin stores and how
 * export and deletion are handled. Data stored includes snapshot
 * results, medal assignments and ranking positions. See Moodle's
 * privacy API for details.
 *
 * @package   local_onee_medalhas
 */

namespace local_onee_medalhas\privacy;

defined('MOODLE_INTERNAL') || die();

use core_privacy\local\metadata\collection;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\writer;
use core_privacy\local\request\transform;

/**
 * Privacy provider class.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\plugin\provider {

    /**
     * Describe the types of personal data stored by this plugin.
     *
     * @param collection $items
     * @return collection
     */
    public static function get_metadata(collection $items): collection {
        $items->add_database_table(
            'local_onee_med_results',
            [
                'courseid' => 'privacy:metadata:courseid',
                'userid' => 'privacy:metadata:userid',
                'serievalue' => 'privacy:metadata:serievalue',
                'gamificada' => 'privacy:metadata:gamificada',
                'escrita' => 'privacy:metadata:escrita',
                'media' => 'privacy:metadata:media',
                'rank' => 'privacy:metadata:rank',
                'medalha' => 'privacy:metadata:medalha',
                'calculatedat' => 'privacy:metadata:calculatedat',
            ],
            'privacy:metadata:local_onee_med_results'
        );
        return $items;
    }

    /**
     * Get contexts containing user information.
     *
     * @param contextlist $contextlist
     */
    public static function get_contexts_for_userid(int $userid, contextlist $contextlist) {
        global $DB;
        $records = $DB->get_records('local_onee_med_results', ['userid' => $userid], '', 'contextid, contextid');
        foreach ($records as $record) {
            // Add each context by id.
            $contextlist->add_context(\context::instance_by_id($record->contextid));
        }
    }

    /**
     * Export user data for contexts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        $contextids = $contextlist->get_contextids();
        if (empty($contextids)) {
            return;
        }
        list($insql, $params) = $DB->get_in_or_equal($contextids, SQL_PARAMS_NAMED);
        $params['userid'] = $userid;
        $records = $DB->get_records_select('local_onee_med_results', "contextid {$insql} AND userid = :userid", $params);
        foreach ($records as $record) {
            $context = \context::instance_by_id($record->contextid);
            $data = [
                'courseid' => $record->courseid,
                'serievalue' => $record->serievalue,
                'gamificada' => $record->gamificada,
                'escrita' => $record->escrita,
                'media' => $record->media,
                'rank' => $record->rank,
                'medalha' => $record->medalha,
                'calculatedat' => transform::datetime($record->calculatedat),
            ];
            writer::with_context($context)->export_data([
                get_string('pluginname', 'local_onee_medalhas')
            ], (object)$data);
        }
    }

    /**
     * Delete data for contexts.
     *
     * @param context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        $DB->delete_records('local_onee_med_results', ['contextid' => $context->id]);
    }

    /**
     * Delete user data within a context.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contextids() as $contextid) {
            $DB->delete_records('local_onee_med_results', ['contextid' => $contextid, 'userid' => $userid]);
        }
    }

    /**
     * Get users within a context for deletion.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        global $DB;
        $context = $userlist->get_context();
        if (!$context instanceof \context_course) {
            return;
        }
        $records = $DB->get_records('local_onee_med_results', ['contextid' => $context->id], '', 'userid, userid');
        foreach ($records as $record) {
            $userlist->add_user($record->userid);
        }
    }
}