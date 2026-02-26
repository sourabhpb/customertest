#!/bin/bash

## Description: This will delete a subsite
## Usage: delete-site
## Example: "ddev delete-site"

# Define the ANSI escape code for green and red
green='\033[0;32m'
red='\033[0;31m'
# Reset the color
reset='\033[0m'

# Function to display a spinner animation
function show_spinner() {
  local pid=$1
  local spin='-\|/'

  while kill -0 $pid 2>/dev/null; do
    printf "\r${spin:0:1}"
    spin=${spin:1}${spin:0:1}
    sleep .1
  done

  printf "\r \r" # Clear the spinner
}

local_env=ddev

# Get the aliases
aliases=$(ddev drush sa)

# Filter the aliases based on the selected environment
filtered_aliases=$(echo "$aliases" | grep -o "@[^ ]*\.$local_env")

# Check if there are any aliases for the selected environment
if [[ -z $filtered_aliases ]]; then
  echo -e "\n${red}No aliases found for the $local_env environment.${reset}"
  exit 1
fi

# Convert filtered aliases into an array
IFS=$'\n' read -rd '' -a options <<<"$filtered_aliases"

# Ask the user to select an alias
echo -e "\n${green}Please select an alias for the site you want to remove:${reset} \n"

# Display the options
for i in "${!options[@]}"; do
  echo "$((i+1))) ${options[$i]}"
done

# Read the user input
printf "\n${green}Enter the alias (number or value): ${reset}"
read input

# If the input is a number, use it as an index
if [[ $input =~ ^[0-9]+$ ]]; then
  alias=${options[$((input-1))]}
# Otherwise, use it as a value
else
  alias=$input
fi

# Check if the selected alias is valid
valid=false
for option in "${options[@]}"; do
  if [[ $alias == $option ]]; then
    valid=true
    break
  fi
done

if $valid; then
  echo -e "\n${green}You have selected the $alias alias.${reset}"
else
  echo -e "\n${red}Invalid selection. Please try again.${reset}"
fi

# Read the user input
printf "\n${green}Do you want to backup the db and files (Y/N): ${reset}"
read choice

# Convert the input to uppercase for case-insensitivity
choice=$(echo "$choice" | tr '[:lower:]' '[:upper:]')

dbname=${alias//@/}
dbname=${dbname//[^a-zA-Z0-9]/_}
file_dir=${alias//@/}
file_dir=${file_dir//.ddev/}

if [ "$choice" == "Y" ]; then

  # Get the current date and time
  current_date_time=$(date '+%Y%m%d_%H%M%S')

  # Check backup directory exists or create it
  mkdir -p "$HOME"/ddev_backups

  # Taking db backup
  echo -e "\n${green}Taking db backup 🚜 🚜 🚜 🚜${reset}"
  ddev exec mysqldump "$dbname" | gzip > "${dbname}_${current_date_time}.sql.gz"
  mv "${dbname}_${current_date_time}.sql.gz" "$HOME"/ddev_backups
  echo -e "\nDone 👍"

  # Taking files backup
  echo -e "\n${green}Taking file directory backup 🚜 🚜 🚜 🚜${reset}"
  tar -czvf "$HOME/ddev_backups/${file_dir}_files_${current_date_time}.tar.gz" "docroot/sites/${file_dir}.ddev/files" > /dev/null 2>&1 &
  pid=$! # Process Id of the previous running command
  show_spinner $pid
  if wait $pid; then
    echo -e "\nDone 👍"
    echo -e "\n${green}File directory has been backed up and removed 🕺 🕺 🕺${reset}"
  else
    echo -e "\n${red}File directory backup failed 😞"
    echo -e "Backup has failed, please backup it manually."
    echo -e "${reset}"
  fi
fi

# Function to remove a line from a file
remove_line() {
  file=$1
  pattern=$2
  sed -i.bak "/$pattern/d" "$file"
  rm "$file.bak"
}

## Removing site remains from multisite config file and sites.ddev.php
echo -e "\n${green}Removing the site from config file and sites.ddev.php 🚜 🚜 🚜 🚜${reset}"
remove_line ".ddev/config.multisite.yaml" "$file_dir"
remove_line "docroot/sites/sites.ddev.php" "${file_dir}.ddev"
echo -e "\nDone 👍"

## Removing database
echo -e "\n${green}Removing the site database 🚜 🚜 🚜 🚜${reset}"
ddev mysql -uroot -proot -hdb -e "drop schema ${dbname};"
echo -e "\nDone 👍"

## Removing subsite directory
echo -e "\n${green}Removing the subsite directory 🚜 🚜 🚜 🚜${reset}"
rm -rf "docroot/sites/${file_dir}.ddev"
echo -e "\nDone 👍"

## Removing site alias
echo -e "\n${green}Removing the site alias 🚜 🚜 🚜 🚜${reset}"
rm "drush/sites/${file_dir}.site.yml"
echo -e "\nDone 👍"

# Restarting ddev
echo -e "\n${green}Restarting DDEV.${reset}"
if ! ddev restart; then
  echo -e "\n${red}DDEV restart failed 😞"
  echo -e "Please check if Docker images are accessible or if containers are stuck."
  exit 1
fi
echo -e "\n${green}DDEV restarted successfully 👍${reset}"

echo -e "\n${green}Site ${file_dir} has been removed 🕺 🕺 🕺\n${reset}"
