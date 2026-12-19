// Réseau de savoir : nœuds lumineux reliés, profondeur de champ, réaction au curseur et au scroll.
import {
  WebGLRenderer, Scene, PerspectiveCamera, BufferGeometry, BufferAttribute, Points, LineSegments,
  ShaderMaterial, AdditiveBlending, CustomBlending, OneFactor, Color, Vector3, Group, MathUtils,
} from 'three';

const BLUE = new Color('#23a8eb');
const ICE = new Color('#cfefff');
const RED = new Color('#d12c25');

const VERTEX = /* glsl */`
  attribute float aSize;
  attribute float aPhase;
  attribute vec3 aColor;
  uniform float uTime;
  uniform float uPixelRatio;
  uniform float uFocus;
  varying vec3 vColor;
  varying float vAlpha;
  varying float vBlur;
  void main() {
    vec4 mv = modelViewMatrix * vec4(position, 1.0);
    float depth = -mv.z;
    float coc = clamp(abs(depth - uFocus) / uFocus, 0.0, 1.0);
    float twinkle = 0.78 + 0.22 * sin(uTime * 1.6 + aPhase * 6.2831);
    gl_PointSize = aSize * uPixelRatio * (1.0 + coc * 1.9) * (26.0 / depth);
    vColor = aColor;
    vBlur = coc;
    vAlpha = twinkle * (1.0 - coc * 0.5);
    gl_Position = projectionMatrix * mv;
  }
`;

const FRAGMENT = /* glsl */`
  varying vec3 vColor;
  varying float vAlpha;
  varying float vBlur;
  void main() {
    float d = length(gl_PointCoord - 0.5);
    if (d > 0.5) discard;
    float core = pow(smoothstep(0.5, 0.0, d), 2.2);
    float disc = smoothstep(0.5, 0.4, d) * 0.28 + smoothstep(0.5, 0.0, d) * 0.22;
    float a = mix(core, disc, vBlur);
    gl_FragColor = vec4(vColor * 1.25, a * vAlpha);
  }
`;

export function initHeroNetwork(hero, { reduce }) {
  const canvas = document.createElement('canvas');
  canvas.className = 'hero-3d';
  canvas.setAttribute('aria-hidden', 'true');
  hero.insertBefore(canvas, hero.querySelector('.hero-content'));

  let renderer;
  try {
    renderer = new WebGLRenderer({ canvas, alpha: true, antialias: true, powerPreference: 'high-performance' });
  } catch (e) {
    canvas.remove();
    return;
  }

  const small = window.innerWidth < 768;
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, small ? 1.25 : 1.75));
  renderer.setClearColor(0x000000, 0);

  const scene = new Scene();
  const camera = new PerspectiveCamera(50, 1, 0.1, 100);
  const CAMERA_Z = 18;
  camera.position.set(0, 0, CAMERA_Z);

  const COUNT = small ? 44 : 100;
  const MAX_LINKS = COUNT * 7;
  const LINK_DIST = small ? 5.2 : 4.4;

  // Positions normalisées [-1, 1]³ : projetées dans le volume visible à chaque redimensionnement.
  const norm = new Float32Array(COUNT * 3);
  const vel = new Float32Array(COUNT * 3);
  const world = new Float32Array(COUNT * 3);
  const colors = new Float32Array(COUNT * 3);
  const sizes = new Float32Array(COUNT);
  const phases = new Float32Array(COUNT);

  for (let i = 0; i < COUNT; i += 1) {
    norm[i * 3] = Math.random() * 2 - 1;
    norm[i * 3 + 1] = Math.random() * 2 - 1;
    norm[i * 3 + 2] = Math.random() * 2 - 1;
    vel[i * 3] = (Math.random() - 0.5) * 0.0011;
    vel[i * 3 + 1] = (Math.random() - 0.5) * 0.0009;
    vel[i * 3 + 2] = (Math.random() - 0.5) * 0.0007;
    const roll = Math.random();
    const c = roll < 0.07 ? RED : roll < 0.4 ? ICE : BLUE;
    colors[i * 3] = c.r; colors[i * 3 + 1] = c.g; colors[i * 3 + 2] = c.b;
    sizes[i] = 5 + Math.random() * 8;
    phases[i] = Math.random();
  }

  const group = new Group();
  scene.add(group);

  const pointGeo = new BufferGeometry();
  pointGeo.setAttribute('position', new BufferAttribute(world, 3));
  pointGeo.setAttribute('aColor', new BufferAttribute(colors, 3));
  pointGeo.setAttribute('aSize', new BufferAttribute(sizes, 1));
  pointGeo.setAttribute('aPhase', new BufferAttribute(phases, 1));
  const pointMat = new ShaderMaterial({
    vertexShader: VERTEX,
    fragmentShader: FRAGMENT,
    transparent: true,
    depthWrite: false,
    blending: AdditiveBlending,
    uniforms: {
      uTime: { value: 0 },
      uPixelRatio: { value: renderer.getPixelRatio() },
      uFocus: { value: CAMERA_Z },
    },
  });
  const points = new Points(pointGeo, pointMat);
  points.frustumCulled = false;
  group.add(points);

  const linePos = new Float32Array(MAX_LINKS * 6);
  const lineCol = new Float32Array(MAX_LINKS * 6);
  const lineGeo = new BufferGeometry();
  lineGeo.setAttribute('position', new BufferAttribute(linePos, 3));
  lineGeo.setAttribute('color', new BufferAttribute(lineCol, 3));
  lineGeo.setDrawRange(0, 0);
  // Additif prémultiplié : la luminosité des liaisons s'ajoute sans rendre le canvas opaque.
  const lines = new LineSegments(lineGeo, new ShaderMaterial({
    vertexShader: 'attribute vec3 color; varying vec3 vC; void main(){ vC = color; gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0); }',
    fragmentShader: 'varying vec3 vC; void main(){ gl_FragColor = vec4(vC, max(vC.r, max(vC.g, vC.b))); }',
    transparent: true,
    depthWrite: false,
    blending: CustomBlending,
    blendSrc: OneFactor,
    blendDst: OneFactor,
    blendSrcAlpha: OneFactor,
    blendDstAlpha: OneFactor,
  }));
  lines.frustumCulled = false;
  group.add(lines);

  const bounds = { x: 16, y: 9, z: 7 };
  const pointer = { x: 0, y: 0, active: false, wx: 0, wy: 0 };
  const smooth = { x: 0, y: 0 };
  let visible = true;
  let running = false;
  let raf = 0;
  let last = performance.now();
  let elapsed = 0;

  function resize() {
    const w = hero.clientWidth;
    const h = hero.clientHeight;
    if (!w || !h) return;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    const visH = 2 * Math.tan(MathUtils.degToRad(camera.fov / 2)) * CAMERA_Z;
    bounds.y = (visH / 2) * 1.08;
    bounds.x = (visH * camera.aspect / 2) * 1.08;
    if (reduce) render();
  }

  function updateLinks() {
    let n = 0;
    const link = (ax, ay, az, bx, by, bz, strength, cA, cB) => {
      if (n >= MAX_LINKS) return;
      const o = n * 6;
      linePos[o] = ax; linePos[o + 1] = ay; linePos[o + 2] = az;
      linePos[o + 3] = bx; linePos[o + 4] = by; linePos[o + 5] = bz;
      lineCol[o] = cA.r * strength; lineCol[o + 1] = cA.g * strength; lineCol[o + 2] = cA.b * strength;
      lineCol[o + 3] = cB.r * strength; lineCol[o + 4] = cB.g * strength; lineCol[o + 5] = cB.b * strength;
      n += 1;
    };
    const tmpA = new Color();
    const tmpB = new Color();
    for (let i = 0; i < COUNT; i += 1) {
      const ax = world[i * 3], ay = world[i * 3 + 1], az = world[i * 3 + 2];
      tmpA.setRGB(colors[i * 3], colors[i * 3 + 1], colors[i * 3 + 2]);
      for (let j = i + 1; j < COUNT; j += 1) {
        const dx = ax - world[j * 3], dy = ay - world[j * 3 + 1], dz = az - world[j * 3 + 2];
        const d2 = dx * dx + dy * dy + dz * dz;
        if (d2 > LINK_DIST * LINK_DIST) continue;
        const strength = (1 - Math.sqrt(d2) / LINK_DIST) * 0.9;
        tmpB.setRGB(colors[j * 3], colors[j * 3 + 1], colors[j * 3 + 2]);
        link(ax, ay, az, world[j * 3], world[j * 3 + 1], world[j * 3 + 2], strength, tmpA, tmpB);
      }
      if (pointer.active) {
        const dx = ax - pointer.wx, dy = ay - pointer.wy;
        const d = Math.hypot(dx, dy);
        if (d < 5.2) {
          link(ax, ay, az, pointer.wx, pointer.wy, 0, (1 - d / 5.2) * 1.1, tmpA, ICE);
        }
      }
    }
    lineGeo.setDrawRange(0, n * 2);
    lineGeo.attributes.position.needsUpdate = true;
    lineGeo.attributes.color.needsUpdate = true;
  }

  function step(dt) {
    for (let i = 0; i < COUNT; i += 1) {
      const k = i * 3;
      norm[k] += vel[k] * dt * 60;
      norm[k + 1] += vel[k + 1] * dt * 60;
      norm[k + 2] += vel[k + 2] * dt * 60;
      for (let a = 0; a < 3; a += 1) {
        if (norm[k + a] > 1 || norm[k + a] < -1) {
          vel[k + a] *= -1;
          norm[k + a] = MathUtils.clamp(norm[k + a], -1, 1);
        }
      }
      let x = norm[k] * bounds.x;
      let y = norm[k + 1] * bounds.y;
      const z = norm[k + 2] * bounds.z;
      if (pointer.active) {
        const dx = x - pointer.wx, dy = y - pointer.wy;
        const d = Math.hypot(dx, dy) || 1;
        if (d < 4) {
          const pull = (1 - d / 4) * 0.35;
          x += (pointer.wx - x) * pull * 0.12;
          y += (pointer.wy - y) * pull * 0.12;
        }
      }
      world[k] = x; world[k + 1] = y; world[k + 2] = z;
    }
    pointGeo.attributes.position.needsUpdate = true;
  }

  function render() {
    if (reduce) {
      step(0);
      updateLinks();
    }
    renderer.render(scene, camera);
  }

  function frame(now) {
    raf = requestAnimationFrame(frame);
    const dt = Math.min((now - last) / 1000, 0.05);
    last = now;
    elapsed += dt;

    // Parallaxe du curseur et du scroll.
    smooth.x += (pointer.x - smooth.x) * Math.min(dt * 3, 1);
    smooth.y += (pointer.y - smooth.y) * Math.min(dt * 3, 1);
    camera.position.x = smooth.x * 1.4;
    camera.position.y = smooth.y * 0.9;
    camera.lookAt(0, 0, 0);

    const progress = MathUtils.clamp(window.scrollY / Math.max(hero.clientHeight, 1), 0, 1);
    group.position.y = progress * 3.5;
    canvas.style.opacity = String(1 - progress * 1.15);

    // Point du curseur dans le plan z = 0.
    const v = new Vector3(smooth.x, smooth.y, 0.5).unproject(camera);
    const dir = v.sub(camera.position).normalize();
    const t = -camera.position.z / dir.z;
    pointer.wx = camera.position.x + dir.x * t;
    pointer.wy = camera.position.y + dir.y * t - group.position.y;

    pointMat.uniforms.uTime.value = elapsed;
    step(dt);
    updateLinks();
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
    pointer.active = true;
  });
  hero.addEventListener('pointerleave', () => { pointer.active = false; pointer.x = 0; pointer.y = 0; });

  if ('IntersectionObserver' in window) {
    new IntersectionObserver((entries) => {
      visible = entries[0].isIntersecting;
      if (visible) start(); else stop();
    }, { threshold: 0 }).observe(hero);
  }
  document.addEventListener('visibilitychange', () => { if (document.hidden) stop(); else start(); });

  if ('ResizeObserver' in window) new ResizeObserver(resize).observe(hero);
  window.addEventListener('resize', resize);

  resize();
  canvas.classList.add('is-ready');
  if (reduce) render(); else start();
}
