// Login to ACMS as admin.
beforeEach("Login", () => {
    // Login Url.
    cy.visit(Cypress.expose('loginUrl'), {
        auth: {
            username: Cypress.config().browserUname,
            password: Cypress.config().browserPassword
        }})
    cy.get('input[id="edit-name"]').type(Cypress.config().adminUser)
    cy.get('input[id="edit-pass"]').type(Cypress.config().adminPassword)
    cy.get('input[id="edit-submit"]').click()
})
