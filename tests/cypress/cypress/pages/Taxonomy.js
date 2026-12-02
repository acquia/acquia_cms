import 'cypress-iframe'
import utility from './Utility'
import adminNav from './AdminNav'
const testData = require("./TestData")

class Taxonomy{
    // Get Taxonomy link.
    get taxonomyLink(){
        return adminNav.label('taxonomy')
    }

    open() {
        return adminNav.open('taxonomy')
    }

    // Get add vocabulary button.
    get addVocabularyButton(){
        return cy.get("#block-claro-local-actions > ul > li > a")
    }

    // Get the name text field.
    get vocabName(){
        return cy.get("#edit-name")
    }

    // Get the description field.
    get vocabDescription(){
        return cy.get("#edit-description")
    }

    // Get Newly added vocabulary row.
    get newlyAddedVocab(){
        return cy.contains('tr', testData.$vocab_name)
    }

    // Get delete link for added vocab.
    get deleteAddedVocab(){
        return cy.contains('tr', testData.$vocab_name)
            .find(`a[aria-label="Delete ${testData.$vocab_name}"]`)
    }

    // Get link to add the term to the vocab.
    get addTermButton(){
        return cy.get("#block-claro-local-actions > ul > li > a")
    }

    // Get text box to add name to term.
    get termName(){
        return cy.get("#edit-name-0-value")
    }

    // Get delete link for the term.
    get deleteTermLink(){
        return cy.contains('tr', testData.$term_name)
            .find(`a[aria-label="Delete ${testData.$term_name}"]`)
    }

    // Get newly added term to vocab.
    get newlyAddedTerm(){
        return cy.get('[id*="edit-terms-"]').first()
    }

    // Delete button to delete term.
    get deleteButtonTerm(){
        return cy.get(".ui-dialog .ui-dialog-buttonpane .ui-dialog-buttonset .button--primary")
    }

    // Create the vocabulary in the taxonomy.
    addVocabulary(){
        this.open()
        this.addVocabularyButton.click({force:true})
        // Name of the vocabulary.
        this.vocabName.type(testData.$vocab_name)
        cy.wait(500)
        // Description of the vocabulary.
        this.vocabDescription.type(testData.$vocab_description)
        // Save the Vocabulary.
        utility.save.click()
    }

    // Validate added vocabulary.
    validateAddedVocabulary(){
        // Drupal 11 redirects to the vocabulary overview after saving.
        cy.location('pathname').should('include', '/admin/structure/taxonomy/manage/qa_test_vocab')
        cy.contains('.messages__content', `Created new vocabulary ${testData.$vocab_name}.`)
    }

    // Add term to vocabulary.
    termToVocab(){
        this.addVocabulary()
        this.addTermButton.click()
        this.termName.type(testData.$term_name)
        cy.wait(4000)
        cy.get('.ck-editor__main[role="presentation"]').then(($element) => {
            cy.get('.ck-content[contenteditable=true]').then(el => {
                // @ts-ignore.
                const editor = el[0].ckeditorInstance
                editor.setData(testData.$term_description)
            })
        });
        // Drupal 11 keeps "Save" on the add form and offers "Save and go to
        // list" for returning to the vocabulary overview.
        cy.get('body').then(($body) => {
            if ($body.find('#edit-overview').length > 0) {
                cy.get('#edit-overview').click({ force: true })
            } else {
                utility.save.click()
            }
        })
    }

    // Validate term added to vocabulary.
    validateAddedTerm(){
        cy.contains('table tbody tr', testData.$term_name).should('exist')
    }

    // Delete tem from vocabulary.
    deleteTerm(){
        // The delete link is inside a collapsed operations menu, so navigate
        // using the link target instead of force-clicking the hidden anchor.
        this.deleteTermLink.then(($link) => {
            cy.visit($link.prop('href'))
        })
        // The D11 delete confirmation is a normal page form, not a modal.
        utility.save.click()
        cy.get(".messages-list .messages--status .messages__content").contains('Deleted term QA_term.')
    }

    // Delete vocabulary.
    deleteVocab(){
        // Return to the vocabulary list where the row delete link is rendered.
        this.open()
        this.deleteAddedVocab.then(($link) => {
            cy.visit($link.prop('href'))
        })
        utility.save.click()
        cy.get('.messages-list .messages--status .messages__content').contains("Your styles have been updated. Deleted vocabulary QA_Test_Vocab.")
    }

}

const taxonomy = new Taxonomy();
module.exports = taxonomy;
