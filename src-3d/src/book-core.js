// Livre 3D partagé par la bannière et la scène de la Bibliothèque.
// L'état tient dans update({ open, p }) :
//   open : 0 (fermé) → 1 (grand ouvert)
//   p(j) : avancement de la feuille j, de 0 (pile de droite) à 1 (pile de gauche).
// Les feuilles sont recyclées (une vingtaine de meshes pour un nombre de pages illimité).
import {
  Group, Mesh, PlaneGeometry, BoxGeometry, MeshStandardMaterial, CanvasTexture, SRGBColorSpace,
  FrontSide, BackSide, MathUtils, RepeatWrapping,
} from 'three';
import { seeded } from './scene-utils.js';

export const PW = 2.0; // largeur d'une page
export const PH = 2.8; // hauteur d'une page
const T = 0.014; // épaisseur d'une feuille dans la pile
export const BLOCK = 0.34; // épaisseur du bloc de pages sous les feuilles visibles
const CT = 0.06; // épaisseur d'un plat de couverture
const R = 7; // feuilles visibles dans la pile de droite
const K = 7; // feuilles visibles dans la pile de gauche
const SLOTS = R + K + 12;
const SEG = 22;
const M = 7; // nombre de visuels de pages différents
export const STACK_TOP = BLOCK + R * T;

const NAVY = '#0b2f4e';
const GOLD = ['#f6dc9b', '#d9a441', '#a8741f', '#e8c36d'];

const SENTENCES = [
  "L'étude porte sur l'amélioration des processus de formation au sein de l'établissement.",
  'Les résultats obtenus confirment l’hypothèse formulée en début de recherche.',
  'Une enquête a été menée auprès de cent vingt étudiants de licence et de master.',
  'Le dispositif proposé réduit sensiblement les délais de traitement des dossiers.',
  "Cette approche s'appuie sur les travaux de plusieurs auteurs du domaine.",
  'La méthodologie combine une analyse documentaire et des entretiens semi-directifs.',
  'Les données collectées ont été traitées puis comparées aux valeurs de référence.',
  "Ces observations ouvrent des perspectives pour les futures promotions de l'institut.",
  'Chaque étape du protocole a été validée par le directeur de mémoire.',
  'Les limites de cette recherche sont discutées dans la dernière partie du document.',
];

function makeCanvas(w, h) {
  const c = document.createElement('canvas');
  c.width = w;
  c.height = h;
  return c;
}

function toTexture(canvas, aniso) {
  const t = new CanvasTexture(canvas);
  t.colorSpace = SRGBColorSpace;
  t.anisotropy = aniso;
  return t;
}

function setSpacing(g, px) {
  if ('letterSpacing' in g) g.letterSpacing = `${px}px`;
}

function wrap(g, text, maxW) {
  const words = text.split(' ');
  const lines = [];
  let line = '';
  words.forEach((word) => {
    const test = line ? `${line} ${word}` : word;
    if (g.measureText(test).width > maxW && line) {
      lines.push(line);
      line = word;
    } else {
      line = test;
    }
  });
  if (line) lines.push(line);
  return lines;
}

function paragraph(g, text, x, y, w, lh, font, color, maxLines = 99) {
  g.font = font;
  g.fillStyle = color;
  g.textBaseline = 'alphabetic';
  setSpacing(g, 0);
  const lines = wrap(g, text, w).slice(0, maxLines);
  lines.forEach((line, i) => g.fillText(line, x, y + i * lh));
  return y + lines.length * lh;
}

function paperBase(g, w, h, spineLeft, rand) {
  const grad = g.createLinearGradient(0, 0, w, 0);
  grad.addColorStop(0, '#fcf8ef');
  grad.addColorStop(1, '#f5eedd');
  g.fillStyle = grad;
  g.fillRect(0, 0, w, h);
  for (let i = 0; i < 900; i += 1) {
    g.fillStyle = `rgba(110,85,40,${(rand() * 0.05).toFixed(3)})`;
    g.fillRect(rand() * w, rand() * h, 1.4, 1.4);
  }
  // Ombre du pli près de la reliure
  const gw = 96;
  const x0 = spineLeft ? 0 : w;
  const x1 = spineLeft ? gw : w - gw;
  const sg = g.createLinearGradient(x0, 0, x1, 0);
  sg.addColorStop(0, 'rgba(58,38,10,.40)');
  sg.addColorStop(0.35, 'rgba(58,38,10,.12)');
  sg.addColorStop(1, 'rgba(58,38,10,0)');
  g.fillStyle = sg;
  g.fillRect(spineLeft ? 0 : w - gw, 0, gw, h);
}

function chrome(g, w, h, spineLeft, no) {
  const ink = '#8a97a4';
  g.fillStyle = ink;
  g.font = '600 11px "DM Sans", Arial, sans-serif';
  setSpacing(g, 2.4);
  g.textAlign = spineLeft ? 'right' : 'left';
  g.fillText("HEMIP · MÉMOIRE DE FIN D'ÉTUDES", spineLeft ? w - 50 : 50, 40);
  g.strokeStyle = 'rgba(138,151,164,.5)';
  g.lineWidth = 1;
  g.beginPath();
  g.moveTo(50, 52);
  g.lineTo(w - 50, 52);
  g.stroke();
  g.textAlign = 'center';
  g.font = '500 14px "Playfair Display", Georgia, serif';
  setSpacing(g, 0);
  g.fillStyle = '#6d7b89';
  g.fillText(String(no), w / 2, h - 34);
  g.textAlign = 'left';
}

function drawBars(g, x, y, w, h, rand) {
  g.strokeStyle = '#b9c4cf';
  g.lineWidth = 1.2;
  g.beginPath();
  g.moveTo(x, y);
  g.lineTo(x, y + h);
  g.lineTo(x + w, y + h);
  g.stroke();
  const colors = ['#23a8eb', '#0f4a73', '#d9a441', '#23a8eb', '#0f4a73'];
  const n = 5;
  const bw = (w - 30) / n - 10;
  for (let i = 0; i < n; i += 1) {
    const bh = (0.3 + rand() * 0.62) * (h - 18);
    g.fillStyle = colors[i];
    g.fillRect(x + 16 + i * (bw + 10), y + h - bh, bw, bh);
    g.fillStyle = '#6d7b89';
    g.font = '600 10px "DM Sans", Arial, sans-serif';
    g.textAlign = 'center';
    g.fillText(`S${i + 1}`, x + 16 + i * (bw + 10) + bw / 2, y + h + 14);
  }
  g.textAlign = 'left';
}

function drawCurve(g, x, y, w, h, rand) {
  g.strokeStyle = '#b9c4cf';
  g.lineWidth = 1.2;
  g.beginPath();
  g.moveTo(x, y);
  g.lineTo(x, y + h);
  g.lineTo(x + w, y + h);
  g.stroke();
  for (let i = 1; i < 4; i += 1) {
    g.strokeStyle = 'rgba(185,196,207,.45)';
    g.beginPath();
    g.moveTo(x, y + (h / 4) * i);
    g.lineTo(x + w, y + (h / 4) * i);
    g.stroke();
  }
  const pts = [];
  for (let i = 0; i <= 6; i += 1) pts.push([x + (w / 6) * i, y + h - (0.18 + rand() * 0.6 + i * 0.03) * h]);
  g.strokeStyle = '#0a6fa5';
  g.lineWidth = 2.6;
  g.beginPath();
  pts.forEach((p, i) => (i ? g.lineTo(p[0], p[1]) : g.moveTo(p[0], p[1])));
  g.stroke();
  pts.forEach((p) => {
    g.fillStyle = '#fff';
    g.beginPath();
    g.arc(p[0], p[1], 4.4, 0, Math.PI * 2);
    g.fill();
    g.strokeStyle = '#23a8eb';
    g.lineWidth = 2;
    g.stroke();
  });
}

function drawTable(g, x, y, w, rand) {
  const rows = 5;
  const rh = 30;
  g.fillStyle = '#0f4a73';
  g.fillRect(x, y, w, rh);
  g.fillStyle = '#fff';
  g.font = '700 12px "DM Sans", Arial, sans-serif';
  ['Indicateur', 'Avant', 'Après'].forEach((label, i) => g.fillText(label, x + 12 + (w / 3) * i, y + 20));
  for (let r = 1; r <= rows; r += 1) {
    if (r % 2 === 0) {
      g.fillStyle = 'rgba(35,168,235,.09)';
      g.fillRect(x, y + r * rh, w, rh);
    }
    g.fillStyle = '#3d4b5a';
    g.font = '500 12px "DM Sans", Arial, sans-serif';
    g.fillText(`Critère ${r}`, x + 12, y + r * rh + 20);
    g.fillText(`${Math.round(20 + rand() * 40)} %`, x + 12 + w / 3, y + r * rh + 20);
    g.fillStyle = '#0a6fa5';
    g.font = '700 12px "DM Sans", Arial, sans-serif';
    g.fillText(`${Math.round(55 + rand() * 40)} %`, x + 12 + (w / 3) * 2, y + r * rh + 20);
  }
  g.strokeStyle = 'rgba(15,74,115,.35)';
  g.strokeRect(x, y, w, rh * (rows + 1));
}

function drawFlow(g, x, y, w) {
  const bw = (w - 50) / 3;
  const labels = ['Collecte', 'Analyse', 'Validation'];
  labels.forEach((label, i) => {
    const bx = x + i * (bw + 25);
    g.fillStyle = i === 1 ? '#0f4a73' : '#eaf6fd';
    g.strokeStyle = '#23a8eb';
    g.lineWidth = 1.8;
    g.beginPath();
    g.roundRect(bx, y, bw, 52, 10);
    g.fill();
    g.stroke();
    g.fillStyle = i === 1 ? '#fff' : '#0f4a73';
    g.font = '700 13px "DM Sans", Arial, sans-serif';
    g.textAlign = 'center';
    g.fillText(label, bx + bw / 2, y + 31);
    if (i < 2) {
      g.strokeStyle = '#d9a441';
      g.lineWidth = 2.2;
      g.beginPath();
      g.moveTo(bx + bw + 3, y + 26);
      g.lineTo(bx + bw + 22, y + 26);
      g.stroke();
      g.fillStyle = '#d9a441';
      g.beginPath();
      g.moveTo(bx + bw + 22, y + 20);
      g.lineTo(bx + bw + 24, y + 26);
      g.lineTo(bx + bw + 22, y + 32);
      g.fill();
    }
  });
  g.textAlign = 'left';
}

function pageBody(g, w, h, k, spineLeft, rand) {
  const x = spineLeft ? 76 : 54;
  const cw = w - 130;
  const pick = (n) => SENTENCES[(k * 3 + n) % SENTENCES.length];
  const body = '500 13.4px "DM Sans", Arial, sans-serif';
  const ink = '#33414f';
  let y = 96;

  const heading = (kicker, title) => {
    g.fillStyle = '#0a6fa5';
    g.font = '700 11px "DM Sans", Arial, sans-serif';
    setSpacing(g, 2.2);
    g.fillText(kicker, x, y);
    setSpacing(g, 0);
    y += 36;
    g.fillStyle = '#0c2a45';
    g.font = '600 29px "Playfair Display", Georgia, serif';
    g.fillText(title, x, y);
    y += 14;
    g.fillStyle = '#d9a441';
    g.fillRect(x, y, 46, 3);
    y += 32;
  };
  const caption = (text) => {
    g.fillStyle = '#6d7b89';
    g.font = 'italic 500 12px "Playfair Display", Georgia, serif';
    g.fillText(text, x, y);
    y += 26;
  };
  const text = (n, lines) => {
    y = paragraph(g, `${pick(n)} ${pick(n + 1)} ${pick(n + 2)}`, x, y, cw, 21.5, body, ink, lines) + 12;
  };

  switch (k % M) {
    case 0:
      heading('CHAPITRE 1', 'Introduction générale');
      text(0, 6);
      text(3, 6);
      text(6, 5);
      break;
    case 1:
      heading('SECTION 2.1', 'Analyse des données');
      text(1, 4);
      drawBars(g, x, y + 8, cw, 190, rand);
      y += 236;
      caption('Figure 2.1 — Évolution sur cinq semestres');
      text(4, 4);
      break;
    case 2:
      heading('SECTION 2.3', 'Méthodologie retenue');
      text(2, 4);
      ['Revue documentaire', 'Enquête de terrain', 'Entretiens avec les encadrants'].forEach((item) => {
        g.fillStyle = '#23a8eb';
        g.beginPath();
        g.arc(x + 6, y - 4, 4, 0, Math.PI * 2);
        g.fill();
        g.fillStyle = ink;
        g.font = body;
        g.fillText(item, x + 22, y);
        y += 26;
      });
      y += 12;
      text(5, 5);
      break;
    case 3:
      heading('SECTION 3.2', 'Résultats comparés');
      text(3, 3);
      drawTable(g, x, y + 6, cw, rand);
      y += 6 + 30 * 6 + 28;
      caption('Tableau 3.1 — Synthèse des indicateurs');
      text(7, 4);
      break;
    case 4:
      heading('SECTION 3.4', 'Architecture proposée');
      text(4, 4);
      drawFlow(g, x, y + 6, cw);
      y += 84;
      caption('Figure 3.2 — Processus de validation');
      text(8, 6);
      break;
    case 5:
      heading('SECTION 4.1', 'Discussion');
      text(5, 3);
      drawCurve(g, x, y + 8, cw, 170, rand);
      y += 214;
      caption('Figure 4.1 — Tendance observée');
      text(9, 5);
      break;
    default:
      heading('CHAPITRE 5', 'Conclusion et perspectives');
      g.fillStyle = 'rgba(35,168,235,.16)';
      g.font = '700 110px "Playfair Display", Georgia, serif';
      g.fillText('“', x - 6, y + 38);
      y = paragraph(g, 'Comprendre pour transmettre : tel est le sens de ce travail.', x + 54, y + 4, cw - 54, 28, 'italic 600 21px "Playfair Display", Georgia, serif', '#0f4a73', 4) + 24;
      text(0, 5);
      text(6, 4);
  }
}

function pageTexture(k, spineLeft, no, aniso) {
  const w = 512;
  const h = 716;
  const c = makeCanvas(w, h);
  const g = c.getContext('2d');
  const rand = seeded(9000 + k * 37 + (spineLeft ? 0 : 500));
  paperBase(g, w, h, spineLeft, rand);
  pageBody(g, w, h, k, spineLeft, rand);
  chrome(g, w, h, spineLeft, no);
  const t = toTexture(c, aniso);
  if (!spineLeft) {
    // Face arrière : la texture est dessinée telle qu'on la voit, la reliure à droite.
    t.repeat.set(-1, 1);
    t.offset.set(1, 0);
  }
  return t;
}

function titleTexture(aniso) {
  const w = 512;
  const h = 716;
  const c = makeCanvas(w, h);
  const g = c.getContext('2d');
  const rand = seeded(777);
  paperBase(g, w, h, true, rand);
  g.textAlign = 'center';
  g.fillStyle = '#0a6fa5';
  g.font = '700 11px "DM Sans", Arial, sans-serif';
  setSpacing(g, 3);
  g.fillText('HAUTE ÉCOLE DE MANAGEMENT', w / 2 + 20, 120);
  g.fillText("ET D'INGÉNIERIE LA PERCÉE", w / 2 + 20, 140);
  g.strokeStyle = '#d9a441';
  g.lineWidth = 1.5;
  g.beginPath();
  g.moveTo(w / 2 - 60 + 20, 168);
  g.lineTo(w / 2 + 100, 168);
  g.stroke();
  g.fillStyle = '#0c2a45';
  g.font = '700 54px "Playfair Display", Georgia, serif';
  setSpacing(g, 0);
  g.fillText('Mémoire', w / 2 + 20, 280);
  g.font = 'italic 600 30px "Playfair Display", Georgia, serif';
  g.fillStyle = '#0f4a73';
  g.fillText("de fin d'études", w / 2 + 20, 326);
  g.fillStyle = '#23a8eb';
  g.fillRect(w / 2 + 20 - 30, 362, 60, 3);
  g.fillStyle = '#536477';
  g.font = '500 14px "DM Sans", Arial, sans-serif';
  g.fillText('Bibliothèque numérique', w / 2 + 20, 410);
  g.font = '700 46px "Playfair Display", Georgia, serif';
  g.fillStyle = '#d9a441';
  g.fillText('HEMIP', w / 2 + 20, 600);
  g.textAlign = 'left';
  return toTexture(c, aniso);
}

function dedicationTexture(aniso) {
  const w = 512;
  const h = 716;
  const c = makeCanvas(w, h);
  const g = c.getContext('2d');
  const rand = seeded(778);
  paperBase(g, w, h, false, rand);
  g.textAlign = 'center';
  g.fillStyle = '#0f4a73';
  g.font = 'italic 600 24px "Playfair Display", Georgia, serif';
  g.fillText('À toutes celles et à tous ceux', w / 2 - 20, 320);
  g.fillText('qui apprennent.', w / 2 - 20, 358);
  g.fillStyle = '#d9a441';
  g.fillRect(w / 2 - 20 - 24, 392, 48, 3);
  g.textAlign = 'left';
  const t = toTexture(c, aniso);
  t.repeat.set(-1, 1);
  t.offset.set(1, 0);
  return t;
}

function coverTexture(aniso) {
  const w = 780;
  const h = 1096;
  const c = makeCanvas(w, h);
  const g = c.getContext('2d');
  const rand = seeded(4242);
  const base = g.createLinearGradient(0, 0, w, h);
  base.addColorStop(0, '#0f3d63');
  base.addColorStop(0.55, '#0a2f4e');
  base.addColorStop(1, '#061c33');
  g.fillStyle = base;
  g.fillRect(0, 0, w, h);
  for (let i = 0; i < 9000; i += 1) {
    g.fillStyle = rand() > 0.5 ? 'rgba(255,255,255,.045)' : 'rgba(0,0,0,.09)';
    g.fillRect(rand() * w, rand() * h, 1.6, 1.6);
  }
  // Rainure de la charnière
  g.fillStyle = 'rgba(0,0,0,.4)';
  g.fillRect(58, 0, 5, h);
  g.fillStyle = 'rgba(255,255,255,.1)';
  g.fillRect(63, 0, 2, h);

  const foil = g.createLinearGradient(0, 120, 0, 980);
  GOLD.forEach((color, i) => foil.addColorStop(i / (GOLD.length - 1), color));
  g.strokeStyle = foil;
  g.lineWidth = 5;
  g.strokeRect(96, 62, w - 150, h - 124);
  g.strokeStyle = 'rgba(127,208,247,.75)';
  g.lineWidth = 1.6;
  g.strokeRect(112, 78, w - 182, h - 156);
  [[112, 78], [w - 70, 78], [112, h - 78], [w - 70, h - 78]].forEach(([qx, qy]) => {
    g.fillStyle = foil;
    g.beginPath();
    g.moveTo(qx, qy - 11);
    g.lineTo(qx + 11, qy);
    g.lineTo(qx, qy + 11);
    g.lineTo(qx - 11, qy);
    g.closePath();
    g.fill();
  });

  // Livre ouvert au centre
  const cx = 435;
  const cy = 360;
  g.save();
  g.translate(cx, cy);
  g.scale(1.25, 1.25);
  g.lineWidth = 4;
  g.strokeStyle = foil;
  g.fillStyle = 'rgba(255,255,255,.05)';
  [-1, 1].forEach((s) => {
    g.beginPath();
    g.moveTo(0, 52);
    g.bezierCurveTo(s * 30, 30, s * 70, 26, s * 104, 38);
    g.lineTo(s * 104, -44);
    g.bezierCurveTo(s * 70, -56, s * 30, -54, 0, -32);
    g.closePath();
    g.fill();
    g.stroke();
    g.lineWidth = 2;
    for (let i = 0; i < 4; i += 1) {
      g.beginPath();
      g.moveTo(s * 14, -14 + i * 16 + 6);
      g.bezierCurveTo(s * 40, -26 + i * 16 + 6, s * 66, -28 + i * 16 + 8, s * 90, -20 + i * 16 + 4);
      g.stroke();
    }
    g.lineWidth = 4;
  });
  g.restore();
  g.fillStyle = foil;
  g.beginPath();
  for (let i = 0; i < 8; i += 1) {
    const a = (i / 8) * Math.PI * 2;
    const rr = i % 2 ? 6 : 15;
    g.lineTo(cx + Math.cos(a) * rr, cy - 130 + Math.sin(a) * rr);
  }
  g.fill();

  g.textAlign = 'center';
  g.fillStyle = foil;
  g.shadowColor = 'rgba(0,0,0,.45)';
  g.shadowBlur = 10;
  g.shadowOffsetY = 4;
  g.font = '700 132px "Playfair Display", Georgia, serif';
  setSpacing(g, 4);
  g.fillText('HEMIP', cx, 640);
  g.shadowColor = 'transparent';
  g.fillStyle = '#9fdcfb';
  g.font = '600 46px "DM Sans", Arial, sans-serif';
  setSpacing(g, 17);
  g.fillText('MÉMOIRES', cx + 8, 728);
  g.strokeStyle = foil;
  g.lineWidth = 2.4;
  g.beginPath();
  g.moveTo(cx - 150, 786);
  g.lineTo(cx + 150, 786);
  g.stroke();
  g.fillStyle = foil;
  g.beginPath();
  g.moveTo(cx, 772);
  g.lineTo(cx + 12, 786);
  g.lineTo(cx, 800);
  g.lineTo(cx - 12, 786);
  g.fill();
  g.fillStyle = 'rgba(207,239,255,.82)';
  g.font = '600 20px "DM Sans", Arial, sans-serif';
  setSpacing(g, 8);
  g.fillText('BIBLIOTHÈQUE NUMÉRIQUE', cx + 4, 900);
  g.textAlign = 'left';
  return toTexture(c, aniso);
}

function endpaperTexture(aniso) {
  const w = 512;
  const h = 716;
  const c = makeCanvas(w, h);
  const g = c.getContext('2d');
  const rand = seeded(31);
  g.fillStyle = '#efe4cc';
  g.fillRect(0, 0, w, h);
  g.strokeStyle = 'rgba(15,74,115,.16)';
  g.lineWidth = 1.2;
  for (let i = -h; i < w + h; i += 46) {
    g.beginPath();
    g.moveTo(i, 0);
    g.lineTo(i + h, h);
    g.stroke();
    g.beginPath();
    g.moveTo(i + h, 0);
    g.lineTo(i, h);
    g.stroke();
  }
  g.fillStyle = 'rgba(217,164,65,.34)';
  for (let x = 23; x < w + 46; x += 46) {
    for (let y = 23; y < h + 46; y += 46) {
      g.beginPath();
      g.arc(x, y, 2.6, 0, Math.PI * 2);
      g.fill();
    }
  }
  for (let i = 0; i < 700; i += 1) {
    g.fillStyle = `rgba(110,85,40,${(rand() * 0.05).toFixed(3)})`;
    g.fillRect(rand() * w, rand() * h, 1.4, 1.4);
  }
  return toTexture(c, aniso);
}

function edgeTexture() {
  const c = makeCanvas(8, 64);
  const g = c.getContext('2d');
  for (let i = 0; i < 64; i += 1) {
    const v = i % 2 ? 236 : 222;
    g.fillStyle = `rgb(${v},${v - 6},${v - 22})`;
    g.fillRect(0, i, 8, 1);
  }
  const t = new CanvasTexture(c);
  t.colorSpace = SRGBColorSpace;
  t.wrapT = RepeatWrapping;
  t.repeat.set(1, 3);
  return t;
}

export function createBook(renderer) {
  const aniso = Math.min(8, renderer.capabilities.getMaxAnisotropy());
  const textures = [];
  const keep = (t) => { textures.push(t); return t; };

  const rightTex = [];
  const leftTex = [];
  const title = keep(titleTexture(aniso));
  const dedication = keep(dedicationTexture(aniso));
  for (let k = 0; k < M; k += 1) {
    rightTex.push(keep(pageTexture(k, true, 2 * k + 1, aniso)));
    leftTex.push(keep(pageTexture(k + 3, false, 2 * k + 2, aniso)));
  }
  const cover = keep(coverTexture(aniso));
  const endpaper = keep(endpaperTexture(aniso));
  const edge = keep(edgeTexture());

  const matNavy = new MeshStandardMaterial({ color: NAVY, roughness: 0.62, metalness: 0.06 });
  const matCover = new MeshStandardMaterial({ map: cover, roughness: 0.5, metalness: 0.14 });
  const matEnd = new MeshStandardMaterial({ map: endpaper, roughness: 0.92 });
  const matEdge = new MeshStandardMaterial({ map: edge, roughness: 0.95 });
  const matPaper = new MeshStandardMaterial({ color: '#f4ecda', roughness: 0.95 });

  const root = new Group();

  // Plat arrière + bloc de pages de droite
  const back = new Mesh(new BoxGeometry(PW + 0.06, PH + 0.12, CT), matNavy);
  back.position.set((PW + 0.06) / 2, 0, -CT / 2);
  root.add(back);
  const blockGeo = new BoxGeometry(PW - 0.03, PH - 0.05, BLOCK);
  const blockR = new Mesh(blockGeo, [matEdge, matEdge, matEdge, matEdge, matPaper, matPaper]);
  blockR.position.set(PW / 2 - 0.005, 0, BLOCK / 2 - 0.004);
  root.add(blockR);

  // Dos
  const spine = new Mesh(new BoxGeometry(0.1, PH + 0.12, 1), matNavy);
  root.add(spine);

  // Plat avant (pivote autour de la reliure) + bloc de pages de gauche
  const coverPivot = new Group();
  const front = new Mesh(new BoxGeometry(PW + 0.06, PH + 0.12, CT), [matNavy, matNavy, matNavy, matNavy, matCover, matEnd]);
  front.position.set((PW + 0.06) / 2, 0, CT / 2);
  coverPivot.add(front);
  const blockL = new Mesh(blockGeo, [matEdge, matEdge, matEdge, matEdge, matPaper, matEnd]);
  coverPivot.add(blockL);
  root.add(coverPivot);

  // Feuilles recyclées
  const slots = [];
  for (let s = 0; s < SLOTS; s += 1) {
    const geo = new PlaneGeometry(PW - 0.01, PH - 0.03, SEG, 1);
    geo.translate((PW - 0.01) / 2, 0, 0);
    const frontMat = new MeshStandardMaterial({ roughness: 0.9, side: FrontSide, emissive: '#2a2418', emissiveIntensity: 0.05 });
    const backMat = new MeshStandardMaterial({ roughness: 0.9, side: BackSide, emissive: '#2a2418', emissiveIntensity: 0.05 });
    const group = new Group();
    const a = new Mesh(geo, frontMat);
    const b = new Mesh(geo, backMat);
    group.add(a, b);
    group.visible = false;
    root.add(group);
    slots.push({ group, geo, frontMat, backMat, j: null, bent: false });
  }

  function setLeaf(slot, j) {
    slot.j = j;
    slot.frontMat.map = j === 0 ? title : rightTex[1 + ((j - 1) % (M - 1))];
    slot.backMat.map = j === 0 ? dedication : leftTex[j % M];
    slot.frontMat.needsUpdate = true;
    slot.backMat.needsUpdate = true;
  }

  function bendLeaf(slot, amount) {
    const pos = slot.geo.attributes.position;
    const ds = (PW - 0.01) / SEG;
    let cx = 0;
    let cz = 0;
    for (let i = 0; i <= SEG; i += 1) {
      if (i > 0) {
        const phi = amount * ((i - 0.5) / SEG);
        cx += ds * Math.cos(phi);
        cz += ds * Math.sin(phi);
      }
      pos.setX(i, cx);
      pos.setZ(i, cz);
      pos.setX(SEG + 1 + i, cx);
      pos.setZ(SEG + 1 + i, cz);
    }
    pos.needsUpdate = true;
    slot.geo.computeVertexNormals();
    slot.bent = amount !== 0;
  }

  const smooth = (a, b, v) => {
    const t = MathUtils.clamp((v - a) / (b - a), 0, 1);
    return t * t * (3 - 2 * t);
  };

  const pv = new Float32Array(48);

  function update({ open = 1, p = () => 0 }) {
    const o = MathUtils.clamp(open, 0, 1);
    const eo = smooth(0, 1, o);

    root.position.x = -(PW / 2) * (1 - eo);
    coverPivot.rotation.y = -o * Math.PI;
    coverPivot.position.z = (STACK_TOP + 0.008) * (1 - eo);
    const tb = smooth(0.4, 0.98, o);
    blockL.scale.z = Math.max(tb, 0.001);
    blockL.position.set(PW / 2 - 0.005, 0, -(BLOCK * Math.max(tb, 0.001)) / 2 + 0.004);
    const sh = MathUtils.lerp(STACK_TOP + 2 * CT + 0.01, CT, eo);
    spine.scale.z = sh;
    spine.position.set(-0.05, 0, -CT + sh / 2);

    // Première feuille pas encore entièrement tournée, puis fenêtre de feuilles visibles
    let base = 0;
    while (base < 6000 && p(base) >= 1) base += 1;
    const from = Math.max(0, base - K - 2);
    const to = base + R + 6;
    const n = to - from + 1;
    for (let i = 0; i < n; i += 1) pv[i] = MathUtils.clamp(p(from + i), 0, 1);

    slots.forEach((s) => { s.used = false; });
    let above = 0; // somme des (1 - p) des feuilles qui précèdent : épaisseur de pile au-dessus à droite
    let landedTotal = 0;
    for (let i = 0; i < n; i += 1) landedTotal += pv[i];
    let landedSoFar = 0; // somme des p des feuilles précédentes
    for (let i = 0; i < n; i += 1) {
      const j = from + i;
      const pj = pv[i];
      landedSoFar += pj;
      let z = null;
      if (pj <= 0) {
        if (above < R) z = BLOCK + (R - above) * T;
      } else if (pj >= 1) {
        const onTop = landedTotal - landedSoFar; // feuilles posées au-dessus de celle-ci
        if (onTop < K) z = BLOCK + (K - onTop) * T;
      } else {
        z = BLOCK + R * T + 0.0025 * (j % 5);
      }
      above += 1 - pj;
      if (z === null) continue;
      const slot = slots[j % SLOTS];
      slot.used = true;
      if (slot.j !== j) setLeaf(slot, j);
      slot.group.visible = true;
      slot.group.position.z = z;
      slot.group.rotation.y = -Math.PI * (0.5 - 0.5 * Math.cos(Math.PI * pj));
      if (pj > 0 && pj < 1) bendLeaf(slot, -Math.sin(pj * Math.PI * 2) * 0.95);
      else if (slot.bent) bendLeaf(slot, 0);
    }
    slots.forEach((s) => {
      if (!s.used) {
        s.group.visible = false;
        s.j = null;
      }
    });
  }

  function dispose() {
    root.traverse((obj) => {
      if (obj.geometry) obj.geometry.dispose();
    });
    [matNavy, matCover, matEnd, matEdge, matPaper].forEach((m) => m.dispose());
    slots.forEach((s) => { s.frontMat.dispose(); s.backMat.dispose(); });
    textures.forEach((t) => t.dispose());
  }

  update({ open: 0 });
  return { root, update, dispose };
}

/** Avancement des feuilles piloté par une position unique x : la feuille j tourne quand x passe de j à j + spread. */
export function progressFromX(x, spread) {
  return (j) => MathUtils.clamp((x - j) / spread, 0, 1);
}
