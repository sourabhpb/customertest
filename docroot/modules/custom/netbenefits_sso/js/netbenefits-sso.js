/**
 * @file
 * TRS SSO module js.
 *
 */
(function ($, Drupal) {
  'use strict';
  Drupal.behaviors.ssoviewexport = {
    attach: function (context, settings) {
      $('.csv-feed').insertBefore(".view-content");
      $('.view-sso-analytics-tracking').find("a.feed-icon").removeClass("feed-icon").addClass('button button--primary').html('Export Results');
      $('.view-export-mids').find("a.feed-icon").removeClass("feed-icon").addClass('button button--primary').html('Export MIDs');
    }
  };

})(jQuery, Drupal);
