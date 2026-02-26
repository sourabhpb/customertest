#!/bin/bash
#
# site-access.sh
#
# Block site access for all site factory sites.
#
# Usage: ./site-access.sh <username> <env>
#   - <username> is comma separated list of accounts
#   - <env> is "prod" "test" or "dev" and maps to site factory environment
#   - Example: ./site-access.sh user1,user2 prod

# validate args
if [ "$#" != 2 ]; then
  echo "?Illegal number of parameters - must provide username and env"
  exit 1
fi

# Map the script inputs to convenient names:
USERNAME="$1"
ENV="$2"

# validate ENV
case "$ENV" in
    "prod")
      DRUSH_ALIAS="@fwccms.01live"
      ;;
    "test")
      DRUSH_ALIAS="@fwccms.01test"
      ;;
    "dev")
      DRUSH_ALIAS="@fwccms.01dev"
      ;;
    *)
      echo "Invalid environment"
      exit 1
      ;;
esac

# get all sites in remote
sites=$(drush -Dssh.tty=0 $DRUSH_ALIAS acsf-tools-list --fields=domains | grep 'fwccms' | cut -d ':' -f2)

for site in $sites;
do
  name=$(echo "$site" | cut -d '.' -f1)
  echo "Now blocking access for $USERNAME in $ENV environment for site: $name"
  drush $DRUSH_ALIAS --uri="$site" user:block "$USERNAME" -y
done
