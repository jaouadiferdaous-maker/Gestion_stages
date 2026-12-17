// Gestion des Stages — mini-moteur de graphiques local (hors-ligne).
// Remplace Chart.js (ancien CDN) pour les seuls usages du projet :
//   new Chart(canvasOuContexte, { type: 'bar'|'pie'|'doughnut'|'line',
//     data: { labels: [...], datasets: [{ label, data: [...],
//             backgroundColor: '#…' | ['#…', …] }] },
//     options: { plugins: { legend: { display: false } } } })
// Dessine en canvas 2D, tient compte du devicePixelRatio et se redessine
// au redimensionnement. Aucune ressource externe.
(function () {
  'use strict';
  var PALETTE = ['#003366', '#f5a400', '#4d7fb8', '#d98e00', '#5f6b7a', '#00264d', '#b9cde4', '#8a94a6'];

  function Chart(target, config) {
    var canvas = target && target.canvas ? target.canvas : target;
    if (!canvas || !canvas.getContext) return;
    this.canvas = canvas;
    this.config = config || {};
    var self = this;
    this.draw();
    var timer = null;
    window.addEventListener('resize', function () {
      clearTimeout(timer);
      timer = setTimeout(function () { self.draw(); }, 150);
    });
  }

  Chart.prototype.draw = function () {
    var canvas = this.canvas, cfg = this.config;
    var type = cfg.type || 'bar';
    var data = cfg.data || {};
    var labels = data.labels || [];
    var dataset = (data.datasets && data.datasets[0]) || { data: [] };
    var values = (dataset.data || []).map(function (v) { return Number(v) || 0; });
    var colors = Array.isArray(dataset.backgroundColor)
      ? dataset.backgroundColor
      : values.map(function () { return dataset.backgroundColor || PALETTE[0]; });
    var showLegend = !(cfg.options && cfg.options.plugins && cfg.options.plugins.legend &&
                       cfg.options.plugins.legend.display === false);

    // Taille d'affichage : largeur du parent, hauteur = attribut height ou 300.
    var cssW = canvas.parentElement ? canvas.parentElement.clientWidth : canvas.clientWidth;
    if (!cssW) cssW = 600;
    var cssH = parseInt(canvas.getAttribute('height'), 10) || 300;
    if (canvas.style.maxHeight) cssH = Math.min(cssH, parseInt(canvas.style.maxHeight, 10) || cssH);
    var dpr = window.devicePixelRatio || 1;
    canvas.width = cssW * dpr;
    canvas.height = cssH * dpr;
    canvas.style.width = cssW + 'px';
    canvas.style.height = cssH + 'px';

    var ctx = canvas.getContext('2d');
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, cssW, cssH);
    ctx.font = '12px "Segoe UI", system-ui, Arial, sans-serif';
    ctx.fillStyle = '#475569';

    if (!values.length || values.every(function (v) { return v === 0; })) {
      ctx.textAlign = 'center';
      ctx.fillText('Aucune donnée à afficher', cssW / 2, cssH / 2);
      return;
    }

    if (type === 'pie' || type === 'doughnut') {
      this.drawPie(ctx, cssW, cssH, labels, values, colors, type === 'doughnut', showLegend);
    } else if (type === 'line') {
      this.drawBars(ctx, cssW, cssH, labels, values, colors, true);
    } else {
      this.drawBars(ctx, cssW, cssH, labels, values, colors, false);
    }
  };

  Chart.prototype.drawBars = function (ctx, w, h, labels, values, colors, asLine) {
    var padL = 38, padR = 12, padT = 16, padB = 34;
    var plotW = w - padL - padR, plotH = h - padT - padB;
    var max = Math.max.apply(null, values.concat([1]));
    var step = Math.pow(10, Math.floor(Math.log10(max)));
    max = Math.ceil(max / step) * step;

    // Grille + axe Y
    ctx.strokeStyle = '#e2e8f0'; ctx.lineWidth = 1; ctx.textAlign = 'right';
    for (var i = 0; i <= 4; i++) {
      var y = padT + plotH - (plotH * i / 4);
      ctx.beginPath(); ctx.moveTo(padL, y); ctx.lineTo(padL + plotW, y); ctx.stroke();
      ctx.fillText(String(Math.round(max * i / 4)), padL - 6, y + 4);
    }
    ctx.strokeStyle = '#cbd5e1';
    ctx.beginPath(); ctx.moveTo(padL, padT + plotH); ctx.lineTo(padL + plotW, padT + plotH); ctx.stroke();

    var slot = plotW / values.length;
    ctx.textAlign = 'center';
    var self = this;
    values.forEach(function (v, i) {
      var bh = plotH * v / max;
      var x = padL + slot * i + slot * 0.22;
      var bw = Math.min(slot * 0.56, 64);
      if (!asLine) {
        ctx.fillStyle = colors[i] || PALETTE[i % PALETTE.length];
        self.roundRect(ctx, x, padT + plotH - bh, bw, bh, 6);
        ctx.fill();
      }
      ctx.fillStyle = '#334155';
      if (v > 0) ctx.fillText(String(v), padL + slot * i + slot / 2, padT + plotH - bh - 5);
      ctx.fillStyle = '#64748b';
      var label = String(labels[i] == null ? '' : labels[i]);
      if (label.length > 14) label = label.slice(0, 13) + '…';
      ctx.fillText(label, padL + slot * i + slot / 2, padT + plotH + 18);
    });

    if (asLine) {
      ctx.strokeStyle = colors[0] || PALETTE[0]; ctx.lineWidth = 2.5; ctx.beginPath();
      values.forEach(function (v, i) {
        var x = padL + slot * i + slot / 2, y = padT + plotH - plotH * v / max;
        if (i === 0) ctx.moveTo(x, y); else ctx.lineTo(x, y);
      });
      ctx.stroke();
      ctx.fillStyle = colors[0] || PALETTE[0];
      values.forEach(function (v, i) {
        ctx.beginPath();
        ctx.arc(padL + slot * i + slot / 2, padT + plotH - plotH * v / max, 3.5, 0, Math.PI * 2);
        ctx.fill();
      });
    }
  };

  Chart.prototype.drawPie = function (ctx, w, h, labels, values, colors, doughnut, showLegend) {
    var total = values.reduce(function (a, b) { return a + b; }, 0) || 1;
    var legendW = showLegend ? Math.min(190, w * 0.42) : 0;
    var cx = (w - legendW) / 2, cy = h / 2;
    var r = Math.max(40, Math.min((w - legendW) / 2, h / 2) - 14);
    var angle = -Math.PI / 2;
    var self = this;
    values.forEach(function (v, i) {
      var sweep = (v / total) * Math.PI * 2;
      ctx.beginPath();
      ctx.moveTo(cx, cy);
      ctx.arc(cx, cy, r, angle, angle + sweep);
      ctx.closePath();
      ctx.fillStyle = colors[i] || PALETTE[i % PALETTE.length];
      ctx.fill();
      ctx.strokeStyle = '#fff'; ctx.lineWidth = 2; ctx.stroke();
      angle += sweep;
    });
    if (doughnut) {
      ctx.beginPath(); ctx.arc(cx, cy, r * 0.55, 0, Math.PI * 2);
      ctx.fillStyle = '#fff'; ctx.fill();
    }
    if (showLegend) {
      var x = w - legendW + 8, y = Math.max(18, cy - values.length * 11);
      ctx.textAlign = 'left';
      values.forEach(function (v, i) {
        ctx.fillStyle = colors[i] || PALETTE[i % PALETTE.length];
        self.roundRect(ctx, x, y - 10, 12, 12, 3); ctx.fill();
        ctx.fillStyle = '#334155';
        var label = String(labels[i] == null ? '' : labels[i]);
        if (label.length > 20) label = label.slice(0, 19) + '…';
        ctx.fillText(label + ' (' + v + ')', x + 18, y);
        y += 22;
      });
    }
  };

  Chart.prototype.roundRect = function (ctx, x, y, w, h, r) {
    r = Math.min(r, w / 2, Math.max(h, 0));
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r);
    ctx.arcTo(x + w, y + h, x, y + h, 0);
    ctx.arcTo(x, y + h, x, y, 0);
    ctx.arcTo(x, y, x + w, y, r);
    ctx.closePath();
  };

  window.Chart = Chart;
})();
