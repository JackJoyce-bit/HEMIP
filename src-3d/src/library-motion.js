// Animations GSAP du DOM de la page Bibliothèque : entrée de la bannière, compteur,
// bandeau des filières, cartes de mémoires et appel final. Le livre 3D est dans book-*.js.
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

function heroEntrance() {
  const items = gsap.utils.toArray('.bk-hero .bk-rise');
  gsap.set(items, { opacity: 0, y: 22 });
  gsap.to(items, { opacity: 1, y: 0, duration: 0.9, ease: 'power3.out', stagger: 0.12, delay: 0.35, clearProps: 'transform' });

  const count = document.querySelector('.bk-facts [data-count]');
  if (count) {
    const target = parseInt(count.textContent, 10);
    if (target > 0) {
      const state = { v: 0 };
      count.textContent = '0';
      gsap.to(state, {
        v: target,
        duration: 1.6,
        delay: 1.1,
        ease: 'power2.out',
        snap: { v: 1 },
        onUpdate: () => { count.textContent = String(state.v); },
        onComplete: () => { count.textContent = String(target); },
      });
    }
  }
}

/** Bandeau des filières : défile doucement, s'arrête au survol et au focus clavier. */
function marquee(reduce) {
  const track = document.querySelector('[data-marquee]');
  if (!track) return;
  if (reduce) {
    track.classList.add('is-scroll');
    return;
  }
  const originals = Array.from(track.children);
  if (originals.length < 2) return;

  track.classList.add('is-marquee');
  const strip = document.createElement('li');
  strip.className = 'bk-strip-wrap';
  strip.style.cssText = 'display:flex;flex:none;gap:8px;list-style:none;padding:0;margin:0;will-change:transform';
  const inner = document.createElement('ul');
  inner.style.cssText = 'display:flex;flex:none;gap:8px;list-style:none;padding:0;margin:0';
  originals.forEach((li) => inner.appendChild(li));
  strip.appendChild(inner);
  track.appendChild(strip);

  const measure = () => inner.getBoundingClientRect().width + 8;
  // Pas assez de filières pour remplir la barre : pas de défilement.
  if (measure() <= track.clientWidth) {
    track.classList.remove('is-marquee');
    track.append(...Array.from(inner.children));
    strip.remove();
    return;
  }

  const clone = inner.cloneNode(true);
  clone.setAttribute('aria-hidden', 'true');
  clone.querySelectorAll('a').forEach((a) => a.setAttribute('tabindex', '-1'));
  strip.appendChild(clone);

  let tween = null;
  const build = () => {
    const w = measure();
    if (tween) tween.kill();
    gsap.set(strip, { x: 0 });
    tween = gsap.to(strip, { x: -w, duration: w / 38, ease: 'none', repeat: -1 });
  };
  build();
  const pause = () => tween && tween.pause();
  const play = () => tween && tween.play();
  track.addEventListener('pointerenter', pause);
  track.addEventListener('pointerleave', play);
  track.addEventListener('focusin', pause);
  track.addEventListener('focusout', play);
  let rt;
  window.addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(build, 200); });

  ScrollTrigger.create({
    trigger: track,
    start: 'top bottom',
    end: 'bottom top',
    onToggle: (self) => (self.isActive ? play() : pause()),
  });
}

function collectionMotion(fine) {
  const heading = document.querySelector('.bk-heading');
  if (heading) {
    gsap.from(heading.querySelectorAll(':scope > a, :scope > div > :not(h2)'), {
      y: 26, opacity: 0, duration: 0.9, ease: 'power3.out', stagger: 0.12,
      scrollTrigger: { trigger: heading, start: 'top 88%', once: true },
    });
  }

  const panel = document.querySelector('.bk-panel');
  if (panel) {
    gsap.from(panel, {
      y: 30, opacity: 0, duration: 0.9, ease: 'power3.out', delay: 0.15,
      scrollTrigger: { trigger: panel, start: 'top 94%', once: true },
    });
    gsap.from(panel.querySelectorAll('.bk-field, .bk-panel-submit'), {
      y: 14, opacity: 0, duration: 0.7, ease: 'power3.out', stagger: 0.09, delay: 0.35,
      scrollTrigger: { trigger: panel, start: 'top 94%', once: true },
    });
  }

  const results = document.querySelector('.bk-results-bar');
  if (results) {
    gsap.from(results, {
      y: 16, opacity: 0, duration: 0.7, ease: 'power3.out',
      scrollTrigger: { trigger: results, start: 'top 96%', once: true },
    });
  }

  const bar = document.querySelector('.bk-filieres');
  if (bar) {
    gsap.from(bar, {
      y: 22, opacity: 0, duration: 0.8, ease: 'power3.out',
      scrollTrigger: { trigger: bar, start: 'top 92%', once: true },
    });
  }

  const cards = gsap.utils.toArray('.bk-page .memoire-card');
  if (cards.length) {
    gsap.set(cards, { opacity: 0, y: 60, rotateX: -10, transformPerspective: 1000, transformOrigin: '50% 100%' });
    ScrollTrigger.batch(cards, {
      start: 'top 92%',
      once: true,
      onEnter: (batch) => gsap.to(batch, {
        opacity: 1, y: 0, rotateX: 0, duration: 1, ease: 'power3.out', stagger: 0.14, overwrite: true,
      }),
    });

    if (fine) {
      cards.forEach((card) => {
        const rx = gsap.quickTo(card, 'rotationX', { duration: 0.6, ease: 'power3' });
        const ry = gsap.quickTo(card, 'rotationY', { duration: 0.6, ease: 'power3' });
        card.addEventListener('pointermove', (event) => {
          const r = card.getBoundingClientRect();
          ry(((event.clientX - r.left) / r.width - 0.5) * 7);
          rx(-((event.clientY - r.top) / r.height - 0.5) * 7);
        });
        card.addEventListener('pointerleave', () => { rx(0); ry(0); });
      });
    }
  }

  const empty = document.querySelector('.bk-empty');
  if (empty) {
    gsap.from(empty, {
      y: 36, opacity: 0, duration: 0.9, ease: 'power3.out',
      scrollTrigger: { trigger: empty, start: 'top 90%', once: true },
    });
  }
}

function ctaMotion() {
  const cta = document.querySelector('.bk-cta');
  if (!cta) return;
  // Le titre h2 est déjà animé par dom-motion (innerPages) : ne pas empiler une seconde animation dessus.
  const parts = cta.querySelectorAll('.bk-cta-inner > div > :not(h2), .bk-cta-actions');
  gsap.from(parts, {
    y: 24, opacity: 0, duration: 0.85, ease: 'power3.out', stagger: 0.1,
    scrollTrigger: { trigger: cta, start: 'top 80%', once: true },
  });
  gsap.to(cta, {
    backgroundPosition: '100% 50%',
    ease: 'none',
    scrollTrigger: { trigger: cta, start: 'top bottom', end: 'bottom top', scrub: true },
  });
}

export function initLibraryMotion({ reduce }) {
  if (reduce) {
    marquee(true);
    return;
  }
  const fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  heroEntrance();
  marquee(false);
  collectionMotion(fine);
  ctaMotion();
}
