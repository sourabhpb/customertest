#!/bin/bash

# Description: This script will be executed after staging a factory down to a non-production environment.
# It runs drush sql:sanitize to sanitize the database and custom content sanitization.

# Capture parameters
SITEGROUP="$1"
ENVIRONMENT="$2"
destDB="$3"
destinationDomain="$4"
sourceDB="$5"

# Echo parameters for verification
echo "Sitegroup: $SITEGROUP"
echo "Environment: $ENVIRONMENT"
echo "Destination Database Role: $destDB"
echo "Destination Domain: $destinationDomain"
echo "Source Database Role: $sourceDB"

# Drush executable path
drush="/mnt/www/html/$SITEGROUP.$ENVIRONMENT/vendor/bin/drush"

# Ensure the script exits if any command fails
set -e

# Run drush sql:sanitize
$drush -r /mnt/www/html/$SITEGROUP.$ENVIRONMENT/docroot -l $destinationDomain sql:sanitize -y --ignored-roles=administrator

# Print a message indicating the command has been executed
echo "Database sanitized successfully."

# Disable verbose mode
set +v

exit 0
