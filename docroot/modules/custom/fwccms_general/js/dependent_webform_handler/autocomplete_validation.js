/**
 * @file
 * Custom JavaScript for the my-custom-library library.
 */

(function ($, Drupal, once) {
    'use strict';

    let isItemSelected = false;
    let progressStatus;
    let isAjaxStart = false;
    let isAutoCompletedOpen = false;

    // Use for to manage the label element.
    let errorLabel = document.createElement('label');
    // For multiple add the add classes with spaces
    let errorMsgClass = 'error';
    let statusMsgClass = 'progress-message';


    /**
     * Attaches a global Ajax handler JS behavior to document within the context.
     *
     * @type {Drupal~behavior}
     *
     * @prop {object} customGlobalisAjaxStartHandler - The name of the behavior.
     * @prop {function} customGlobalisAjaxStartHandler.attach - The attach function, called every time
     *   content is added to the page.
     * @prop {object} context - The DOM context for which the script is run.
     * @prop {object} settings - The settings object (includes drupalSettings)
     */
    Drupal.behaviors.customGlobalisAjaxStartHandler = {
        attach: function (context, settings) {
            // The 'context' ensures this binding runs once for the whole document.
            // The 'once' library can also be used to ensure the binding is only attached
            // once to the document element.
            $(once('custom-global-ajax-handler', 'body', context)).each(function () {
                // Bind to the custom global isAjaxStart event on the document.
                $(document).on('ajaxStart', function () {
                    // Manage to disable all the dependent 
                    // if restart and search at first AJAX request begins.
                    isAjaxStart = true;
                });
            });
        }
    }

    /**
     * Attaches a dependent Autocomplete Validation handler JS behavior to document within the context.
     *
     * @type {Drupal~behavior}
     *
     * @prop {object} dependentAutocompleteValidationHandler - The name of the behavior.
     * @prop {function} dependentAutocompleteValidationHandler.attach - The attach function, called every time
     *   content is added to the page.
     * @prop {object} context - The DOM context for which the script is run.
     * @prop {object} settings - The settings object (includes drupalSettings)
     */
    Drupal.behaviors.dependentAutocompleteValidationHandler = {
        attach: function (context, settings) {
            // Use the 'once' function to ensure the code runs only once
            // for a given element, even if attachBehaviors is called multiple times.
            // '.form-custom-autocomplete-select-event' is the CSS selector for the elements to target.
            // The context limits the search to new or relevant DOM elements.
            once('dependent-autocomplete-validation-handler', '.form-custom-autocomplete-select-event', context).forEach(function (element) {
                autoCompleteSearchEventHandler(element);
                autoCompleteCompleteResponseEventHandler(element);
                autoCompleteOpenEventHandler(element);
                autoCompleteSelectEventHandler(element);
                autoCompleteCloseEventHandler(element);

                $(element).on('keyup change', function (e) {
                    //if (isAjaxStart) {
                    if (e.keyCode === 13 || e.key === 'Enter') {
                        e.preventDefault();
                        return;
                    }
                    $('.dependent-disabled').each(function () {
                        if ($(this).next().find(".select2-selection__rendered") && $(this).find('option:first-child').text() != "") {
                            $(this).next().find(".select2-selection__rendered").html($(this).find('option:first-child').text());
                        }
                        $(this).prop('disabled', true);
                    });

                    $('.dependent-clear-value').each(function () {
                        $(this).val('');
                        $(this).trigger('blur');
                        $(this).prop('readonly', true);
                    });
                    isAjaxStart = false;
                    //}
                });
            });
        }
    };

    /**
     * Helper function to remove the label from next to a element.
     * 
     * @param {HTMLElement} elementSelector - The specific element to manipulate.
     */
    function clearValidationErrors(elementSelector) {
        $(elementSelector).next('label').remove();
    }

    /**
     * Helper function to manage the label text, classes and placement 
     * next to a element.
     * 
     * @param {HTMLElement} elementSelector - The specific element to manipulate.
     * @param {string} msgTextContent - The message text.
     * @param {string} msgTextContent - The classes string.
     */
    function addValidationErrorWithClear(elementSelector, msgTextContent, classesString) {
        // Remove any existing message first
        clearValidationErrors(elementSelector);

        errorLabel.textContent = msgTextContent;
        let individualClasses = classesString.split(' ');
        errorLabel.setAttribute('class', '');
        if (errorLabel && individualClasses) {
            // Iterate over the array of classes.
            individualClasses.forEach(function (classString) {
                // Split the string by spaces to get individual class names.
                // Add specific CSS classes for styling
                errorLabel.classList.add(classString);
            });
        }
        $(elementSelector).after(errorLabel);
    };

    /**
     * Helper function to manage autocompletesearch 
     * event for element.
     * 
     * @param {HTMLElement} elementSelector - The specific element to manipulate.
     */
    function autoCompleteSearchEventHandler(elementSelector) {
        $(elementSelector).on('autocompletesearch', function (event, ui) {
            if (!progressStatus) {
                progressStatus = true;
                let progressStatusMsg = $(elementSelector).attr('data-msg-progress-status') ?? 'Loading...';
                addValidationErrorWithClear(elementSelector, progressStatusMsg, statusMsgClass);
            }
        });
    }

    /**
    * Helper function to manage autocompleteresponse 
    * event for element.
    * 
    * @param {HTMLElement} elementSelector - The specific element to manipulate.
    */
    function autoCompleteCompleteResponseEventHandler(elementSelector) {
        $(elementSelector).on('autocompleteresponse', function (event, ui) {
            if (progressStatus) {
                // Remove the progress status.
                clearValidationErrors(elementSelector);
                progressStatus = null;
            }
        });
    }

    /**
    * Helper function to manage autocompleteopen 
    * event for element.
    * 
    * @param {HTMLElement} elementSelector - The specific element to manipulate.
    */
    function autoCompleteOpenEventHandler(elementSelector) {
        $(elementSelector).on('autocompleteopen', function (event, ui) {
            // When the autocomplete dropdown opens
            isAutoCompletedOpen = true;
            clearValidationErrors(elementSelector);
        });
    }

    /**
    * Helper function to manage autocompleteselect 
    * event for element.
    * 
    * @param {HTMLElement} elementSelector - The specific element to manipulate.
    */
    function autoCompleteSelectEventHandler(elementSelector) {
        $(elementSelector).on('autocompleteselect', function (event, ui) {
            // Mark that an item was selected from the list.
            isItemSelected = true;
        });
    }

    /**
     * Helper function to manage autocompleteclose 
     * event for element.
     * 
     * @param {HTMLElement} elementSelector - The specific element to manipulate.
     */
    function autoCompleteCloseEventHandler(elementSelector) {
        $(elementSelector).on('autocompleteclose', function (event, ui) {
            if (isItemSelected) {
                // An item was selected, so trigger the custom AJAX event.
                // Reset the flag immediately after triggering.
                isItemSelected = false;
                isAutoCompletedOpen = false;
                clearValidationErrors(elementSelector);
                $(event.target).trigger('custom-autocomplete-select-event');
            } else {
                clearValidationErrors(elementSelector);
                $(elementSelector).parent().addClass('custom-autocomplete-progress-status');
                addValidationErrorWithClear($(elementSelector), $(elementSelector).attr('data-msg-required'), errorMsgClass);
            }
        })
    }

})(jQuery, Drupal, once);