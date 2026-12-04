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
 * PDF.js annotation feedback.
 *
 * @package    assignfeedback_pdfjs
 * @copyright  2026 onwards University College London {@link https://www.ucl.ac.uk/}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Andrew Hancox <andrewdchancox@googlemail.com>
 */

use local_pdfjs\local\lib;
use local_pdfjs\output\pdf;
use mod_assign\output\assign_header;

/**
 * Lets markers annotate students' PDF submission files with pdf.js, as feedback.
 *
 * Markers annotate in their own draft area, which is saved against the grade when the grade is saved, so nobody
 * else sees their annotations until then. Students see them once their feedback is released.
 */
class assign_feedback_pdfjs extends assign_feedback_plugin {
    /** @var string Form element holding the marker's draft area for annotations. */
    const DRAFT_ELEMENT = 'assignfeedback_pdfjs_draftitemid';

    /** @var string Component of the files that can be annotated. */
    const SUBMISSION_COMPONENT = 'assignsubmission_file';

    /** @var string File area of the files that can be annotated. */
    const SUBMISSION_FILEAREA = 'submission_files';

    /**
     * Get the name of the feedback plugin.
     *
     * @return string
     */
    public function get_name() {
        return get_string('pluginname', 'assignfeedback_pdfjs');
    }

    /**
     * Add the annotator for the student's PDF submission files to the grading form.
     *
     * @param stdClass|null $grade
     * @param MoodleQuickForm $mform
     * @param stdClass $data
     * @param int $userid
     * @return bool Whether elements were added.
     */
    public function get_form_elements_for_user($grade, MoodleQuickForm $mform, stdClass $data, $userid) {
        global $OUTPUT, $PAGE;

        $files = $this->get_pdf_submission_files($userid, $grade->attemptnumber ?? -1);
        if (!$files) {
            return false;
        }

        // Keep the marker's draft area if the form is being shown again, e.g. after a validation error.
        $mform->addElement('hidden', self::DRAFT_ELEMENT);
        $mform->setType(self::DRAFT_ELEMENT, PARAM_INT);
        $draftitemid = lib::prepare_draft(
            (int)$mform->getElementValue(self::DRAFT_ELEMENT) ?: file_get_submitted_draft_itemid(self::DRAFT_ELEMENT),
            $this->assignment->get_context(),
            $grade->id ?? null
        );
        $mform->setDefault(self::DRAFT_ELEMENT, $draftitemid);

        $viewer = pdf::for_annotating(
            $files,
            $this->assignment->get_context(),
            self::SUBMISSION_COMPONENT,
            $draftitemid
        )->fill_container();

        $html = html_writer::div(
            $OUTPUT->render($viewer),
            'assignfeedback_pdfjs',
            ['data-region' => 'assignfeedback_pdfjs', 'data-pdfitemid' => $draftitemid]
        );
        $mform->addElement('static', 'assignfeedback_pdfjs', get_string('annotatepdf', 'assignfeedback_pdfjs'), $html);
        $mform->addHelpButton('assignfeedback_pdfjs', 'annotatepdf', 'assignfeedback_pdfjs');

        $PAGE->requires->js_call_amd('assignfeedback_pdfjs/grader', 'init', [$draftitemid, self::DRAFT_ELEMENT]);

        return true;
    }

    /**
     * Whether the marker's draft annotations differ from those saved against the grade.
     *
     * @param stdClass $grade
     * @param stdClass $data
     * @return bool
     */
    public function is_feedback_modified(stdClass $grade, stdClass $data) {
        if (empty($data->{self::DRAFT_ELEMENT})) {
            return false;
        }

        return lib::draft_differs($data->{self::DRAFT_ELEMENT}, $this->assignment->get_context(), $grade->id);
    }

    /**
     * Save the marker's draft annotations against the grade.
     *
     * For team submissions this is called for each member's grade, which each get a copy.
     *
     * @param stdClass $grade
     * @param stdClass $data
     * @return bool
     */
    public function save(stdClass $grade, stdClass $data) {
        if (!empty($data->{self::DRAFT_ELEMENT})) {
            lib::save_draft($data->{self::DRAFT_ELEMENT}, $this->assignment->get_context(), $grade->id);
        }

        return true;
    }

    /**
     * Whether no annotations are saved against the grade.
     *
     * @param stdClass $grade
     * @return bool
     */
    public function is_empty(stdClass $grade) {
        return empty(lib::fetch_annotations($this->assignment->get_context(), $grade->id));
    }

    /**
     * Link to the annotations in the feedback summary.
     *
     * Only called when the feedback is visible to the user.
     *
     * @param stdClass $grade
     * @param bool $showviewlink Set to false, as the summary has the link.
     * @return string
     */
    public function view_summary(stdClass $grade, &$showviewlink) {
        $showviewlink = false;

        return $this->view($grade);
    }

    /**
     * Link to the annotations, naming the files that were annotated.
     *
     * @param stdClass $grade
     * @return string
     */
    public function view(stdClass $grade) {
        $filenames = $this->get_annotated_filenames($grade);
        if (!$filenames) {
            return '';
        }

        return html_writer::link(
            $this->get_view_url($grade),
            get_string('viewannotatedfiles', 'assignfeedback_pdfjs', implode(', ', $filenames))
        );
    }

    /**
     * Show the annotations saved against a grade, read only.
     *
     * @param string $action
     * @return string
     */
    public function view_page($action) {
        if ($action !== 'viewannotations') {
            throw new moodle_exception('invalidaction', 'error');
        }

        // Check access before the page starts, so errors are shown on their own.
        $viewer = $this->render_annotations(required_param('gradeid', PARAM_INT));

        $renderer = $this->assignment->get_renderer();
        $o = $renderer->render(new assign_header(
            $this->assignment->get_instance(),
            $this->assignment->get_context(),
            false,
            $this->assignment->get_course_module()->id,
            get_string('viewannotations', 'assignfeedback_pdfjs')
        ));
        $o .= $viewer;
        $o .= $renderer->render_footer();

        return $o;
    }

    /**
     * Read only viewers of the annotations saved against a grade in this assignment, if the user may see them.
     *
     * @param int $gradeid
     * @return string
     * @throws required_capability_exception If the user may not see them.
     */
    public function render_annotations(int $gradeid): string {
        global $DB, $OUTPUT;

        $grade = $DB->get_record(
            'assign_grades',
            ['id' => $gradeid, 'assignment' => $this->assignment->get_instance()->id],
            '*',
            MUST_EXIST
        );
        if (!$this->can_view_annotations($grade)) {
            throw new required_capability_exception($this->assignment->get_context(), 'mod/assign:view', 'nopermissions', '');
        }

        return $OUTPUT->render(pdf::for_viewing(
            $this->get_pdf_submission_files($grade->userid, $grade->attemptnumber),
            $this->assignment->get_context(),
            self::SUBMISSION_COMPONENT,
            $grade->id
        ));
    }

    /**
     * Delete all annotations in the assignment, e.g. when its course is reset.
     *
     * @return bool
     */
    public function delete_instance() {
        \local_pdfjs\privacy\provider::delete_annotations_in_context($this->assignment->get_context());

        return true;
    }

    /**
     * This plugin shows its annotator in the grader's review panel.
     *
     * @return bool
     */
    public function supports_review_panel() {
        return true;
    }

    /**
     * Return the plugin configs for external functions.
     *
     * @return array
     */
    public function get_config_for_external() {
        return (array)$this->get_config();
    }

    /**
     * The PDF files submitted for an attempt, or for the user's group's attempt in a team assignment.
     *
     * @param int $userid
     * @param int $attemptnumber The attempt, or -1 for the latest.
     * @return stored_file[]
     */
    public function get_pdf_submission_files(int $userid, int $attemptnumber): array {
        if ($this->assignment->get_instance()->teamsubmission) {
            $submission = $this->assignment->get_group_submission($userid, 0, false, $attemptnumber);
        } else {
            $submission = $this->assignment->get_user_submission($userid, false, $attemptnumber);
        }

        if (!$submission) {
            return [];
        }

        $files = get_file_storage()->get_area_files(
            $this->assignment->get_context()->id,
            self::SUBMISSION_COMPONENT,
            self::SUBMISSION_FILEAREA,
            $submission->id,
            'filename',
            false
        );

        return array_filter($files, fn(stored_file $file) => $file->get_mimetype() === 'application/pdf');
    }

    /**
     * Names of the submission files that have annotations saved against a grade.
     *
     * @param stdClass $grade
     * @return string[]
     */
    private function get_annotated_filenames(stdClass $grade): array {
        $annotated = [];
        foreach (lib::fetch_annotations($this->assignment->get_context(), $grade->id) as $annotation) {
            $annotated[$annotation->get_source()] = true;
        }

        $filenames = [];
        foreach ($this->get_pdf_submission_files($grade->userid, $grade->attemptnumber) as $file) {
            if (isset($annotated[$file->get_id()])) {
                $filenames[] = $file->get_filename();
            }
        }

        return $filenames;
    }

    /**
     * The page showing the annotations saved against a grade.
     *
     * @param stdClass $grade
     * @return moodle_url
     */
    private function get_view_url(stdClass $grade): moodle_url {
        return new moodle_url('/mod/assign/view.php', [
            'id' => $this->assignment->get_course_module()->id,
            'action' => 'viewpluginpage',
            'pluginsubtype' => 'assignfeedback',
            'plugin' => 'pdfjs',
            'pluginaction' => 'viewannotations',
            'gradeid' => $grade->id,
        ]);
    }

    /**
     * Whether the current user may see the annotations saved against a grade.
     *
     * Markers who can see the student's submission always can. Students can see their own once their feedback is
     * released, which matches when the assignment shows them the rest of their feedback.
     *
     * @param stdClass $grade
     * @return bool
     */
    private function can_view_annotations(stdClass $grade): bool {
        global $CFG, $USER;

        if ($this->assignment->can_grade() && $this->assignment->can_view_submission($grade->userid)) {
            return true;
        }

        if ($grade->userid != $USER->id || !has_capability('mod/assign:view', $this->assignment->get_context())) {
            return false;
        }

        $instance = $this->assignment->get_instance();
        if (
            $instance->markingworkflow
            && $this->assignment->get_grading_status($grade->userid) != ASSIGN_MARKING_WORKFLOW_STATE_RELEASED
        ) {
            return false;
        }

        if ($instance->grade != GRADE_TYPE_NONE) {
            require_once($CFG->libdir . '/gradelib.php');
            $gradinginfo = grade_get_grades($this->assignment->get_course()->id, 'mod', 'assign', $instance->id, $grade->userid);
            $gradebookgrade = $gradinginfo->items[0]->grades[$grade->userid] ?? null;
            if ($gradebookgrade && $gradebookgrade->hidden) {
                return false;
            }
        }

        return true;
    }
}
