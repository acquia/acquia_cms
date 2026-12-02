const adminNav = require("./AdminNav")

class AdminToolBar {
    // The Drupal 11 admin sidebar replaced the legacy toolbar.
    get sidebar() {
        return adminNav.toolbar
    }

    // Collapse/expand control in the navigation sidebar.
    get collapseButton() {
        return adminNav.collapseButton
    }

    get expandButton() {
        return cy.get('#admin-toolbar button.admin-toolbar__expand-button')
    }

    // Admin account link in the sidebar.
    get adminIcon() {
        return adminNav.adminAccountLink
    }

    // Inspect and verify the admin sidebar items.
    inspectAndVerify() {
        adminNav.assertSidebarVisible()
        adminNav.assertTopLevelLink('content', 'Content')
        adminNav.assertTopLevelLink('structure', 'Structure')
        adminNav.assertTopLevelLink('siteStudio', 'Site Studio')
        adminNav.assertTopLevelLink('appearance', 'Appearance')
        adminNav.assertTopLevelLink('extend', 'Extend')
        adminNav.assertTopLevelLink('configuration', 'Configuration')
        adminNav.assertTopLevelLink('people', 'People')
        adminNav.assertTopLevelLink('reports', 'Reports')
        this.adminIcon.should('contain.text', 'admin')
    }

    // Verify the sidebar toggle is available in the collapsed state.
    verifySidebarToggle() {
        this.expandButton.should('be.visible')
        adminNav.assertSidebarVisible()
    }
}
const adminToolBar = new AdminToolBar();
module.exports = adminToolBar;
