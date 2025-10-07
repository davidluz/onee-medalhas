<?php
/**
 * Calculation routines for the ONEE medal and ranking plugin.
 *
 * Contains static methods that perform the activity ranking based on selected
 * grade items and completion modules, and the medal computation using
 * 60/40 weighting and complex tie-breakers. This class depends on the
 * repo service for data access and is free of Moodle output functions.
 *
 * @package   local_onee_medalhas
 */

namespace local_onee_medalhas\service;

defined('MOODLE_INTERNAL') || die();

use moodle_exception;
use grade_item;
use context_system;

/**
 * Calculator for ONEE medal plugin.
 */
class calculator {
    /**
     * Build a ranking based on selected grade items and completion modules.
     *
     * @param int   $courseid Course ID
     * @param array $gradeitemids Array of grade item IDs
     * @param array $cmids Array of course module IDs
     * @param bool  $normalize Whether to normalise grades to 0–100
     * @param float $pointforcompletion Points to assign when a completion is set
     * @return array of stdClass objects with userid, fullname, total, details and rank
     */
    public static function build_activity_ranking(int $courseid, array $gradeitemids, array $cmids,
                                                  bool $normalize = true, float $pointforcompletion = 1.0): array {
        $users = repo::get_course_users($courseid);
        // Fetch grade items.
        $items = [];
        foreach ($gradeitemids as $gid) {
            $gi = grade_item::fetch(['id' => $gid, 'courseid' => $courseid]);
            if ($gi) {
                $items[] = $gi;
            }
        }
        // Fetch modules with completion.
        $cms = [];
        $allcms = repo::get_course_modules_with_completion($courseid);
        foreach ($cmids as $cmid) {
            if (isset($allcms[$cmid])) {
                $cms[$cmid] = $allcms[$cmid];
            }
        }
        $rows = [];
        foreach ($users as $u) {
            $total = 0.0;
            $details = [];
            foreach ($items as $gi) {
                $final = repo::get_user_final_for_item($gi, $u->id);
                if ($final === null) {
                    continue;
                }
                $contrib = $normalize && $gi->grademax > 0 ? ($final / $gi->grademax) * 100.0 : (float)$final;
                $details['gi_' . $gi->id] = round($contrib, 4);
                $total += $contrib;
            }
            foreach ($cms as $cmid => $cm) {
                $tc = repo::get_user_cm_timecompleted($cm, $u->id);
                if ($tc > 0) {
                    $details['cm_' . $cmid] = $pointforcompletion;
                    $total += $pointforcompletion;
                } else {
                    $details['cm_' . $cmid] = 0.0;
                }
            }
            $rows[] = (object) [
                'userid' => $u->id,
                'fullname' => fullname($u),
                'total' => round($total, 4),
                'details' => $details,
            ];
        }
        // Sort descending by total, ascending by fullname for ties.
        usort($rows, function ($a, $b) {
            if ($a->total == $b->total) {
                return strcmp($a->fullname, $b->fullname);
            }
            return ($a->total > $b->total) ? -1 : 1;
        });
        // Assign rank numbers starting at 1.
        $rank = 1;
        foreach ($rows as $r) {
            $r->rank = $rank++;
        }
        return $rows;
    }

    /**
     * Calculate medals using 60/40 weighting and tie-break criteria.
     *
     * @param int    $courseid Course ID
     * @param int    $gam_categoryid Category ID for the gamified phase
     * @param int    $esc_categoryid Category ID for the written phase
     * @param string $serieshortname Shortname of the profile field denoting the series/grade
     * @param string $medalhashortname Shortname of the profile field where medal results are stored
     * @param float  $mentionthreshold Threshold for awarding mention honourable
     * @param array  $awardrules Rules for medal allocation per series
     * @return array Rows with medal allocations
     */
    public static function calculate_medals(int $courseid, int $gam_categoryid, int $esc_categoryid,
                                            string $serieshortname, string $medalhashortname,
                                            float $mentionthreshold, array $awardrules): array {
        $users = repo::get_course_users($courseid);
        // Fetch grade items for categories.
        $gamitem = repo::get_category_grade_item($courseid, $gam_categoryid);
        $escitem = repo::get_category_grade_item($courseid, $esc_categoryid);
        if (!$gamitem || !$escitem) {
            throw new moodle_exception('missingcategoryitems', 'local_onee_medalhas');
        }
        // Collect cmids belonging to gamified category.
        $gamcmids = self::cmids_from_category($courseid, $gam_categoryid);
        $rows = [];
        foreach ($users as $u) {
            $serie = repo::get_profile_field_value($u->id, $serieshortname);
            $gfinal = repo::get_user_final_for_item($gamitem, $u->id);
            $sfinal = repo::get_user_final_for_item($escitem, $u->id);
            $g = ($gfinal !== null && $gamitem->grademax > 0) ? ($gfinal / $gamitem->grademax) * 100.0 : 0.0;
            $e = ($sfinal !== null && $escitem->grademax > 0) ? ($sfinal / $escitem->grademax) * 100.0 : 0.0;
            $media = 0.60 * $g + 0.40 * $e;
            $time = self::user_last_completion_time($courseid, $u->id, $gamcmids);
            $delta = abs($g - $e);
            $rows[] = (object) [
                'userid' => $u->id,
                'fullname' => fullname($u),
                'serie' => $serie,
                'gamificada' => round($g, 4),
                'escrita' => round($e, 4),
                'media' => round($media, 4),
                'tiebreak_time' => $time,
                'tiebreak_delta' => round($delta, 4),
            ];
        }
        // Sort by media desc, then gamificada desc, escrita desc, completion time asc, delta asc.
        usort($rows, function ($a, $b) {
            return
                ($b->media <=> $a->media) ?: // note: spaceship operator desc order (b vs a)
                ($b->gamificada <=> $a->gamificada) ?: 
                ($b->escrita <=> $a->escrita) ?: 
                ($a->tiebreak_time <=> $b->tiebreak_time) ?: 
                ($a->tiebreak_delta <=> $b->tiebreak_delta);
        });
        // Assign global rank.
        $rank = 1;
        foreach ($rows as $r) {
            $r->rank = $rank++;
        }
        // Group by series.
        $groups = [];
        foreach ($rows as $r) {
            $key = $r->serie ?? '_default';
            $groups[$key][] = $r;
        }
        // Apply medal rules per group.
        foreach ($groups as $serieval => &$group) {
            $n = count($group);
            $rule = $awardrules[$serieval] ?? ($awardrules['_default'] ?? ['mode' => 'fixed', 'gold' => 1, 'silver' => 1, 'bronze' => 1]);
            [$gk, $sk, $bk] = self::compute_k($rule, $n);
            foreach ($group as $i => $rec) {
                $pos = $i + 1;
                if ($pos <= $gk) {
                    $rec->medalha = 'ouro';
                } elseif ($pos <= $gk + $sk) {
                    $rec->medalha = 'prata';
                } elseif ($pos <= $gk + $sk + $bk) {
                    $rec->medalha = 'bronze';
                } else {
                    $rec->medalha = ($rec->media >= $mentionthreshold) ? 'menção' : 'nenhuma';
                }
            }
        }
        unset($group);
        // Write medal results back to profile field.
        $systemctx = context_system::instance();
        foreach ($groups as $serieval => $group) {
            foreach ($group as $rec) {
                // Only write if we have permission.
                if (has_capability('local/onee_medalhas:writeprofilefield', $systemctx)) {
                    repo::write_profile_field_value($rec->userid, $medalhashortname, $rec->medalha);
                }
            }
        }
        // Flatten groups into single array.
        $final = [];
        foreach ($groups as $serieval => $group) {
            foreach ($group as $rec) {
                $final[] = $rec;
            }
        }
        return $final;
    }

    /**
     * Calculate medals using manual phase selections and custom weights.
     *
     * In manual mode the phases are defined by explicit selections of grade
     * items and modules stored in local_onee_med_phaseitems. The
     * configuration record also specifies the weight (percentage) of each
     * phase in the final grade. This method computes the per‑user
     * gamified and written percentages, applies the configured weights
     * to derive the final media, then applies tie‑breakers and medal
     * allocation based on the provided award rules. Medal results are
     * written back to the profile field specified by $medalhashortname.
     *
     * @param int      $courseid Course ID
     * @param \stdClass $config Configuration record (must contain id, gam_weight, esc_weight)
     * @param string   $serieshortname Shortname of series profile field
     * @param string   $medalhashortname Shortname of medal profile field
     * @param float    $mentionthreshold Threshold for mention honourable
     * @param array    $awardrules Medal allocation rules per series
     * @return array Rows with medal allocations
     */
    public static function calculate_medals_manual(int $courseid, \stdClass $config,
                                                   string $serieshortname, string $medalhashortname,
                                                   float $mentionthreshold, array $awardrules): array {
        // Fetch users.
        $users = repo::get_course_users($courseid);
        // Get phase items for gamified and written phases.
        $gamitems = repo::get_phase_items($config->id, 'gamificada');
        $escitems = repo::get_phase_items($config->id, 'escrita');
        // Preload grade items for efficiency.
        $gradecache = [];
        $cmids_gam = [];
        foreach ($gamitems as $it) {
            if ($it->gradeitemid) {
                if (!isset($gradecache[$it->gradeitemid])) {
                    $gi = grade_item::fetch(['id' => $it->gradeitemid]);
                    if ($gi) {
                        $gradecache[$it->gradeitemid] = $gi;
                    }
                }
            }
            if ($it->cmid) {
                $cmids_gam[] = $it->cmid;
            }
        }
        $cmids_gam = array_unique($cmids_gam);
        // Preload grade items for escrita.
        foreach ($escitems as $it) {
            if ($it->gradeitemid) {
                if (!isset($gradecache[$it->gradeitemid])) {
                    $gi = grade_item::fetch(['id' => $it->gradeitemid]);
                    if ($gi) {
                        $gradecache[$it->gradeitemid] = $gi;
                    }
                }
            }
        }
        $rows = [];
        // Preload module info once for completion checks.
        $modinfo = get_fast_modinfo($courseid);
        foreach ($users as $u) {
            // Compute gamified percentage.
            $g_weighted = 0.0;
            $g_weights = 0.0;
            foreach ($gamitems as $it) {
                $w = (float)$it->weight;
                if ($it->gradeitemid && isset($gradecache[$it->gradeitemid])) {
                    $gi = $gradecache[$it->gradeitemid];
                    $final = repo::get_user_final_for_item($gi, $u->id);
                    $percent = ($final !== null && $gi->grademax > 0) ? ($final / $gi->grademax) * 100.0 : 0.0;
                    $g_weighted += $percent * $w;
                    $g_weights  += $w;
                } elseif ($it->cmid) {
                    // Non‑graded module: treat completion as 100% if completed.
                    $cm = $modinfo->cms[$it->cmid] ?? null;
                    $tc = $cm ? repo::get_user_cm_timecompleted($cm, $u->id) : 0;
                    $percent = $tc > 0 ? 100.0 : 0.0;
                    $g_weighted += $percent * $w;
                    $g_weights  += $w;
                }
            }
            $gamificada = ($g_weights > 0) ? ($g_weighted / $g_weights) : 0.0;
            // Compute escrita percentage.
            $e_weighted = 0.0;
            $e_weights = 0.0;
            foreach ($escitems as $it) {
                $w = (float)$it->weight;
                if ($it->gradeitemid && isset($gradecache[$it->gradeitemid])) {
                    $gi = $gradecache[$it->gradeitemid];
                    $final = repo::get_user_final_for_item($gi, $u->id);
                    $percent = ($final !== null && $gi->grademax > 0) ? ($final / $gi->grademax) * 100.0 : 0.0;
                    $e_weighted += $percent * $w;
                    $e_weights  += $w;
                } elseif ($it->cmid) {
                    $cm = $modinfo->cms[$it->cmid] ?? null;
                    $tc = $cm ? repo::get_user_cm_timecompleted($cm, $u->id) : 0;
                    $percent = $tc > 0 ? 100.0 : 0.0;
                    $e_weighted += $percent * $w;
                    $e_weights  += $w;
                }
            }
            $escrita = ($e_weights > 0) ? ($e_weighted / $e_weights) : 0.0;
            // Weighted final average.
            $media = ((float)$config->gam_weight * $gamificada + (float)$config->esc_weight * $escrita) / 100.0;
            // Tie‑break completion time: last completion among selected gamified modules.
            $time = self::user_last_completion_time($courseid, $u->id, $cmids_gam);
            $delta = abs($gamificada - $escrita);
            $serie = repo::get_profile_field_value($u->id, $serieshortname);
            $rows[] = (object) [
                'userid' => $u->id,
                'fullname' => fullname($u),
                'serie' => $serie,
                'gamificada' => round($gamificada, 4),
                'escrita' => round($escrita, 4),
                'media' => round($media, 4),
                'tiebreak_time' => $time,
                'tiebreak_delta' => round($delta, 4),
            ];
        }
        // Sort with existing tie‑break logic.
        usort($rows, function ($a, $b) {
            return
                ($b->media <=> $a->media) ?: // desc by media
                ($b->gamificada <=> $a->gamificada) ?: // desc by gamificada
                ($b->escrita <=> $a->escrita) ?: // desc by escrita
                ($a->tiebreak_time <=> $b->tiebreak_time) ?: // asc by time
                ($a->tiebreak_delta <=> $b->tiebreak_delta);
        });
        // Assign global rank.
        $rank = 1;
        foreach ($rows as $r) {
            $r->rank = $rank++;
        }
        // Group by series and apply medal rules.
        $groups = [];
        foreach ($rows as $r) {
            $key = $r->serie ?? '_default';
            $groups[$key][] = $r;
        }
        foreach ($groups as $serieval => &$group) {
            $n = count($group);
            $rule = $awardrules[$serieval] ?? ($awardrules['_default'] ?? ['mode' => 'fixed', 'gold' => 1, 'silver' => 1, 'bronze' => 1]);
            [$gk, $sk, $bk] = self::compute_k($rule, $n);
            foreach ($group as $i => $rec) {
                $pos = $i + 1;
                if ($pos <= $gk) {
                    $rec->medalha = 'ouro';
                } elseif ($pos <= $gk + $sk) {
                    $rec->medalha = 'prata';
                } elseif ($pos <= $gk + $sk + $bk) {
                    $rec->medalha = 'bronze';
                } else {
                    $rec->medalha = ($rec->media >= $mentionthreshold) ? 'menção' : 'nenhuma';
                }
            }
        }
        unset($group);
        // Write results back to profile field.
        $systemctx = context_system::instance();
        foreach ($groups as $serieval => $group) {
            foreach ($group as $rec) {
                if (has_capability('local/onee_medalhas:writeprofilefield', $systemctx)) {
                    repo::write_profile_field_value($rec->userid, $medalhashortname, $rec->medalha);
                }
            }
        }
        // Flatten into single array and return.
        $final = [];
        foreach ($groups as $serieval => $group) {
            foreach ($group as $rec) {
                $final[] = $rec;
            }
        }
        return $final;
    }

    /**
     * Compute medal allocation counts based on rule and group size.
     *
     * @param array $rule Mode: 'percentile' or 'fixed', and gold/silver/bronze values
     * @param int   $n Number of users in the group
     * @return array [gk, sk, bk] counts for gold, silver and bronze
     */
    private static function compute_k(array $rule, int $n): array {
        $mode = $rule['mode'] ?? 'fixed';
        $gold = (float)($rule['gold'] ?? 1);
        $silver = (float)($rule['silver'] ?? 1);
        $bronze = (float)($rule['bronze'] ?? 1);
        if ($mode === 'percentile') {
            $gk = ($gold > 0 && $n > 0) ? max(1, (int)ceil($gold / 100.0 * $n)) : 0;
            $sk = ($silver > 0 && $n > 0) ? max(1, (int)ceil($silver / 100.0 * $n)) : 0;
            $bk = ($bronze > 0 && $n > 0) ? max(1, (int)ceil($bronze / 100.0 * $n)) : 0;
        } else {
            $gk = (int)min($gold, $n);
            $sk = (int)min($silver, max(0, $n - $gk));
            $bk = (int)min($bronze, max(0, $n - $gk - $sk));
        }
        return [$gk, $sk, $bk];
    }

    /**
     * Derive cmids from grade items within a category.
     *
     * @param int $courseid
     * @param int $categoryid
     * @return array
     */
    private static function cmids_from_category(int $courseid, int $categoryid): array {
        global $DB;
        $sql = "SELECT gi.itemmodule, gi.iteminstance
                  FROM {grade_items} gi
                 WHERE gi.courseid = :cid AND gi.categoryid = :cat AND gi.itemtype = 'mod'";
        $mods = $DB->get_records_sql($sql, ['cid' => $courseid, 'cat' => $categoryid]);
        $cmids = [];
        foreach ($mods as $m) {
            // Convert grade item to course module ID.
            $cm = get_coursemodule_from_instance($m->itemmodule, $m->iteminstance, $courseid, false, IGNORE_MISSING);
            if ($cm) {
                $cmids[] = $cm->id;
            }
        }
        return $cmids;
    }

    /**
     * Determine the last completion time among modules (for tiebreak).
     *
     * @param int   $courseid
     * @param int   $userid
     * @param array $cmids
     * @return int Timestamp of last completion; PHP_INT_MAX if none completed
     */
    private static function user_last_completion_time(int $courseid, int $userid, array $cmids): int {
        if (empty($cmids)) {
            return PHP_INT_MAX;
        }
        $modinfo = get_fast_modinfo($courseid);
        $max = 0;
        foreach ($cmids as $cmid) {
            if (!isset($modinfo->cms[$cmid])) {
                continue;
            }
            $tc = repo::get_user_cm_timecompleted($modinfo->cms[$cmid], $userid);
            $max = max($max, (int)$tc);
        }
        return $max > 0 ? $max : PHP_INT_MAX;
    }
}