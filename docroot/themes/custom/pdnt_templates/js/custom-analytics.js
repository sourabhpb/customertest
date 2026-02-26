(function ($, drupalSettings) {
  if (drupalSettings.google_analytics) {
    var headers = $(".accordion-header");
    var expandLinks = $(".accordion-expand-collapse a");

    // accordion header click event
    headers.click(function () {
      var targetHeader = $(this);
      var isOpen = targetHeader.hasClass("active");

      // send event when accordion opens
      if (isOpen) {
        var headerText = targetHeader.text();
        sendToGA(headerText);
      }
      return false;
    });

    // expand all send event
    expandLinks.click(function (e) {
      e.preventDefault();
      var targetExpandLink = $(this);
      var targetAccordion = targetExpandLink.parent().parent();
      var targetHeaders = targetAccordion.find(".accordion-header");

      // send events for all target accordions
      targetHeaders.each(function () {
        var header = $(this);
        var isOpen = header.hasClass("active");
        if (isOpen) {
          var headerText = header.text();
          sendToGA(headerText);
        }
      });
    });
  }
})(jQuery, drupalSettings);

function sendToGA(label) {
  gtag("event", "Click", {
    event_category: "Accordions",
    event_label: label,
    transport_type: "beacon",
  });
}
