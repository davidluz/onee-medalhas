<?php
/**
 * Activity ranking form for the ONEE medal plugin.
 *
 * Presents administrators with selectable grade items and modules with
 * completion tracking. Additional options allow normalisation of grades
 * and assignment of a point value for non-graded completions.
 *
 * @package   local_onee_medalhas
 */

namespace local_onee_medalhas\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use moodleform;
use local_onee_medalhas\service\repo;

/**
 * Form for selecting grade items and modules for ranking.
 */
class activity_ranking_form extends moodleform {
    /**
     * Define the form.
     */
    public function definition() {
        $mform = $this->_form;
        [$courseid] = $this->_customdata;

        $mform->addElement('hidden', 'id', $courseid);
        $mform->setType('id', PARAM_INT);

        // Grade items selection.
        $items = repo::get_grade_items($courseid);
        $graded = [];
        foreach ($items as $gi) {
            // Only include module and manual grade items.
            if ($gi->itemtype === 'mod' || $gi->itemtype === 'manual') {
                $label = '[' . $gi->itemtype . '] ' . $gi->get_name(true);
                if ($gi->grademax > 0) {
                    $label .= ' (max=' . $gi->grademax . ')';
                }
                $graded[$gi->id] = $label;
            }
        }
        $select = $mform->addElement('select', 'gradeitems', get_string('form_gradeitems', 'local_onee_medalhas'), $graded);
        $select->setMultiple(true);

        // Modules with completion but no grade.
        $cms = repo::get_course_modules_with_completion($courseid);
        $nograde = [];
        foreach ($cms as $cmid => $cm) {
            // Exclude modules that already have grade items.
            $nograde[$cmid] = $cm->get_formatted_name() . ' (' . $cm->modname . ')';
        }
        $select2 = $mform->addElement('select', 'cmids', get_string('form_cmids', 'local_onee_medalhas'), $nograde);
        $select2->setMultiple(true);

        // Normalise checkbox.
        $mform->addElement('advcheckbox', 'normalize', get_string('form_normalize', 'local_onee_medalhas'), '', [], [0, 1]);
        $mform->setDefault('normalize', get_config('local_onee_medalhas', 'normalizenotesdefault') ? 1 : 0);

        // Point value for completion.
        $mform->addElement('float', 'pointforcompletion', get_string('form_pointforcompletion', 'local_onee_medalhas'));
        $mform->setDefault('pointforcompletion', 1.0);

        $this->add_action_buttons(false, get_string('btn_calculate', 'local_onee_medalhas'));
    }
}