/*
This script adds an aria label to the slider previous and next buttons. */

const observer = new MutationObserver(() => {
  // Add aria-labels to slick buttons
  const nextButton = document.querySelector(".slick-next");
  const prevButton = document.querySelector(".slick-prev");

  if (nextButton) {
    nextButton.setAttribute("aria-label", "Next slide");
  }

  if (prevButton) {
    prevButton.setAttribute("aria-label", "Previous slide");
  }

  // Stop observing once all are handled
  if (nextButton && prevButton) {
    observer.disconnect();
  }
});

// Start observing the document body for changes
observer.observe(document.body, {
  childList: true,
  subtree: true
});

/*
This script watches for the addition of the 'aria-selected' attribute by code in
Slick.js. The term does not apply to buttons. It generates an Accessibility error.
*/

const ariaObserver = new MutationObserver((mutations, obs) => {
  const target = document.querySelector('button[aria-selected]');
  if (target) {
    document.querySelectorAll('button[aria-selected]').forEach(button => {
      button.removeAttribute('aria-selected');
    });
    obs.disconnect();
  }
});

ariaObserver.observe(document.body, {
  childList: true,
  subtree: true
});
