// Scène de la page FAQ : un grand point d'interrogation entouré d'une bulle par question.
// Quand une question s'ouvre, sa bulle se retourne et passe de « ? » à « ✓ ». Décoratif : canvas masqué aux lecteurs d'écran.
import {
  WebGLRenderer, Scene, PerspectiveCamera, Group, Mesh, SphereGeometry, TubeGeometry, CatmullRomCurve3, RingGeometry,
  ExtrudeGeometry, Shape, PlaneGeometry, EdgesGeometry, LineSegments, LineBasicMaterial, MeshStandardMaterial,
  MeshPhysicalMaterial, MeshBasicMaterial, BufferGeometry, BufferAttribute, Points, PointsMaterial, CanvasTexture,
  SRGBColorSpace, DoubleSide, Color, Vector3, DirectionalLight, HemisphereLight, MathUtils,
} from 'three';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { dustSprite, seeded } from './scene-utils.js';

gsap.registerPlugin(ScrollTrigger);

const BLUE = new Color('#23a8eb');
const NAVY = new Color('#0f4a73');
const NAVY_GLOW = new Color('#0a3b5e');
const ICE = new Color('#bfe8fb');
const MAX_BUBBLES = 9;
const ORBIT = 2.7; // rayon de référence (unités) mis à l'échelle sur l'écran

function glyphTexture(char) {
  const c = document.createElement('canvas');
  c.width = c.height = 256;
  const g = c.getContext('2d');
  g.clearRect(0, 0, 256, 256);
  g.fillStyle = '#ffffff';
  g.font = '700 190px "DM Sans", "Segoe UI", Arial, sans-serif';
  g.textAlign = 'center';
  g.textBaseline = 'middle';
  g.fillText(char, 128, 138);
  const t = new CanvasTexture(c);
  t.colorSpace = SRGBColorSpace;
  t.anisotropy = 4;
  return t;
}

function bubbleShape() {
  const w = 1.1;
  const h = 0.74;
  const r = 0.2;
  const s = new Shape();
  s.moveTo(-w / 2 + r, -h / 2);
  s.lineTo(-0.38, -h / 2);
  s.lineTo(-0.46, -h / 2 - 0.24);
  s.lineTo(-0.08, -h / 2);
  s.lineTo(w / 2 - r, -h / 2);
  s.absarc(w / 2 - r, -h / 2 + r, r, -Math.PI / 2, 0, false);
  s.lineTo(w / 2, h / 2 - r);
  s.absarc(w / 2 - r, h / 2 - r, r, 0, Math.PI / 2, false);
  s.lineTo(-w / 2 + r, h / 2);
  s.absarc(-w / 2 + r, h / 2 - r, r, Math.PI / 2, Math.PI, false);
  s.lineTo(-w / 2, -h / 2 + r);
  s.absarc(-w / 2 + r, -h / 2 + r, r, Math.PI, Math.PI * 1.5, false);
  return s;
}

// Le « ? » : une courbe tubulaire (crochet + tige) et un point.
function buildQuestionMark() {
  const g = new Group();
  const pts = [];
  for (let deg = 205; deg >= -40; deg -= 15) {
    const a = MathUtils.degToRad(deg);
    pts.push(new Vector3(Math.cos(a) * 0.6, 0.75 + Math.sin(a) * 0.6, 0));
  }
  pts.push(new Vector3(0.2, 0.08, 0), new Vector3(0.01, -0.12, 0), new Vector3(0, -0.36, 0));
  const curve = new CatmullRomCurve3(pts, false, 'centripetal');
  const mat = new MeshPhysicalMaterial({
    color: BLUE, roughness: 0.24, metalness: 0.05, clearcoat: 1, clearcoatRoughness: 0.12,
    emissive: new Color('#0a6fa5'), emissiveIntensity: 0.45,
  });
  const tube = new Mesh(new TubeGeometry(curve, 160, 0.155, 24, false), mat);
  g.add(tube);
  const capGeo = new SphereGeometry(0.155, 24, 16);
  const capA = new Mesh(capGeo, mat);
  capA.position.copy(pts[0]);
  const capB = new Mesh(capGeo, mat);
  capB.position.copy(pts[pts.length - 1]);
  const dot = new Mesh(new SphereGeometry(0.2, 32, 24), mat);
  dot.position.set(0, -0.86, 0);
  g.add(capA, capB, dot);
  g.position.y = -0.2;
  return { group: g, mat };
}

export function initFaqScene(hero, { reduce }) {
  const canvas = hero.querySelector('.faq-canvas');
  if (!canvas) return;

  let renderer;
  try {
    renderer = new WebGLRenderer({ canvas, alpha: true, antialias: true, powerPreference: 'high-performance' });
  } catch (e) {
    return;
  }
  renderer.setClearColor(0x000000, 0);
  const small = window.innerWidth < 800;
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, small ? 1.5 : 2));

  const scene = new Scene();
  const FOV = 30;
  const CAM_Z = 9;
  const camera = new PerspectiveCamera(FOV, 1, 0.1, 60);
  camera.position.set(0, 0, CAM_Z);

  const key = new DirectionalLight(0xdff1ff, 2.6);
  key.position.set(-3, 4, 6);
  scene.add(key);
  const rim = new DirectionalLight(0x23a8eb, 2.4);
  rim.position.set(4, 1, -3);
  scene.add(rim);
  scene.add(new HemisphereLight(0x7fd0f7, 0x050f1b, 0.7));

  const root = new Group();
  scene.add(root);
  const float = new Group();
  root.add(float);

  const q = buildQuestionMark();
  float.add(q.group);
  const qHolder = q.group;

  // Une bulle par question (9 au plus), orbitant autour du « ? »
  const items = Array.from(document.querySelectorAll('.faq-item')).slice(0, MAX_BUBBLES);
  const count = Math.max(items.length, 6);
  const rnd = seeded(2024);
  const bodyGeo = new ExtrudeGeometry(bubbleShape(), {
    depth: 0.1, bevelEnabled: true, bevelThickness: 0.025, bevelSize: 0.025, bevelSegments: 2, curveSegments: 14,
  });
  bodyGeo.translate(0, 0, -0.05);
  const edgeGeo = new EdgesGeometry(bodyGeo, 40);
  const glyphGeo = new PlaneGeometry(0.5, 0.5);
  const texQ = glyphTexture('?');
  const texOk = glyphTexture('✓');

  const bubbles = [];
  for (let i = 0; i < count; i += 1) {
    const grp = new Group();
    const mat = new MeshStandardMaterial({
      color: NAVY.clone(), roughness: 0.35, metalness: 0.15, emissive: NAVY_GLOW.clone(), emissiveIntensity: 0.55,
    });
    const body = new Mesh(bodyGeo, mat);
    const edges = new LineSegments(edgeGeo, new LineBasicMaterial({ color: ICE, transparent: true, opacity: 0.55 }));
    const front = new Mesh(glyphGeo, new MeshBasicMaterial({ map: texQ, transparent: true, depthWrite: false }));
    front.position.set(0, 0, 0.08);
    const back = new Mesh(glyphGeo, new MeshBasicMaterial({ map: texOk, transparent: true, depthWrite: false }));
    back.position.set(0, 0, -0.08);
    back.rotation.y = Math.PI;
    grp.add(body, edges, front, back);
    float.add(grp);
    const tier = i % 3;
    bubbles.push({
      grp, mat, item: items[i] || null,
      angle: (i / count) * Math.PI * 2 + rnd() * 0.3,
      radius: 2.05 + tier * 0.38 + rnd() * 0.15,
      y: ((i * 5) % 7 - 3) * 0.3 + (rnd() - 0.5) * 0.2,
      speed: 0.1 + tier * 0.035,
      size: 0.78 + rnd() * 0.3,
      phase: rnd() * 6.28,
      flip: 0, pop: 0, ans: 0, born: 0,
    });
  }

  // Poussière lumineuse
  const dustCount = small ? 60 : 110;
  const dp = new Float32Array(dustCount * 3);
  for (let i = 0; i < dustCount; i += 1) {
    dp[i * 3] = (rnd() - 0.5) * 9;
    dp[i * 3 + 1] = (rnd() - 0.5) * 5.5;
    dp[i * 3 + 2] = -1.5 - rnd() * 3;
  }
  const dustGeo = new BufferGeometry();
  dustGeo.setAttribute('position', new BufferAttribute(dp, 3));
  const dust = new Points(dustGeo, new PointsMaterial({
    map: dustSprite(), size: 0.12, transparent: true, opacity: 0.55, depthWrite: false, color: ICE,
  }));
  float.add(dust);

  // Onde émise quand une réponse s'ouvre
  const ring = new Mesh(
    new RingGeometry(0.96, 1, 96),
    new MeshBasicMaterial({ color: BLUE, transparent: true, opacity: 0, side: DoubleSide, depthWrite: false }),
  );
  ring.position.z = -0.2;
  float.add(ring);

  const state = { intro: reduce ? 1 : 0, scroll: 0, qpulse: 0, ringS: 1, ringO: 0 };
  const pointer = { x: 0, y: 0, sx: 0, sy: 0 };
  let time = 0;
  let layoutScale = 1;

  function applyState() {
    const intro = state.intro;
    const ease = 1 - (1 - intro) ** 3;
    root.scale.setScalar(layoutScale * (0.55 + 0.45 * ease));
    float.position.y = Math.sin(time * 0.9) * 0.09 + state.scroll * 0.6;
    qHolder.rotation.y = (1 - ease) * Math.PI * 1.4 + Math.sin(time * 0.55) * 0.32 + pointer.sx * 0.5;
    qHolder.rotation.x = -pointer.sy * 0.18 + Math.sin(time * 0.4) * 0.04;
    qHolder.scale.setScalar(ease * (1 + state.qpulse * 0.07));
    float.rotation.x = state.scroll * -0.25;

    bubbles.forEach((b, i) => {
      const local = MathUtils.clamp((intro - i * 0.05) / 0.6, 0, 1);
      const e = 1 - (1 - local) ** 3;
      const a = b.angle + time * b.speed;
      const spread = 1 + state.scroll * 0.55;
      b.grp.position.set(
        Math.cos(a) * b.radius * spread,
        b.y + Math.sin(time * 0.8 + b.phase) * 0.07,
        Math.sin(a) * b.radius * 0.6,
      );
      b.grp.rotation.y = b.flip * Math.PI + Math.sin(time * 0.6 + b.phase) * 0.12 + pointer.sx * 0.2;
      b.grp.rotation.x = -pointer.sy * 0.1;
      b.grp.rotation.z = Math.sin(time * 0.5 + b.phase) * 0.05;
      const sc = b.size * e * (1 + 0.32 * Math.sin(Math.PI * b.pop));
      b.grp.scale.setScalar(Math.max(sc, 0.0001));
      b.mat.color.copy(NAVY).lerp(BLUE, b.ans);
      b.mat.emissiveIntensity = 0.55 + b.ans * 0.5;
    });
    dust.position.x = pointer.sx * -0.25;
    ring.scale.setScalar(state.ringS);
    ring.material.opacity = state.ringO;
  }

  // Une question s'ouvre ou se ferme : sa bulle se retourne.
  function setAnswered(index, open, animate) {
    const b = bubbles[index];
    if (!b) return;
    const target = open ? 1 : 0;
    if (!animate || reduce) {
      b.flip = target; b.ans = target; b.pop = 0;
      if (reduce && animate && typeof renderOnce === 'function') renderOnce();
      return;
    }
    gsap.to(b, { flip: target, ans: target, duration: 0.9, ease: 'back.out(1.5)' });
    gsap.fromTo(b, { pop: 0 }, { pop: 1, duration: 0.7, ease: 'none', overwrite: false });
    if (open) {
      gsap.fromTo(state, { qpulse: 0 }, { qpulse: 1, duration: 0.5, ease: 'power2.out', yoyo: true, repeat: 1 });
      gsap.fromTo(state, { ringS: 0.5, ringO: 0.6 }, { ringS: 3.6, ringO: 0, duration: 1.4, ease: 'power1.out' });
    }
  }

  items.forEach((item, i) => {
    setAnswered(i, item.open, false);
    item.addEventListener('toggle', () => setAnswered(i, item.open, true));
  });

  function layout() {
    const w = hero.clientWidth;
    const h = hero.clientHeight;
    if (!w || !h) return;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    const worldPerPx = (2 * Math.tan(MathUtils.degToRad(FOV / 2)) * CAM_Z) / h;
    const wide = w >= 900;
    const radiusPx = wide ? Math.min(h * 0.46, w * 0.2) : Math.min(w * 0.44, h * 0.2);
    const cx = wide ? w * 0.76 : w * 0.5;
    const cy = wide ? h * 0.5 : h * 0.79;
    layoutScale = (radiusPx * worldPerPx) / ORBIT;
    root.position.set((cx - w / 2) * worldPerPx, -(cy - h / 2) * worldPerPx, 0);
    if (!running) renderOnce();
  }

  if (!reduce) {
    gsap.to(state, { intro: 1, duration: 2.4, ease: 'power3.out', delay: 0.2 });
    ScrollTrigger.create({
      trigger: hero, start: 'top top', end: 'bottom top', scrub: 0.6,
      onUpdate: (self) => { state.scroll = self.progress; },
    });
  }

  let visible = true;
  let running = false;
  let raf = 0;
  let last = performance.now();

  function frame(now) {
    raf = requestAnimationFrame(frame);
    const dt = Math.min((now - last) / 1000, 0.05);
    last = now;
    time += dt;
    pointer.sx += (pointer.x - pointer.sx) * Math.min(dt * 2.5, 1);
    pointer.sy += (pointer.y - pointer.sy) * Math.min(dt * 2.5, 1);
    applyState();
    renderer.render(scene, camera);
  }

  function renderOnce() {
    applyState();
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

  hero.addEventListener('pointermove', (event) => {
    const r = hero.getBoundingClientRect();
    pointer.x = ((event.clientX - r.left) / r.width) * 2 - 1;
    pointer.y = -(((event.clientY - r.top) / r.height) * 2 - 1);
  });
  hero.addEventListener('pointerleave', () => { pointer.x = 0; pointer.y = 0; });

  if ('IntersectionObserver' in window) {
    new IntersectionObserver((entries) => {
      visible = entries[0].isIntersecting;
      if (visible) start(); else stop();
    }, { rootMargin: '80px 0px' }).observe(hero);
  }
  document.addEventListener('visibilitychange', () => { if (document.hidden) stop(); else start(); });

  hero.classList.add('faq-scene--rendered');
  new ResizeObserver(layout).observe(hero);
  layout();

  if (reduce) {
    renderOnce();
    return;
  }
  start();
}
