#!/bin/bash
#
# backup-all-dbs
#
# Backup all databases in environment.
# NOTE:
#   This creates database backups on your local computer and takes longer to run.
#   For faster execution use drush acsf-tools:
#     - FULL backup (files, etc.): drush acsf:tools-sites-backup [env] [site:all]
#     - DB backup: drush @fwccms.[env] acsf-tools:dump
#
# Usage: ./backup-all-dbs.sh ENV

# Exit immediately on error.
set -e

# Map the script inputs to convenient names:
# Environment
ENV="$1"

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

# validate ENV
case "$ENV" in
    "prod")
      IS_REMOTE=1
      DRUSH_ALIAS="@fwccms.01live"
      ;;
    "test")
      IS_REMOTE=1
      DRUSH_ALIAS="@fwccms.01test"
      ;;
    "dev")
      IS_REMOTE=1
      DRUSH_ALIAS="@fwccms.01dev"
      ;;
    "local")
      IS_REMOTE=0
      ;;
    *)
      echo "Invalid environment"
      exit 1
      ;;
esac

# create backup dir if it doesn't exist
if [ ! \( -d $BACKUP_DIR \) ]; then
    mkdir $BACKUP_DIR
fi

if [ $IS_REMOTE == 1 ]; then
  # get all sites in remote
  sites=`drush $DRUSH_ALIAS acsf-tools:list --fields=domains | grep 'fwccms' | cut -d ':' -f2`

  # backup
  for site in $sites;
  do
    name=`echo $site | cut -d '.' -f1`
    echo "Now backing up $ENV database for: $name"
    drush $DRUSH_ALIAS --uri=$site sql:dump > $BACKUP_DIR/$name-$ENV-$DT.sql
  done
else
  # get local drush aliases
  aliases=`drush sa --format=list | grep '^@local'`

  # import partial config for all aliases
  for alias in $aliases
  do
    name=`echo $alias | cut -d '.' -f2`
    echo "Now backing up $ENV database for: $name"
    drush $alias sql:dump > $BACKUP_DIR/$name-$ENV-$DT.sql
  done
fi