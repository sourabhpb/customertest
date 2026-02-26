#!/bin/bash
#
# trs-config-update
#
# Copy split config to server to update config split.
# This is done prior to code deployment.
#
# Usage: trs-config-update.sh SITE ENV

# Exit immediately on error.
set -e


# Map the script inputs to convenient names:
# Environment
SITE="$1"
ENV="$2"

# validate args
if [ "$#" != 2 ]; then
  echo "?Illegal number of parameters - must provide SITE and ENV"
  exit 1
fi

MODULE_NAME="trs_api_proxy.settings"

ENV_FILE="../web-components/default.env"

# validate ENV
case "$ENV" in
    "prod")
      IS_REMOTE=1
      DRUSH_ALIAS="@$SITE.01live"
      PPT_API_ENDPOINT="https://api-live.fidelity.com/total-rewards/v1"
      SSO_LOGIN_URL="https://login.fidelity.com/ftgw/Fas/Fidelity/NBPartSSO/OutboundSSOOIDC/authorize?scope=openid&response_type=code&pfidpadapterid=FidelityHeaderAdapterForOAuth&redirect_uri=https://trs-sso.fidelitymicrosite.com&client_id=P01_TRS_AP136796_PROD"
      ENABLE_TESTING="0"
      PPT_TESTING_API_ENDPOINT="''"
      OAUTH_CLIENT_ID="''"
      OAUTH_CLIENT_SECRET="''"
      DISP_DEBUG="0"
      IS_LOCAL="0"
      ;;
    "test")
      if [ ! -f "$ENV_FILE" ]; then
        echo "$ENV_FILE does not exist."
        exit 1
      fi
      IS_REMOTE=1
      DRUSH_ALIAS="@$SITE.01test"
      PPT_API_ENDPOINT="https://api-stage.fidelity.com/total-rewards/v1"
      SSO_LOGIN_URL="''"
      ENABLE_TESTING="1"
      PPT_TESTING_API_ENDPOINT="https://pcscqa.fidelity.com/public/consultingportal/total-rewards/v1"
      OAUTH_CLIENT_ID=$(grep "^client_id" $ENV_FILE | cut -d'=' -f2-)
      OAUTH_CLIENT_SECRET=$(grep "^client_secret" $ENV_FILE | cut -d'=' -f2-)
      DISP_DEBUG="0"
      IS_LOCAL="0"
      ;;
    "dev")
      IS_REMOTE=1
      DRUSH_ALIAS="@$SITE.01dev"
      PPT_API_ENDPOINT="https://api-stage.fidelity.com/total-rewards/v1"
      SSO_LOGIN_URL="''"
      ENABLE_TESTING="1"
      PPT_TESTING_API_ENDPOINT="https://pcscqa.fidelity.com/public/consultingportal/total-rewards/v1"
      OAUTH_CLIENT_ID="''"
      OAUTH_CLIENT_SECRET="''"
      DISP_DEBUG="0"
      IS_LOCAL="0"
      ;;
    "local")
      if [ ! -f "$ENV_FILE" ]; then
        echo "$ENV_FILE does not exist."
        exit 1
      fi
      IS_REMOTE=0
      DRUSH_ALIAS="@local.$SITE"
      PPT_API_ENDPOINT="https://api-stage.fidelity.com/total-rewards/v1"
      SSO_LOGIN_URL="''"
      ENABLE_TESTING="1"
      PPT_TESTING_API_ENDPOINT="https://pcscqa.fidelity.com/public/consultingportal/total-rewards/v1"
      OAUTH_CLIENT_ID=$(grep "^client_id" $ENV_FILE | cut -d'=' -f2-)
      OAUTH_CLIENT_SECRET=$(grep "^client_secret" $ENV_FILE | cut -d'=' -f2-)
      DISP_DEBUG="0"
      IS_LOCAL="1"
      ;;
    *)
      echo "Invalid environment"
      exit 1
      ;;
esac

# ppt endpoint
drush $DRUSH_ALIAS cset -y $MODULE_NAME participant_endpoint $PPT_API_ENDPOINT --input-format=yaml

# sso login url
drush $DRUSH_ALIAS cset -y $MODULE_NAME sso_login_url $SSO_LOGIN_URL --input-format=yaml

# api testing enabled
drush $DRUSH_ALIAS cset -y $MODULE_NAME testing_checkbox $ENABLE_TESTING --input-format=yaml

# api testing endpoint
drush $DRUSH_ALIAS cset -y $MODULE_NAME test_participant_endpoint $PPT_TESTING_API_ENDPOINT --input-format=yaml

# oauth client id
drush $DRUSH_ALIAS cset -y $MODULE_NAME client_id $OAUTH_CLIENT_ID --input-format=yaml

# oauth client secret
drush $DRUSH_ALIAS cset -y $MODULE_NAME client_secret $OAUTH_CLIENT_SECRET --input-format=yaml

# debug
drush $DRUSH_ALIAS cset -y $MODULE_NAME debug_checkbox $DISP_DEBUG --input-format=yaml

# local
drush $DRUSH_ALIAS cset -y $MODULE_NAME local_checkbox $IS_LOCAL --input-format=yaml

echo "Rebuilding cache..."
drush $DRUSH_ALIAS cr
