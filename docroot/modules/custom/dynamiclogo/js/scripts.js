(function ($, Drupal) {
  'use strict';
  $(document).ready(function() {

    $(window).on('load', function () {
      $('.select2-selection[aria-labelledby="select2-cta_countries-container"]').attr({
        "aria-owns": "select2-cta_countries-results",
        "aria-controls": "select2-cta_countries-results",
      });
      $('.select2-selection[aria-labelledby="select2-edit-lang-dropdown-select-container"]').attr({
        "aria-owns": "select2-edit-lang-dropdown-select--2-results",
        "aria-controls": "select2-edit-lang-dropdown-select--2-results",
      });
    });

    $('#cta_countries').on('change', function() {
      var _href = $("a.survey_params2").attr("href");
      $("a.survey_params").attr("href", _href + "&" +this.value).attr('target','_self');
      $("a.survey_params").removeClass('coh-style-survey-link-disabled');
      $("a.survey_params").addClass('coh-style-survey-link-enabled');
    });
    $('.lang-dropdown-select-element').select2();
    $(".countries_select").select2({
      placeholder: Drupal.t(" Select Country/Region of Residence"),
    });
    $(".select2-selection__rendered").attr("aria-label", "select a country");
    $('span[id^="select2-edit-lang-dropdown-select"]').attr("aria-label", "The language dropdown will close and the page will refresh upon making a selection.");
    $("#edit-lang-dropdown-select").attr("aria-label", "The language dropdown will close and the page will refresh upon making a selection.");
    $("#select2-cta_countries-container").attr("aria-required", true);
    $('.lang-dropdown-form label').attr('id', 'select-your-language');
    $('.lang-dropdown-form span.select2-selection').attr('aria-labelledby', 'select-your-language');

    /* --- START: DSTAP-1913 Selected Country needs to be announced --- */
    // COUNTRIES DROPDOWN - Addresses hover functionality
    $('#select2-cta_countries-container').on('click', function(){
      // Get the selected value and build the string
      const selectedCountry = ($(this).attr('title')) + ' selected';
      // Add attribute that announces country selected
      $('.select2-results__option--highlighted').attr('aria-label', selectedCountry)
    });

    //Dynamic max height
    $('.lang-dropdown-select-element').on('select2:open', function (e) {
      let textZoomLevel = (window.outerWidth / window.innerWidth) * 100;
      if(textZoomLevel >= 400) {
        $(".select2-results__options").addClass("restrict-max-height");
      } else {
        $(".select2-results__options").removeClass("restrict-max-height");
      }
    });
    //on scroll reset max height of select
    $(window).scroll(function() {
      let scroll = $(window).scrollTop();
      let textZoomLevel = (window.outerWidth / window.innerWidth) * 100;
      if(textZoomLevel >= 400) {

        if(scroll < 100){
          $(".select2-results__options").addClass("restrict-max-height");
        }

        if(scroll >= 100 && $(".select2-results__options").hasClass("restrict-max-height")){
          $(".select2-results__options").removeClass("restrict-max-height");
        }
      }
    });
    //DSTAP-3020 : no Input announced on the country of residence field
    $(document).on('focus', 'input[type="search"]', function() {
      let id = $(this).attr('aria-controls');
      var text = $(this).text();
      id = id.replace("select2-", "");
      id = id.replace("-results", "");
      if(id == "cta_countries"){
        $(this).attr('aria-label', Drupal.t($("#select2-" + id + "-container").find(".select2-selection__placeholder").html() + " input search field."));
      }
    });

  });

})(jQuery, Drupal);
