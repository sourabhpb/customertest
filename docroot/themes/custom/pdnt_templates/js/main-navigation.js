// Main Navigation menu level 1 nolink anchor tags
(function ($) {
  $('.menu-level-1 .coh-unordered-list li a').each(function() {
    (!$(this).attr('href')) ? $(this).attr('style',  'cursor:text') : '';
    (!$(this).attr('href')) ? $(this).attr("href", "javascript:void(0)") : '';
  });
})(jQuery);
