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
 * Backup of PDF annotations.
 *
 * @package    assignfeedback_pdfjs
 * @copyright  2026 onwards University College London {@link https://www.ucl.ac.uk/}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Andrew Hancox <andrewdchancox@googlemail.com>
 */

/**
 * Backs up the annotations saved against each grade.
 *
 * The annotations are stored by local_pdfjs, so this plugin has no table of its own: it records the grade so the
 * annotations' files can be backed up with it.
 */
class backup_assignfeedback_pdfjs_subplugin extends backup_subplugin {
    /**
     * Returns the subplugin information to attach to the grade element.
     *
     * @return backup_subplugin_element
     */
    protected function define_grade_subplugin_structure() {
        $subplugin = $this->get_subplugin_element();
        $subpluginwrapper = new backup_nested_element($this->get_recommended_name());
        $subpluginelement = new backup_nested_element('feedback_pdfjs', null, ['grade']);

        $subplugin->add_child($subpluginwrapper);
        $subpluginwrapper->add_child($subpluginelement);

        $subpluginelement->set_source_sql('SELECT id AS grade FROM {assign_grades} WHERE id = ?', [backup::VAR_PARENTID]);
        $subpluginelement->annotate_files('local_pdfjs', 'pdfannotations', 'grade');

        return $subplugin;
    }
}
