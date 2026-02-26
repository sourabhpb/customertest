// This script displays the back to top button on pages.
// To install, add the Back to Top Template Component to a page or,
// for use on every page, the master template.

// Get the button:
const button = document.getElementById("button-back-to-top");

// Check if we have a back to top button
if (button != null && button.hasAttribute("data-btn-back-to-top")){
  // Pixel value from the top of the page to the
  // point where the button should be displayed
  const backToTopDisplay = stripLetters(button.getAttribute("data-btn-back-to-top"));

// When the user scrolls down the scrollStart value, show the button
  window.onscroll = function() {scrollFunction(backToTopDisplay)};
}

function scrollFunction(backToTopValue) {
  const backToTop = backToTopValue;
  if (document.body.scrollTop > backToTop || document.documentElement.scrollTop > backToTop) {
    button.style.display = "block";
  } else {
    button.style.display = "none";
  }
}

// If the user enters letters such as px or rem, they are stripped out.
function stripLetters(input) {
  return input.replace(/\D/g, '');
}
