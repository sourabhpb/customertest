(function ($) {
  Drupal.behaviors.webformActions = {
    attach: function (context, settings) {
      // Enable the webform actions once the page is fully loaded
      $(window).on('load', function() {
        $('#edit-actions').css('display', 'block');
      });
    }
  };

  $(document).ready(function () {
    // Remove rows from with empty fields
    $('.coh-style-hide-data').remove();

    if ($('.merck-inputs').length) {
      var validateInput = function ($inputField, maxValue, errorLabelId) {
        if ($inputField.length) {
          var inputValue = $inputField.val().replace(/[$,]/g, '');
          var $errorLabel = '#' + errorLabelId;
          if (isNaN(inputValue) || inputValue > maxValue) {
            $inputField.removeClass('valid').addClass('custom-error');
            if (!$($errorLabel).length) {
              $inputField.after('<label id="' + errorLabelId + '" class="custom-error">Enter a value not exceeding ' + maxValue + '.</label>');
            }
            $($errorLabel).show();
          } else {
            $inputField.removeClass('custom-error').addClass('valid');
            $($errorLabel).hide();
          }
        } else {
          console.log('Element ' + $inputField.selector + ' not found');
        }
      };

      var basePay = $('#edit-base-pay');
      var targetEquityAward = $('#edit-annual-target-equity-award');
      var targetSalesBonus = $('#edit-annual-target-sales-bonus');
      var signOnEquityAward = $('#edit-sign-on-equity-award');

      var validateBasePay = function () {
        validateInput(basePay, 10000000, 'base-pay-error');
      };

      var validateTargetEquityAward = function () {
        validateInput(targetEquityAward, 10000000, 'target-equity-award-error');
      };

      var validateTargetSalesBonus = function () {
        validateInput(targetSalesBonus, 10000000, 'target-sales-bonus-error');
      };

      var validateSignOnEquityAward = function () {
        validateInput(signOnEquityAward, 10000000, 'signon-equity-award-error');
      };

      // Validate input when clicking outside the input field
      $(document).click(function (event) {
        if (!$(event.target).is(basePay)) {
          validateBasePay();
        }
        if (!$(event.target).is(targetEquityAward)) {
          validateTargetEquityAward();
        }
        if (!$(event.target).is(targetSalesBonus)) {
          validateTargetSalesBonus();
        }
        if (!$(event.target).is(signOnEquityAward)) {
          validateSignOnEquityAward();
        }
      });

      // Prevent form submission if input is not valid
      $('#edit-submit').click(function (event) {
        validateBasePay();
        validateTargetEquityAward();
        validateSignOnEquityAward();
        validateTargetSalesBonus();

        if (basePay.hasClass('custom-error') || targetEquityAward.hasClass('custom-error') || signOnEquityAward.hasClass('custom-error') || targetSalesBonus.hasClass('custom-error')) {
          event.preventDefault();
        }
      });
    }
  });
})(jQuery);
