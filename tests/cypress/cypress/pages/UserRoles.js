import utility from './Utility'
import adminNav from './AdminNav'
const testData = require("./TestData")
const passPolicy = require("./PasswordPolicy")

class UserRoles {

    // Get Add user link.
    get addUser() {
        return adminNav.label('addUser')
    }

    openAddUser() {
        return adminNav.open('addUser')
    }

    // Get Admin Checkbox.
    get adminCheckBox() {
        return cy.get("#edit-roles-administrator")
    }

    // Get email Address textbox.
    get emailAdd() {
        return cy.get("#edit-mail")
    }
    // Get userName textbox.
    get userNameTextBox() {
        return cy.get("#edit-name")
    }
    // Get passWord textbox.
    get passwordTexBox() {
        return cy.get("#edit-pass-pass1")
    }
    // Get confirm password textbox.
    get confirmPassword() {
        return cy.get("#edit-pass-pass2")
    }

    // Create admin user.
    createAdminUser() {
        this.openAddUser()
        this.adminCheckBox.check()
        cy.wait(500)
        this.emailAdd.type(testData.$person_email)
        this.userNameTextBox.type(testData.$policy_username)
        this.passwordTexBox.type(testData.$policy_password)
        this.confirmPassword.type(testData.$policy_password)
        cy.wait(2000)
        utility.save.click()
        cy.get('.messages-list .messages--status .messages__content').contains("Created a new user account for QA_User. No email has been sent")
    }

    // Delete the created admin user
    deleteCreatedUser() {
        // Deleting created user.
        passPolicy.deleteUser()
    }

}
const userRoles = new UserRoles();
module.exports = userRoles;
