// this is for updated cohesion components
// with view/close text controlled through cohesion
(function ($) {
  var contentAreas = $(".accordion-content");
  var expandLinkView = $(".accordion-expand-collapse a.view");
  var expandLinkClose = $(".accordion-expand-collapse a.close");

  // view all link
  expandLinkView.click(function(e) {
    e.preventDefault();

    // set up target elements
    var targetExpandLink = $(this);
    var targetCloseLink = $(this).parent().find('.close');
    var targetAccordion = targetExpandLink.parent().parent();
    var targetHeaders = targetAccordion.find(".accordion-header");

    // hide and close links
    targetExpandLink.hide();
    targetCloseLink.show();

    // active class on headers
    targetHeaders.addClass("active");
    targetHeaders.attr('aria-expanded' , 'true');

    // accordion content
    contentAreas = targetAccordion.find(".accordion-content");
    contentAreas.slideDown();

  });

  // close all link
  expandLinkClose.click(function(e) {
    e.preventDefault();

    // set up target elements
    var targetCloseLink = $(this);
    var targetExpandLink = $(this).parent().find('.view');
    var targetAccordion = targetCloseLink.parent().parent();
    var targetHeaders = targetAccordion.find(".accordion-header");

    // hide and close links
    targetCloseLink.hide();
    targetExpandLink.show();

    // active class on headers
    targetHeaders.removeClass("active");
    targetHeaders.attr('aria-expanded' , 'false');

    // accordion content
    contentAreas = targetAccordion.find(".accordion-content");
    contentAreas.slideUp();

  });

  contentAreas.on({
    // whenever we open a panel, check to see if they're all open
    // if all open, swap the button to collapser
    show: function () {
      var targetExpandLink = $(this).parent().parent().find('a.view');
      var targetCloseLink = $(this).parent().parent().find('a.close');
      var targetContentAreas = $(this).parent().parent().find('.accordion-content');
      var isAllOpen = !targetContentAreas.is(":hidden");
      if (isAllOpen) {
        targetCloseLink.show();
        targetExpandLink.hide();
      }
    },
    // whenever we close a panel, check to see if they're all open
    // if not all open, swap the button to expander
    hide: function () {
      var targetExpandLink = $(this).parent().parent().find('a.view');
      var targetCloseLink = $(this).parent().parent().find('a.close');
      var targetContentAreas = $(this).parent().parent().find('.accordion-content');
      var isAllOpen = !targetContentAreas.is(":hidden");
      if (isAllOpen) {
        targetCloseLink.hide();
        targetExpandLink.show();
      }
    },
  });
})(jQuery);
