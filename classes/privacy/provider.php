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

namespace assignfeedback_pdfjs\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\metadata\provider as metadata_provider;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use local_pdfjs\privacy\provider as pdfjs_provider;
use mod_assign\privacy\assign_plugin_request_data;
use mod_assign\privacy\assignfeedback_provider;
use mod_assign\privacy\assignfeedback_user_provider;
use mod_assign\privacy\useridlist;

/**
 * Privacy provider.
 *
 * Annotations are stored by local_pdfjs against the grade they are feedback for, so mod_assign finds the users
 * from its grades, and this exports and deletes the annotations along with each grade.
 *
 * @package    assignfeedback_pdfjs
 * @copyright  2026 onwards University College London {@link https://www.ucl.ac.uk/}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Andrew Hancox <andrewdchancox@googlemail.com>
 */
class provider implements assignfeedback_provider, assignfeedback_user_provider, metadata_provider {
    /**
     * Describe the data stored by this plugin.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->link_subsystem('core_files', 'privacy:metadata:core_files');

        return $collection;
    }

    /**
     * Not needed, as mod_assign finds users from its grades.
     *
     * @param int $userid
     * @param contextlist $contextlist
     */
    public static function get_context_for_userid_within_feedback(int $userid, contextlist $contextlist) {
    }

    /**
     * Not needed, as mod_assign finds users from its grades.
     *
     * @param useridlist $useridlist
     */
    public static function get_student_user_ids(useridlist $useridlist) {
    }

    /**
     * Not needed, as mod_assign finds users from its grades.
     *
     * @param userlist $userlist
     */
    public static function get_userids_from_context(userlist $userlist) {
    }

    /**
     * Export the annotations saved against a grade.
     *
     * @param assign_plugin_request_data $exportdata
     */
    public static function export_feedback_user_data(assign_plugin_request_data $exportdata) {
        pdfjs_provider::export_annotations(
            $exportdata->get_context(),
            $exportdata->get_pluginobject()->id,
            array_merge($exportdata->get_subcontext(), [get_string('privacy:annotationspath', 'assignfeedback_pdfjs')])
        );
    }

    /**
     * Delete all annotations in the assignment.
     *
     * @param assign_plugin_request_data $requestdata
     */
    public static function delete_feedback_for_context(assign_plugin_request_data $requestdata) {
        pdfjs_provider::delete_annotations_in_context($requestdata->get_context());
    }

    /**
     * Delete the annotations saved against a grade.
     *
     * @param assign_plugin_request_data $requestdata
     */
    public static function delete_feedback_for_grade(assign_plugin_request_data $requestdata) {
        pdfjs_provider::delete_annotations($requestdata->get_context(), $requestdata->get_pluginobject()->id);
    }

    /**
     * Delete the annotations saved against several grades.
     *
     * @param assign_plugin_request_data $deletedata
     */
    public static function delete_feedback_for_grades(assign_plugin_request_data $deletedata) {
        pdfjs_provider::delete_annotations_for_items($deletedata->get_context(), $deletedata->get_gradeids());
    }
}
