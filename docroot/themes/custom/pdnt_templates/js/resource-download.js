(function($){

  // Run the code after document has loaded.
  $(window).on('load', function(){

    // Exit if no `.doc-selector` is found.
    if($('.doc-selector').length == 0) return;

    // This will house the <options> we'll be creating.
    // This is more performant than appending each item
    // to the select list with each iteration of the loop.
    var frag = document.createDocumentFragment();

    // Loop over all of the links and create an <option>
    // and append it to the select list.
    $('.doc-selector__link').each(function(){

      var $link = $(this);
      var linkTarget = $link.attr('target');
      var $linkUrl = $link.attr('href');
      $linkUrl = $linkUrl+"&target="+linkTarget;
      var $linkText = $link.text();

      // Create <option> to be added to select list
      // and add the value and text.
      var option = document.createElement('option');
      option.value = $linkUrl;
      option.innerHTML = $linkText;

      // Append <option> to fragment.
      $(frag).append(option);
    });

    // Append the fragment that contains the <option>
    // to the empty <select> list.
    $('.doc-selector__select').append(frag);

    // Handle `change` event to update href of the View link
    // based on user selection.
    $(document).on('change', '.doc-selector__select' ,function(){
       var val = this.value;

      if(this.value != 0) {
        $('.doc-selector__view').attr('aria-disabled', false);
        $('.doc-selector__view').off('click', disableLink);
      } else {
        $('.doc-selector__view').on('click', disableLink);
        $('.doc-selector__view').attr('aria-disabled', true);
      }

      $('.doc-selector__view').attr('href', this.value);

    });

    $('.doc-selector__view[aria-disabled="true"]').on('click', disableLink);

  });

  function disableLink(evt){
    evt.preventDefault();
  }
  $('.doc-selector__select').on('change', function () {
    var url = $(this).val(); // get selected value
    var list = url.split('&target=',2);
    url = list[0];
    var target = list[1];
    if (url != 0) { // require a URL
      window.open(url, target);// redirect
    } else {
      return false;
    }
  });

})(jQuery)
