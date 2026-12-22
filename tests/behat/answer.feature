@qtype @qtype_unibio @javascript @accessibility
Feature: Answer a molecular genetics question
  In order to practise transcription and translation
  As a student
  I need to write the mRNA and the amino acids and get credit for each part

  Background:
    Given the following "users" exist:
      | username |
      | teacher  |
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
      | Test questions   | unibio | Short gene | gene     |
      | Test questions   | unibio | My plasmid | plasmid  |

  Scenario: Save an answer and get credit for a carried error
    When I am on the "Short gene" "core_question > preview" page logged in as "teacher"
    Then I should see "TACGGCATGTTACGAATT"
    And the page should meet accessibility standards
    When I set the field "mRNA (5′ to 3′)" to "aug cag uac aau gcu uaa"
    And I set the field "Amino acids" to "met gln tyr asn ala stop"
    And I press "Save"
    Then the field "mRNA (5′ to 3′)" matches value "AUGCAGUACAAUGCUUAA"
    And the field "Amino acids" matches value "Met-Gln-Tyr-Asn-Ala-STOP"
    When I press "Submit and finish"
    Then I should see "graded on the basis of your own earlier step"
    And I should see "The right answer is: mRNA (5′ to 3′): AUGCCGUACAAUGCUUAA; Amino acids: Met-Pro-Tyr-Asn-Ala-STOP"
    And the page should meet accessibility standards

  Scenario: Build a sequence with tiles and with the keyboard
    When I am on the "Short gene" "core_question > preview" page logged in as "teacher"
    And I click on "U" "button" in the "Tiles for mRNA (5′ to 3′)" "qtype_unibio > Group"
    Then the field "mRNA (5′ to 3′)" matches value "U"
    # Enter goes from U to G, and letters replace the cell and go on to the next one.
    When I click on "mRNA (5′ to 3′), position 1 of 18: U" "qtype_unibio > Item"
    And I press the enter key
    Then the field "mRNA (5′ to 3′)" matches value "G"
    When I type "AUGCCGG"
    And I press the left key
    And I press the delete key
    Then the field "mRNA (5′ to 3′)" matches value "AUGCCG"
    # The arrow keys also reach the template above and the chain below.
    When I press the up key
    Then the focused element is "Template DNA strand (3′ to 5′), position 7 of 18: A" "qtype_unibio > Item"
    When I press the down key
    And I press the down key
    Then the focused element is "Amino acids, position 1 of 1: empty" "qtype_unibio > Item"
    # P is Phe first, then Pro.
    When I type "m"
    And I press the right key
    And I type "pp"
    Then the field "Amino acids" matches value "Met-Pro"
    And the page should meet accessibility standards
    When I press "Zoom in"
    Then I should see "Zoom 150%"
    When I press "Save"
    Then "Amino acids, position 2 of 3: Pro" "qtype_unibio > Item" should exist

  Scenario: Label a plasmid map
    When I am on the "My plasmid" "core_question > preview" page logged in as "teacher"
    And I click on "EcoRI" "button" in the "Labels for the selected region" "qtype_unibio > Group"
    Then the field "Region 1 (396 bp)" matches value "EcoRI"
    When I set the field "Region 2 (800 to 1400 bp)" to "TetR"
    Then "Region 2 (800 to 1400 bp): TetR" "qtype_unibio > Item" should exist
    When I click on "Region 2 (800 to 1400 bp): TetR" "qtype_unibio > Item"
    And I type "o"
    And I press the right key
    And I press the enter key
    Then the field "Region 2 (800 to 1400 bp)" matches value "ori"
    And the field "Region 3 (1600 to 2460 bp, counterclockwise)" matches value "AmpR"
    And the page should meet accessibility standards
    When I press "Submit and finish"
    Then the state of "Label the map." question is shown as "Correct"
    And "Region 3 (1600 to 2460 bp, counterclockwise): AmpR" "qtype_unibio > Item" should exist
    And the page should meet accessibility standards

  Scenario: Create a question from the example and get told about mistakes
    When I am on the "Course 1" "core_question > course question bank" page logged in as "teacher"
    And I press "Create a new question ..."
    And I set the field "Biology" to "1"
    And I click on "Add" "button" in the "Choose a question type to add" "dialogue"
    And I set the following fields to these values:
      | Question name          | My gene               |
      | Question text          | Transcribe this gene. |
      | Random variants (JSON) | {"random_codons": 2}  |
    And I press "id_submitbutton"
    Then I should see "with a whole number from 3 to 50"
    When I set the field "Random variants (JSON)" to "{\"random_codons\": 5}"
    And I press "id_submitbutton"
    Then I should see "My gene"
