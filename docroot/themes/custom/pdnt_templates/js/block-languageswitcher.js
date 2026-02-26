(function ($, Drupal) {
  Drupal.behaviors.languageSwitcher = {
    attach: function (context, settings) {
      // Select each list item (li) within the language switcher block on the landing page
      $('.page-node-type-page.landing-page #block-languageswitcher ul.links li').each(function () {
        // Find the anchor tag (a) within the current list item
        let link = $(this).find('a');
        // Get the text of the anchor tag (this is the language name)
        let val = link.text();
        // Set the 'aria-label' attribute to the language name for accessibility
        // Set the 'title' attribute to 'Language Selection' for additional context
        link.attr({ 'aria-label': val, 'title': 'Language Selection' });
      });
    }
  };
})(jQuery, Drupal);
