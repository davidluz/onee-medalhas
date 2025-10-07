<?php
/**
 * Library functions for the local_onee_medalhas plugin.
 *
 * This file contains callbacks used by Moodle to extend navigation
 * and integrate with core components. Additional callbacks can be
 * added here as the plugin evolves.
 *
 * @package   local_onee_medalhas
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Extend course navigation to include a link to the ranking and medal pages.
 *
 * @param navigation_node $navigation The navigation node to extend.
 * @param stdClass $course The current course object.
 * @param context_course $context The course context.
 */
function local_onee_medalhas_extend_navigation_course($navigation, $course, $context) {
    if (has_capability('local/onee_medalhas:view', $context)) {
        $url = new moodle_url('/local/onee_medalhas/view.php', ['id' => $course->id]);
        $navtitle = get_string('navtitle', 'local_onee_medalhas');
        $node = navigation_node::create(
            $navtitle,
            $url,
            navigation_node::TYPE_CUSTOM,
            null,
            'onee_medalhas'
        );
        $navigation->add_node($node);
    }
}

/**
 * Hook for cron execution. The plugin does not implement a direct
 * cron function here, instead the scheduled task defined in db/tasks.php
 * will be invoked by Moodle core. This function exists for compliance with
 * older Moodle patterns.
 */
function local_onee_medalhas_cron() {
    // Nothing to do. All periodic work is handled via scheduled tasks.
    return true;
}