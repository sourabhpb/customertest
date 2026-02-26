#!/bin/bash

## Description: Creates the required config files for multisite.
## Usage: multisite-init
## Example: ddev multisite-init

# Checking and creating multisite config file
multisite_config=".ddev/config.multisite.yaml"
if [ ! -e "$multisite_config" ]; then
    touch "$multisite_config"
    # Append content to the file
    echo "additional_hostnames:" >> "$multisite_config"
fi

# Checking and creating sites.ddev.php config file
sites_config="docroot/sites/sites.ddev.php"
if [ ! -e "$sites_config" ]; then
    touch "$sites_config"
    # Append content to the file
    echo "<?php" >> "$sites_config"
fi
