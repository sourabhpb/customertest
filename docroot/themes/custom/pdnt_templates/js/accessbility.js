(function ($) {
    // Accessibility for site's skip link
    $('a.skip-link').attr('role', 'link');
    $('a.skip-link').attr('aria-label', 'Skip to main content');

    // Accessibility for site studio modal close button
    $('button.coh-modal-close-button').attr('aria-label', 'close modal dialog');

    $(document).ready(function () {
        // Language Selector search box field gets selected by keyboard events
        var searchField = $('.select2-selection');
        $(searchField).keyup(function () {
            var inputField = $('input.select2-search__field');
            event.preventDefault();
            if (event.keyCode === 13 || 19 || (17 & 19)) {
                inputField?.select();
            }
        });
    });

  //country dropdown set max-height above 300% screen size.
  let currentZoomLevel = Math.round(window.devicePixelRatio * 100);

  window.onload = adjustHeight;
  window.addEventListener('resize', adjustHeight);

  function adjustHeight() {
    const browserZoomLevel = Math.round(window.devicePixelRatio * 100);
    let myList = document.getElementById("select2-edit-lang-dropdown-select--2-results") || document.getElementById("select2-cta_countries-results");
    // Check if myList is not null before accessing its style property
    if(myList !== null && myList !== undefined){
      myList.style.maxHeight = browserZoomLevel >= 500 ? '5.7rem' : '12.5rem';
    }
  }

  setInterval(function() {
    let newZoomLevel = Math.round(window.devicePixelRatio * 100);
    if (newZoomLevel !== currentZoomLevel) {
      currentZoomLevel = newZoomLevel;
      adjustHeight();
    }
  }, 1000); // Check every second

  let myHamburger = document.getElementById('hamburger-menu');
  function doMenuOpen () {
    myHamburger.setAttribute('aria-label', 'Hamburger Menu');
    myHamburger.setAttribute('title', 'Hamburger Menu');
  }
//Closing Navigation on ESC
  $(window).on('keyup', function (e) {
    if (e.keyCode === 27) {
      doMenuEscClose();
    }
  });

  function doMenuClose () {
    myHamburger.setAttribute('aria-label', 'Close Button');
    myHamburger.setAttribute('title', 'Close Hamburger Menu');
  }
  function doMenuEscClose () {
    $('.menu-level-1').removeClass('mobile-menu-active');
    $('.hamburger-menu').removeClass('animateMainNav');
    $('.mobile-menu-toggle').removeClass('animateMainNav-expanded');
    myHamburger.setAttribute('aria-expanded', false);
    myHamburger.setAttribute('aria-label', 'Hamburger Menu');
    myHamburger.setAttribute('title', 'Hamburger Menu');

  }
  if(myHamburger){
    myHamburger.addEventListener('click', function () {
      if (myHamburger.classList.contains('animateMainNav-expanded')) {
        doMenuOpen();
      } else {
        doMenuClose();
      }
    }, false);
  }

// Restirict Focus is moving out of Hamburger Menu Model PopUp.
// focus management variables
  var $focusableInNav,
    $firstFocusableElement,
    $lastFocusableElement;

  $(document).ready(function() {
    $focusableInNav = $('.menu-level-1 [href], .mobile-menu [href]');
    if ($focusableInNav.length && $(window).width() < 1400) {
      $firstFocusableElement = $focusableInNav.first();
      $lastFocusableElement = $focusableInNav.last();
    }
    addEventListeners();
  });

  function addEventListeners() {
    if (typeof ($firstFocusableElement) !== "undefined" && $firstFocusableElement !== null) {
      $firstFocusableElement.on("keydown", moveFocusToBottom);
    }
    if (typeof ($lastFocusableElement) !== "undefined" && $lastFocusableElement !== null) {
      $lastFocusableElement.on("keydown", moveFocusToTop);
    }
  }

  function moveFocusToTop(e) {
    if (e.key === "Tab" && !e.shiftKey) {
      e.preventDefault();
      $firstFocusableElement.focus();
    }
  }

  function moveFocusToBottom(e) {
    if (e.key === "Tab" && e.shiftKey) {
      e.preventDefault();
      $lastFocusableElement.focus();
    }
  }
// Accessibility for Accordions
  var headers = $(".accordion-header");
  // accordion header click event
  headers.click(function (e) {
    e.preventDefault();
    var targetHeader = $(this);
    var isOpen = targetHeader.hasClass("active");
    // set aria-expanded value accordion opens/Closed
    if (isOpen) {
      targetHeader.attr('aria-expanded' , 'true');
    }
    else {
      targetHeader.attr('aria-expanded' , 'false');
    }
    return false;
  });
  // Accessibility for Accordions with Enter Key
  $(document).ready(function() {
    $(".accordion-header").keyup(function(event) {
      if (event.which === 13) {
        var targetHeader = $(this);
        var isOpen = targetHeader.hasClass("active");
        // set aria-expanded value accordion opens/Closed
        if (isOpen) {
          targetHeader.attr('aria-expanded' , 'true');
        }
        else {
          targetHeader.attr('aria-expanded' , 'false');
        }
      }
    });

  });

  (function($) {
    if (typeof ($.fn.select2) !== "undefined" && $.fn.select2 !== null) {
      var Defaults = $.fn.select2.amd.require('select2/defaults');

      $.extend(Defaults.defaults, {
        dropdownPosition: 'auto'
      });

      var AttachBody = $.fn.select2.amd.require('select2/dropdown/attachBody');

      var _positionDropdown = AttachBody.prototype._positionDropdown;

      AttachBody.prototype._positionDropdown = function() {

        var $window = $(window);

        var isCurrentlyAbove = this.$dropdown.hasClass('select2-dropdown--above');
        var isCurrentlyBelow = this.$dropdown.hasClass('select2-dropdown--below');

        var newDirection = null;

        var offset = this.$container.offset();

        offset.bottom = offset.top + this.$container.outerHeight(false);

        var container = {
          height: this.$container.outerHeight(false)
        };

        container.top = offset.top;
        container.bottom = offset.top + container.height;

        var dropdown = {
          height: this.$dropdown.outerHeight(false)
        };

        var viewport = {
          top: $window.scrollTop(),
          bottom: $window.scrollTop() + $window.height()
        };

        var enoughRoomAbove = viewport.top < (offset.top - dropdown.height);
        var enoughRoomBelow = viewport.bottom > (offset.bottom + dropdown.height);

        var css = {
          left: offset.left,
          top: container.bottom
        };

        // Determine what the parent element is to use for calciulating the offset
        var $offsetParent = this.$dropdownParent;

        // For statically positoned elements, we need to get the element
        // that is determining the offset
        if ($offsetParent.css('position') === 'static') {
          $offsetParent = $offsetParent.offsetParent();
        }

        var parentOffset = $offsetParent.offset();

        css.top -= parentOffset.top;
        css.left -= parentOffset.left;

        var dropdownPositionOption = this.options.get('dropdownPosition');

        if (dropdownPositionOption === 'above' || dropdownPositionOption === 'below') {
          newDirection = dropdownPositionOption;
        } else {

          if (!isCurrentlyAbove && !isCurrentlyBelow) {
            newDirection = 'below';
          }

          if (!enoughRoomBelow && enoughRoomAbove && !isCurrentlyAbove) {
            newDirection = 'above';
          } else if (!enoughRoomAbove && enoughRoomBelow && isCurrentlyAbove) {
            newDirection = 'below';
          }

        }

        if (newDirection == 'above' ||
          (isCurrentlyAbove && newDirection !== 'below')) {
          css.top = container.top - parentOffset.top - dropdown.height;
        }

        if (newDirection != null) {
          this.$dropdown
            .removeClass('select2-dropdown--below select2-dropdown--above')
            .addClass('select2-dropdown--' + newDirection);
          this.$container
            .removeClass('select2-container--below select2-container--above')
            .addClass('select2-container--' + newDirection);
        }

        this.$dropdownContainer.css(css);

      };
    }
  })(window.jQuery);

})(jQuery);
