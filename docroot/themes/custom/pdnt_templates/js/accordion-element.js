// this is for original SPS accordion elements
// the view/close text is set in js
// @TODO: convert legacy components to new so view/close is set in cohesion
(function ($) {
  var closeText = 'Close All';
  var openText = 'View All';
  var headers = $(".accordion-header");
  var contentAreas = $(".accordion-content");
  var expandLink = $(".accordion-expand-collapse a").not('.view').not('.close');
  var headerCount = 1;
  var contentAreaCount = 1;

  // This routine checks if there is an anchor directive that opens
  // one of the accordions. It will add an active class. Then the plus/minus
  // icon will display correctly.
  document.addEventListener("DOMContentLoaded", function () {
    const hash = window.location.hash;

    if (hash) {
      const parts = hash.split("#").filter(Boolean); // removes empty strings
      const firstItem = parts[0];

      document.querySelectorAll('h4').forEach(h4 => {
        const href = h4.getAttribute('href');
        if (href) {
          const selectedItem = href.split("#").filter(Boolean)[0];
          if (selectedItem === firstItem) {
            const anchorTag = h4;
            anchorTag.classList.add("active");
          }
        }
      });
    }
  });

  const findNthOccurence = (string, nth, char) => {
    let index = 0
    for (let i = 0; i < nth; i += 1) {
      if (index !== -1) index = string.indexOf(char, index + 1)
    }
    return index
  }

  // custom styles to add as attribute
  const styles = {
    display: "block"
  };

  // Loop through each accordion header and assign id
  headers.each(function() {
    $(this).attr('href', 'accordion_' + (headerCount++));
  });
  // Loop through each accordion content area and assign id
  contentAreas.each(function() {
    $(this).attr('id',   'accordion_' + (contentAreaCount++));
  });

  // hide all content areas to start (already hidden in css too)
  contentAreas.hide();

  // heading click event
  headers.click(function () {
    var headerElement = $(this);
    var panel = $(this).next();
    var isOpen = panel.is(":visible");

    headerElement.toggleClass("active");

    // open or close as necessary
    panel[isOpen ? "slideUp" : "slideDown"]()
      // trigger the correct custom event
      .trigger(isOpen ? "hide" : "show");
    // stop the link from causing a pagescroll
    return false;
  });

  // hook up the expand/collapse all
  expandLink.click(function (e) {
    e.preventDefault();

    var targetExpandLink = $(this);
    var targetAccordion = targetExpandLink.parent().parent();
    var targetHeaders = targetAccordion.find(".accordion-header");

    var isAllOpen = !targetExpandLink.data("isAllOpen");

    contentAreas = targetAccordion.find(".accordion-content");
    contentAreas[isAllOpen ? "slideDown" : "slideUp"]();

    targetExpandLink
      .text(isAllOpen ? closeText : openText)
      .data("isAllOpen", isAllOpen);

    if (isAllOpen) {
      targetHeaders.addClass("active");
    } else {
      targetHeaders.removeClass("active");
    }
  });

  contentAreas.on({
    // whenever we open a panel, check to see if they're all open
    // if all open, swap the button to collapser
    show: function () {
      var targetExpandLink = $(this).parent().parent().find('a:first').not('.view').not('.close');
      var targetContentAreas = $(this).parent().parent().find('.accordion-content');
      var isAllOpen = !targetContentAreas.is(":hidden");
      if (isAllOpen) {
        targetExpandLink.text(closeText).data("isAllOpen", true);
      }
    },
    // whenever we close a panel, check to see if they're all open
    // if not all open, swap the button to expander
    hide: function () {
      var targetExpandLink = $(this).parent().parent().find('a:first').not('.view').not('.close');
      var targetContentAreas = $(this).parent().parent().find('.accordion-content');
      var isAllOpen = !targetContentAreas.is(":hidden");
      if (!isAllOpen) {
        targetExpandLink.text(openText).data("isAllOpen", false);
      }
    },
  });

  // Open Accordions Via keyboard
  headers.keypress(function () {
    var headerElement = $(this);
    var panel = $(this).next();
    var isOpen = panel.is(":visible");

    headerElement.toggleClass("active");

    // open or close as necessary
    panel[isOpen ? "slideUp" : "slideDown"]()
      // trigger the correct custom event
      .trigger(isOpen ? "hide" : "show");
    // stop the link from causing a pagescroll
    return false;
  });

  // Getting current url and string after'#'
  var url = location.href;
  //var hash = '#' + url.substring(url.indexOf('#')+1);
  var firstOccurenceIndex = findNthOccurence(url, 1, '#');
  var secondOccurenceIndex = findNthOccurence(url, 2, '#')
  if(firstOccurenceIndex > 0){
    if(secondOccurenceIndex > 0) {
      var hashFirstOccurence = '#' + url.substring(findNthOccurence(url, 1, '#') + 1, secondOccurenceIndex);
    }else var hashFirstOccurence = '#' + url.substring(findNthOccurence(url, 1, '#') + 1);
    //Default accordion open
    if($( hashFirstOccurence + '.accordion-header').length > 0 ) $( hashFirstOccurence + '.accordion-header').addClass("active");
    if($('div' + hashFirstOccurence + '.accordion-content').length > 0 ) $('div' + hashFirstOccurence + '.accordion-content').css(styles);

    if(secondOccurenceIndex > 0){
      var hashSecondOccurence = '#' + url.substring(secondOccurenceIndex + 1);
      if($('div' + hashFirstOccurence + '.accordion-content').find(hashSecondOccurence).length > 0){
        $('html, body').animate({
          scrollTop: $('div' + hashFirstOccurence + '.accordion-content').find(hashSecondOccurence).offset().top - 50
        }, 2000);
      }
    }
  }

  var anchorLinks = document.querySelectorAll("a[href^='#']");

  // Add click event listeners to each anchor link
  anchorLinks.forEach(function (link){
    link.addEventListener("click", function (e){
      var accordionID = e.target.getAttribute("href");
      // This functionality should only be applied when scrolling in same page.
      if(e.target.getAttribute("target") !== '_blank') {
        var ids = accordionID.split('#').filter(String);
        ids.forEach((id) => {
          var accordion = document.getElementById(id);
          // We only have to apply this scrolling if it's part of either accordion-header / accordion-content
          if (accordion && (accordion.classList.contains('accordion-header') || accordion.classList.contains('accordion-content'))) {
            document.querySelector("#" + id).scrollIntoView({behavior: 'smooth'});
            document.querySelector("#" + id).click();
          }
        });
      }

    });
  });
})(jQuery);
