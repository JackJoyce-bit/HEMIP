// Scène « L'excellence HEMIP » : toque de diplômé et objets des filières, pilotée par le scroll (GSAP ScrollTrigger).
import {
  WebGLRenderer, Scene, PerspectiveCamera, PMREMGenerator, ACESFilmicToneMapping, PCFShadowMap, SRGBColorSpace,
  CanvasTexture, DirectionalLight, PointLight, HemisphereLight, Group, Mesh, PlaneGeometry, ShadowMaterial,
  BufferGeometry, BufferAttribute, Points, PointsMaterial, AdditiveBlending, MathUtils, Vector3,
} from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { buildCap, buildGear, buildNetwork, buildBook, buildFlask } from './objects.js';

gsap.registerPlugin(ScrollTrigger);

function backdropTexture() {
  const c = document.createElement('canvas');
  c.width = 512; c.height = 512;
  const g = c.getContext('2d');
  const grad = g.createRadialGradient(330, 230, 20, 330, 230, 520);
  grad.addColorStop(0, '#13527f');
  grad.addColorStop(0.38, '#0a2a47');
  grad.addColorStop(1, '#040f1b');
  g.fillStyle = grad;
  g.fillRect(0, 0, 512, 512);
  const t = new CanvasTexture(c);
  t.colorSpace = SRGBColorSpace;
  return t;
}

function dustSprite() {
  const c = document.createElement('canvas');
  c.width = c.height = 64;
  const g = c.getContext('2d');
  const grad = g.createRadialGradient(32, 32, 0, 32, 32, 32);
  grad.addColorStop(0, 'rgba(255,255,255,1)');
  grad.addColorStop(0.35, 'rgba(255,255,255,0.35)');
  grad.addColorStop(1, 'rgba(255,255,255,0)');
  g.fillStyle = grad;
  g.fillRect(0, 0, 64, 64);
  return new CanvasTexture(c);
}

export function initShowcase(section, { reduce }) {
  const stage = section.querySelector('.showcase-stage');
  const canvas = section.querySelector('.showcase-canvas');
  const steps = Array.from(section.querySelectorAll('.showcase-step'));
  const meter = section.querySelector('.showcase-meter span');
  if (!stage || !canvas) return;

  const small = window.innerWidth < 900;
  let renderer;
  try {
    renderer = new WebGLRenderer({ canvas, antialias: true, powerPreference: 'high-performance' });
  } catch (e) {
    section.classList.add('showcase--static');
    return;
  }
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, small ? 1.25 : 1.75));
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = PCFShadowMap;
  renderer.toneMapping = ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.08;

  const scene = new Scene();
  scene.background = backdropTexture();
  const pmrem = new PMREMGenerator(renderer);
  scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
  scene.environmentIntensity = 0.62;

  const camera = new PerspectiveCamera(32, 1, 0.1, 80);

  // Éclairage : clé chaude de face, contre-jour bleu HEMIP, touche rouge basse.
  const key = new DirectionalLight(0xffffff, 2.6);
  key.position.set(-4.5, 6.5, 5.5);
  key.castShadow = true;
  key.shadow.mapSize.set(small ? 1024 : 2048, small ? 1024 : 2048);
  key.shadow.camera.near = 0.5;
  key.shadow.camera.far = 30;
  key.shadow.camera.left = -8; key.shadow.camera.right = 8;
  key.shadow.camera.top = 8; key.shadow.camera.bottom = -8;
  key.shadow.bias = -0.0004;
  key.shadow.normalBias = 0.025;
  scene.add(key);
  const rim = new DirectionalLight(0x23a8eb, 3.4);
  rim.position.set(5, 3.5, -5);
  scene.add(rim);
  const kicker = new PointLight(0xd12c25, 16, 14, 2);
  kicker.position.set(-4.2, -1.2, 2.8);
  scene.add(kicker);
  scene.add(new HemisphereLight(0x9fd8ff, 0x061423, 0.4));

  const root = new Group();
  scene.add(root);

  const floor = new Mesh(new PlaneGeometry(40, 40), new ShadowMaterial({ opacity: 0.5 }));
  floor.rotation.x = -Math.PI / 2;
  floor.position.y = -2.45;
  floor.receiveShadow = true;
  root.add(floor);

  // Toque
  const capWrap = new Group();
  const cap = buildCap();
  capWrap.add(cap);
  root.add(capWrap);
  const tassel = cap.userData.tassel;

  // Anneau d'objets
  const ring = new Group();
  ring.rotation.x = 0.28;
  root.add(ring);

  const RING_R = 2.85;
  const defs = [
    { key: 'book', obj: buildBook(), angle: 215, scale: 1.05, y: 0.15, spin: 0.15 },
    { key: 'gear', obj: buildGear(), angle: 325, scale: 0.8, y: -0.1, spin: 0.55 },
    { key: 'network', obj: buildNetwork(), angle: 85, scale: 0.95, y: 0.3, spin: 0.3 },
    { key: 'flask', obj: buildFlask({ transmission: !small }), angle: 145, scale: 0.9, y: 0.05, spin: 0.1 },
  ];
  const slots = defs.map((d, i) => {
    const slot = new Group();
    const float = new Group();
    float.add(d.obj);
    slot.add(float);
    const rad = MathUtils.degToRad(d.angle);
    d.target = new Vector3(Math.cos(rad) * RING_R, d.y, Math.sin(rad) * RING_R);
    slot.position.copy(d.target);
    slot.scale.setScalar(d.scale);
    ring.add(slot);
    return { ...d, slot, float, phase: i * 1.7 };
  });

  // Poussière lumineuse
  const DUST = small ? 90 : 190;
  const dustPos = new Float32Array(DUST * 3);
  for (let i = 0; i < DUST; i += 1) {
    dustPos[i * 3] = (Math.random() - 0.5) * 14;
    dustPos[i * 3 + 1] = (Math.random() - 0.5) * 8;
    dustPos[i * 3 + 2] = (Math.random() - 0.5) * 8;
  }
  const dustGeo = new BufferGeometry();
  dustGeo.setAttribute('position', new BufferAttribute(dustPos, 3));
  const dust = new Points(dustGeo, new PointsMaterial({
    map: dustSprite(), size: 0.09, sizeAttenuation: true, color: 0xcfefff, transparent: true, opacity: 0.55,
    depthWrite: false, blending: AdditiveBlending,
  }));
  root.add(dust);

  // État animé par GSAP
  const state = { ringTurn: 0, camZ: 14.5, camY: 2.2, lookY: -0.1, tossPivot: 0 };
  const pointer = { x: 0, y: 0, sx: 0, sy: 0 };

  function layout() {
    const w = stage.clientWidth;
    const h = stage.clientHeight;
    if (!w || !h) return;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    const wide = camera.aspect > 1.15;
    const visH = 2 * Math.tan(MathUtils.degToRad(camera.fov / 2)) * 12.5;
    const visW = visH * camera.aspect;
    if (wide) {
      const s = Math.min(visH / 6.4, (visW * 0.52) / 8.4);
      root.scale.setScalar(s);
      root.position.set(visW * 0.2, 0, 0);
    } else {
      const s = Math.min(visW / 8.2, (visH * 0.5) / 6);
      root.scale.setScalar(s);
      root.position.set(0, visH * 0.2, 0);
    }
    if (reduce) renderOnce();
  }

  function applyCamera() {
    camera.position.set(pointer.sx * 1.1, state.camY + pointer.sy * 0.6 + (camera.aspect < 1.15 ? 2.8 : 0), state.camZ);
    camera.lookAt(0, state.lookY, 0);
  }

  // Timeline pilotée par le scroll
  const tl = gsap.timeline({ paused: true, defaults: { ease: 'power2.inOut' } });
  tl.fromTo(capWrap.position, { y: -3.4 }, { y: 0, duration: 2, ease: 'power3.out' }, 0)
    .fromTo(capWrap.scale, { x: 0.5, y: 0.5, z: 0.5 }, { x: 1, y: 1, z: 1, duration: 2, ease: 'power3.out' }, 0)
    .fromTo(capWrap.rotation, { y: -1.8 }, { y: 0.55, duration: 4 }, 0)
    .to(state, { camZ: 12.4, camY: 1.4, duration: 3 }, 0);

  const arrivals = { book: 2.2, network: 4.2, gear: 4.7, flask: 6.8 };
  slots.forEach((s, i) => {
    const t0 = arrivals[s.key];
    const from = s.target.clone().multiplyScalar(2.6).add(new Vector3(0, -3.2 + i * 0.6, 4.5));
    tl.fromTo(s.slot.position, { x: from.x, y: from.y, z: from.z }, { x: s.target.x, y: s.target.y, z: s.target.z, duration: 2.1, ease: 'power3.out' }, t0)
      .fromTo(s.slot.scale, { x: 0.001, y: 0.001, z: 0.001 }, { x: s.scale, y: s.scale, z: s.scale, duration: 1.8, ease: 'back.out(1.35)' }, t0)
      .fromTo(s.float.rotation, { x: 1.6, z: -1.2 }, { x: 0, z: 0, duration: 2.2, ease: 'power3.out' }, t0);
  });

  tl.to(state, { ringTurn: Math.PI * 1.15, duration: 10, ease: 'none' }, 0)
    .to(state, { camZ: 13, camY: 1.1, duration: 2.5 }, 6.5)
    // Lancer de toque
    .to(capWrap.position, { y: 1.6, duration: 1.6, ease: 'power2.out' }, 8.4)
    .to(capWrap.rotation, { x: 0.55, z: -0.32, duration: 1.6, ease: 'power2.out' }, 8.4);

  function updateSteps(p) {
    const index = p < 0.2 ? -1 : p < 0.46 ? 0 : p < 0.74 ? 1 : 2;
    steps.forEach((el, i) => el.classList.toggle('is-active', i === index));
    section.classList.toggle('showcase--intro', index === -1);
    if (meter) meter.style.transform = `scaleY(${MathUtils.clamp(p, 0, 1).toFixed(3)})`;
  }

  // Boucle de rendu (uniquement quand la scène est visible)
  let visible = true;
  let running = false;
  let raf = 0;
  let last = performance.now();
  let time = 0;
  let prevCapY = 0;
  let swing = 0;
  let swingVel = 0;

  function animate(dt) {
    time += dt;
    pointer.sx += (pointer.x - pointer.sx) * Math.min(dt * 3, 1);
    pointer.sy += (pointer.y - pointer.sy) * Math.min(dt * 3, 1);
    applyCamera();

    ring.rotation.y = time * 0.1 + state.ringTurn;
    slots.forEach((s) => {
      s.float.position.y = Math.sin(time * 0.9 + s.phase) * 0.12;
      s.obj.rotation.y += dt * s.spin;
      if (s.key === 'gear') s.obj.userData.spin.rotation.z += dt * 0.4;
    });
    // Cap : flottement et légère rotation continue + pompon qui oscille avec l'inertie
    cap.position.y = Math.sin(time * 0.8) * 0.06;
    cap.rotation.y = Math.sin(time * 0.35) * 0.12;
    const vy = dt > 0 ? (capWrap.position.y - prevCapY) / dt : 0;
    prevCapY = capWrap.position.y;
    const target = MathUtils.clamp(-vy * 0.09, -0.6, 0.6) + Math.sin(time * 1.9) * 0.06;
    swingVel += (target - swing) * 26 * dt;
    swingVel *= Math.pow(0.04, dt);
    swing += swingVel * dt * 6;
    tassel.rotation.x = swing;
    tassel.rotation.z = -swing * 0.6;

    const arr = dust.geometry.attributes.position;
    for (let i = 0; i < DUST; i += 1) {
      arr.array[i * 3 + 1] += dt * 0.12;
      if (arr.array[i * 3 + 1] > 4) arr.array[i * 3 + 1] = -4;
    }
    arr.needsUpdate = true;
  }

  function renderOnce() {
    applyCamera();
    renderer.render(scene, camera);
  }

  function frame(now) {
    raf = requestAnimationFrame(frame);
    const dt = Math.min((now - last) / 1000, 0.05);
    last = now;
    animate(dt);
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
    }, { rootMargin: '120px 0px' }).observe(section);
  }
  document.addEventListener('visibilitychange', () => { if (document.hidden) stop(); else start(); });

  section.classList.add('showcase--rendered');

  if (reduce) {
    // Mouvement réduit : scène assemblée, une seule image, texte entièrement visible.
    section.classList.add('showcase--static');
    tl.progress(0.86);
    new ResizeObserver(layout).observe(stage);
    layout();
    renderOnce();
    return;
  }

  section.classList.add('showcase--3d');
  new ResizeObserver(layout).observe(stage);
  layout();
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
  ScrollTrigger.refresh();
  start();
}
