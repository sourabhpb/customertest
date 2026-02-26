/**
 * @file
 * copy to click to board module js.
 *
 */
(function ($, Drupal, once) {
  'use strict';
  Drupal.behaviors.copytoclipboard = {
    attach: function (context, settings) {
      //code
      $(once('copytoclipboard', '.copytoclipboard', context)).each(function() {
        $(this).on('click', function(event) {
          let url = $(this).attr('data-unpublished-content-access-url');
          navigator.clipboard.writeText(url);

          let copied = document.getElementById("copied");
          copied.innerHTML = "Copied: To clipboard!";
        });
      });
    }
  };
})(jQuery, Drupal, once);
