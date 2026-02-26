# Headless CMS

**Headless CMS** is a custom Drupal module that extends the headless features using custom code.

## Featues

- Adds a **taxonomy term dropdwon** to the Search API Index configuration
- Stores the selected taxonomy term ('client_tid') per index
- Filters content dynamically **during indexing**, ensuring only content tagged with selected client taxonomy is indexed.
- Logs key actions uisng Drupal logger service for debugging
