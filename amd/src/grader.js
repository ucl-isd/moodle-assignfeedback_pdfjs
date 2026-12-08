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
 * Put the PDF annotator in the assignment grader's review panel, and save annotations when the grade is saved.
 *
 * @module     assignfeedback_pdfjs/grader
 * @copyright  2026 onwards University College London {@link https://www.ucl.ac.uk/}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Andrew Hancox <andrewdchancox@googlemail.com>
 */

import ReviewPanelManager from 'mod_assign/grading_review_panel';
import {haschanges, saveall} from 'local_pdfjs/viewpdf';

/**
 * Buttons that save the grading form: the grader's Save buttons, and the Save button of its prompt about unsaved changes.
 *
 * The grader saves as soon as one is clicked, so their clicks are caught before the grader's handlers to save the
 * annotations first.
 */
const SAVEBUTTONS = [
    '[data-region="grade-actions-panel"] [name="savechanges"]',
    '[data-region="grade-actions-panel"] [name="saveandshownext"]',
    '.modal [data-action="save"]',
].join(', ');

/**
 * Set up the annotator for one user's grading form.
 *
 * @param {Number} pdfitemid The marker's draft area, which keys the viewers.
 * @param {String} draftelement Name of the form element holding the draft area.
 */
export const init = (pdfitemid, draftelement) => {
    const selector = '[data-region="assignfeedback_pdfjs"][data-pdfitemid="' + pdfitemid + '"]';
    const annotator = document.querySelector(selector);
    if (!annotator) {
        return;
    }

    const form = annotator.closest('form');

    // Show the annotator in the review panel, beside the grading form, unless another plugin already has it.
    const panel = new ReviewPanelManager().getReviewPanel('assignfeedback_pdfjs');
    if (panel) {
        panel.replaceChildren(annotator);
        annotator.classList.add('h-100');
        form?.querySelector('#fitem_id_assignfeedback_pdfjs')?.classList.add('d-none');
    }

    // Tell the grader's unsaved changes check about unsaved annotations, which aren't in the form. It checks when the
    // marker clicks or changes something to move to another user, so keep this up to date just before then.
    let changed = null;
    if (form) {
        changed = document.createElement('input');
        changed.type = 'hidden';
        changed.name = draftelement + '_changed';
        changed.value = '0';
        form.appendChild(changed);
    }

    // Save changed annotations to the draft area before the grader saves the grade, which saves the draft.
    let saving = false;
    let resuming = false;

    /**
     * Click a save button again once the annotations are saved, letting the grader save the grade this time.
     *
     * @param {HTMLElement} button
     */
    const replay = (button) => {
        resuming = true;
        try {
            button.click();
        } finally {
            resuming = false;
        }
    };

    const handler = (event) => {
        if (!document.querySelector(selector)) {
            // This user's form has gone, so another user's annotator handles this now.
            document.removeEventListener('click', handler, true);
            document.removeEventListener('change', handler, true);
            return;
        }

        if (resuming) {
            // This is the click being replayed once the annotations are saved.
            return;
        }

        if (changed && haschanges(pdfitemid)) {
            changed.value = '1';
        }

        const button = event.type === 'click' ? event.target.closest(SAVEBUTTONS) : null;
        if (!button) {
            return;
        }

        if (saving) {
            // Ignore repeated clicks while the annotations are uploading.
            event.preventDefault();
            event.stopPropagation();
            return;
        }

        if (!haschanges(pdfitemid)) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        saving = true;
        saveall(pdfitemid)
            .then(saved => {
                saving = false;
                if (saved) {
                    replay(button);
                }
                return saved;
            })
            .catch(() => {
                saving = false;
            });
    };

    // Listen while the event is captured, so before the grader's own handlers.
    document.addEventListener('click', handler, true);
    document.addEventListener('change', handler, true);
};
