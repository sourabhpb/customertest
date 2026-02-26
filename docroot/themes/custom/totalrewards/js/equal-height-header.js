// Adjust Employee Contribution component Header and body content based on the
// Content
(function ($) {
  $(document).ready(function () {

    // Select and loop the container element of the elements you want to
    // equalise
    $('.equal-container ').each(function () {

      // Cache the highest
      var highestBox = 0;

      // Select and loop the elements you want to equalise
      $('.equal-header', this).each(function () {

        // If this box is higher than the cached highest then store it
        if ($(this).height() > highestBox) {
          highestBox = $(this).height();
        }
      });
      // Set the height of all those children to whichever was highest
      $('.equal-header', this).height(highestBox);

    });
    // print window function redirected from other page (web page) to pdf in header
    let searchParams = new URLSearchParams(window.location.search)
    if (searchParams.get('print') === 'true') {
      setTimeout(function () {
        window.history.replaceState(null, null, window.location.pathname);
        window.print();
      }, 6000);

    }

    // print window function current window (web page) to pdf in header
    $('.pdf').on('click', function () {
      var current = window.location.pathname
      if (current == '/') {
        event.preventDefault();
        window.onload = addPageNumbers();
        window.print();
        window.onafterprint = cleanup();
      }
      else {
        window.location.replace('/?print=true')
      }
    });
    function addPageNumbers() {
      $(".printpdf").css("display","block");
      $(".noprintpdf").css("display","none");
      var totalPages = Math.ceil(document.body.scrollHeight / 842);  //842px A4 pageheight for 72dpi, 1123px A4 pageheight for 96dpi,
      for (var i = 1; i <= totalPages; i++) {
        var j = i - 1;
        var pageNumberDiv = document.createElement("div");
        var pageNumber = document.createTextNode("Page " + i + " of " + totalPages);
        pageNumberDiv.className = "pageNumberDiv";
        pageNumberDiv.style.position = "absolute";
        pageNumberDiv.style.top = "calc((" + i + " * (1123px)) - ("+ i + "* (50px)) + ("+ j +"* 20px) ) "; //297mm A4 pageheight; 0,5px unknown needed necessary correction value; additional wanted 40px margin from bottom(own element height included)
        pageNumberDiv.style.height = "25px";
        pageNumberDiv.appendChild(pageNumber);
        document.body.insertBefore(pageNumberDiv, document.getElementById("content"));
        pageNumberDiv.style.left = "calc(100% - (" + pageNumberDiv.offsetWidth + "px + 20px))";

      }
    }

    function cleanup(){
        $(".printpdf").css("display","none");
        $(".noprintpdf").css("display","block");
        $(".pageNumberDiv").remove();
    }
  });

})(jQuery);
