function heroImageClip(e, t) {
  if ((jQuery(".hero-banner").length || jQuery(".hero").length) && e <= t) {
    var r = 9 - e / 70
      , i = 4 - e / 233
      , o = 0 + e / 15;
    jQuery(".hero").css("clip-path", "polygon(0 0, 100% 0, 100% 100%, 0 calc(100% - " + Math.max(0, r) + "vw))");
  }
}

function fixedHeader(e) {
  e > jQuery("header").outerHeight() ? jQuery("header").addClass("header-fixed") : jQuery("header").removeClass("header-fixed")
}

jQuery(function ($) {
  $(document).ready( function () {
    // Set Value for recordType Hidden Field Based on user selection in Lead Gen Webform
    $('.Institution, .Individual, .instituion-checkboxes-group').change(function () {
      if (jQuery('.Institution:checked').length > 0 && jQuery('#00N3i00000Dz1iZ:checked').length > 0 && jQuery('.instituion-checkboxes-group:checked').length === 1) {
        $('input[name="recordType"]').val(jQuery('input[name="recordTypeInstFund"]').val());
      } else if (jQuery('.Individual:checked').length > 0 && jQuery('#00N3i00000Dz1iZ:checked').length > 0 && jQuery('.instituion-checkboxes-group:checked').length === 1) {
        $('input[name="recordType"]').val(jQuery('input[name="recordTypeIndivFund"]').val());
      } else if ((jQuery('.Institution:checked, .Individual:checked').length > 0) && jQuery('.instituion-checkboxes-group:checked').length > 1) {
        $('input[name="recordType"]').val(jQuery('input[name="recordTypePlatform"]').val());
      }
    });
    // Set State Value Conditionally based on Operating Country Value.
    $("#00N3i00000AjjmZ").change(function () {
      if ($(this).val() == "United States of America (USA)") {
        $("#00N3i00000Ajjml option[value='Non-US']").remove();
      } else {
        if ($(this).val() !== "United States of America (USA)" && $("#00N3i00000Ajjml option[value='Non-US']").length == 0) {
          $('#00N3i00000Ajjml').append($('<option>', {
            value: 'Non-US',text: 'Non-US'
          }));
          $("#00N3i00000Ajjml").val("Non-US");
        }
      }
    });
    $('.menu-level-2 a').each(function (){
        var anchor = $(this);
        var anchorText = anchor.text();
        var isActive = anchor.parent('li').hasClass('in-active-trail');
        if(isActive){
          anchor.css({'font-weight': 'bold'});
          console.log(anchorText);
          $('.menu-level-1 .has-children span').text(anchorText);
        }
      }
    );
    // Mobile Timeline Previous/Next button functionality
    const timelineCont = $('.timeline-container');
    const $preBtn = $('.btn-previous');
    const $nxtBtn = $('.btn-next');

    function getTimelineIndex() {
      window.columns = $('.timeline-modal');
      const active = columns.filter('.is-open');
      const index = active.length ? columns.index(active) : -1;
      window.nextIndex = (columns.length > index + 1) ? index + 1 : 0;
      window.preIndex = (columns.length > index - 1) ? index - 1 : 0;
      // make the all elements display none
      columns.css('display', 'none');
      columns.children().css('display', 'none');
    }

    // make previous/next disabled when first/last flay year selected
    timelineCont.children().children().first().find('.flag-year').on('click', function () {
      $('.timeline-modal').first().find($preBtn).prop('disabled', 'true');
    });
    timelineCont.children().children().last().find('.flag-year').on('click', function () {
      $('.timeline-modal').last().find($nxtBtn).prop('disabled', 'true');
    });
    $nxtBtn.on('click', function () {
      getTimelineIndex();
      // remove the active class from all elements
      columns.removeClass('is-open');
      // set the new active column
      columns.eq(nextIndex).addClass('is-open');
      columns.eq(nextIndex).css('display', 'block');
      columns.eq(nextIndex).children().css('display', 'block');
      columns.filter('.is-open').find('.coh-modal-close-button').on('click', function () {
        columns.eq(nextIndex).css('display', 'none');
      });
      columns.last().find($nxtBtn).prop('disabled', 'true');
    });
    $preBtn.on('click', function () {
      getTimelineIndex();
      // remove the active class from all elements
      columns.removeClass('is-open');
      // set the new active column
      columns.eq(preIndex).addClass('is-open');
      columns.eq(preIndex).css('display', 'block');
      columns.eq(preIndex).children().css('display', 'block');
      columns.filter('.is-open').find('.coh-modal-close-button').on('click', function () {
        columns.eq(preIndex).css('display', 'none');
      });
      columns.first().find($preBtn).prop('disabled', 'true');
    });
  });
  // Remove of opener class Element onLoad
  $(window).on("load", function () {
    let verticalTab = $('.coh-style-fidelity-vertical-tab .coh-accordion-tabs-nav');
    verticalTab.css('align-self', 'center').find('li.opener').css('content-visibility', 'hidden');
  });

  //hide article image if thumbnail image exists in research page hero banner
  var $hero = $('.coh-style-fidelity-article-in-research-hero');
  if ($hero.find('.thumbnail-image').length) {
    $hero.find('.image').parent().remove();
  }
});

jQuery(window).on("scroll", function (e) {
  const t = jQuery(window).scrollTop();
  heroImageClip(t, 700);
  fixedHeader(t);
});

jQuery(window).on("load", function (e) {
  const t = jQuery(window).scrollTop();
  heroImageClip(t, 700);
  fixedHeader(t);
});

jQuery(window).on("resize", function (e) {
  const t = jQuery(window).scrollTop();
  heroImageClip(t, 700);
  fixedHeader(t);
});

// Add a click event to copy the page URL to the clipboard
jQuery('#share-copy-url').on("click", function (e) {
  navigator.clipboard.writeText(window.location.href);
});

// Refresh page when closing modal
jQuery('.coh-modal-close-button').on("click", function () {
  location.reload(true);
});

// Applying AOS attributes for Views
jQuery(function ($) {

  // Reduce the offset between items so they appear sooner on scroll
  $('.newsroom-list-item').each(function (index) {
    $('.newsroom-list-item > .coh-container').attr('data-aos-offset', 100).attr('data-aos-easing', 'ease-in');
  });

  // Research view tabs AOS attributes
  $('.aos-class').each(function (index) {
    $(this).attr('data-aos', 'fade');
    $(this).attr('data-aos-delay', 50 + (index * 25));
  });

  // Research view grid cards AOS attributes
  $('.aos-custom-topics > .contextual-region').each(function (index) {
    $(this).attr('data-aos', 'fade');
    $(this).attr('data-aos-delay', (index + 1) * 50);
  });
});

// Initialize AOS on page load
jQuery(function ($) {
  $(document).ready( function () {
    AOS.init();
  });
});

function initializeForm() {
  jQuery("#webform-submission-get-in-touch-node-601-add-form").on("input blur focus", ".form-text", function () {
    jQuery(this).val() ? jQuery(this).prev().removeClass("hide-label") : jQuery(this).prev().addClass("hide-label"),
      jQuery(this).removeClass("error"),
      jQuery(this).next().removeClass("show")
  }),
    jQuery("#webform-submission-get-in-touch-node-601-add-form").on("input blur focus", ".form-email", function () {
      jQuery(this).val() ? jQuery(this).prev().removeClass("hide-label") : jQuery(this).prev().addClass("hide-label"),
        jQuery(this).removeClass("error"),
        jQuery(this).next().removeClass("show")
    }),
    jQuery("#webform-submission-get-in-touch-node-601-add-form").on("input blur focus", ".form-tel", function () {
      jQuery(this).val() ? jQuery(this).prev().removeClass("hide-label") : jQuery(this).prev().addClass("hide-label"),
        jQuery(this).removeClass("error"),
        jQuery(this).next().removeClass("show")
    }),
    jQuery("#webform-submission-get-in-touch-node-601-add-form").on("change", ".form-select", function () {
      jQuery(this).val() ? jQuery(this).prev().removeClass("hide-label") : jQuery(this).prev().addClass("hide-label"),
        jQuery(this).removeClass("error"),
        jQuery(this).next().removeClass("show")
    }),
    jQuery("#webform-submission-get-in-touch-node-601-add-form").on("change", "#00N3i00000AjjmZ", function () {
      "United States of America (USA)" == jQuery("#00N3i00000AjjmZ").val() ? jQuery("#00N3i00000Ajjml").removeClass("hidden") : jQuery("#00N3i00000Ajjml").addClass("hidden")
    }),
    jQuery("#webform-submission-get-in-touch-node-601-add-form").on("change", "#00N3i00000AjjmZ", function () {
      "United States of America (USA)" == jQuery("#00N3i00000AjjmZ").val() ? jQuery("#00N3i00000Ajjml").removeClass("hidden") : jQuery("#00N3i00000Ajjml").addClass("hidden")
    }),
    jQuery("#webform-submission-get-in-touch-node-601-add-form").on("change", "#option-institution-type select", function () {
      "Other" == jQuery("#option-institution-type select").val() ? jQuery("#option-institution-other .form-group").removeClass("hidden") : jQuery("#option-institution-other .form-group").addClass("hidden")
    }),

    jQuery("#webform-submission-get-in-touch-node-601-add-form").on("change", "#00N3i00000Dz1iX", function () {
      if(jQuery("#00N3i00000Dz1iX input").is(":checked")){
        jQuery("article").css("opacity", 0.2);
        jQuery("#accredited_investor_def_dialog").dialog();
      }
    }),
    jQuery("#webform-submission-get-in-touch-node-601-add-form").on("blur", "#00N3i00000Dz1ic", function () {
      var e = numberConvertDollars(jQuery("#00N3i00000Dz1ic").val());
      jQuery("#00N3i00000Dz1ic").val(e);
    }),
    jQuery("#first_name").blur(function (e) {
      validateFirstName();
    }),
    jQuery("#last_name").blur(function (e) {
      validateLastName();
    }),
    jQuery("#email").blur(function (e) {
      validateEmail();
    }),
    jQuery("#phone").blur(function (e) {
      validatePhone();
    }),
    jQuery("#option-contactmethod").blur(function (e) {
      validateContactMethod();
    }),
    jQuery("body").on("click", "#option-contactmethod #option-phone", function () {
      jQuery("#option-contactmethod #option-email input").removeAttr("checked"),
        jQuery("#option-contactmethod #option-phone input").attr("checked", "checked"),
        hideErrorMessage("#option-contactmethod #option-email input, #option-contactmethod #option-phone input", "#errorContactMethod"),
        updateFormStates();
    }),
    jQuery("body").on("click", "#option-contactmethod #optionEmail", function () {
      jQuery("#option-contactmethod #option-email input").attr("checked", "checked"),
        jQuery("#option-contactmethod #option-phone input").removeAttr("checked"),
        hideErrorMessage("#option-contactmethod #option-email input, #option-contactmethod #option-phone input", "#errorContactMethod"),
        updateFormStates();
    }),
    jQuery("#webform-submission-get-in-touch-node-601-add-form").on("blur, click", "#option-interests input", function () {
      validateInterests();
    }),
    jQuery("#webform-submission-get-in-touch-node-601-add-form").on("blur", "#company", function () {
      validateInstitutionName()
    }),
    jQuery("#webform-submission-get-in-touch-node-601-add-form").on("blur", "#title", function () {
      validateInstitutionRole()
    }),
    jQuery("#webform-submission-get-in-touch-node-601-add-form").on("blur", "#option-institution-type select", function () {
      validateInstitutionType()
    }),
    jQuery("#webform-submission-get-in-touch-node-601-add-form").on("blur", "#option-account-type select", function () {
      validateAccountType()
    }),
    jQuery("#webform-submission-get-in-touch-node-601-add-form").on("blur", "#option-institution-country select", function () {
      validateOperatingCountryInst()
    }),
    jQuery("#webform-submission-get-in-touch-node-601-add-form").on("blur", "#option-institution-state select", function () {
      validateOperatingStateInst()
    }),
    jQuery("#webform-submission-get-in-touch-node-601-add-form").on("blur", "#option-individual-country select", function () {
      validateOperatingCountryIndiv()
    }),
    jQuery("#webform-submission-get-in-touch-node-601-add-form").on("blur", "#option-individual-state select", function () {
      validateOperatingStateIndiv()
    }),
    jQuery("#webform-submission-get-in-touch-node-601-add-form").on("blur", "#option-institution-assets select", function () {
      validateAssetsUnderMgt()
    }),
    jQuery("#webform-submission-get-in-touch-node-601-add-form").on("blur", "#option-institution-percent select", function () {
      validatePercentAssetsInst()
    }),
    jQuery("#webform-submission-get-in-touch-node-601-add-form").on("blur", "#option-individual-percent select", function () {
      validatePercentAssetsIndiv()
    }),
    jQuery("#option-institution .form-check, #option-institution label, #option-institution .form-check-input").click(function () {
      jQuery("#option-individual .form-check-input").removeAttr("checked"),
        jQuery("#option-institution .form-check-input").attr("checked", "checked"),
        updateFormStates()
    }),
    jQuery("#option-individual .form-check, #option-individual label, #option-individual .form-check-input").click(function () {
      jQuery("#option-institution .form-check-input").removeAttr("checked"),
        jQuery("#option-individual .form-check-input").attr("checked", "checked"),
        updateFormStates()
    }),
    jQuery("body").on("click", "#option-accredited-yes .form-check, #option-accredited-yes label, #option-accredited-yes .form-check-input", function () {
      jQuery("#option-accredited-no .form-check-input").removeAttr("checked"),
        jQuery("#option-accredited-yes .form-check-input").attr("checked", "checked"),
        hideErrorMessage("#option-accredited-yes input, #option-accredited-no input", "#errorAccredStatus"),
        updateFormStates()
    }),
    jQuery("body").on("click", "#option-accredited-no .form-check, #option-accredited-no label, #option-accredited-no .form-check-input", function () {
      jQuery("#option-accredited-yes .form-check-input").removeAttr("checked"),
        jQuery("#option-accredited-no .form-check-input").attr("checked", "checked"),
        hideErrorMessage("#option-accredited-n input, #option-accredited-no input", "#errorAccredStatus"),
        updateFormStates()
    }),
    jQuery("body").on("click", "#option-customer-yes .form-check, #option-customer-yes label, #option-customer-yes .form-check-input", function () {
      jQuery("#option-customer-no .form-check-input").removeAttr("checked"),
        jQuery("#option-customer-yes .form-check-input").attr("checked", "checked"),
        hideErrorMessage("#option-customer-yes input, #option-customer-no input", "#errorCustomerStatus"),
        updateFormStates()
    }),
    jQuery("body").on("click", "#option-customer-no .form-check, #option-customer-no label, #option-customer-no .form-check-input", function () {
      jQuery("#option-customer-yes .form-check-input").removeAttr("checked"),
        jQuery("#option-customer-no .form-check-input").attr("checked", "checked"),
        hideErrorMessage("#option-customer-yes input, #option-customer-no input", "#errorCustomerStatus"),
        updateFormStates()
    }),
    jQuery("#webform-submission-get-in-touch-node-601-add-form button").click(function (e) {
      if (!formValid()) {
        e.preventDefault(),
          jQuery(".form-alert").addClass("show");
        var t = jQuery(".form-alert").offset().top - 100;
        jQuery("html, body").animate({
          scrollTop: t
        }, 400)
      }
    });
}
function numberConvertDollars(e) {
  var amount;
  if (e) {
    var t = e.replace(/[^\d.-]/g, "");
    var dotIndex = t.indexOf('.');
    if (dotIndex != -1) {
      var decimalPart = t.substring(dotIndex + 1);
      decimalPart = decimalPart.replace(/\./g, "");
      t = t.substring(0, dotIndex + 1) + decimalPart;
    }
    var integerPart = t.split('.')[0];
    var decimalPart = t.split('.')[1];
    integerPart = "$" + integerPart.toString().replace(/(\d)(?=(\d{3})+\b)/g, "$1,");
    amount = decimalPart ? integerPart + '.' + decimalPart : integerPart;
    amount = amount.replace(".00", "")
  } else {
    amount = "";
  }
  return amount;
}

const INSTITUTIONAL_REGEX = /^[a-zA-Z '.,\-@&+]+$/i;
const NAME_REGEX = /^[a-zA-Z '.,\-]+$/i;
const EMAIL_REGEX = /^\b[A-Z0-9._%-]+@[A-Z0-9.-]+\.[A-Z]{2,4}\b$/i;
const PHONE_REGEX = /^[a-zA-Z0-9 &+.,;#'/\-]+$/i;

function formValid() {
  var e = !0;
  return jQuery("#get-in-touch_form .form-alert").removeClass("show"),
    jQuery(".form-error-message").text(""),
    jQuery(".form-error-message").attr("aria-hidden", "true"),
    jQuery(".form-error-message").removeClass("show"),
    jQuery("fieldset input, fieldset select").removeClass("error"),
    validateFirstName(),
    validateLastName(),
    validateEmail(),
    validatePhone(),
    validateContactMethod(),
    validateInvestorType(),
    validateAccreditedStatus(),
    validateCustomerStatus(),
    validateInterests(),
    validateInstitutionName(),
    validateInstitutionType(),
    validateAccountType(),
    validateOperatingCountryInst(),
    validateOperatingStateInst(),
    validateAssetsUnderMgt(),
    validatePercentAssetsInst(),
    validateOperatingCountryIndiv(),
    validateOperatingStateIndiv(),
    validateNetWorthIndiv(),
    validatePercentAssetsIndiv(),
    validateCaptcha(),
    validateFirstName() || validateLastName() || validateInterests() || validateEmail() || validatePhone() || validateContactMethod() || validateInvestorType() || validateAccreditedStatus() || validateCustomerStatus() || validateInstitutionName() || validateInstitutionType() || validateAccountType() || validateOperatingCountryInst() || validateOperatingStateInst() || validateOperatingCountryIndiv() || validateOperatingStateIndiv() || validateAssetsUnderMgt() || validatePercentAssetsInst() || validateNetWorthIndiv() || validatePercentAssetsIndiv() || validateCaptcha() ? (jQuery("#webform-submission-get-in-touch-node-601-add-form .form-alert").addClass("show"),
      e = !1) : (e = !0,
      jQuery("#option-institution input").is(":checked") && "United States of America (USA)" != jQuery("#option-institution-country select").val() ? jQuery("#option-institution-state select").val("Non-US") : jQuery("#option-individual input").is(":checked") && "United States of America (USA)" != jQuery("#option-individual-country select").val() && jQuery("#option-individual-state select").val("Non-US")),
    e
}

function validateCaptcha() {
  try {
    if (0 == grecaptcha.getResponse().length) {
      showErrorMessage(".g-recaptcha", "#errorCaptcha", "Please confirm you are a human");
      e = !0
    } else {
      hideErrorMessage(".g-recaptcha", "#errorCaptcha");
      var e = !1
    }
  } catch (error) {
    showErrorMessage(".g-recaptcha", "#errorCaptcha", "Please confirm you are a human");
    e = !0
  }
  return e
}

function validateStringWithRegex(id, id_capitalize, full_id, regex) {
  try {
    if (0 === jQuery(`#${id}`).val().length) {
      showErrorMessage(`#${id}`, `#error${id_capitalize}`, `Please enter your ` + full_id);
      return !0
    }

    if (!regex.test(jQuery(`#${id}`).val())) {
      showErrorMessage(`#${id}`, `#error${id_capitalize}`, `Please enter a valid ` + full_id);
      return !0
    }

    hideErrorMessage(`#${id}`, `#error${id_capitalize}`);
    return !1

  } catch (error) {
    showErrorMessage(`#${id}`, `#error${id_capitalize}`, `Please enter your ` + full_id);
    return !0
  }
}

function validateFirstName() {
  return validateStringWithRegex('first_name', 'FirstName', 'first name', NAME_REGEX);
}

function validateLastName() {
  return validateStringWithRegex('last_name', 'LastName', 'last name', NAME_REGEX);
}

function validateEmail() {
  return validateStringWithRegex('email', 'Email', 'email', EMAIL_REGEX);
}

function validatePhone() {
  return validateStringWithRegex('phone', 'Phone', 'phone', PHONE_REGEX);
}

function validateContactMethod() {
  try {
    if (jQuery('input[name="00N3i00000Ajjmb').is(":checked")) {
      hideErrorMessage("#00N3i00000Ajjmb", "#errorContactMethod");
      e = !1
    } else {
      showErrorMessage("#00N3i00000Ajjmb", "#errorContactMethod", "Please select your prefered contact method");
      var e = !0
    }
  } catch (error) {
    showErrorMessage("#00N3i00000Ajjmb", "#errorContactMethod", "Please select your prefered contact method");
    var e = !0
  }
  return e
}
function validateInvestorType() {
  return !1
}

function validateAccreditedStatus() {
  return validateYesNoInput("accredited_status", "option-accredited", "errorAccredStatus", "Please select your accredited status");
}

function validateCustomerStatus() {
  return validateYesNoInput("customer_status", "option-customer", "errorCustomerStatus", "Please select your customer status");
}

function validateYesNoInput(id, option_id, error_id, error_msg) {
  try {
    if ((jQuery(`#${id}`).is(":visible")) && (!jQuery(`#${option_id}-yes input`).is(":checked")) && (!jQuery(`#${option_id}-no input`).is(":checked"))) {
      showErrorMessage(`#${option_id}-yes input, #${option_id}-no input`, `#${error_id}`, error_msg);
      return !0
    }

    hideErrorMessage(`#${option_id}yes input, #${option_id}-no input`, `#${error_id}`);
    return !1

  } catch (error) {
    showErrorMessage(`#${option_id}-yes input, #${option_id}-no input`, `#${error_id}`, error_msg);
    return  !0
  }
}

function validateInterests() {
  try {
    var e = jQuery("#customer_interests input[type=checkbox]:checked").length;
    if (0 == e) {
      jQuery("#errorInterests").text("Please choose at least one interest"),
        jQuery("#errorInterests").attr("aria-hidden", "false"),
        jQuery("#errorInterests").addClass("show"),
        showErrorMessage("#customer_interests input[type=checkbox]", "#errorInterests", "Please choose at least one interest");
      t = !0
    } else {
      1 == e && jQuery(".option-managed-investment").is(":checked") ? jQuery("#option-institution input").is(":checked") ? jQuery("#recordType").val(jQuery("#recordTypeInstFund").val()) : jQuery("#recordType").val(jQuery("#recordTypeIndivFund").val()) : jQuery("#recordType").val(jQuery("#recordTypePlatform").val()),
        hideErrorMessage("#customer_interests input[type=checkbox]", "#errorInterests");
      var t = !1
    }
  } catch (error) {
    jQuery("#errorInterests").text("Please choose at least one interest"),
      jQuery("#errorInterests").attr("aria-hidden", "false"),
      jQuery("#errorInterests").addClass("show"),
      showErrorMessage("#customer_interests input[type=checkbox]", "#errorInterests", "Please choose at least one interest");
    t = !0
  }
  return t
}
function validateInstitutionName() {
  return validateInstitutionField("company", "errorInstitutionName", "Please enter a valid institution name");
}

function validateInstitutionRole() {
  return validateInstitutionField("title", "errorInstitutionRole", "Please enter a valid institution role");
}

function validateInstitutionField(id, error_id, error_msg) {
  try {

    if ((jQuery("#option-institution input").is(":checked")) && ((0 === jQuery(`#${id}`).val().length) || (!INSTITUTIONAL_REGEX.test(jQuery(`#${id}`).val()))))   {
      showErrorMessage(`#${id}`, `#${error_id}`, error_msg);
      return !0
    }

    hideErrorMessage(`#${id}`, `#${error_id}`);
    return !1

  } catch (error) {
    showErrorMessage(`#${id}`, `#${error_id}`, error_msg);
    return !0
  }
}

function validateInstitutionType() {
  try {
    if (jQuery("#option-institution input").is(":checked")) {
      if (0 === jQuery("#00N3i00000Ajjmj").children("option:selected").val().length) {
        showErrorMessage("#00N3i00000Ajjmj", "#errorInstitutionType", "Type of institution is required");
        e = !0
      } else {
        hideErrorMessage("#00N3i00000Ajjmj", "#errorInstitutionType");
        e = !1
      }
    }
    else {
      var e = !1;
    }
  } catch (error) {
    e = !0
  }
  return e
}

function validateAccountType() {
  var e = false;
  try {
    if (jQuery("#option-institution input").is(":checked")) {
      if (0 === jQuery(".type-of-account").children("option:selected").val().length) {
        showErrorMessage(".type-of-account", "#errorAccountType", "Type of Account is required");
        e = true;
      } else if ("Other" === jQuery(".other-account-type").children("option:selected").val()) {
        if (!INSTITUTIONAL_REGEX.test(jQuery(".other-account-type").val())) {
          showErrorMessage(".other-account-type", "#errorAccountOther", "Please enter a valid Account type");
          e = true;
        } else {
          hideErrorMessage(".other-account-type", "#errorAccountOther");
        }
      } else {
        hideErrorMessage(".type-of-account", "#errorAccountType"),
          hideErrorMessage(".other-account-type", "#errorAccountOther"),
          jQuery(".other-account-type").val("");
        e = false;
      }
    }
  } catch (error) {
    showErrorMessage(".other-account-type", "#errorAccountOther", "Please enter a valid Account type");
    e = true;
  }
  return e;
}

function validateOperatingCountryInst() {
  return validateOperatingCountryField("option-institution", "errorCountryInst", "Operating region/country is required");
}

function validateOperatingCountryIndiv() {
  return validateOperatingCountryField("option-individual", "errorCountryIndiv", "Residing region/country is required");
}

function validateOperatingCountryField(option_id, error_id, error_msg) {
  try {

    if ((jQuery(`#${option_id} input`).is(":checked")) && (0 === jQuery("#00N3i00000AjjmZ").children("option:selected").val().length)) {
      showErrorMessage("#00N3i00000AjjmZ", `#${error_id}`, error_msg);
      return !0
    }

    hideErrorMessage("#00N3i00000AjjmZ", `#${error_id}`);
    return !1

  } catch (error) {
    showErrorMessage("#00N3i00000AjjmZ", `#${error_id}`, error_msg);
    return !0
  }
}

function validateOperatingStateInst() {
  return validateOperatingStateField("option-institution", "option-institution-country");
}

function validateOperatingStateIndiv() {
  return validateOperatingStateField("option-individual", "option-individual-country");
}

function validateOperatingStateField(option1_id, option2_id) {
  try {
    if (jQuery(`#${option1_id} input`).is(":checked")) {
      if ("United States of America (USA)" == jQuery(`#${option2_id} select`).val())
        if (jQuery("#00N3i00000Ajjml").children("option:selected").val().length != "2") {
          // We have and error. Is it coming from an institution or individual
          if (option2_id == "option-institution-country"){
            // show the institution error message
            showErrorMessage("#00N3i00000Ajjml", "#errorStateInst", "Operating state is required");
          } else {
            // otherwise show the individual error message
            showErrorMessage("#00N3i00000Ajjml", "#errorStateIndiv", "Residence state is required");
          }
          e = !0
        } else {
          hideErrorMessage("#00N3i00000Ajjml", "#errorStateInst");
          e = !1
        }
    } else {
      var e = !1;
    }
  } catch (error) {
    if (option2_id == "option-institution-country"){
      showErrorMessage("#00N3i00000Ajjml", "#errorStateInst", "Operating state is required");
    } else {
      showErrorMessage("#00N3i00000Ajjml", "#errorStateIndiv", "Residence state is required");
    }
    e = !0
  }
  return e
}

function validateAssetsUnderMgt() {
  return !1
}
function validatePercentAssetsInst() {
  return !1
}
function validateNetWorthIndiv() {
  return !1
}
function validatePercentAssetsIndiv() {
  return !1
}
function hideErrorMessage(id, error_id) {
  jQuery(id).removeClass("error"),
    jQuery(error_id).text(""),
    jQuery(error_id).attr("aria-hidden", "true"),
    jQuery(error_id).removeClass("show");
}
function showErrorMessage(id, error_id, error_msg) {
  jQuery(id).addClass("error"),
    jQuery(error_id).text(error_msg),
    jQuery(error_id).attr("aria-hidden", "false"),
    jQuery(error_id).addClass("show");
}
function updateFormStates() {

  if (jQuery("#option-individual .form-check-input").is(":checked")) {
    jQuery("#individual_info").html(jQuery("#markup_individual_info").html());
  }

  if (jQuery("#option-institution .form-check-input").is(":checked") ? (jQuery("#customer_status").is(":visible") || (jQuery("#customer_status").html(jQuery("#markup_customer_status").html()),
    jQuery("#customer_status, #customer_interests").addClass("show")),
  jQuery("#institution_info").is(":visible") || (jQuery("#institution_info").html(jQuery("#markup_institution_info").html()),
    jQuery("#institution_info, #get-in-touch-submit").addClass("show")),
    jQuery("#individual_info, #accredited_status, #no_service").removeClass("show"),
    jQuery("#individual_info").html("<div></div>"),
    jQuery("#accredited_status").html("<div></div>")) : jQuery("#option-individual .form-check-input").is(":checked") ? (jQuery("#accredited_status").is(":visible") || (jQuery("#accredited_status").html(jQuery("#markup_accredited_status").html()),
    jQuery("#accredited_status").addClass("show")),
    jQuery("#institution_info").removeClass("show"),
    jQuery("#institution_info").html("<div></div>")) : (jQuery("#accredited_status, #customer_status, #customer_interests, #individual_info, #institution_info, #no_service, #get-in-touch-submit").removeClass("show"),
    jQuery("#accredited_status").html("<div></div>"),
    jQuery("#customer_status").html("<div></div>"),
    jQuery("#institution_info").html("<div></div>")),
    jQuery("#option-individual .form-check-input").is(":checked"))
    if (jQuery("#option-accredited-yes .form-check-input").is(":checked")) {
      jQuery("#customer_status").is(":visible") || (jQuery("#customer_status").html(jQuery("#markup_customer_status").html()),
        jQuery("#individual_info").html(jQuery("#markup_individual_info").html())),
        jQuery("#customer_status, #customer_interests, #individual_info, #get-in-touch-submit").addClass("show");
      1 == jQuery("#option-interests input[type=checkbox]:checked").length && jQuery(".option-managed-investment").is(":checked") ? jQuery("#recordType").val(jQuery("#recordTypeIndivFund").val()) : jQuery("#recordType").val(jQuery("#recordTypePlatform").val()),
        jQuery("#no_service").removeClass("show")
    } else
      jQuery("#option-accredited-no .form-check-input").is(":checked") ? (jQuery("#no_service").addClass("show"),
        jQuery("#customer_status, #customer_interests, #individual_info, #institution_info, #get-in-touch-submit").removeClass("show"),
        jQuery("#customer_status").html("<div></div>"),
        jQuery("#individual_info").html("<div></div>"),
        jQuery("#institution_info").html("<div></div>")) : (jQuery("#customer_status, #customer_interests, #individual_info, #institution_info, #no_service, #get-in-touch-submit").removeClass("show"),
        jQuery("#customer_status").html("<div></div>"),
        jQuery("#individual_info").html("<div></div>"),
        jQuery("#institution_info").html("<div></div>"));
}

document.addEventListener("DOMContentLoaded", function () {
  jQuery;
  jQuery(window).on("load", function (e) {
    jQuery("#webform-submission-get-in-touch-node-601-add-form").length && (updateFormStates(),
      initializeForm());
  });
  jQuery(window).on("click", function (e) {
    if(!(e.target.querySelector('#accredited_investor_def_dialog') || (e.target.id || e.target.parentElement.id) == 'accredited_investor_def_dialog' || e.target.classList.contains('ui-dialog-title') || e.target.classList.contains('ui-dialog-titlebar'))
      && jQuery("#accredited_investor_def_dialog").hasClass("ui-dialog-content")
    ){
      jQuery("#accredited_investor_def_dialog").dialog('close');
      jQuery("article").css("opacity", 1);
    }

  });
}, !1);

// Custom validations
jQuery(function ($) {
  function handleInputBlurFocus(inputId, errorId, emptyErrorMessage, regex, invalidErrorMessage) {
    var userHasInteracted = false;

    $(inputId).blur(function () {
      if (userHasInteracted) { // Only validate the field if the user has interacted with it
        addErrorMessageDiv(inputId, errorId, emptyErrorMessage, regex, invalidErrorMessage);
      }
    });

    $(inputId).focus(function () {
      userHasInteracted = true; // Update the flag when the user interacts with the field
      if (userHasInteracted) {
        removeErrorMessageDiv(errorId);
      }
    });
  }

  function addErrorMessageDiv(inputId, errorId, emptyErrorMessage, regex, invalidErrorMessage) {
    if (!jQuery(inputId).val() && $(errorId).length === 0 && !jQuery(inputId).is(":hidden")) {
      $(inputId).parent().append('<div id="' + errorId.replace('#', '') + '" class="form-error-message show" aria-hidden="false">' + emptyErrorMessage + '</div>');
      return true;
    }
    else if (regex && !regex.test(jQuery(inputId).val()) && !jQuery(inputId).is(":hidden")) {
      $(errorId).remove();
      $(inputId).parent().append('<div id="' + errorId.replace('#', '') + '" class="form-error-message show" aria-hidden="false">' + invalidErrorMessage + '</div>');
      return true;
    }
    else if (!jQuery(inputId).val() && !jQuery(inputId).is(":hidden")){
      return true;
    }
    return false;
  }

  function removeErrorMessageDiv(errorId) {
    $(errorId).remove();
  }

  function handleErrorInput(inputId, errorId, emptyErrorMessage, regex, invalidErrorMessage) {
    var userHasInteracted = false;
    if (inputId) {
      if (!this.value && $(errorId).length === 0) {
        $(inputId).parent().append('<div id="' + errorId.replace('#', '') + '" class="form-error-message show"  style="display:none" aria-hidden="false">' + emptyErrorMessage + '</div>');
      } else if (regex && !regex.test(this.value) && $(errorId).length === 0) {
        $(inputId).parent().append('<div id="' + errorId.replace('#', '') + '" class="form-error-message show" style="display:none"  aria-hidden="false">' + invalidErrorMessage + '</div>');
      }

      $(inputId).change(function () {
        jQuery(errorId).attr('displayerror', false);
        if (userHasInteracted && (this.value == '' || this.value == "Non-US")) {
          jQuery(errorId).attr('displayerror', true);
        }
      });
      $(inputId).blur(function () {
        showErrorMssg(inputId, errorId);
      });
      var previous;
      $(inputId).focus(function () {
        userHasInteracted = true;
        previous = this.value;
        jQuery('#errorCountryInst').css('display', 'none');
        jQuery('#errorStateInst').css('display', 'none');
      });
    }
  }

  function showErrorMssg(inputId, errorId){
    if ((!jQuery(inputId).val() || jQuery(inputId).val() == "Non-US" ) && inputId == '#00N3i00000AjjmZ' && jQuery(errorId).attr('displayerror') == 'true' && !jQuery(inputId).is(":hidden")) {
      jQuery('#errorCountryInst').css('display', 'block');
      jQuery('#errorCountryInst').addClass("show");
      return true;
    }
    if ((!jQuery(inputId).val() || jQuery(inputId).val() == "Non-US" ) && inputId == '#00N3i00000Ajjml' && jQuery(errorId).attr('displayerror') == 'true' &&  !jQuery(inputId).is(":hidden")) {
      jQuery('#errorStateInst').css('display', 'block');
      jQuery('#errorStateInst').addClass("show");
      return true;
    }
    return false;
  }

  function handleRadioErrors(inputId, errorId, errorMessage){
    $("div"+inputId).after('<div id="' + errorId.replace('#', '') + '" class="form-error-message show"  style="display:none" aria-hidden="false">' + errorMessage + '</div>');
    $(inputId).change(function () {
      jQuery(errorId).css("display", "none");
    });
  }

  function showRadioErrorMssg(inputId, errorId, errorMessage){
    let id = inputId.replace('#', '');
    if(jQuery('input[id="'+id+'"]:checked').val() == undefined && !jQuery(inputId).is(":hidden")){
      jQuery(errorId).css("display", "block");
      return true;
    }else{
      jQuery(errorId).css("display", "none");
    }
    return false;
  }

  function showCaptchaErrorMssg(errorId){
    if(grecaptcha.getResponse().length == 0){
      jQuery(errorId).css("display", "block");
      return true;
    }else{
      jQuery(errorId).css("display", "none");
    }
    return false;
  }

// Append the error message div when the page loads
  $('#edit-container-1').append('<div id="errorInterests" class="form-error-message show" aria-hidden="false">Please choose at least one interest</div>');

// Hide the error message by default
  $('#errorInterests').hide();

// Add a flag to track user interaction
  var userHasInteracted = false;

  $("#00N3i00000Dz1ib, #00N3i00000Dz1iY, #00N3i00000Dz1iZ, #00N3i00000Dz1ia").change(function () {
    if ($(this).is(":checked")) {
      userHasInteracted = true;
    }
    if (userHasInteracted) {
      checkInterests();
    }
  });

  function checkInterests() {
    var isChecked = $("#00N3i00000Dz1ib").is(":checked") || $("#00N3i00000Dz1iY").is(":checked") || $("#00N3i00000Dz1iZ").is(":checked") || $("#00N3i00000Dz1ia").is(":checked");
    if (!isChecked && userHasInteracted) {
      $('#errorInterests').show();
    } else {
      $('#errorInterests').hide();
    }
  }

  var inputValidations = [];
  var countryStateValidations = [];
  var radioStatusValidations = [];
  inputValidations.push({
    'input': '#first_name',
    'errorId': '#errorFirstName',
    'errorMssg': 'Please enter your first name',
    'regex': NAME_REGEX,
    'validationMssg': 'Please enter a valid first name'
  });
  inputValidations.push({
    'input': '#last_name',
    'errorId': '#errorLastName',
    'errorMssg': 'Please enter your last name',
    'regex': NAME_REGEX,
    'validationMssg': 'Please enter a valid last name'
  });
  inputValidations.push({
    'input': '#email',
    'errorId': '#errorEmail',
    'errorMssg': 'Please enter your email',
    'regex': EMAIL_REGEX,
    'validationMssg': 'Please enter a valid email'
  });
  inputValidations.push({
    'input': '#phone',
    'errorId': '#errorPhone',
    'errorMssg': 'Please enter your phone',
    'regex': PHONE_REGEX,
    'validationMssg': 'Please enter a valid phone'
  });

  inputValidations.push({'input' : '#company', 'errorId' : '#errorInstitutionName', 'errorMssg' : 'Please enter a valid institution name', 'regex' : INSTITUTIONAL_REGEX, 'validationMssg' : 'Please enter a valid institution name'});
  inputValidations.push({'input' : '#title', 'errorId' : '#errorInstitutionRole', 'errorMssg' : 'Please enter a valid institution role', 'regex' : INSTITUTIONAL_REGEX, 'validationMssg' : 'Please enter a valid institution role'});
  inputValidations.push({'input' : '#00N3i00000Ajjmj', 'errorId' : '#errorInstitutionType', 'errorMssg' : 'Type of institution is required'});
  inputValidations.push({'input' : '.type-of-account', 'errorId' : '#errorAccountType', 'errorMssg' : 'Type of Account is required'});
  inputValidations.push({'input' : '.other-account-type', 'errorId' : '#errorAccountOther', 'errorMssg' : 'Please enter a valid account type'});
  inputValidations.push({'input' : '#00N3i00000Ajjmm', 'errorId' : '#errorAssetsUnderManagement', 'errorMssg': 'Please enter a valid Assets Under Management type' });
  inputValidations.push({'input' : '#00N3i00000AjjmY', 'errorId' : '#errorPercentDigitalAssets', 'errorMssg': 'Please enter a valid Percent in Digital Assets type' });

  countryStateValidations.push({'input' : '#00N3i00000AjjmZ', 'errorId' : '#errorCountryInst', 'errorMssg' : 'Operating region/country is required'});
  countryStateValidations.push({'input' : '#00N3i00000Ajjml', 'errorId' : '#errorStateInst', 'errorMssg' : 'Operating state is required'});

  radioStatusValidations.push({'parent': '#00N3i00000Ajjmb', 'input' : '#00N3i00000Ajjmb', 'errorId' : '#errorContactMethod',  'errorMssg' : 'Please select your prefered contact method'});
  radioStatusValidations.push({'parent' : '#edit-00n3i00000dz1iw', 'input' : '#00N3i00000Dz1iW', 'errorId' : '#errorCustomerStatus', 'errorMssg' : 'Please select your customer status'});

  inputValidations.forEach(handleValidation);
  function handleValidation(validation) {
    handleInputBlurFocus(validation.input, validation.errorId, validation.errorMssg, validation.regex, validation.validationMssg);
  }

  countryStateValidations.forEach(handlecountryStateValidation);
  function handlecountryStateValidation(validation) {
    handleErrorInput(validation.input, validation.errorId, validation.errorMssg, validation.regex, validation.validationMssg);
  }

  radioStatusValidations.forEach(handleRadioValidation);
  function handleRadioValidation(validation) {
    handleRadioErrors(validation.parent, validation.errorId, validation.errorMssg);
  }
  handleRadioErrors('#edit-captcha-submit .webform-flex--container', "#errorCaptcha", "Please confirm you are a human");

  jQuery("#webform-submission-get-in-touch-node-601-add-form").on("submit", {'inputValidations': inputValidations,
    'countryStateValidations' : countryStateValidations, 'radioStatusValidations' : radioStatusValidations}, function (event) {
    inValid = false;
    console.log("webform submit action");
    jQuery.each(event.data.inputValidations, function (i, validation) {
      if(addErrorMessageDiv(validation.input, validation.errorId, validation.errorMssg, validation.regex, validation.validationMssg)) {
        inValid = true;
      }
    });
    jQuery.each(event.data.countryStateValidations, function (i, validation) {
      jQuery(validation.errorId).attr('displayerror', true);
      if(showErrorMssg(validation.input, validation.errorId)){
        inValid = true;
      }
    });
    jQuery.each(event.data.radioStatusValidations, function (i, validation) {
      if(showRadioErrorMssg(validation.input, validation.errorId, validation.errorMssg)){
        inValid = true;
      }
    });
    var isChecked = $("#00N3i00000Dz1ib").is(":checked") || $("#00N3i00000Dz1iY").is(":checked") || $("#00N3i00000Dz1iZ").is(":checked") || $("#00N3i00000Dz1ia").is(":checked");
    if (!isChecked) {
      $('#errorInterests').show();
      inValid = true;
    }
    if(showCaptchaErrorMssg("#errorCaptcha")){
      inValid=true;
    }

    if(inValid){
      event.preventDefault();
      jQuery(".form-alert").addClass("show");
      var t = jQuery(".form-alert").offset().top - 100;
      jQuery("html, body").animate({
        scrollTop: t
      }, 400);
    }
    // continue submitting the form.
  });

// Get the radio buttons and the select box
  let radios = document.getElementsByName('00N3i00000Dz1id');
  let countryId = document.getElementById('00N3i00000AjjmZ');
  let stateId = document.getElementById('00N3i00000Ajjml');

// Function to change the label and first option of the select box
  function changeLabelAndOption() {
    let label = countryId.previousElementSibling;
    let stateLabel = stateId.previousElementSibling;
    let firstOption = countryId.options[0];
    let stateOption = stateId.options[0];

    if (radios[0].checked) {     // Assuming 'Institution' is the first radio button
      label.textContent = 'Operating Country/Region*';
      stateLabel.textContent = 'Operating State*';
      firstOption.text = 'Operating Country/Region*';
      stateOption.text = 'Operating State*';
      jQuery('#edit-asset-percent-operating-location').css('flex-direction','column');
    } else {
      label.textContent = 'Residing Country/Region*';
      stateLabel.textContent = 'Residing State*';
      firstOption.text = 'Residing Country/Region*';
      stateOption.text = 'Residing State*';
      jQuery('#edit-asset-percent-operating-location').css('flex-direction','column-reverse');
    }
  }

  // Function to change the error message
  function changeErrorMessage() {
    let errorMessage = document.getElementById('errorCountryInst');
    let errorMessageState = document.getElementById('errorStateInst');
    if (errorMessage && errorMessageState) {
      if (radios[0].checked) {
        errorMessage.textContent = 'Operating region/country is required';
        errorMessageState.textContent = 'Operating state is required';
      } else {
        errorMessage.textContent = 'Residing region/country is required';
        errorMessageState.textContent = 'Residing state is required';
      }
    }
  }

  $(document).on('click', function (e) {
    if (!$(e.target).is("#00N3i00000Dz1ib, #00N3i00000Dz1iY, #00N3i00000Dz1iZ, #00N3i00000Dz1ia")) {
      checkInterests();
    }
  });

  // Add event listeners to the radio buttons
  for (let i = 0; i < radios.length; i++) {
    radios[i].addEventListener('change', function () {
      changeLabelAndOption();
      changeErrorMessage();
    });
  }
});
