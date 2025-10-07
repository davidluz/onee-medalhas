<?php
/**
 * Renderer for the ONEE medal plugin.
 *
 * Provides helper methods that map data structures into Mustache templates.
 * If additional renderers are needed they can be added here.
 *
 * @package   local_onee_medalhas
 */

namespace local_onee_medalhas\output;

defined('MOODLE_INTERNAL') || die();

use plugin_renderer_base;

/**
 * Class renderer
 */
class renderer extends plugin_renderer_base {
    /**
     * Render activity ranking table using a Mustache template.
     *
     * @param array $rows
     * @return string
     */
    public function render_ranking(array $rows): string {
        $data = (object) [
            'title' => get_string('activityranking', 'local_onee_medalhas'),
            'rows' => $rows,
        ];
        return $this->render_from_template('local_onee_medalhas/ranking', $data);
    }
}