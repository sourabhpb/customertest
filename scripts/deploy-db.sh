#!/bin/bash
#
# deploy-db
#
# Deploy a database from test to prod.
#
# Usage: ./deploy-db.sh SITE

# Exit immediately on error.
set -e

# Map the script inputs to convenient names:
# Environment
SITE="$1"

# config
DOCROOT="../docroot"
BACKUP_DIR="../db_backups"
DT=`date '+%Y%m%d'`

# validate args
if [ "$#" != 1 ]; then
  echo "?Illegal number of parameters - must provide env"
  exit 1
fi

# validate current directory
if [ ! \( -d $DOCROOT \) ]; then
    echo "?Must be run from scripts dir."
    exit 1
fi

# validate site exists
site=`drush @fwccms.01live acsf-tools:list --fields=domains | grep " $SITE.fwccms.acsitefactory.com" | cut -d ':' -f2 | awk '{$1=$1};1'`
if [ "$site" == "" ]; then
  echo "?Site $SITE does not exist"
  exit 1
fi

# site found - start db deployment
echo "Site found: $site"
uri_prod=$SITE.fwccms.acsitefactory.com
uri_test=$SITE.test-fwccms.acsitefactory.com

# full prod backup of single site
echo "Full drush backup of production $SITE"
drush acsf:tools-sites-backup prod $SITE

# backup database for single site to local file system
echo "Database backup for production $SITE"
drush @fwccms.01live --uri=$uri_prod sql:dump > $BACKUP_DIR/$SITE.prod.sql

# dump test db
echo "Dumping test database for $SITE"
drush @fwccms.01test --uri=$uri_test sql:dump > $BACKUP_DIR/$SITE.test.sql

# sync test db to prod and cache rebuild
echo "Syncing test database to prod for $SITE"
drush @fwccms.01live --uri=$uri_prod sql:cli < $BACKUP_DIR/$SITE.test.sql
drush @fwccms.01live --uri=$uri_prod cr

# production config import and cach rebuild again
echo "Syncing configuration in prod"
drush @fwccms.01live --uri=$uri_prod cim --partial --source=/home/fwccms/config
drush @fwccms.01live --uri=$uri_prod cim
drush @fwccms.01live --uri=$uri_prod cr