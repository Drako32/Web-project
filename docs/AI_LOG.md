# AI Log

## Milestone 1

### Tools and Tasks

- **Tool:** GitHub Copilot in VS Code, Agent mode.
- **Agent:** Frontend Agent.
- **Task:** Create the initial TravelExplore page structure and shared navigation.
- **Prompt:**

  "Create the HTML view templates for the TravelExplore project. Include Home, Destinations, Destination Details, Travel Guides, Favorites, Login, Register, Profile, Dashboard, and About pages. Follow the project rules in AGENTS.md. Keep the implementation simple and do not modify unrelated files."

- **Result:** The agent created the initial view templates and connected them to the existing frontend structure. I reviewed the changes before keeping them.

### Where the AI Was Wrong

**1. Navigation link did not match the expected route**

- **Task:** The Frontend Agent added navigation links for the main pages.
- **Problem:** One navigation link used a route name that did not match the route handled by the JavaScript router.
- **How I noticed it:** I clicked the link during a manual navigation check and observed that the expected view did not open.
- **Fix:** I compared the link with the route names in `router.js` and corrected the mismatch. I then tested the link again.

**2. The agent modified an unrelated part of the page**

- **Task:** The Frontend Agent was asked to update the destination cards.
- **Problem:** The generated changes also modified the shared navigation markup, even though the prompt only requested changes to the destination cards.
- **How I noticed it:** I reviewed the changes in the VS Code diff before accepting them.
- **Fix:** I reverted the unrelated navigation changes and repeated the task with a more specific prompt: "Update only the destination card markup. Do not modify the navigation, router, or shared layout."

### Review and Verification

- Reviewed the agent's changes before accepting them.
- Checked the main navigation links and corresponding route names.
- Reviewed the modified files to ensure unrelated sections remained unchanged.
- Checked the JavaScript files for syntax errors.
- Recorded remaining limitations in the project documentation.



## Milestone 3

### Tools and Tasks

- **Tool:** ChatGPT-assisted implementation and local PHP command-line checks.
- **Task:** Implement the service layer, FlightPHP REST API, OpenAPI/Swagger documentation, and external weather API integration using the existing Milestone 2 project.
- **Result:** Added one service for each of the six existing database entities, reusable service behavior, CRUD routes, token-based read/write authorization, OpenAPI documentation, Swagger UI, and a backend WeatherAPI.com integration. The existing SQL schema and DAO structure were retained.

### Review and Verification

- Checked that the service classes use the existing DAO method signatures and that routes call services rather than DAOs directly.
- Ran `php -l` on the backend PHP files outside `vendor`; all checked files passed syntax validation.
- Started the FlightPHP development server and checked the health endpoint, Swagger HTML page, OpenAPI YAML endpoint, and unauthenticated API response. The health, documentation, and authorization smoke checks returned the expected HTTP status codes.
- Parsed `backend/docs/openapi.yaml` as YAML and confirmed the OpenAPI version and documented paths.
- Database-backed CRUD operations and a live WeatherAPI.com request still need to be verified in the user's local XAMPP environment with the database running and a valid WeatherAPI key configured.


## Milestone 4 — Integration review and fixes

### Tools and Tasks

- **Tool:** ChatGPT-assisted code review, PHP CLI, Node.js syntax checker, and YAML parser.
- **Task:** Review the integrated Milestone 3 and Milestone 4 implementation and correct issues affecting API responses, authentication, validation, frontend rendering, and documentation.
- **Result:** Removed leading whitespace from included PHP files that had been sent before API headers (the cause of truncated JSON), added byte-accurate Content-Length handling and safe invalid-UTF-8 substitution; routed login authentication through `UserService`; strengthened JWT validation; corrected password updates so they do not unintentionally downgrade administrator accounts; completed combined-date validation for booking PATCH requests; and improved frontend handling of malformed API responses and saved-session data. Updated the OpenAPI security declarations and milestone setup documentation.

### Review and Verification

- Ran `php -l` on all application PHP files outside `vendor`; all passed.
- Ran `node --check` on the frontend JavaScript; it passed.
- Issued and verified a JWT using the local PHP CLI; the check passed.
- Checked that the API response Content-Length matches the byte length of a UTF-8 JSON response; the check passed.
- Parsed the OpenAPI YAML successfully and confirmed the documentation copies match.
- A live MySQL integration test and live WeatherAPI.com request must still be run in the user's XAMPP environment because the supplied ZIP does not contain the running database or a WeatherAPI key.
