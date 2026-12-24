// Point d'entrée : animations GSAP du DOM + scènes Three.js chargées à la demande.
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { initDomMotion } from './dom-motion.js';
import { initLibraryMotion } from './library-motion.js';

gsap.registerPlugin(ScrollTrigger);
// Les animations suivent le temps réel, même sur un poste lent (pas de ralentissement artificiel).
gsap.ticker.lagSmoothing(0);

const root = document.documentElement;
const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function webglAvailable() {
  try {
    const c = document.createElement('canvas');
    return !!(c.getContext('webgl2') || c.getContext('webgl'));
  } catch (e) {
    return false;
  }
}

function whenNear(el, margin, callback) {
  if (!('IntersectionObserver' in window)) {
    callback();
    return;
  }
  const io = new IntersectionObserver((entries) => {
    if (entries.some((entry) => entry.isIntersecting)) {
      io.disconnect();
      callback();
    }
  }, { rootMargin: margin });
  io.observe(el);
}

initDomMotion({ reduce });
if (document.querySelector('[data-library]')) initLibraryMotion({ reduce });

if (webglAvailable()) {
  const hero = document.querySelector('.hero');
  if (hero) {
    import('./hero-network.js')
      .then((m) => m.initHeroNetwork(hero, { reduce }))
      .catch((err) => console.warn('[HEMIP] Réseau 3D du hero indisponible :', err));
  }

  const lab = document.querySelector('[data-lab]');
  if (lab) {
    whenNear(lab, '900px 0px', () => {
      import('./lab.js')
        .then((m) => m.initLab(lab, { reduce }))
        .catch((err) => {
          console.warn('[HEMIP] Scène 3D du procédé indisponible :', err);
          lab.classList.add('showcase--static');
        });
    });
  }

  const globeHero = document.querySelector('[data-globe]');
  if (globeHero) {
    import('./globe.js')
      .then((m) => m.initGlobe(globeHero, { reduce }))
      .catch((err) => console.warn('[HEMIP] Globe 3D indisponible :', err));
  }

  const campus = document.querySelector('[data-campus]');
  if (campus) {
    whenNear(campus, '900px 0px', () => {
      import('./campus.js')
        .then((m) => m.initCampus(campus, { reduce }))
        .catch((err) => {
          console.warn('[HEMIP] Scène 3D du campus indisponible :', err);
          campus.classList.add('showcase--static');
        });
    });
  }

  const faqScene = document.querySelector('[data-faq-scene]');
  if (faqScene) {
    import('./faq-scene.js')
      .then((m) => m.initFaqScene(faqScene, { reduce }))
      .catch((err) => console.warn('[HEMIP] Scène 3D de la FAQ indisponible :', err));
  }

  const bookHero = document.querySelector('[data-book-hero]');
  if (bookHero) {
    import('./book-hero.js')
      .then((m) => m.initBookHero(bookHero, { reduce }))
      .catch((err) => console.warn('[HEMIP] Livre 3D de la bannière indisponible :', err));
  }

  const shelfHero = document.querySelector('[data-shelf-hero]');
  if (shelfHero) {
    import('./shelf-hero.js')
      .then((m) => m.initShelfHero(shelfHero, { reduce }))
      .catch((err) => console.warn('[HEMIP] Étagère 3D du catalogue indisponible :', err));
  }

  const bookScene = document.querySelector('[data-book-scene]');
  if (bookScene) {
    whenNear(bookScene, '900px 0px', () => {
      import('./book-scene.js')
        .then((m) => m.initBookScene(bookScene, { reduce }))
        .catch((err) => {
          console.warn('[HEMIP] Scène 3D du livre indisponible :', err);
          bookScene.classList.add('showcase--static');
        });
    });
  }

  const showcase = document.querySelector('[data-showcase]');
  if (showcase) {
    whenNear(showcase, '900px 0px', () => {
      import('./showcase.js')
        .then((m) => m.initShowcase(showcase, { reduce }))
        .catch((err) => {
          console.warn('[HEMIP] Scène 3D indisponible :', err);
          showcase.classList.add('showcase--static');
        });
    });
  }
} else {
  const showcase = document.querySelector('[data-showcase]');
  if (showcase) showcase.classList.add('showcase--static');
  const lab = document.querySelector('[data-lab]');
  if (lab) lab.classList.add('showcase--static');
  const campusFallback = document.querySelector('[data-campus]');
  if (campusFallback) campusFallback.classList.add('showcase--static');
  const bookFallback = document.querySelector('[data-book-scene]');
  if (bookFallback) bookFallback.classList.add('showcase--static');
}

// Les positions changent quand les polices et images finissent de charger.
window.addEventListener('load', () => ScrollTrigger.refresh());
