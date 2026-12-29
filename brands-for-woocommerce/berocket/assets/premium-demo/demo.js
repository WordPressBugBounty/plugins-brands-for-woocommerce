const catalogLink = document.querySelector('.motion-cta');
const promoTracking = new URLSearchParams(window.location.search);
const filtersOnly = promoTracking.get('focus') === 'filters';
const catalogUrl = new URL(filtersOnly ? 'https://berocket.com/woocommerce-ajax-products-filter/' : catalogLink.href);
if (filtersOnly) {
  document.body.classList.add('filters-demo');
  catalogLink.textContent = 'Explore filters';
  catalogLink.setAttribute('aria-label', 'Explore Product Filters');
  if (promoTracking.has('coupon')) catalogUrl.searchParams.set('coupon', promoTracking.get('coupon'));
}
for (const name of ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term']) {
  if (promoTracking.has(name)) catalogUrl.searchParams.set(name, promoTracking.get(name));
}
catalogLink.href = catalogUrl.href;

const products = [
  { name: 'Court Low', photo: 'court', color: 'sand', category: 'sneakers', price: 89 },
  { name: 'Canvas Cap', photo: 'cap', color: 'olive', category: 'caps', price: 28 },
  { name: 'Trail Runner', photo: 'trail', color: 'sand', category: 'sneakers', price: 115 },
  { name: 'City Runner', photo: 'blue-runner', color: 'blue', category: 'sneakers', price: 79 },
  { name: 'Ridge Cap', photo: 'sand-cap', color: 'sand', category: 'caps', price: 32 },
  { name: 'Studio Hoodie', photo: 'hoodie', color: 'charcoal', category: 'clothing', price: 72 },
];

const filters = {
  sand: (product) => product.color === 'sand',
  sneakers: (product) => product.category === 'sneakers',
  budget: (product) => product.price < 100,
};

const visual = document.querySelector('.motion-visual');
const headline = document.querySelector('#motion-title');
const grid = document.querySelector('#product-grid');
const count = document.querySelector('#result-count');
const playButton = document.querySelector('#play-demo');
const playLabel = document.querySelector('#play-label');
const { playingLabel = 'Pause demo', idleLabel = 'Replay demo' } = playButton.dataset;
const clearButton = document.querySelector('#clear-filters');
const filterButtons = Array.from(document.querySelectorAll('[data-filter]'));
const catalogView = document.querySelector('#catalog-view');
const productView = document.querySelector('#product-view');
const backButton = document.querySelector('#back-to-shop');
const productTabs = Array.from(productView.querySelectorAll('[role="tab"]'));
const animateMotion = matchMedia('(prefers-reduced-motion: no-preference)');
const floatingCards = Array.from(document.querySelectorAll('.floating-preview'), (card) => ({
  card,
  index: products.findIndex((product) => product.photo === card.dataset.product),
}));
const finalHold = 1500;
let selected = new Set();
let timer;
let countdownTimer;

const tiles = products.map((product) => {
  const tile = document.createElement('article');
  tile.className = 'product-tile';
  tile.innerHTML = `
    <span class="product-photo photo-${product.photo}" aria-hidden="true"></span>
    <div class="product-info"><strong>${product.name}</strong><span>$${product.price} · ${product.color}</span></div>`;
  grid.append(tile);
  return tile;
});
const featuredPhoto = tiles[0].querySelector('.product-photo');
featuredPhoto.append(document.querySelector('#product-badges').content.cloneNode(true));
const newLabel = featuredPhoto.querySelector('.product-badge-new');
const countdownLabel = featuredPhoto.querySelector('.product-badge-countdown');
const countdown = countdownLabel.querySelector('.offer-countdown');

const emptyResult = document.createElement('p');
emptyResult.className = 'empty-result';
emptyResult.textContent = 'No products match these filters.';
emptyResult.hidden = true;
grid.append(emptyResult);

function box(tile) {
  return { left: tile.offsetLeft, top: tile.offsetTop, width: tile.offsetWidth, height: tile.offsetHeight };
}

function animateDeparture(tile, previous, stagger) {
  const ghost = tile.cloneNode(true);
  ghost.classList.add('departing');
  ghost.setAttribute('aria-hidden', 'true');
  const direction = previous.left < grid.clientWidth / 3 ? -1 : 1;
  Object.assign(ghost.style, {
    left: `${previous.left}px`,
    top: `${previous.top}px`,
    width: `${previous.width}px`,
    height: `${previous.height}px`,
    animationDelay: `${stagger * 35}ms`,
  });
  ghost.style.setProperty('--exit-x', `${direction * (91 + stagger * 7)}px`);
  ghost.style.setProperty('--exit-y', `${-22 - stagger * 12}px`);
  ghost.style.setProperty('--exit-tilt', `${direction * 14}deg`);
  grid.append(ghost);
  ghost.addEventListener('animationend', () => ghost.remove(), { once: true });
  ghost.addEventListener('animationcancel', () => ghost.remove(), { once: true });
}

function updateFilterHeadline(button, total) {
  const titles = {
    sand: ['Filter by color', 'All colors'],
    sneakers: ['Pick a category', 'All categories'],
    budget: ['Set a price limit', 'All prices'],
  };
  const detail = document.createElement('span');
  if (button && selected.size) {
    const active = selected.has(button.dataset.filter);
    headline.textContent = titles[button.dataset.filter][active ? 0 : 1] + ' ';
    const label = active ? button.textContent.trim() + ' · ' : '';
    detail.textContent = label + (total === 1 ? '1 result' : `${total} results`);
  } else {
    headline.textContent = 'Find products ';
    detail.textContent = 'with AJAX filters';
  }
  headline.append(detail);
}

function toggleFilter(button) {
  const key = button.dataset.filter;
  const next = new Set(selected);
  if (next.has(key)) next.delete(key);
  else next.add(key);
  setFilters(next, button);
}

function setFilters(next, button) {
  const shouldAnimate = animateMotion.matches;
  const restoring = next.size === 0 && selected.size > 0;
  grid.querySelectorAll('.departing').forEach((ghost) => ghost.remove());
  tiles.forEach((tile) => tile.getAnimations().forEach((animation) => animation.cancel()));
  const before = shouldAnimate ? tiles.map((tile) => tile.hidden ? null : box(tile)) : [];
  const matches = products.map((product) => Array.from(next).every((key) => filters[key](product)));
  const total = matches.filter(Boolean).length;
  selected = next;
  if (filtersOnly) updateFilterHeadline(button, total);

  let departing = 0;
  tiles.forEach((tile, index) => {
    if (shouldAnimate && before[index] && !matches[index]) animateDeparture(tile, before[index], departing++);
    tile.hidden = !matches[index];
  });

  emptyResult.hidden = total !== 0;
  floatingCards.forEach(({ card, index }) => {
    card.dataset.excluded = String(!matches[index] || (filtersOnly && selected.size > 0));
  });
  visual.dataset.count = grid.dataset.count = String(total);
  count.textContent = total === 1 ? '1 product' : `${total} products`;
  clearButton.disabled = selected.size === 0;
  filterButtons.forEach((button) => button.setAttribute('aria-pressed', String(selected.has(button.dataset.filter))));

  if (shouldAnimate) {
    const after = tiles.map((tile) => tile.hidden ? null : box(tile));
    after.forEach((to, index) => {
      if (!to) return;
      const from = before[index];
      if (from && from.left === to.left && from.top === to.top && from.width === to.width && from.height === to.height) return;
      const side = to.left < grid.clientWidth / 3 ? -1 : 1;
      const entrance = restoring ? `translate(${side * 77}px, -24px) rotate(${side * 12}deg) scale(.72)` : 'translateY(7px)';
      const frames = from
        ? [
            { transformOrigin: 'top left', transform: `translate(${from.left - to.left}px, ${from.top - to.top}px) scale(${from.width / to.width}, ${from.height / to.height})` },
            { transformOrigin: 'top left', transform: 'none' },
          ]
        : [{ opacity: 0, transform: entrance }, { opacity: 1, transform: 'none' }];
      tiles[index].animate(frames, {
        duration: restoring ? 495 : 360,
        delay: restoring && !from ? index * 27 : 0,
        easing: 'cubic-bezier(.2,.72,.32,1)',
        fill: 'backwards',
      });
    });
  }
}

function showScene(scene) {
  clearInterval(countdownTimer);
  visual.dataset.scene = scene;
  newLabel.hidden = scene !== 'label';
  countdownLabel.hidden = scene !== 'countdown';
  catalogView.hidden = scene === 'product';
  productView.hidden = scene !== 'product';
}

function showCountdown() {
  showScene('countdown');
  let seconds = 12;
  countdown.textContent = '00:12';
  countdownTimer = setInterval(() => {
    seconds -= 1;
    countdown.textContent = '00:' + String(seconds).padStart(2, '0');
    if (seconds === 0) clearInterval(countdownTimer);
  }, 1000);
}

function selectProductTab(tab) {
  productTabs.forEach((candidate) => {
    const active = candidate === tab;
    candidate.setAttribute('aria-selected', String(active));
    candidate.tabIndex = active ? 0 : -1;
    document.getElementById(candidate.getAttribute('aria-controls')).hidden = !active;
  });
}

function resetDemo() {
  showScene('filters');
  setFilters(new Set());
}

function stopDemo() {
  clearTimeout(timer);
  clearInterval(countdownTimer);
  timer = undefined;
  visual.dataset.playing = 'false';
  playLabel.textContent = idleLabel;
}

function playDemo() {
  visual.dataset.playing = 'true';
  playLabel.textContent = playingLabel;

  const filterStep = (button, delay) => ({
    delay,
    run: () => {
      button.classList.add('is-tapping');
      setTimeout(() => button.classList.remove('is-tapping'), 560);
      toggleFilter(button);
    },
  });
  const followUp = filtersOnly ? [
    // Broaden the results again, keeping the price limit until the reset.
    filterStep(filterButtons[0], 2700),
    filterStep(filterButtons[1], 2100),
  ] : [
    { delay: 1500, run: () => showScene('label') },
    { delay: 1750, run: showCountdown },
    {
      delay: 2850,
      run: () => {
        selectProductTab(productTabs[0]);
        showScene('product');
      },
    },
    { delay: 1950, run: () => selectProductTab(productTabs[1]) },
  ];
  const steps = [
    ...filterButtons.map((button, index) => filterStep(button, filtersOnly ? 2100 : (index === 0 ? 1600 : 1640))),
    ...followUp,
    { delay: filtersOnly ? 2100 : finalHold, run: resetDemo },
  ];

  function advance(index) {
    const { delay, run } = steps[index];
    timer = setTimeout(() => {
      run();
      advance((index + 1) % steps.length);
    }, delay);
  }

  resetDemo();
  advance(0);
}

productTabs.forEach((tab, index) => {
  tab.addEventListener('click', () => {
    stopDemo();
    selectProductTab(tab);
  });
  tab.addEventListener('keydown', (event) => {
    const last = productTabs.length - 1;
    const target = {
      ArrowLeft: productTabs[index === 0 ? last : index - 1],
      ArrowRight: productTabs[index === last ? 0 : index + 1],
      Home: productTabs[0],
      End: productTabs[last],
    }[event.key];
    if (!target) return;
    event.preventDefault();
    stopDemo();
    selectProductTab(target);
    target.focus();
  });
});

backButton.addEventListener('click', () => {
  stopDemo();
  showScene('filters');
  filterButtons[0].focus();
});

filterButtons.forEach((button) => button.addEventListener('click', () => {
  stopDemo();
  showScene('filters');
  toggleFilter(button);
}));
clearButton.addEventListener('click', () => {
  stopDemo();
  resetDemo();
  filterButtons[0].focus();
});
playButton.addEventListener('click', () => timer === undefined ? playDemo() : stopDemo());
document.addEventListener('visibilitychange', () => {
  if (document.hidden) stopDemo();
});
animateMotion.addEventListener('change', () => {
  if (!animateMotion.matches) stopDemo();
});

if (animateMotion.matches && !document.hidden) playDemo();
else setFilters(new Set());
