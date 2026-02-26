jQuery(function ($) {
  $(document).ready( function () {
    // Because the user login form lives outside of Site Studio,
    // Custom styles don't always work due to the difference in html structure.

    // On page load, set the width of the user login form to match the header container width
    var headerContainerWidth = $(".coh-style-fidelity-content-container").children(".coh-row").width() + "px";
    $("#user-login-form").width(headerContainerWidth);

    // If the user resizes the window, need to update the form width.
    $( window ).on( "resize", function() {
      headerContainerWidth = $(".coh-style-fidelity-content-container").children(".coh-row").width() + "px";
      $("#user-login-form").width(headerContainerWidth);
    });
  });
});
