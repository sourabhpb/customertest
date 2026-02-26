/**
 * New Data table components for AE template
 * PDNTP -323 Scrolling Table
 * PDNTP -324 Sticky Column Table
 *
 * JS code determines the Scrolling and Sticky column
 *  datable functionality in Mobile
 */

(function ($) {
  $(document).ready(function () {

    // left column fixed and two column slide
    function twoColOne() {
      if ($('.leftFix-twoCol-layout #two-col-one').is(":checked")) {
        $('.leftFix-twoCol-layout >div').addClass('col-01-active');
        $('.leftFix-twoCol-layout >div').removeClass('col-02-active');
      }
    }
    // left column fixed and two column slide
    function twoColTwo() {
      if ($('.leftFix-twoCol-layout #two-col-two').is(":checked")) {
        $('.leftFix-twoCol-layout >div').addClass('col-02-active');
        $('.leftFix-twoCol-layout >div').removeClass('col-01-active');
      }
    }
    twoColOne();
    // table column slide event
    $('.leftFix-twoCol-layout input:radio').change(function () {
      twoColOne();
      twoColTwo();
    });

    // One Column Fix for Three column layout
    // left column fixed and three column slide
    function oneColumnleftFixthreeColOne() {
      if ($('.oneColumnleftFix-threeCol-layout #oneColumnleft-three-col-one').is(":checked")) {
        $('.oneColumnleftFix-threeCol-layout >div').addClass('oneColumnleftFix-threeCol-01-active');
        $('.oneColumnleftFix-threeCol-layout >div').removeClass('oneColumnleftFix-threeCol-02-active');
      }
    }
    // left column fixed and three column slide
    function oneColumnleftFixthreeColTwo() {
      if ($('.oneColumnleftFix-threeCol-layout #oneColumnleft-three-col-two').is(":checked")) {
        $('.oneColumnleftFix-threeCol-layout >div').addClass('oneColumnleftFix-threeCol-02-active');
        $('.oneColumnleftFix-threeCol-layout >div').removeClass('oneColumnleftFix-threeCol-01-active');
      }
    }

    oneColumnleftFixthreeColOne();
    // table column slide event
    $('.oneColumnleftFix-threeCol-layout input:radio').change(function () {
      oneColumnleftFixthreeColOne();
      oneColumnleftFixthreeColTwo();
    });

    // left column fixed and three column slide
    function threeColOne() {
      if ($('.leftFix-threeCol-layout #three-col-one').is(":checked")) {
        $('.leftFix-threeCol-layout >div').addClass('threeCol-01-active');
        $('.leftFix-threeCol-layout >div').removeClass('threeCol-02-active');
        $('.leftFix-threeCol-layout >div').removeClass('threeCol-03-active');
      }
    }
    // left column fixed and three column slide
    function threeColTwo() {
      if ($('.leftFix-threeCol-layout #three-col-two').is(":checked")) {
        $('.leftFix-threeCol-layout >div').addClass('threeCol-02-active');
        $('.leftFix-threeCol-layout >div').removeClass('threeCol-01-active');
        $('.leftFix-threeCol-layout >div').removeClass('threeCol-03-active');
      }
    }

    // left column fixed and three column slide
    function threeColThree() {
      if ($('.leftFix-threeCol-layout #three-col-three').is(":checked")) {
        $('.leftFix-threeCol-layout >div').addClass('threeCol-03-active');
        $('.leftFix-threeCol-layout >div').removeClass('threeCol-01-active');
        $('.leftFix-threeCol-layout >div').removeClass('threeCol-02-active');
      }
    }

    threeColOne();
    // table column slide event
    $('.leftFix-threeCol-layout input:radio').change(function () {
      threeColOne();
      threeColTwo();
      threeColThree();
    });
    // left column fixed and three column slide
    function singleColumnleftFixthreeColOne() {
      if ($('.oneColumnleftFix-threeCol-layout #oneColumnleft-three-col-one').is(":checked")) {
        $('.oneColumnleftFix-threeCol-layout >div').addClass('singleColumnleftFixthreeCol-01-active');
        $('.oneColumnleftFix-threeCol-layout >div').removeClass('singleColumnleftFixthreeCol-02-active');
        $('.oneColumnleftFix-threeCol-layout >div').removeClass('singleColumnleftFixthreeCol-03-active');
      }
    }
    // left column fixed and three column slide
    function singleColumnleftFixthreeColTwo() {
      if ($('.oneColumnleftFix-threeCol-layout #oneColumnleft-three-col-two').is(":checked")) {
        $('.oneColumnleftFix-threeCol-layout >div').addClass('singleColumnleftFixthreeCol-02-active');
        $('.oneColumnleftFix-threeCol-layout >div').removeClass('singleColumnleftFixthreeCol-01-active');
        $('.oneColumnleftFix-threeCol-layout >div').removeClass('singleColumnleftFixthreeCol-03-active');
      }
    }

    // left column fixed and three column slide
    function singleColumnleftFixthreeColThree() {
      if ($('.oneColumnleftFix-threeCol-layout #oneColumnleft-three-col-three').is(":checked")) {
        $('.oneColumnleftFix-threeCol-layout >div').addClass('singleColumnleftFixthreeCol-03-active');
        $('.oneColumnleftFix-threeCol-layout >div').removeClass('singleColumnleftFixthreeCol-01-active');
        $('.oneColumnleftFix-threeCol-layout >div').removeClass('singleColumnleftFixthreeCol-02-active');
      }
    }

    singleColumnleftFixthreeColOne();
    // table column slide event
    $('.oneColumnleftFix-threeCol-layout input:radio').change(function () {
      singleColumnleftFixthreeColOne();
      singleColumnleftFixthreeColTwo();
      singleColumnleftFixthreeColThree();
    });

    // left column fixed and four column slide
    function fourColOne() {
      if ($('.leftFix-fourCol-layout #four-col-one').is(":checked")) {
        $('.leftFix-fourCol-layout >div').addClass('fourCol-01-active');
        $('.leftFix-fourCol-layout >div').removeClass('fourCol-02-active');
        $('.leftFix-fourCol-layout >div').removeClass('fourCol-03-active');
        $('.leftFix-fourCol-layout >div').removeClass('fourCol-04-active');
      }
    }
    // left column fixed and three column slide
    function fourColTwo() {
      if ($('.leftFix-fourCol-layout #four-col-two').is(":checked")) {
        $('.leftFix-fourCol-layout >div').addClass('fourCol-02-active');
        $('.leftFix-fourCol-layout >div').removeClass('fourCol-01-active');
        $('.leftFix-fourCol-layout >div').removeClass('fourCol-03-active');
        $('.leftFix-fourCol-layout >div').removeClass('fourCol-04-active');
      }
    }

    // left column fixed and three column slide
    function fourColThree() {
      if ($('.leftFix-fourCol-layout #four-col-three').is(":checked")) {
        $('.leftFix-fourCol-layout >div').addClass('fourCol-03-active');
        $('.leftFix-fourCol-layout >div').removeClass('fourCol-01-active');
        $('.leftFix-fourCol-layout >div').removeClass('fourCol-02-active');
        $('.leftFix-fourCol-layout >div').removeClass('fourCol-04-active');
      }
    }

    // left column fixed and three column slide
    function fourColFour() {
      if ($('.leftFix-fourCol-layout #four-col-four').is(":checked")) {
        $('.leftFix-fourCol-layout >div').addClass('fourCol-04-active');
        $('.leftFix-fourCol-layout >div').removeClass('fourCol-01-active');
        $('.leftFix-fourCol-layout >div').removeClass('fourCol-02-active');
        $('.leftFix-fourCol-layout >div').removeClass('fourCol-03-active');
      }
    }

    fourColOne();
    // table column slide event
    $('.leftFix-fourCol-layout input:radio').change(function () {
      fourColOne();
      fourColTwo();
      fourColThree();
      fourColFour();
    });

    // two column slide
    function twoCol1() {
      if ($('.two-col-layout #two-col-01').is(":checked")) {
        $('.two-col-layout >div').addClass('twoCol-01-active');
        $('.two-col-layout >div').removeClass('twoCol-02-active');
        if ($(window).width() < 1023) {
          $('.two-col-layout .sub-heading td').attr('colspan', '3');
          $('.two-col-layout tfoot td').attr('colspan', '3');
        }
        else {
          $('.two-col-layout .sub-heading td').attr('colspan', '5');
          $('.two-col-layout tfoot td').attr('colspan', '5');
        }
      }
    }

    // two column slide
    function twoCol2() {
      if ($('.two-col-layout #two-col-02').is(":checked")) {
        $('.two-col-layout >div').addClass('twoCol-02-active');
        $('.two-col-layout >div').removeClass('twoCol-01-active');
        if ($(window).width() < 1023) {
          $('.two-col-layout .sub-heading td').attr('colspan', '3');
          $('.two-col-layout tfoot td').attr('colspan', '3');
        }
        else {
          $('.two-col-layout .sub-heading td').attr('colspan', '5');
          $('.two-col-layout tfoot td').attr('colspan', '5');
        }
      }
    }
    twoCol1();

    // table column slide event
    $('.two-col-layout input:radio').change(function () {
      twoCol1();
      twoCol2();
    });

    // Three column slide
    function threeCol1() {
      if ($('.three-col-layout #three-col-01').is(":checked")) {
        $('.three-col-layout >div').addClass('threeCol-01-active');
        $('.three-col-layout >div').removeClass('threeCol-02-active');
        $('.three-col-layout >div').removeClass('threeCol-03-active');
        if ($(window).width() < 1023) {
          $('.three-col-layout .sub-heading td').attr('colspan', '3');
          $('.three-col-layout tfoot td').attr('colspan', '3');
        }
        else {
          $('.three-col-layout .sub-heading td').attr('colspan', '8');
          $('.three-col-layout tfoot td').attr('colspan', '8');
        }
      }
    }

    // Three column slide
    function threeCol2() {
      if ($('.three-col-layout #three-col-02').is(":checked")) {
        $('.three-col-layout >div').addClass('threeCol-02-active');
        $('.three-col-layout >div').removeClass('threeCol-01-active');
        $('.three-col-layout >div').removeClass('threeCol-03-active');
        if ($(window).width() < 1023) {
          $('.three-col-layout .sub-heading td').attr('colspan', '3');
          $('.three-col-layout tfoot td').attr('colspan', '3');
        }
        else {
          $('.three-col-layout .sub-heading td').attr('colspan', '8');
          $('.three-col-layout tfoot td').attr('colspan', '8');
        }
      }
    }

    // Three column slide
    function threeCol3() {
      if ($('.three-col-layout #three-col-03').is(":checked")) {
        $('.three-col-layout >div').addClass('threeCol-03-active');
        $('.three-col-layout >div').removeClass('threeCol-01-active');
        $('.three-col-layout >div').removeClass('threeCol-02-active');
        if ($(window).width() < 1023) {
          $('.three-col-layout .sub-heading td').attr('colspan', '3');
          $('.three-col-layout tfoot td').attr('colspan', '3');
        }
        else {
          $('.three-col-layout .sub-heading td').attr('colspan', '8');
          $('.three-col-layout tfoot td').attr('colspan', '8');
        }
      }
    }

    threeCol1();

    // table column slide event
    $('.three-col-layout input:radio').change(function () {
      threeCol1();
      threeCol2();
      threeCol3();
    });

    // window resize event
    $(window).resize(function () {
      twoCol1();
      twoCol2();
      threeCol1();
      threeCol2();
      threeCol3();
    });

  });
})(jQuery);
