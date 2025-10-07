<?php
/**
 * Configuration form for mapping grade categories to phases.
 *
 * Administrators can select which gradebook category represents the gamified
 * phase and which represents the written phase. Additional options
 * include the profile field shortnames and whether automatic cron
 * calculation is enabled.
 *
 * @package   local_onee_medalhas
 */

namespace local_onee_medalhas\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');
require_once($CFG->dirroot . '/grade/lib.php');

use moodleform;
use grade_category;

/**
 * Form for selecting gamified and written grade categories.
 */
class phase_config_form extends moodleform {
    /**
     * Define the form elements.
     */
    public function definition() {
        global $DB;
        $mform = $this->_form;
        [$courseid, $config] = $this->_customdata;
        $mform->addElement('hidden', 'id', $courseid);
        $mform->setType('id', PARAM_INT);

        // Calculation mode: category or manual.
        $mform->addElement('select', 'mode', get_string('form_calcmode', 'local_onee_medalhas'), [
            'category' => get_string('form_mode_category', 'local_onee_medalhas'),
            'manual'   => get_string('form_mode_manual', 'local_onee_medalhas'),
        ]);
        $mform->setType('mode', PARAM_ALPHA);
        $mform->setDefault('mode', $config->mode ?? 'category');

        // Fetch grade categories for this course (used when mode=category).
        $categories = $DB->get_records('grade_categories', ['courseid' => $courseid], 'id ASC');
        $catoptions = [];
        foreach ($categories as $cat) {
            $catoptions[$cat->id] = format_string($cat->fullname);
        }
        $mform->addElement('select', 'gamificada', get_string('form_gamificada', 'local_onee_medalhas'), $catoptions);
        $mform->setType('gamificada', PARAM_INT);
        $mform->setDefault('gamificada', $config->gamificada_categoryid ?? 0);
        $mform->addElement('select', 'escrita', get_string('form_escrita', 'local_onee_medalhas'), $catoptions);
        $mform->setType('escrita', PARAM_INT);
        $mform->setDefault('escrita', $config->escrita_categoryid ?? 0);
        // Hide category selection when manual mode is chosen.
        $mform->disabledIf('gamificada', 'mode', 'neq', 'category');
        $mform->disabledIf('escrita', 'mode', 'neq', 'category');

        // Manual mode: select grade items and modules for each phase.
        // Retrieve grade items and modules.
        $gradeitems = \local_onee_medalhas\service\repo::get_grade_items($courseid);
        $gradedopts = [];
        foreach ($gradeitems as $gi) {
            if ($gi->itemtype === 'mod' || $gi->itemtype === 'manual') {
                $label = '[' . $gi->itemtype . '] ' . $gi->get_name(true);
                if ($gi->grademax > 0) {
                    $label .= ' (max=' . $gi->grademax . ')';
                }
                $gradedopts[$gi->id] = $label;
            }
        }
        $cms = \local_onee_medalhas\service\repo::get_course_modules_with_completion($courseid);
        $nocgradeopts = [];
        foreach ($cms as $cmid => $cm) {
            $nocgradeopts[$cmid] = $cm->get_formatted_name() . ' (' . $cm->modname . ')';
        }
        // Gamified phase selections.
        $mform->addElement('select', 'gam_gradeitems', get_string('form_gam_gradeitems', 'local_onee_medalhas'), $gradedopts);
        $mform->getElement('gam_gradeitems')->setMultiple(true);
        $mform->addElement('select', 'gam_cmids', get_string('form_gam_cmids', 'local_onee_medalhas'), $nocgradeopts);
        $mform->getElement('gam_cmids')->setMultiple(true);
        // Written phase selections.
        $mform->addElement('select', 'esc_gradeitems', get_string('form_esc_gradeitems', 'local_onee_medalhas'), $gradedopts);
        $mform->getElement('esc_gradeitems')->setMultiple(true);
        $mform->addElement('select', 'esc_cmids', get_string('form_esc_cmids', 'local_onee_medalhas'), $nocgradeopts);
        $mform->getElement('esc_cmids')->setMultiple(true);
        // Disable these when mode != manual.
        $mform->disabledIf('gam_gradeitems', 'mode', 'neq', 'manual');
        $mform->disabledIf('gam_cmids', 'mode', 'neq', 'manual');
        $mform->disabledIf('esc_gradeitems', 'mode', 'neq', 'manual');
        $mform->disabledIf('esc_cmids', 'mode', 'neq', 'manual');

        // Phase weights (percentages). Only used in manual mode.
        $mform->addElement('float', 'gam_weight', get_string('form_gam_weight', 'local_onee_medalhas'));
        $mform->setDefault('gam_weight', $config->gam_weight ?? 60);
        $mform->disabledIf('gam_weight', 'mode', 'neq', 'manual');
        $mform->addElement('float', 'esc_weight', get_string('form_esc_weight', 'local_onee_medalhas'));
        $mform->setDefault('esc_weight', $config->esc_weight ?? 40);
        $mform->disabledIf('esc_weight', 'mode', 'neq', 'manual');

        // Profile field shortnames.
        $mform->addElement('text', 'serieshortname', get_string('serieshortname', 'local_onee_medalhas'));
        $mform->setType('serieshortname', PARAM_ALPHANUMEXT);
        $mform->setDefault('serieshortname', get_config('local_onee_medalhas', 'serieshortname'));
        $mform->addElement('text', 'medalhashortname', get_string('medalhashortname', 'local_onee_medalhas'));
        $mform->setType('medalhashortname', PARAM_ALPHANUMEXT);
        $mform->setDefault('medalhashortname', get_config('local_onee_medalhas', 'medalhashortname'));

        // Mention threshold.
        $mform->addElement('float', 'mentionthreshold', get_string('form_mentionthreshold', 'local_onee_medalhas'));
        $mform->setDefault('mentionthreshold', $config->mention_threshold ?? 50.0);

        // Schedule enabled.
        $mform->addElement('advcheckbox', 'scheduleenabled', get_string('form_scheduleenabled', 'local_onee_medalhas'), '', [], [0, 1]);
        $mform->setDefault('scheduleenabled', $config->schedule_enabled ?? 1);

        $this->add_action_buttons(true, get_string('savechanges'));
    }
}