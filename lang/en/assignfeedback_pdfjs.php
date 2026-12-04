<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Language strings.
 *
 * @package    assignfeedback_pdfjs
 * @copyright  2026 onwards University College London {@link https://www.ucl.ac.uk/}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Andrew Hancox <andrewdchancox@googlemail.com>
 */

defined('MOODLE_INTERNAL') || die();

$string['annotatepdf'] = 'Annotate PDF';
$string['annotatepdf_help'] = 'Annotate the student\'s PDF submission files. Your annotations are only seen by others once you save the grade, and by the student once their feedback is released.';
$string['default'] = 'Enabled by default';
$string['default_help'] = 'If set, PDF annotation feedback will be enabled by default for all new assignments. It cannot be enabled on the same assignment as Annotate PDF (assignfeedback_editpdf).';
$string['editpdfconflict'] = 'PDF.js annotation and Annotate PDF can\'t both be enabled. Turn one of them off.';
$string['enabled'] = 'PDF.js annotation';
$string['enabled_help'] = 'If enabled, markers can annotate students\' PDF submission files in the browser, and students can view the annotations with their feedback.';
$string['pluginname'] = 'PDF.js annotation';
$string['privacy:annotationspath'] = 'PDF annotations';
$string['privacy:metadata:core_files'] = 'Annotated copies of students\' PDF submission files, stored by local_pdfjs against the grade they are feedback for.';
$string['viewannotations'] = 'View annotations';
$string['viewannotatedfiles'] = 'View annotations on {$a}';
