# Common Services Module

## Overview

The Common Services module provides custom functionality, including specific routes, permissions, services, and a REST API endpoint. This README will guide you through installation, setup, and usage of the module.

## Requirements
Drupal 9 or higher

## Installation
Place the common_services module folder into the modules/custom directory of your Drupal installation.
Navigate to Extend in the Drupal admin interface, find Common Services, and enable the module.
Run drush cr to clear the cache.

## Services
- This module registers custom services in common_services.services.yml. Modify the services if additional dependency injections are required.

## Permissions
- Permissions are managed in common_services.permissions.yml. Grant these permissions to appropriate user roles based on the functionality needed.

## REST API Endpoints
- The module includes a REST API plugin, located in src/Plugin/rest. This endpoint likely allows external systems to interact with Drupal via HTTP requests, supporting GET, POST, or other HTTP methods.
- Setting Up the REST API:
  - Enable the REST resource through /admin/config/services/rest.
  - Configure the format (e.g., JSON or XML) and permissions as required.
  - Ensure roles needing access have permissions for the REST operations.
  - To test the endpoint, use insomnia with appropriate headers and authentication.

## Usage
- The module provides a dynamic configuration form - admin/config/services/common_services
- Allows Dynamic selection of content type and fileds in common_services  configuration
- Allows Dynamic selection/mapping of JSON keys in /stockprice endpoint such as symbol, priceEffectiveDate, closePrice to their relavent fields in Drupal

## Help and Documentation
- The module includes a hook_help() implementation, which provides contextual help. To view the module help:
- Go to Admin > Help, then locate Common Services in the list. This section offers basic information on the module’s purpose and potential usage scenarios.

## Troubleshooting
- Cache Issues: Clear caches using drush cr if changes to the module files are not reflected.
- Permissions: Double-check permissions if access to routes or REST endpoints is restricted.
