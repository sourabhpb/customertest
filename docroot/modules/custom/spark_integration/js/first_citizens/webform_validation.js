/**
 * @file
 * Spark Integration module js.
 *
 */
// Validations for Fields for Input your Imformation Webform Section.
(function ($, Drupal) {
  Drupal.behaviors.myMultistepValidation = {
    attach: function (context, settings) {
      var isValidDate = false;
      let maxYTDPTRoth = 0;
      // Target the date field by its CSS selector.
      $('#edit-what-is-your-dob').on('input', function () {
        // Remove any non-digit characters from the input value
        $(this).val($(this).val().replace(/\D/g, ''));

        // Restrict the input to only 4 digits
        if ($(this).val().length > 4) {
          $(this).val($(this).val().slice(0, 4));
        }

        // Remove error message if input is valid
        if ($(this).val().length === 4) {
          $(this).removeClass('error');
          $(this).next('.error-message').remove();
        }
      });

      $('#edit-what-is-your-dob').on('blur', function () {
        var dateValue = $(this).val();
        if (dateValue) {
          // Assuming the four digits represent the year
          var year = parseInt(dateValue);
          var currentYear = new Date().getFullYear();
          var minYear = currentYear - 75;
          var maxYear = currentYear - 15;

          if (year < minYear || year > maxYear) {
            // Display an error message (customize this part).
            $(this).addClass('error');
            $(this).next('.error-message').remove(); // Remove any existing error message
            $(this).after('<div class="error-message">Value must be between 15 and 75 years old.</div>');
            isValidDate = false;
          } else {
            // Remove error message.
            $(this).removeClass('error');
            $(this).next('.error-message').remove();
            isValidDate = true;
          }
          //Validation based on age Pre tax and roth
          if ((currentYear - year) >= 60 && (currentYear - year) <= 63) {
            maxYTDPTRoth =
              Number($(this).attr('data-maxytdptroth-supercatchup-val')) +
              Number($(this).attr('data-maxytdptroth-val'));
          } else if ((currentYear - year) >= 50) {
            maxYTDPTRoth =
              Number($(this).attr('data-maxytdptroth-catchup-val')) +
              Number($(this).attr('data-maxytdptroth-val'));
          } else {
            maxYTDPTRoth = Number($(this).attr('data-maxytdptroth-val'));
          }

          $(".conditional-label-text").each(function () {
            if ((currentYear - year) >= 50) {
              $(this).find('label').html($(this).attr('data-default-label') + ' ' + $(this).attr('data-conditional-label'));
            } else {
              $(this).find('label').html($(this).attr('data-default-label'));
            }
          });
        } else {
          // Remove error message.
          $(this).removeClass('error');
          $(this).next('.error-message').remove();
          isValidDate = false;
        }
      });

      // Helper function to handle input validation and formatting
      function handleInputValidation(input, min, max, formatFunction, isPercentage, errorMessage) {
        const value = input.val().replace(/[^\d.]/g, '');
        const minValue = min;
        const maxValue = max;
        if (!(typeof (errorMessage) !== "undefined" && errorMessage !== null)) {
          errorMessage = `Value should be between ${minValue} and ${maxValue}`;

          if (isPercentage) {
            errorMessage = `Value should be between ${minValue}% and ${maxValue}%`;
          }
        }

        if (isNaN(value) || input.val().includes('-') || parseFloat(value) < minValue || parseFloat(value) > maxValue) {
          input.addClass('error');  // Adds 'error' class to the input element
          // Checks if there isn't already an element with class 'error-message' in the parent container
          if (!input.parent().children('.error-message').length) {
            // If no such element exists, adds an error message to the parent container
            input.parent().append(`<div class="error-message">${errorMessage}</div>`);
          }
        } else {
          // Executes if none of the conditions in the if statement are true:
          input.removeClass('error');  // Removes 'error' class from the input element
          // Removes any existing error message from the parent container
          input.parent().children('.error-message').remove();
        }

        if (value !== '') {
          let formattedValue = formatFunction(value);
          if (input.hasClass('dollar-amount-validation') || input.hasClass('pretax-roth-contribution')) {
            formattedValue = '$' + formattedValue; // Add $ prefix for dollar-amount-validation and pretax-roth-contribution fields
          }
          if (isPercentage) {
            formattedValue += '%'; // Add % as a suffix for fields in Contribution Percentage Accordion Section.
          }
          input.val(formattedValue);
        }
      }

      // Target Year to date Match Contribution-amount field by its CSS selector.
      $('#edit-what-is-your-year-to-date-match-contribution-amount').on('input blur', function () {
        handleInputValidation(
          $(this),
          0,
          20700,
          (value) => parseFloat(value).toLocaleString('en-US'),
          false,
          $(this).attr('data-error-message')
        );
      });

      // Target annual_base_pay field by its CSS selector.
      $('.dollar-amount-validation').on('input blur', function () {
        handleInputValidation(
          $(this),
          0,
          100000000,
          (value) => parseFloat(value).toLocaleString('en-US'),
          false,
          $(this).attr('data-error-message')
        );
      });

      // Target Year to date Pre-tax & Roth Contribution-amount fields by its CSS selector.
      $('.pretax-roth-contribution').on('input blur', function () {
        let errorMsg = $(this).attr('data-error-message');
        errorMsg = errorMsg.replace("min", 0);
        errorMsg = errorMsg.replace("max", maxYTDPTRoth);

        handleInputValidation(
          $(this),
          0,
          maxYTDPTRoth,
          (value) => parseFloat(value).toLocaleString('en-US'),
          false,
          errorMsg
        );
      });

      // Target Your Contribution Percentage fields by its CSS selector.
      $('.contribution-percentages-validation').on('input blur', function () {
        handleInputValidation(
          $(this),
          0,
          100,
          (value) => parseFloat(value),
          true,
          $(this).attr('data-error-message')
        );
      });
    }
  };
})(jQuery, Drupal);
