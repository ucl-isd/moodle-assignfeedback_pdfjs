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

namespace assignfeedback_pdfjs;

use assign_feedback_pdfjs;
use local_pdfjs\local\lib;
use mod_assign_test_generator;
use stdClass;
use stored_file;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/assign/tests/generator.php');
require_once($CFG->dirroot . '/mod/assign/feedback/pdfjs/locallib.php');
require_once($CFG->libdir . '/formslib.php');

/**
 * Tests for the feedback plugin.
 *
 * @package    assignfeedback_pdfjs
 * @copyright  2026 onwards University College London {@link https://www.ucl.ac.uk/}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Andrew Hancox <andrewdchancox@googlemail.com>
 * @covers     \assign_feedback_pdfjs
 */
final class feedback_test extends \advanced_testcase {
    use mod_assign_test_generator;

    /** @var stdClass The course. */
    private stdClass $course;

    /** @var stdClass A teacher in the course. */
    private stdClass $teacher;

    /** @var stdClass A student in the course. */
    private stdClass $student;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();

        $this->course = $this->getDataGenerator()->create_course();
        $this->teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
    }

    public function test_form_needs_a_pdf_submission(): void {
        $assign = $this->create_pdfjs_assign();
        $this->setUser($this->teacher);
        $grade = $assign->get_user_grade($this->student->id, true);

        $mform = $this->create_form();
        $this->assertFalse($this->plugin($assign)->get_form_elements_for_user($grade, $mform, new stdClass(), $this->student->id));

        $this->create_submission_file($assign, $this->student, 'notes.txt');
        $this->assertFalse($this->plugin($assign)->get_form_elements_for_user($grade, $mform, new stdClass(), $this->student->id));

        $this->create_submission_file($assign, $this->student, 'essay.pdf');
        $this->assertTrue($this->plugin($assign)->get_form_elements_for_user($grade, $mform, new stdClass(), $this->student->id));
        $this->assertNotEmpty($mform->getElementValue(assign_feedback_pdfjs::DRAFT_ELEMENT));
        $this->assertTrue($mform->elementExists('assignfeedback_pdfjs'));
    }

    public function test_form_prepares_draft_from_saved_annotations(): void {
        $assign = $this->create_pdfjs_assign();
        $file = $this->create_submission_file($assign, $this->student, 'essay.pdf');
        $this->setUser($this->teacher);
        $grade = $this->grade_with_annotations($assign, $this->student, $file, 'first');

        $mform = $this->create_form();
        $this->plugin($assign)->get_form_elements_for_user($grade, $mform, new stdClass(), $this->student->id);
        $draftitemid = (int)$mform->getElementValue(assign_feedback_pdfjs::DRAFT_ELEMENT);

        $draft = lib::fetch_draft_annotations($draftitemid);
        $this->assertEquals('first', $draft[$file->get_id()]->get_content());
    }

    public function test_saving_grade_saves_annotations(): void {
        $assign = $this->create_pdfjs_assign();
        $file = $this->create_submission_file($assign, $this->student, 'essay.pdf');
        $this->setUser($this->teacher);
        $plugin = $this->plugin($assign);

        $grade = $assign->get_user_grade($this->student->id, true);
        $this->assertTrue($plugin->is_empty($grade));

        $grade = $this->grade_with_annotations($assign, $this->student, $file, 'first');

        $this->assertFalse($plugin->is_empty($grade));
        $annotations = lib::fetch_annotations($assign->get_context(), $grade->id);
        $this->assertCount(1, $annotations);
        $this->assertEquals($file->get_id(), reset($annotations)->get_source());
        $this->assertEquals('first', reset($annotations)->get_content());
    }

    public function test_is_feedback_modified(): void {
        $assign = $this->create_pdfjs_assign();
        $file = $this->create_submission_file($assign, $this->student, 'essay.pdf');
        $this->setUser($this->teacher);
        $plugin = $this->plugin($assign);
        $grade = $this->grade_with_annotations($assign, $this->student, $file, 'first');

        $draftitemid = lib::prepare_draft(0, $assign->get_context(), $grade->id);
        $data = (object)[assign_feedback_pdfjs::DRAFT_ELEMENT => $draftitemid];
        $this->assertFalse($plugin->is_feedback_modified($grade, $data));
        $this->assertFalse($plugin->is_feedback_modified($grade, new stdClass()));

        lib::save_annotations($file, $draftitemid, $this->create_upload('second'), 6);
        $this->assertTrue($plugin->is_feedback_modified($grade, $data));
    }

    public function test_team_members_each_get_annotations(): void {
        $otherstudent = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $group = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        $this->getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $this->student->id]);
        $this->getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $otherstudent->id]);

        $assign = $this->create_pdfjs_assign(['teamsubmission' => 1]);
        $file = $this->create_submission_file($assign, $this->student, 'essay.pdf');
        $this->setUser($this->teacher);

        // Both members are shown the group's submission.
        $plugin = $this->plugin($assign);
        $this->assertEquals([$file->get_id()], array_values(array_map(
            fn(stored_file $file) => $file->get_id(),
            $plugin->get_pdf_submission_files($otherstudent->id, -1)
        )));

        // Grading the group applies the same form data to each member, as assign::apply_grade_to_group() does.
        $draftitemid = lib::prepare_draft(0, $assign->get_context());
        lib::save_annotations($file, $draftitemid, $this->create_upload('team'), 4);
        foreach ([$this->student, $otherstudent] as $member) {
            $assign->testable_apply_grade_to_user(
                (object)['grade' => 50, assign_feedback_pdfjs::DRAFT_ELEMENT => $draftitemid],
                $member->id,
                0
            );
        }

        foreach ([$this->student, $otherstudent] as $member) {
            $grade = $assign->get_user_grade($member->id, false);
            $annotations = lib::fetch_annotations($assign->get_context(), $grade->id);
            $this->assertCount(1, $annotations);
            $this->assertEquals('team', reset($annotations)->get_content());
        }
    }

    public function test_view_names_annotated_files(): void {
        $assign = $this->create_pdfjs_assign();
        $file = $this->create_submission_file($assign, $this->student, 'essay.pdf');
        $this->create_submission_file($assign, $this->student, 'appendix.pdf');
        $this->setUser($this->teacher);
        $grade = $this->grade_with_annotations($assign, $this->student, $file, 'first');

        $showviewlink = true;
        $summary = $this->plugin($assign)->view_summary($grade, $showviewlink);

        $this->assertFalse($showviewlink);
        $this->assertStringContainsString('essay.pdf', $summary);
        $this->assertStringNotContainsString('appendix.pdf', $summary);
        $this->assertStringContainsString('pluginaction=viewannotations', $summary);
    }

    public function test_students_only_see_released_annotations(): void {
        $assign = $this->create_pdfjs_assign(['markingworkflow' => 1]);
        $file = $this->create_submission_file($assign, $this->student, 'essay.pdf');
        $this->setUser($this->teacher);
        $grade = $this->grade_with_annotations($assign, $this->student, $file, 'first');

        // Markers can see them straight away.
        $this->assertStringContainsString('pdfjsiframe_', $this->plugin($assign)->render_annotations($grade->id));

        $this->setUser($this->student);
        try {
            $this->plugin($assign)->render_annotations($grade->id);
            $this->fail('Students should not see annotations before they are released.');
        } catch (\required_capability_exception $e) {
            $this->assertInstanceOf(\required_capability_exception::class, $e);
        }

        $this->setUser($this->teacher);
        $assign->testable_apply_grade_to_user(
            (object)['grade' => 50, 'workflowstate' => ASSIGN_MARKING_WORKFLOW_STATE_RELEASED],
            $this->student->id,
            0
        );
        $this->setUser($this->student);
        $this->assertStringContainsString('pdfjsiframe_', $this->plugin($assign)->render_annotations($grade->id));

        // Other students never can.
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
        $this->expectException(\required_capability_exception::class);
        $this->plugin($assign)->render_annotations($grade->id);
    }

    public function test_delete_instance_deletes_annotations(): void {
        $assign = $this->create_pdfjs_assign();
        $file = $this->create_submission_file($assign, $this->student, 'essay.pdf');
        $this->setUser($this->teacher);
        $grade = $this->grade_with_annotations($assign, $this->student, $file, 'first');

        $this->plugin($assign)->delete_instance();

        $this->assertEmpty(lib::fetch_annotations($assign->get_context(), $grade->id));
    }

    public function test_cannot_enable_with_editpdf(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/assign/feedback/pdfjs/lib.php');

        $data = ['modulename' => 'assign', 'assignfeedback_pdfjs_enabled' => 1, 'assignfeedback_editpdf_enabled' => 1];
        $this->assertArrayHasKey('feedbackplugins', assignfeedback_pdfjs_coursemodule_validation(null, $data));

        $data['assignfeedback_editpdf_enabled'] = 0;
        $this->assertEmpty(assignfeedback_pdfjs_coursemodule_validation(null, $data));

        $data = ['modulename' => 'quiz', 'assignfeedback_pdfjs_enabled' => 1, 'assignfeedback_editpdf_enabled' => 1];
        $this->assertEmpty(assignfeedback_pdfjs_coursemodule_validation(null, $data));
    }

    /**
     * An assignment with file submissions and this plugin enabled.
     *
     * @param array $params
     * @return \mod_assign_testable_assign
     */
    private function create_pdfjs_assign(array $params = []): \mod_assign_testable_assign {
        return $this->create_instance($this->course, $params + [
            'assignsubmission_file_enabled' => 1,
            'assignsubmission_file_maxfiles' => 5,
            'assignsubmission_file_maxsizebytes' => 1024 * 1024,
            'assignfeedback_pdfjs_enabled' => 1,
            'assignfeedback_editpdf_enabled' => 0,
        ]);
    }

    /**
     * The plugin for an assignment.
     *
     * @param \assign $assign
     * @return assign_feedback_pdfjs
     */
    private function plugin(\assign $assign): assign_feedback_pdfjs {
        return $assign->get_feedback_plugin_by_type('pdfjs');
    }

    /**
     * Add a file to a student's submission, or their group's.
     *
     * @param \assign $assign
     * @param stdClass $student
     * @param string $filename
     * @return stored_file
     */
    private function create_submission_file(\assign $assign, stdClass $student, string $filename): stored_file {
        if ($assign->get_instance()->teamsubmission) {
            $submission = $assign->get_group_submission($student->id, 0, true);
        } else {
            $submission = $assign->get_user_submission($student->id, true);
        }

        return get_file_storage()->create_file_from_string([
            'contextid' => $assign->get_context()->id,
            'component' => 'assignsubmission_file',
            'filearea' => 'submission_files',
            'itemid' => $submission->id,
            'filepath' => '/',
            'filename' => $filename,
            'userid' => $student->id,
        ], 'original');
    }

    /**
     * Annotate a file in a new draft and save it with a grade, as the grading form does.
     *
     * @param \mod_assign_testable_assign $assign
     * @param stdClass $student
     * @param stored_file $file
     * @param string $content
     * @return stdClass The grade.
     */
    private function grade_with_annotations(
        \mod_assign_testable_assign $assign,
        stdClass $student,
        stored_file $file,
        string $content
    ): stdClass {
        $draftitemid = lib::prepare_draft(0, $assign->get_context());
        lib::save_annotations($file, $draftitemid, $this->create_upload($content), strlen($content));
        $assign->testable_apply_grade_to_user(
            (object)['grade' => 50, assign_feedback_pdfjs::DRAFT_ELEMENT => $draftitemid],
            $student->id,
            0
        );

        return $assign->get_user_grade($student->id, false);
    }

    /**
     * An uploaded annotated PDF.
     *
     * @param string $content
     * @return string Its path.
     */
    private function create_upload(string $content): string {
        $pathname = make_request_directory() . '/annotated.pdf';
        file_put_contents($pathname, $content);

        return $pathname;
    }

    /**
     * An empty form to add the plugin's elements to.
     *
     * @return \MoodleQuickForm
     */
    private function create_form(): \MoodleQuickForm {
        return new \MoodleQuickForm('grade', 'post', '');
    }
}
