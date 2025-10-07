<?php
/**
 * Settings for the ONEE medal and ranking plugin.
 *
 * Defines the administrative settings exposed at site level.
 *
 * @package   local_onee_medalhas
 */

defined('MOODLE_INTERNAL') || die();

// In Moodle 4.5 the function get_admin_category() no longer exists. Instead,
// settings must be added when the full admin tree is being rendered. The
// condition $ADMIN->fulltree ensures that this code only runs when
// appropriate (for example when viewing the admin settings pages).
if ($ADMIN->fulltree) {
    $settings = new admin_settingpage('local_onee_medalhas', get_string('pluginname', 'local_onee_medalhas'));

    // Site-wide default shortname for the series/grade profile field.
    $settings->add(new admin_setting_configtext(
        'local_onee_medalhas/serieshortname',
        get_string('serieshortname', 'local_onee_medalhas'),
        get_string('serieshortname_desc', 'local_onee_medalhas'),
        'serieano',
        PARAM_ALPHANUMEXT
    ));

    // Site-wide default shortname for the medal profile field.
    $settings->add(new admin_setting_configtext(
        'local_onee_medalhas/medalhashortname',
        get_string('medalhashortname', 'local_onee_medalhas'),
        get_string('medalhashortname_desc', 'local_onee_medalhas'),
        'medalha',
        PARAM_ALPHANUMEXT
    ));

    // Default normalisation of grades for the activity ranking page.
    $settings->add(new admin_setting_configcheckbox(
        'local_onee_medalhas/normalizenotesdefault',
        get_string('normalizenotesdefault', 'local_onee_medalhas'),
        '',
        1
    ));

    // Register the settings page under the Local plugins category.
    $ADMIN->add('localplugins', $settings);
}