/**
 * @name        jQuery Countdown Plugin
 * @author        Martin Angelov
 * @modified      Ajay Doddapaneni
 * @version     1.0
 * @url            http://tutorialzine.com/2011/12/countdown-jquery/
 * @license        MIT License
 */

(function ($) {
    "use strict";

    // Creating the plugin
    $.fn.countdown = function (prop) {

        var options = $.extend({
            callback: function () { },
            timestamp: 0,
            start_timestamp: 0,
            font_size: 0
        }, prop);
        var is_valid = Math.floor((options.start_timestamp - (new Date())) / 1000);
        var left = Math.floor((options.timestamp - (new Date())) / 1000);
        $('#countDownContainer').hide();
        if (is_valid < 0 && left > 0) {
            $('#countDownContainer').show();
            init(this, options);
        }

        var positions = this.find('.position');

        (function tick() {

            //Start Date
            var start_time = Math.floor((options.start_timestamp));
            var left = Math.floor((options.timestamp - (new Date())) / 1000);

            if (is_valid < 0 && left > 0) {
                $('#countDownContainer').show();

                if (left < 0) {
                    left = 0;
                }

                var days = Math.floor((left / (86400))),
                    hours = Math.floor((left / (60 * 60)) % 24),
                    minutes = Math.floor((left / 60) % 60),
                    seconds = left % 60;
                updateDuo(0, 1, days);
                updateDuo(2, 3, hours);
                updateDuo(4, 5, minutes);
                updateDuo(6, 7, seconds);

                // Calling an optional user supplied callback
                options.callback(days, hours, minutes, seconds);

                // Scheduling another call of this function in 1s
                setTimeout(tick, 1000);
            }
        })();

        // This function updates two digit positions at once
        function updateDuo(minor, major, value) {
            var third = 0;
            if (value > 99) {

                switchDigit(positions.eq(third), Math.floor(value / 100) % 10);
                switchDigit(positions.eq(minor), Math.floor(value / 10) % 10);
                switchDigit(positions.eq(major), value % 10);
            } else {
                switchDigit(positions.eq(minor), Math.floor(value / 10) % 10);
                switchDigit(positions.eq(major), value % 10);
            }

        }

        return this;
    };

    function init(elem, options) {
        elem.addClass('countdownHolder').css({ 'font-size': options.font_size + 'px' });

        // Creating the markup inside the container

        $.each(['Days', 'Hrs', 'Mins', 'Secs'], function (i) {
            $('<span class="count' + this + '" id="' + this + '" >' +
                '<span class="position">' +
                '<span class="digit static">0</span>' +
                '</span>' +
                '<span class="position">' +
                '<span class="digit static">0</span>' +
                '</span>'
            ).appendTo(elem);

            if (this != "Secs") {
                elem.append('<span class="countDiv countDiv' + i + '" class="count' + this + '" ></span>');
            }
        });
    }

    // Creates an animated transition between the two numbers
    function switchDigit(position, number) {

        var digit = position.find('.digit')

        if (digit.is(':animated')) {
            return false;
        }

        if (position.data('digit') == number) {
            // We are already showing this number
            return false;
        }

        position.data('digit', number);

        var replacement = $('<span>', {
            'class': 'digit',
            css: {
                top: '-2.1em',
                opacity: 0
            },
            html: number
        });

        // The .static class is added when the animation
        // completes. This makes it run smoother.

        digit
            .before(replacement)
            .removeClass('static')
            .animate({ top: '2.5em', opacity: 0 }, 'fast', function () {
                digit.remove();
            });

        replacement
            .delay(100)
            .animate({ top: 0, opacity: 1 }, 'fast', function () {
                replacement.addClass('static');
            });
    }
})(jQuery);
