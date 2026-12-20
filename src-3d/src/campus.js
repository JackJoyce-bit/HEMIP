// Scène « Le campus » (page À propos) : une coupe du bâtiment HEMIP, pilotée par le scroll.
// Les chiffres viennent de la page : 14 salles de classe, un atelier mécanique, un atelier électrique,
// des laboratoires de chimie, d'informatique et d'électronique, 760 étudiants à Pointe-Noire.
// L'architecture est une abstraction décorative : elle ne représente pas les vrais plans des locaux.
import {
  WebGLRenderer, Scene, PerspectiveCamera, PMREMGenerator, ACESFilmicToneMapping, PCFShadowMap,
  DirectionalLight, HemisphereLight, Group, Mesh, PlaneGeometry, ShadowMaterial, BoxGeometry, CylinderGeometry,
  SphereGeometry, TorusGeometry, MeshStandardMaterial, MeshBasicMaterial, BufferGeometry, BufferAttribute, Points,
  PointsMaterial, AdditiveBlending, MathUtils, Color, DoubleSide,
} from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { backdropTexture, dustSprite, seeded } from './scene-utils.js';

gsap.registerPlugin(ScrollTrigger);

const SLOT = 1.5;
const FLOOR_H = 1.3;
const DEPTH = 1.7;
const COLS = 7;
const STUDENTS = 760;
const ICE = new Color('#7fd0f7');
const DARK_LAMP = new Color('#0d2233');

const COLORS = {
  cls: '#ffd9a0', meca: '#ff9a3c', elec: '#ffd23f', chim: '#3fe08a', info: '#23a8eb', elco: '#b07cff',
};
// Rez-de-chaussée : 5 ateliers et laboratoires, l'entrée au centre (case 3) et un escalier (case 6)
const LABS = [
  { slot: 0, kind: 'meca' }, { slot: 1, kind: 'elec' }, { slot: 2, kind: 'chim' },
  { slot: 4, kind: 'info' }, { slot: 5, kind: 'elco' },
];

const geoCache = new Map();
function box(w, h, d, mat) {
  const key = `${w}|${h}|${d}`;
  if (!geoCache.has(key)) geoCache.set(key, new BoxGeometry(w, h, d));
  return new Mesh(geoCache.get(key), mat);
}

const concrete = new MeshStandardMaterial({ color: 0x20384c, roughness: 0.85, metalness: 0.05 });
const steel = new MeshStandardMaterial({ color: 0x9aa7b2, roughness: 0.4, metalness: 0.7 });
const darkMetal = new MeshStandardMaterial({ color: 0x1b2a38, roughness: 0.5, metalness: 0.5 });
const wood = new MeshStandardMaterial({ color: 0x6b5238, roughness: 0.7, metalness: 0 });
const frameMat = new MeshStandardMaterial({
  color: 0xbfe8fb, roughness: 0.3, metalness: 0.3, emissive: 0x3aa6df, emissiveIntensity: 0.35,
});

function glowMaterial(color, base) {
  const m = new MeshStandardMaterial({
    color: new Color(color).multiplyScalar(0.35), roughness: 0.4, emissive: new Color(color), emissiveIntensity: 0,
  });
  m.userData.base = base;
  return m;
}

function buildRoom(kind) {
  const color = new Color(COLORS[kind]);
  const g = new Group();
  const glows = [];
  const glow = (c, base) => { const m = glowMaterial(c, base); glows.push(m); return m; };

  const wallMat = new MeshStandardMaterial({
    color: 0x16364f, roughness: 0.8, metalness: 0, emissive: color.clone(), emissiveIntensity: 0,
  });
  const slab = box(SLOT - 0.03, 0.1, DEPTH, concrete);
  slab.position.y = -0.6;
  slab.castShadow = true;
  slab.receiveShadow = true;
  const back = box(SLOT - 0.03, FLOOR_H - 0.1, 0.06, wallMat);
  back.position.set(0, 0.05, -DEPTH / 2 + 0.03);
  const left = box(0.04, FLOOR_H - 0.1, DEPTH, wallMat);
  left.position.set(-SLOT / 2 + 0.02, 0.05, 0);
  const right = left.clone();
  right.position.x = SLOT / 2 - 0.02;
  g.add(slab, back, left, right);

  const lampMat = new MeshBasicMaterial({ color: DARK_LAMP.clone() });
  const lamp = box(0.9, 0.03, 0.12, lampMat);
  lamp.position.set(0, 0.6, 0.1);
  g.add(lamp);

  const FY = -0.55; // dessus du plancher
  if (kind === 'cls') {
    const board = box(0.85, 0.36, 0.02, glow('#bfe8fb', 0.25));
    board.position.set(0, 0.2, -DEPTH / 2 + 0.07);
    g.add(board);
    for (let r = 0; r < 2; r += 1) {
      for (let c = 0; c < 3; c += 1) {
        const top = box(0.26, 0.04, 0.18, wood);
        top.position.set(-0.4 + c * 0.4, FY + 0.3, 0.05 + r * 0.45);
        const leg = box(0.1, 0.28, 0.1, darkMetal);
        leg.position.set(-0.4 + c * 0.4, FY + 0.14, 0.05 + r * 0.45);
        g.add(top, leg);
      }
    }
    const teacher = box(0.34, 0.05, 0.2, wood);
    teacher.position.set(0, FY + 0.36, -0.4);
    const tLeg = box(0.3, 0.32, 0.16, darkMetal);
    tLeg.position.set(0, FY + 0.16, -0.4);
    g.add(teacher, tLeg);
  } else if (kind === 'meca') {
    const bed = box(0.95, 0.14, 0.4, steel);
    bed.position.set(0, FY + 0.12, -0.2);
    const head = box(0.26, 0.32, 0.36, darkMetal);
    head.position.set(-0.32, FY + 0.34, -0.2);
    const chuck = new Mesh(new CylinderGeometry(0.1, 0.1, 0.08, 20), steel);
    chuck.rotation.z = Math.PI / 2;
    chuck.position.set(-0.14, FY + 0.38, -0.2);
    const bar = new Mesh(new CylinderGeometry(0.035, 0.035, 0.5, 12), steel);
    bar.rotation.z = Math.PI / 2;
    bar.position.set(0.1, FY + 0.38, -0.2);
    const accent = box(0.18, 0.06, 0.3, glow('#ff9a3c', 0.9));
    accent.position.set(0.32, FY + 0.22, -0.2);
    const bench = box(0.5, 0.3, 0.3, darkMetal);
    bench.position.set(0.3, FY + 0.15, 0.45);
    g.add(bed, head, chuck, bar, accent, bench);
  } else if (kind === 'elec') {
    const cab = box(0.5, 0.95, 0.2, darkMetal);
    cab.position.set(-0.3, FY + 0.48, -0.55);
    g.add(cab);
    for (let i = 0; i < 3; i += 1) {
      for (let j = 0; j < 4; j += 1) {
        const led = box(0.05, 0.05, 0.02, glow(j % 2 ? '#ffd23f' : '#ff5a3c', 1.4));
        led.position.set(-0.45 + i * 0.15, FY + 0.18 + j * 0.2, -0.44);
        g.add(led);
      }
    }
    const coil = new Mesh(new TorusGeometry(0.15, 0.05, 12, 28), new MeshStandardMaterial({ color: 0xb87333, roughness: 0.35, metalness: 0.8 }));
    coil.position.set(0.35, FY + 0.22, -0.1);
    coil.rotation.y = Math.PI / 2;
    const base = box(0.4, 0.06, 0.3, darkMetal);
    base.position.set(0.35, FY + 0.03, -0.1);
    g.add(coil, base);
  } else if (kind === 'chim') {
    const bench = box(1.05, 0.3, 0.42, darkMetal);
    bench.position.set(0, FY + 0.15, -0.35);
    g.add(bench);
    [[-0.3, 0.1], [0, 0.14], [0.3, 0.09]].forEach(([x, r]) => {
      const m = glow('#3fe08a', 1.1);
      const flask = new Mesh(new SphereGeometry(r, 20, 14), m);
      flask.position.set(x, FY + 0.3 + r, -0.35);
      const neck = new Mesh(new CylinderGeometry(0.035, 0.035, 0.14, 10), m);
      neck.position.set(x, FY + 0.3 + r * 2 + 0.05, -0.35);
      g.add(flask, neck);
    });
  } else if (kind === 'info') {
    const desk = box(1.0, 0.04, 0.34, wood);
    desk.position.set(0, FY + 0.34, -0.3);
    const desk2 = box(0.9, 0.3, 0.3, darkMetal);
    desk2.position.set(0, FY + 0.15, -0.3);
    g.add(desk, desk2);
    for (let i = 0; i < 3; i += 1) {
      const screen = box(0.28, 0.2, 0.03, glow('#23a8eb', 1.2));
      screen.position.set(-0.32 + i * 0.32, FY + 0.5, -0.42);
      const foot = box(0.04, 0.1, 0.04, darkMetal);
      foot.position.set(-0.32 + i * 0.32, FY + 0.4, -0.42);
      g.add(screen, foot);
    }
  } else if (kind === 'elco') {
    const bench = box(1.0, 0.04, 0.42, wood);
    bench.position.set(0, FY + 0.34, -0.3);
    const bLeg = box(0.9, 0.3, 0.36, darkMetal);
    bLeg.position.set(0, FY + 0.15, -0.3);
    const pcb = box(0.4, 0.02, 0.28, new MeshStandardMaterial({ color: 0x0f5a3a, roughness: 0.5 }));
    pcb.position.set(-0.2, FY + 0.37, -0.25);
    g.add(bench, bLeg, pcb);
    ['#ff4a3f', '#3fe08a', '#23a8eb', '#ffd23f', '#ff4a3f', '#b07cff'].forEach((c, i) => {
      const led = new Mesh(new SphereGeometry(0.025, 10, 8), glow(c, 1.6));
      led.position.set(-0.36 + (i % 3) * 0.16, FY + 0.4, -0.32 + Math.floor(i / 3) * 0.14);
      g.add(led);
    });
    const scope = box(0.3, 0.22, 0.2, darkMetal);
    scope.position.set(0.3, FY + 0.47, -0.35);
    const scopeScreen = box(0.2, 0.13, 0.02, glow('#b07cff', 1.3));
    scopeScreen.position.set(0.3, FY + 0.48, -0.24);
    g.add(scope, scopeScreen);
  }

  g.traverse((o) => { if (o.isMesh) { o.castShadow = true; } });
  return { group: g, wallMat, lampMat, glows, color, kind };
}

function buildEntrance() {
  const g = new Group();
  const warm = new MeshBasicMaterial({ color: 0xffe2ad, transparent: true, opacity: 0 });
  const slab = box(SLOT - 0.03, 0.1, DEPTH, concrete);
  slab.position.y = -0.6;
  slab.receiveShadow = true;
  const hall = new Mesh(new PlaneGeometry(SLOT - 0.2, FLOOR_H - 0.2), warm);
  hall.position.set(0, 0.05, -DEPTH / 2 + 0.07);
  [-1, 1].forEach((s) => {
    const post = box(0.07, FLOOR_H - 0.1, 0.07, frameMat);
    post.position.set(s * (SLOT / 2 - 0.12), 0.05, DEPTH / 2 - 0.2);
    g.add(post);
  });
  const lintel = box(SLOT - 0.15, 0.07, 0.07, frameMat);
  lintel.position.set(0, FLOOR_H / 2 - 0.1, DEPTH / 2 - 0.2);
  g.add(slab, hall, lintel);
  return { group: g, warm };
}

function buildStairs() {
  const g = new Group();
  const slab = box(SLOT - 0.03, 0.1, DEPTH, concrete);
  slab.position.y = -0.6;
  g.add(slab);
  for (let i = 0; i < 7; i += 1) {
    const step = box(SLOT - 0.3, 0.08, 0.2, steel);
    step.position.set(0, -0.5 + i * 0.16, 0.6 - i * 0.18);
    step.castShadow = true;
    g.add(step);
  }
  const wall = box(SLOT - 0.03, FLOOR_H - 0.1, 0.06, concrete);
  wall.position.set(0, 0.05, -DEPTH / 2 + 0.03);
  g.add(wall);
  return g;
}

export function initCampus(section, { reduce }) {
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
  renderer.toneMappingExposure = 1.05;

  const scene = new Scene();
  scene.background = backdropTexture();
  const pmrem = new PMREMGenerator(renderer);
  scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
  scene.environmentIntensity = 0.5;

  const FOV = 30;
  const camera = new PerspectiveCamera(FOV, 1, 0.1, 120);

  const key = new DirectionalLight(0xffffff, 2.3);
  key.position.set(-6, 9, 8);
  key.castShadow = true;
  key.shadow.mapSize.set(small ? 1024 : 2048, small ? 1024 : 2048);
  key.shadow.camera.near = 1;
  key.shadow.camera.far = 40;
  key.shadow.camera.left = -11; key.shadow.camera.right = 11;
  key.shadow.camera.top = 9; key.shadow.camera.bottom = -6;
  key.shadow.bias = -0.0004;
  key.shadow.normalBias = 0.03;
  scene.add(key);
  const rim = new DirectionalLight(0x23a8eb, 2.6);
  rim.position.set(7, 4, -7);
  scene.add(rim);
  scene.add(new HemisphereLight(0x9fd8ff, 0x061423, 0.45));

  const root = new Group();
  scene.add(root);

  // Plateau et ombre portée
  const platform = new Mesh(
    new CylinderGeometry(7.4, 7.6, 0.2, 72),
    new MeshStandardMaterial({ color: 0x0a2236, roughness: 0.9, metalness: 0.05 }),
  );
  platform.position.y = -0.1;
  platform.receiveShadow = true;
  const ringEdge = new Mesh(
    new TorusGeometry(7.5, 0.035, 8, 120),
    new MeshStandardMaterial({ color: 0x23a8eb, emissive: 0x23a8eb, emissiveIntensity: 0.9, roughness: 0.4 }),
  );
  ringEdge.rotation.x = Math.PI / 2;
  const shadowPlane = new Mesh(new PlaneGeometry(40, 40), new ShadowMaterial({ opacity: 0.4 }));
  shadowPlane.rotation.x = -Math.PI / 2;
  shadowPlane.position.y = 0.002;
  shadowPlane.receiveShadow = true;
  root.add(platform, ringEdge, shadowPlane);

  // Bâtiment : 3 niveaux de 7 cases
  const building = new Group();
  root.add(building);
  const rooms = [];
  const xOf = (slot) => (slot - (COLS - 1) / 2) * SLOT;

  const entrance = buildEntrance();
  entrance.group.position.set(xOf(3), FLOOR_H / 2, 0);
  building.add(entrance.group);
  const stairs = buildStairs();
  stairs.position.set(xOf(6), FLOOR_H / 2, 0);
  building.add(stairs);
  const fixed = [
    { group: entrance.group, floor: 0, slot: 3 },
    { group: stairs, floor: 0, slot: 6 },
  ];

  LABS.forEach(({ slot, kind }) => {
    const r = buildRoom(kind);
    r.group.position.set(xOf(slot), FLOOR_H / 2, 0);
    r.floor = 0; r.slot = slot; r.type = 'lab';
    building.add(r.group);
    rooms.push(r);
  });
  for (let f = 1; f <= 2; f += 1) {
    for (let slot = 0; slot < COLS; slot += 1) {
      const r = buildRoom('cls');
      r.group.position.set(xOf(slot), f * FLOOR_H + FLOOR_H / 2, 0);
      r.floor = f; r.slot = slot; r.type = 'cls';
      building.add(r.group);
      rooms.push(r);
    }
  }
  rooms.forEach((r) => { r.home = r.group.position.clone(); });
  fixed.forEach((r) => { r.home = r.group.position.clone(); });

  // Toit et colonnes de façade
  const roof = box(COLS * SLOT + 0.3, 0.14, DEPTH + 0.3, concrete);
  roof.position.set(0, 3 * FLOOR_H + 0.07, 0);
  roof.castShadow = true;
  const roofEdge = box(COLS * SLOT + 0.34, 0.03, DEPTH + 0.34, frameMat);
  roofEdge.position.set(0, 3 * FLOOR_H + 0.16, 0);
  building.add(roof, roofEdge);
  const columns = [];
  for (let k = 0; k <= COLS; k += 1) {
    const c = box(0.06, 3 * FLOOR_H, 0.06, frameMat);
    c.position.set((k - COLS / 2) * SLOT, (3 * FLOOR_H) / 2, DEPTH / 2 + 0.02);
    building.add(c);
    columns.push(c);
  }

  // Étudiants : 760 points qui arrivent par l'entrée et rejoignent les salles
  const rnd = seeded(760);
  const weights = rooms.map((r) => (r.type === 'cls' ? 1 : 1.5));
  const totalW = weights.reduce((a, b) => a + b, 0);
  const pickRoom = () => {
    let v = rnd() * totalW;
    for (let i = 0; i < rooms.length; i += 1) { v -= weights[i]; if (v <= 0) return i; }
    return rooms.length - 1;
  };
  const crowd = [];
  for (let i = 0; i < STUDENTS; i += 1) {
    const r = rooms[pickRoom()];
    crowd.push({
      delay: rnd() * 0.6,
      sx: (rnd() - 0.5) * 8, sz: 3.2 + rnd() * 2.4,
      gx: (rnd() - 0.5) * 0.7,
      tx: r.home.x + (rnd() - 0.5) * 1.0,
      ty: r.home.y - 0.45 + rnd() * 0.25,
      tz: (rnd() - 0.5) * 0.9 + 0.1,
      wob: rnd() * 6.28,
      upper: r.floor > 0 ? 1 : 0,
    });
  }
  const crowdPos = new Float32Array(STUDENTS * 3);
  const crowdGeo = new BufferGeometry();
  crowdGeo.setAttribute('position', new BufferAttribute(crowdPos, 3));
  const crowdPoints = new Points(crowdGeo, new PointsMaterial({
    map: dustSprite(), size: 0.26, sizeAttenuation: true, color: 0xdff4ff, transparent: true, opacity: 0.95,
    depthWrite: false, blending: AdditiveBlending,
  }));
  crowdPoints.frustumCulled = false;
  root.add(crowdPoints);

  // Poussière lumineuse ambiante
  const DUST = small ? 50 : 110;
  const dp = new Float32Array(DUST * 3);
  for (let i = 0; i < DUST; i += 1) {
    dp[i * 3] = (rnd() - 0.5) * 24;
    dp[i * 3 + 1] = rnd() * 9;
    dp[i * 3 + 2] = (rnd() - 0.5) * 20;
  }
  const dustGeo = new BufferGeometry();
  dustGeo.setAttribute('position', new BufferAttribute(dp, 3));
  root.add(new Points(dustGeo, new PointsMaterial({
    map: dustSprite(), size: 0.14, sizeAttenuation: true, color: 0xcfefff, transparent: true, opacity: 0.4,
    depthWrite: false, blending: AdditiveBlending,
  })));

  // État animé par GSAP
  const state = {
    build: 0, cls: 0, lab: 0, all: 0, students: 0, orbit: -0.8, lookY: 1.9, dist: 1.08,
  };
  const pointer = { x: 0, y: 0, sx: 0, sy: 0 };
  let fit = { R: 20, offX: 0, offY: 0, w: 1, h: 1 };
  const ease = (v) => v * v * (3 - 2 * v);
  const tmp = new Color();

  function layout() {
    const w = stage.clientWidth;
    const h = stage.clientHeight;
    if (!w || !h) return;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    const wide = camera.aspect > 1.15;
    const tanH = Math.tan(MathUtils.degToRad(FOV / 2));
    const bw = COLS * SLOT * 1.18;
    const bh = 3 * FLOOR_H + 1.8;
    const side = wide && !section.classList.contains('showcase--static');
    const widthFrac = side ? 0.52 : wide ? 0.6 : 0.94;
    const heightFrac = wide ? 0.74 : 0.4;
    const R = Math.max(bw / (2 * widthFrac * tanH * camera.aspect), bh / (2 * heightFrac * tanH));
    fit = { R, w, h, offX: side ? -0.23 * w : 0, offY: wide ? 0 : 0.17 * h };
    camera.setViewOffset(w, h, fit.offX, fit.offY, w, h);
    camera.updateProjectionMatrix();
    if (reduce) renderOnce();
  }

  function applyCamera() {
    const R = fit.R * state.dist;
    const a = state.orbit + pointer.sx * 0.12;
    camera.position.set(Math.sin(a) * R, R * 0.3 + pointer.sy * 0.8, Math.cos(a) * R);
    camera.lookAt(0, state.lookY, 0);
  }

  let time = 0;

  function lit(value, stagger) {
    return MathUtils.clamp(value * 1.6 - stagger * 0.6, 0, 1);
  }

  function applyState() {
    rooms.concat(fixed).forEach((r, idx) => {
      const d = r.floor * 0.26 + (r.slot / COLS) * 0.2;
      const local = ease(MathUtils.clamp((state.build - d) / 0.45, 0, 1));
      r.group.visible = local > 0.001;
      r.group.position.set(r.home.x, r.home.y + (1 - local) * 2.2, r.home.z);
      r.group.scale.setScalar(0.5 + 0.5 * local);
      if (!r.wallMat) return;
      const stagger = (r.slot / COLS) * 0.6 + r.floor * 0.15;
      const base = r.type === 'cls' ? state.cls : state.lab;
      // Chaque famille s'allume à son étape ; ensuite tout reste allumé, un peu plus doux.
      let level = lit(base, stagger);
      if (r.type === 'cls') level *= 1 - 0.55 * state.lab * (1 - state.all);
      r.level = level;
      r.wallMat.emissiveIntensity = 0.04 + level * 0.55;
      tmp.copy(DARK_LAMP).lerp(r.color, level);
      r.lampMat.color.copy(tmp).multiplyScalar(0.4 + 0.9 * level);
      r.glows.forEach((m) => { m.emissiveIntensity = m.userData.base * level * (1 + Math.sin(time * 3 + idx) * 0.06); });
    });
    const entryLevel = Math.max(state.cls, state.lab, state.students);
    entrance.warm.opacity = 0.15 + 0.7 * entryLevel;
    ringEdge.material.emissiveIntensity = 0.5 + 0.6 * state.build;
    columns.forEach((c, i) => {
      const e = ease(MathUtils.clamp((state.build - 0.7) * 3 - i * 0.05, 0, 1));
      c.scale.y = Math.max(e, 0.001);
      c.position.y = (3 * FLOOR_H * e) / 2;
    });
    roof.position.y = 3 * FLOOR_H + 0.07 + (1 - ease(MathUtils.clamp((state.build - 0.6) * 2.5, 0, 1))) * 3;
    roofEdge.position.y = roof.position.y + 0.09;
    roof.visible = state.build > 0.62;
    roofEdge.visible = roof.visible;

    // Étudiants
    const sv = state.students;
    crowdPoints.visible = sv > 0.001;
    if (crowdPoints.visible) {
      const arr = crowdGeo.attributes.position.array;
      for (let i = 0; i < STUDENTS; i += 1) {
        const s = crowd[i];
        const t = MathUtils.clamp((sv - s.delay) / 0.4, 0, 1);
        if (t <= 0) { arr[i * 3 + 1] = -50; continue; }
        const u1 = ease(MathUtils.clamp(t / 0.45, 0, 1));
        const u2 = ease(MathUtils.clamp((t - 0.45) / 0.55, 0, 1));
        const gateX = s.gx;
        const gateZ = DEPTH / 2 + 0.15;
        let x = s.sx + (gateX - s.sx) * u1;
        let z = s.sz + (gateZ - s.sz) * u1;
        let y = 0.12;
        if (u2 > 0) {
          x = gateX + (s.tx - gateX) * u2;
          z = gateZ + (s.tz - gateZ) * u2;
          y = 0.12 + (s.ty - 0.12) * u2 + Math.sin(Math.PI * u2) * (0.15 + 0.35 * s.upper);
        }
        const settled = u2 >= 1 ? 1 : 0;
        arr[i * 3] = x + settled * Math.sin(time * 1.3 + s.wob) * 0.03;
        arr[i * 3 + 1] = y + Math.abs(Math.sin(time * 4 + s.wob)) * (u2 < 1 ? 0.03 : 0.01);
        arr[i * 3 + 2] = z + settled * Math.cos(time * 1.1 + s.wob) * 0.03;
      }
      crowdGeo.attributes.position.needsUpdate = true;
    }
  }

  // Timeline pilotée par le scroll
  const tl = gsap.timeline({ paused: true, defaults: { ease: 'power2.inOut' } });
  tl.to(state, { build: 1, duration: 2.2, ease: 'power2.out' }, 0)
    .to(state, { orbit: -0.35, lookY: 2.2, dist: 1.0, duration: 3.6 }, 0.4)
    .to(state, { cls: 1, duration: 2.4, ease: 'power1.inOut' }, 1.8)
    .to(state, { lab: 1, lookY: 1.1, orbit: 0.15, duration: 2.4 }, 4.4)
    .to(state, { all: 1, duration: 1.6 }, 6.4)
    .to(state, { students: 1, duration: 3.0, ease: 'none' }, 6.8)
    .to(state, { orbit: 0.55, lookY: 1.9, dist: 1.12, duration: 3.4 }, 6.6);

  function updateSteps(progress) {
    const index = progress < 0.1 ? -1 : progress < 0.42 ? 0 : progress < 0.66 ? 1 : 2;
    steps.forEach((el, i) => el.classList.toggle('is-active', i === index));
    section.classList.toggle('showcase--intro', index === -1);
    if (meter) meter.style.transform = `scaleY(${MathUtils.clamp(progress, 0, 1).toFixed(3)})`;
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
    pointer.sx += (pointer.x - pointer.sx) * Math.min(dt * 3, 1);
    pointer.sy += (pointer.y - pointer.sy) * Math.min(dt * 3, 1);
    applyCamera();
    applyState();
    renderer.render(scene, camera);
  }

  function renderOnce() {
    applyCamera();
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
    // Mouvement réduit : le campus complet, étudiants installés, une seule image.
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
