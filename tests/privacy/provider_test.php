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

use core_privacy\local\request\writer;
use mod_assign\privacy\assign_plugin_request_data;

/**
 * Tests for the privacy provider.
 *
 * @package    assignfeedback_pdfjs
 * @copyright  2026 onwards University College London {@link https://www.ucl.ac.uk/}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Andrew Hancox <andrewdchancox@googlemail.com>
 * @covers     \assignfeedback_pdfjs\privacy\provider
 */
final class provider_test extends \mod_assign\tests\provider_testcase {
    public function test_get_metadata(): void {
        $collection = provider::get_metadata(new \core_privacy\local\metadata\collection('assignfeedback_pdfjs'));

        $this->assertNotEmpty($collection->get_collection());
    }

    public function test_export_feedback_user_data(): void {
        $this->resetAfterTest();
        [$assign, $grades] = $this->create_annotated_grades(1);
        $context = $assign->get_context();
        $grade = reset($grades);

        provider::export_feedback_user_data(new assign_plugin_request_data($context, $assign, $grade, []));

        $files = writer::with_context($context)->get_files([get_string('privacy:annotationspath', 'assignfeedback_pdfjs')]);
        $this->assertEquals(['essay.pdf'], array_keys($files));
    }

    public function test_delete_feedback_for_grade(): void {
        $this->resetAfterTest();
        [$assign, $grades] = $this->create_annotated_grades(2);
        [$first, $second] = array_values($grades);

        provider::delete_feedback_for_grade(new assign_plugin_request_data($assign->get_context(), $assign, $first, []));

        $this->assertEquals([$second->id], $this->annotated_gradeids($assign));
    }

    public function test_delete_feedback_for_grades(): void {
        $this->resetAfterTest();
        [$assign, $grades] = $this->create_annotated_grades(3);
        [$first, $second, $third] = array_values($grades);

        $deletedata = new assign_plugin_request_data($assign->get_context(), $assign);
        $deletedata->set_userids([$first->userid, $second->userid]);
        $deletedata->populate_submissions_and_grades();
        provider::delete_feedback_for_grades($deletedata);

        $this->assertEquals([$third->id], $this->annotated_gradeids($assign));
    }

    public function test_delete_feedback_for_context(): void {
        $this->resetAfterTest();
        [$assign] = $this->create_annotated_grades(2);

        provider::delete_feedback_for_context(new assign_plugin_request_data($assign->get_context(), $assign));

        $this->assertEmpty($this->annotated_gradeids($assign));
    }

    /**
     * An assignment with a grade for each of some students, each with an annotated PDF.
     *
     * @param int $count How many students.
     * @return array The assignment and the grades.
     */
    private function create_annotated_grades(int $count): array {
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $assign = $this->create_instance(['course' => $course, 'assignfeedback_pdfjs_enabled' => 1]);
        $fs = get_file_storage();

        $grades = [];
        for ($i = 0; $i < $count; $i++) {
            $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
            $this->setUser($teacher);
            $grade = $assign->get_user_grade($student->id, true);
            $fs->create_file_from_string([
                'contextid' => $assign->get_context()->id,
                'component' => 'local_pdfjs',
                'filearea' => 'pdfannotations',
                'itemid' => $grade->id,
                'filepath' => '/',
                'filename' => 'essay.pdf',
            ], 'annotated');
            $grades[$grade->id] = $grade;
        }

        return [$assign, $grades];
    }

    /**
     * The grades that still have annotations.
     *
     * @param \assign $assign
     * @return int[]
     */
    private function annotated_gradeids(\assign $assign): array {
        $files = get_file_storage()->get_area_files(
            $assign->get_context()->id,
            'local_pdfjs',
            'pdfannotations',
            false,
            'itemid',
            false
        );

        return array_values(array_unique(array_map(fn($file) => (int)$file->get_itemid(), $files)));
    }
}
