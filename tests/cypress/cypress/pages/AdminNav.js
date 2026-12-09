// Helpers for Drupal 11's Navigation admin sidebar (replaces the legacy Toolbar DOM).
const paths = {
    home: '/',
    content: '/admin/content',
    addContent: '/node/add',
    article: '/node/add/article',
    event: '/node/add/event',
    page: '/node/add/page',
    person: '/node/add/person',
    place: '/node/add/place',
    structure: '/admin/structure',
    taxonomy: '/admin/structure/taxonomy',
    appearance: '/admin/appearance',
    extend: '/admin/modules',
    siteStudio: '/admin/cohesion',
    configuration: '/admin/config',
    people: '/admin/people',
    addUser: '/admin/people/create',
    reports: '/admin/reports',
    tour: '/admin/tour/dashboard',
    user: '/user',
}

class AdminNav {
    path(name) {
        return paths[name] || name
    }

    // Navigate directly. The D11 sidebar keeps most menu links inside collapsed
    // popovers, so direct navigation is more stable than positional selectors.
    open(name) {
        return cy.visit(Cypress.expose('baseUrl') + this.path(name))
    }

    get toolbar() {
        return cy.get('#admin-toolbar')
    }

    get collapseButton() {
        return cy.get('#admin-toolbar button.admin-toolbar__close-button')
    }

    get adminAccountLink() {
        return cy.get('#admin-toolbar a[href="/user"]')
    }

    link(name) {
        return cy.get(`#admin-toolbar a[href="${this.path(name)}"]`)
    }

    label(name) {
        return this.link(name).find('.toolbar-button__label')
    }

    assertSidebarVisible() {
        this.toolbar.should('be.visible')
    }

    assertTopLevelLink(name, label) {
        this.label(name).should('have.text', label)
    }

    assertLinkText(name, label) {
        this.link(name).should('contain.text', label)
    }
}

const adminNav = new AdminNav()
module.exports = adminNav
