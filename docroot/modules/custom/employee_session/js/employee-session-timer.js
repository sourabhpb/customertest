(function ($, Drupal, drupalSettings) {
  'use strict';
  Drupal.behaviors.employee_session_timer = {
    attach: function (context, settings) {
      var idleDurationSecs = settings.session_time; // X number of seconds
      var redirectUrl = settings.session_expired_url; // Redirect idle users to this URL
      var current_url = window.location.href.indexOf(redirectUrl);
      //alert(current_url);
      console.log(idleDurationSecs);
      console.log(current_url);
      console.log(redirectUrl);
      $(document).ready(function () {
        if (idleDurationSecs > 0 && current_url == '-1') {
          let idleTimeout; // variable to hold the timeout, do not modify
          const resetIdleTimeout = function () {
            // Clears the existing timeout
            if (idleTimeout) clearTimeout(idleTimeout);
            // Set a new idle timeout to load the redirectUrl after idleDurationSecs
            idleTimeout = setTimeout(() => location.href = redirectUrl, idleDurationSecs * 1000);
          };
          // Init on page load
          resetIdleTimeout();
          // Reset the idle timeout on any of the events listed below
          ['click', 'touchstart', 'mousemove'].forEach(evt => document.addEventListener(evt, resetIdleTimeout, false));
        }
      });
    }
  }
})(jQuery, Drupal, drupalSettings);
