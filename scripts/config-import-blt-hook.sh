#!/bin/bash
#
# config-import-blt-hook
#
# Hook for BLT config import.
# Partially imports config split and config ignore.
#
# Usage: config-import-blt-hook.sh SITE

# Exit immediately on error.
set -e


# Map the script inputs to convenient names:
# SITE
SITE="$1"

# config
CONFIG_DIR="../config"
FILE_PATTERN="config_ignore*.yml"

# validate args
if [ "$#" != 1 ]; then
  echo "?Illegal number of parameters - must provide site"
  exit 1
fi

# validate current directory
if [ ! \( -d $CONFIG_DIR \) ]; then
    echo "?Must be run from scripts dir."
    exit 1
fi

# validate ENV
case "$AH_SITE_ENVIRONMENT" in
    "01live")
      ENV="PROD"
      SPLIT_DIR="$CONFIG_DIR/envs/prod"
      ;;
    "01test")
      ENV="TEST"
      SPLIT_DIR="$CONFIG_DIR/envs/stage"
      ;;
    "01dev")
      ENV="DEV"
      SPLIT_DIR="$CONFIG_DIR/envs/dev"
      ;;
    *)
      ENV="LOCAL"
      SPLIT_DIR="$CONFIG_DIR/envs/local"
      ;;
esac

echo "Updating $ENV config ignores..."

# create or empty temp dir for partial config
tempdir="$CONFIG_DIR/temp"
if [ ! \( -d $tempdir \) ]; then
  mkdir $tempdir
else
  rm -f $tempdir/*.yml
fi

# copy config to tempdir
if [ -f $CONFIG_DIR/default/$FILE_PATTERN ]; then
  cp $CONFIG_DIR/default/$FILE_PATTERN $tempdir
fi

if [ -f $SPLIT_DIR/$FILE_PATTERN ]; then
  cp $SPLIT_DIR/$FILE_PATTERN $tempdir
fi

DRUSH="../vendor/bin/drush"

$DRUSH @self config-import sync -y --partial --source=$tempdir --uri=$SITE --no-interaction --ansi

rm -rf $tempdir

echo "DONE!"