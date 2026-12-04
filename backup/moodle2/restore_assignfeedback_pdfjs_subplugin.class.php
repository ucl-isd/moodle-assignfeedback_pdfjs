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
 * Restore of PDF annotations.
 *
 * @package    assignfeedback_pdfjs
 * @copyright  2026 onwards University College London {@link https://www.ucl.ac.uk/}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Andrew Hancox <andrewdchancox@googlemail.com>
 */

use local_pdfjs\local\lib;

/**
 * Restores the annotations saved against each grade.
 */
class restore_assignfeedback_pdfjs_subplugin extends restore_subplugin {
    /**
     * Returns the paths to be handled by the subplugin at grade level.
     *
     * @return array
     */
    protected function define_grade_subplugin_structure() {
        return [new restore_path_element($this->get_namefor('grade'), $this->get_pathfor('/feedback_pdfjs'))];
    }

    /**
     * Restore the annotations saved against a grade, and point them at the restored submission files.
     *
     * Submissions are restored before grades, so the submission files they annotate have been restored already.
     *
     * @param array $data
     */
    public function process_assignfeedback_pdfjs_grade($data) {
        $oldgradeid = (int)$data['grade'];
        $newgradeid = $this->get_mappingid('grade', $oldgradeid);
        if (!$newgradeid) {
            return;
        }

        $this->add_related_files('local_pdfjs', 'pdfannotations', 'grade', null, $oldgradeid);

        lib::remap_sources_after_restore(
            $this->task->get_restoreid(),
            $this->task->get_old_contextid(),
            $this->task->get_contextid(),
            'assignsubmission_file',
            'submission_files',
            fn(int $oldsubmissionid) => $this->get_mappingid('submission', $oldsubmissionid),
            $newgradeid
        );
    }
}
