// Animations GSAP du DOM existant : titres, compteurs, cartes, boutons, progression.
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

const root = document.documentElement;

/** Découpe un titre en mots masqués (le texte reste lisible tel quel par les lecteurs d'écran). */
function splitWords(el) {
  const words = [];
  const walk = (node) => {
    Array.from(node.childNodes).forEach((child) => {
      if (child.nodeType === Node.TEXT_NODE) {
        const frag = document.createDocumentFragment();
        child.textContent.split(/(\s+)/).forEach((part) => {
          if (!part) return;
          if (/^\s+$/.test(part)) {
            frag.appendChild(document.createTextNode(' '));
            return;
          }
          const mask = document.createElement('span');
          mask.className = 'mw';
          const inner = document.createElement('span');
          inner.className = 'mw-i';
          inner.textContent = part;
          mask.appendChild(inner);
          frag.appendChild(mask);
          words.push(inner);
        });
        child.replaceWith(frag);
      } else if (child.nodeType === Node.ELEMENT_NODE) {
        walk(child);
      }
    });
  };
  walk(el);
  return words;
}

function countUp(el) {
  const original = el.textContent.trim();
  const match = original.match(/^(\D*)(\d+)(\D*)$/);
  if (!match) return null;
  const [, prefix, digits, suffix] = match;
  const target = parseInt(digits, 10);
  const state = { value: 0 };
  el.textContent = `${prefix}0${suffix}`;
  return gsap.to(state, {
    value: target,
    duration: 1.8,
    ease: 'power2.out',
    snap: { value: 1 },
    onUpdate: () => { el.textContent = `${prefix}${state.value}${suffix}`; },
    onComplete: () => { el.textContent = original; },
  });
}

function heroIntro() {
  const content = document.querySelector('.hero-content');
  if (!content) {
    root.classList.add('motion-ready');
    return;
  }
  const title = content.querySelector('h1');
  const lead = content.querySelector(':scope > p');
  const buttons = content.querySelector('.hero-buttons');
  const info = content.querySelector('.hero-info');
  const counters = Array.from(content.querySelectorAll('.hero-info .info-item strong'));
  const infoItems = Array.from(content.querySelectorAll('.hero-info .info-item'));
  const controls = document.querySelector('.home-slider-controls');

  const words = title ? splitWords(title) : [];
  gsap.set(words, { yPercent: 115, rotate: 5 });
  gsap.set([title, lead, buttons, info].filter(Boolean), { opacity: 1 });
  gsap.set([lead, buttons].filter(Boolean), { y: 30, opacity: 0 });
  gsap.set(infoItems, { y: 24, opacity: 0 });
  if (controls) gsap.set(controls, { opacity: 0, y: 12 });
  root.classList.add('motion-ready');

  const tl = gsap.timeline({ defaults: { ease: 'expo.out' }, delay: 0.15 });
  tl.to(words, { yPercent: 0, rotate: 0, duration: 1.3, stagger: 0.1 })
    .to(lead, { y: 0, opacity: 1, duration: 1 }, '-=0.85')
    .to(buttons, { y: 0, opacity: 1, duration: 1 }, '-=0.8')
    .to(infoItems, { y: 0, opacity: 1, duration: 0.9, stagger: 0.1 }, '-=0.7')
    .add(() => counters.forEach(countUp), '-=0.8');
  if (controls) tl.to(controls, { y: 0, opacity: 1, duration: 0.8 }, '-=0.6');

  // Les cartes passent sous la photo qui recule : profondeur au scroll.
  const slider = document.querySelector('.hero-slider');
  const hero = document.querySelector('.hero');
  if (slider && hero) {
    gsap.to(slider, {
      scale: 1.12,
      yPercent: 5,
      ease: 'none',
      scrollTrigger: { trigger: hero, start: 'top top', end: 'bottom top', scrub: true },
    });
  }
}

function sectionTitles() {
  document.querySelectorAll('.content_pourquoi h1, .content_pourquoi h2').forEach((title) => {
    const words = splitWords(title);
    gsap.set(words, { yPercent: 110 });
    ScrollTrigger.create({
      trigger: title,
      start: 'top 88%',
      once: true,
      onEnter: () => gsap.to(words, { yPercent: 0, duration: 1.1, ease: 'expo.out', stagger: 0.08 }),
    });
  });
}

function whyCards(fine) {
  const items = gsap.utils.toArray('.why-item');
  if (!items.length) return;
  gsap.set(items, { opacity: 0, y: 46, rotateX: -7, transformPerspective: 900, transformOrigin: '50% 100%' });
  ScrollTrigger.batch(items, {
    start: 'top 90%',
    once: true,
    onEnter: (batch) => gsap.to(batch, {
      opacity: 1,
      y: 0,
      rotateX: 0,
      duration: 1,
      ease: 'power3.out',
      stagger: 0.11,
      overwrite: true,
    }),
  });

  if (!fine) return;
  items.forEach((item) => {
    const rx = gsap.quickTo(item, 'rotationX', { duration: 0.6, ease: 'power3' });
    const ry = gsap.quickTo(item, 'rotationY', { duration: 0.6, ease: 'power3' });
    item.addEventListener('pointermove', (event) => {
      const r = item.getBoundingClientRect();
      const px = (event.clientX - r.left) / r.width;
      const py = (event.clientY - r.top) / r.height;
      ry((px - 0.5) * 7);
      rx(-(py - 0.5) * 7);
      item.style.setProperty('--gx', `${(px * 100).toFixed(1)}%`);
      item.style.setProperty('--gy', `${(py * 100).toFixed(1)}%`);
    });
    item.addEventListener('pointerleave', () => { rx(0); ry(0); });
  });
}

/** Effet magnétique léger sur les boutons d'appel à l'action (propriété `translate`, sans toucher au transform CSS). */
function magneticButtons() {
  document.querySelectorAll('.hero-buttons .btn, .why-cta .btn').forEach((btn) => {
    const pos = { x: 0, y: 0 };
    const to = (x, y) => gsap.to(pos, {
      x, y,
      duration: x === 0 && y === 0 ? 0.7 : 0.35,
      ease: x === 0 && y === 0 ? 'elastic.out(1, 0.5)' : 'power3.out',
      overwrite: true,
      onUpdate: () => { btn.style.translate = `${pos.x.toFixed(2)}px ${pos.y.toFixed(2)}px`; },
    });
    btn.addEventListener('pointermove', (event) => {
      const r = btn.getBoundingClientRect();
      to((event.clientX - (r.left + r.width / 2)) * 0.22, (event.clientY - (r.top + r.height / 2)) * 0.3);
    });
    btn.addEventListener('pointerleave', () => to(0, 0));
  });
}

function scrollProgressBar() {
  const bar = document.createElement('div');
  bar.className = 'scroll-progress';
  bar.setAttribute('aria-hidden', 'true');
  document.body.appendChild(bar);
  gsap.to(bar, {
    scaleX: 1,
    ease: 'none',
    scrollTrigger: { start: 0, end: 'max', scrub: 0.25 },
  });
}

function sectionReveals() {
  // Partenaires et localisation : titres et blocs apparaissent avec une légère profondeur.
  const targets = gsap.utils.toArray('.partners h2, .partners .partners-subtitle, .location-section h2, .location-content > *');
  targets.forEach((el) => {
    if (el.closest('.reveal') && el.closest('.reveal') !== el) return;
    gsap.from(el, {
      y: 28,
      opacity: 0,
      duration: 0.9,
      ease: 'power3.out',
      scrollTrigger: { trigger: el, start: 'top 92%', once: true },
    });
  });
}


/** Pages intérieures (À propos, Actualités, Contact, FAQ, Réalisations) : mêmes gestes que l'accueil. */
function innerPages() {
  const title = document.querySelector('h1');
  if (title && !title.closest('.hero-content')) {
    const words = splitWords(title);
    gsap.set(words, { yPercent: 115, rotate: 4 });
    gsap.to(words, { yPercent: 0, rotate: 0, duration: 1.2, ease: 'expo.out', stagger: 0.08, delay: 0.1 });
  }

  gsap.utils.toArray('main h2, section h2').forEach((el) => {
    if (el.closest('[hidden], dialog, .modal, #modal, .showcase')) return;
    gsap.from(el, {
      y: 30, opacity: 0, duration: 0.9, ease: 'power3.out',
      scrollTrigger: { trigger: el, start: 'top 92%', once: true },
    });
  });

  const cards = gsap.utils.toArray('.about-card, .faq-item, .achievement-video-card, .news-card, .home-contact-card');
  if (cards.length) {
    gsap.set(cards, { opacity: 0, y: 40 });
    ScrollTrigger.batch(cards, {
      start: 'top 92%',
      once: true,
      onEnter: (batch) => gsap.to(batch, {
        opacity: 1, y: 0, duration: 0.9, ease: 'power3.out', stagger: 0.09, overwrite: true, clearProps: 'transform',
      }),
    });
  }
}

export function initDomMotion({ reduce }) {
  if (reduce) {
    // Mouvement réduit : aucune animation, contenu affiché tel quel.
    root.classList.add('motion-ready', 'motion-reduced');
    return;
  }
  const fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  heroIntro();
  if (!document.querySelector('.hero-content')) innerPages();
  sectionTitles();
  whyCards(fine);
  if (fine) magneticButtons();
  scrollProgressBar();
  sectionReveals();
}
