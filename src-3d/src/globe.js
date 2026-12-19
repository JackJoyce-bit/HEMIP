// Globe de la page Contact : l'Afrique en points lumineux, la balise rouge de Pointe-Noire (là où se trouve HEMIP)
// et des messages lumineux qui convergent vers l'école. Décoratif : le canvas est masqué aux lecteurs d'écran.
import {
  WebGLRenderer, Scene, PerspectiveCamera, Group, Mesh, SphereGeometry, CylinderGeometry, RingGeometry,
  MeshStandardMaterial, MeshBasicMaterial, ShaderMaterial, BufferGeometry, BufferAttribute, LineSegments, Line,
  Points, CustomBlending, OneFactor, BackSide, DoubleSide, Color, Vector3, DirectionalLight, HemisphereLight, MathUtils,
} from 'three';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { seeded } from './scene-utils.js';

gsap.registerPlugin(ScrollTrigger);

const BLUE = new Color('#23a8eb');
const ICE = new Color('#7fd0f7');
const RED = new Color('#ff4a3f');

const POINTE_NOIRE = { lat: -4.7692, lon: 11.8636 };

// Cités d'où partent les messages (région et monde francophone proche de l'école)
const ORIGINS = [
  { lat: -4.27, lon: 15.28 }, { lat: 0.42, lon: 9.45 }, { lat: 4.05, lon: 9.7 }, { lat: -8.84, lon: 13.23 },
  { lat: 14.7, lon: -17.5 }, { lat: -1.29, lon: 36.82 }, { lat: -26.2, lon: 28.05 }, { lat: 30.04, lon: 31.24 },
  { lat: 5.36, lon: -4.0 }, { lat: 33.57, lon: -7.59 },
];

// Contour très simplifié de l'Afrique (lon, lat), servi uniquement à répartir les points lumineux.
const AFRICA = [
  [-17.5, 14.7], [-16.5, 19.5], [-13, 27.5], [-9.8, 31.5], [-6.5, 35.5], [-1.5, 35.2], [3, 36.8], [10, 37.3],
  [11, 33.5], [15, 32.2], [20, 32.7], [25, 31.8], [32.5, 31.3], [33.5, 28], [36.5, 22], [38.5, 17.5], [43.2, 12.5],
  [51.2, 11.8], [48.5, 6.5], [45, 2], [41, -1.5], [39.3, -5.5], [40.5, -10.5], [40.6, -15], [35, -19.8], [35.5, -24],
  [32.8, -26.5], [32.5, -29], [30, -31.5], [27, -33.7], [22, -34.2], [18.4, -34.2], [17.2, -29.5], [14.5, -22.5],
  [11.8, -17.2], [13.8, -12], [12.2, -6], [9, -1], [9.8, 3.5], [8.5, 4.5], [5.5, 4.3], [2, 6.2], [-3, 5], [-7.8, 4.4],
  [-11.5, 7], [-13.2, 9], [-16.8, 12.5],
];

function insideAfrica(lon, lat) {
  let inside = false;
  for (let i = 0, j = AFRICA.length - 1; i < AFRICA.length; j = i, i += 1) {
    const [xi, yi] = AFRICA[i];
    const [xj, yj] = AFRICA[j];
    if ((yi > lat) !== (yj > lat) && lon < ((xj - xi) * (lat - yi)) / (yj - yi) + xi) inside = !inside;
  }
  return inside;
}

function toVec(lat, lon, r = 1) {
  const la = MathUtils.degToRad(lat);
  const lo = MathUtils.degToRad(lon);
  return new Vector3(Math.cos(la) * Math.sin(lo) * r, Math.sin(la) * r, Math.cos(la) * Math.cos(lo) * r);
}

function arcPoints(from, to, steps) {
  const a = toVec(from.lat, from.lon);
  const b = toVec(to.lat, to.lon);
  const omega = Math.acos(MathUtils.clamp(a.dot(b), -1, 1));
  const lift = 0.07 + 0.32 * (omega / Math.PI);
  const pts = [];
  for (let i = 0; i <= steps; i += 1) {
    const t = i / steps;
    const p = a.clone().multiplyScalar(Math.sin((1 - t) * omega)).add(b.clone().multiplyScalar(Math.sin(t * omega)));
    p.divideScalar(Math.sin(omega)).normalize().multiplyScalar(1.004 + lift * Math.sin(Math.PI * t));
    pts.push(p);
  }
  return pts;
}

// Mélange additif prémultiplié : la lumière s'ajoute au dégradé du hero sans fond opaque.
const GLOW = {
  transparent: true,
  depthWrite: false,
  blending: CustomBlending,
  blendSrc: OneFactor,
  blendDst: OneFactor,
  blendSrcAlpha: OneFactor,
  blendDstAlpha: OneFactor,
};

const POINT_VERT = /* glsl */`
  attribute float aSize;
  attribute float aAlpha;
  uniform float uK;
  varying float vAlpha;
  void main() {
    vec4 mv = modelViewMatrix * vec4(position, 1.0);
    gl_PointSize = max(aSize * uK / -mv.z, 1.0);
    vAlpha = aAlpha;
    gl_Position = projectionMatrix * mv;
  }
`;
const POINT_FRAG = /* glsl */`
  uniform vec3 uColor;
  uniform float uOpacity;
  varying float vAlpha;
  void main() {
    float d = length(gl_PointCoord - 0.5) * 2.0;
    if (d > 1.0) discard;
    float a = pow(1.0 - d, 1.5) * uOpacity * vAlpha;
    gl_FragColor = vec4(uColor * a, a);
  }
`;
const LINE_VERT = /* glsl */`
  attribute float aAlong;
  varying float vAlong;
  void main() {
    vAlong = aAlong;
    gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
  }
`;
const LINE_FRAG = /* glsl */`
  uniform vec3 uColor;
  uniform float uOpacity;
  uniform float uReveal;
  uniform float uHead;
  varying float vAlong;
  void main() {
    if (vAlong > uReveal) discard;
    float d = uHead - vAlong;
    float pulse = (d > 0.0 && d < 0.2) ? 1.0 - d / 0.2 : 0.0;
    vec3 col = mix(uColor, vec3(1.0, 0.82, 0.78), pulse);
    float a = uOpacity * (0.55 + pulse * 1.7);
    gl_FragColor = vec4(col * a, a);
  }
`;
const FLAT_VERT = /* glsl */`
  varying vec2 vUv;
  void main() {
    vUv = uv;
    gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
  }
`;
const FLAT_FRAG = /* glsl */`
  uniform vec3 uColor;
  uniform float uOpacity;
  uniform float uGradient;
  varying vec2 vUv;
  void main() {
    float a = uOpacity * mix(1.0, 1.0 - vUv.y, uGradient);
    gl_FragColor = vec4(uColor * a, a);
  }
`;
const ATMOS_VERT = /* glsl */`
  varying vec3 vN;
  varying vec3 vV;
  void main() {
    vN = normalize(normalMatrix * normal);
    vec4 mv = modelViewMatrix * vec4(position, 1.0);
    vV = normalize(-mv.xyz);
    gl_Position = projectionMatrix * mv;
  }
`;
const ATMOS_FRAG = /* glsl */`
  uniform vec3 uColor;
  varying vec3 vN;
  varying vec3 vV;
  void main() {
    float i = pow(max(0.0, 0.62 - dot(vN, vV)), 2.8) * 0.85;
    gl_FragColor = vec4(uColor * i, i);
  }
`;

function pointsMaterial(color, opacity) {
  return new ShaderMaterial({
    ...GLOW, vertexShader: POINT_VERT, fragmentShader: POINT_FRAG,
    uniforms: { uColor: { value: color.clone() }, uOpacity: { value: opacity }, uK: { value: 100 } },
  });
}

function lineMaterial(color, opacity, reveal = 2) {
  return new ShaderMaterial({
    ...GLOW, vertexShader: LINE_VERT, fragmentShader: LINE_FRAG,
    uniforms: {
      uColor: { value: color.clone() }, uOpacity: { value: opacity }, uReveal: { value: reveal }, uHead: { value: -1 },
    },
  });
}

function flatMaterial(color, opacity, gradient = 0) {
  return new ShaderMaterial({
    ...GLOW, side: DoubleSide, vertexShader: FLAT_VERT, fragmentShader: FLAT_FRAG,
    uniforms: { uColor: { value: color.clone() }, uOpacity: { value: opacity }, uGradient: { value: gradient } },
  });
}

function pointsFrom(positions, sizes, alphas, material) {
  const geo = new BufferGeometry();
  geo.setAttribute('position', new BufferAttribute(positions, 3));
  geo.setAttribute('aSize', new BufferAttribute(sizes, 1));
  geo.setAttribute('aAlpha', new BufferAttribute(alphas, 1));
  const pts = new Points(geo, material);
  pts.frustumCulled = false;
  return pts;
}

export function initGlobe(hero, { reduce }) {
  const canvas = hero.querySelector('.globe-canvas');
  if (!canvas) return;

  let renderer;
  try {
    renderer = new WebGLRenderer({ canvas, alpha: true, antialias: true, powerPreference: 'high-performance' });
  } catch (e) {
    return;
  }
  renderer.setClearColor(0x000000, 0);
  const small = window.innerWidth < 800;
  const pixelRatio = Math.min(window.devicePixelRatio || 1, small ? 1.5 : 2);
  renderer.setPixelRatio(pixelRatio);

  const scene = new Scene();
  const camera = new PerspectiveCamera(30, 1, 0.1, 50);
  const CAM_Z = 6;
  camera.position.set(0, 0, CAM_Z);

  const key = new DirectionalLight(0xcfe8ff, 2.4);
  key.position.set(-3, 3.2, 5);
  scene.add(key);
  const rimLight = new DirectionalLight(0x23a8eb, 2.2);
  rimLight.position.set(4, 1, -3);
  scene.add(rimLight);
  scene.add(new HemisphereLight(0x7fd0f7, 0x050f1b, 0.55));

  const root = new Group();
  scene.add(root);
  const tilt = new Group();
  tilt.rotation.z = 0.26;
  root.add(tilt);
  const spin = new Group();
  tilt.add(spin);
  const earth = new Group();
  earth.rotation.x = MathUtils.degToRad(POINTE_NOIRE.lat);
  spin.add(earth);

  // Noyau et atmosphère
  earth.add(new Mesh(
    new SphereGeometry(1, 64, 48),
    new MeshStandardMaterial({ color: 0x0d3b60, roughness: 0.88, metalness: 0, emissive: 0x06263f, emissiveIntensity: 0.5 }),
  ));
  const atmosphere = new Mesh(
    new SphereGeometry(1.16, 64, 48),
    new ShaderMaterial({
      ...GLOW, side: BackSide, vertexShader: ATMOS_VERT, fragmentShader: ATMOS_FRAG,
      uniforms: { uColor: { value: BLUE.clone() } },
    }),
  );
  root.add(atmosphere);

  // Graticule (méridiens et parallèles tous les 15°)
  const grat = [];
  const SEG = 72;
  for (let lon = -180; lon < 180; lon += 15) {
    for (let i = 0; i < SEG; i += 1) {
      const a = toVec(-90 + (180 * i) / SEG, lon, 1.001);
      const b = toVec(-90 + (180 * (i + 1)) / SEG, lon, 1.001);
      grat.push(a.x, a.y, a.z, b.x, b.y, b.z);
    }
  }
  for (let lat = -75; lat <= 75; lat += 15) {
    for (let i = 0; i < SEG; i += 1) {
      const a = toVec(lat, -180 + (360 * i) / SEG, 1.001);
      const b = toVec(lat, -180 + (360 * (i + 1)) / SEG, 1.001);
      grat.push(a.x, a.y, a.z, b.x, b.y, b.z);
    }
  }
  const gratGeo = new BufferGeometry();
  gratGeo.setAttribute('position', new BufferAttribute(new Float32Array(grat), 3));
  gratGeo.setAttribute('aAlong', new BufferAttribute(new Float32Array(grat.length / 3), 1));
  const graticule = new LineSegments(gratGeo, lineMaterial(BLUE, 0.55));
  graticule.frustumCulled = false;
  earth.add(graticule);

  // Points lumineux : l'Afrique (denses, clairs) et une trame discrète ailleurs
  const rand = seeded(11);
  const landPos = [];
  for (let lat = -36; lat <= 38; lat += 2.3) {
    for (let lon = -19; lon <= 52; lon += 2.3) {
      const jl = lon + (rand() - 0.5) * 1.4;
      const ja = lat + (rand() - 0.5) * 1.4;
      if (insideAfrica(jl, ja)) landPos.push(toVec(ja, jl, 1.004));
    }
  }
  const landArr = new Float32Array(landPos.length * 3);
  landPos.forEach((v, i) => v.toArray(landArr, i * 3));
  const landSizes = new Float32Array(landPos.length).map(() => 0.022 + rand() * 0.012);
  const land = pointsFrom(landArr, landSizes, new Float32Array(landPos.length).fill(1), pointsMaterial(ICE, 0.95));
  earth.add(land);

  const dotPos = [];
  for (let lat = -80; lat <= 80; lat += 6) {
    const step = 6 / Math.max(Math.cos(MathUtils.degToRad(lat)), 0.25);
    for (let lon = -180; lon < 180; lon += step) {
      if (!insideAfrica(lon, lat)) dotPos.push(toVec(lat, lon + (rand() - 0.5) * 2, 1.003));
    }
  }
  const dotArr = new Float32Array(dotPos.length * 3);
  dotPos.forEach((v, i) => v.toArray(dotArr, i * 3));
  earth.add(pointsFrom(dotArr, new Float32Array(dotPos.length).fill(0.017), new Float32Array(dotPos.length).fill(0.8), pointsMaterial(BLUE, 0.9)));

  // Messages qui convergent vers Pointe-Noire
  const arcs = ORIGINS.map((origin, i) => {
    const pts = arcPoints(origin, POINTE_NOIRE, 64);
    const pos = new Float32Array(pts.length * 3);
    const along = new Float32Array(pts.length);
    pts.forEach((p, k) => { p.toArray(pos, k * 3); along[k] = k / (pts.length - 1); });
    const geo = new BufferGeometry();
    geo.setAttribute('position', new BufferAttribute(pos, 3));
    geo.setAttribute('aAlong', new BufferAttribute(along, 1));
    const line = new Line(geo, lineMaterial(RED, 1.0, 0));
    line.frustumCulled = false;
    earth.add(line);
    return { pts, line, reveal: 0, head: -0.3, order: i };
  });
  const headPos = new Float32Array(arcs.length * 3);
  const headSize = new Float32Array(arcs.length);
  const headAlpha = new Float32Array(arcs.length).fill(1);
  const heads = pointsFrom(headPos, headSize, headAlpha, pointsMaterial(new Color('#ffd9d4'), 1));
  earth.add(heads);

  // Balise de Pointe-Noire : point rouge, faisceau et ondes
  const normal = toVec(POINTE_NOIRE.lat, POINTE_NOIRE.lon, 1).normalize();
  const beacon = new Group();
  beacon.position.copy(normal);
  beacon.quaternion.setFromUnitVectors(new Vector3(0, 1, 0), normal);
  earth.add(beacon);
  const beamGeo = new CylinderGeometry(0.004, 0.016, 0.5, 14, 1, true);
  beamGeo.translate(0, 0.25, 0);
  beacon.add(new Mesh(beamGeo, flatMaterial(RED, 0.8, 1)));
  const core = new Mesh(new SphereGeometry(0.014, 16, 12), new MeshBasicMaterial({ color: 0xff6a5f }));
  beacon.add(core);
  const glowPos = new Float32Array(normal.clone().multiplyScalar(1.006).toArray());
  const glow = pointsFrom(glowPos, new Float32Array([0.12]), new Float32Array([1]), pointsMaterial(RED, 0.9));
  earth.add(glow);

  const rings = [0, 1, 2].map(() => {
    const mat = flatMaterial(RED, 0, 0);
    const ring = new Mesh(new RingGeometry(0.018, 0.026, 72), mat);
    ring.position.copy(normal.clone().multiplyScalar(1.004));
    ring.quaternion.setFromUnitVectors(new Vector3(0, 0, 1), normal);
    earth.add(ring);
    return { ring, mat, o: 0, s: 1 };
  });

  const state = { intro: reduce ? 1 : 0, scroll: 0, sway: 0 };
  const pointer = { x: 0, y: 0, sx: 0, sy: 0 };
  let kPx = 100;
  let lastOpacity = -1;

  function layout() {
    const w = hero.clientWidth;
    const h = hero.clientHeight;
    if (!w || !h) return;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    const visH = 2 * Math.tan(MathUtils.degToRad(camera.fov / 2)) * CAM_Z;
    const perPx = visH / h;
    const wide = w >= 800;
    const radiusPx = wide ? Math.min(h * 0.43, w * 0.3) : Math.min(w * 0.5, h * 0.3);
    const cx = wide ? w * 0.78 : w * 0.74;
    const cy = wide ? h * 0.52 : h * 0.7;
    root.position.set((cx - w / 2) * perPx, -(cy - h / 2) * perPx, 0);
    root.userData.base = radiusPx * perPx;
    kPx = (h * pixelRatio) / (2 * Math.tan(MathUtils.degToRad(camera.fov / 2))) * root.userData.base;
    earth.children.forEach((c) => { if (c.isPoints) c.material.uniforms.uK.value = kPx; });
    applyState();
    if (reduce) renderOnce();
  }

  function applyState() {
    const intro = state.intro;
    const s = (root.userData.base || 1) * (0.78 + 0.22 * MathUtils.smootherstep(intro, 0, 1));
    root.scale.setScalar(s);
    spin.rotation.y = -MathUtils.degToRad(POINTE_NOIRE.lon) - (1 - intro) * 1.6 + state.sway + state.scroll * 0.9;
    tilt.rotation.x = pointer.sy * 0.12;
    tilt.rotation.y = pointer.sx * 0.18;
    const op = Math.min(1, intro * 1.6);
    if (op !== lastOpacity) { canvas.style.opacity = String(op); lastOpacity = op; }

    arcs.forEach((a, i) => {
      a.line.material.uniforms.uReveal.value = a.reveal;
      a.line.material.uniforms.uHead.value = a.head;
      const idx = MathUtils.clamp(Math.round(a.head * (a.pts.length - 1)), 0, a.pts.length - 1);
      a.pts[idx].toArray(headPos, i * 3);
      headSize[i] = a.head > 0 && a.head < 1.02 ? 0.075 : 0;
    });
    heads.geometry.attributes.position.needsUpdate = true;
    heads.geometry.attributes.aSize.needsUpdate = true;
    rings.forEach((r) => {
      r.mat.uniforms.uOpacity.value = r.o;
      r.ring.scale.setScalar(r.s);
    });
  }

  // Animations GSAP : entrée, tracé des messages, ondes sonar (en boucle)
  const loop = gsap.timeline({ paused: true });
  if (!reduce) {
    gsap.to(state, { intro: 1, duration: 2.6, ease: 'power3.out', delay: 0.15 });
    arcs.forEach((a, i) => {
      gsap.to(a, { reveal: 1.02, duration: 1.6, ease: 'power2.out', delay: 1.0 + i * 0.12 });
      loop.fromTo(a, { head: -0.3 }, {
        head: 1.12, duration: 2.1 + (i % 4) * 0.35, ease: 'power1.inOut', repeat: -1, repeatDelay: 1.2 + (i % 3) * 0.9,
      }, 2.2 + i * 0.55);
    });
    rings.forEach((r, i) => {
      loop.fromTo(r, { s: 1, o: 0.85 }, { s: 11, o: 0, duration: 3.4, ease: 'power1.out', repeat: -1 }, i * 1.13);
    });
    ScrollTrigger.create({
      trigger: hero,
      start: 'top top',
      end: 'bottom top',
      scrub: 0.6,
      onUpdate: (self) => { state.scroll = self.progress; },
    });
  }

  let visible = true;
  let running = false;
  let raf = 0;
  let last = performance.now();
  let time = 0;

  function frame(now) {
    raf = requestAnimationFrame(frame);
    const dt = Math.min((now - last) / 1000, 0.05);
    last = now;
    time += dt;
    pointer.sx += (pointer.x - pointer.sx) * Math.min(dt * 2.5, 1);
    pointer.sy += (pointer.y - pointer.sy) * Math.min(dt * 2.5, 1);
    state.sway = Math.sin(time * 0.17) * 0.42;
    glow.geometry.attributes.aSize.array[0] = 0.11 + Math.sin(time * 2.4) * 0.025;
    glow.geometry.attributes.aSize.needsUpdate = true;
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
    loop.play();
    raf = requestAnimationFrame(frame);
  }

  function stop() {
    running = false;
    cancelAnimationFrame(raf);
    loop.pause();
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

  hero.classList.add('globe--rendered');
  new ResizeObserver(layout).observe(hero);
  layout();

  if (reduce) {
    // Mouvement réduit : une seule image, messages tracés, onde de la balise visible.
    arcs.forEach((a) => { a.reveal = 1.02; a.head = -1; });
    rings.forEach((r, i) => { r.s = 2.5 + i * 2.6; r.o = 0.55 - i * 0.16; });
    renderOnce();
    return;
  }
  start();
}
