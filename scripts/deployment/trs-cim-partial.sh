#!/bin/bash
#
# trs-cim-partial.sh
#
# Partially import trs snapshot component updates.
#
# Usage: trs-cim-partial.sh env

# Map the script inputs to convenient names:
# Environment
ENV="$1"

# validate args
if [ "$#" != 1 ]; then
  echo "?Illegal number of parameters - must provide env"
  exit 1
fi

# validate ENV
case "$ENV" in
    "prod")
      IS_REMOTE=1
      SERVER_DIR="/home/fwccms/config_partial/trs"
      DRUSH_ALIAS="@fwccms.01live"
      DRUSH_ENV="01live"
      ;;
    "test")
      IS_REMOTE=1
      SERVER_DIR="/home/fwccms/config_partial/trs"
      DRUSH_ALIAS="@fwccms.01test"
      DRUSH_ENV="01test"
      ;;
    "dev")
      IS_REMOTE=1
      SERVER_DIR="/home/fwccms/config_partial/trs"
      DRUSH_ALIAS="@fwccms.01dev"
      DRUSH_ENV="01dev"
      ;;
    *)
      echo "Invalid environment"
      exit 1
      ;;
esac

# list out TRS sites to target
SITES=(
  trssnapshot
  equitranstrs
  maximustrs
  netbenefitstrs
  valmonttrs
)

# loop through each site and make updates
for site in ${SITES[@]}; do
  alias="@$site.$DRUSH_ENV"

  echo "Drush partial cim sync for $alias"
  drush $alias cim sync --partial --source=$SERVER_DIR -y

  echo "Cohesion rebuild for $alias"
  drush $alias cohesion:rebuild -y

done
