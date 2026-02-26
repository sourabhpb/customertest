(function ($) {
  $(document).ready(function(){

    if (!$('.search-list article').length) {
      $('.search-heading').hide();
    }

    if ($('.search-list article').length) {
        $('.no-result-links').hide();
    }
  });
})(jQuery);
