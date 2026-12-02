class Utility {

    // The save, submit button.
    get save() {
        return cy.get("#edit-submit")
    }

    // Save As dropdown.
    get saveAsDropdown() {
        return cy.get("#edit-moderation-state-0-state")
    }

    // Select a moderation state by its machine value. Drupal 11 appends
    // describing text such as "Learn more" to some option labels, so selecting
    // by the visible label is not reliable.
    selectSaveAsState(state) {
        const values = {
            Draft: 'draft',
            'In review': 'review',
            Published: 'published',
            Archived: 'archived',
        }
        const value = values[state] || state
        return this.saveAsDropdown.then(($select) => {
            if ($select.find(`option[value="${value}"]`).length > 0) {
                cy.wrap($select).select(value, { force: true }).should('have.value', value)
            } else {
                cy.log(`Moderation state "${state}" is not available on this form`)
            }
        })
    }

    // Edit title of content.
    get editTitle() {
        return cy.get("#edit-title-0-value")
    }

    // Text format selector.
    get textFormatDropdown() {
        return cy.get("#edit-body-0-format--2")
    }

    // Content body - edit summary.
    get contentBodyEdit() {
        return cy.get("#edit-body-wrapper .form-item--body-0-value > div")
    }

    // Content format text.
    get contentTextFormat() {
        return cy.get("#edit-body-0-format .form-item--body-0-format > label")
    }

    // Get language for the content.
    get contentLanguageSelect() {
        return cy.get("#edit-langcode-0-value")
    }

    // Select media source.
    get selectedMediaType() {
        return cy.get(".ui-dialog.media-library-widget-modal #drupal-modal #media-library-wrapper #acquia-dam-source-menu-wrapper select").select('core')
    }

    // Select media.
    get selectMedia() {
        return cy.get('[id*="edit-media-library-select-form-"]').first()
    }

    // Insert selected media.
    get insertSelectedMedia() {
        return cy.get("body > div.ui-dialog.media-library-widget-modal > div.ui-dialog-buttonpane > div.ui-dialog-buttonset > button")
    }

}

const utility = new Utility();
module.exports = utility;
