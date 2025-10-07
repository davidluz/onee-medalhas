<?php
/**
 * Award configuration form for the ONEE medal plugin.
 *
 * Simplified configuration form for defining how many medals of each type
 * should be awarded. A single rule is applied to all series. For a
 * full per-series configuration refer to the documentation.
 *
 * @package   local_onee_medalhas
 */

namespace local_onee_medalhas\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use moodleform;

/**
 * Simple form for medal award configuration.
 */
class award_config_form extends moodleform {
    public function definition() {
        $mform = $this->_form;
        [$courseid, $rule] = $this->_customdata;
        $mform->addElement('hidden', 'id', $courseid);
        $mform->setType('id', PARAM_INT);
        // Mode selection.
        $mform->addElement('select', 'mode', get_string('form_awardmode', 'local_onee_medalhas'), [
            'fixed' => get_string('form_mode_fixed', 'local_onee_medalhas'),
            'percentile' => get_string('form_mode_percentile', 'local_onee_medalhas'),
        ]);
        $mform->setType('mode', PARAM_ALPHA);
        $mform->setDefault('mode', $rule['mode'] ?? 'fixed');
        // Medal counts.
        $mform->addElement('float', 'gold', get_string('form_gold', 'local_onee_medalhas'));
        $mform->setDefault('gold', $rule['gold'] ?? 1);
        $mform->addElement('float', 'silver', get_string('form_silver', 'local_onee_medalhas'));
        $mform->setDefault('silver', $rule['silver'] ?? 1);
        $mform->addElement('float', 'bronze', get_string('form_bronze', 'local_onee_medalhas'));
        $mform->setDefault('bronze', $rule['bronze'] ?? 1);
        $this->add_action_buttons(true, get_string('savechanges'));
    }
}