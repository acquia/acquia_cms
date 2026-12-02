// TC-## are the qTest test case id's <reference types="cypress" />.
const adminToolBar = require("../../pages/AdminToolBar")


describe("Verify the home page and its elements", () => {
    // TC-69.
    context('Verify tool bar items - Admin sidebar', () => {
        it("verify admin sidebar and the items in admin sidebar", () => {
            adminToolBar.inspectAndVerify()
        })
    })
    // TC-70.
    context('Verify admin sidebar collapse control', () => {
        it("Verify the admin sidebar toggle is available", () => {
            adminToolBar.verifySidebarToggle()
        })
    })
})
