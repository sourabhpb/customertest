#!/bin/sh
echo "Running ACSF validation..."
vendor/bin/drush @self --include=docroot/modules/contrib/acsf/acsf_init acsf-init-verify --no-interaction --ansi
