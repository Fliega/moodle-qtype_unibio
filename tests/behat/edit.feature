@qtype @qtype_unibio @javascript @_file_upload @accessibility
Feature: Edit biology questions in the visual editor
  In order to write tasks without knowing JSON
  As a teacher
  I need to start from a template, change the task and see what students will see

  Background:
    Given the following "users" exist:
      | username |
      | teacher  |
    # The accessibility checks are about this plugin, not about the text editor of Moodle.
    And the following "user preferences" exist:
      | user    | preference | value    |
      | teacher | htmleditor | textarea |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user    | course | role           |
      | teacher | C1     | editingteacher |
    And the following "question categories" exist:
      | contextlevel | reference | name           |
      | Course       | C1        | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype  | name       | template |
      | Test questions   | unibio | My plasmid | plasmid  |
      | Test questions   | unibio | My kidney  | anatomy  |
      | Test questions   | unibio | My pathway | pathway  |
      | Test questions   | unibio | My tree    | tree     |
      | Test questions   | unibio | My enzyme  | kinetics |

  Scenario: Start from a template with a drawing
    When I am on the "Course 1" "core_question > course question bank" page logged in as "teacher"
    And I press "Create a new question ..."
    And I set the field "Biology" to "1"
    And I click on "Add" "button" in the "Choose a question type to add" "dialogue"
    Then I should see "The task is complete."
    And the page should meet accessibility standards
    When I click on "Animal cell" "button"
    Then the field "Question name" matches value "Animal cell"
    And I should see "animal_cell.png"
    And I should see "Labels to place: 8 of 10"
    And "1" "qtype_unibio > Picture" should exist
    And the page should meet accessibility standards
    When I set the field "Question text" to "Label the cell."
    And I press "id_submitbutton"
    And I am on the "Animal cell" "core_question > preview" page
    Then I should see "Labels to place: 8 of 10"
    And "1" "qtype_unibio > Picture" should exist

  Scenario: Write a task of another kind and get told what is missing
    When I am on the "My plasmid" "core_question > edit" page logged in as "teacher"
    Then I should see "The task is complete."
    When I set the field "Kind of task" to "Gel"
    And I click on "Replace" "button" in the "Replace the task?" "dialogue"
    Then I should see "gel_calibration" in the ".qtubio-preview" "css_element"
    When I set the following fields to these values:
      | Largest fragment (bp)  | 10000 |
      | Smallest fragment (bp) | 100   |
    And I click on "More options" "text"
    And I set the following fields to these values:
      | Position of the wells     | 50  |
      | Position of the dye front | 550 |
    Then I should see "lanes" in the ".qtubio-preview .alert" "css_element"
    When I press "Add: Lanes"
    And I set the field "Name lane_id" to "EcoRI"
    And I set the field "Right bands (bp)" to "4200 1800"
    Then I should see "The task is complete."
    And I should see "1. EcoRI"
    When I press "Edit as JSON"
    Then the field "Definition (JSON)" matches expression "~\"expected_bands_bp\": \[\s+4200,\s+1800~"
    When I set the field "Definition (JSON)" to "{"
    And I press "Visual editor"
    Then I should see "The visual editor cannot read this JSON."

  Scenario: Change areas with the keyboard
    When I am on the "My kidney" "core_question > edit" page logged in as "teacher"
    Then I should see "The task is complete."
    When I click on "Corner 1 of Glomerulus: 200, 120" "qtype_unibio > Item"
    And I press the right key
    Then the focused element is "Corner 1 of Glomerulus: 204, 120" "qtype_unibio > Item"
    When I press the delete key
    Then the focused element is "Corner 1 of Glomerulus: 400, 120" "qtype_unibio > Item"
    When I press "Add corner"
    Then "Corner 4 of Glomerulus: 300, 200" "qtype_unibio > Item" should exist
    When I press "Circle"
    Then the focused element is "Centre of Glomerulus: 325, 220" "qtype_unibio > Item"
    And I should see "The task is complete."
    And the page should meet accessibility standards
    When I set the field "Question name" to "My kidney, changed"
    And I press "id_submitbutton"
    And I am on the "My kidney, changed" "core_question > edit" page
    Then "Centre of Glomerulus: 325, 220" "qtype_unibio > Item" should exist

  Scenario: Move nodes and add a connection
    When I am on the "My pathway" "core_question > edit" page logged in as "teacher"
    And I click on "Insulin: 120, 400" "qtype_unibio > Item"
    And I press the up key
    Then the focused element is "Insulin: 120, 395" "qtype_unibio > Item"
    When I press "Add: Right connections"
    Then I should see "Relation 4"
    When I set the field "From" to "Renin"
    And I set the field "To" to "Insulin"
    Then I should see "The task is complete."
    When I click on "Show the right answer" "checkbox"
    Then "Renin activates Insulin" "qtype_unibio > Item" should exist

  Scenario: Change a tree
    When I am on the "My tree" "core_question > edit" page logged in as "teacher"
    Then the field "Right tree" matches value "(((Pan_troglodytes,Homo_sapiens),Gorilla_gorilla),Pongo_pygmaeus);"
    When I set the field "Name of a new taxon" to "Hylobates lar"
    And I press "Add taxon"
    And I set the field "Pongo_pygmaeus" to "1"
    And I press "Group selected"
    Then I should see "Select two or more branches of the same group"
    When I set the field "Hylobates lar" to "1"
    And I press "Group selected"
    Then the field "Right tree" matches value "(((Pan_troglodytes,Homo_sapiens),Gorilla_gorilla),(Pongo_pygmaeus,Hylobates lar));"
    And I should see "The task is complete."

  Scenario: The form stays open when the session has ended
    When I am on the "My tree" "core_question > edit" page logged in as "teacher"
    And I should see "The task is complete."
    And I set the field "Question name" to "Apes"
    And the session behind the biology page ends
    And I set the field "Name of a new taxon" to "Hylobates lar"
    And I press "Add taxon"
    Then I should see "The preview could not be loaded."
    And the field "Question name" matches value "Apes"

  Scenario: Write concentrations with a decimal comma
    When I am on the "My enzyme" "core_question > edit" page logged in as "teacher"
    Then the field "Concentrations concentrations" matches value "0.5 1 2 4 8 16"
    When I set the field "Concentrations concentrations" to "0,5 1 2,5 4 8 16"
    Then I should see "2.5" in the ".qtubio-preview .qtubio-table" "css_element"
    When I set the field "Question name" to "My enzyme, changed"
    And I press "id_submitbutton"
    And I am on the "My enzyme, changed" "core_question > edit" page
    Then the field "Concentrations concentrations" matches value "0.5 1 2.5 4 8 16"

  Scenario: Another kind of task is only chosen after a clear yes
    When I am on the "My tree" "core_question > edit" page logged in as "teacher"
    And I set the field "Name of a new taxon" to "Hylobates lar"
    And I press "Add taxon"
    And I set the field "Kind of task" to "Gel"
    And I click on "Close" "button" in the "Replace the task?" "dialogue"
    Then the field "Kind of task" matches value "Tree"
    And the field "Right tree" matches value "(((Pan_troglodytes,Homo_sapiens),Gorilla_gorilla),Pongo_pygmaeus,Hylobates lar);"
