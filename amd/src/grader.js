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

import $ from 'jquery';
import ReviewPanelManager from 'mod_assign/grading_review_panel';
import {haschanges, saveall} from 'local_pdfjs/viewpdf';

/** Events the grader triggers on the document to save the grading form, by the Save buttons or its prompts. */
const SAVEEVENTS = ['save-changes', 'save-and-show-next'];

/**
 * Handle a document event before any handler that is already registered for it.
 *
 * The grader saves its form as soon as one of its save events is triggered, and its handlers are registered
 * before ours, so ours must be moved to the front to save the annotations first.
 *
 * @param {String} eventname
 * @param {Function} handler
 */
const handlefirst = (eventname, handler) => {
    $(document).on(eventname, handler);

    const handlers = $._data(document, 'events')[eventname];
    handlers.splice(handlers.delegateCount, 0, handlers.pop());
};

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

    // Tell the grader's unsaved changes check about unsaved annotations, which aren't in the form.
    if (form) {
        const changed = document.createElement('input');
        changed.type = 'hidden';
        changed.name = draftelement + '_changed';
        changed.value = '0';
        form.appendChild(changed);
        $(form).on('save-form-state', () => {
            changed.value = haschanges(pdfitemid) ? '1' : '0';
        });
    }

    // Save changed annotations to the draft area before the grader saves the grade, which saves the draft.
    let saving = false;
    let resuming = false;

    /**
     * Carry on with the grader's save once the annotations are saved, without saving them again.
     *
     * @param {String} eventname
     * @param {Array} args
     */
    const resume = (eventname, args) => {
        resuming = true;
        try {
            $(document).trigger(eventname, args);
        } finally {
            resuming = false;
        }
    };
    SAVEEVENTS.forEach(eventname => {
        const handler = (event, ...args) => {
            if (!document.querySelector(selector)) {
                // This user's form has gone, so another user's annotator handles saving now.
                $(document).off(eventname, handler);
                return;
            }

            if (resuming) {
                // This is the grader's save, continuing once the annotations are saved.
                return;
            }

            if (saving) {
                // Ignore repeated clicks while the annotations are uploading.
                event.stopImmediatePropagation();
                return;
            }

            if (!haschanges(pdfitemid)) {
                return;
            }

            event.stopImmediatePropagation();
            saving = true;
            saveall(pdfitemid)
                .then(saved => {
                    saving = false;
                    if (saved) {
                        resume(eventname, args);
                    }
                    return saved;
                })
                .catch(() => {
                    saving = false;
                });
        };

        handlefirst(eventname, handler);
    });
};
