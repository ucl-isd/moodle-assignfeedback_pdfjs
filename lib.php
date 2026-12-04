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
 * Callbacks.
 *
 * @package    assignfeedback_pdfjs
 * @copyright  2026 onwards University College London {@link https://www.ucl.ac.uk/}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Andrew Hancox <andrewdchancox@googlemail.com>
 */

/**
 * Stop this plugin and assignfeedback_editpdf being enabled on the same assignment.
 *
 * Both put their editor in the grader's review panel, which only one plugin can have.
 *
 * @param moodleform_mod $form The activity settings form.
 * @param array $data The submitted data.
 * @return array Errors, keyed by element name.
 */
function assignfeedback_pdfjs_coursemodule_validation($form, $data): array {
    if (($data['modulename'] ?? '') !== 'assign') {
        return [];
    }

    if (!empty($data['assignfeedback_pdfjs_enabled']) && !empty($data['assignfeedback_editpdf_enabled'])) {
        return ['feedbackplugins' => get_string('editpdfconflict', 'assignfeedback_pdfjs')];
    }

    return [];
}
