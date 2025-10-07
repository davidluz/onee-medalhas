<?php
/**
 * Defines scheduled tasks for the ONEE medal plugin.
 *
 * Scheduled tasks are used to automatically recalculate medal standings
 * at regular intervals. Administrators can adjust the schedule via
 * Moodle's task UI.
 *
 * @package   local_onee_medalhas
 */

defined('MOODLE_INTERNAL') || die();

$tasks = [
    [
        'classname' => '\\local_onee_medalhas\\task\\recalculate_task',
        'blocking'  => 0,
        'minute'    => '15',
        'hour'      => '2',
        'day'       => '*',
        'month'     => '*',
        'dayofweek' => '*',
    ],
];