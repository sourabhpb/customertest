Client Utilities
================

Description
-----------
Client Utilities is a custom module designed to provide a configuration form for managing client-related settings. It includes:
- A dropdown field for selecting content type.
- AJAX callback to update the client URL and e-review fields dropdown based on the selected content type.
- A dropdown field for selecting the client URL field.
- A dropdown field for selecting the e-review number field.
- Logic to retrieve the e-review number based on the client URL.

Installation
------------
To install the Client Utilities module, follow these steps:
1. Download the module files and place them in the `modules/custom` directory of your Drupal installation.
2. Enable the module through the Drupal admin interface or using Drush: drush en client_utilities

Usage
-----
1. Navigate to the configuration form at `/admin/config/services/client_utilities`.
2. Select the desired content type from the dropdown.
3. The client URL and e-review fields dropdown will be updated based on the selected content type.
4. Select the appropriate client URL field and e-review number field.
5. The module will fetch the configured values and retrieve the e-review number based on the client URL.

Utility Function
----------------
The module includes a utility function `geteReviewNumber` which:
- Fetches the current base URL.
- Performs an entity query to fetch the relevant node of type client on-boarding form.
- Retrieves the e-review number from the fetched node.
