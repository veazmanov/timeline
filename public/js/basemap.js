window.createBaseMap = function (D) {
  const { esc } = window.Cards;
  const OSM = '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';
  const ESRI = 'Tiles © Esri';
  const dark = document.documentElement.dataset.theme === 'dark'; // only the CARTO base map needs it; the rest follows the CSS
  const esri = name => `https://server.arcgisonline.com/ArcGIS/rest/services/${name}/MapServer/tile/{z}/{y}/{x}`;
  // [url, attribution, highest zoom the tiles exist at]. Beyond that Leaflet enlarges the last level.
  const BASE = {
    osm: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png', OSM, 19],
    plain: [`https://{s}.basemaps.cartocdn.com/rastertiles/${dark ? 'dark' : 'light'}_nolabels/{z}/{x}/{y}{r}.png`, OSM + ' © <a href="https://carto.com/attributions">CARTO</a>', 19],
    'esri-terrain': [esri('World_Terrain_Base'), ESRI + ', USGS, NOAA', 13],
    'esri-relief': [esri('World_Shaded_Relief'), ESRI, 13],
    'esri-physical': [esri('World_Physical_Map'), ESRI + ', US National Park Service', 8],
    'esri-gray': [esri('Canvas/World_Light_Gray_Base'), ESRI, 16],
    topo: ['https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', OSM + ', SRTM | © OpenTopoMap (CC-BY-SA)', 17],
  };
  const map = L.map('map', { zoomControl: D.editing, zoomSnap: 0.25, maxZoom: 12 });
  map.attributionControl.setPrefix(false);
  if (D.basemap === 'natural') naturalEarth(map);
  else if (BASE[D.basemap]) {
    const [url, attribution, native] = BASE[D.basemap];
    L.tileLayer(url, { attribution, maxNativeZoom: native, maxZoom: 18, subdomains: 'abcd', detectRetina: false }).addTo(map);
  }
  // Natural Earth, drawn from GeoJSON files on this server (built by bin/build-basemap).
  function naturalEarth(map) {
    map.getContainer().classList.add('natural');
    map.attributionControl.addAttribution('<a href="https://www.naturalearthdata.com/">Natural Earth</a>');
    const pane = (name, z) => { map.createPane(name).style.zIndex = z; return name; };
    const geo = (file, style, paneName) => {
      const layer = L.geoJSON(null, { style, pane: paneName, interactive: false });
      layer.load = () => layer.loaded ||= fetch(`${D.geoBase}/${file}.json?v=${D.geoVersion}`).then(r => r.json()).then(j => (layer.addData(j), j));
      return layer;
    };
    const land = geo('land', { className: 'ne-land', weight: 0.8, fillOpacity: 1 }, pane('ne-land', 201));
    const lakes = geo('lakes', { className: 'ne-water', weight: 0.6, fillOpacity: 1 }, pane('ne-lakes', 203));
    const rivers = geo('rivers', f => ({ className: 'ne-river', weight: f.properties.scalerank <= 4 ? 1.25 : f.properties.scalerank <= 7 ? 0.85 : 0.5 }), pane('ne-rivers', 204));
    const borders = geo('borders', { className: 'ne-border', weight: 0.8, dashArray: '3 3' }, pane('ne-borders', 205));
    for (const l of [land, lakes, rivers]) l.load().then(() => l.addTo(map));
    // Relief: transparent shading tiles (bin/build-relief) between the land and the water. Whole world to
    // zoom 5; Europe and the Mediterranean to zoom 7, enlarged beyond that.
    const reliefPane = pane('ne-relief', 202);
    const tiles = `${D.tilesBase}/relief/{z}/{x}/{y}.webp?v=${D.reliefVersion}`;
    // The local mosaic covers whole z6 tiles. Partition both grids at
    // their native zoom so the two transparent reliefs never stack.
    const Terrain = L.TileLayer.extend({
      _isValidTile(coords) {
        if (!L.TileLayer.prototype._isValidTile.call(this, coords)) return false;
        const scale = 2 ** (coords.z - 6);
        const x = this._wrapCoords(coords).x / scale, y = coords.y / scale;
        const inside = x >= 32 && x < 36 && y >= 20 && y < 24;
        return inside === Boolean(this.options.glo90);
      },
    });
    const regional = D.glo90Version ? (...args) => new Terrain(...args) : L.tileLayer;
    const relief = L.layerGroup(D.reliefVersion ? [
      L.tileLayer(tiles, { pane: reliefPane, maxNativeZoom: 5, maxZoom: 5.49, className: 'ne-relief' }),
      regional(tiles, { pane: reliefPane, minNativeZoom: 6, maxNativeZoom: 7, minZoom: 5.5, maxZoom: 12,
        bounds: [[27, -25], [72, 50]], className: 'ne-relief' }),
    ] : []);
    if (D.glo90Version) {
      relief.addLayer(new Terrain(`${D.tilesBase}/glo90/{z}/{x}/{y}.webp?v=${D.glo90Version}`, {
        pane: reliefPane, glo90: true, minZoom: 5.5, maxZoom: 12, maxNativeZoom: 9,
        className: 'ne-relief', attribution: '<a href="' + D.geoBase + '/glo90.txt">Copernicus GLO-90</a>',
      }));
    }
    const hasRelief = D.reliefVersion || D.glo90Version;
    if (hasRelief) relief.addTo(map);
    borders.on('add', () => borders.load());
    // Borders c. 1600 (bin/build-borders-1600, from Historical Basemaps): the Empire drawn firmly, the Ottoman
    // Empire a little less so, the others lightly, each with its name. On from the start; the switch is in the layers menu.
    const p1600 = pane('ne-1600', 206);
    const states = L.layerGroup();
    const shapes1600 = geo('borders1600', f => f.properties.hre
      ? { className: 'ne-hre', weight: 2, fillOpacity: 1 } : f.properties.ottoman
      ? { className: 'ne-ottoman', weight: 1.8, fillOpacity: 1 } : { className: 'ne-1600', weight: 0.9, fill: false }, p1600);
    const borders1600 = L.layerGroup([shapes1600, states]).on('add', () => {
      map.attributionControl.addAttribution(HB);
      shapes1600.load().then(j => { if (!states.getLayers().length) for (const f of j.features) states.addLayer(
        L.marker(f.properties.at, { pane: p1600, interactive: false, keyboard: false,
          icon: L.divIcon({ className: 'ne-state' + (f.properties.hre ? ' hre' : f.properties.ottoman ? ' ottoman' : ''), html: esc(f.properties.name), iconSize: null }) })); });
    }).on('remove', () => map.attributionControl.removeAttribution(HB));
    const HB = 'Borders c. 1600: <a href="https://github.com/aourednik/historical-basemaps">Historical Basemaps</a>';
    borders1600.addTo(map);
    const names = L.layerGroup(); // a stand-in: switching it toggles the place labels
    names.on('add', () => map.getContainer().classList.remove('hidenames')).on('remove', () => map.getContainer().classList.add('hidenames'));
    // Label one visible, relatively straight reach per river, largest rivers first.
    const riverPane = pane('ne-river-names', 205);
    const riverNames = L.layerGroup().addTo(map);
    let redraw;
    function scheduleNames() {
      cancelAnimationFrame(redraw);
      redraw = requestAnimationFrame(drawRiverNames);
    }
    function drawRiverNames() {
      riverNames.clearLayers();
      const zoom = map.getZoom();
      if (zoom < 5 || !map.hasLayer(rivers) || !map.hasLayer(names)) return;
      const container = map.getContainer(), origin = container.getBoundingClientRect();
      const occupied = [];
      for (const el of container.querySelectorAll('.ne-state, .lbl:not(.ahead), .stg')) {
        const r = el.getBoundingClientRect();
        if (r.width) occupied.push(L.bounds([r.left - origin.left, r.top - origin.top], [r.right - origin.left, r.bottom - origin.top]));
      }
      const view = L.bounds([0, 0], map.getSize()), seen = new Set();
      const visible = map.getBounds();
      const lines = rivers.getLayers().filter(l => {
        const p = l.feature.properties;
        return p.name_en && p.min_label <= zoom && visible.intersects(l.getBounds());
      }).sort((a, b) => a.feature.properties.scalerank - b.feature.properties.scalerank);
      for (const line of lines) {
        const sourceName = line.feature.properties.name_en;
        const name = sourceName === 'Rhein' ? 'Rhine' : sourceName;
        if (seen.has(name)) continue;
        const width = 8 * name.length + 12;
        const parts = line.getLatLngs();
        let best;
        for (const part of Array.isArray(parts[0]) ? parts : [parts]) {
          const points = part.map(ll => map.latLngToContainerPoint(ll));
          for (let i = 0; i + 1 < points.length; i++) {
            const segment = L.LineUtil.clipSegment(points[i], points[i+1], view);
            if (!segment) continue;
            const [a, end] = segment;
            let b = end, length = a.distanceTo(b), last = i + 1;
            // Join short segments only when their chord follows the water.
            for (let j = i + 2; length < width && j < points.length && view.contains(b); j++) {
              length += b.distanceTo(points[j]);
              b = points[j];
              last = j;
            }
            const chord = a.distanceTo(b);
            if (chord < width || chord < 0.92 * length) continue;
            const dir = b.subtract(a).divideBy(b.x < a.x ? -chord : chord);
            // The midpoint of a chord can lie well inland on a bend.
            const mid = a.add(b).divideBy(2);
            let anchor = L.LineUtil.closestPointOnSegment(mid, a, end);
            for (let j = i + 1; j < last; j++) {
              const point = L.LineUtil.closestPointOnSegment(mid, points[j], points[j + 1]);
              if (point.distanceTo(mid) < anchor.distanceTo(mid)) anchor = point;
            }
            const center = anchor.add(L.point(dir.y, -dir.x).multiplyBy(10));
            const half = L.point(Math.abs(dir.x), Math.abs(dir.y)).multiplyBy(width/2).add([8, 10]);
            const box = L.bounds(center.subtract(half), center.add(half));
            if (!view.contains(box) || occupied.some(r => r.intersects(box))) continue;
            const score = Math.min(chord, width * 2) - center.distanceTo(view.getCenter()) / 8;
            if (!best || score > best.score) best = { center, box, score, angle: Math.atan2(dir.y, dir.x) };
          }
        }
        if (!best) continue;
        // Leaflet translates the marker. Only rotate its child so the
        // translation itself never rotates around the map pane origin.
        const text = document.createElement('span');
        text.textContent = name;
        text.style.transform = `rotate(${best.angle}rad)`;
        L.marker(map.containerPointToLatLng(best.center), {
          pane: riverPane, interactive: false, keyboard: false,
          icon: L.divIcon({ className: 'ne-river-name', html: text, iconSize: null }),
        }).addTo(riverNames);
        occupied.push(best.box);
        seen.add(name);
      }
    }
    map.on('moveend placenameschange', scheduleNames);
    rivers.on('add remove', scheduleNames);
    names.on('add remove', scheduleNames);
    states.on('layeradd add remove', scheduleNames);
    names.addTo(map);
    L.control.layers(null, { 'Place names': names, ...(hasRelief ? { 'Relief': relief } : {}), 'Rivers': rivers, 'Lakes': lakes, 'Borders c. 1600': borders1600, 'Modern borders': borders }, { position: 'topright' }).addTo(map);
  }

  return map;
};
