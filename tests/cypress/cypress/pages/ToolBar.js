const testData = require("./TestData")
const adminNav = require("./AdminNav")
class ToolBar {
    // Get extend link.
    get extendLink() {
        return adminNav.label('extend')
    }

    // Get extend filter.
    get extendFilter() {
        return cy.get("#edit-text")
    }

    // Get the check button for starter module.
    get checkButton() {
        return cy.get("#edit-modules-acquia-cms-starter-enable")
    }

    // Get List of modules.
    // Article.
    get article_module() {
        return cy.get("#module-acquia-cms-article")
    }

    // Audio.
    get audio_module() {
        return cy.get("#module-acquia-cms-audio")
    }

    // Common.
    get common_module() {
        return cy.get("#module-acquia-cms-common")
    }

    // Development.
    get development_module() {
        return cy.get("#module-acquia-cms-development")
    }

    // Document.
    get document_module() {
        return cy.get("#module-acquia-cms-document")
    }

    // Event.
    get event_module() {
        return cy.get("#module-acquia-cms-event")
    }

    // Image.
    get image_module() {
        return cy.get("#module-acquia-cms-image")
    }

    // Page.
    get page_module() {
        return cy.get("#module-acquia-cms-page")
    }

    // Person.
    get person_module() {
        return cy.get("#module-acquia-cms-person")
    }

    // Place.
    get place_module() {
        return cy.get("#module-acquia-cms-place")
    }

    // Search.
    get search_module() {
        return cy.get("#module-acquia-cms-search")
    }

    // Starter.
    get starter_module() {
        return cy.get("#module-acquia-cms-starter")
    }

    // Support.
    get support_module() {
        return cy.get("#module-acquia-cms-support")
    }

    // Toolbar.
    get toolbar_module() {
        return cy.get("#module-acquia-cms-toolbar")
    }

    // Tour.
    get tour_module() {
        return cy.get("#module-acquia-cms-tour")
    }

    // Video.
    get video_module() {
        return cy.get("#module-acquia-cms-video")
    }

    // Get content Tab.
    get contentTab() {
        return adminNav.label('content')
    }
    get structureTab() {
        return adminNav.label('structure')
    }
    get siteStudioTab() {
        return adminNav.label('siteStudio')
    }
    get appearanceTab() {
        return adminNav.label('appearance')
    }
    get extendTab() {
        return adminNav.label('extend')
    }
    get configurationTab() {
        return adminNav.label('configuration')
    }
    get peopleTab() {
        return adminNav.label('people')
    }
    get reportsTab() {
        return adminNav.label('reports')
    }
    get tourTab() {
        return adminNav.label('tour')
    }


    // Validate the Acquia CMS prefixed modules.
    prefixModules() {
        adminNav.open('extend')
        this.extendFilter.type("Acquia CMS")
        this.article_module.should('have.text', testData.$article_module)
        this.audio_module.should('have.text', testData.$audio_module)
        this.common_module.should('have.text', testData.$common_module)
        this.development_module.should('have.text', testData.$development_module)
        this.document_module.should('have.text', testData.$document_module)
        this.event_module.should('have.text', testData.$event_module)
        this.image_module.should('have.text', testData.$image_module)
        this.page_module.should('have.text', testData.$page_module)
        this.person_module.should('have.text', testData.$person_module)
        this.place_module.should('have.text', testData.$place_module)
        this.search_module.should('have.text', testData.$search_module)
        this.starter_module.should('have.text', testData.$starter_module)
        this.support_module.should('have.text', testData.$support_module)
        this.toolbar_module.should('have.text', testData.$toolbar_module)
        this.tour_module.should('have.text', testData.$tour_module)
        this.video_module.should('have.text', testData.$video_module)

    }

    // Validate the text of the tabs.
    validateContent() {
        this.contentTab.should('have.text', testData.$content_tab)
    }
    validateStructure() {
        this.structureTab.should('have.text', testData.$structure_tab)
    }
    validateSiteStudio() {
        this.siteStudioTab.should('have.text', testData.$site_studio_tab)
    }
    validateAppearance() {
        this.appearanceTab.should('have.text', testData.$appearance_tab)
    }
    validateExtend() {
        this.extendTab.should('have.text', testData.$extend_tab)
    }
    validateConfiguration() {
        this.configurationTab.should('have.text', testData.$configuration_tab)
    }
    validatePeople() {
        this.peopleTab.should('have.text', testData.$people_tab)
    }
    validateReports() {
        this.reportsTab.should('have.text', testData.$reports_tab)
    }
    validateTour() {
        adminNav.open('tour')
        cy.url().should('include', '/admin/tour/dashboard')
    }

}
const toolBar = new ToolBar();
module.exports = toolBar;
