/**
 * @file
 * JavaScript's between Highcharts and Drupal webform customized.
 */
(($, Drupal, once, drupalSettings) => {
    'use strict';
    Drupal.behaviors.ironMountain = {
        attach: function (context) {
            once('electionModeler', 'html').forEach(function (element) {
                // on load
                initFunction(element);
            });
        }
    };

    function initFunction(element) {
        // On load
        let currentSelection = "";
        let currentSelectionId = "";
        let defaultMarkup = "";
        let currentSelectedMarkup = "";
        currentSelectionId = currentSelection = $(".select-election-modeler").val();

        if (!currentSelection) {
            defaultMarkup = $(".deafult-election-text").html();
            currentSelectedMarkup = "";
            currentSelectionId = $(".select-election-modeler").attr('data-default-value');
            updateElectionList(currentSelectionId, defaultMarkup, currentSelectedMarkup, 'default');
        } else {
            defaultMarkup = "";
            currentSelectedMarkup = $(".current-election-text").html();
            updateElectionList(currentSelectionId, defaultMarkup, currentSelectedMarkup, 'selected');
        }
        $('.loader').html("");

        //Confirmed modal
        let confirmedPopup = getUrlParameter('confirmed');
        if (confirmedPopup !== "undefined" && confirmedPopup !== null && confirmedPopup) {
            if (!currentSelection) {
                window.location.replace(window.location.href.match(/^[^\#\?]+/)[0]); //Redirect for non confirmed or without selection
            } else {
                $("body").addClass("loading");
                $(".modal-confirmed-choice").find(".modal").show();
                $(".modal-confirmed-choice").find(".modal-wrapper").show();
                $(".modal-confirmed-choice").find(".election-selected-item").html($(".select-election-modeler option:selected").text());
            }
        }

        //When click on "Select the option"
        $('.election-selection-option-btn').on('click', function (e) {
            $(".election-selected-item").html($(this).attr("data-election-text")); //Update the poup dynamic text
            $(".select-election-modeler").val($(this).attr("data-election-id")); //Update the select value
        });

        //Modal cancel button click
        $('.btn-election-cancel').on('click', function (e) {
            $(".select-election-modeler").val(''); //reset the select value
        });

        //When click on "Confirm the choice", submit the form
        $('.btn-election-confirm').on('click', function (e) {
            e.preventDefault(); // Prevent default form submission behavior
            //loader
            $(".webform-modal-loader").show();

            //proceed to the Submit the form
            $('.auto-submit-webform .webform-button--submit').click();
        });

        //When click on "Close window " reload the page
        $('.btn-election-close').on('click', function (e) {
            $(".webform-modal-loader").show();
            window.location.replace(window.location.href.match(/^[^\#\?]+/)[0]);
        });

        //generic  modal
        $('body').on('click', ".webform-modal", function (e) {
            let targetModal = $(this).attr('data-source-class');
            $("body").addClass("loading");
            $("." + targetModal).find(".modal").show();
            $("." + targetModal).find(".modal-wrapper").show();
        });

        $(".modal-close").on('click', function (e) {
            $("body").removeClass("loading");
            $(this).parent().closest('.modal').hide();
            $(this).parent().closest(".modal-wrapper").hide();
        });

    }

    // Use to update the markup on the fly.
    function updateElectionList(currentId, defaultMarkup, currentSelectedMarkup, type) {
        // this will be once per item
        $(".election-modeler-options").find(".election-item").each(function () {
            if (currentId == $(this).find(".election-data").attr("data-election-id")) {
                $(this).find(".current-selection-section").html(currentSelectedMarkup);
                $(this).find(".default-election-section").html(defaultMarkup);
                if (type == 'default') {
                    $(this).find(".download-confirm-btn").html("");
                    $(this).find(".download-confirm-btn").hide();
                } else {
                    $(this).find(".election-selection-option-btn").html("");
                    $(this).find(".election-selection-option-btn").hide();
                    $(this).find(".download-confirm-btn").html($(".download-confirm-link").html());
                }
            } else {
                $(this).find(".current-selection-section").html('');
                $(this).find(".default-election-section").html('');
                $(this).find(".download-confirm-btn").html("");
                $(this).find(".download-confirm-btn").hide();
            }
        });
    }

    //get URL params
    function getUrlParameter(name) {
        name = name.replace(/[\[]/, '\\[').replace(/[\]]/, '\\]');
        var regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
        var results = regex.exec(location.href);
        return results === null ? '' : decodeURIComponent(results[1].replace(/\+/g, '    '));
    };

})(jQuery, Drupal, once, drupalSettings);
