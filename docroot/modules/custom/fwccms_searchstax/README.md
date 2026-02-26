# Fidelity SearchStax (fwccms_searchstax)

Custom Drupal 10/11 module for Fidelity SearchStax integration, providing enhanced search functionality with spellcheck auto-retry, Site Studio components, and Views integration.

## Table of Contents

- [Overview](#overview)
- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Module Structure](#module-structure)
- [Configuration](#configuration)
- [Site Studio Integration](#site-studio-integration)
- [Event Subscriber (Spellcheck Auto-Retry)](#event-subscriber-spellcheck-auto-retry)
- [Views Area Handler (Spellcheck Summary)](#views-area-handler-spellcheck-summary)
- [Site Studio Custom Element](#site-studio-custom-element)
- [Troubleshooting](#troubleshooting)

---

## Overview

The `fwccms_searchstax` module extends the SearchStax/Search API Solr integration with:

1. **Automatic spellcheck retry**: When a search returns zero results, the module automatically re-executes the query using Solr's spellcheck suggestions.
2. **"Did you mean" UI**: A Views area handler displays spellcheck information with a link to search for the original (misspelled) term.
3. **Site Studio Custom Element**: Allows Site Studio builders to embed Search API Views (full view or exposed form only) within layouts.
4. **Site Studio Package**: Ships search-related components, templates, and styles.

---

## Features

| Feature | Description |
|---------|-------------|
| **Spellcheck Auto-Retry** | Automatically retries search with corrected phrase when no results found |
| **"Search instead for" Link** | Displays original search term link when spellcheck was applied |
| **Site Studio Custom Element** | Renders Search API Views or just the exposed filter form |
| **Configurable Items Per Page** | Override view pager from Site Studio element settings |
| **Form Action Path** | Custom redirect URL for exposed form submission |
| **Site Studio Package** | Pre-built search components/templates/styles |

---

## Requirements

- **Drupal**: 10.x or 11.x
- **PHP**: 8.1+
- **Required modules** (declared in `fwccms_searchstax.info.yml`):
  - `views`
  - `better_exposed_filters`
  - `search_api`
  - `search_api_solr`
  - `search_api_autocomplete`
  - `search_api_solr_autocomplete`
  - `cohesion_elements` (Site Studio)
  - `searchstax`

---

## Installation

1. **Enable the module:**

```bash
drush en fwccms_searchstax -y
```

2. **Clear caches:**

```bash
drush cr
```

3. **Import Site Studio package:**

```bash
# Use dx8:* or cohesion:* depending on your Site Studio version
drush dx8:import
drush dx8:rebuild
drush cr
```

---

## Module Structure

```
fwccms_searchstax/
├── fwccms_searchstax.info.yml      # Module definition and dependencies
├── fwccms_searchstax.services.yml  # Service definitions (event subscriber, logger)
├── fwccms_searchstax.views.inc     # Views hook implementations
├── README.md                       # This file
│
├── config/
│   ├── optional/                   # Optional Drupal config (installed if missing)
│   │   ├── search_api.server.searchstax_server.yml
│   │   ├── search_api.index.content.yml
│   │   ├── search_api_autocomplete.search.search.yml
│   │   └── views.view.search.yml
│   │
│   └── site_studio/
│       ├── site_studio.packages.yml           # Package registration
│       └── search_component/                  # Site Studio package contents
│           ├── cohesion_custom_styles.*.yml   # Custom styles
│           ├── cohesion_elements.*.yml        # Components
│           └── *.svg                          # Icons
│
├── src/
│   ├── EventSubscriber/
│   │   └── SearchSubscriber.php               # Spellcheck auto-retry logic
│   │
│   └── Plugin/
│       ├── CustomElement/
│       │   └── SearchViewElement.php          # Site Studio custom element
│       │
│       └── views/
│           └── area/
│               └── FwccmsSearchstaxSpellcheck.php  # Views area handler
│
└── tests/
    └── src/├── Kernel/
        └── Unit/
```

---

## Configuration

### Optional Drupal Config

Config files in `config/optional/` are only installed when:
- They don't already exist in active configuration
- All their dependencies are met

This prevents installation failures on sites that already have these configs.

### Site Studio Package

The Site Studio package is registered in `config/site_studio/site_studio.packages.yml`:

```yaml
-
  type: default_module_package
  source:
    module_name: fwccms_searchstax
    path: config/site_studio/search_component
  options:
    extra-validation: true
```

---

## Site Studio Integration

### Importing the Package

```bash
# Variant A (older Site Studio)
drush dx8:import
drush dx8:rebuild

# Variant B (newer Site Studio)
drush cohesion:import
drush cohesion:rebuild

# Always finish with cache rebuild
drush cr
```

### ddev Example

```bash
ddev drush --uri=https://your-site.ddev.site dx8:import
ddev drush --uri=https://your-site.ddev.site dx8:rebuild
ddev drush --uri=https://your-site.ddev.site cr
```

---

## Event Subscriber (Spellcheck Auto-Retry)

**Class:** `Drupal\fwccms_searchstax\EventSubscriber\SearchSubscriber`

**Purpose:** Automatically retries search queries with spellcheck-corrected terms when no results are found.

### How It Works

1. Listens to `PostExtractResultsEvent` from Search API Solr
2. If result count is 0 and not already a retry:
  - Extracts spellcheck suggestions from Solr response
  - Builds corrected phrase (prefers collation, falls back to individual term corrections)
  - Re-executes query with corrected phrase
  - Populates original result set with new results
  - Stores metadata for UI display (`searchstax_spellchecked`)

---

## Views Area Handler (Spellcheck Summary)

**Class:** `Drupal\fwccms_searchstax\Plugin\views\area\FwccmsSearchstaxSpellcheck`

**Plugin ID:** `fwccms_searchstax_spellcheck`

### Purpose

Displays a summary of search results with spellcheck information:

- **Without spellcheck:** "Showing 1 - 10 of 100 results for 'original term'."
- **With spellcheck:** "Showing 1 - 10 of 100 results for 'corrected term'. Search instead for \[original term\]"

### Usage

1. Edit your Search API View
2. Add an **Area** (Header or Footer)
3. Select **Fidelity SearchStax Spellcheck summary**
4. Configure as needed

### Features

- Detects exposed fulltext filter key automatically
- Generates "Search instead for" link that bypasses spellcheck retry
- Escapes all user input for security

---

## Site Studio Custom Element

**Class:** `Drupal\fwccms_searchstax\Plugin\CustomElement\SearchViewElement`

**Element ID:** `fwccms_searchstax_view_element`

**Label:** "Search View (Block Display)"

### Purpose

Allows Site Studio builders to embed Search API Views within Site Studio layouts.

### Configuration Fields

| Field | Type | Description |
|-------|------|-------------|
| **Drupal View (Block display)** | Select | Dropdown of enabled Search API Views with block displays (format: `view_id:display_id`) |
| **Items per page** | Textfield | Overrides the view's default pager size |
| **View display type** | Select | `fullview` (renders full view) or `form` (renders only exposed filters) |
| **Form redirect URL** | Textfield | Internal path for form action when `view_type=form` |

### View Type Options

- **Full view (`fullview`):** Renders the complete view output including results and pager
- **Only Exposed Form (`form`):** Renders only the exposed filters form with custom action path

### Form Action Path Safety

The element normalizes user-entered paths to prevent `InvalidArgumentException`:
- Empty input → `/`
- Missing leading slash → automatically prepended
- Supports `/`, `?`, and `#` prefixes

### Dropdown Filtering

The View dropdown only includes:
- Enabled views
- Views using Search API index as base table (`search_api_index_*`)
- Block displays only

---

## Troubleshooting

### Site Studio Package Not Importing

1. Verify package directory exists:
```bash
ls -la docroot/modules/custom/fwccms_searchstax/config/site_studio/search_component
```

2. Check `site_studio.packages.yml` path is correct

3. Run import with verbosity:
```bash
drush -vvv dx8:import
```

### Spellcheck Not Working

1. Verify Solr spellcheck component is enabled in your Solr config
2. Check SearchStax server configuration
3. Review logs for errors:
```bash
drush ws --type=fwccms_searchstax
```

### InvalidArgumentException on Form Action

If you see `Url::fromUserInput()` errors, ensure the Form redirect URL:
- Starts with `/`, `?`, or `#`
- Is a valid internal path

### Config Already Exists Error

If you see "Unable to install... already exist in active configuration":
- This is expected for optional config
- Drupal skips configs that already exist
- No action needed

---

## Development

### Running Tests

```bash
# Unit tests
vendor/bin/phpunit docroot/modules/custom/fwccms_searchstax/tests/src/Unit/

# Kernel tests
vendor/bin/phpunit docroot/modules/custom/fwccms_searchstax/tests/src/Kernel/
```

### Logging

The module uses a dedicated logger channel:

```php
$this->logger->error('Error message');
```

View logs:
```bash
drush ws --type=fwccms_searchstax
```
