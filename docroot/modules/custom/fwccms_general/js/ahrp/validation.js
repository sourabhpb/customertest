(function ($, Drupal) {
  Drupal.behaviors.ahrpSearchValidation = {
    attach: function (context, settings) {
      // search validation
      $(document)
        .off('submit.ahrpSearchValidation')
        .on('submit.ahrpSearchValidation', '#views-exposed-form-search-page', function (e) {
          var inputVal = $('input[name="keywords"]', this).val();
          if (!inputVal || !inputVal.trim()) {
            e.preventDefault();
          }
        });

      // --- Function to open accordion from hash ---
      function openAccordionFromHash(hash) {
        if (!hash) return;
        var id = hash.startsWith('#') ? hash.substring(1) : hash;
        var el = document.getElementById(id);

        if (el) {
          var $accordion = $(el);
          // reset others
          $('.accordion-header.active', context).removeClass('active');
          $('.accordion-content', context).hide();

          // open target
          $accordion.find('.accordion-header').addClass('active');
          $accordion.find('.accordion-content').show();

          // smooth scroll to the element
          $('html, body').animate(
            { scrollTop: $accordion.offset().top },
            500
          );
        }
      }

      // --- Handle initial page load ---
      openAccordionFromHash(window.location.hash);

      // --- On hash change  ---
      $(window)
        .off('hashchange.ahrpAccordionToggle')
        .on('hashchange.ahrpAccordionToggle', function () {
          openAccordionFromHash(window.location.hash);
        });

      // --- Handle anchor clicks ---
      $('a[href*="#"]', context)
        .once('ahrpAccordionClick')
        .on('click', function (e) {
          var href = $(this).attr('href');
          if (!href) return;

          var hash = href.includes('#') ? href.split('#')[1] : null;
          var linkPath = href.split('#')[0] || window.location.pathname;
          var currentPath = window.location.pathname;

          if (linkPath === currentPath) {
            e.preventDefault();
            if (window.location.hash === '#' + hash) {
              // same hash → force reopen
              openAccordionFromHash('#' + hash);
            } else {
              // triggers hashchange → opens automatically
              window.location.hash = hash;
            }
          }
        });
    }
  };
})(jQuery, Drupal);

/**
 * Stack Card Animation Handler
 *
 * This script creates a stacking card effect where cards with class 'stack-card'
 * inside a 'stack-container' stack on top of each other as the user scrolls.
 * Each card sticks below the heading of the previous card, creating a cascading effect.
 *
 * How it works:
 * 1. Cards use CSS position: sticky to stick at specific positions
 * 2. JavaScript calculates the sticky top position for each card based on previous headings
 * 3. All cards are adjusted to have equal ending positions to prevent content from
 *    scrolling underneath them
 * 4. Once all cards are stacked, they scroll together with the rest of the page
 *
 * Required CSS:
 * - .stack-container { position: relative; }
 * - .stack-card { position: sticky; }
 *
 * Required HTML structure:
 * <div class="stack-container">
 *   <div class="stack-card">
 *     <h2>Card heading</h2>
 *     <!-- card content -->
 *   </div>
 *   <!-- more stack-card elements -->
 * </div>
 */
(function ($, Drupal, debounce) {
  /**
   * Calculate and apply sticky positions for all stack card containers
   *
   * This function:
   * - Finds all stack containers on the page
   * - Calculates sticky positions based on heading heights
   * - Adjusts card heights to ensure they all end at the same point
   * - Sets container min-height to prevent layout issues
   */
  function calculateStickyPositions() {
    const containers = document.querySelectorAll('.coh-style-stack-container');

    if (!containers.length) return;

    containers.forEach((container) => {
      container.removeAttribute('data-wow-duration');
      container.removeAttribute('data-wow-delay');
      const cards = container.querySelectorAll('.coh-style-stack-card');

      if (!cards.length) return;

      // Before doing anything make sure we are starting from a clean slate.
      resetContainer(container, cards);

      // Check if sticky positioning is enabled via CSS
      // If not (e.g., on mobile), skip calculations
      const firstCardPosition = window.getComputedStyle(cards[0]).position;
      if (firstCardPosition !== 'sticky') {
        resetContainer(container, cards);
        return;
      }

      // Calculate positions and heights
      const cardStates = calculateCardStates(cards);
      const maxHeight = Math.max(...cardStates.map(state => state.originalHeight));

      // Apply calculated heights and positions to cards
      applyCardStyles(cardStates, maxHeight);

      // Set container height to prevent white space
      setContainerHeight(container, cards[cards.length - 1], maxHeight);
    });
  }

  /**
   * Calculate the state (position, height, heading) for each card
   *
   * @param {NodeList} cards - Collection of stack-card elements
   * @returns {Array} Array of card state objects
   */
  function calculateCardStates(cards) {
    let accumulatedTop = 10;
    const cardStates = [];

    cards.forEach((card, index) => {
      const heading = card.querySelector('h2, h3, .stack-card-heading');
      const originalHeight = card.offsetHeight;

      cardStates.push({
        element: card,
        stickyTop: accumulatedTop,           // Where this card should stick
        originalHeight: originalHeight,       // Original card height
        headingHeight: heading ? heading.offsetHeight : 0
      });

      // Accumulate heading height for next card's position
      // (skip last card as there's no card after it)
      if (heading && index < cards.length - 1) {
        const styles = window.getComputedStyle(heading);
        const marginTop = parseFloat(styles.marginTop) || 0;
        const marginBottom = parseFloat(styles.marginBottom) || 0;
        accumulatedTop += heading.offsetHeight + marginTop + marginBottom + 20;
      }
    });

    return cardStates;
  }

  /**
   * Apply calculated styles (position, height) to each card
   *
   * Each card gets:
   * - A sticky top position based on previous headings
   * - An adjusted height so all cards end at the same point when stacked
   *
   * @param {Array} cardStates - Array of card state objects
   * @param {number} maxHeight - Height of the tallest card
   */
  function applyCardStyles(cardStates, maxHeight) {
    cardStates.forEach((state, index) => {
      const card = state.element;

      // Set where this card should stick
      card.style.top = state.stickyTop + 'px';
      card.removeAttribute('data-wow-duration');
      card.removeAttribute('data-wow-delay');

      // Calculate offset compensation
      // This ensures all cards end at the same visual point
      // by adding extra height to cards that stick higher
      let offsetCompensation = 0;
      for (let i = index + 1; i < cardStates.length; i++) {
        offsetCompensation += (cardStates[i].stickyTop - cardStates[i - 1].stickyTop);
      }

      // Final height = base height + offset compensation
      const finalHeight = maxHeight + offsetCompensation;

      card.style.minHeight = finalHeight + 'px';
      card.style.overflow = 'hidden';
    });
  }

  /**
   * Set the container height to end exactly where the last card ends
   * This prevents excess white space below the stacked cards
   *
   * @param {Element} container - The stack container element
   * @param {Element} lastCard - The last stack card element
   * @param {number} maxHeight - Height of the tallest card
   */
  function setContainerHeight(container, lastCard, maxHeight) {
    const containerHeight = lastCard.offsetTop + maxHeight;
    container.style.minHeight = containerHeight + 'px';
  }

  /**
   * Reset all JS-applied styles for a container and its cards
   * Used when sticky positioning is disabled (e.g., on mobile)
   *
   * @param {Element} container - The stack container element
   * @param {NodeList} cards - Collection of stack-card elements
   */
  function resetContainer(container, cards) {
    cards.forEach(card => {
      card.style.top = '';
      card.style.minHeight = '';
      card.style.overflow = '';
    });
    container.style.minHeight = '';
  }

  function toggleFirstCardShadow() {
    const firstCard = document.querySelector('.coh-style-stack-card');
    if (!firstCard) return;
    // Add a helper class for first card
    firstCard.classList.add('first');
    const rect = firstCard.getBoundingClientRect();
    // Add shadow when sticky activates (top of viewport)
    if (rect.top <= 20) {
      firstCard.classList.add('stuck');
    } else {
      firstCard.classList.remove('stuck');
    }
  }

  window.addEventListener('scroll', Drupal.debounce(toggleFirstCardShadow, 250));
  window.addEventListener('resize', Drupal.debounce(toggleFirstCardShadow, 250));
  // Also call on page load/init
  toggleFirstCardShadow();

  // Initialize on page load
  window.addEventListener('load', calculateStickyPositions);

  // Recalculate on window resize (handles viewport changes)
  window.addEventListener('resize', Drupal.debounce(calculateStickyPositions, 250));

  // Run immediately if DOM is already loaded
  if (document.readyState === 'complete') {
    calculateStickyPositions();
  }
})(jQuery, Drupal, Drupal.debounce);
