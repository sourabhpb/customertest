/**
 * @file
 * interaction js.
 *
 */
(function ($, Drupal) {
  "use strict";
  
  // Avoid double-binding.
  if (window.__AA_TRACKING_BOUND__) return;
  window.__AA_TRACKING_BOUND__ = true;

  function canSend() {
    return (
      typeof window.Bootstrapper === "object" &&
      typeof window.Bootstrapper._trackAnalytics === "function"
    );
  }

  function send(payload) {
    try {
      if (!canSend() || Object.keys(payload).length === 0) return;
      window.Bootstrapper._trackAnalytics(payload);
    } catch(err) {
      _log("Error in trackanalytics " + err);
    }
  }

  // Get ALL parsed tags dynamically from drupalSettings. 
  function getFieldTags() {
    return (window.drupalSettings && window.drupalSettings.analyticsTags) ?
      window.drupalSettings.analyticsTags : {};
  }
  
  // -----------------------
  // PAGEVIEW (once)
  // -----------------------
  function firePageViewOnce() {
    if (window.__AA_PAGEVIEW_SENT__) {
      return;
    }
    window.__AA_PAGEVIEW_SENT__ = true;
    var page_payload = $.extend({}, getFieldTags());
    send(page_payload);
  }

  $(document).ready(function() {
    firePageViewOnce();
  });

  // -----------------------
  // INTERACTION (click)
  // -----------------------
  $(document).on('click', '.aa-analytics-tracking', function() {
    var raw_payload = $(this).attr('data-analytics-value');
    if (!raw_payload) {
      return;
    }
    try {
      var click_payload = JSON.parse(raw_payload);
    }
    catch(e) {
      console.warn('Invalid analytics JSON:', raw_payload);
      return;
    }
    send(click_payload);
  });

})(jQuery, Drupal);
