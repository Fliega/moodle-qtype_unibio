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
      | Test questions   | unibio | My kidney  | anatomy  |
      | Test questions   | unibio | My pathway | pathway  |
      | Test questions   | unibio | My tree    | tree     |
      | Test questions   | unibio | My gel     | gel      |
      | Test questions   | unibio | My enzyme  | kinetics |
      | Test questions   | unibio | My test    | elisa    |
      | Test questions   | unibio | My patient | clinical |
      | Test questions   | unibio | My slide   | protected |
      | Test questions   | unibio | My record  | logged    |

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
    # Chrome clicks the middle of the box around a region, which can be beside a long arc.
    When I click on "Region 1 (396 bp): EcoRI" "qtype_unibio > Item"
    And I press the right key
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

  Scenario: Label images with the mouse and with the keyboard
    When I am on the "My kidney" "core_question > preview" page logged in as "teacher"
    Then I should see "Labels to place: 3 of 5"
    And the page should meet accessibility standards
    # Selenium clicks the middle of the image.
    When I click on "Glomerulus" "button" in the "Labels" "qtype_unibio > Group"
    And I click on "1" "qtype_unibio > Picture"
    Then the field "Glomerulus" matches value "1: 200, 150"
    # An arrow key moves a label by 5 of 800 parts of the width, here 2.5 pixels, and with Shift by one pixel.
    When I press the right key
    Then the field "Glomerulus" matches value "1: 203, 150"
    When I click on "Glass 2" "button"
    And I click on "Proximal tubule" "button" in the "Labels" "qtype_unibio > Group"
    And I click on "2" "qtype_unibio > Picture"
    # Browsers round the middle of this image differently, by one pixel.
    Then "//*[starts-with(@aria-label, 'Proximal tubule: image Glass 2, 300 from the left')]" "xpath_element" should exist
    When I set the field "Proximal tubule" to "2: 520, 320"
    And I set the field "Bowman's capsule" to "2: 160, 100"
    Then "Bowman's capsule: image Glass 2, 160 from the left, 100 from the top" "qtype_unibio > Item" should exist
    When I click on "Loop of Henle" "button" in the "Labels" "qtype_unibio > Group"
    And I press the enter key
    Then the field "Loop of Henle" matches value "2: 300, 200"
    When I press the delete key
    Then the field "Loop of Henle" matches value ""
    And the page should meet accessibility standards
    When I press "Submit and finish"
    Then the state of "Label the images." question is shown as "Correct"
    And I should see "The right answer is: Bowman's capsule: Glass 2"
    And the page should meet accessibility standards

  Scenario: Label tilted images in a quiz
    Given the following "users" exist:
      | username |
      | student  |
    And the following "course enrolments" exist:
      | user    | course | role    |
      | student | C1     | student |
    And the following "activities" exist:
      | activity | name      | course | idnumber |
      | quiz     | Histology | C1     | quiz1    |
    And quiz "Histology" contains the following questions:
      | question | page |
      | My slide | 1    |
    When I am on the "Histology" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    # The middle of the picture is up to one hundredth of its size away from the middle of the uploaded image.
    And I click on "Glomerulus" "button" in the "Labels" "qtype_unibio > Group"
    And I click on "1" "qtype_unibio > Picture"
    And I click on "Glass 2" "button"
    And I click on "Bowman's capsule" "button" in the "Labels" "qtype_unibio > Group"
    And I press the enter key
    Then the field "Bowman's capsule" matches value "2: 300, 200"
    When I set the field "Bowman's capsule" to "2: 160, 100"
    And I set the field "Proximal tubule" to "2: 520, 320"
    And I press "Finish attempt ..."
    And I press "Submit all and finish"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    Then the state of "Label the images." question is shown as "Correct"
    # The drawing appears only if the images can be loaded.
    And "1" "qtype_unibio > Picture" should exist
    And the page should meet accessibility standards

  Scenario: Choose a watermark and look up a code
    When I am on the "My slide" "core_question > edit" page logged in as "teacher"
    Then the following fields match these values:
      | Tilt images slightly | Yes |
      | Code of the attempt  | 1   |
      | Username             | 1   |
      | Full name            | 0   |
    When I set the following fields to these values:
      | Question name  | My other slide |
      | Username       | 0              |
      | User ID number | 1              |
    And I press "id_submitbutton"
    And I am on the "My other slide" "core_question > edit" page
    Then the following fields match these values:
      | Code of the attempt | 1 |
      | Username            | 0 |
      | User ID number      | 1 |
    When I visit "/question/type/unibio/trace.php"
    And I set the field "Code of the attempt" to "1042-3-000"
    And I press "Search"
    Then I should see "No attempt found."
    And the page should meet accessibility standards

  Scenario Outline: The search for a watermark is closed for people who may see no grades
    Given the following "users" exist:
      | username |
      | learner  |
      | newcomer |
    And the following "course enrolments" exist:
      | user    | course | role    |
      | learner | C1     | student |
    When I log in as "<user>"
    Then the search for biology watermarks is refused

    Examples:
      | user     |
      | learner  |
      | newcomer |

  Scenario: Connect a pathway with the mouse and with the keyboard
    When I am on the "My pathway" "core_question > preview" page logged in as "teacher"
    And I click on "4: Renin" "qtype_unibio > Item"
    And I click on "2: Angiotensin II" "qtype_unibio > Item"
    Then the field "Connections" matches value "4 -> 2"
    # From angiotensin II to aldosterone, then back to renin with the other kind.
    When I press the enter key
    And I press the left key
    And I press the enter key
    And I press the enter key
    And I press the escape key
    And I type "p"
    And I press the enter key
    And I press the end key
    And I press the enter key
    Then "Aldosterone inhibits Renin" "qtype_unibio > Item" should exist
    And "Angiotensin II activates Aldosterone" "qtype_unibio > Item" should exist
    And the page should meet accessibility standards
    When I click on "Renin activates Angiotensin II" "qtype_unibio > Item"
    And I type "p"
    Then "Renin inhibits Angiotensin II" "qtype_unibio > Item" should exist
    When I press the delete key
    Then "Renin inhibits Angiotensin II" "qtype_unibio > Item" should not exist
    When I set the field "Connections" to "1 -| 4, 2 -> 1, 4 -> 1"
    And I press "Submit and finish"
    Then I should see "Renin does not act on it directly."
    And I should see "Missing connections (1)"
    And the page should meet accessibility standards

  Scenario: Build a tree with the mouse and with the keyboard
    When I am on the "My tree" "core_question > preview" page logged in as "teacher"
    Then I should see "Taxa to place: 4 of 5"
    And the page should meet accessibility standards
    When I click on "Homo sapiens" "button" in the "Taxa" "qtype_unibio > Group"
    And I click on "Pan troglodytes" "button" in the "Taxa" "qtype_unibio > Group"
    And I click on "Gorilla gorilla" "button" in the "Taxa" "qtype_unibio > Group"
    And I click on "Macaca mulatta" "button" in the "Taxa" "qtype_unibio > Group"
    Then the field "Tree" matches value "(1,2,3,4)"
    When I click on "Macaca mulatta" "button" in the "Taxa" "qtype_unibio > Group"
    And I click on "Pongo pygmaeus" "button" in the "Taxa" "qtype_unibio > Group"
    Then the field "Tree" matches value "(1,2,4,5)"
    When I click on "Homo sapiens" "qtype_unibio > Item"
    And I click on "Pan troglodytes" "qtype_unibio > Item"
    Then the field "Tree" matches value "(1,(2,4),5)"
    And "Group of Homo sapiens, Pan troglodytes" "qtype_unibio > Item" should exist
    # The focus is on the new group. The gorilla is before it.
    When I press the enter key
    And I press the left key
    And I press the enter key
    Then the field "Tree" matches value "((1,(2,4)),5)"
    And the focused element is "Group of Gorilla gorilla, Homo sapiens, Pan troglodytes" "qtype_unibio > Item"
    When I press the delete key
    Then the field "Tree" matches value "(1,(2,4),5)"
    When I set the field "Tree" to "(5,(1,(4,2)))"
    And I click on "African origin" "button" in the "Traits" "qtype_unibio > Group"
    And I click on "Group of Gorilla gorilla, Homo sapiens, Pan troglodytes" "qtype_unibio > Item"
    Then the field "African origin" matches value "1, 2, 4"
    When I set the field "Upright walking" to "2"
    Then "Homo sapiens. Traits: Upright walking" "qtype_unibio > Item" should exist
    And the page should meet accessibility standards
    When I press "Submit and finish"
    Then the state of "Build the tree." question is shown as "Correct"
    And I should see "The right answer is: ((Gorilla gorilla,(Homo sapiens,Pan troglodytes)),Pongo pygmaeus)"
    And "Homo sapiens. Traits: Upright walking" "qtype_unibio > Item" should exist
    And the page should meet accessibility standards

  Scenario: Put bands on a gel with the mouse and with the keyboard
    # Selenium clicks the middle of what is visible, so the whole gel has to fit into the window.
    Given I change viewport size to "1400x1400"
    When I am on the "My gel" "core_question > preview" page logged in as "teacher"
    Then "3000 bp (at 131)" "qtype_unibio > Item" should exist
    And the page should meet accessibility standards
    # A click falls on a whole pixel of the screen, so it can be next to the middle of the lane. Enter hits it exactly.
    When I click on "Lane 2: EcoRI, no bands" "qtype_unibio > Item"
    Then the field "Lane 2: EcoRI" matches expression "/^(249|250|251)$/"
    When I press the delete key
    And I press the enter key
    Then the field "Lane 2: EcoRI" matches value "250"
    And the focused element is "Lane 2: EcoRI, band at 250, level with 1000 bp" "qtype_unibio > Item"
    When I press the up key
    And I press the shift up key
    Then the field "Lane 2: EcoRI" matches value "244"
    And "Lane 2: EcoRI, band at 244, between 3000 and 1000 bp" "qtype_unibio > Item" should exist
    # Left goes to the lane, where Enter adds another band. Moving it past the first one keeps the focus on it.
    When I press the left key
    And I press the enter key
    And I press the up key
    And I press the up key
    Then the field "Lane 2: EcoRI" matches value "240, 244"
    And the focused element is "Lane 2: EcoRI, band at 240, between 3000 and 1000 bp" "qtype_unibio > Item"
    When I press the delete key
    Then the field "Lane 2: EcoRI" matches value "244"
    When I press "Remove selected"
    Then the field "Lane 2: EcoRI" matches value ""
    When I set the field "Lane 2: EcoRI" to "190 90"
    And I set the field "Lane 3: HindIII" to "60"
    Then "Lane 2: EcoRI, bands: 2" "qtype_unibio > Item" should exist
    And the page should meet accessibility standards
    When I press "Submit and finish"
    Then the state of "Draw the bands." question is shown as "Correct"
    And "Lane 3: HindIII, band at 60, between 10000 and 5000 bp" "qtype_unibio > Item" should exist
    And the page should meet accessibility standards

  Scenario: Find Vmax and Km with the mouse and with the keyboard
    When I am on the "My enzyme" "core_question > preview" page logged in as "teacher"
    Then "No inhibitor: Vmax: not set" "qtype_unibio > Item" should exist
    And the page should meet accessibility standards
    When I click on "No inhibitor: Vmax: not set" "qtype_unibio > Item"
    And I press the up key
    Then the field "No inhibitor: Vmax" matches value "100"
    # Km starts in the middle of the axis, at 8. One step is 5 of 670 parts of the axis.
    When I press the right key
    And I press the down key
    Then the field "No inhibitor: Km" matches value "8"
    When I press the down key
    Then the field "No inhibitor: Km" matches value "7.881"
    When I click on "Inhibitor: Vmax: not set" "qtype_unibio > Item"
    And I click on "1" "qtype_unibio > Picture"
    Then "Inhibitor: Vmax: not set" "qtype_unibio > Item" should not exist
    When I press the delete key
    Then the field "Inhibitor: Vmax" matches value ""
    When I set the following fields to these values:
      | No inhibitor: Km | 2.1 |
      | Inhibitor: Vmax  | 105 |
      | Inhibitor: Km    | 6.5 |
    Then "Inhibitor: Km: 6.5" "qtype_unibio > Item" should exist
    And the page should meet accessibility standards
    When I press "Submit and finish"
    Then the state of "Find Vmax and Km." question is shown as "Correct"
    And the page should meet accessibility standards

  Scenario: Read concentrations off a standard curve
    When I am on the "My test" "core_question > preview" page logged in as "teacher"
    And I click on "Patient 1 (Absorbance: 0.938): not set" "qtype_unibio > Item"
    And I press the up key
    # The middle of a logarithmic axis from 1 to 500.
    Then the field "Patient 1 (Absorbance: 0.938)" matches value "22.36"
    When I press the up key
    And I press the up key
    And I press the up key
    Then the field "Patient 1 (Absorbance: 0.938)" matches value "25.69"
    And the page should meet accessibility standards
    When I set the field "Patient 2 (Absorbance: 1.983)" to "125"
    And I press "Submit and finish"
    Then the state of "Find the concentrations." question is shown as "Correct"
    And "Patient 2 (Absorbance: 1.983): 125" "qtype_unibio > Item" should exist

  Scenario: Order tests for a patient and choose a diagnosis
    When I am on the "My patient" "core_question > preview" page logged in as "teacher"
    Then I should see "34-year-old with fever every 48 hours."
    And I should not see "No findings."
    And the page should meet accessibility standards
    # This test is free, so there is no question.
    When I press "Order Chest X-ray"
    Then I should see "No findings."
    And "Order Chest X-ray" "button" should not exist
    When I press "Order HIV ELISA"
    Then I should see "it costs 10% of the marks" in the "Order this test?" "dialogue"
    When I click on "Cancel" "button" in the "Order this test?" "dialogue"
    Then I should not see "Negative, optical density"
    When I press "Order thick blood smear"
    And I click on "Order" "button" in the "Order this test?" "dialogue"
    Then I should see "Enlarged erythrocytes with fine dots."
    And "//img[@alt = 'Rings in large cells'][contains(@src, '/layer3.png')]" "xpath_element" should exist
    And the focused element is "[data-qtubio-test='a3'] [data-qtubio-result]" "css_element"
    And the page should meet accessibility standards
    And "Order thick blood smear" "button" should not exist
    When I set the field "Diagnosis" to "Plasmodium vivax"
    And I press "Submit and finish"
    Then the state of "Find the cause of the fever." question is shown as "Correct"
    And I should see "Not ordered"
    And the page should meet accessibility standards

  Scenario: Orders in a quiz count although the page was not saved
    Given the following "users" exist:
      | username |
      | student  |
    And the following "course enrolments" exist:
      | user    | course | role    |
      | student | C1     | student |
    And the following "activities" exist:
      | activity | name         | course | idnumber |
      | quiz     | Fever clinic | C1     | quiz1    |
    And quiz "Fever clinic" contains the following questions:
      | question   | page |
      | My patient | 1    |
    When I am on the "Fever clinic" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    And I press "Order thick blood smear"
    And I click on "Order" "button" in the "Order this test?" "dialogue"
    Then I should see "Enlarged erythrocytes with fine dots."
    When I reload the page
    Then I should see "Enlarged erythrocytes with fine dots."
    And "//img[@alt = 'Rings in large cells'][contains(@src, '/layer3.png')]" "xpath_element" should exist
    And "Order thick blood smear" "button" should not exist
    And "Order HIV ELISA" "button" should exist
    When I set the field "Diagnosis" to "Plasmodium vivax"
    And I press "Finish attempt ..."
    And I press "Submit all and finish"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    Then the state of "Find the cause of the fever." question is shown as "Correct"
    And I should see "Enlarged erythrocytes with fine dots."
    And I should not see "Negative, optical density"

  Scenario: The page stays open when a test is ordered after the session has ended
    When I am on the "My patient" "core_question > preview" page logged in as "teacher"
    And I set the field "Diagnosis" to "Plasmodium vivax"
    And I press "Order Chest X-ray" after the session of the biology page has ended
    Then the field "Diagnosis" matches value "Plasmodium vivax"
    And "Order Chest X-ray" "button" should exist

  Scenario: Answers that were not saved come back, and the log shows what happened
    Given the following "users" exist:
      | username |
      | student  |
    And the following "course enrolments" exist:
      | user    | course | role    |
      | student | C1     | student |
    And the following "activities" exist:
      | activity | name     | course | idnumber |
      | quiz     | Genetics | C1     | quiz1    |
    And quiz "Genetics" contains the following questions:
      | question   | page |
      | My record  | 1    |
      | My plasmid | 2    |
      | My patient | 2    |
    When I am on the "Genetics" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    Then I should see "Your steps in this question are recorded"
    And I should not see "They were restored from this browser"
    When I set the field "mRNA (5′ to 3′)" to "augccg"
    # The quiz has not saved anything yet.
    And I reload the page
    Then I should see "They were restored from this browser"
    And the field "mRNA (5′ to 3′)" matches value "augccg"
    And "mRNA (5′ to 3′), position 6 of 18: G" "qtype_unibio > Item" should exist
    And the page should meet accessibility standards
    # What the server has is not restored again, also after coming back.
    When I press "Next page"
    Then I should not see "Your steps in this question are recorded"
    When I press "Previous page"
    Then the field "mRNA (5′ to 3′)" matches value "AUGCCG"
    And I should not see "They were restored from this browser"
    When I press "Next page"
    And I press "Finish attempt ..."
    And I press "Submit all and finish"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    Then I should not see "Interaction log"
    When I am on the "Genetics > student > Attempt 1" "mod_quiz > Attempt review" page logged in as "teacher"
    And I click on "Interaction log" "link"
    Then I should see "Question opened"
    And I should see "Unsaved answer restored"
    And I should see "mrna_strand: augccg"
    And I should see "mRNA (5′ to 3′): AUGCCG"
    And I should not see "never arrived"
    And the page should meet accessibility standards

  Scenario: Create a question from the example and get told about mistakes
    When I am on the "Course 1" "core_question > course question bank" page logged in as "teacher"
    And I press "Create a new question ..."
    And I set the field "Biology" to "1"
    And I click on "Add" "button" in the "Choose a question type to add" "dialogue"
    And I set the following fields to these values:
      | Question name                  | My gene               |
      | Question text                  | Transcribe this gene. |
      | Random genes: number of codons | 2                     |
    And I press "id_submitbutton"
    Then I should see "with a whole number from 3 to 50"
    When I set the field "Random genes: number of codons" to "5"
    And I press "id_submitbutton"
    Then I should see "My gene"

  Scenario: Edit a question and keep its images
    When I am on the "My kidney" "core_question > edit" page logged in as "teacher"
    Then I should see "nephron_4x.png"
    When I set the following fields to these values:
      | Question name                 | My new kidney |
      | Deduction for wrong additions | 2             |
    And I press "id_submitbutton"
    Then I should see "Enter a number from 0 to 1."
    When I set the field "Deduction for wrong additions" to "0.25"
    And I press "id_submitbutton"
    And I am on the "My new kidney" "core_question > preview" page
    Then I should see "Version 2"
    # The drawing appears only if the images can be loaded.
    And "1" "qtype_unibio > Picture" should exist

  Scenario: An answer that was not sent comes back after a new login, but not for somebody else
    Given the following "users" exist:
      | username |
      | student  |
      | other    |
    And the following "course enrolments" exist:
      | user    | course | role    |
      | student | C1     | student |
      | other   | C1     | student |
    And the following "activities" exist:
      | activity | name     | course | idnumber |
      | quiz     | Genetics | C1     | quiz1    |
    And quiz "Genetics" contains the following questions:
      | question   | page |
      | Short gene | 1    |
    And I am on the "Genetics" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    And I set the field "mRNA (5′ to 3′)" to "augccg"
    When the session behind the biology page ends
    And I am on the "Genetics" "mod_quiz > View" page logged in as "student"
    And the browser tab forgets the biology page
    And I press "Continue your attempt"
    Then I should see "They were restored from this browser"
    And the field "mRNA (5′ to 3′)" matches value "augccg"
    When the session behind the biology page ends
    And I am on the "Genetics" "mod_quiz > View" page logged in as "other"
    And I press "Attempt quiz"
    Then the field "mRNA (5′ to 3′)" matches value ""
    And I should not see "They were restored from this browser"

  Scenario: An answer that was not sent comes back after the clock of the computer was set back
    Given the following "users" exist:
      | username |
      | student  |
    And the following "course enrolments" exist:
      | user    | course | role    |
      | student | C1     | student |
    And the following "activities" exist:
      | activity | name     | course | idnumber |
      | quiz     | Genetics | C1     | quiz1    |
    And quiz "Genetics" contains the following questions:
      | question   | page |
      | Short gene | 1    |
    And I am on the "Genetics" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    And I set the field "mRNA (5′ to 3′)" to "augccg"
    When I am on the "Genetics" "mod_quiz > View" page
    And the clock of the computer is set back by "3" hours on the biology page
    And I press "Continue your attempt"
    Then I should see "They were restored from this browser"
    And the field "mRNA (5′ to 3′)" matches value "augccg"
    # Now it is sent, and the clock is set back again.
    When I press "Finish attempt ..."
    And the clock of the computer is set back by "3" hours on the biology page
    And "student" empties the biology answer on another device
    And I am on the "Genetics" "mod_quiz > View" page
    And I press "Continue your attempt"
    Then I should not see "They were restored from this browser"
    And the field "mRNA (5′ to 3′)" matches value ""

  Scenario: An answer that was changed on another device does not come back, and no copy is left after submission
    Given the following "users" exist:
      | username |
      | student  |
    And the following "course enrolments" exist:
      | user    | course | role    |
      | student | C1     | student |
    # The review does not show the attempt.
    And the following "activities" exist:
      | activity | name     | course | idnumber | attemptimmediately | attemptopen | attemptclosed |
      | quiz     | Genetics | C1     | quiz1    | 0                  | 0           | 0             |
    And quiz "Genetics" contains the following questions:
      | question   | page |
      | Short gene | 1    |
    And I am on the "Genetics" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    And I set the field "mRNA (5′ to 3′)" to "augccg"
    And I press "Finish attempt ..."
    And "student" empties the biology answer on another device
    When I am on the "Genetics" "mod_quiz > View" page
    And I press "Continue your attempt"
    Then I should not see "They were restored from this browser"
    And the field "mRNA (5′ to 3′)" matches value ""
    And the browser should have no copies of biology answers
    When I set the field "mRNA (5′ to 3′)" to "augccg"
    And I press "Finish attempt ..."
    And I press "Submit all and finish"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    Then the browser should have no copies of biology answers

  Scenario: An answer that was only saved automatically does not come back after it was changed on another device
    Given the following config values are set as admin:
      | autosaveperiod | 1 | quiz |
    And the following "users" exist:
      | username |
      | student  |
    And the following "course enrolments" exist:
      | user    | course | role    |
      | student | C1     | student |
    And the following "activities" exist:
      | activity | name     | course | idnumber |
      | quiz     | Genetics | C1     | quiz1    |
    And quiz "Genetics" contains the following questions:
      | question   | page |
      | Short gene | 1    |
    And I am on the "Genetics" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    And I set the field "mRNA (5′ to 3′)" to "augccg"
    # The quiz has saved the answer by itself.
    And the browser should have no copies of biology answers
    When "student" empties the biology answer on another device without leaving the page
    And I reload the page
    Then I should not see "They were restored from this browser"
    And the field "mRNA (5′ to 3′)" matches value ""

  Scenario: Closing the question about the costs of a test orders nothing, and the test can be ordered later
    When I am on the "My patient" "core_question > preview" page logged in as "teacher"
    And I press "Order HIV ELISA"
    And I click on "Close" "button" in the "Order this test?" "dialogue"
    Then "Order this test?" "dialogue" should not exist
    And the "Order HIV ELISA" "button" should be enabled
    When I press "Order HIV ELISA"
    Then I should see "it costs 10% of the marks" in the "Order this test?" "dialogue"
    When I press the escape key
    Then "Order this test?" "dialogue" should not exist
    When I press "Order HIV ELISA"
    And I click on "Order" "button" in the "Order this test?" "dialogue"
    Then I should see "Negative, optical density"
    And I press "Save"
    And I reload the page
    And I should see "Negative, optical density"
    And "Order HIV ELISA" "button" should not exist

  Scenario: Bands that were measured with decimals count, and an emptied answer has an entry of its own
    When I am on the "My gel" "core_question > preview" page logged in as "teacher"
    And I expand all fieldsets
    And I set the field "How questions behave" to "Deferred feedback"
    And I set the field "Response history" to "Shown"
    And I press "Save preview options and start again"
    And I set the field "Lane 2: EcoRI" to "93.5; 186.4"
    And I set the field "Lane 3: HindIII" to "55"
    And I press "Save"
    Then the field "Lane 2: EcoRI" matches value "94, 186"
    When I set the field "Lane 2: EcoRI" to ""
    And I set the field "Lane 3: HindIII" to ""
    And I press "Save"
    And I set the field "Lane 2: EcoRI" to "94.2, 186"
    And I set the field "Lane 3: HindIII" to "55"
    And I press "Submit and finish"
    Then I should see "Correct" in the ".que .state" "css_element"
    And I should see "Saved: Lane 2: EcoRI"
    And I should not see "{$a}"
