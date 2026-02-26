#!/bin/bash
#
# config-import-partial
#
# Copy split config to server to update config split.
# This is done prior to code deployment.
#
# Usage: config-import-partial.sh ENV

# Exit immediately on error.
set -e


# Map the script inputs to convenient names:
# Environment
ENV="$1"

# config
CONFIG_DIR="../config"
FILE_PATTERN="config_*.yml"

# validate args
if [ "$#" != 1 ]; then
  echo "?Illegal number of parameters - must provide env"
  exit 1
fi

# validate current directory
if [ ! \( -d $CONFIG_DIR \) ]; then
    echo "?Must be run from scripts dir."
    exit 1
fi

# validate ENV
case "$ENV" in
    "prod")
      IS_REMOTE=1
      SERVER="fwccms.01live@web-4145.enterprise-g1.hosting.acquia.com"
      SERVER_DIR="/home/fwccms/config"
      DRUSH_ALIAS="@fwccms.01live"
      SPLIT_DIR="$CONFIG_DIR/envs/prod"
      ;;
    "test")
      IS_REMOTE=1
      SERVER="fwccms.01test@staging-4147.enterprise-g1.hosting.acquia.com"
      SERVER_DIR="/home/fwccms/config"
      DRUSH_ALIAS="@fwccms.01test"
      SPLIT_DIR="$CONFIG_DIR/envs/stage"
      ;;
    "dev")
      IS_REMOTE=1
      SERVER="fwccms.01dev@staging-4147.enterprise-g1.hosting.acquia.com"
      SERVER_DIR="/home/fwccms/config"
      DRUSH_ALIAS="@fwccms.01dev"
      SPLIT_DIR="$CONFIG_DIR/envs/dev"
      ;;
    "local")
      IS_REMOTE=0
      SPLIT_DIR="$CONFIG_DIR/envs/local"
      ;;
    *)
      echo "Invalid environment"
      exit 1
      ;;
esac


if [ $IS_REMOTE == 1 ]; then
  # delete any config files on server
  echo "Removing old config files from server"
  ssh $SERVER "rm -f $SERVER_DIR/$FILE_PATTERN"

  # copy files to server
  echo "Copying new config files to server"
  for file in $CONFIG_DIR/default/$FILE_PATTERN; do scp $file $SERVER:$SERVER_DIR; done
  for file in $SPLIT_DIR/$FILE_PATTERN; do scp $file $SERVER:$SERVER_DIR; done

  # import partial config on server
  echo "Importing partial config files"
  drush $DRUSH_ALIAS sfml "cim --partial --source=$SERVER_DIR"
else
  # create or empty temp dir for partial config
  tempdir="$CONFIG_DIR/temp"
  if [ ! \( -d $tempdir \) ]; then
    mkdir $tempdir
  else
    rm -f $tempdir/*.yml
  fi

  # copy config to tempdir
  cp $CONFIG_DIR/default/$FILE_PATTERN $tempdir
  cp $SPLIT_DIR/$FILE_PATTERN $tempdir

  # get local drush aliases
  aliases=`drush sa --format=list | grep '^@local'`

  # import partial config for all aliases
  for alias in $aliases
  do
    echo "Importing for: $alias"
    drush $alias cim sync -y --partial --source=$tempdir
  done

  # clean up
  rm -rf $tempdir
fi
