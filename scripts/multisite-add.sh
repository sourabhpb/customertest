#!/bin/bash
#
# multisite-add
#
# Adds a new multisite to your local development.
# Run this after you create new multisite in DevDesktop.
#
# Usage: multisite-add.sh SITENAME

# Exit immediately on error.
set -e

# Map the script inputs to convenient names:
# Site name
SITENAME="$1"

# config
DOCROOT="../docroot"
DEFAULTSITE="$DOCROOT/sites/default"
NEWSITE="$DOCROOT/sites/$SITENAME"
SCRIPTDIR=`pwd`

# validate args
if [ "$#" -ne 1 ]; then
  echo "?Illegal number of parameters - must provide sitename"
  exit 1
fi

# validate current directory
if [ ! -d "$DOCROOT" ]; then
    echo "?Must be run from scripts dir."
    exit 1
fi

# validate DevDesktop created sites directory
if [ ! -d "$NEWSITE" ]; then
    echo "?Please create new multisite in DevDesktop with $SITENAME prior to running this script."
    exit 1
fi

# copy default settings
echo "Copying default settings to $SITENAME"
if [ ! -d "$NEWSITE/settings" ]; then
    mkdir "$NEWSITE/settings"
fi
cp $DEFAULTSITE/settings/* "$NEWSITE/settings"
cp $DEFAULTSITE/local.drush.yml "$NEWSITE/"

# Update local.drush.yml with new site name
sed -i "" "s/acquia/$SITENAME/g" "$NEWSITE/local.drush.yml"

# Create new settings.php file
newsitesettings="$NEWSITE/settings.php"
echo "" >> "$newsitesettings"
echo "\$config_directories['sync'] = DRUPAL_ROOT . '/../config/sync/$SITENAME';" >> "$newsitesettings"

# new host entry
echo "Adding host entry. Sudo password required."
sudo sh -c "echo 127.0.0.1 $SITENAME >> /etc/hosts"
sudo sh -c "echo 127.0.0.1 $SITENAME >> /etc/pulse-hosts.bak"

# add local drush alias
echo "Creating local drush alias"
localdrush="../drush/sites/local.site.yml"
SITENAME_DRUSH=$(echo "$SITENAME" | sed "s/local.//g" | sed "s/.dd//g")
if [ ! -f "$localdrush" ]; then
    touch "$localdrush"
fi
docrootdir=${SCRIPTDIR//scripts/docroot}
echo "" >> "$localdrush"
echo "$SITENAME_DRUSH:" >> "$localdrush"
echo "  root: $docrootdir" >> "$localdrush"
echo "  uri: http://$SITENAME:8083" >> "$localdrush"
