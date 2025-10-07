<?php
/**
 * English strings for the ONEE medal plugin.
 *
 * @package   local_onee_medalhas
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'ONEE - Medals and Honorable Mention';
$string['navtitle'] = 'Medals & Ranking (ONEE)';

// Forms.
$string['form_gradeitems'] = 'Graded items (gradebook)';
$string['form_cmids'] = 'Ungraded activities (with completion)';
$string['form_normalize'] = 'Normalise grades to 100%';
$string['form_pointforcompletion'] = 'Points for completing ungraded activity';
$string['btn_calculate'] = 'Calculate now';
$string['serieshortname'] = 'Profile field shortname: Series/Year';
$string['serieshortname_desc'] = 'Shortname of the custom profile field that holds the student\'s series or year, e.g. "serieano"';
$string['medalhashortname'] = 'Profile field shortname: Medal';
$string['medalhashortname_desc'] = 'Shortname of the custom profile field where medal results will be stored, e.g. "medalha"';
$string['normalizenotesdefault'] = 'Normalise grades by default';

// Tab labels.
$string['tabactivities'] = 'Activity ranking';
$string['tabmedals'] = 'Medals 60/40';

// Activity ranking page strings.
$string['activityrankingdesc'] = 'Select graded items and activities to calculate a custom ranking. You can normalise grades and assign a point value to completions.';
$string['activityranking'] = 'Activity ranking results';
$string['rank'] = 'Rank';
$string['user'] = 'User';
$string['totalpoints'] = 'Total points';

// Medal page strings.
$string['medalstub'] = 'The medal calculation interface is not fully implemented in this preview. Please use the scheduled task or CLI to calculate medals.';

// Phase config form.
$string['form_gamificada'] = 'Gamified category';
$string['form_escrita'] = 'Written category';
$string['form_mentionthreshold'] = 'Mention threshold (percentage)';
$string['form_scheduleenabled'] = 'Enable daily calculation';

// Additional fields for manual calculation mode.
$string['form_calcmode'] = 'Calculation mode';
$string['form_mode_category'] = 'By grade category';
$string['form_mode_manual'] = 'Manual (select activities)';
$string['form_gam_gradeitems'] = 'Gamified phase – graded items';
$string['form_gam_cmids'] = 'Gamified phase – ungraded activities';
$string['form_esc_gradeitems'] = 'Written phase – graded items';
$string['form_esc_cmids'] = 'Written phase – ungraded activities';
$string['form_gam_weight'] = 'Gamified phase weight (%)';
$string['form_esc_weight'] = 'Written phase weight (%)';

// Feedback and titles.
$string['configsaved'] = 'Configuration saved successfully.';
$string['phaseconfigtitle'] = 'Phase configuration';
$string['medalresults'] = 'Medal results';
$string['serie'] = 'Series/Year';
$string['gamificada'] = 'Gamified';
$string['escrita'] = 'Written';
$string['media'] = 'Average';
$string['medal'] = 'Medal';

// Award config form.
$string['form_awardmode'] = 'Award mode';
$string['form_mode_fixed'] = 'Fixed count';
$string['form_mode_percentile'] = 'Percentile';
$string['form_gold'] = 'Gold count/percent';
$string['form_silver'] = 'Silver count/percent';
$string['form_bronze'] = 'Bronze count/percent';

// Task names.
$string['task_recalculate'] = 'Recalculate medals (ONEE)';

// Privacy metadata.
$string['privacy:metadata:local_onee_med_results'] = 'Stores the most recent medal calculation results per course-user.';
$string['privacy:metadata:courseid'] = 'The course associated with the ranking.';
$string['privacy:metadata:userid'] = 'The user the record belongs to.';
$string['privacy:metadata:serievalue'] = 'The series/year value taken from the user\'s profile field.';
$string['privacy:metadata:gamificada'] = 'Normalised percentage for the gamified category.';
$string['privacy:metadata:escrita'] = 'Normalised percentage for the written category.';
$string['privacy:metadata:media'] = 'Weighted average (60/40) of the gamified and written scores.';
$string['privacy:metadata:rank'] = 'The user\'s rank in the overall classification.';
$string['privacy:metadata:medalha'] = 'Which medal (if any) the user received.';
$string['privacy:metadata:calculatedat'] = 'Timestamp when the calculation was performed.';