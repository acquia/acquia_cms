const testData = require("./TestData")
class MenuTabs {

    // Get Home menu tab.
    get homeMenu() {
        return cy.get("body > div.dialog-off-canvas-main-canvas > header > div.coh-container.coh-ce-cpt_site_header-6577ed22 > div.coh-container.coh-ce-cpt_site_header-e2a0ade6 > div > div > nav > ul > li:nth-child(1) > a")
    }
    // Get Articles menu tab.
    get articlesMenu() {
        return cy.get("body > div.dialog-off-canvas-main-canvas > header > div.coh-container.coh-ce-cpt_site_header-6577ed22 > div.coh-container.coh-ce-cpt_site_header-e2a0ade6 > div > div > nav > ul > li:nth-child(2) > a")
    }
    // Get Event menu tab.
    get eventMenu() {
        return cy.get("body > div.dialog-off-canvas-main-canvas > header > div.coh-container.coh-ce-cpt_site_header-6577ed22 > div.coh-container.coh-ce-cpt_site_header-e2a0ade6 > div > div > nav > ul > li:nth-child(3) > a")
    }
    // Get People menu tab.
    get peopleMenu() {
        return cy.get("body > div.dialog-off-canvas-main-canvas > header > div.coh-container.coh-ce-cpt_site_header-6577ed22 > div.coh-container.coh-ce-cpt_site_header-e2a0ade6 > div > div > nav > ul > li:nth-child(4) > a")
    }
    // Get Places menu tab.
    get placesMenu() {
        return cy.get("body > div.dialog-off-canvas-main-canvas > header > div.coh-container.coh-ce-cpt_site_header-6577ed22 > div.coh-container.coh-ce-cpt_site_header-e2a0ade6 > div > div > nav > ul > li:nth-child(5) > a")
    }

    // Get primary menu items & menu options.
    get primaryMenuOptions(){
      cy.get("body").then($body => {
        if ($body.find("#block-claro-primary-local-tasks > nav > ul > li.is-active button.reset-appearance").length > 0) {
          cy.get("#block-claro-primary-local-tasks > nav > ul > li.is-active button.reset-appearance").then($dropdown => {
            if ($dropdown.is(':visible')){
              cy.get("#block-claro-primary-local-tasks > nav > ul > li.is-active button.reset-appearance").click()
            }
          })
        }
      })
    }
    // Get view primary menu.
    get viewMenu() {
        return cy.contains('#block-claro-primary-local-tasks a', 'View')
    }
    // Get scheduled primary menu.
    get scheduledMenu() {
        return cy.contains('#block-claro-primary-local-tasks a', 'Scheduled')
    }
    // Get scheduled media primary menu.
    get scheduledMediaMenu() {
        return cy.contains('#block-claro-primary-local-tasks a', 'Scheduled Media')
    }
    // Get edit primary menu.
    get editMenu() {
        return cy.contains('#block-claro-primary-local-tasks a', 'Edit')
    }
    // Get moderation dashboard primary menu.
    get moderation_dashboardMenu() {
        return cy.contains('#block-claro-primary-local-tasks a', 'Moderation Dashboard')
    }
    // Get Acquia DAM primary menu.
    get acquiaDamMenu() {
        return cy.contains('#block-claro-primary-local-tasks a', 'Acquia DAM')
    }
    // Get clone primary menu.
    get cloneMenu() {
        return cy.contains('#block-claro-primary-local-tasks a', 'Clone')
    }

    // The D11 user secondary tabs are rendered on the scheduled page.
    openPrimaryTabs() {
        return cy.visit(Cypress.expose('baseUrl') + '/user/1/scheduled')
    }

    clickPrimaryTab(label, expectedUrl) {
        this.openPrimaryTabs()
        cy.contains('#block-claro-primary-local-tasks a', label).click({ force: true })
        cy.url().should('eq', expectedUrl)
    }

    // Validate the spellsings for Menu items.
    spell_Validations_Menu() {
        this.homeMenu.should('have.text', 'Home')
        this.articlesMenu.should('have.text', 'Articles')
        this.eventMenu.should('have.text', 'Events')
        this.peopleMenu.should('have.text', 'People')
        this.placesMenu.should('have.text', 'Places')
    }

    // Validate menu items are clickable.
    click_menu_items() {

        this.homeMenu.click({
            force: true
        })

        cy.url().should('eq', testData.$home_url)

        this.articlesMenu.click({
            force: true
        })
        cy.url().should('eq', testData.$article_url)

        this.eventMenu.click({
            force: true
        })
        cy.url().should('eq', testData.$events_url)

        this.peopleMenu.click({
            force: true
        })
        cy.url().should('eq', testData.$people_url)

        this.placesMenu.click({
            force: true
        })
        cy.url().should('eq', testData.$places_url)

    }

    // Verify name of menu items.
    spell_validations_primary_menu() {
        this.openPrimaryTabs()
        this.viewMenu.should('have.text', "View")
        this.scheduledMenu.should('have.text', "Scheduled")
        this.scheduledMediaMenu.should('have.text', "Scheduled Media")
        this.editMenu.should('have.text', "Edit")
        this.moderation_dashboardMenu.should('have.text', "Moderation Dashboard")
        this.cloneMenu.should('have.text', "Clone")
        cy.get('body').then(($body) => {
            if ($body.find('#block-claro-primary-local-tasks a[href="/user/1/acquia-dam"]').length > 0) {
                this.acquiaDamMenu.should('have.text', 'Acquia DAM')
            } else {
                cy.log('Acquia DAM primary tab is not available')
            }
        })
    }

    // Verify menu items and make sure its clickable.
    click_primary_menu_items() {
        this.clickPrimaryTab('View', testData.$view_url)
        this.clickPrimaryTab('Scheduled', testData.$scheduled_url)
        this.clickPrimaryTab('Scheduled Media', testData.$scheduled_media)
        this.clickPrimaryTab('Edit', testData.$edit_url)
        this.clickPrimaryTab('Moderation Dashboard', testData.$moderation_dashboard_url)
        this.clickPrimaryTab('Clone', testData.$clone_url)
        this.openPrimaryTabs()
        cy.get('body').then(($body) => {
            const acquiaDamTab = '#block-claro-primary-local-tasks a[href="/user/1/acquia-dam"]'
            if ($body.find(acquiaDamTab).length > 0) {
                cy.get(acquiaDamTab).click({ force: true })
                cy.url().should('eq', testData.$acquia_dam_url)
            } else {
                cy.log('Acquia DAM primary tab is not available')
            }
        })
    }
}
const menuTabs = new MenuTabs();
module.exports = menuTabs;
