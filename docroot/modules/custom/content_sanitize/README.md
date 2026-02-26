# Content Sanitize Module

## Overview
The **Content Sanitize** module is a custom Drupal 10 module that allows administrators to delete selected content types, taxonomy terms, and users via a configuration form. The sanitization process is triggered automatically after running the `drush sql-sanitize` command.

## Features
- **Configurable Deletion:** Provides a configuration form for administrators to select which content types, taxonomy vocabularies, and user roles should be deleted.
- **Automatic Sanitization:** Hooks into the `sql-sanitize` Drush command to automatically delete selected entities after the database sanitization process.
- **Structured Logging:** Uses Drupal’s logger service to log sanitization operations and errors.
- **Routing & Menu Links:** Provides a route and menu link for accessing the configuration form in the Drupal admin interface.

## Installation

### 1. Enable the Module
Run the following command:
```sh
drush en content_sanitize -y
```

### 2. Clear Cache
After installation, clear the Drupal cache:
```sh
drush cr
```

## Configuration
1. Navigate to **Admin > Configuration > System > Content Sanitize**.
2. Select the content types, taxonomy vocabularies, and user roles to delete.
3. Click **Save Configuration**.

## Usage

### Automatically via Drush
When you run:
```sh
drush sql-sanitize
```
the module’s custom sanitization logic is triggered automatically **after** the built-in sanitization processes. There is **no separate `content-sanitize:clean` command**—the deletion of entities is tied to the `sql-sanitize` command through a post-command hook.

## Developer Documentation

### Module File Structure
```
content_sanitize/
├── content_sanitize.info.yml
├── content_sanitize.services.yml
├── drush.services.yml
├── src/
│   ├── Commands/
│   │   └── ContentSanitizeDrushCommands.php
│   ├── Form/
│   │   └── ContentSanitizeConfigForm.php
│   └── Service/
│       └── ContentSanitizeService.php
├── config/
│   └── schema/
│       └── content_sanitize.schema.yml
├── content_sanitize.routing.yml
└── content_sanitize.links.menu.yml
```

### Routing
The module defines a route that displays the configuration form. The routing file (`content_sanitize.routing.yml`) is placed in the module’s root. For example:

```yaml
content_sanitize.config:
  path: '/admin/config/system/content-sanitize'
  defaults:
    _form: '\Drupal\content_sanitize\Form\ContentSanitizeConfigForm'
    _title: 'Content Sanitize'
  requirements:
    _permission: 'administer content sanitize'
```

This route makes the configuration form available under **Admin > Configuration > System > Content Sanitize**.

### Menu Link
The menu link file (`content_sanitize.links.menu.yml`) creates an entry in the administration menu for easy access to the configuration form. For example:

```yaml
content_sanitize.admin:
  title: 'Content Sanitize'
  description: 'Configure content sanitization settings.'
  parent: system.admin_config_system
  route_name: content_sanitize.config
  weight: 100
```

This menu link appears under **Administration > Configuration > System**.

### Service Registration

Ensure the services are correctly registered:

- **content_sanitize.services.yml**
  ```yaml
  services:
    content_sanitize.service:
      class: 'Drupal\content_sanitize\Service\ContentSanitizeService'
      arguments: ['@entity_type.manager', '@config.factory', '@logger.channel.content_sanitize']

    content_sanitize.drush_commands:
      class: 'Drupal\content_sanitize\Commands\ContentSanitizeDrushCommands'
      arguments: ['@content_sanitize.service']
      tags:
        - { name: 'drush.command' }
  ```

- **drush.services.yml**
  (Place this file in your module’s root directory to ensure it’s only loaded during Drush bootstrapping.)
  ```yaml
  services:
    content_sanitize.drush_commands:
      class: 'Drupal\content_sanitize\Commands\ContentSanitizeDrushCommands'
      arguments: ['@content_sanitize.service']
      tags:
        - { name: 'drush.command' }
  ```

### Drush Integration
The Drush command class is located in `src/Commands/ContentSanitizeDrushCommands.php` and implements the `SanitizePluginInterface`. It uses a post-command hook to trigger the sanitization service automatically after `drush sql-sanitize` completes. For example, the class includes:
- A **plugin definition** via `getPluginDefinition()`.
- A **post-command hook** that invokes the `sanitize()` method.
- A **confirmation hook** that supplies a confirmation message for the `sql-sanitize` command.

### Configuration Form
The configuration form is located in `src/Form/ContentSanitizeConfigForm.php`. It allows administrators to select which content types, taxonomy vocabularies, and user roles should be deleted. The form saves the selections into the module’s configuration as defined in `config/schema/content_sanitize.schema.yml`.

## Debugging & Troubleshooting

1. **Drush Command Not Appearing / Hook Not Triggered:**
  - Ensure the Drush command file is located in the correct directory (`src/Commands/`).
  - Verify the namespace matches your file location (e.g., `namespace Drupal\content_sanitize\Commands;`).
  - Check that your drush service is registered by running:
    ```sh
    drush php:eval 'var_dump(\Drupal::service("content_sanitize.drush_commands"));'
    ```
  - Clear caches:
    ```sh
    drush cr
    drush cache:clear drush
    ```
  - Run with verbosity:
    ```sh
    drush -vvv sql:sanitize
    ```
    Look for your custom confirmation message and log output.

2. **Service Not Recognized:**
  - Verify your service definitions in both `content_sanitize.services.yml` and `drush.services.yml` are correct.
  - Use:
    ```sh
    drush php:eval 'var_dump(\Drupal::service("content_sanitize.service"));'
    ```
    to check if the service is properly instantiated.

3. **Reinstalling the Module:**
  - If configuration issues persist, try uninstalling and re-enabling the module:
    ```sh
    drush pm:uninstall content_sanitize -y
    drush en content_sanitize -y
    ```
