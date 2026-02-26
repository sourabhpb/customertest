#!/bin/bash
#
# Factory Hook: post-site-duplication
#
#
# Factory Hook: post-site-duplication
#
# Run custom drush command for search and replace and cohesion commands after executing
#
# Usage: post-site-duplication.sh SITEGROUP ENVIRONMENT destDB destinationDomain sourceDB

SITEGROUP="$1"
ENVIRONMENT="$2"
destDB="$3"
destinationDomain="$4"
sourceDB="$5"

echo "Sitegroup: $SITEGROUP"
echo "Environment: $ENVIRONMENT"
echo "Destination Database Role: $destDB"
echo "Destination Domain: $destinationDomain"
echo "Source Database Role: $sourceDB"


# Drush executable:
drush="/mnt/www/html/$SITEGROUP.$ENVIRONMENT/vendor/bin/drush"

# Search and Replace DB identifier in content.
$drush -r /mnt/www/html/$SITEGROUP.$ENVIRONMENT/docroot -l $destinationDomain update-database-id $sourceDB $destDB

# Rebuild cohesion.
$drush -r /mnt/www/html/$SITEGROUP.$ENVIRONMENT/docroot -l $destinationDomain cohesion:rebuild

# Import cohesion.
$drush -r /mnt/www/html/$SITEGROUP.$ENVIRONMENT/docroot -l $destinationDomain cohesion:import

# Clear the cache.
$drush -r /mnt/www/html/$SITEGROUP.$ENVIRONMENT/docroot -l $destinationDomain cache:rebuild

set +v

exit
