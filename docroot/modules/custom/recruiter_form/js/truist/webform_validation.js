(function ($) {
  Drupal.behaviors.webformActions = {
    attach: function (context, settings) {
      // Enable the webform actions once the page is fully loaded
      $(window).on('load', function() {
        $('#edit-actions').css('display', 'block');
      });
    }
  };

  Drupal.behaviors.webformValidations = {
    attach: function (context, settings) {
      if ($('#webform-submission-employee-rewards-calculator-node-381-add-form').length) {
        var validateInput = function ($inputField, maxValue, errorLabelId) {
          if ($inputField.length) {
            var inputValue = $inputField.val().replace(/[$,]/g, '');
            var $errorLabel = '#' + errorLabelId;
            if (isNaN(inputValue) || inputValue > maxValue) {
              $inputField.removeClass('valid').addClass('custom-error');
              if (!$($errorLabel).length) {
                $inputField.after('<label id="' + errorLabelId + '" class="custom-error">Enter a value not exceeding ' + maxValue + '</label>');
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

        var handleKeyPress = function ($inputField) {
          $inputField.keypress(function (event) {
            var keycode = event.which;
            if (!(keycode >= 48 && keycode <= 57)) {
              return false;
            }
          });
        };

        var $hsaAnnualContrib = $('#edit-hsa-annual-contribution');
        var $annualCatchUpElection = $('#edit-annual-catch-up-election');
        var currentTime = new Date();
        var currentYear = currentTime.getFullYear();
        $("#edit-year-of-birth").on("keyup", function() {
          var YearOfBirth = $(this).val();
          var age = currentYear - YearOfBirth;
          //Update the age hidden field
          $('input[data-drupal-selector="edit-age"]').val(age);
        });

        handleKeyPress($hsaAnnualContrib);
        handleKeyPress($annualCatchUpElection);

        var validateHsaAnnualContrib = function () {
          validateInput($hsaAnnualContrib, 8750, 'has-annual-contrib-error');
        };

        var validateAnnualCatchUpElection = function () {
          var age = $('input[data-drupal-selector="edit-age"]').val();
          if (age >= 60 && age <= 63) {
            var limit = 11250;
          } else {
            var limit = 8000;
          }
          validateInput($annualCatchUpElection, limit, 'annual-catch-up-election-error');
        };

        // Validate input when clicking outside the input field
        $(document).click(function (event) {
          if (!$(event.target).is($hsaAnnualContrib)) {
            validateHsaAnnualContrib();
          }
          if (!$(event.target).is($annualCatchUpElection)) {
            validateAnnualCatchUpElection();
          }
        });

        //On change revalidate the annual catchup
        $('#edit-year-of-birth').on('change', validateAnnualCatchUpElection);

        // Prevent form submission if input is not valid
        $('#edit-wizard-next').click(function (event) {
          if ($hsaAnnualContrib.hasClass('custom-error') || $annualCatchUpElection.hasClass('custom-error')) {
            event.preventDefault();
            validateHsaAnnualContrib();
            validateAnnualCatchUpElection();
          }
        });
      }
    }
  };
})(jQuery);
