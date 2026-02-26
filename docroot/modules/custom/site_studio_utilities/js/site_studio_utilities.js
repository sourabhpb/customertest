/**
 * @file
 * TRS SSO module js.
 *
 */
(function ($, Drupal) {
  'use strict';
  Drupal.behaviors.leadgenreportviewexport = {
    attach: function (context, settings) {
      $('.csv-feed').insertBefore(".view-content");
      $('.view-lead-generation-submission-report').find("a.feed-icon").removeClass("feed-icon").addClass('button button--primary').html('Export Results');
    }
  };

})(jQuery, Drupal);
