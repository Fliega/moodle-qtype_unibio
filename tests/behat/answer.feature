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
