// Bannière du Catalogue : une étagère de mémoires reliés et une loupe qui cherche.
// La loupe parcourt les rayons toute seule ; à la souris, elle suit le curseur et sort le volume
// qu'elle survole, avec sa fiche. Décoratif : le canvas est masqué aux lecteurs d'écran.
import {
  WebGLRenderer, Scene, PerspectiveCamera, Group, Mesh, Sprite, SpriteMaterial, BoxGeometry, PlaneGeometry,
  CircleGeometry, CylinderGeometry, TorusGeometry, MeshStandardMaterial, MeshBasicMaterial, BufferGeometry,
  BufferAttribute, Points, PointsMaterial, CanvasTexture, SRGBColorSpace, AdditiveBlending, ACESFilmicToneMapping,
  HemisphereLight, DirectionalLight, PointLight, MathUtils, Raycaster, Plane, Vector3, Vector2,
} from 'three';
import { gsap } from 'gsap';
import { dustSprite, seeded } from './scene-utils.js';

const FOV = 30;
const ROWS = 2;
const SHELF_W = 4.5;
const ROW_GAP = 1.5;
const BASE0 = -1.35;
const DEPTH = 0.8;
const YAW = 0.3;
const FRONT = DEPTH / 2;
const LENS_Z = FRONT + 1.05;
const COVERS = ['#0c2a45', '#14507f', '#0a6fa5', '#23a8eb', '#1b3f66', '#efe6cf', '#2b6e9f', '#0f3a5e', '#e8dcc0'];

function roundedRect(g, x, y, w, h, r) {
  g.beginPath();
  g.moveTo(x + r, y);
  g.arcTo(x + w, y, x + w, y + h, r);
  g.arcTo(x + w, y + h, x, y + h, r);
  g.arcTo(x, y + h, x, y, r);
  g.arcTo(x, y, x + w, y, r);
  g.closePath();
}

/** Fiche de catalogue : décorative, sans texte inventé (en-tête HEMIP et lignes de contenu). */
function cardTexture() {
  const c = document.createElement('canvas');
  c.width = 280;
  c.height = 360;
  const g = c.getContext('2d');
  g.shadowColor = 'rgba(2, 14, 26, .45)';
  g.shadowBlur = 16;
  g.shadowOffsetY = 6;
  g.fillStyle = '#fffaf0';
  roundedRect(g, 14, 10, 252, 336, 16);
  g.fill();
  g.shadowColor = 'transparent';
  g.save();
  roundedRect(g, 14, 10, 252, 336, 16);
  g.clip();
  g.fillStyle = '#0c2a45';
  g.fillRect(14, 10, 252, 74);
  g.fillStyle = '#e3b04b';
  g.fillRect(14, 84, 252, 4);
  g.restore();
  g.fillStyle = '#f3d78f';
  g.font = '700 30px "DM Sans", system-ui, sans-serif';
  g.textBaseline = 'middle';
  g.fillText('HEMIP', 34, 47);
  g.fillStyle = 'rgba(255,255,255,.7)';
  g.font = '600 12px "DM Sans", system-ui, sans-serif';
  g.fillText('FICHE DE MÉMOIRE', 142, 47);
  g.fillStyle = '#14283a';
  roundedRect(g, 34, 112, 176, 14, 7);
  g.fill();
  g.fillStyle = '#9db3c4';
  [[34, 142, 200], [34, 160, 150], [34, 192, 200], [34, 210, 184], [34, 228, 120]].forEach(([x, y, w]) => {
    roundedRect(g, x, y, w, 9, 4.5);
    g.fill();
  });
  g.fillStyle = '#23a8eb';
  roundedRect(g, 34, 268, 62, 22, 11);
  g.fill();
  g.fillStyle = '#e3b04b';
  g.beginPath();
  g.arc(222, 300, 20, 0, Math.PI * 2);
  g.fill();
  g.strokeStyle = '#0c2a45';
  g.lineWidth = 4;
  g.lineCap = 'round';
  g.lineJoin = 'round';
  g.beginPath();
  g.moveTo(212, 300);
  g.lineTo(220, 308);
  g.lineTo(233, 292);
  g.stroke();
  const t = new CanvasTexture(c);
  t.colorSpace = SRGBColorSpace;
  return t;
}

function buildLens() {
  const lens = new Group();
  const gold = new MeshStandardMaterial({ color: '#e0b24f', roughness: 0.28, metalness: 0.75, emissive: '#6b4a10', emissiveIntensity: 0.35 });
  const dark = new MeshStandardMaterial({ color: '#5a3d0c', roughness: 0.5, metalness: 0.4 });
  const glassMat = new MeshBasicMaterial({ color: '#bfe8ff', transparent: true, opacity: 0.15, depthWrite: false });
  const shineMat = new MeshBasicMaterial({ color: '#ffffff', transparent: true, opacity: 0.75, depthWrite: false });
  const ring = new Mesh(new TorusGeometry(0.42, 0.05, 20, 72), gold);
  const glass = new Mesh(new CircleGeometry(0.4, 48), glassMat);
  glass.position.z = 0.004;
  const shine = new Mesh(new TorusGeometry(0.3, 0.014, 8, 40, Math.PI * 0.55), shineMat);
  shine.rotation.z = Math.PI * 0.62;
  shine.position.z = 0.03;
  const handle = new Mesh(new CylinderGeometry(0.055, 0.075, 0.8, 18), dark);
  handle.position.set(0.58, -0.58, 0);
  handle.rotation.z = Math.PI / 4;
  const grip = new Mesh(new CylinderGeometry(0.078, 0.078, 0.14, 18), gold);
  grip.position.set(0.3, -0.3, 0);
  grip.rotation.z = Math.PI / 4;
  lens.add(ring, glass, shine, handle, grip);
  lens.userData.dispose = () => {
    [ring, glass, shine, handle, grip].forEach((m) => m.geometry.dispose());
    [gold, dark, glassMat, shineMat].forEach((m) => m.dispose());
  };
  return lens;
}

export async function initShelfHero(stage, { reduce }) {
  const canvas = stage.querySelector('canvas');
  if (!canvas) return;
  await Promise.race([
    document.fonts.load('700 20px "DM Sans"').catch(() => null),
    new Promise((resolve) => setTimeout(resolve, 1200)),
  ]);

  const renderer = new WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'high-performance' });
  renderer.setClearColor(0x000000, 0);
  renderer.toneMapping = ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.1;
  const mobile = window.matchMedia('(max-width: 760px)').matches;
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, mobile ? 1.5 : 1.75));

  const scene = new Scene();
  const camera = new PerspectiveCamera(FOV, 1, 2.5, 40);

  scene.add(new HemisphereLight(0xcfeaff, 0x10324f, 0.95));
  const key = new DirectionalLight(0xfff0d6, 1.7);
  key.position.set(-3.5, 4.5, 7);
  scene.add(key);
  const rim = new PointLight(0x35b6f5, 18, 14, 1.5);
  rim.position.set(3.8, 1.6, 3.4);
  scene.add(rim);

  const rig = new Group();
  scene.add(rig);

  // Halo derrière l'étagère
  const dust = dustSprite();
  const halo = new Sprite(new SpriteMaterial({ map: dust, color: 0x4fc3ff, transparent: true, opacity: 0.4, depthWrite: false, blending: AdditiveBlending }));
  halo.scale.set(10, 8, 1);
  halo.position.set(0, 0, -2.2);
  rig.add(halo);

  // Étagère : fond, montants, planches
  const topY = BASE0 + (ROWS - 1) * ROW_GAP + 1.42;
  const frameH = topY - BASE0 + 0.2;
  const frameMid = BASE0 - 0.09 + frameH / 2;
  const boardMat = new MeshStandardMaterial({ color: '#0b2740', roughness: 0.5, metalness: 0.2 });
  const backMat = new MeshStandardMaterial({ color: '#06192b', roughness: 0.9, metalness: 0 });
  const trimMat = new MeshStandardMaterial({ color: '#e0b24f', roughness: 0.3, metalness: 0.7, emissive: '#6b4a10', emissiveIntensity: 0.3 });
  const boardDepth = DEPTH + 0.16;
  const fw = SHELF_W + 0.36;
  const back = new Mesh(new PlaneGeometry(fw, frameH), backMat);
  back.position.set(0, frameMid, -DEPTH / 2 - 0.03);
  rig.add(back);
  const unitBox = new BoxGeometry(1, 1, 1);
  const unitPlane = new PlaneGeometry(1, 1);
  const frameParts = [];
  const addBox = (mat, sx, sy, sz, x, y, z) => {
    const m = new Mesh(unitBox, mat);
    m.scale.set(sx, sy, sz);
    m.position.set(x, y, z);
    rig.add(m);
    frameParts.push(m);
    return m;
  };
  for (let r = 0; r <= ROWS; r += 1) {
    const y = r === ROWS ? topY : BASE0 + r * ROW_GAP;
    addBox(boardMat, fw, 0.09, boardDepth, 0, y - 0.045, 0);
    addBox(trimMat, fw, 0.026, 0.012, 0, y - 0.05, boardDepth / 2 + 0.004);
  }
  [-1, 1].forEach((s) => addBox(boardMat, 0.09, frameH, boardDepth, s * (SHELF_W / 2 + 0.225), frameMid, 0));

  // Volumes
  const rand = seeded(20261224);
  const goldMat = new MeshStandardMaterial({ color: '#e3b04b', roughness: 0.34, metalness: 0.6, emissive: '#6b4a10', emissiveIntensity: 0.3 });
  const creamMat = new MeshStandardMaterial({ color: '#efe6cf', roughness: 0.7 });
  const inkMat = new MeshStandardMaterial({ color: '#0c2a45', roughness: 0.7 });
  const books = [];
  const bookMats = [];
  for (let r = 0; r < ROWS; r += 1) {
    const specs = [];
    let used = 0;
    for (;;) {
      const w = 0.16 + rand() * 0.15;
      const gap = 0.012 + rand() * 0.016;
      if (used + w > SHELF_W - 0.16) break;
      specs.push({ w, gap, h: 0.92 + rand() * 0.28, d: DEPTH * (0.82 + rand() * 0.16), cover: COVERS[Math.floor(rand() * COVERS.length)], label: rand() < 0.72 });
      used += w + gap;
    }
    let x = -used / 2;
    specs.forEach((s) => {
      const cx = x + s.w / 2;
      x += s.w + s.gap;
      const light = s.cover === '#efe6cf' || s.cover === '#e8dcc0';
      const mat = new MeshStandardMaterial({ color: s.cover, roughness: 0.62, metalness: 0.04, emissive: '#e3b04b', emissiveIntensity: 0 });
      bookMats.push(mat);
      const g = new Group();
      const body = new Mesh(unitBox, mat);
      body.scale.set(s.w, s.h, s.d);
      body.position.y = s.h / 2;
      const spine = new Mesh(unitBox, mat);
      spine.scale.set(s.w * 0.86, s.h * 0.985, 0.04);
      spine.position.set(0, s.h / 2, s.d / 2 + 0.02);
      g.add(body, spine);
      const zf = s.d / 2 + 0.043;
      [0.84, 0.78, 0.14].forEach((f) => {
        const band = new Mesh(unitPlane, goldMat);
        band.scale.set(s.w * 0.9, f === 0.14 ? 0.05 : 0.026, 1);
        band.position.set(0, s.h * f, zf);
        g.add(band);
      });
      if (s.label) {
        const lab = new Mesh(unitPlane, light ? inkMat : creamMat);
        lab.scale.set(s.w * 0.6, s.h * 0.2, 1);
        lab.position.set(0, s.h * 0.5, zf);
        g.add(lab);
      }
      const base = BASE0 + r * ROW_GAP;
      g.position.set(cx, base, 0);
      rig.add(g);
      books.push({ g, mat, cx, base, w: s.w, h: s.h, d: s.d, out: 0, grow: reduce ? 1 : 0 });
    });
  }

  // Loupe, lumière de recherche et fiche
  const lensGroup = buildLens();
  const lensRoot = new Group();
  lensRoot.add(lensGroup);
  lensRoot.rotation.y = -YAW * 0.6;
  rig.add(lensRoot);
  const lensLight = new PointLight(0xffe2b0, 7, 4.2, 1.5);
  rig.add(lensLight);

  const cardMat = new SpriteMaterial({ map: cardTexture(), transparent: true, depthTest: false, opacity: 0 });
  const card = new Sprite(cardMat);
  card.scale.set(0.66, 0.85, 1);
  card.renderOrder = 20;
  rig.add(card);

  // Poussière
  const N = mobile ? 50 : 90;
  const dpos = new Float32Array(N * 3);
  const dseed = new Float32Array(N);
  for (let i = 0; i < N; i += 1) {
    dpos[i * 3] = (rand() - 0.5) * 7;
    dpos[i * 3 + 1] = (rand() - 0.5) * 4.4;
    dpos[i * 3 + 2] = -0.6 + rand() * 3.4;
    dseed[i] = rand() * 10;
  }
  const dgeo = new BufferGeometry();
  dgeo.setAttribute('position', new BufferAttribute(dpos, 3));
  const dmat = new PointsMaterial({ map: dust, color: 0xbfe8ff, size: 0.075, transparent: true, opacity: 0.6, depthWrite: false, blending: AdditiveBlending, sizeAttenuation: true });
  rig.add(new Points(dgeo, dmat));

  const lens = { x: SHELF_W / 2 + 1.6, y: 1.5, s: reduce ? 1 : 0 };
  const cardSt = { p: reduce ? 1 : 0, o: reduce ? 1 : 0, book: null };
  const pointer = { x: 0, y: 0, sx: 0, sy: 0 };
  let hot = null;
  let mode = 'auto';
  let time = 0;
  let autoCall = null;
  let lastPick = null;
  let lastPing = 0;
  let cardTl = null;
  let fit = { D: 10, offX: 0, offY: 0 };

  function centerOf(b) { return { x: b.cx, y: b.base + b.h * 0.5 }; }

  function pickUnderLens() {
    let best = null;
    let bd = Infinity;
    books.forEach((b) => {
      const dx = Math.abs(lens.x - b.cx);
      const dy = Math.abs(lens.y - (b.base + b.h * 0.5));
      if (dx <= b.w * 0.5 + 0.02 && dy <= b.h * 0.5 + 0.12) {
        const d = dx + dy * 0.3;
        if (d < bd) { bd = d; best = b; }
      }
    });
    return best;
  }

  function spawnCard(b) {
    if (cardTl) cardTl.kill();
    cardSt.book = b;
    cardSt.p = 0;
    cardSt.o = 0;
    cardTl = gsap.timeline();
    cardTl
      .to(cardSt, { p: 1, duration: 1.1, ease: 'power3.out' }, 0)
      .to(cardSt, { o: 1, duration: 0.3, ease: 'power1.out' }, 0)
      .to(cardSt, { o: 0, duration: 0.6, ease: 'power1.in' }, 2.6);
  }

  function autoStep() {
    if (mode !== 'auto') return;
    let b;
    do { b = books[Math.floor(Math.random() * books.length)]; } while (b === lastPick && books.length > 1);
    lastPick = b;
    const c = centerOf(b);
    gsap.to(lens, {
      x: c.x, y: c.y, duration: 1.3, ease: 'power2.inOut',
      onComplete: () => { autoCall = gsap.delayedCall(3.1, autoStep); },
    });
  }

  const ray = new Raycaster();
  const plane = new Plane();
  const ndc = new Vector2();
  const nrm = new Vector3();
  const pt = new Vector3();
  const hit = new Vector3();
  function toLocal(nx, ny) {
    rig.updateMatrixWorld(true);
    ndc.set(nx, ny);
    ray.setFromCamera(ndc, camera);
    nrm.set(0, 0, 1).transformDirection(rig.matrixWorld);
    pt.set(0, 0, LENS_Z).applyMatrix4(rig.matrixWorld);
    plane.setFromNormalAndCoplanarPoint(nrm, pt);
    if (!ray.ray.intersectPlane(plane, hit)) return null;
    return rig.worldToLocal(hit);
  }

  function layout() {
    const w = stage.clientWidth;
    const h = stage.clientHeight;
    if (!w || !h) return;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    const wide = camera.aspect > 1.15;
    const tanH = Math.tan(MathUtils.degToRad(FOV / 2));
    const bw = SHELF_W * Math.cos(YAW) + DEPTH * Math.sin(YAW) + 1.2;
    const bh = 3.45;
    let zoneTop = 64;
    let zoneH = h;
    if (!wide) {
      const copy = stage.querySelector('.bk-hero-copy');
      const copyTop = copy ? copy.getBoundingClientRect().top - stage.getBoundingClientRect().top : h * 0.5;
      zoneH = Math.max(copyTop - zoneTop - 10, 150);
    }
    const widthFrac = wide ? 0.52 : 0.97;
    const heightFrac = wide ? 0.68 : (zoneH * 0.94) / h;
    const D = Math.max(bw / (2 * widthFrac * tanH * camera.aspect), bh / (2 * heightFrac * tanH));
    fit = { D, offX: wide ? -0.23 * w : 0, offY: wide ? -0.045 * h : h / 2 - (zoneTop + zoneH / 2) };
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
    rig.rotation.y = YAW + pointer.sx * 0.09 + Math.sin(time * 0.35) * 0.018;
    rig.rotation.x = 0.05 - pointer.sy * 0.05;
    rig.position.y = Math.sin(time * 0.8) * 0.035;

    const under = lens.s > 0.85 ? pickUnderLens() : null;
    if (under !== hot) {
      hot = under;
      if (hot && !reduce) spawnCard(hot);
    }
    const k = Math.min(1, dt * 8);
    books.forEach((b) => {
      b.out += ((b === hot ? 1 : 0) - b.out) * (dt === 0 ? 1 : k);
      b.g.scale.y = Math.max(0.001, b.grow);
      b.g.position.z = b.out * 0.62;
      b.g.position.y = b.base + b.out * 0.05;
      b.g.rotation.y = -b.out * 0.09;
      b.mat.emissiveIntensity = b.out * 0.34;
    });

    const bob = Math.sin(time * 1.5) * 0.02;
    lensRoot.position.set(lens.x, lens.y + bob, LENS_Z);
    lensRoot.scale.setScalar(Math.max(0.001, lens.s));
    lensRoot.rotation.z = Math.sin(time * 0.9) * 0.05;
    lensLight.position.set(lens.x - 0.1, lens.y + 0.15, LENS_Z + 0.55);
    lensLight.intensity = 7 * lens.s;

    const cb = cardSt.book;
    card.visible = !!cb && cardSt.o > 0.001;
    if (card.visible) {
      const e = cardSt.p;
      card.position.set(cb.cx + 0.2 * e, Math.min(cb.base + cb.h * 0.55 + 0.35 + 0.7 * e, topY - 0.55), FRONT + 0.8 + 0.5 * e);
      cardMat.opacity = cardSt.o;
      cardMat.rotation = -0.12 + 0.07 * e;
      card.scale.setScalar(0.55 + 0.45 * Math.min(1, e * 1.3));
    }

    const pos = dgeo.attributes.position;
    for (let i = 0; i < N; i += 1) {
      pos.array[i * 3 + 1] += dt * 0.07;
      pos.array[i * 3] += Math.sin(time * 0.5 + dseed[i]) * dt * 0.02;
      if (pos.array[i * 3 + 1] > 2.3) pos.array[i * 3 + 1] = -2.3;
    }
    pos.needsUpdate = true;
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

  const lensX = gsap.quickTo(lens, 'x', { duration: 0.35, ease: 'power3' });
  const lensY = gsap.quickTo(lens, 'y', { duration: 0.35, ease: 'power3' });
  const limitX = SHELF_W / 2 - 0.1;
  const yMin = BASE0 + 0.3;
  const yMax = BASE0 + (ROWS - 1) * ROW_GAP + 1.0;

  stage.addEventListener('pointermove', (event) => {
    const r = stage.getBoundingClientRect();
    pointer.x = ((event.clientX - r.left) / r.width) * 2 - 1;
    pointer.y = -(((event.clientY - r.top) / r.height) * 2 - 1);
    if (reduce || event.pointerType === 'touch' || lens.s < 0.85) return;
    if (mode !== 'pointer') {
      mode = 'pointer';
      if (autoCall) autoCall.kill();
      gsap.killTweensOf(lens);
    }
    const p = toLocal(pointer.x, pointer.y);
    if (p) {
      lensX(MathUtils.clamp(p.x, -limitX, limitX));
      lensY(MathUtils.clamp(p.y, yMin, yMax));
    }
  });
  stage.addEventListener('pointerleave', () => {
    pointer.x = 0;
    pointer.y = 0;
    if (mode === 'pointer') {
      mode = 'auto';
      if (autoCall) autoCall.kill();
      autoCall = gsap.delayedCall(1.2, autoStep);
    }
  });

  // La recherche relance la loupe sur un autre volume.
  const ping = () => {
    const now = performance.now();
    if (reduce || mode !== 'auto' || lens.s < 0.85 || now - lastPing < 900) return;
    lastPing = now;
    if (autoCall) autoCall.kill();
    gsap.killTweensOf(lens);
    autoStep();
  };
  const field = document.getElementById('rechercheMemoire');
  if (field) {
    field.addEventListener('input', ping);
    field.addEventListener('focus', ping);
  }

  if ('IntersectionObserver' in window) {
    new IntersectionObserver((entries) => {
      visible = entries[0].isIntersecting;
      if (visible) start(); else stop();
    }, { rootMargin: '80px 0px' }).observe(stage);
  }
  document.addEventListener('visibilitychange', () => { if (document.hidden) stop(); else start(); });

  new ResizeObserver(layout).observe(stage);
  stage.classList.add('shelfhero--rendered');
  layout();

  if (reduce) {
    // Mouvement réduit : une seule image, loupe posée sur un volume avec sa fiche.
    const target = books[Math.floor(books.length * 0.3)];
    const c = centerOf(target);
    lens.x = c.x;
    lens.y = c.y;
    Object.assign(cardSt, { book: target, p: 1, o: 1 });
    renderOnce();
    canvas.classList.add('is-ready');
    return;
  }

  applyState(0);
  renderer.render(scene, camera);
  canvas.classList.add('is-ready');
  const intro = gsap.timeline({ delay: 0.25 });
  intro
    .to(books, { grow: 1, duration: 0.95, ease: 'back.out(1.5)', stagger: { each: 0.03, from: 'random' } }, 0)
    .to(lens, { s: 1, duration: 0.9, ease: 'back.out(1.7)' }, 1.0)
    .to(lens, { x: 0, y: BASE0 + ROW_GAP + 0.55, duration: 1.5, ease: 'power3.out' }, 1.0)
    .add(() => { autoCall = gsap.delayedCall(0.8, autoStep); }, 2.6);
  start();
  stage.addEventListener('shelfhero:dispose', () => {
    if (autoCall) autoCall.kill();
    if (cardTl) cardTl.kill();
    gsap.killTweensOf(lens);
    stop();
    unitBox.dispose();
    unitPlane.dispose();
    back.geometry.dispose();
    dgeo.dispose();
    [boardMat, backMat, trimMat, goldMat, creamMat, inkMat, dmat, cardMat].forEach((m) => m.dispose());
    bookMats.forEach((m) => m.dispose());
    cardMat.map.dispose();
    lensGroup.userData.dispose();
    renderer.dispose();
  }, { once: true });
}
