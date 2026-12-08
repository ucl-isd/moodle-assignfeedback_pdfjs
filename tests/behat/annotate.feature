@mod @mod_assign @assignfeedback @assignfeedback_pdfjs
Feature: Annotate PDF submissions in the grader
  In order to give feedback on students' work
  As a teacher
  I need to annotate their PDF submissions and have students see the annotations once released

  Background:
    Given the following "course" exists:
      | fullname  | Course 1 |
      | shortname | C1       |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
      | teacher2 | Teacher   | 2        | teacher2@example.com |
      | student1 | Student   | 1        | student1@example.com |
      | student2 | Student   | 2        | student2@example.com |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | teacher2 | C1     | editingteacher |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
    And the following "activity" exists:
      | activity                        | assign                 |
      | course                          | C1                     |
      | name                            | Test assignment name   |
      | assignsubmission_file_enabled   | 1                      |
      | assignsubmission_file_maxfiles  | 2                      |
      | assignsubmission_file_maxsizebytes | 1000000             |
      | assignfeedback_pdfjs_enabled    | 1                      |
      | assignfeedback_editpdf_enabled  | 0                      |
      | assignfeedback_comments_enabled | 1                      |
      | markingworkflow                 | 1                      |
      | submissiondrafts                | 0                      |
    And the following "mod_assign > submissions" exist:
      | assign               | user     | file                                                  |
      | Test assignment name | student1 | mod/assign/feedback/pdfjs/tests/fixtures/test_pdf.pdf |
      | Test assignment name | student2 | mod/assign/feedback/pdfjs/tests/fixtures/test_pdf.pdf |

  @javascript
  Scenario Outline: A marker's annotations are saved with the grade and shown to the student once released
    Given I am on the "Test assignment name" Activity page logged in as teacher1
    And I change window size to "large"
    And I go to "Submitted for grading" "Test assignment name" activity advanced grading page
    And I switch to the PDF viewer for "test_pdf.pdf" in the "[data-region='review-panel-content']" "css_element"
    And I add the text annotation "Marker note" to the PDF
    And I switch to the main frame
    And I set the field "Grade out of 100" to "50"
    When I press "<savebutton>"
    And I should see "The changes to the grade and feedback were saved"

    # The annotations are saved against the grade.
    Then I am on the "Test assignment name" Activity page
    And I go to "Submitted for grading" "Test assignment name" activity advanced grading page
    And I switch to the PDF viewer for "test_pdf.pdf" in the "[data-region='review-panel-content']" "css_element"
    And "Marker note" "text" should exist in the ".page[data-page-number='1'] .annotationLayer" "css_element"
    And I switch to the main frame

    # Students don't see them until their feedback is released.
    And I am on the "Test assignment name" Activity page logged in as student1
    And I should not see "View annotations on test_pdf.pdf"
    And I am on the "Test assignment name" Activity page logged in as teacher1
    And I change window size to "large"
    And I go to "Submitted for grading" "Test assignment name" activity advanced grading page
    And I set the field "Marking workflow state" to "Released"
    And I press "Save changes"
    And I should see "The changes to the grade and feedback were saved"
    And I am on the "Test assignment name" Activity page logged in as student1
    And I click on "View annotations on test_pdf.pdf" "link"
    And I switch to the PDF viewer for "test_pdf.pdf" in the "body" "css_element"
    And "Marker note" "text" should exist in the ".page[data-page-number='1'] .annotationLayer" "css_element"

    Examples:
      | savebutton         |
      | Save changes       |
      | Save and show next |

  @javascript
  Scenario: Annotations are saved when the marker saves from the unsaved changes prompt
    Given I am on the "Test assignment name" Activity page logged in as teacher1
    And I change window size to "large"
    And I go to "Submitted for grading" "Test assignment name" activity advanced grading page
    And I switch to the PDF viewer for "test_pdf.pdf" in the "[data-region='review-panel-content']" "css_element"
    And I add the text annotation "Prompted note" to the PDF
    And I switch to the main frame
    When I click on "[data-action='next-user']" "css_element"
    And I click on "Save and continue" "button" in the "Unsaved changes" "dialogue"
    And I should see "The changes to the grade and feedback were saved"
    And I click on "[data-action='previous-user']" "css_element"
    And I switch to the PDF viewer for "test_pdf.pdf" in the "[data-region='review-panel-content']" "css_element"
    Then "Prompted note" "text" should exist in the ".page[data-page-number='1'] .annotationLayer" "css_element"

  @javascript
  Scenario: Annotations a marker hasn't saved with a grade are not shown to anyone else
    Given I am on the "Test assignment name" Activity page logged in as teacher1
    And I change window size to "large"
    And I go to "Submitted for grading" "Test assignment name" activity advanced grading page
    And I switch to the PDF viewer for "test_pdf.pdf" in the "[data-region='review-panel-content']" "css_element"
    And I add the text annotation "Unsaved note" to the PDF
    And I click on "#localpdfjsSaveAnnotationsButton" "css_element"
    And I switch to the main frame
    And I should see "Annotations saved"

    When I am on the "Test assignment name" Activity page logged in as teacher2
    And I change window size to "large"
    And I go to "Submitted for grading" "Test assignment name" activity advanced grading page
    And I switch to the PDF viewer for "test_pdf.pdf" in the "[data-region='review-panel-content']" "css_element"
    Then "Unsaved note" "text" should not exist in the ".page[data-page-number='1']" "css_element"

  @javascript
  Scenario: PDF.js annotation can't be enabled with Annotate PDF
    # Annotate PDF is only offered when ghostscript is installed.
    Given ghostscript is installed
    And I am on the "Test assignment name" "assign activity editing" page logged in as teacher1
    And I expand all fieldsets
    And I set the field "Annotate PDF" to "1"
    When I press "Save and display"
    Then I should see "PDF.js annotation and Annotate PDF can't both be enabled."
