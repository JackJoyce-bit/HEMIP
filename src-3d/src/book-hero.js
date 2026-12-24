// Bannière de la Bibliothèque : un livre relié HEMIP apparaît, s'ouvre, puis ses pages défilent
// pendant que des symboles s'en échappent. Décoratif : le canvas est masqué aux lecteurs d'écran.
import {
  WebGLRenderer, Scene, PerspectiveCamera, Group, Mesh, Sprite, SpriteMaterial, PlaneGeometry, BoxGeometry,
  CylinderGeometry, SphereGeometry, ConeGeometry, TorusGeometry, MeshStandardMaterial, MeshBasicMaterial,
  BufferGeometry, BufferAttribute, Points, PointsMaterial, CanvasTexture, SRGBColorSpace, AdditiveBlending,
  DoubleSide, ACESFilmicToneMapping, HemisphereLight, DirectionalLight, PointLight, MathUtils, Color,
} from 'three';
import { gsap } from 'gsap';
import { createBook, PW, PH, BLOCK } from './book-core.js';
import { dustSprite, seeded } from './scene-utils.js';

const FOV = 30;
const BASE_X = -0.82; // inclinaison du livre vers l'arrière
const BASE_Z = -0.1;
const GLYPHS = ['∑', 'π', 'A', '%', '{ }', '?', 'Ω', '≈', 'Δ', '✓', '“ ”', 'x²', '∞', '§'];

export function loadBookFonts() {
  const wanted = [
    '600 20px "Playfair Display"', '700 20px "Playfair Display"', 'italic 600 20px "Playfair Display"',
    '500 14px "DM Sans"', '600 14px "DM Sans"', '700 14px "DM Sans"',
  ];
  const all = Promise.all(wanted.map((f) => document.fonts.load(f).catch(() => null)));
  return Promise.race([all, new Promise((resolve) => setTimeout(resolve, 1800))]);
}

function glyphTexture(char) {
  const c = document.createElement('canvas');
  c.width = c.height = 128;
  const g = c.getContext('2d');
  g.fillStyle = '#fff';
  g.shadowColor = 'rgba(255,255,255,.9)';
  g.shadowBlur = 14;
  g.font = '700 64px "Playfair Display", Georgia, serif';
  g.textAlign = 'center';
  g.textBaseline = 'middle';
  g.fillText(char, 64, 68);
  const t = new CanvasTexture(c);
  t.colorSpace = SRGBColorSpace;
  return t;
}

function beamTexture() {
  const c = document.createElement('canvas');
  c.width = 8;
  c.height = 256;
  const g = c.getContext('2d');
  const grad = g.createLinearGradient(0, 256, 0, 0);
  grad.addColorStop(0, 'rgba(255,255,255,0)');
  grad.addColorStop(0.22, 'rgba(255,255,255,.55)');
  grad.addColorStop(0.7, 'rgba(255,255,255,.18)');
  grad.addColorStop(1, 'rgba(255,255,255,0)');
  g.fillStyle = grad;
  g.fillRect(0, 0, 8, 256);
  return new CanvasTexture(c);
}

function shadowTexture() {
  const c = document.createElement('canvas');
  c.width = c.height = 128;
  const g = c.getContext('2d');
  const grad = g.createRadialGradient(64, 64, 4, 64, 64, 64);
  grad.addColorStop(0, 'rgba(0,0,0,.62)');
  grad.addColorStop(0.6, 'rgba(0,0,0,.22)');
  grad.addColorStop(1, 'rgba(0,0,0,0)');
  g.fillStyle = grad;
  g.fillRect(0, 0, 128, 128);
  return new CanvasTexture(c);
}

function buildCap() {
  const cap = new Group();
  const navy = new MeshStandardMaterial({ color: '#0c2a45', roughness: 0.5, metalness: 0.15 });
  const gold = new MeshStandardMaterial({ color: '#e0b24f', roughness: 0.32, metalness: 0.65, emissive: '#6b4a10', emissiveIntensity: 0.35 });
  const board = new Mesh(new BoxGeometry(1.1, 1.1, 0.05), navy);
  board.rotation.z = Math.PI / 4;
  board.position.z = 0.16;
  const skull = new Mesh(new CylinderGeometry(0.36, 0.42, 0.3, 32), navy);
  skull.rotation.x = Math.PI / 2;
  skull.position.z = 0;
  const knob = new Mesh(new SphereGeometry(0.06, 16, 12), gold);
  knob.position.z = 0.22;
  // Cordon et gland
  const cord = new Mesh(new CylinderGeometry(0.014, 0.014, 0.82, 8), gold);
  cord.rotation.z = Math.PI / 2 + Math.PI / 4;
  cord.position.set(0.29, 0.29, 0.2);
  const hang = new Mesh(new CylinderGeometry(0.012, 0.012, 0.34, 8), gold);
  hang.rotation.x = Math.PI / 2;
  hang.position.set(0.58, 0.58, 0.02);
  const tassel = new Mesh(new ConeGeometry(0.075, 0.2, 14), gold);
  tassel.rotation.x = -Math.PI / 2;
  tassel.position.set(0.58, 0.58, -0.22);
  cap.add(board, skull, knob, cord, hang, tassel);
  cap.userData.dispose = () => {
    [board, skull, knob, cord, hang, tassel].forEach((m) => m.geometry.dispose());
    navy.dispose();
    gold.dispose();
  };
  return cap;
}

export async function initBookHero(stage, { reduce }) {
  const canvas = stage.querySelector('canvas');
  if (!canvas) return;
  await loadBookFonts();

  const renderer = new WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'high-performance' });
  renderer.setClearColor(0x000000, 0);
  renderer.toneMapping = ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.08;
  const mobile = window.matchMedia('(max-width: 760px)').matches;
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, mobile ? 1.5 : 1.75));

  const scene = new Scene();
  const camera = new PerspectiveCamera(FOV, 1, 2.5, 40);

  // Lumières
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

  const knowledge = new PointLight(0x35b6f5, 26, 13, 1.6);
  knowledge.position.set(0, 0, 2.6);
  const warm = new PointLight(0xffc873, 9, 9, 1.8);
  warm.position.set(-2.6, -1.8, 1.4);
  tilt.add(knowledge, warm);

  // Ombre portée
  const shadow = new Mesh(
    new PlaneGeometry(2 * PW + 1.6, PH + 1.6),
    new MeshBasicMaterial({ map: shadowTexture(), transparent: true, depthWrite: false, opacity: 0.0 }),
  );
  shadow.position.set(0, -0.15, -0.3);
  tilt.add(shadow);

  // Halo derrière le livre
  const halo = new Sprite(new SpriteMaterial({
    map: dustSprite(), color: 0x23a8eb, transparent: true, opacity: 0, depthWrite: false, blending: AdditiveBlending,
  }));
  halo.scale.set(12, 12, 1);
  halo.position.set(0, 0, -4);
  rig.add(halo);

  // Faisceau de lumière
  const beamGeo = new ConeGeometry(1.9, 4.4, 48, 1, true);
  const beamMat = new MeshBasicMaterial({
    map: beamTexture(), color: 0x8fd8ff, transparent: true, opacity: 0, depthWrite: false, blending: AdditiveBlending, side: DoubleSide,
  });
  const beam = new Mesh(beamGeo, beamMat);
  beam.rotation.x = Math.PI / 2;
  beam.position.set(0, 0, 2.5);
  tilt.add(beam);

  // Poussière lumineuse
  const rand = seeded(2026);
  const DUST = mobile ? 90 : 160;
  const dustPos = new Float32Array(DUST * 3);
  const dustSpeed = new Float32Array(DUST);
  for (let i = 0; i < DUST; i += 1) {
    dustPos[i * 3] = (rand() - 0.5) * 7;
    dustPos[i * 3 + 1] = (rand() - 0.5) * 4.6;
    dustPos[i * 3 + 2] = 0.2 + rand() * 4.4;
    dustSpeed[i] = 0.12 + rand() * 0.28;
  }
  const dustGeo = new BufferGeometry();
  dustGeo.setAttribute('position', new BufferAttribute(dustPos, 3));
  const dustMat = new PointsMaterial({
    map: dustSprite(), size: 0.16, sizeAttenuation: true, color: 0xdff4ff, transparent: true, opacity: 0, depthWrite: false, blending: AdditiveBlending,
  });
  tilt.add(new Points(dustGeo, dustMat));

  // Symboles qui s'échappent des pages
  const glyphs = GLYPHS.slice(0, mobile ? 8 : GLYPHS.length).map((char, i) => {
    const material = new SpriteMaterial({
      map: glyphTexture(char), color: i % 3 === 0 ? 0xf3cd7a : 0xa6e1ff, transparent: true, opacity: 0, depthWrite: false, blending: AdditiveBlending,
    });
    const sprite = new Sprite(material);
    tilt.add(sprite);
    return {
      sprite,
      material,
      side: i % 2 ? 1 : -1,
      ox: (0.3 + rand() * 1.4) * (i % 2 ? 1 : -1),
      oy: (rand() - 0.5) * 1.8,
      phase: rand(),
      speed: 0.07 + rand() * 0.05,
      sway: 0.2 + rand() * 0.5,
      size: 0.5 + rand() * 0.3,
    };
  });

  // Anneau doré et perles en orbite
  const ring = new Mesh(
    new TorusGeometry(3.15, 0.012, 8, 220),
    new MeshBasicMaterial({ color: 0xe8c36d, transparent: true, opacity: 0 }),
  );
  ring.position.z = 1.1;
  ring.rotation.x = 0.28;
  tilt.add(ring);
  const beads = [0, 1, 2].map(() => {
    const m = new Mesh(new SphereGeometry(0.075, 14, 10), new MeshBasicMaterial({ color: 0x9fe0ff, transparent: true, opacity: 0 }));
    tilt.add(m);
    return m;
  });

  // Toque de diplômé
  const cap = buildCap();
  cap.visible = false;
  tilt.add(cap);

  const st = { appear: 0, spin: -0.7, open: 0, light: 0, cap: 0 };
  const pointer = { x: 0, y: 0, sx: 0, sy: 0 };
  const lp = new Map();
  let nextLeaf = 0;
  const leafP = (j) => (lp.has(j) ? lp.get(j) : 0);
  let fit = { D: 12, offX: 0, offY: 0 };
  let time = 0;

  function flipLeaf(delay, dur) {
    const j = nextLeaf;
    nextLeaf += 1;
    const o = { v: 0 };
    lp.set(j, 0);
    gsap.to(o, { v: 1, duration: dur, delay, ease: 'sine.inOut', onUpdate: () => lp.set(j, o.v) });
  }

  let cycles = 0;
  let timer = null;
  function cycle() {
    cycles += 1;
    let wait;
    if (cycles % 4 === 0) {
      for (let i = 0; i < 5; i += 1) flipLeaf(i * 0.22, 1.15);
      wait = 5 * 0.22 + 1.15 + 0.5;
    } else {
      flipLeaf(0, 1.45);
      wait = 1.45 + 0.6;
    }
    timer = gsap.delayedCall(wait, cycle);
  }

  function layout() {
    const w = stage.clientWidth;
    const h = stage.clientHeight;
    if (!w || !h) return;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    const wide = camera.aspect > 1.15;
    const tanH = Math.tan(MathUtils.degToRad(FOV / 2));
    const bw = 2 * PW + 1.1;
    const bh = 4.3;
    // Écran étroit : le livre occupe la zone libre au-dessus du texte.
    let zoneTop = 64;
    let zoneH = h;
    if (!wide) {
      const copy = stage.querySelector('.bk-hero-copy');
      const copyTop = copy ? copy.getBoundingClientRect().top - stage.getBoundingClientRect().top : h * 0.5;
      zoneH = Math.max(copyTop - zoneTop - 10, 160);
    }
    const widthFrac = wide ? 0.5 : 0.96;
    const heightFrac = wide ? 0.74 : (zoneH * 0.94) / h;
    const D = Math.max(bw / (2 * widthFrac * tanH * camera.aspect), bh / (2 * heightFrac * tanH));
    fit = { D, offX: wide ? -0.235 * w : 0, offY: wide ? 0 : h / 2 - (zoneTop + zoneH / 2) };
    camera.setViewOffset(w, h, fit.offX, fit.offY, w, h);
    camera.position.set(0, 0, D);
    camera.lookAt(0, 0, 0);
    camera.updateProjectionMatrix();
    if (reduce) renderOnce();
  }

  function applyState(dt) {
    time += dt;
    pointer.sx += (pointer.x - pointer.sx) * Math.min(dt * 3, 1);
    pointer.sy += (pointer.y - pointer.sy) * Math.min(dt * 3, 1);

    const ap = st.appear;
    tilt.scale.setScalar(0.74 + 0.26 * ap);
    tilt.position.y = (1 - ap) * -1.3 + Math.sin(time * 0.9) * 0.05;
    tilt.rotation.x = BASE_X + pointer.sy * 0.07;
    tilt.rotation.z = BASE_Z + st.spin + pointer.sx * 0.14 + Math.sin(time * 0.45) * 0.015;

    // Livre
    let done = 0;
    while (done < 6000 && leafP(done) >= 1) done += 1;
    book.update({ open: st.open, p: leafP });

    // Ambiance
    const L = st.light;
    knowledge.intensity = 6 + 12 * L;
    beamMat.opacity = 0.2 * L * (0.85 + Math.sin(time * 1.4) * 0.15);
    halo.material.opacity = 0.34 * Math.min(1, ap * 1.3);
    shadow.material.opacity = 0.55 * ap;
    shadow.scale.x = 0.55 + 0.45 * st.open;
    dustMat.opacity = 0.55 * L;
    ring.material.opacity = 0.5 * L;
    ring.rotation.z = time * 0.12;

    const arr = dustGeo.attributes.position.array;
    for (let i = 0; i < DUST; i += 1) {
      let z = arr[i * 3 + 2] + dustSpeed[i] * dt;
      if (z > 4.6) z = 0.2;
      arr[i * 3 + 2] = z;
      arr[i * 3] += Math.sin(time * 0.6 + i) * 0.0016;
    }
    dustGeo.attributes.position.needsUpdate = true;

    beads.forEach((bead, i) => {
      const a = time * (0.5 + i * 0.07) + (i * Math.PI * 2) / 3;
      const rx = 3.15;
      const x = Math.cos(a) * rx;
      const y = Math.sin(a) * rx * Math.cos(0.28);
      bead.position.set(x * Math.cos(ring.rotation.z) - y * Math.sin(ring.rotation.z) * 0, y, 1.1 + Math.sin(a) * rx * Math.sin(0.28));
      bead.material.opacity = 0.9 * L;
    });

    glyphs.forEach((gl) => {
      const t = (time * gl.speed + gl.phase) % 1;
      const rise = t * 3.4;
      gl.sprite.position.set(gl.ox + Math.sin(t * 6 + gl.phase * 9) * gl.sway * 0.4, gl.oy, BLOCK + 0.5 + rise);
      const fade = Math.sin(t * Math.PI);
      gl.material.opacity = 0.85 * fade * L;
      const s = gl.size * (0.7 + 0.5 * fade);
      gl.sprite.scale.set(s, s, 1);
    });

    // Toque
    cap.visible = st.cap > 0.001;
    if (cap.visible) {
      cap.position.set(-2.15, 0.95 + Math.sin(time * 1.1) * 0.05, 1.15 + (1 - st.cap) * 4 + Math.sin(time * 1.3) * 0.08);
      cap.rotation.set(0.35, -0.25, -0.5 + (1 - st.cap) * 2.4 + Math.sin(time * 0.8) * 0.05);
      cap.scale.setScalar(0.85 * Math.min(1, st.cap * 1.4));
    }
  }

  let visible = true;
  let running = false;
  let raf = 0;
  let last = performance.now();

  function frame(now) {
    raf = requestAnimationFrame(frame);
    const dt = Math.min((now - last) / 1000, 0.05);
    last = now;
    applyState(dt);
    renderer.render(scene, camera);
  }

  function renderOnce() {
    applyState(0);
    renderer.render(scene, camera);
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

  stage.addEventListener('pointermove', (event) => {
    const r = stage.getBoundingClientRect();
    pointer.x = ((event.clientX - r.left) / r.width) * 2 - 1;
    pointer.y = -(((event.clientY - r.top) / r.height) * 2 - 1);
  });
  stage.addEventListener('pointerleave', () => { pointer.x = 0; pointer.y = 0; });

  if ('IntersectionObserver' in window) {
    new IntersectionObserver((entries) => {
      visible = entries[0].isIntersecting;
      if (visible) start(); else stop();
    }, { rootMargin: '80px 0px' }).observe(stage);
  }
  document.addEventListener('visibilitychange', () => { if (document.hidden) stop(); else start(); });

  new ResizeObserver(layout).observe(stage);
  stage.classList.add('bookhero--rendered');
  layout();

  if (reduce) {
    // Mouvement réduit : livre ouvert, quelques pages tournées, une seule image.
    Object.assign(st, { appear: 1, spin: 0, open: 1, light: 1, cap: 1 });
    for (let j = 0; j < 3; j += 1) lp.set(j, 1);
    renderOnce();
    canvas.classList.add('is-ready');
    return;
  }

  applyState(0);
  renderer.render(scene, camera);
  canvas.classList.add('is-ready');
  const intro = gsap.timeline({ delay: 0.2 });
  intro
    .to(st, { appear: 1, spin: 0, duration: 1.6, ease: 'power3.out' }, 0)
    .to(st, { open: 1, duration: 2, ease: 'power2.inOut' }, 0.9)
    .to(st, { light: 1, duration: 1.8, ease: 'power1.out' }, 1.9)
    .to(st, { cap: 1, duration: 1.4, ease: 'bounce.out' }, 2.3)
    .add(() => cycle(), 3.1);
  start();
  stage.addEventListener('bookhero:dispose', () => {
    if (timer) timer.kill();
    stop();
    book.dispose();
    renderer.dispose();
    cap.userData.dispose();
  }, { once: true });
}
