// this is for updated cohesion components
// with view/close text controlled through cohesion
(function ($) {
  var readMore = $(".link-read-more a.more");
  var readLess = $(".link-read-more a.less");

  readMore.click(function(e) {
    e.preventDefault();

    var targetReadMore = $(this);
    var targetContent = targetReadMore.parent().prev().find(".coh-style-read-more");
    var targetReadLess = targetReadMore.next();

    targetContent.show();
    targetReadMore.hide();
    targetReadLess.show();

  });

  readLess.click(function(e) {
    e.preventDefault();

    var targetReadLess = $(this);
    var targetContent = targetReadLess.parent().prev().find(".coh-style-read-more");
    var targetReadMore = targetReadLess.prev();

    targetContent.hide();
    targetReadMore.show();
    targetReadLess.hide();
  });
})(jQuery);
