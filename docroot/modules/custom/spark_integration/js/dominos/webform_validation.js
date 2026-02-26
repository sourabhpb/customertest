(function ($, Drupal, once) {
  Drupal.behaviors.formValidation = {
    attach: function (context, settings) {
      const rangeInputs = $(once('formValidation', 'input[type="range"]', context));
      const toggleLink = $(once('formValidation', '#toggle-details', context));
      const detailsDiv = $(once('formValidation', '.more-details', context));

      rangeInputs.each(function () {
        const input = this;
        const min = parseInt(input.min, 10);
        const max = parseInt(input.max, 10);

        // Create a wrapper div for the range input and min/max values
        const wrapper = $('<div>', { class: 'range-container' });
        const minSpan = $('<span>', { class: 'range-min', text: `${min}%` });
        const maxSpan = $('<span>', { class: 'range-max', text: `${max}%` });

        // Move the range input into the wrapper
        $(input).before(wrapper);
        wrapper.append(minSpan, input, maxSpan);

        // Find the existing number input field
        const numberInput = $(input).closest('.js-form-item').find('input[type="number"]').get(0);
        if (numberInput) {
          $(numberInput).attr('type', 'text').addClass('form-number').css('width', '4em').val(`${input.value}%`);

          // Synchronize range and text input values
          $(input).on('input', () => $(numberInput).val(`${input.value}%`));

          $(numberInput).on('input', function () {
            let int = this.value.replace('%', '');
            if (int === '') {
              this.value = '%';
              this.setSelectionRange(0, 0);
            } else {
              const value = parseInt(int, 10);
              if (!isNaN(value)) {
                if (value > max) {
                  this.value = `${max}%`;
                  input.value = `${max}%`;
                } else if (value < min) {
                  this.value = `${min}%`;
                  input.value = `${min}%`;
                } else {
                  this.value = `${value}%`;
                  input.value = `${value}%`;
                }
              }
              this.setSelectionRange(this.value.length - 1, this.value.length - 1);
            }
          });

          $(numberInput).on('focus', function () {
            if (this.value === '%') {
              this.value = '';
            } else {
              this.value = this.value.replace('%', '');
            }
            setTimeout(() => {
              this.selectionStart = this.selectionEnd = this.value.length;
            }, 0);
          });

          $(numberInput).on('blur', function () {
            let value = parseInt(this.value, 10);
            if (isNaN(value) || value < min) {
              value = min;
            }
            if (value > max) {
              value = max;
            }
            this.value = `${value}%`;
            input.value = value; // Update the slider value
          });
        }
      });

      if (toggleLink.length && detailsDiv.length) {
        toggleLink.addClass('more');
        toggleLink.on('click', function (event) {
          event.preventDefault();
          if (detailsDiv.css('display') === 'none' || detailsDiv.css('display') === '') {
            detailsDiv.css('display', 'flex');
            toggleLink.text('View Less Details');
            toggleLink.removeClass('more');
            toggleLink.addClass('less');
          } else {
            detailsDiv.css('display', 'none');
            toggleLink.text('View More Details');
            toggleLink.removeClass('less');
            toggleLink.addClass('more');
          }
        });
      }

      const rangeContainers = document.querySelectorAll(".range-container");

      rangeContainers.forEach(rangeContainer => {
        // Check if rangeContainer is already inside a .custom-range-wrapper
        if (rangeContainer.parentElement.classList.contains("custom-range-wrapper")) {
          return; // Skip if already wrapped
        }

        const fieldSuffix = rangeContainer.nextElementSibling;
        // Ensure .field-suffix is immediately after .range-container
        if (fieldSuffix && fieldSuffix.classList.contains("field-suffix")) {
          // Create a new wrapper div
          const wrapper = document.createElement("div");
          wrapper.classList.add("custom-range-wrapper"); // Add a class for styling if needed

          // Insert the wrapper before rangeContainer
          rangeContainer.parentNode.insertBefore(wrapper, rangeContainer);

          // Move both elements inside the wrapper
          wrapper.appendChild(rangeContainer);
          wrapper.appendChild(fieldSuffix);
        }
      });

      const sliders = document.querySelectorAll("input[type='range']");

      function updateProgress(slider) {
        const min = slider.min;
        const max = slider.max;
        const value = slider.value;
        const progress = ((value - min) / (max - min)) * 100 + "%";
        slider.style.setProperty("--progress", progress);
      }

      sliders.forEach((slider) => {
        // Update progress when the page loads
        updateProgress(slider);

        // Update progress on input change
        slider.addEventListener("input", function () {
          updateProgress(slider);
        });
      });

      // Helper function to handle input validation and formatting
      function handleInputValidation(input, minValue, maxValue, fieldname) {
        const inputValue = input.val();
        // Remove commas and convert to number
        let value = parseFloat(inputValue.replace(/[,$\s]/g, ''));
        //value = parseFloat(inputValue.replace(/$/g, ''));
        let formattedMax = maxValue;
        let formattedMin = minValue;

        // Format the user input $
        //if (inputValue && fieldname == "award amount") {
        input.val(formatDollar(inputValue));
        //}

        // Format the user input
        if (inputValue && fieldname == "award amount") {
          input.val(formatNumber(inputValue));
          let formattedMax = formatNumber(maxValue);
          let formattedMin = formatNumber(minValue);
        }

        if (value < minValue) {
          errorMessage = `Please enter an ${fieldname} greater than or equal to ${formattedMin}`
        }
        if (value > maxValue) {
          errorMessage = `Please enter an ${fieldname} less than or equal to ${formattedMax}`
        }
        if (isNaN(value)) {
          errorMessage = `Please enter ${fieldname} between ${formattedMin} to ${formattedMax}`
        }

        if (isNaN(value) || value < minValue || value > maxValue) {
          input.addClass('error');  // Adds 'error' class to the input element
          if (input.parent().parent().children('.error-message').html() != errorMessage && input.parent().parent().children('.error-message').length) {
            input.parent().parent().children('.error-message').remove();
          }
          // Checks if there isn't already an element with class 'error-message' in the parent container
          if (!input.parent().parent().children('.error-message').length) {
            // If no such element exists, adds an error message to the parent container
            input.parent().parent().append(`<div class="error-message">${errorMessage}</div>`);
          }
        } else {
          // Executes if none of the conditions in the if statement are true:
          input.removeClass('error');  // Removes 'error' class from the input element
          // Removes any existing error message from the parent container
          input.parent().parent().children('.error-message').remove();
        }

      }

      function formatNumber(num) {
        // Remove any existing commas
        num = num.toLocaleString().replace(/[,$\s]/g, '');
        // Parse the number and format it
        let parsedNum = Math.floor(parseFloat(num));
        if (isNaN(parsedNum)) {
          return '';
        }
        return '$' + parsedNum.toLocaleString('en-US');
      }

      function formatDollar(num) {
        // Remove any existing commas
        num = num.toLocaleString().replace(/[,$\s]/g, '');
        // Parse the number and format it
        if (num != '') {
          return '$' + num.toLocaleString('en-US');
        }
        return '';
      }

      $('#edit-estimiated-lti-awards').on('input blur', function () {
        handleInputValidation(
          $(this),
          1,
          10000000,
          "award amount"
        );
      });

      $('#edit-dzp-stock-price').on('input blur', function () {
        handleInputValidation(
          $(this),
          0.01,
          999.99,
          "stock price"
        );
      });

    }
  };
})(jQuery, Drupal, once);
