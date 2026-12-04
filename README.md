# PDF.js annotation feedback for Moodle assignments

An assignment feedback plugin. Markers annotate students' PDF submission files in the browser with [pdf.js](https://mozilla.github.io/pdf.js/), and students see the annotations with the rest of their feedback once it is released.

It needs [local_pdfjs](https://github.com/ucl-isd/moodle-local_pdfjs), which provides the viewer and stores the annotations. mod_coursework uses local_pdfjs in the same way.

## How it works

- **Annotating.** In the grader, the student's PDF files open in the review panel, with a tab for each file. Each marker's annotations are kept in their own draft area. Nobody else sees them until the marker saves the grade, which saves the annotations against that grade.
- **Saving.** Saving the grade also saves any changed annotations, whether the save comes from a Save button or from the grader's prompt about unsaved changes.
- **Attempts.** Each attempt has its own grade, so its own annotations.
- **Team submissions.** Every member of the team gets a copy of the annotations.
- **Students.** Once their feedback is released (and the grade isn't hidden in the gradebook), students see a link in their feedback to a read-only viewer of the annotated files. pdf.js's own download button saves the annotated PDF.
- **Other files.** Only PDF submission files can be annotated. Other files are shown as usual.

PDF.js annotation and Annotate PDF (assignfeedback_editpdf) can't both be enabled on one assignment, because each puts its editor in the grader's review panel.

## Requirements

- Moodle 4.5 or later.
- local_pdfjs 2026120400 or later.
- File submissions (assignsubmission_file).

## Installation

1. Install local_pdfjs.
2. Put this plugin in `mod/assign/feedback/pdfjs`.
3. Visit the notifications page.

To enable it for new assignments by default, use *Site administration > Plugins > Activity modules > Assignment > Feedback plugins > PDF.js annotation*.

## Licence

GNU GPL v3 or later.
