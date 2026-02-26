# Election Modeler

## Overview

Election Modeler is a Drupal module that provides functionality for configuring and managing election-related webforms.
It allows administrators to set up election windows, configure messages, and associate webforms with specific election
periods.

## Features

- Set open and close dates for election windows
- Configure custom messages for when the election window opens and closes
- Select and associate webforms with election periods
- Automatically schedule webforms based on configured election windows
- Store and manage election-related configuration

## Requirements

- Drupal 9.x or 10.x
- Webform module
- Webform Scheduler module

## Installation

1. Download and install the required modules:

- Webform: `composer require 'drupal/webform:^6.0'`
- Webform Scheduler: `composer require 'drupal/webform_scheduler:^2.0'`

2. Place the `election_modeler` folder in your Drupal installation's `modules/custom` directory.

3. Enable the module through the Drupal admin interface or use Drush: `drush en election_modeler`.

## Configuration

1. Navigate to Configuration > Election Modeler Settings (`/admin/config/content/election_modeler`).

2. Set the following configurations:

- Window Open Date: The date and time when the election window opens
- Window Close Date: The date and time when the election window closes
- Open Message: The message to display when the election window opens
- Close Message: The message to display when the election window closes
- Client Name: The name of the client or organization running the election
- Select Webform: Choose the webform to be used for the election
- Window Status: Shows if window is "Open" or "Close"

3. Save the configuration.

## Usage

Once configured, the module will:

- Automatically set the selected webform to "scheduled" status if the current time falls within the configured election
  window.
- Store the configuration settings and webform field information for use in other parts of your Drupal site.

You can use this information to:

- Display election status messages to users
- Control access to the election webform based on the configured dates
- Customize the display or behavior of your site during active election periods

## Troubleshooting

If you encounter issues:

1. Clear the Drupal cache
2. Ensure all required modules are installed and up to date
3. Check the Drupal logs for any error messages
