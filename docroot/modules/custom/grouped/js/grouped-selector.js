/**
 * @file
 * JavaScript's Group selector customized.
 */
(($, Drupal, once, drupalSettings) => {
  'use strict';

  Drupal.behaviors.groupSelector = {
    attach: function (context) {
      //Selected option show
      $(".grouped-selector")
        .find("option")
        .each(function () {
          let value = $(this).val();
          const activeSelector = localStorage.getItem("group-selected");
          if (activeSelector === value) {
            $(this).attr("selected", "selected");
            return false; // breaks
          }
        });

      const btn = document.querySelector('.grouped-selector-submit');

      let btnHidden = false;

      if (btn) {
        btnHidden = window.getComputedStyle(btn).display === 'none';
      }

      // Check if there's a submit button in play
        if (!btn || btnHidden) {
          // Use the selector and redirect on change
          $(".grouped-selector").on("change", function () {

            const value = $(this).val();
            if (value === "grouped-selector") {
              return false;
            }

            localStorage.setItem("group-selected", value);
            window.location.href = document.location.origin + value;
          });
        }
        else {
          //Redirect on click
          $(".grouped-selector-submit").on("click", function () {
            const value = $(".grouped-selector").val();
            if (value === "grouped-selector") {
              return false;
            }
            localStorage.setItem("group-selected", value);
            window.location.href = document.location.origin + value;
          });
        }
    }
  };
})(jQuery, Drupal, once, drupalSettings);
