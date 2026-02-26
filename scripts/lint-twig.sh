#!/bin/bash

# Run twigcs lint
vendor/bin/twigcs lint ./docroot/themes/custom --severity=warning --display=all --ruleset=FriendsOfTwig\\Twigcs\\Ruleset\\Official

# Check if twigcs failed
if [ $? -ne 0 ]; then
  echo "twigcs failed. Running twig-cs-fixer..."
  vendor/bin/twig-cs-fixer lint --fix
  exit 1  # Still fail the task so GrumPHP knows there was an issue
fi

exit 0
