(function($){

  // Run the code after document has loaded.
  $(window).on('load', function(){

    var counterDate = $('.countdown-date').html();
    var myDate = new Date(counterDate);

    // $('#countdown-date-display').countdown({until: myDate, format: 'DHM', labels:  ['Years', 'Months', 'Weeks', 'Days', 'Hours', 'Min', 'Seconds']});
  });

})(jQuery)
