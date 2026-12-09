/*
 * web/188: draws the GetDropFlow "brag card" from a card SPEC made by the license server (license-server/src/shareCard.ts).
 * ONE file for every plugin: the Magento pages inline it (src/Referral/ShareCardBox.php), the Shopify app imports its copy (shopify/app/referral/share-card.js; a test keeps both identical).
 * It draws nothing but what the spec holds: a number is drawn only when its key is ticked in `show`, there is no way to give it a number of its own, the QR modules come from the server
 * (the invite link, error correction H). No dependencies; plain ES5 so it runs in every admin browser. Not a module: it sets window.GdfShareCard (and module.exports for the tests).
 */
(function (root) {
  'use strict';
  var GOLD = '#d8bf8c';
  var GOLD_SOFT = '#a8946a';
  var SERIF = "'Cormorant Garamond','Playfair Display',Georgia,'Noto Serif','Noto Serif CJK SC','Songti SC','SimSun',serif";
  var SANS = "Inter,'Helvetica Neue',Arial,'Noto Sans CJK SC','PingFang SC','Microsoft YaHei',sans-serif";
  var SIZES = { '1:1': [1080, 1080], '9:16': [1080, 1920] };

  function esc(s) {
    return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
  }
  /** a rough text width (CJK letters are wide) so long words shrink instead of running over the edge */
  function width(text, size) {
    var w = 0;
    for (var i = 0; i < text.length; i++) { w += text.charCodeAt(i) > 0x2e80 ? 1 : 0.56; }
    return w * size;
  }
  function fit(text, size, maxW) {
    var w = width(text, size);
    return w > maxW ? Math.max(18, Math.floor(size * maxW / w)) : size;
  }
  function t(x, y, size, fill, text, o) {
    o = o || {};
    var s = fit(text, size, o.maxW || 900);
    return '<text x="' + x + '" y="' + y + '" font-size="' + s + '" fill="' + fill + '" text-anchor="' + (o.anchor || 'middle') + '" font-family="' + (o.serif ? SERIF : SANS) + '"'
      + (o.weight ? ' font-weight="' + o.weight + '"' : '') + (o.space ? ' letter-spacing="' + o.space + '"' : '') + (o.opacity ? ' opacity="' + o.opacity + '"' : '') + '>' + esc(text) + '</text>';
  }
  function line(x1, y1, x2, y2, o) {
    return '<line x1="' + x1 + '" y1="' + y1 + '" x2="' + x2 + '" y2="' + y2 + '" stroke="' + GOLD + '" stroke-width="' + ((o && o.w) || 1.5) + '" opacity="' + ((o && o.op) || 0.55) + '"/>';
  }
  /** the QR on a white plate with a 4-module quiet zone; the plate is `size` px wide */
  function qr(rows, x, y, size) {
    var n = rows.length;
    var quiet = 4;
    var unit = size / (n + quiet * 2);
    var out = '<rect x="' + x + '" y="' + y + '" width="' + size + '" height="' + size + '" rx="' + Math.round(size * 0.04) + '" fill="#ffffff"/>';
    var d = '';
    for (var r = 0; r < n; r++) {
      var c = 0;
      while (c < n) {
        if (rows[r].charAt(c) === '1') {
          var s = c;
          while (c < n && rows[r].charAt(c) === '1') { c++; }
          d += 'M' + (x + (s + quiet) * unit).toFixed(2) + ' ' + (y + (r + quiet) * unit).toFixed(2) + 'h' + ((c - s) * unit).toFixed(2) + 'v' + unit.toFixed(2) + 'h-' + ((c - s) * unit).toFixed(2) + 'z';
        } else { c++; }
      }
    }

    return out + '<path d="' + d + '" fill="#000000" shape-rendering="crispEdges"/>';
  }
  function badge(cx, cy, r, tier) {
    var ring = '<circle cx="' + cx + '" cy="' + cy + '" r="' + r + '" fill="none" stroke="' + GOLD + '" stroke-width="2.5"/>'
      + '<circle cx="' + cx + '" cy="' + cy + '" r="' + (r - 12) + '" fill="none" stroke="' + GOLD_SOFT + '" stroke-width="1" opacity="0.8"/>';
    // a small star in the middle, one point more for each tier (tier 0 = a plain diamond)
    var pts = [];
    var n = Math.max(4, tier + 4);
    for (var i = 0; i < n * 2; i++) {
      var a = Math.PI * i / n - Math.PI / 2;
      var rad = i % 2 === 0 ? r * 0.46 : r * 0.2;
      pts.push((cx + rad * Math.cos(a)).toFixed(1) + ',' + (cy + rad * Math.sin(a)).toFixed(1));
    }

    return ring + '<polygon points="' + pts.join(' ') + '" fill="url(#gold)"/>';
  }
  function visible(spec, show) {
    var out = [];
    for (var i = 0; i < spec.fields.length; i++) {
      var f = spec.fields[i];
      var on = show && Object.prototype.hasOwnProperty.call(show, f.key) ? show[f.key] === true : f.on === true;
      if (on) { out.push(f); }
    }

    return out;
  }
  /** the default ticks of the spec, as an object for the check boxes */
  function defaults(spec) {
    var o = {};
    for (var i = 0; i < spec.fields.length; i++) { o[spec.fields[i].key] = spec.fields[i].on === true; }
    o.shop = false;

    return o;
  }
  /**
   * @param spec  the card spec of the server
   * @param ratio '1:1' or '9:16'
   * @param show  {key:boolean} ticked numbers (+ `shop` for the shop name); a missing key falls back to the default of the spec (shop: off)
   */
  function buildSvg(spec, ratio, show) {
    var dim = SIZES[ratio] || SIZES['1:1'];
    var W = dim[0];
    var H = dim[1];
    var story = H > W;
    var cx = W / 2;
    var fs = visible(spec, show);
    var showShop = !!(show && show.shop === true) && spec.shop;
    var svg = ['<svg xmlns="http://www.w3.org/2000/svg" width="' + W + '" height="' + H + '" viewBox="0 0 ' + W + ' ' + H + '">'];
    svg.push('<defs><linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#17171c"/><stop offset="1" stop-color="#08080b"/></linearGradient>'
      + '<linearGradient id="gold" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f1e3bd"/><stop offset="1" stop-color="#b99a5b"/></linearGradient>'
      + '<radialGradient id="glow" cx="0.5" cy="' + (story ? 0.26 : 0.3) + '" r="0.6"><stop offset="0" stop-color="#d8bf8c" stop-opacity="0.16"/><stop offset="1" stop-color="#d8bf8c" stop-opacity="0"/></radialGradient></defs>');
    svg.push('<rect width="' + W + '" height="' + H + '" fill="url(#bg)"/><rect width="' + W + '" height="' + H + '" fill="url(#glow)"/>');
    svg.push('<rect x="36" y="36" width="' + (W - 72) + '" height="' + (H - 72) + '" rx="6" fill="none" stroke="' + GOLD + '" stroke-width="1.5" opacity="0.5"/>');
    var top = story ? 150 : 100;
    svg.push(t(cx, top, 30, GOLD, spec.brand.toUpperCase(), { space: 10, weight: 600 }));
    svg.push(line(cx - 60, top + 30, cx + 60, top + 30));
    var br = story ? 100 : 58;
    var by = top + 60 + br + (story ? 90 : 26);
    svg.push(badge(cx, by, br, spec.tier));
    var ty = by + br + (story ? 100 : 66);
    svg.push(t(cx, ty, story ? 84 : 60, '#f4efe4', spec.title, { serif: true, weight: 600, maxW: 860 }));
    var yy = ty + (story ? 66 : 46);
    if (spec.milestone) {
      svg.push(t(cx, yy, story ? 32 : 25, GOLD, spec.text.mileCap.toUpperCase() + '  ·  ' + spec.milestone.text, { space: 3, maxW: 860 }));
      yy += story ? 56 : 40;
    }
    if (showShop) {
      svg.push(t(cx, yy, story ? 32 : 25, '#cfc8b8', spec.shop, { maxW: 800, opacity: 0.9 }));
      yy += story ? 52 : 38;
    }
    // the QR sits at the bottom; the numbers are centred in the space between the title block and the QR
    var qs = story ? 340 : 230;
    var qy = story ? H - 110 - (qs + 150) : H - 70 - qs;
    var y0 = yy + (story ? 30 : 12);
    if (fs.length > 6) { fs = fs.slice(0, 6); }
    var cols = story ? (fs.length >= 2 ? 2 : 1) : (fs.length >= 3 ? 3 : (fs.length === 2 ? 2 : 1));
    var rowH = story ? 150 : 104;
    var rows = Math.ceil(fs.length / cols);
    if (rows > 0) {
      var blockH = rows * rowH + 20;
      var top0 = y0 + Math.max(0, (qy - (story ? 20 : 8) - y0 - blockH) / 2);
      svg.push(line(120, top0, W - 120, top0, { op: 0.35 }));
      var innerW = W - 240;
      for (var i = 0; i < fs.length; i++) {
        var row = Math.floor(i / cols);
        var inRow = row === rows - 1 ? fs.length - (rows - 1) * cols : cols; // a short last row is centred
        var slot = innerW / inRow;
        var fx = 120 + slot * (i - row * cols) + slot / 2;
        var fy = top0 + 10 + row * rowH;
        svg.push(t(fx, fy + (story ? 84 : 58), story ? 74 : 50, '#fbf7ec', fs[i].value, { serif: true, weight: 600, maxW: slot - 24 }));
        svg.push(t(fx, fy + (story ? 124 : 88), story ? 24 : 19, GOLD_SOFT, fs[i].label.toUpperCase(), { space: 2, maxW: slot - 24 }));
      }
      svg.push(line(120, top0 + blockH, W - 120, top0 + blockH, { op: 0.35 }));
    }
    if (story) {
      svg.push(qr(spec.qr, cx - qs / 2, qy, qs));
      svg.push(t(cx, qy + qs + 54, 36, '#f4efe4', spec.text.scan, { serif: true, weight: 600 }));
      svg.push(t(cx, qy + qs + 98, 24, '#cfc8b8', spec.text.perk, { maxW: 880 }));
      svg.push(t(cx, qy + qs + 138, 24, GOLD, spec.text.code + '  ' + spec.invite.code, { space: 3 }));
      svg.push(t(cx, H - 70, 19, GOLD_SOFT, spec.text.stamp + '  ·  ' + spec.stamp, { space: 2 }));
    } else {
      svg.push(qr(spec.qr, 90, qy, qs));
      svg.push(t(350, qy + 64, 38, '#f4efe4', spec.text.scan, { serif: true, weight: 600, anchor: 'start', maxW: 640 }));
      svg.push(t(350, qy + 112, 23, '#cfc8b8', spec.text.perk, { anchor: 'start', maxW: 640 }));
      svg.push(t(350, qy + 156, 23, GOLD, spec.text.code + '  ' + spec.invite.code, { anchor: 'start', space: 3, maxW: 640 }));
      svg.push(t(350, qy + 208, 18, GOLD_SOFT, spec.text.stamp + '  ·  ' + spec.stamp, { anchor: 'start', space: 2, maxW: 640 }));
    }
    svg.push('</svg>');

    return svg.join('');
  }
  /** browser only: the card as a PNG blob (draws the SVG on a canvas) */
  function toPng(spec, ratio, show) {
    return new Promise(function (resolve, reject) {
      var dim = SIZES[ratio] || SIZES['1:1'];
      var img = new Image();
      img.onload = function () {
        try {
          var c = document.createElement('canvas');
          c.width = dim[0];
          c.height = dim[1];
          c.getContext('2d').drawImage(img, 0, 0, dim[0], dim[1]);
          c.toBlob(function (b) { if (b) { resolve(b); } else { reject(new Error('png')); } }, 'image/png');
        } catch (e) { reject(e); }
      };
      img.onerror = function () { reject(new Error('svg')); };
      img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(buildSvg(spec, ratio, show));
    });
  }
  function download(blob, name) {
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = name;
    document.body.appendChild(a);
    a.click();
    setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1000);
  }
  function copyImage(blob) {
    if (!(navigator.clipboard && root.ClipboardItem)) { return Promise.reject(new Error('clipboard')); }

    return navigator.clipboard.write([new root.ClipboardItem({ 'image/png': blob })]);
  }
  /**
   * Magento pages: wires a block made by ShareCardBox.php (data-gdf-card="{json spec}", check boxes data-key, ratio select, three buttons, a preview <img>, a message line).
   */
  function attach(box) {
    var spec;
    try { spec = JSON.parse(box.getAttribute('data-gdf-card')); } catch (e) { return; }
    var q = function (s) { return box.querySelector(s); };
    var preview = q('[data-gdf="preview"]');
    var msg = q('[data-gdf="msg"]');
    var ratioEl = q('[data-gdf="ratio"]');
    function show() {
      var o = {};
      var boxes = box.querySelectorAll('input[data-key]');
      for (var i = 0; i < boxes.length; i++) { o[boxes[i].getAttribute('data-key')] = boxes[i].checked; }

      return o;
    }
    function redraw() {
      if (preview) { preview.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(buildSvg(spec, ratioEl.value, show())); }
    }
    function say(k) { if (msg) { msg.textContent = box.getAttribute('data-' + k) || ''; } }
    box.addEventListener('change', redraw);
    q('[data-gdf="download"]').addEventListener('click', function () {
      toPng(spec, ratioEl.value, show()).then(function (b) { download(b, 'getdropflow-card-' + ratioEl.value.replace(':', 'x') + '.png'); say('done'); }, function () { say('fail'); });
    });
    q('[data-gdf="copy"]').addEventListener('click', function () {
      toPng(spec, ratioEl.value, show()).then(copyImage).then(function () { say('copied'); }, function () { say('nocopy'); });
    });
    redraw();
  }

  var api = { buildSvg: buildSvg, toPng: toPng, download: download, copyImage: copyImage, attach: attach, defaults: defaults, visible: visible, SIZES: SIZES };
  if (typeof module !== 'undefined' && module.exports) { module.exports = api; }
  root.GdfShareCard = api;
}(typeof window !== 'undefined' ? window : (typeof globalThis !== 'undefined' ? globalThis : this)));
