document.addEventListener('DOMContentLoaded', () => {
  const restorePoster = iframe => {
    const videoId = iframe.dataset.youtubeId;
    const poster = document.createElement('button');
    poster.className = 'video-poster';
    poster.type = 'button';
    poster.dataset.youtubeId = videoId;
    poster.setAttribute('aria-label', iframe.title);
    poster.innerHTML = `<img src="https://i.ytimg.com/vi/${videoId}/hqdefault.jpg" alt="${iframe.dataset.videoName} video feedback" loading="lazy"><span class="play-button"><i class="fa-solid fa-play"></i></span>`;
    iframe.src = 'about:blank';
    iframe.replaceWith(poster);
    activateVideoPoster(poster);
  };

  const stopOtherVideos = () => {
    document.querySelectorAll('.video-player').forEach(restorePoster);
  };

  const activateVideoPoster = poster => {
    poster.addEventListener('click', () => {
      stopOtherVideos();
      const videoId = poster.dataset.youtubeId;
      const iframe = document.createElement('iframe');
      iframe.className = 'video-player';
      iframe.dataset.youtubeId = videoId;
      iframe.dataset.videoName = poster.querySelector('img')?.alt.replace(' video feedback', '') || 'Tiparii partner';
      iframe.src = `https://www.youtube-nocookie.com/embed/${videoId}?autoplay=1&rel=0`;
      iframe.title = poster.getAttribute('aria-label');
      iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
      iframe.allowFullscreen = true;
      poster.replaceWith(iframe);
    }, { once: true });
  };
  document.querySelectorAll('.video-poster[data-youtube-id]').forEach(activateVideoPoster);

  const carousel = document.querySelector('.testimonial-grid');
  if (!carousel) return;
  carousel.classList.add('testimonial-carousel');
  const controls = document.createElement('div');
  controls.className = 'testimonial-slider-controls';
  controls.innerHTML = '<button type="button" aria-label="Previous partner feedback"><i class="fa-solid fa-arrow-left"></i></button><button type="button" aria-label="Next partner feedback"><i class="fa-solid fa-arrow-right"></i></button>';
  carousel.insertAdjacentElement('afterend', controls);
  const scrollCards = direction => {
    const card = carousel.querySelector('.video-testimonial');
    if (card) carousel.scrollBy({ left: direction * (card.offsetWidth + 18), behavior: 'smooth' });
  };
  controls.querySelector('[aria-label="Previous partner feedback"]').addEventListener('click', () => scrollCards(-1));
  controls.querySelector('[aria-label="Next partner feedback"]').addEventListener('click', () => scrollCards(1));
});
