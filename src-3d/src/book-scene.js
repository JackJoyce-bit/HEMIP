// Scène épinglée de la Bibliothèque : le livre s'ouvre, ses pages défilent au rythme du scroll
// et trois emblèmes (validé, consultable, conservé) s'en échappent, un par engagement.
import {
  WebGLRenderer, Scene, PerspectiveCamera, Group, Mesh, Sprite, SpriteMaterial, PlaneGeometry, MeshBasicMaterial,
  BufferGeometry, BufferAttribute, Points, PointsMaterial, CanvasTexture, SRGBColorSpace, AdditiveBlending,
  ACESFilmicToneMapping, HemisphereLight, DirectionalLight, PointLight, MathUtils,
} from 'three';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { createBook, PW, PH, BLOCK } from './book-core.js';
import { loadBookFonts } from './book-hero.js';
import { dustSprite, seeded } from './scene-utils.js';

const FOV = 30;
const SPREAD = 1.7; // feuilles en vol simultanément pendant le feuilletage
const LEAVES = 9; // feuilles tournées sur toute la scène

function emblem(kind) {
  const c = document.createElement('canvas');
  c.width = c.height = 256;
  const g = c.getContext('2d');
  g.translate(128, 128);
  const ring = g.createRadialGradient(0, 0, 70, 0, 0, 118);
  ring.addColorStop(0, 'rgba(12,42,69,.92)');
  ring.addColorStop(1, 'rgba(12,42,69,.55)');
  g.fillStyle = ring;
  g.beginPath();
  g.arc(0, 0, 112, 0, Math.PI * 2);
  g.fill();
  g.strokeStyle = '#e8c36d';
  g.lineWidth = 5;
  g.stroke();
  g.strokeStyle = 'rgba(127,208,247,.8)';
  g.lineWidth = 2;
  g.beginPath();
  g.arc(0, 0, 100, 0, Math.PI * 2);
  g.stroke();
  g.strokeStyle = '#ffffff';
  g.fillStyle = '#ffffff';
  g.lineWidth = 9;
  g.lineCap = 'round';
  g.lineJoin = 'round';
  if (kind === 0) {
    g.beginPath();
    g.moveTo(0, -58);
    g.lineTo(46, -40);
    g.lineTo(46, 6);
    g.bezierCurveTo(46, 36, 22, 54, 0, 64);
    g.bezierCurveTo(-22, 54, -46, 36, -46, 6);
    g.lineTo(-46, -40);
    g.closePath();
    g.stroke();
    g.strokeStyle = '#e8c36d';
    g.beginPath();
    g.moveTo(-20, 2);
    g.lineTo(-5, 18);
    g.lineTo(22, -16);
    g.stroke();
  } else if (kind === 1) {
    g.beginPath();
    g.arc(-10, -10, 38, 0, Math.PI * 2);
    g.stroke();
    g.strokeStyle = '#e8c36d';
    g.beginPath();
    g.moveTo(18, 18);
    g.lineTo(52, 52);
    g.stroke();
    g.strokeStyle = 'rgba(255,255,255,.7)';
    g.lineWidth = 5;
    g.beginPath();
    g.moveTo(-28, -14);
    g.lineTo(8, -14);
    g.moveTo(-28, 2);
    g.lineTo(-2, 2);
    g.stroke();
  } else {
    g.beginPath();
    g.roundRect(-52, -50, 104, 28, 6);
    g.stroke();
    g.beginPath();
    g.moveTo(-44, -22);
    g.lineTo(-44, 46);
    g.quadraticCurveTo(-44, 54, -36, 54);
    g.lineTo(36, 54);
    g.quadraticCurveTo(44, 54, 44, 46);
    g.lineTo(44, -22);
    g.stroke();
    g.strokeStyle = '#e8c36d';
    g.beginPath();
    g.moveTo(-16, -2);
    g.lineTo(16, -2);
    g.stroke();
  }
  const t = new CanvasTexture(c);
  t.colorSpace = SRGBColorSpace;
  return t;
}

export async function initBookScene(section, { reduce }) {
  const stage = section.querySelector('.showcase-stage');
  const canvas = section.querySelector('.showcase-canvas');
  if (!stage || !canvas) throw new Error('structure de scène incomplète');
  await loadBookFonts();

  const renderer = new WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'high-performance' });
  renderer.setClearColor(0x000000, 0);
  renderer.toneMapping = ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.08;
  const mobile = window.matchMedia('(max-width: 899px)').matches;
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, mobile ? 1.5 : 1.75));

  const scene = new Scene();
  const camera = new PerspectiveCamera(FOV, 1, 2.5, 40);
  scene.add(new HemisphereLight(0xcfeaff, 0x10324f, 0.8));
  const key = new DirectionalLight(0xfff0d6, 1.9);
  key.position.set(-3.5, 4.5, 7);
  scene.add(key);

  const rig = new Group();
  const tilt = new Group();
  rig.add(tilt);
  scene.add(rig);

  const book = createBook(renderer);
  tilt.add(book.root);
  const knowledge = new PointLight(0x35b6f5, 24, 13, 1.6);
  knowledge.position.set(0, 0, 2.6);
  tilt.add(knowledge);

  const halo = new Sprite(new SpriteMaterial({
    map: dustSprite(), color: 0x23a8eb, transparent: true, opacity: 0.32, depthWrite: false, blending: AdditiveBlending,
  }));
  halo.scale.set(13, 13, 1);
  halo.position.set(0, 0, -4);
  rig.add(halo);

  // Poussière
  const rand = seeded(88);
  const DUST = mobile ? 80 : 150;
  const dp = new Float32Array(DUST * 3);
  for (let i = 0; i < DUST; i += 1) {
    dp[i * 3] = (rand() - 0.5) * 7.5;
    dp[i * 3 + 1] = (rand() - 0.5) * 5;
    dp[i * 3 + 2] = 0.2 + rand() * 4.6;
  }
  const dg = new BufferGeometry();
  dg.setAttribute('position', new BufferAttribute(dp, 3));
  const dust = new Points(dg, new PointsMaterial({
    map: dustSprite(), size: 0.15, color: 0xdff4ff, transparent: true, opacity: 0.5, depthWrite: false, blending: AdditiveBlending,
  }));
  tilt.add(dust);

  // Ombre portée
  const sc = document.createElement('canvas');
  sc.width = sc.height = 128;
  const sg = sc.getContext('2d');
  const sgr = sg.createRadialGradient(64, 64, 4, 64, 64, 64);
  sgr.addColorStop(0, 'rgba(0,0,0,.6)');
  sgr.addColorStop(0.6, 'rgba(0,0,0,.2)');
  sgr.addColorStop(1, 'rgba(0,0,0,0)');
  sg.fillStyle = sgr;
  sg.fillRect(0, 0, 128, 128);
  const shadow = new Mesh(
    new PlaneGeometry(2 * PW + 1.6, PH + 1.6),
    new MeshBasicMaterial({ map: new CanvasTexture(sc), transparent: true, depthWrite: false, opacity: 0.55 }),
  );
  shadow.position.set(0, -0.15, -0.3);
  tilt.add(shadow);

  // Emblèmes
  const emblems = [0, 1, 2].map((kind) => {
    const material = new SpriteMaterial({ map: emblem(kind), transparent: true, opacity: 0, depthWrite: false });
    const sprite = new Sprite(material);
    sprite.position.set(0, 0.2, BLOCK + 1.4);
    tilt.add(sprite);
    return { sprite, material };
  });

  const st = { open: reduce ? 1 : 0, x: 0, step: 0, view: 0, time: 0 };
  const stepEls = [...section.querySelectorAll('.showcase-step')];
  const meter = section.querySelector('.showcase-meter span');
  const pointer = { x: 0, y: 0, sx: 0, sy: 0 };
  let fit = { D: 12, offX: 0, offY: 0 };
  let lastActive = -1;

  function layout() {
    const w = stage.clientWidth;
    const h = stage.clientHeight;
    if (!w || !h) return;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    const flat = section.classList.contains('showcase--static');
    const wide = camera.aspect > 1.15 && !flat;
    const tanH = Math.tan(MathUtils.degToRad(FOV / 2));
    const bw = 2 * PW + 1;
    const bh = 4.1;
    // Écran étroit : le livre occupe la moitié haute, le texte la moitié basse.
    // Mode statique (mouvement réduit, WebGL limité) : le livre est centré dans son cadre.
    const zoneTop = 64;
    const zoneH = wide || flat ? h : Math.max(h * 0.5 - zoneTop, 160);
    const widthFrac = wide ? 0.47 : flat ? 0.6 : 0.96;
    const heightFrac = wide ? 0.66 : flat ? 0.86 : (zoneH * 0.94) / h;
    const D = Math.max(bw / (2 * widthFrac * tanH * camera.aspect), bh / (2 * heightFrac * tanH));
    fit = { D, offX: wide ? -0.255 * w : 0, offY: wide ? -0.03 * h : flat ? 0 : h / 2 - (zoneTop + zoneH / 2) };
    camera.setViewOffset(w, h, fit.offX, fit.offY, w, h);
    camera.position.set(0, 0, D);
    camera.lookAt(0, 0, 0);
    camera.updateProjectionMatrix();
  }

  function render(dt = 0) {
    st.time += dt;
    pointer.sx += (pointer.x - pointer.sx) * Math.min(dt * 3, 1);
    pointer.sy += (pointer.y - pointer.sy) * Math.min(dt * 3, 1);
    const v = st.view; // 0 → 1 sur tout le défilement
    tilt.rotation.x = -0.82 + 0.34 * Math.sin(v * Math.PI) * 0.4 + pointer.sy * 0.06;
    tilt.rotation.z = -0.1 + Math.sin(v * Math.PI * 2) * 0.12 + pointer.sx * 0.12;
    tilt.position.y = Math.sin(st.time * 0.9) * 0.04;
    tilt.scale.setScalar(1 + 0.05 * Math.sin(v * Math.PI));

    const x = st.x;
    book.update({ open: st.open, p: (j) => MathUtils.clamp((x - j) / SPREAD, 0, 1) });

    emblems.forEach((e, i) => {
      const d = Math.abs(st.step - i); // 0 quand l'étape est active
      const on = Math.max(0, 1 - d);
      const eased = on * on * (3 - 2 * on);
      e.material.opacity = eased * (st.open > 0.9 ? 1 : 0);
      const s = 1.15 * (0.55 + 0.45 * eased);
      e.sprite.scale.set(s, s, 1);
      e.sprite.position.set((i - st.step) * 2.5, -0.1 + Math.sin(st.time * 1.4 + i) * 0.04, BLOCK + 1.0 + eased * 0.4);
    });

    const arr = dg.attributes.position.array;
    for (let i = 0; i < DUST; i += 1) {
      let z = arr[i * 3 + 2] + 0.2 * dt;
      if (z > 4.8) z = 0.2;
      arr[i * 3 + 2] = z;
    }
    dg.attributes.position.needsUpdate = true;
    knowledge.intensity = 6 + 10 * st.open;
    renderer.render(scene, camera);
  }

  function updateSteps(progress) {
    if (!stepEls.length) return;
    const idx = Math.min(stepEls.length - 1, Math.floor(progress * stepEls.length * 0.999));
    if (idx !== lastActive) {
      lastActive = idx;
      stepEls.forEach((el, i) => el.classList.toggle('is-active', i === idx));
    }
    if (meter) meter.style.transform = `scaleY(${progress.toFixed(3)})`;
  }

  new ResizeObserver(() => { layout(); if (reduce || !running) render(0); }).observe(stage);
  stage.addEventListener('pointermove', (event) => {
    const r = stage.getBoundingClientRect();
    pointer.x = ((event.clientX - r.left) / r.width) * 2 - 1;
    pointer.y = -(((event.clientY - r.top) / r.height) * 2 - 1);
  });
  stage.addEventListener('pointerleave', () => { pointer.x = 0; pointer.y = 0; });

  let running = false;
  let visible = true;
  let raf = 0;
  let last = performance.now();
  function frame(now) {
    raf = requestAnimationFrame(frame);
    const dt = Math.min((now - last) / 1000, 0.05);
    last = now;
    render(dt);
  }
  function start() {
    if (running || reduce || !visible || document.hidden) return;
    running = true;
    last = performance.now();
    raf = requestAnimationFrame(frame);
  }
  function stop() {
    running = false;
    cancelAnimationFrame(raf);
  }
  if ('IntersectionObserver' in window) {
    new IntersectionObserver((entries) => {
      visible = entries[0].isIntersecting;
      if (visible) start(); else stop();
    }, { rootMargin: '120px 0px' }).observe(stage);
  }
  document.addEventListener('visibilitychange', () => { if (document.hidden) stop(); else start(); });

  section.classList.add('showcase--rendered');
  layout();

  if (reduce) {
    // Mouvement réduit : livre ouvert sur quelques pages, étapes toutes visibles, une seule image.
    Object.assign(st, { open: 1, x: 3, step: 1, view: 0.4 });
    section.classList.add('showcase--static');
    layout();
    render(0);
    return;
  }

  section.classList.add('showcase--3d');
  // Le passage en mode épinglé modifie la hauteur : recalculer avant de brancher le ScrollTrigger.
  layout();
  const tl = gsap.timeline({ paused: true, defaults: { ease: 'none' } });
  tl.to(st, { open: 1, duration: 0.14, ease: 'power2.inOut' }, 0)
    .to(st, { x: LEAVES + SPREAD, duration: 0.86 }, 0.14)
    .to(st, { step: 2, duration: 0.86 }, 0.14)
    .to(st, { view: 1, duration: 1 }, 0);
  ScrollTrigger.create({
    trigger: section,
    start: 'top top',
    end: 'bottom bottom',
    scrub: 0.9,
    animation: tl,
    onUpdate: (self) => updateSteps(self.progress),
    onRefresh: (self) => updateSteps(self.progress),
  });
  updateSteps(0);
  render(0);
  start();
}
