(function ($, Drupal, drupalSettings) {
    "use strict";
    /**
     * Attaches the JS countdown behavior
     */
    Drupal.behaviors.jsCountdownTimer = {

        attach: function (context) {
            var note = $('#jquery-countdown-timer-note'),
                ts = new Date(drupalSettings.countdown.unixtimestamp * 1000),
                start_ts = new Date(drupalSettings.countdown.start_unixtimestamp * 1000);

            $(once('jquery-countdown-timer', '#jquery-countdown-timer', context)).countdown({
                timestamp: ts,
                start_timestamp: start_ts,
                font_size: drupalSettings.countdown.fontsize,
                onExpiry: function() {
                    $('.timer-container').hide();
                    $('.timer-container-text').show();
                },
                callback: function (days, hours, minutes, seconds) {
                    var dateStrings = new Array();
                    // dateStrings['@weeks'] = Drupal.formatPlural(weeks, '@count week', '@count weeks');
                    dateStrings['@days'] = Drupal.formatPlural(days, '@count days', '@count days');
                    dateStrings['@hours'] = Drupal.formatPlural(hours, '@count hour', '@count hours');
                    dateStrings['@minutes'] = Drupal.formatPlural(minutes, '@count minute', '@count minutes');
                    dateStrings['@seconds'] = Drupal.formatPlural(seconds, '@count second', '@count seconds');
                    var message = Drupal.t('@days, @hours, @minutes, @seconds left', dateStrings);
                    note.html(message);
                }
            });
        }

    };
})(jQuery, Drupal, drupalSettings);
