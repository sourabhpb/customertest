#!/bin/bash

## Description: Check ddev version and pull the images
## Usage: initial-setup
## Example: "ddev initial-setup"

# Define DDEV version
ddev_version='v1.24.6'

# Function to check current DDEV version
check_ddev_version() {
    current_version=$(ddev --version | awk '{print $3}')
    echo "Current DDEV version: $current_version"
}

# Function to update DDEV using the provided script
update_ddev() {
    echo "Updating DDEV to version $ddev_version..."
    curl -fsSL https://ddev.com/install.sh | bash -s $ddev_version
    echo "DDEV updated to $ddev_version"
}

# Check current DDEV version
check_ddev_version

# Compare versions and update if necessary
if [ "$current_version" != "$ddev_version" ]; then
    update_ddev
else
    echo "DDEV is already up to date."
fi

#Update docker-compose
ddev version

#Login into fcr registry
docker login fcr.fmr.com

#Pull ddev images from fcr registry
#DDEV webserver
docker pull fcr.fmr.com/ddev/ddev-webserver:$ddev_version
docker image tag fcr.fmr.com/ddev/ddev-webserver:$ddev_version ddev/ddev-webserver:$ddev_version
#DDEV mysql server
docker pull fcr.fmr.com/ddev/ddev-dbserver-mysql-5.7:$ddev_version
docker image tag fcr.fmr.com/ddev/ddev-dbserver-mysql-5.7:$ddev_version ddev/ddev-dbserver-mysql-5.7:$ddev_version
#DDEV SSH Agent
docker pull fcr.fmr.com/ddev/ddev-ssh-agent:$ddev_version
docker image tag fcr.fmr.com/ddev/ddev-ssh-agent:$ddev_version ddev/ddev-ssh-agent:$ddev_version-built
#DDEV traefik router
docker pull fcr.fmr.com/ddev/ddev-traefik-router:$ddev_version
docker image tag fcr.fmr.com/ddev/ddev-traefik-router:$ddev_version ddev/ddev-traefik-router:$ddev_version
#DDEV traefik router
docker pull fcr.fmr.com/solr:8
docker image tag fcr.fmr.com/solr:8 solr:8
#Busybox
docker pull fcr.fmr.com/busybox:stable
docker image tag fcr.fmr.com/busybox:stable busybox:stable
