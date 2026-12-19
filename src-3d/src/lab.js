// Scène « De l'os à la poudre » (page Réalisations) : four, refroidissement, broyeur à boulets, pot de poudre.
// Pilotée par le scroll (GSAP ScrollTrigger). Les faits affichés viennent du dossier : 25 kg d'os frais,
// pyrolyse entre 450 et 900 °C dans un four électrique, broyeur à boulets, 10 kg de poudre finale.
import {
  WebGLRenderer, Scene, PerspectiveCamera, PMREMGenerator, ACESFilmicToneMapping, PCFShadowMap,
  DirectionalLight, PointLight, HemisphereLight, Group, Mesh, PlaneGeometry, ShadowMaterial,
  CylinderGeometry, CapsuleGeometry, SphereGeometry, TorusGeometry, LatheGeometry, BoxGeometry,
  MeshStandardMaterial, MeshPhysicalMaterial, BufferGeometry, BufferAttribute, Points, PointsMaterial,
  AdditiveBlending, MathUtils, Vector2, Color, DoubleSide,
} from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { backdropTexture, dustSprite, seeded } from './scene-utils.js';

gsap.registerPlugin(ScrollTrigger);

const BONE = new Color('#eadfc6');
const CHAR = new Color('#17120f');
const CHALK = new Color('#ecebe6');
const EMBER = new Color('#ff6a1a');
const FLOOR_Y = -2.45;

function buildBone(material) {
  const bone = new Group();
  bone.add(new Mesh(new CapsuleGeometry(0.085, 0.8, 6, 14), material));
  [-1, 1].forEach((side) => {
    [-0.075, 0.075].forEach((dx) => {
      const knob = new Mesh(new SphereGeometry(0.13, 16, 12), material);
      knob.position.set(dx, side * 0.52, 0);
      bone.add(knob);
    });
  });
  bone.traverse((o) => { if (o.isMesh) o.castShadow = true; });
  return bone;
}

function buildFurnace(boneMaterial) {
  const furnace = new Group();
  const ceramic = new MeshStandardMaterial({ color: 0xcfd3d6, roughness: 0.72, metalness: 0.05, side: DoubleSide });
  const steel = new MeshStandardMaterial({ color: 0x2a3340, roughness: 0.45, metalness: 0.6 });
  const coilMat = new MeshStandardMaterial({ color: 0x3a2a22, roughness: 0.5, metalness: 0.4, emissive: EMBER, emissiveIntensity: 0 });

  const profile = [[0.001, 0], [0.9, 0], [1.0, 0.12], [1.25, 1.6], [1.17, 1.6], [0.86, 0.26], [0.001, 0.26]]
    .map(([x, y]) => new Vector2(x, y));
  const crucible = new Mesh(new LatheGeometry(profile, 56), ceramic);
  crucible.castShadow = true;
  crucible.receiveShadow = true;
  furnace.add(crucible);

  const base = new Mesh(new CylinderGeometry(1.75, 1.95, 0.28, 56), steel);
  base.position.y = -0.14;
  base.castShadow = true;
  base.receiveShadow = true;
  furnace.add(base);

  // Résistances chauffantes
  for (let i = 0; i < 5; i += 1) {
    const y = 0.38 + i * 0.27;
    const r = 1.0 + ((y - 0.12) / 1.48) * 0.25 + 0.13;
    const coil = new Mesh(new TorusGeometry(r, 0.035, 10, 72), coilMat);
    coil.rotation.x = Math.PI / 2;
    coil.position.y = y;
    furnace.add(coil);
  }
  for (let i = 0; i < 4; i += 1) {
    const a = Math.PI / 4 + (i * Math.PI) / 2;
    const post = new Mesh(new CylinderGeometry(0.03, 0.03, 1.5, 10), steel);
    post.position.set(Math.cos(a) * 1.48, 0.8, Math.sin(a) * 1.48);
    post.castShadow = true;
    furnace.add(post);
  }

  // Os : un tas appuyé contre les parois
  const rand = seeded(7);
  const bones = new Group();
  for (let i = 0; i < 10; i += 1) {
    const bone = buildBone(boneMaterial);
    const radial = Math.sqrt(rand()) * 0.32;
    const angle = rand() * Math.PI * 2;
    bone.position.set(Math.cos(angle) * radial, 0.78 + rand() * 0.42, Math.sin(angle) * radial);
    bone.rotation.order = 'YXZ';
    bone.rotation.y = rand() * Math.PI * 2;
    bone.rotation.x = 0.25 + rand() * 0.85;
    bone.rotation.z = (rand() - 0.5) * 0.5;
    bones.add(bone);
  }
  furnace.add(bones);

  // Braises
  const COUNT = 90;
  const pos = new Float32Array(COUNT * 3);
  const seed = [];
  for (let i = 0; i < COUNT; i += 1) {
    seed.push({ a: rand() * Math.PI * 2, r: Math.sqrt(rand()) * 0.95, speed: 0.35 + rand() * 0.55, phase: rand() });
  }
  const emberGeo = new BufferGeometry();
  emberGeo.setAttribute('position', new BufferAttribute(pos, 3));
  const embers = new Points(emberGeo, new PointsMaterial({
    map: dustSprite(), size: 0.12, sizeAttenuation: true, color: 0xff8a3d, transparent: true, opacity: 0,
    depthWrite: false, blending: AdditiveBlending,
  }));
  embers.frustumCulled = false;
  furnace.add(embers);

  const light = new PointLight(0xff7a2a, 0, 12, 2);
  light.position.set(0, 1.9, 0);
  furnace.add(light);

  return { furnace, ceramic, coilMat, embers, emberSeed: seed, light };
}

function buildMill() {
  const mill = new Group();
  const steel = new MeshStandardMaterial({ color: 0xaeb8c2, metalness: 0.9, roughness: 0.32 });
  const dark = new MeshStandardMaterial({ color: 0x2a3340, roughness: 0.5, metalness: 0.55 });
  const shellMat = new MeshPhysicalMaterial({
    color: 0x9fd8ff, transparent: true, opacity: 0.2, roughness: 0.08, metalness: 0, side: DoubleSide, depthWrite: false,
  });

  const drum = new Group();
  const shell = new Mesh(new CylinderGeometry(1.1, 1.1, 2.3, 56, 1, true), shellMat);
  shell.rotation.z = Math.PI / 2;
  drum.add(shell);
  [-1.15, 1.15].forEach((x) => {
    const ring = new Mesh(new TorusGeometry(1.1, 0.07, 12, 64), steel);
    ring.rotation.y = Math.PI / 2;
    ring.position.x = x;
    ring.castShadow = true;
    drum.add(ring);
  });
  const cap = new Mesh(new CylinderGeometry(1.1, 1.1, 0.1, 48), steel);
  cap.rotation.z = Math.PI / 2;
  cap.position.x = -1.18;
  cap.castShadow = true;
  drum.add(cap);
  for (let i = 0; i < 4; i += 1) {
    const a = (i * Math.PI) / 2 + 0.4;
    const rib = new Mesh(new BoxGeometry(2.3, 0.05, 0.12), steel);
    rib.position.set(0, Math.cos(a) * 1.1, Math.sin(a) * 1.1);
    rib.rotation.x = -a;
    drum.add(rib);
  }
  mill.add(drum);

  // Boulets d'acier
  const balls = [];
  const ballGeo = new SphereGeometry(0.2, 24, 18);
  for (let i = 0; i < 14; i += 1) {
    const ball = new Mesh(ballGeo, steel);
    ball.castShadow = true;
    mill.add(ball);
    balls.push({ mesh: ball, x: -0.95 + (i % 7) * 0.32, radius: i < 7 ? 0.86 : 0.5, base: ((i % 7) - 3) * 0.1, phase: i * 1.3 });
  }

  // Galets d'appui, socle et piliers
  [-0.55, 0.55].forEach((z) => {
    const roller = new Mesh(new CylinderGeometry(0.2, 0.2, 2.1, 24), steel);
    roller.rotation.z = Math.PI / 2;
    roller.position.set(0, -1.12, z);
    roller.castShadow = true;
    mill.add(roller);
  });
  const plate = new Mesh(new BoxGeometry(2.9, 0.14, 1.9), dark);
  plate.position.y = -1.45;
  plate.castShadow = true;
  plate.receiveShadow = true;
  mill.add(plate);
  [-0.95, 0.95].forEach((x) => {
    const leg = new Mesh(new BoxGeometry(0.32, 0.95, 1.5), dark);
    leg.position.set(x, -1.995, 0);
    leg.castShadow = true;
    leg.receiveShadow = true;
    mill.add(leg);
  });

  return { mill, drum, balls, shellMat };
}

function buildPot() {
  const pot = new Group();
  const glass = new MeshPhysicalMaterial({
    color: 0xd8f1ff, transparent: true, opacity: 0.22, roughness: 0.05, metalness: 0, side: DoubleSide,
    depthWrite: false, clearcoat: 1, clearcoatRoughness: 0.1,
  });
  const body = new Mesh(new CylinderGeometry(0.62, 0.58, 1.3, 48, 1, true), glass);
  pot.add(body);
  const floor = new Mesh(new CylinderGeometry(0.58, 0.58, 0.05, 48), glass);
  floor.position.y = -0.64;
  pot.add(floor);
  const neck = new Mesh(new TorusGeometry(0.62, 0.03, 10, 48), glass);
  neck.rotation.x = Math.PI / 2;
  neck.position.y = 0.65;
  pot.add(neck);

  const powder = new Mesh(
    new CylinderGeometry(0.55, 0.55, 1.1, 40),
    new MeshStandardMaterial({ color: 0xf4f3ef, roughness: 1, metalness: 0 }),
  );
  powder.castShadow = true;
  pot.add(powder);

  const lid = new Group();
  const red = new MeshStandardMaterial({ color: 0xd12c25, roughness: 0.42, metalness: 0.05 });
  const top = new Mesh(new CylinderGeometry(0.68, 0.68, 0.22, 48), red);
  top.castShadow = true;
  lid.add(top);
  const rim = new Mesh(new TorusGeometry(0.68, 0.025, 10, 48), red);
  rim.rotation.x = Math.PI / 2;
  rim.position.y = 0.11;
  lid.add(rim);
  pot.add(lid);

  return { pot, powder, lid };
}

export function initLab(section, { reduce }) {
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

  const key = new DirectionalLight(0xffffff, 2.5);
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
  const rim = new DirectionalLight(0x23a8eb, 3.2);
  rim.position.set(5, 3.5, -5);
  scene.add(rim);
  const kicker = new PointLight(0xd12c25, 10, 14, 2);
  kicker.position.set(-4.2, -1.2, 2.8);
  scene.add(kicker);
  scene.add(new HemisphereLight(0x9fd8ff, 0x061423, 0.4));

  const root = new Group();
  scene.add(root);

  const floor = new Mesh(new PlaneGeometry(40, 40), new ShadowMaterial({ opacity: 0.5 }));
  floor.rotation.x = -Math.PI / 2;
  floor.position.y = FLOOR_Y;
  floor.receiveShadow = true;
  root.add(floor);

  const boneMat = new MeshStandardMaterial({ color: BONE, roughness: 0.6, metalness: 0 });
  const f = buildFurnace(boneMat);
  root.add(f.furnace);
  const m = buildMill();
  root.add(m.mill);
  const p = buildPot();
  p.pot.position.set(2.05, FLOOR_Y + 0.65, 0);
  root.add(p.pot);

  // Poudre qui tombe du broyeur vers le pot
  const FLOW = small ? 150 : 260;
  const flowPos = new Float32Array(FLOW * 3);
  const flowSeed = [];
  const rnd = seeded(21);
  for (let i = 0; i < FLOW; i += 1) flowSeed.push({ phase: rnd(), jx: (rnd() - 0.5) * 0.14, jz: (rnd() - 0.5) * 0.2 });
  const flowGeo = new BufferGeometry();
  flowGeo.setAttribute('position', new BufferAttribute(flowPos, 3));
  const flowPoints = new Points(flowGeo, new PointsMaterial({
    map: dustSprite(), size: 0.075, sizeAttenuation: true, color: 0xffffff, transparent: true, opacity: 0,
    depthWrite: false,
  }));
  flowPoints.frustumCulled = false;
  root.add(flowPoints);

  // Poussière ambiante
  const DUST = small ? 70 : 150;
  const dustPos = new Float32Array(DUST * 3);
  for (let i = 0; i < DUST; i += 1) {
    dustPos[i * 3] = (Math.random() - 0.5) * 14;
    dustPos[i * 3 + 1] = (Math.random() - 0.5) * 8;
    dustPos[i * 3 + 2] = (Math.random() - 0.5) * 8;
  }
  const dustGeo = new BufferGeometry();
  dustGeo.setAttribute('position', new BufferAttribute(dustPos, 3));
  const dust = new Points(dustGeo, new PointsMaterial({
    map: dustSprite(), size: 0.08, sizeAttenuation: true, color: 0xcfefff, transparent: true, opacity: 0.45,
    depthWrite: false, blending: AdditiveBlending,
  }));
  root.add(dust);

  // État animé par GSAP
  const state = {
    camZ: 14.5, camY: 2.9, furnaceIn: 0, furnaceOut: 0, heat: 0, char: 0, chalk: 0,
    millIn: 0, potIn: 0, spin: 0, flow: 0, fill: 0, lid: 0,
  };
  const pointer = { x: 0, y: 0, sx: 0, sy: 0 };
  const tmp = new Color();
  const ease = (v) => v * v * (3 - 2 * v);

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
      const s = Math.min(visH / 4.4, (visW * 0.6) / 6.0);
      root.scale.setScalar(s);
      root.position.set(visW * 0.2 - 0.3 * s, 0, 0);
    } else {
      const s = Math.min(visW / 6.8, (visH * 0.5) / 5.4);
      root.scale.setScalar(s);
      root.position.set(-0.3 * s, visH * 0.2, 0);
    }
    if (reduce) renderOnce();
  }

  function applyCamera() {
    camera.position.set(pointer.sx * 1.0, state.camY + pointer.sy * 0.5 + (camera.aspect < 1.15 ? 1.6 : 0), state.camZ);
    camera.lookAt(0, -0.45, 0);
  }

  let time = 0;

  function applyState(dt) {
    // Os : beige, puis noircis par la chaleur, puis blanchis une fois refroidis
    tmp.copy(BONE).lerp(CHAR, state.char).lerp(CHALK, state.chalk);
    boneMat.color.copy(tmp);
    boneMat.emissive.copy(EMBER);
    boneMat.emissiveIntensity = state.heat * 1.7;
    boneMat.roughness = 0.6 + 0.35 * state.chalk;
    f.coilMat.emissiveIntensity = state.heat * 2.4;
    f.ceramic.emissive.copy(EMBER);
    f.ceramic.emissiveIntensity = state.heat * 0.45;
    f.light.intensity = state.heat * (24 + Math.sin(time * 9) * 2.5 + Math.sin(time * 23) * 1.5);
    f.embers.material.opacity = state.heat * 0.9;

    // Four : arrive en tournant, repart vers la gauche
    const fOut = ease(state.furnaceOut);
    f.furnace.visible = state.furnaceIn > 0.01 && fOut < 0.995;
    f.furnace.position.set(-3.7 * fOut, FLOOR_Y + 0.28 - (1 - state.furnaceIn) * 1.7, 0);
    f.furnace.scale.setScalar((0.55 + 0.45 * state.furnaceIn) * (1 - 0.45 * fOut));
    f.furnace.rotation.y = -1.5 * (1 - state.furnaceIn) + time * 0.12 + fOut * 0.9;

    const seedList = f.emberSeed;
    const arr = f.embers.geometry.attributes.position.array;
    for (let i = 0; i < seedList.length; i += 1) {
      const sd = seedList[i];
      const life = (time * 0.18 * sd.speed + sd.phase) % 1;
      arr[i * 3] = Math.cos(sd.a + life * 2.2) * sd.r * (1 - life * 0.45);
      arr[i * 3 + 1] = 1.7 + life * 2.4;
      arr[i * 3 + 2] = Math.sin(sd.a + life * 2.2) * sd.r * (1 - life * 0.45);
    }
    f.embers.geometry.attributes.position.needsUpdate = true;

    // Broyeur : glisse depuis la droite, tourne, se couvre de poudre
    const mIn = ease(state.millIn);
    m.mill.visible = state.millIn > 0.01;
    m.mill.position.set(4.4 * (1 - mIn), 0.02 + (1 - mIn) * 0.5, 0);
    m.mill.scale.setScalar(0.6 + 0.4 * mIn);
    m.drum.rotation.x += dt * (0.3 + 2.1 * state.spin);
    const amp = 0.28 + 0.5 * state.spin;
    m.balls.forEach((b) => {
      const th = b.base + Math.sin(time * (0.9 + state.spin * 1.6) + b.phase) * amp;
      b.mesh.position.set(b.x, -b.radius * Math.cos(th), b.radius * Math.sin(th));
    });
    m.shellMat.opacity = 0.2 + 0.34 * state.fill;
    m.shellMat.color.setRGB(0.62 + 0.38 * state.fill, 0.85 + 0.15 * state.fill, 1);

    // Pot, poudre et couvercle rouge
    p.pot.visible = state.potIn > 0.01;
    p.pot.scale.setScalar(Math.max(state.potIn, 0.001));
    const fill = Math.max(state.fill, 0.001);
    p.powder.scale.y = fill * 0.93;
    p.powder.position.y = -0.6 + 0.55 * fill * 0.93;
    p.lid.visible = state.lid > 0.001;
    p.lid.position.set((1 - state.lid) * 0.5, 0.76 + (1 - state.lid) * 2.3, 0);
    p.lid.rotation.z = (1 - state.lid) * 0.55;

    // Filet de poudre
    flowPoints.material.opacity = state.flow * 0.95;
    if (state.flow > 0.01) {
      const fa = flowPoints.geometry.attributes.position.array;
      for (let i = 0; i < flowSeed.length; i += 1) {
        const sd = flowSeed[i];
        const s = (time * 0.75 + sd.phase) % 1;
        fa[i * 3] = 1.32 + 0.7 * s + sd.jx * s;
        fa[i * 3 + 1] = -0.6 - 0.57 * s * s - s * 0.02;
        fa[i * 3 + 2] = sd.jz * (0.4 + s);
      }
      flowPoints.geometry.attributes.position.needsUpdate = true;
    }
  }

  // Timeline pilotée par le scroll
  const tl = gsap.timeline({ paused: true, defaults: { ease: 'power2.inOut' } });
  tl.to(state, { furnaceIn: 1, duration: 1.4, ease: 'power3.out' }, 0)
    .to(state, { camZ: 12.8, camY: 2.5, duration: 3.2 }, 0)
    .to(state, { char: 1, duration: 2.4, ease: 'none' }, 1.4)
    .to(state, { heat: 1, duration: 2.2, ease: 'power2.in' }, 1.5)
    .to(state, { heat: 0, duration: 1.8, ease: 'power2.out' }, 4.2)
    .to(state, { chalk: 1, duration: 1.6, ease: 'power1.inOut' }, 4.4)
    .to(state, { furnaceOut: 1, duration: 0.8 }, 6.0)
    .to(state, { millIn: 1, duration: 0.9, ease: 'power3.out' }, 6.5)
    .to(state, { potIn: 1, duration: 0.7, ease: 'back.out(1.5)' }, 7.0)
    .to(state, { spin: 1, duration: 0.8, ease: 'power1.in' }, 7.2)
    .to(state, { flow: 1, duration: 0.4, ease: 'none' }, 7.7)
    .to(state, { fill: 1, duration: 1.9, ease: 'power1.inOut' }, 7.8)
    .to(state, { camZ: 12.4, camY: 2.1, duration: 2.6 }, 7.2)
    .to(state, { flow: 0, duration: 0.4, ease: 'none' }, 9.4)
    .to(state, { spin: 0.25, duration: 0.8 }, 9.4)
    .to(state, { lid: 1, duration: 0.8, ease: 'bounce.out' }, 9.6);

  function updateSteps(progress) {
    const index = progress < 0.12 ? -1 : progress < 0.5 ? 0 : progress < 0.66 ? 1 : 2;
    steps.forEach((el, i) => el.classList.toggle('is-active', i === index));
    section.classList.toggle('showcase--intro', index === -1);
    if (meter) meter.style.transform = `scaleY(${MathUtils.clamp(progress, 0, 1).toFixed(3)})`;
  }

  // Boucle de rendu (uniquement quand la scène est visible)
  let visible = true;
  let running = false;
  let raf = 0;
  let last = performance.now();

  function frame(now) {
    raf = requestAnimationFrame(frame);
    const dt = Math.min((now - last) / 1000, 0.05);
    last = now;
    time += dt;
    pointer.sx += (pointer.x - pointer.sx) * Math.min(dt * 3, 1);
    pointer.sy += (pointer.y - pointer.sy) * Math.min(dt * 3, 1);
    applyCamera();
    applyState(dt);
    const dArr = dust.geometry.attributes.position;
    for (let i = 0; i < DUST; i += 1) {
      dArr.array[i * 3 + 1] += dt * 0.1;
      if (dArr.array[i * 3 + 1] > 4) dArr.array[i * 3 + 1] = -4;
    }
    dArr.needsUpdate = true;
    renderer.render(scene, camera);
  }

  function renderOnce() {
    applyCamera();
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
    }, { rootMargin: '120px 0px' }).observe(section);
  }
  document.addEventListener('visibilitychange', () => { if (document.hidden) stop(); else start(); });

  section.classList.add('showcase--rendered');

  if (reduce) {
    // Mouvement réduit : scène finale (poudre dans son pot), une seule image, texte entièrement visible.
    section.classList.add('showcase--static');
    tl.progress(1);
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
