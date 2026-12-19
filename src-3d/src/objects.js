// Objets 3D du site HEMIP (toque, engrenage, réseau, livre, fiole), tous en matériaux physiques (PBR).
import {
  Group, Mesh, Shape, ExtrudeGeometry, LatheGeometry, CylinderGeometry, SphereGeometry, BoxGeometry,
  TubeGeometry, CatmullRomCurve3, Vector2, Vector3, Quaternion, MeshPhysicalMaterial, MeshStandardMaterial,
  CanvasTexture, RepeatWrapping, DoubleSide, Path, InstancedMesh, Matrix4, Euler, MathUtils,
} from 'three';

export const PALETTE = {
  blue: 0x23a8eb,
  blueDeep: 0x0a6fa5,
  red: 0xd12c25,
  navy: 0x0c2a45,
  ice: 0xcfefff,
};

function weaveTexture() {
  const c = document.createElement('canvas');
  c.width = 128; c.height = 128;
  const g = c.getContext('2d');
  g.fillStyle = '#808080';
  g.fillRect(0, 0, 128, 128);
  for (let i = 0; i < 128; i += 4) {
    g.fillStyle = '#a0a0a0'; g.fillRect(i, 0, 2, 128);
    g.fillStyle = '#626262'; g.fillRect(0, i, 128, 2);
  }
  const t = new CanvasTexture(c);
  t.wrapS = t.wrapT = RepeatWrapping;
  t.repeat.set(14, 14);
  return t;
}

function roundedRect(w, h, r) {
  const s = new Shape();
  const x = -w / 2, y = -h / 2;
  s.moveTo(x + r, y);
  s.lineTo(x + w - r, y);
  s.quadraticCurveTo(x + w, y, x + w, y + r);
  s.lineTo(x + w, y + h - r);
  s.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
  s.lineTo(x + r, y + h);
  s.quadraticCurveTo(x, y + h, x, y + h - r);
  s.lineTo(x, y + r);
  s.quadraticCurveTo(x, y, x + r, y);
  return s;
}

function shadowed(mesh) {
  mesh.castShadow = true;
  mesh.receiveShadow = true;
  return mesh;
}

/** Toque de diplômé : drap tissé, bouton et cordon bleus, pompon rouge (couleurs HEMIP). */
export function buildCap() {
  const cap = new Group();
  const weave = weaveTexture();

  const fabric = new MeshPhysicalMaterial({
    color: 0x04070b,
    roughness: 0.82,
    metalness: 0,
    sheen: 1,
    sheenColor: 0x2c4c6c,
    sheenRoughness: 0.45,
    bumpMap: weave,
    bumpScale: 0.9,
  });

  // Plateau
  const boardGeo = new ExtrudeGeometry(roundedRect(2.5, 2.5, 0.05), {
    depth: 0.06, bevelEnabled: true, bevelSize: 0.022, bevelThickness: 0.022, bevelSegments: 4, curveSegments: 6,
  });
  boardGeo.rotateX(-Math.PI / 2);
  boardGeo.translate(0, -0.03, 0);
  const board = shadowed(new Mesh(boardGeo, fabric));
  cap.add(board);

  // Calotte sous le plateau
  const profile = [
    new Vector2(0.0, -0.62), new Vector2(0.7, -0.62), new Vector2(0.78, -0.55), new Vector2(0.8, -0.3),
    new Vector2(0.77, -0.06), new Vector2(0.0, -0.06),
  ];
  const skull = shadowed(new Mesh(new LatheGeometry(profile, 56), new MeshPhysicalMaterial({
    color: 0x04070b, roughness: 0.85, sheen: 1, sheenColor: 0x24435f, sheenRoughness: 0.5,
    bumpMap: weave, bumpScale: 0.7, side: DoubleSide,
  })));
  cap.add(skull);

  // Bouton central
  const buttonMat = new MeshPhysicalMaterial({
    color: PALETTE.blue, roughness: 0.22, metalness: 0.1, clearcoat: 1, clearcoatRoughness: 0.12,
  });
  const button = shadowed(new Mesh(new SphereGeometry(0.1, 32, 20, 0, Math.PI * 2, 0, Math.PI / 2), buttonMat));
  button.position.set(0, 0.034, 0);
  cap.add(button);

  // Cordon : du bouton vers un angle, puis il pend
  const cordMat = new MeshPhysicalMaterial({
    color: PALETTE.blue, roughness: 0.38, sheen: 1, sheenColor: 0xbfeaff, sheenRoughness: 0.4,
  });
  const curve = new CatmullRomCurve3([
    new Vector3(0, 0.07, 0),
    new Vector3(0.38, 0.062, 0.34),
    new Vector3(0.82, 0.056, 0.82),
    new Vector3(1.18, 0.05, 1.18),
    new Vector3(1.32, -0.05, 1.32),
    new Vector3(1.34, -0.3, 1.34),
  ]);
  const cord = shadowed(new Mesh(new TubeGeometry(curve, 64, 0.024, 10, false), cordMat));
  cap.add(cord);

  // Pompon (pivot au point d'attache pour pouvoir osciller)
  const tassel = new Group();
  tassel.position.set(1.34, -0.3, 1.34);
  const knot = shadowed(new Mesh(new SphereGeometry(0.07, 24, 16), new MeshPhysicalMaterial({
    color: PALETTE.blueDeep, roughness: 0.3, clearcoat: 0.8,
  })));
  knot.position.y = -0.03;
  tassel.add(knot);

  const silk = new MeshPhysicalMaterial({
    color: PALETTE.red, roughness: 0.34, sheen: 1, sheenColor: 0xff9a94, sheenRoughness: 0.35, clearcoat: 0.25,
  });
  const STRANDS = 72;
  const strandGeo = new CylinderGeometry(0.0085, 0.0045, 0.5, 6, 1);
  strandGeo.translate(0, -0.25, 0);
  const strands = new InstancedMesh(strandGeo, silk, STRANDS);
  strands.castShadow = true;
  const m = new Matrix4();
  const q = new Quaternion();
  for (let i = 0; i < STRANDS; i += 1) {
    const a = (i / STRANDS) * Math.PI * 2 + Math.random() * 0.2;
    const ring = 0.02 + Math.random() * 0.05;
    const splay = 0.1 + Math.random() * 0.2;
    q.setFromEuler(new Euler(Math.sin(a) * splay, 0, -Math.cos(a) * splay));
    m.compose(new Vector3(Math.cos(a) * ring, -0.08, Math.sin(a) * ring), q, new Vector3(1, 0.82 + Math.random() * 0.3, 1));
    strands.setMatrixAt(i, m);
  }
  tassel.add(strands);
  cap.add(tassel);
  cap.userData.tassel = tassel;

  return cap;
}

/** Engrenage en acier brossé (mécanique, maintenance, électromécanique). */
export function buildGear() {
  const teeth = 14;
  const outer = 1.0, root = 0.8, hole = 0.3;
  const shape = new Shape();
  const step = (Math.PI * 2) / teeth;
  for (let i = 0; i < teeth; i += 1) {
    const a = i * step;
    const pts = [
      [root, a - step * 0.5], [root, a - step * 0.24], [outer, a - step * 0.14], [outer, a + step * 0.14],
      [root, a + step * 0.24],
    ];
    pts.forEach(([r, ang], idx) => {
      const x = Math.cos(ang) * r, y = Math.sin(ang) * r;
      if (i === 0 && idx === 0) shape.moveTo(x, y); else shape.lineTo(x, y);
    });
  }
  shape.closePath();
  const bore = new Path();
  bore.absarc(0, 0, hole, 0, Math.PI * 2, true);
  shape.holes.push(bore);
  // Allègements
  for (let i = 0; i < 5; i += 1) {
    const a = (i / 5) * Math.PI * 2;
    const p = new Path();
    p.absarc(Math.cos(a) * 0.55, Math.sin(a) * 0.55, 0.12, 0, Math.PI * 2, true);
    shape.holes.push(p);
  }
  const geo = new ExtrudeGeometry(shape, {
    depth: 0.28, bevelEnabled: true, bevelSize: 0.028, bevelThickness: 0.03, bevelSegments: 3, curveSegments: 16,
  });
  geo.translate(0, 0, -0.14);
  const gear = shadowed(new Mesh(geo, new MeshStandardMaterial({
    color: 0xc2ccd6, metalness: 1, roughness: 0.28,
  })));
  const g = new Group();
  g.add(gear);
  g.userData.spin = gear;
  return g;
}

function between(a, b, radius, material) {
  const dir = new Vector3().subVectors(b, a);
  const len = dir.length();
  const mesh = shadowed(new Mesh(new CylinderGeometry(radius, radius, len, 12), material));
  mesh.position.copy(a).addScaledVector(dir, 0.5);
  mesh.quaternion.setFromUnitVectors(new Vector3(0, 1, 0), dir.normalize());
  return mesh;
}

/** Réseau moléculaire : informatique, réseaux et télécoms. */
export function buildNetwork() {
  const group = new Group();
  const blue = new MeshPhysicalMaterial({ color: PALETTE.blue, roughness: 0.16, clearcoat: 1, clearcoatRoughness: 0.08 });
  const ice = new MeshPhysicalMaterial({ color: PALETTE.ice, roughness: 0.2, clearcoat: 1 });
  const red = new MeshPhysicalMaterial({ color: PALETTE.red, roughness: 0.2, clearcoat: 1 });
  const link = new MeshStandardMaterial({ color: 0xdce6ef, metalness: 0.9, roughness: 0.25 });

  const nodes = [
    [new Vector3(0, 0, 0), 0.26, red],
    [new Vector3(0.85, 0.35, 0.1), 0.18, blue],
    [new Vector3(-0.75, 0.5, -0.2), 0.2, blue],
    [new Vector3(0.2, -0.85, 0.35), 0.17, ice],
    [new Vector3(-0.4, -0.5, -0.75), 0.15, blue],
    [new Vector3(0.55, 0.85, -0.65), 0.13, ice],
  ];
  nodes.forEach(([pos, r, mat]) => {
    const s = shadowed(new Mesh(new SphereGeometry(r, 40, 28), mat));
    s.position.copy(pos);
    group.add(s);
  });
  [[0, 1], [0, 2], [0, 3], [0, 4], [1, 5], [2, 4], [3, 4], [1, 3]].forEach(([i, j]) => {
    group.add(between(nodes[i][0], nodes[j][0], 0.03, link));
  });
  return group;
}

/** Livre relié : savoir, management, droit. */
export function buildBook() {
  const group = new Group();
  const cover = new MeshPhysicalMaterial({ color: PALETTE.navy, roughness: 0.5, clearcoat: 0.35, clearcoatRoughness: 0.4, sheen: 0.6, sheenColor: 0x2f5f8c });
  const pagesMat = new MeshStandardMaterial({ color: 0xf1ead6, roughness: 0.92 });

  const W = 1.5, D = 1.08, T = 0.036;
  const pages = shadowed(new Mesh(new BoxGeometry(W - 0.07, 0.2, D - 0.05), pagesMat));
  pages.position.set(0.02, 0, 0);
  const top = shadowed(new Mesh(new BoxGeometry(W, T, D), cover));
  top.position.y = 0.118;
  const bottom = top.clone();
  bottom.position.y = -0.118;
  const spine = shadowed(new Mesh(new BoxGeometry(T, 0.272, D), cover));
  spine.position.x = -W / 2 + T / 2;
  const band = shadowed(new Mesh(new BoxGeometry(0.34, 0.004, D + 0.002), new MeshPhysicalMaterial({
    color: PALETTE.blue, roughness: 0.3, clearcoat: 0.6,
  })));
  band.position.set(0.1, 0.138, 0);
  const ribbon = shadowed(new Mesh(new BoxGeometry(0.05, 0.004, 0.42), new MeshPhysicalMaterial({
    color: PALETTE.red, roughness: 0.4, sheen: 1, sheenColor: 0xff9a94,
  })));
  ribbon.position.set(0.5, -0.0, D / 2 + 0.2);
  ribbon.rotation.x = 0;
  group.add(pages, top, bottom, spine, band, ribbon);
  return group;
}

/** Fiole d'Erlenmeyer (laboratoire de chimie, génie des procédés). */
export function buildFlask({ transmission }) {
  const group = new Group();
  const outer = [
    [0.0, 0.0], [0.62, 0.0], [0.7, 0.05], [0.72, 0.14], [0.58, 0.5], [0.38, 0.92], [0.27, 1.2],
    [0.24, 1.32], [0.24, 1.55], [0.3, 1.6], [0.3, 1.63],
  ].map(([x, y]) => new Vector2(x, y));
  const glass = new MeshPhysicalMaterial(transmission ? {
    color: 0xffffff, metalness: 0, roughness: 0.03, transmission: 1, thickness: 0.28, ior: 1.5,
    clearcoat: 1, clearcoatRoughness: 0.03, attenuationColor: 0xcfefff, attenuationDistance: 3, side: DoubleSide,
  } : {
    color: 0xcfefff, metalness: 0, roughness: 0.05, transparent: true, opacity: 0.26, clearcoat: 1, side: DoubleSide,
  });
  const body = new Mesh(new LatheGeometry(outer, 72), glass);
  body.castShadow = true;

  const liquidProfile = [
    [0.0, 0.03], [0.58, 0.03], [0.65, 0.08], [0.66, 0.15], [0.54, 0.46], [0.5, 0.56], [0.0, 0.56],
  ].map(([x, y]) => new Vector2(x, y));
  const liquid = new Mesh(new LatheGeometry(liquidProfile, 64), new MeshPhysicalMaterial({
    color: PALETTE.blue, roughness: 0.08, transparent: true, opacity: 0.88, emissive: 0x0a5a8a, emissiveIntensity: 0.35,
    clearcoat: 1, side: DoubleSide,
  }));
  group.add(liquid, body);
  group.position.y = -0.8;
  const holder = new Group();
  holder.add(group);
  return holder;
}

export { MathUtils };
