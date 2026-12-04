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

namespace assignfeedback_pdfjs\backup;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/phpunit/classes/restore_date_testcase.php');
require_once($CFG->dirroot . '/mod/assign/locallib.php');

/**
 * Tests for backing up and restoring annotations.
 *
 * @package    assignfeedback_pdfjs
 * @copyright  2026 onwards University College London {@link https://www.ucl.ac.uk/}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Andrew Hancox <andrewdchancox@googlemail.com>
 * @covers     \backup_assignfeedback_pdfjs_subplugin
 * @covers     \restore_assignfeedback_pdfjs_subplugin
 */
final class restore_test extends \restore_date_testcase {
    public function test_backup_restore_keeps_annotations(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $instance = $this->getDataGenerator()->create_module('assign', [
            'course' => $course->id,
            'assignsubmission_file_enabled' => 1,
            'assignsubmission_file_maxfiles' => 1,
            'assignsubmission_file_maxsizebytes' => 1024 * 1024,
            'assignfeedback_pdfjs_enabled' => 1,
        ]);
        $cm = get_coursemodule_from_instance('assign', $instance->id);
        $context = \context_module::instance($cm->id);
        $assign = new \assign($context, $cm, $course);

        $submission = $assign->get_user_submission($student->id, true);
        $DB->insert_record('assignsubmission_file', [
            'assignment' => $instance->id,
            'submission' => $submission->id,
            'numfiles' => 1,
        ]);
        $grade = $assign->get_user_grade($student->id, true);

        $fs = get_file_storage();
        $submissionfile = $fs->create_file_from_string([
            'contextid' => $context->id,
            'component' => 'assignsubmission_file',
            'filearea' => 'submission_files',
            'itemid' => $submission->id,
            'filepath' => '/',
            'filename' => 'essay.pdf',
            'userid' => $student->id,
        ], 'submission');
        $annotation = [
            'contextid' => $context->id,
            'component' => 'local_pdfjs',
            'filearea' => 'pdfannotations',
            'itemid' => $grade->id,
            'filepath' => '/',
        ];
        $fs->create_file_from_string($annotation + ['filename' => 'essay.pdf', 'source' => $submissionfile->get_id()], 'annotated');
        // Annotations of a file that is no longer there are not restored.
        $fs->create_file_from_string($annotation + ['filename' => 'gone.pdf', 'source' => -1], 'orphan');

        $newcourseid = $this->backup_and_restore($course);

        $newinstance = $DB->get_record('assign', ['course' => $newcourseid], '*', MUST_EXIST);
        $newcontext = \context_module::instance(get_coursemodule_from_instance('assign', $newinstance->id)->id);
        $newgrade = $DB->get_record('assign_grades', ['assignment' => $newinstance->id], '*', MUST_EXIST);

        $annotations = $fs->get_area_files($newcontext->id, 'local_pdfjs', 'pdfannotations', false, 'id', false);
        $this->assertCount(1, $annotations);
        $newannotation = reset($annotations);
        $this->assertEquals($newgrade->id, $newannotation->get_itemid());
        $this->assertEquals('annotated', $newannotation->get_content());

        $newsubmissionfile = $fs->get_file_by_id($newannotation->get_source());
        $this->assertEquals($newcontext->id, $newsubmissionfile->get_contextid());
        $this->assertEquals('submission_files', $newsubmissionfile->get_filearea());
        $this->assertEquals('submission', $newsubmissionfile->get_content());
    }
}
