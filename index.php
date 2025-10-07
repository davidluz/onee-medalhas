<?php
/**
 * Index page for the ONEE medal and ranking plugin.
 *
 * Redirects to the main view page. This file exists for convenience
 * and to provide a stable entry point if accessed directly.
 *
 * @package   local_onee_medalhas
 */

require_once(__DIR__ . '/../../config.php');

$courseid = required_param('id', PARAM_INT);
redirect(new moodle_url('/local/onee_medalhas/view.php', ['id' => $courseid]));