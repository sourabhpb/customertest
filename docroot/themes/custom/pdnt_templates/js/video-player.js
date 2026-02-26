(function (Drupal, once) {
  Drupal.behaviors.brightcoveVideo = {
    attach: function (context) {
      // --- 1) CTA → Play video (requires wrapper) ---
      once('video-player-cta', '.video-player-wrapper', context).forEach(function (wrapper) {
        const cta = wrapper.querySelector('.video-primary-cta');
        // Support both <video-js> (Brightcove) and <video class="video-js">
        const videoEl = wrapper.querySelector('video-js, video.video-js');

        if (!cta || !videoEl || typeof videojs === 'undefined') return;

        const player = videojs(videoEl);

        // When CTA is clicked → play video
        cta.addEventListener('click', function (e) {
          e.preventDefault();
          e.stopPropagation();
          player.play();
        });

        // Keep CTA disabled while video is playing; enable when paused/ended
        function disableCTA() {
          cta.classList.add('is-disabled');
          cta.setAttribute('aria-disabled', 'true');
        }

        function enableCTA() {
          cta.classList.remove('is-disabled');
          cta.removeAttribute('aria-disabled');
        }

        player.on('play', disableCTA);
        player.on('pause', enableCTA);
        player.on('ended', enableCTA);
      });

      // --- 2) Scroll pause — works regardless of wrapper ---
      const videoElements = once('video-scroll-pause', 'video-js, video.video-js', context);

      if (videoElements.length && typeof IntersectionObserver !== 'undefined' && typeof videojs !== 'undefined') {
        // One observer for all players in this context
        const observer = new IntersectionObserver((entries) => {
          entries.forEach((entry) => {
            // If less than 50% visible → pause
            if (!entry.isIntersecting) {
              const el = entry.target;
              const player = videojs(el);
              // Guard: only pause if player is ready and can pause
              if (player && typeof player.pause === 'function') {
                player.pause();
              }
            }
          });
        }, { threshold: 0.5 });

        videoElements.forEach((el) => observer.observe(el));
      }
    }
  };
})(Drupal, once);
