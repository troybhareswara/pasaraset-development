/**
 * PasarAset UI/UX Mockup Importer - Figma Local Development Plugin (code.js)
 * Membangun seluruh layar web Customer & Admin PasarAset sebagai layer Figma yang 100% bisa diedit
 * langsung di aplikasi Figma Desktop (0 kuota Figma MCP).
 */

figma.showUI(__html__, { width: 420, height: 560, themeColors: true });

const loadedFonts = new Map(); // "Family::Style" -> { family, style }
const imageHashCache = new Map(); // localHash -> figmaImageHash

function weightToStyles(family, weight, italic) {
  const w = Number(weight) || 400;
  let base = 'Regular';
  if (w >= 800) base = 'ExtraBold';
  else if (w >= 700) base = 'Bold';
  else if (w >= 600) base = 'SemiBold';
  else if (w >= 500) base = 'Medium';
  else if (w <= 300) base = 'Light';

  const candidates = [];
  if (italic) {
    if (base === 'Regular') candidates.push('Italic');
    else candidates.push(`${base} Italic`, `${base}Italic`, 'Italic');
  }
  candidates.push(base);
  if (base === 'SemiBold') candidates.push('Semi Bold', 'Bold', 'Medium', 'Regular');
  if (base === 'Medium') candidates.push('Regular', 'SemiBold');
  if (base === 'ExtraBold') candidates.push('Bold', 'SemiBold');
  if (base === 'Light') candidates.push('Regular');
  candidates.push('Regular');

  return candidates.map((style) => ({ family, style }));
}

async function resolveFont(family, weight, italic) {
  const key = `${family}::${weight}::${italic ? 1 : 0}`;
  if (loadedFonts.has(key)) return loadedFonts.get(key);

  const tries = [
    ...weightToStyles(family, weight, italic),
    ...weightToStyles('Montserrat', weight, italic),
    ...weightToStyles('Inter', weight, italic),
    { family: 'Inter', style: 'Regular' },
    { family: 'Roboto', style: 'Regular' },
  ];

  for (const font of tries) {
    try {
      await figma.loadFontAsync(font);
      loadedFonts.set(key, font);
      return font;
    } catch (_) {
      // Coba kandidat berikutnya
    }
  }
  const fallback = { family: 'Inter', style: 'Regular' };
  loadedFonts.set(key, fallback);
  return fallback;
}

function cssAngleToFigmaGradientTransform(angleDeg) {
  const rad = ((angleDeg - 90) * Math.PI) / 180;
  const cos = Math.cos(rad);
  const sin = Math.sin(rad);
  return [
    [cos, sin, 0.5 - 0.5 * cos - 0.5 * sin],
    [-sin, cos, 0.5 + 0.5 * sin - 0.5 * cos],
  ];
}

function toSolidPaint(c) {
  return {
    type: 'SOLID',
    color: { r: c.r, g: c.g, b: c.b },
    opacity: typeof c.a === 'number' ? c.a : 1,
  };
}

function buildFills(rawFills) {
  if (!Array.isArray(rawFills) || rawFills.length === 0) return [];
  const paints = [];
  for (const f of rawFills) {
    if (f.type === 'SOLID' && f.color) {
      paints.push(toSolidPaint(f.color));
    } else if (f.type === 'GRADIENT_LINEAR' && Array.isArray(f.stops) && f.stops.length >= 2) {
      paints.push({
        type: 'GRADIENT_LINEAR',
        gradientTransform: cssAngleToFigmaGradientTransform(f.angleDeg ?? 180),
        gradientStops: f.stops.map((s) => ({
          position: Math.max(0, Math.min(1, Number(s.position) || 0)),
          color: {
            r: s.color.r,
            g: s.color.g,
            b: s.color.b,
            a: typeof s.color.a === 'number' ? s.color.a : 1,
          },
        })),
      });
    } else if (f.type === 'IMAGE' && f.imageHash && imageHashCache.has(f.imageHash)) {
      paints.push({
        type: 'IMAGE',
        imageHash: imageHashCache.get(f.imageHash),
        scaleMode: f.objectFit === 'contain' ? 'FIT' : 'FILL',
      });
    }
  }
  return paints;
}

function applyRadii(node, radii) {
  if (!Array.isArray(radii) || radii.length !== 4) return;
  const [tl, tr, br, bl] = radii;
  if (tl === 0 && tr === 0 && br === 0 && bl === 0) return;
  if (tl === tr && tr === br && br === bl) {
    node.cornerRadius = tl;
  } else {
    node.topLeftRadius = tl;
    node.topRightRadius = tr;
    node.bottomRightRadius = br;
    node.bottomLeftRadius = bl;
  }
}

function applyBordersAndShadows(node, spec) {
  const effects = [];
  let hasStroke = false;

  if (spec.borders) {
    const b = spec.borders;
    const color = b.tc || b.rc || b.bc || b.lc;
    if (color && (b.t > 0 || b.r > 0 || b.b > 0 || b.l > 0)) {
      node.strokes = [toSolidPaint(color)];
      node.strokeAlign = 'INSIDE';
      if (b.t === b.r && b.r === b.b && b.b === b.l) {
        node.strokeWeight = b.t;
      } else {
        node.strokeTopWeight = b.t;
        node.strokeRightWeight = b.r;
        node.strokeBottomWeight = b.b;
        node.strokeLeftWeight = b.l;
      }
      hasStroke = true;
    }
  }

  if (Array.isArray(spec.insetBorders) && spec.insetBorders.length > 0) {
    for (const ib of spec.insetBorders) {
      if (!hasStroke) {
        node.strokes = [toSolidPaint(ib.color)];
        node.strokeAlign = 'INSIDE';
        node.strokeWeight = ib.width;
        hasStroke = true;
      } else {
        effects.push({
          type: 'INNER_SHADOW',
          color: { r: ib.color.r, g: ib.color.g, b: ib.color.b, a: ib.color.a ?? 1 },
          offset: { x: 0, y: 0 },
          radius: 0,
          spread: ib.width,
          visible: true,
          blendMode: 'NORMAL',
        });
      }
    }
  }

  if (Array.isArray(spec.shadows) && spec.shadows.length > 0) {
    for (const sh of spec.shadows) {
      effects.push({
        type: sh.type === 'INNER_SHADOW' ? 'INNER_SHADOW' : 'DROP_SHADOW',
        color: { r: sh.color.r, g: sh.color.g, b: sh.color.b, a: sh.color.a ?? 1 },
        offset: { x: sh.x || 0, y: sh.y || 0 },
        radius: Math.max(0, sh.blur || 0),
        spread: sh.spread || 0,
        visible: true,
        blendMode: 'NORMAL',
      });
    }
  }

  if (effects.length > 0) {
    node.effects = effects;
  }
}

async function createNode(spec, parentOriginX, parentOriginY) {
  const relX = Math.round((spec.x - parentOriginX) * 10) / 10;
  const relY = Math.round((spec.y - parentOriginY) * 10) / 10;
  const w = Math.max(1, spec.w || 1);
  const h = Math.max(1, spec.h || 1);

  if (spec.type === 'TEXT') {
    const textNode = figma.createText();
    textNode.name = spec.name || 'Text';
    const font = await resolveFont(spec.fontFamily || 'Montserrat', spec.fontWeight || 400, !!spec.italic);
    textNode.fontName = font;
    textNode.characters = spec.text || '';
    textNode.fontSize = Math.max(6, spec.fontSize || 14);
    if (spec.lineHeight && spec.lineHeight > 0) {
      textNode.lineHeight = { unit: 'PIXELS', value: spec.lineHeight };
    }
    if (spec.letterSpacing && Math.abs(spec.letterSpacing) > 0.01) {
      textNode.letterSpacing = { unit: 'PIXELS', value: spec.letterSpacing };
    }
    const alignMap = { left: 'LEFT', start: 'LEFT', center: 'CENTER', right: 'RIGHT', end: 'RIGHT', justify: 'JUSTIFIED' };
    textNode.textAlignHorizontal = alignMap[spec.align] || 'LEFT';
    if (spec.underline) textNode.textDecoration = 'UNDERLINE';
    if (spec.color) textNode.fills = [toSolidPaint(spec.color)];
    if (typeof spec.opacity === 'number' && spec.opacity < 1) textNode.opacity = spec.opacity;

    if (spec.singleLine) {
      textNode.textAutoResize = 'WIDTH_AND_HEIGHT';
    } else {
      textNode.textAutoResize = 'HEIGHT';
      textNode.resize(Math.max(8, w), Math.max(8, h));
    }
    textNode.x = relX;
    textNode.y = relY;
    return textNode;
  }

  if (spec.type === 'SVG') {
    try {
      const svgNode = figma.createNodeFromSvg(spec.svg);
      svgNode.name = spec.name || 'Icon';
      svgNode.resize(w, h);
      svgNode.x = relX;
      svgNode.y = relY;
      if (typeof spec.opacity === 'number' && spec.opacity < 1) svgNode.opacity = spec.opacity;
      if (spec.radii) {
        applyRadii(svgNode, spec.radii);
        svgNode.clipsContent = true;
      }
      return svgNode;
    } catch (_) {
      const fallback = figma.createRectangle();
      fallback.name = spec.name || 'Icon (fallback)';
      fallback.resize(w, h);
      fallback.x = relX;
      fallback.y = relY;
      fallback.fills = [{ type: 'SOLID', color: { r: 0.78, g: 0.63, b: 0.29 }, opacity: 0.25 }];
      return fallback;
    }
  }

  if (spec.type === 'IMAGE') {
    const rect = figma.createRectangle();
    rect.name = spec.name || 'Image';
    rect.resize(w, h);
    rect.x = relX;
    rect.y = relY;
    applyRadii(rect, spec.radii);
    if (typeof spec.opacity === 'number' && spec.opacity < 1) rect.opacity = spec.opacity;

    if (spec.imageHash && imageHashCache.has(spec.imageHash)) {
      const paint = {
        type: 'IMAGE',
        imageHash: imageHashCache.get(spec.imageHash),
        scaleMode: spec.objectFit === 'contain' ? 'FIT' : 'FILL',
      };
      if (spec.grayscale || spec.dim) {
        paint.filters = {
          saturation: spec.grayscale ? -0.5 : 0,
          exposure: spec.dim ? -0.25 : 0,
        };
      }
      rect.fills = [paint];
    } else {
      rect.fills = [{ type: 'SOLID', color: { r: 0.145, g: 0.141, b: 0.133 }, opacity: 1 }];
    }
    return rect;
  }

  if (spec.type === 'MAP') {
    const mapFrame = figma.createFrame();
    mapFrame.name = spec.name || 'Peta Lokasi';
    mapFrame.resize(w, h);
    mapFrame.x = relX;
    mapFrame.y = relY;
    mapFrame.clipsContent = true;
    applyRadii(mapFrame, spec.radii);
    mapFrame.fills = [{ type: 'SOLID', color: { r: 0.12, g: 0.13, b: 0.12 }, opacity: 1 }];
    mapFrame.strokes = [{ type: 'SOLID', color: { r: 0.784, g: 0.631, b: 0.286 }, opacity: 0.3 }];
    mapFrame.strokeWeight = 1;

    // Garis peta dekoratif halus
    for (let i = 1; i <= 4; i++) {
      const lineH = figma.createRectangle();
      lineH.name = `Grid H${i}`;
      lineH.resize(w, 1);
      lineH.x = 0;
      lineH.y = Math.round((h / 5) * i);
      lineH.fills = [{ type: 'SOLID', color: { r: 1, g: 1, b: 1 }, opacity: 0.06 }];
      mapFrame.appendChild(lineH);

      const lineV = figma.createRectangle();
      lineV.name = `Grid V${i}`;
      lineV.resize(1, h);
      lineV.x = Math.round((w / 5) * i);
      lineV.y = 0;
      lineV.fills = [{ type: 'SOLID', color: { r: 1, g: 1, b: 1 }, opacity: 0.06 }];
      mapFrame.appendChild(lineV);
    }

    const pin = figma.createEllipse();
    pin.name = 'Pin Lokasi';
    pin.resize(16, 16);
    pin.x = Math.round(w / 2 - 8);
    pin.y = Math.round(h / 2 - 22);
    pin.fills = [{ type: 'SOLID', color: { r: 0.784, g: 0.631, b: 0.286 }, opacity: 1 }];
    pin.strokes = [{ type: 'SOLID', color: { r: 0.067, g: 0.051, b: 0.012 }, opacity: 1 }];
    pin.strokeWeight = 3;
    mapFrame.appendChild(pin);

    const lbl = figma.createText();
    const font = await resolveFont('Montserrat', 500, false);
    lbl.fontName = font;
    lbl.characters = spec.title || 'Peta Lokasi Google Maps';
    lbl.fontSize = 13;
    lbl.fills = [{ type: 'SOLID', color: { r: 0.725, g: 0.702, b: 0.659 }, opacity: 1 }];
    lbl.textAlignHorizontal = 'CENTER';
    lbl.x = Math.round(w / 2 - lbl.width / 2);
    lbl.y = Math.round(h / 2 + 4);
    mapFrame.appendChild(lbl);
    return mapFrame;
  }

  if (spec.type === 'RECT') {
    const rect = figma.createRectangle();
    rect.name = spec.name || 'Rect';
    rect.resize(w, h);
    rect.x = relX;
    rect.y = relY;
    rect.fills = buildFills(spec.fills);
    applyRadii(rect, spec.radii);
    applyBordersAndShadows(rect, spec);
    if (typeof spec.opacity === 'number' && spec.opacity < 1) rect.opacity = spec.opacity;
    return rect;
  }

  // Default: FRAME
  const frame = figma.createFrame();
  frame.name = spec.name || spec.tag || 'Frame';
  frame.resize(w, h);
  frame.x = relX;
  frame.y = relY;
  frame.fills = buildFills(spec.fills);
  frame.clipsContent = !!spec.clips;
  applyRadii(frame, spec.radii);
  applyBordersAndShadows(frame, spec);
  if (typeof spec.opacity === 'number' && spec.opacity < 1) frame.opacity = spec.opacity;

  if (Array.isArray(spec.children) && spec.children.length > 0) {
    for (const child of spec.children) {
      const childNode = await createNode(child, spec.x, spec.y);
      if (childNode) frame.appendChild(childNode);
    }
  }
  return frame;
}

const groupPages = new Map(); // 'customer' | 'admin' -> PageNode
const rowCursors = new Map(); // 'customer:desktop' | 'customer:mobile' | ... -> { x, y, maxH }

async function getOrCreateGroupPage(group) {
  if (groupPages.has(group)) return groupPages.get(group);

  const targetName = group === 'customer' ? 'Customer (Web Publik)' : 'Admin Panel';
  const existing = figma.root.children.find((p) => p.name === targetName);
  if (existing) {
    groupPages.set(group, existing);
    return existing;
  }

  // Gunakan halaman kosong default (mis. "Page 1") untuk group pertama agar hemat slot Starter Plan
  const emptyDefault = figma.root.children.find(
    (p) => (p.name === 'Page 1' || p.name === 'Halaman 1') && p.children.length === 0 && !Array.from(groupPages.values()).includes(p)
  );
  if (emptyDefault) {
    emptyDefault.name = targetName;
    groupPages.set(group, emptyDefault);
    return emptyDefault;
  }

  try {
    const page = figma.createPage();
    page.name = targetName;
    groupPages.set(group, page);
    return page;
  } catch (_) {
    // Jika Starter Plan sudah mencapai batas maksimum 3 page, pakai halaman aktif saat ini
    const current = figma.currentPage;
    groupPages.set(group, current);
    return current;
  }
}

async function addRowHeading(page, text, x, y) {
  const heading = figma.createText();
  const font = await resolveFont('Montserrat', 700, false);
  heading.fontName = font;
  heading.characters = text;
  heading.fontSize = 28;
  heading.letterSpacing = { unit: 'PIXELS', value: 2 };
  heading.fills = [{ type: 'SOLID', color: { r: 0.973, g: 0.914, b: 0.651 }, opacity: 1 }];
  heading.name = text;
  heading.x = x;
  heading.y = y;
  page.appendChild(heading);
  return heading;
}

async function addScreenLabel(page, text, x, y) {
  const label = figma.createText();
  const font = await resolveFont('Montserrat', 600, false);
  label.fontName = font;
  label.characters = text;
  label.fontSize = 18;
  label.fills = [{ type: 'SOLID', color: { r: 0.85, g: 0.83, b: 0.78 }, opacity: 1 }];
  label.name = `Label: ${text}`;
  label.x = x;
  label.y = y;
  page.appendChild(label);
  return label;
}

let createdCount = 0;

figma.ui.onmessage = async (msg) => {
  try {
    if (msg.type === 'register-images') {
      // Terima batch gambar ter-decode Uint8Array dari UI
      for (const item of msg.items || []) {
        if (!imageHashCache.has(item.hash)) {
          const img = figma.createImage(new Uint8Array(item.bytes));
          imageHashCache.set(item.hash, img.hash);
        }
      }
      figma.ui.postMessage({ type: 'images-registered', count: (msg.items || []).length });
      return;
    }

    if (msg.type === 'start-import') {
      groupPages.clear();
      rowCursors.clear();
      createdCount = 0;
      figma.ui.postMessage({ type: 'ready-for-screens' });
      return;
    }

    if (msg.type === 'build-screen') {
      const screen = msg.screen;
      const page = await getOrCreateGroupPage(screen.group);
      await figma.setCurrentPageAsync(page);

      // Latar belakang kanvas gelap hangat agar frame putih & gelap tampil kontras dan profesional
      page.backgrounds = [{ type: 'SOLID', color: { r: 0.11, g: 0.102, b: 0.086 } }];

      const desktopKey = `${screen.group}:desktop`;
      const rowKey = `${screen.group}:${screen.viewport}`;
      const gapX = screen.viewport === 'desktop' ? 120 : 80;

      if (!rowCursors.has(rowKey)) {
        let startY = 0;
        if (screen.viewport === 'mobile') {
          const desk = rowCursors.get(desktopKey);
          startY = desk ? desk.y + desk.maxH + 260 : 0;
        } else {
          // Cari ruang kosong di bawah bila halaman sudah berisi konten lama
          let maxBottom = 0;
          for (const child of page.children) {
            maxBottom = Math.max(maxBottom, child.y + child.height);
          }
          startY = maxBottom > 0 ? maxBottom + 300 : 0;
        }
        const sectionTitle =
          (screen.group === 'customer' ? 'CUSTOMER (WEB PUBLIK)' : 'ADMIN PANEL') +
          (screen.viewport === 'desktop' ? ' / DESKTOP 1440px' : ' / MOBILE 390px');
        await addRowHeading(page, sectionTitle, 0, startY);
        rowCursors.set(rowKey, { x: 0, y: startY + 80, maxH: 0 });
      }

      const cursor = rowCursors.get(rowKey);
      const viewportLabel = screen.viewport === 'desktop' ? 'Desktop 1440' : 'Mobile 390';
      const frameTitle = `${screen.title} (${viewportLabel})`;

      await addScreenLabel(page, frameTitle, cursor.x, cursor.y);

      const root = figma.createFrame();
      root.name = frameTitle;
      root.resize(screen.width, Math.max(100, screen.height));
      root.x = cursor.x;
      root.y = cursor.y + 34;
      root.clipsContent = true;
      root.fills = [toSolidPaint(screen.background || { r: 0.0667, g: 0.051, b: 0.0118, a: 1 })];

      for (const child of screen.children || []) {
        const node = await createNode(child, 0, 0);
        if (node) root.appendChild(node);
      }

      page.appendChild(root);

      cursor.x += screen.width + gapX;
      cursor.maxH = Math.max(cursor.maxH, root.height + 34);
      createdCount++;

      figma.ui.postMessage({
        type: 'screen-built',
        id: screen.id,
        title: frameTitle,
        createdCount,
      });
      return;
    }

    if (msg.type === 'finish-import') {
      const firstPage = groupPages.get('customer') || groupPages.get('admin');
      if (firstPage) {
        await figma.setCurrentPageAsync(firstPage);
        if (firstPage.children.length > 0) {
          figma.viewport.scrollAndZoomIntoView(firstPage.children.slice(0, 6));
        }
      }
      figma.notify(`Selesai! ${createdCount} layar PasarAset berhasil dibuat di Figma.`);
      figma.ui.postMessage({ type: 'import-done', createdCount });
      return;
    }

    if (msg.type === 'close') {
      figma.closePlugin();
    }
  } catch (err) {
    figma.ui.postMessage({ type: 'error', message: String(err && err.message ? err.message : err) });
  }
};
