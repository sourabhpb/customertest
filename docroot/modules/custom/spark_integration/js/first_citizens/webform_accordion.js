/**
 * @file
 * Deferral Maximizer js.
 *
 */
(function ($) {

  $(document).ready(function () {
    var targetNode = document.body;

    var observer = new MutationObserver(function (mutationsList, obs) {
      $.each(mutationsList, function (index, mutation) {
        if (mutation.type === 'childList') {
          var $formDetails = $('.webform-submission-deferral-maximizer-form details');
          if ($formDetails.length > 0) {
            $formDetails.removeAttr('open');
          }

          var $generalInfoWrapper = $('#edit-general-info-wrapper');
          if ($generalInfoWrapper.length > 0) {
            $generalInfoWrapper.prop('open', true);
          }

      // Stop observing after the first successful match
          obs.disconnect();

        }
      });
    });

    observer.observe(targetNode, {
      childList: true,
      subtree: true
    });
  });


  Drupal.behaviors.deferralMaximizer = {
    attach: function (context) {
      if ($('.webform-progress-tracker li.is-active').index() == 1) {
        $('#back-to-instruction').hide();
        $('#back-to-inputs').show();
        $('#back-to-inputs').click(function (e) {
          e.preventDefault();
          $(".select-goal").val($('.select-goal').attr("data-default"));

          $('input:text[name=goal_base_future_deferrals]').val('');
          $('input:text[name=goal_variable_future_deferrals]').val('');
          $('.input_your_information_page_data').val('');

          $('input:text[name=goal_base_future_deferrals]').attr('data-default', '');
          $('input:text[name=goal_variable_future_deferrals]').attr('data-default', '');
          $('.input_your_information_page_data').attr('data-default', '');

          $('.click-track').val('fromInput');
          $('[data-webform-page|="input_your_information"] .progress-marker').click();
        });
      }
      if ($('.webform-progress-tracker li.is-active').index() == 2) {
        $('#back-to-instruction').hide();
        $('#back-to-inputs').hide();
        $('#back-to-model').show();
        $('#back-to-model').click(function (e) {
          e.preventDefault();
          $('[data-webform-page|="model_your_deferrals"] .progress-marker').click();
        });
      }

      // General info continue click
      $('#edit-general-info-wrapper #continue-general').click(function (e) {
        e.preventDefault();
        $('#edit-what-is-your-dob').trigger('blur');
        handleRequiredFieldValidation('#edit-general-info-wrapper', '#edit-your-pay-wrapper', showErrorMessage, this);
      });

      // your pay continue and back click
      $('#edit-your-pay-wrapper #continue-your-pay').click(function (e) {
        e.preventDefault();
        handleRequiredFieldValidation('#edit-your-pay-wrapper', '#edit-your-contributions-wrapper', showErrorMessage, this);
      });

      $('#edit-your-pay-wrapper #your-pay-back').click(function (e) {
        e.preventDefault();
        $('#edit-your-pay-wrapper summary').trigger('click');
        $('#edit-your-pay-wrapper').addClass('disable-details');
        $('#edit-general-info-wrapper').removeClass('disable-details');
        $('#edit-general-info-wrapper span.done').remove();
        $('#edit-general-info-wrapper summary').trigger('click');
        checkAndRemoveErrorMessage($('#edit-general-info-wrapper'));
      });

      // your contribution continue and back click
      $('#edit-your-contributions-wrapper #contribution_continue').click(function (e) {
        e.preventDefault();
        handleRequiredFieldValidation('#edit-your-contributions-wrapper', '#edit-your-contributions-percentage-wrapper', showErrorMessage, this);
      });

      $('#edit-your-contributions-wrapper #contribution-back').click(function (e) {
        e.preventDefault();
        $('#edit-your-contributions-wrapper summary').trigger('click');
        $('#edit-your-contributions-wrapper').addClass('disable-details');
        $('#edit-your-pay-wrapper').removeClass('disable-details');
        $('#edit-your-pay-wrapper span.done').remove();
        $('#edit-your-pay-wrapper summary').trigger('click');
        checkAndRemoveErrorMessage($('#edit-your-pay-wrapper'));
      });

      $('#edit-your-contributions-percentage-wrapper #contribution-perc-back').click(function (e) {
        e.preventDefault();
        if ($('#edit-your-contributions-percentage-wrapper').find('.error-message').length === 0) {
          $('#edit-your-contributions-percentage-wrapper summary').trigger('click');
          $('#edit-your-contributions-percentage-wrapper').addClass('disable-details');
          $('#edit-your-contributions-wrapper').removeClass('disable-details');
          $('#edit-your-contributions-wrapper span.done').remove();
          $('#edit-your-contributions-wrapper summary').trigger('click');
          checkAndRemoveErrorMessage($('#edit-your-contributions-wrapper'));
        }
      });

      // Go to next page on calculate click.
      $('#Calculate').click(function (e) {
        e.preventDefault(); // Prevent default form submission behavior

        // Check if there are any validation errors
        var $errorMessages = $('.error-message, .field-error');
        if ($errorMessages.length > 0) {
          // Optionally, you can scroll to the first error message
          var $firstError = $errorMessages.first();
          $('html, body').animate({
            scrollTop: $firstError.offset().top - 100 // Adjust the offset as needed
          }, 500);

          // Call handleRequiredFieldValidation to highlight errors again if necessary
          handleRequiredFieldValidation('#edit-your-contributions-percentage-wrapper', '', showErrorMessage, this);

          return false; // Prevent further execution
        }

        // If no validation errors, proceed to the next page
        $('[data-webform-key|="input_your_information"] .form-actions .webform-button--next').click();
      });

      // Function to handle required field validation
      function handleRequiredFieldValidation(currentWrapper, nextWrapper, callback, continueButton) {
        var $wrapper = $(currentWrapper);
        var hasErrorMessages = $wrapper.find('.error-message').length > 0;
        var requiredFieldsEmpty = false;

        $wrapper.find('input, select').each(function () {
          var $this = $(this);
          var fieldValue = $this.val();
          var isRequired = $this.prop('required'); // Check if the field is required

          // Validate non-required fields and required fields with empty value
          if ((!isRequired && fieldValue === '') || (isRequired && fieldValue === '')) {
            if (isRequired) {
              requiredFieldsEmpty = true;
              $this.siblings('.field-error').remove();
              $this.closest('div').append('<div class="field-error">Please enter required field to continue.</div>');
              $this.addClass('has-error');
            } else {
              // For non-required fields, clear any existing error message and class
              $this.siblings('.field-error').remove();
              $this.removeClass('has-error');
            }
          } else {
            // Clear any existing error message and class for fields with values
            $this.siblings('.field-error').remove();
            $this.removeClass('has-error');
          }
        });

        $wrapper.find('input, select').on('input', function () {
          var $this = $(this);
          $this.siblings('.field-error').remove();
          $this.removeClass('has-error');
          checkAndRemoveErrorMessage($wrapper);
        });

        if (!hasErrorMessages && !requiredFieldsEmpty) {
          $wrapper.find('summary').trigger('click');
          $wrapper.addClass('disable-details');
          $wrapper.find('summary').prepend("<span class='done'></span>");
          $(nextWrapper).removeClass('disable-details').find('summary').trigger('click');
        } else if (hasErrorMessages || requiredFieldsEmpty) {
          // Scroll to the first error message
          var $firstError = $wrapper.find('.error-message, .field-error').first();
          if ($firstError.length > 0) {
            $('html, body').animate({
              scrollTop: $firstError.offset().top - 100 // Adjust the offset as needed
            }, 500);
          }

          // Add has-error class to input elements with error messages or field errors
          $wrapper.find('.error-message, .field-error').each(function () {
            var $errorElement = $(this);
            var $inputElement = $errorElement.siblings('input, select');
            $inputElement.addClass('has-error');
          });

          // Call the callback function to show the error message
          if (typeof callback === 'function') {
            callback($wrapper, continueButton);
          }
        }
      }

      // Function to show the error message
      function showErrorMessage($wrapper, continueButton) {
        var $accordionErrorMessage = $wrapper.find('.accordion-error-message');
        var $backButton = $wrapper.find('.back');

        if ($wrapper.find('.error-message, .field-error').length > 0) {
          if ($accordionErrorMessage.length === 0) {
            $accordionErrorMessage = $('<div class="accordion-error-message">Please correct the errors above to continue.</div>');
            if ($backButton.length > 0) {
              $backButton.before($accordionErrorMessage);
            } else {
              $(continueButton).before($accordionErrorMessage);
            }
          }
        } else {
          $accordionErrorMessage.remove();
        }
      }

      // Function to check and remove the error message
      function checkAndRemoveErrorMessage($wrapper) {
        var $accordionErrorMessage = $wrapper.find('.accordion-error-message');
        if ($wrapper.find('.error-message, .field-error').length === 0 && $accordionErrorMessage.length > 0) {
          $accordionErrorMessage.remove();
        }
      }

    }
  };
})(jQuery);

class Accordion {
  constructor(el) {
    // Store the <details> element
    this.el = el;
    // Store the <summary> element
    this.summary = el.querySelector('summary');
    // Store the <div class="content"> element
    this.content = el.querySelector('.dx8-details-content');

    // Store the animation object (so we can cancel it if needed)
    this.animation = null;
    // Store if the element is closing
    this.isClosing = false;
    // Store if the element is expanding
    this.isExpanding = false;
    // Detect user clicks on the summary element
    this.summary.addEventListener('click', (e) => this.onClick(e));
  }

  onClick(e) {
    // Stop default behaviour from the browser
    e.preventDefault();
    // Add an overflow on the <details> to avoid content overflowing
    this.el.style.overflow = 'hidden';
    // Check if the element is being closed or is already closed
    if (this.isClosing || !this.el.open) {
      this.open();
      // Check if the element is being openned or is already open
    } else if (this.isExpanding || this.el.open) {
      this.shrink();
    }
  }

  shrink() {
    // Set the element as "being closed"
    this.isClosing = true;

    // Store the current height of the element
    const startHeight = `${this.el.offsetHeight}px`;
    // Calculate the height of the summary
    const endHeight = `${this.summary.offsetHeight}px`;

    // If there is already an animation running
    if (this.animation) {
      // Cancel the current animation
      this.animation.cancel();
    }

    // Start a WAAPI animation
    this.animation = this.el.animate({
      // Set the keyframes from the startHeight to endHeight
      height: [startHeight, endHeight]
    }, {
      duration: 400,
      easing: 'ease-out'
    });

    // When the animation is complete, call onAnimationFinish()
    this.animation.onfinish = () => this.onAnimationFinish(false);
    // If the animation is cancelled, isClosing variable is set to false
    this.animation.oncancel = () => this.isClosing = false;
  }

  open() {
    // Apply a fixed height on the element
    this.el.style.height = `${this.el.offsetHeight}px`;
    // Force the [open] attribute on the details element
    this.el.open = true;
    // Wait for the next frame to call the expand function
    window.requestAnimationFrame(() => this.expand());
  }

  expand() {
    // Set the element as "being expanding"
    this.isExpanding = true;
    // Get the current fixed height of the element
    const startHeight = `${this.el.offsetHeight}px`;
    // Calculate the open height of the element (summary height + content height)
    const endHeight = `${this.summary.offsetHeight + this.content.offsetHeight}px`;

    // If there is already an animation running
    if (this.animation) {
      // Cancel the current animation
      this.animation.cancel();
    }

    // Start a WAAPI animation
    this.animation = this.el.animate({
      // Set the keyframes from the startHeight to endHeight
      height: [startHeight, endHeight]
    }, {
      duration: 400,
      easing: 'ease-out'
    });
    // When the animation is complete, call onAnimationFinish()
    this.animation.onfinish = () => this.onAnimationFinish(true);
    // If the animation is cancelled, isExpanding variable is set to false
    this.animation.oncancel = () => this.isExpanding = false;
  }

  onAnimationFinish(open) {
    // Set the open attribute based on the parameter
    this.el.open = open;
    // Clear the stored animation
    this.animation = null;
    // Reset isClosing & isExpanding
    this.isClosing = false;
    this.isExpanding = false;
    // Remove the overflow hidden and the fixed height
    this.el.style.height = this.el.style.overflow = '';
  }
}

document.querySelectorAll('details').forEach((el) => {
  new Accordion(el);
});
