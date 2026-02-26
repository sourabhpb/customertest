(function ($, Drupal) {
  'use strict';
  /*
   * This section handles select2 Language screen reader issues
  */

  $(document).ready(function (){

    // This is the currently selected language
    const selectedLanguage = $('#select2-edit-lang-dropdown-select--2-container').attr('title');
    // This is the string used by the aria-label of the selected language
    const languageSelectedLabel = selectedLanguage + ", selected ";

    // This handles a keyboard keydown button event
    $(document).on('keydown',function(e) {
      if (e.target.className === 'select2-search__field' && e.which !== 13) {
        resetLanguageList();
        $("li.select2-results__option:contains('" + selectedLanguage + "')")
          .attr('aria-selected', true)
          .attr('aria-label', languageSelectedLabel);
      }
    })

    // This handles a keyboard keyup button event
    $(document).on('keyup',function(e) {
      if (e.target.className === 'select2-search__field' && e.which !== 13) {
        resetLanguageList();
        // This handles highlighting
        if ($("li.select2-results__option").attr("class") === "select2-results__option select2-results__option--highlighted") {
          // Highlight with a blue background and set aria label to selected
          $("li.select2-results__option:contains('" + selectedLanguage + "')")
            .attr('aria-selected', true)
            .attr('aria-label', languageSelectedLabel)
            .css('background-color', '#5897fb')
            .css('color', '#ffffff')
        } else {
          // Highlight with a grey background
          $("li.select2-results__option:contains('" + selectedLanguage + "')")
            .css('background-color', '#d8d8d8')
            .css('color', '#333333')
        }
      }
      // Look for the enter key and set the selected language option
      if (e.target.className === 'select2-search__field' && e.which === 13) {
        $("li.select2-results__option:contains('" + selectedLanguage + "')")
          .attr('aria-selected', true)
          .attr('aria-label', languageSelectedLabel);
      }
    })

    // This handles the mouse click event
    $(document).on('click', function(e){
      if (e.target.className === 'select2-selection__rendered') {
        resetLanguageList();
        $("li.select2-results__option:contains('" + selectedLanguage + "')")
          .attr('aria-selected', true)
          .attr('aria-label', languageSelectedLabel);
      }
    });

    // FUNCTION to modify the Language list
    function resetLanguageList() {
      // Loop through the language list items
      $('li.select2-results__option').each(function(e){
        // This fixes the Windows screen reader
        // not announcing non-latin characters
        let myLanguage = $(this).html();
        let languageID = $(this).attr('id').slice(-2);
        switch (languageID) {
          case 'hi':
            myLanguage = 'Hindi';
            break;
          case 'ko':
            myLanguage = 'Korean';
            break;
          case 'ja':
            myLanguage = 'Japanese';
            break;
          case 'ns':
            myLanguage = 'Simplified Chinese';
            break;
        }
        // Reset aria-selected to false so
        // screen readers don't lock in and only announce the current language
        $(this).attr('aria-label', myLanguage).attr('aria-selected', 'false');
      });
    }

  }) // END document ready

})(jQuery, Drupal);
