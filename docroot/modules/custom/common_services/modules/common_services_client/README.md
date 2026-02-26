# Common Services Client

This module enables a content type called "Stocks" with three fields: Symbol, Effective Date, and Stock Price. It also provides custom tokens for these fields.

## Features

- **Content Type**: Stocks
  - **Symbol**: Title field, labeled as "Symbol"
  - **Effective Date**: Date field, required
  - **Stock Price**: String field, required

- **Custom Tokens**:
  - Provides tokens for all fields of the "Stocks" content type.
  - Token format: `[commonservices:stockprice:symbol:<title>:<field_name>]`
  - Example: `[commonservices:stockprice:symbol:test:field_stock_price]`

- **Service Class**:
  - `StockTokenService` class for handling stock tokens.
  - Fetches stock nodes by title.

## Installation

1. Place the `common_services_client` module in your `modules/custom` directory.
2. Enable the module using Drush or the Drupal admin interface:
   ```sh
   drush en common_services_client
