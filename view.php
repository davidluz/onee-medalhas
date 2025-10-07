<?php
/**
 * Main user interface for the ONEE medal and ranking plugin.
 *
 * Provides two tabs: one for ad-hoc activity ranking and another for
 * configuring and viewing the 60/40 medal calculations. Uses Moodle
 * forms to capture user input and calls the service layer to perform
 * calculations. Results are rendered via simple tables.
 *
 * @package   local_onee_medalhas
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/tablelib.php');

use local_onee_medalhas\form\activity_ranking_form;
use local_onee_medalhas\service\calculator;
use local_onee_medalhas\service\repo;
use stdClass;

// Get course ID and context.
$courseid = required_param('id', PARAM_INT);
$course = get_course($courseid);
$context = context_course::instance($courseid);

require_login($course);
require_capability('local/onee_medalhas:view', $context);

// Determine which tab to show; default to 'activities'.
$tab = optional_param('tab', 'activities', PARAM_ALPHA);

// Set up the page.
$url = new moodle_url('/local/onee_medalhas/view.php', ['id' => $courseid, 'tab' => $tab]);
$pagetitle = get_string('pluginname', 'local_onee_medalhas');

// Breadcrumb navigation.
navigation_node::override_active_url($url);

$PAGE->set_url($url);
$PAGE->set_pagelayout('report');
$PAGE->set_title($pagetitle);
$PAGE->set_heading(format_string($course->fullname));

// Output starts here.
echo $OUTPUT->header();

// Tab navigation.
echo $OUTPUT->tabtree([
    new tabobject('activities', new moodle_url($url, ['tab' => 'activities']), get_string('tabactivities', 'local_onee_medalhas')),
    new tabobject('medals',    new moodle_url($url, ['tab' => 'medals']),    get_string('tabmedals',    'local_onee_medalhas')),
], $tab);

// Render content depending on selected tab.
if ($tab === 'activities') {
    // Activity ranking tab.
    $mform = new activity_ranking_form(null, [$courseid]);
    if ($data = $mform->get_data()) {
        // Build ranking using selected grade items and completion modules.
        $gradeitems = $data->gradeitems ?? [];
        $cmids      = $data->cmids ?? [];
        $normalize  = !empty($data->normalize);
        $point      = (float)$data->pointforcompletion;
        $rows = calculator::build_activity_ranking($courseid, $gradeitems, $cmids, $normalize, $point);

        // Display the result in a table.
        echo html_writer::tag('h3', get_string('activityranking', 'local_onee_medalhas'));
        $table = new html_table();
        $table->head = [
            get_string('rank', 'local_onee_medalhas'),
            get_string('user'),
            get_string('totalpoints', 'local_onee_medalhas'),
        ];
        foreach ($rows as $row) {
            $table->data[] = [
                $row->rank,
                $row->fullname,
                format_float($row->total, 2),
            ];
        }
        echo html_writer::table($table);
    } else {
        // Display the form.
        echo html_writer::tag('p', get_string('activityrankingdesc', 'local_onee_medalhas'));
        $mform->display();
    }
} else if ($tab === 'medals') {
    // Medal configuration and result display page.
    require_capability('local/onee_medalhas:manage', $context);
    global $DB;
    // Load or initialise course configuration.
    $config = $DB->get_record('local_onee_med_config', ['courseid' => $courseid]);
    if (!$config) {
        // Create a transient config object with defaults. It will be inserted upon save.
        $config = new stdClass();
        $config->id = 0;
        $config->courseid = $courseid;
        $config->gamificada_categoryid = 0;
        $config->escrita_categoryid = 0;
        $config->mode = 'category';
        $config->gam_weight = 60;
        $config->esc_weight = 40;
        $config->serie_profile_shortname = get_config('local_onee_medalhas', 'serieshortname');
        $config->medalha_profile_shortname = get_config('local_onee_medalhas', 'medalhashortname');
        $config->mention_threshold = 50;
        $config->schedule_enabled = 1;
    }
    // Populate selected items for manual mode to pass to the form defaults.
    if (!empty($config->id) && $config->mode === 'manual') {
        $config->gam_gradeitems = [];
        $config->gam_cmids = [];
        $config->esc_gradeitems = [];
        $config->esc_cmids = [];
        $gamitems = \local_onee_medalhas\service\repo::get_phase_items($config->id, 'gamificada');
        foreach ($gamitems as $it) {
            if ($it->gradeitemid) {
                $config->gam_gradeitems[] = $it->gradeitemid;
            } elseif ($it->cmid) {
                $config->gam_cmids[] = $it->cmid;
            }
        }
        $escitems = \local_onee_medalhas\service\repo::get_phase_items($config->id, 'escrita');
        foreach ($escitems as $it) {
            if ($it->gradeitemid) {
                $config->esc_gradeitems[] = $it->gradeitemid;
            } elseif ($it->cmid) {
                $config->esc_cmids[] = $it->cmid;
            }
        }
    }
    // Render the phase configuration form.
    $mform = new \local_onee_medalhas\form\phase_config_form(null, [$courseid, $config]);
    if ($data = $mform->get_data()) {
        // Insert or update configuration.
        $rec = new stdClass();
        $rec->courseid = $courseid;
        $rec->gamificada_categoryid = $data->gamificada ?? null;
        $rec->escrita_categoryid = $data->escrita ?? null;
        $rec->mode = $data->mode;
        // Cast weights to float; assume values like 60 or 40.
        $rec->gam_weight = isset($data->gam_weight) ? (float)$data->gam_weight : 60;
        $rec->esc_weight = isset($data->esc_weight) ? (float)$data->esc_weight : 40;
        $rec->serie_profile_shortname = $data->serieshortname;
        $rec->medalha_profile_shortname = $data->medalhashortname;
        $rec->mention_threshold = isset($data->mentionthreshold) ? (float)$data->mentionthreshold : 50;
        $rec->schedule_enabled = !empty($data->scheduleenabled) ? 1 : 0;
        global $USER;
        $rec->timemodified = time();
        $rec->usermodified = $USER->id;
        if ($config->id) {
            $rec->id = $config->id;
            $DB->update_record('local_onee_med_config', $rec);
            $configid = $config->id;
        } else {
            $configid = $DB->insert_record('local_onee_med_config', $rec);
            $config->id = $configid;
        }
        // Save manual selections if in manual mode.
        if ($rec->mode === 'manual') {
            $gam_gradeitems = $data->gam_gradeitems ?? [];
            $gam_cmids = $data->gam_cmids ?? [];
            $esc_gradeitems = $data->esc_gradeitems ?? [];
            $esc_cmids = $data->esc_cmids ?? [];
            $items = [];
            $list = [];
            // Build list for gamificada.
            $gamitems = [];
            foreach ($gam_gradeitems as $gid) {
                $gamitems[] = ['gradeitemid' => (int)$gid, 'cmid' => null, 'weight' => 1.0];
            }
            foreach ($gam_cmids as $cmid) {
                $gamitems[] = ['gradeitemid' => null, 'cmid' => (int)$cmid, 'weight' => 1.0];
            }
            \local_onee_medalhas\service\repo::save_phase_items($configid, 'gamificada', $gamitems);
            // Build list for escrita.
            $escitems = [];
            foreach ($esc_gradeitems as $gid) {
                $escitems[] = ['gradeitemid' => (int)$gid, 'cmid' => null, 'weight' => 1.0];
            }
            foreach ($esc_cmids as $cmid) {
                $escitems[] = ['gradeitemid' => null, 'cmid' => (int)$cmid, 'weight' => 1.0];
            }
            \local_onee_medalhas\service\repo::save_phase_items($configid, 'escrita', $escitems);
        }
        // Reload config from DB for display.
        $config = $DB->get_record('local_onee_med_config', ['courseid' => $courseid], '*', MUST_EXIST);
        // Provide feedback.
        echo $OUTPUT->notification(get_string('configsaved', 'local_onee_medalhas'), \core\output\notification::NOTIFY_SUCCESS);
    }
    // Display the form (with current or updated defaults).
    echo html_writer::tag('h3', get_string('phaseconfigtitle', 'local_onee_medalhas'));
    $mform = new \local_onee_medalhas\form\phase_config_form(null, [$courseid, $config]);
    $mform->display();
    // After the form, display current medal rankings if config is present.
    if ($config && $config->id) {
        // Load award rules for this course configuration.
        $rules = $DB->get_records('local_onee_med_awards', ['configid' => $config->id]);
        $awardrules = [];
        foreach ($rules as $r) {
            $key = $r->profilevalue ?? '_default';
            $awardrules[$key] = [
                'mode' => $r->mode,
                'gold' => $r->gold,
                'silver' => $r->silver,
                'bronze' => $r->bronze,
            ];
        }
        // Calculate results depending on mode.
        if ($config->mode === 'manual') {
            $rows = calculator::calculate_medals_manual(
                $courseid,
                $config,
                $config->serie_profile_shortname,
                $config->medalha_profile_shortname,
                (float)$config->mention_threshold,
                $awardrules
            );
        } else {
            $rows = calculator::calculate_medals(
                $courseid,
                (int)$config->gamificada_categoryid,
                (int)$config->escrita_categoryid,
                $config->serie_profile_shortname,
                $config->medalha_profile_shortname,
                (float)$config->mention_threshold,
                $awardrules
            );
        }
        // Render ranking table.
        if ($rows) {
            echo html_writer::tag('h3', get_string('medalresults', 'local_onee_medalhas'));
            $table = new html_table();
            $table->head = [
                get_string('rank', 'local_onee_medalhas'),
                get_string('user'),
                get_string('serie', 'local_onee_medalhas'),
                get_string('gamificada', 'local_onee_medalhas'),
                get_string('escrita', 'local_onee_medalhas'),
                get_string('media', 'local_onee_medalhas'),
                get_string('medal', 'local_onee_medalhas'),
            ];
            foreach ($rows as $row) {
                $table->data[] = [
                    $row->rank,
                    $row->fullname,
                    $row->serie ?? '-',
                    format_float($row->gamificada, 2) . '%',
                    format_float($row->escrita, 2) . '%',
                    format_float($row->media, 2) . '%',
                    format_string($row->medalha),
                ];
            }
            echo html_writer::table($table);
        }
    }
}

echo $OUTPUT->footer();