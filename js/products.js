const tipariiFlavours = [
  { name: 'Pistachio Bliss', image: 'Pistachio Bliss', accent: '#9bd486', glow: '#d8f3c9', description: 'A rich, nutty favourite with a creamy finish.' },
  { name: 'Ratnagiri Hapus', image: 'Ratnagiri Hapus', accent: '#f5bb3e', glow: '#ffe8ad', description: 'The bright, sun-ripened taste of Ratnagiri mango.' },
  { name: 'Strawberry Punch', image: 'Strawberry Punch', accent: '#ed6f9c', glow: '#ffd1e0', description: 'A lively berry scoop made for instant smiles.' },
  { name: 'Nightfall Chocolate', image: 'Nightfall Chocolate', accent: '#795044', glow: '#d7b19f', description: 'Deep chocolate indulgence with a velvety finish.' },
  { name: "Berry's Noir", image: "Berry's Noir ", accent: '#7770e9', glow: '#d6d4ff', description: 'A bold berry-forward cone with a playful twist.' },
  { name: 'Butterscotch Bliss', image: 'Butterscotch Bliss', accent: '#dc9f45', glow: '#ffe0a6', description: 'A buttery, golden classic with a caramel-kissed finish.' },
  { name: 'Heartland Nuts', image: 'Heartland Nuts', accent: '#aa754c', glow: '#edcfb1', description: 'A hearty nut-filled scoop with comforting richness.' },
  { name: 'Kitkat Crush', image: 'Kitkat Crush', accent: '#d9564d', glow: '#ffc2bb', description: 'A crunchy chocolate treat made for every break.' },
  { name: "Mocha's Roasted Almond", image: "Mocha's Roasted Almond ", accent: '#967052', glow: '#dec3aa', description: 'Roasted almond notes layered into smooth mocha indulgence.' },
  { name: 'Orange Nagpur', image: 'Orange Nagpur', accent: '#f28a35', glow: '#ffd0a0', description: 'A vibrant citrus scoop inspired by Nagpur oranges.' },
  { name: 'Pink Guava Paradise', image: 'Pink Guava Paradise', accent: '#ec7aa4', glow: '#ffd0e2', description: 'A tropical pink guava escape in every bite.' },
  { name: 'Royal Gulkand Palace', image: 'Royal Gulkand Palace', accent: '#d77daf', glow: '#ffd1e5', description: 'A fragrant rose-inspired flavour with royal character.' },
  { name: 'Tripple Chocolate', image: 'Tripple chocolate', accent: '#4f332f', glow: '#cda9a0', description: 'Three layers of chocolate for the ultimate indulgence.' },
  { name: 'Vanilla', image: 'vanilla', accent: '#f0d89a', glow: '#fff0c8', description: 'A timeless creamy favourite, simple and satisfying.' }
];

function initialiseProductSlider() {
  const experience = document.getElementById('flavourExperience');
  const stage = document.getElementById('flavourStage');
  const coneImage = document.getElementById('flavourConeImage');
  const flavourName = document.getElementById('activeFlavorName');
  const flavourDescription = document.getElementById('activeFlavorDescription');
  const chips = document.getElementById('flavourChips');
  if (!experience || !stage || !coneImage || !flavourName || !flavourDescription || !chips) return;

  chips.innerHTML = tipariiFlavours.map((flavour, index) => `
    <button class="flavour-chip${index === 0 ? ' is-active' : ''}" type="button" data-flavour-index="${index}" style="--flavour-accent:${flavour.accent}; --flavour-glow:${flavour.glow}" aria-pressed="${index === 0}">${flavour.name}</button>
  `).join('');
  const marquee = document.createElement('div');
  marquee.className = 'flavour-marquee';
  marquee.setAttribute('aria-label', 'Choose a flavour');
  const track = document.createElement('div');
  track.className = 'flavour-marquee-track';
  chips.classList.add('flavour-marquee-group');
  chips.removeAttribute('aria-label');
  const duplicate = chips.cloneNode(true);
  duplicate.removeAttribute('id');
  duplicate.setAttribute('aria-hidden', 'true');
  duplicate.querySelectorAll('button').forEach(button => { button.tabIndex = -1; });
  track.append(chips, duplicate);
  marquee.append(track);
  experience.insertAdjacentElement('afterend', marquee);
  const motionToggle = document.createElement('button');
  motionToggle.type = 'button';
  motionToggle.className = 'flavour-motion-toggle';
  motionToggle.textContent = 'Pause flavour movement';
  motionToggle.setAttribute('aria-pressed', 'false');
  marquee.insertAdjacentElement('afterend', motionToggle);
  motionToggle.addEventListener('click', () => {
    const paused = marquee.classList.toggle('is-paused');
    motionToggle.setAttribute('aria-pressed', String(paused));
    motionToggle.textContent = paused ? 'Resume flavour movement' : 'Pause flavour movement';
  });
  const buttons = [...marquee.querySelectorAll('.flavour-chip')];
  const canAnimate = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let activeIndex = 0;
  let autoPlay;

  const renderFlavour = (index, animate = true) => {
    activeIndex = (index + tipariiFlavours.length) % tipariiFlavours.length;
    const flavour = tipariiFlavours[activeIndex];
    const source = `assets/products/${encodeURIComponent(flavour.image)}.webp`;
    buttons.forEach(button => {
      const selected = Number(button.dataset.flavourIndex) === activeIndex;
      button.classList.toggle('is-active', selected);
      button.setAttribute('aria-pressed', String(selected));
    });
    stage.style.setProperty('--flavour-accent', flavour.accent);
    stage.style.setProperty('--flavour-glow', flavour.glow);
    flavourName.textContent = flavour.name;
    flavourDescription.textContent = flavour.description;
    const swapImage = () => {
      coneImage.src = source;
      coneImage.alt = `${flavour.name} Tiparii ice cream cone`;
    };

    if (!animate || !canAnimate || !window.gsap) {
      swapImage();
      stage.classList.remove('is-popping');
      return;
    }

    window.gsap.killTweensOf(coneImage);
    window.gsap.to(coneImage, {
      opacity: 0,
      scale: 0.82,
      duration: 0.16,
      ease: 'power1.in',
      onComplete: () => {
        swapImage();
        stage.classList.remove('is-popping');
        void stage.offsetWidth;
        stage.classList.add('is-popping');
        window.gsap.fromTo(coneImage, { opacity: 0, scale: 0.76, rotate: -4 }, { opacity: 1, scale: 1, rotate: 0, duration: 0.52, ease: 'back.out(1.7)' });
      }
    });
  };

  const pauseAutoPlay = () => window.clearInterval(autoPlay);
  const startAutoPlay = () => {
    pauseAutoPlay();
    autoPlay = window.setInterval(() => renderFlavour(activeIndex + 1), 3600);
  };
  buttons.forEach(button => button.addEventListener('click', () => {
    renderFlavour(Number(button.dataset.flavourIndex));
    pauseAutoPlay();
  }));
  marquee.addEventListener('mouseenter', pauseAutoPlay);
  marquee.addEventListener('mouseleave', startAutoPlay);
  marquee.addEventListener('focusin', pauseAutoPlay);
  marquee.addEventListener('focusout', event => { if (!marquee.contains(event.relatedTarget)) startAutoPlay(); });
  experience.addEventListener('mouseenter', pauseAutoPlay);
  experience.addEventListener('mouseleave', startAutoPlay);
  experience.addEventListener('focusin', pauseAutoPlay);
  experience.addEventListener('focusout', event => { if (!experience.contains(event.relatedTarget)) startAutoPlay(); });
  document.addEventListener('visibilitychange', () => document.hidden ? pauseAutoPlay() : startAutoPlay());
  renderFlavour(0, false);
  startAutoPlay();
}
