(function (Drupal, once) {
  'use strict';

  function format(diffMs) {
    if (diffMs <= 0) return '';
    const totalSeconds = Math.floor(diffMs / 1000);
    const days = Math.floor(totalSeconds / 86400);
    const hours = Math.floor((totalSeconds % 86400) / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    const seconds = totalSeconds % 60;
    const parts = [];
    if (days > 0) parts.push(days + ' ' + (days === 1 ? 'day' : 'days'));
    if (hours > 0) parts.push(hours + ' ' + (hours === 1 ? 'hour' : 'hours'));
    if (days === 0 && hours < 8) {
      if (minutes > 0) {
        parts.push(minutes + ' ' + (minutes === 1 ? 'minute' : 'minutes'));
      } else {
        parts.push(seconds + ' ' + (seconds === 1 ? 'second' : 'seconds'));
      }
    }
    return parts.join(' ');
  }

  function punctuation(type) {
    switch (type) {
      case 'comma': return ', ';
      case 'period': return '. ';
      default: return '';
    }
  }

  function startCountdown(el) {
    const targetTs = parseInt(el.getAttribute('data-countdown-target'), 10) * 1000;
    const endTs = parseInt(el.getAttribute('data-countdown-end'), 10) * 1000;
    const punctType = el.getAttribute('data-countdown-punctuation');
    const countdownEl = el.querySelector('.countdown-time');
    const postMsgEl = el.querySelector('.countdown-post-message');
    const prefixEl = el.querySelector('.countdown-message-prefix');
    const suffixEl = el.querySelector('.countdown-message-suffix');
    let intervalMs = 30000;

    function show(elm, on) {
      if (!elm) return;
      elm.style.display = on ? '' : 'none';
    }

    function tick() {
      const now = Date.now();
      if (now < targetTs) {
        const out = format(targetTs - now) + punctuation(punctType);
        if (countdownEl) {
          countdownEl.textContent = out.trim();
          show(countdownEl, !!out);
        }
        show(prefixEl, true);
        show(suffixEl, true);
        show(postMsgEl, false);
      } else if (now >= targetTs && now < endTs) {
        show(countdownEl, false);
        show(prefixEl, false);
        show(suffixEl, false);
        show(postMsgEl, true);
      } else {
        show(countdownEl, false);
        show(prefixEl, false);
        show(suffixEl, false);
        show(postMsgEl, false);
      }
    }

    el._countdownIntervals = [];
    const baseIntervalId = setInterval(function () {
      const now = Date.now();
      if (targetTs - now < 3600000 && targetTs > now && intervalMs !== 1000) {
        intervalMs = 1000;
        const fastId = setInterval(tick, intervalMs);
        el._countdownIntervals.push(fastId);
        clearInterval(baseIntervalId);
      }
      tick();
    }, intervalMs);

    el._countdownIntervals.push(baseIntervalId);
    tick();
  }

  Drupal.behaviors.countdownBanner = {
    attach: function (context) {
      once('countdownBanner', '.event-countdown-container.client-mode[data-countdown-target]', context)
        .forEach(startCountdown);
    },
    detach: function (context, settings, trigger) {
      if (trigger !== 'unload') return;
      const containers = context.querySelectorAll('.event-countdown-container.client-mode[data-countdown-target]');
      containers.forEach(function (el) {
        if (el._countdownIntervals) {
          el._countdownIntervals.forEach(clearInterval);
          el._countdownIntervals = [];
        }
      });
    }
  };

})(Drupal, once);
