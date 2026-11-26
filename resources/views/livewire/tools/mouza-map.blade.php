@php
    $urduFont = "font-family: 'Jameel Noori Nastaleeq', 'Noto Nastaliq Urdu', serif;";
@endphp

{{-- Leaflet + Geoman (draw/measure) + Turf (area/length) --}}
@push('head')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@geoman-io/leaflet-geoman-free@2.17.0/dist/leaflet-geoman.css" />
    <style>
        .nq-wrap { position: relative; }
        #nqMap { width: 100%; height: min(82vh, 780px); min-height: 480px; background: #0b1120; z-index: 1; }
        .nq-bar {
            display: flex; flex-wrap: wrap; gap: .5rem; align-items: center;
            padding: .6rem .75rem; background: #0b1324; border-bottom: 1px solid rgba(148,163,184,.18);
        }
        .nq-select, .nq-num {
            background: #0f1a30; color: #e2e8f0; border: 1px solid rgba(148,163,184,.3);
            border-radius: .6rem; padding: .45rem .7rem; font-weight: 600; font-size: .9rem;
        }
        .nq-select { min-width: 150px; }
        .nq-num { width: 92px; }
        .nq-btn {
            display: inline-flex; align-items: center; gap: .4rem; cursor: pointer;
            background: #1e293b; color: #e2e8f0; border: 1px solid rgba(148,163,184,.3);
            border-radius: .6rem; padding: .45rem .75rem; font-weight: 600; font-size: .85rem;
        }
        .nq-btn:hover { background: #334155; }
        .nq-killa-label { color: #fde68a; font-weight: 700; font-size: 11px; text-shadow: 0 1px 2px #000; background: transparent; border: 0; box-shadow: none; }
        .nq-killa-label::before { display: none; }
        .nq-mur-label { color: #fca5a5; font-weight: 800; font-size: 13px; text-shadow: 0 1px 3px #000; background: transparent; border: 0; box-shadow: none; }
        .nq-mur-label::before { display: none; }
        .leaflet-popup-content { font-size: 13px; }
        .nq-measure {
            position: absolute; top: .65rem; right: .65rem; z-index: 500; max-width: 240px;
            background: rgba(2,6,23,.88); color: #e2e8f0; border: 1px solid rgba(245,158,11,.5);
            border-radius: .7rem; padding: .6rem .75rem; font-size: .82rem; line-height: 1.5; display: none;
        }
        .nq-measure h4 { color: #fbbf24; font-weight: 800; margin: 0 0 .25rem; font-size: .8rem; }
        .nq-cal { display: none; align-items: center; gap: .4rem; padding-left: .5rem; margin-left: .25rem; border-left: 1px solid rgba(148,163,184,.25); }
        .nq-cal.show { display: inline-flex; flex-wrap: wrap; }
        .nq-hint { color: #94a3b8; font-size: .78rem; }
        .nq-chip { font-size: .72rem; color: #fca5a5; }
    </style>
@endpush

<div class="bg-[#070a13] text-slate-100">
    <div class="max-w-[1400px] mx-auto px-3 sm:px-5 py-4">

        <div class="flex items-center justify-between gap-3 mb-3 flex-wrap">
            <div>
                <h1 class="text-xl sm:text-2xl font-black text-white flex items-center gap-2">
                    <i class="fa-solid fa-map-location-dot text-amber-400"></i>
                    {{ __('Mouza Map') }} <span class="text-amber-400" style="{{ $urduFont }}">نقشہ</span>
                </h1>
                <p class="nq-hint mt-0.5">{{ __('Find a murabba and killa on satellite, and measure plots in kanal / marla.') }}</p>
            </div>
            <a href="{{ route('tools.index') }}" class="nq-btn"><i class="fa-solid fa-arrow-left"></i> {{ __('All Tools') }}</a>
        </div>

        <div class="rounded-2xl overflow-hidden border border-slate-700/60 shadow-2xl">
            <div class="nq-bar">
                <label class="nq-hint">{{ __('Mouza') }}</label>
                <select id="nqMouza" class="nq-select"></select>

                <label class="nq-hint ms-2">{{ __('Murabba') }}</label>
                <select id="nqMurabba" class="nq-select"></select>

                <button type="button" class="nq-btn" id="nqLocate"><i class="fa-solid fa-location-crosshairs text-amber-400"></i> {{ __('My Location') }}</button>
                <button type="button" class="nq-btn" id="nqGoto"><i class="fa-solid fa-crosshairs"></i> {{ __('Go to Coordinates') }}</button>
                <button type="button" class="nq-btn" id="nqClear"><i class="fa-solid fa-eraser"></i> {{ __('Clear Drawings') }}</button>
                <button type="button" class="nq-btn" id="nqShajra"><i class="fa-solid fa-layer-group text-amber-400"></i> {{ __('Shajra Overlay') }}</button>
                <input type="range" id="nqShajraOp" min="0" max="1" step="0.05" value="0.55" title="Shajra opacity" style="width:90px;display:none">

                {{-- Calibration (only for generated real mouza) --}}
                <span class="nq-cal" id="nqCal">
                    <span class="nq-hint"><i class="fa-solid fa-compass text-amber-400"></i> {{ __('Bearing') }}</span>
                    <input type="number" id="nqBearing" class="nq-num" step="0.5" value="0">
                    <input type="range" id="nqBearingR" min="0" max="360" step="0.5" value="0" style="width:120px">
                    <span class="nq-hint">{{ __('Killa (m)') }}</span>
                    <input type="number" id="nqKilla" class="nq-num" step="0.1" value="63.6">
                </span>
            </div>

            <div class="nq-wrap">
                <div id="nqMap"></div>
                <div class="nq-measure" id="nqMeasure">
                    <h4><i class="fa-solid fa-ruler-combined"></i> {{ __('Measurement') }}</h4>
                    <div id="nqMeasureBody"></div>
                </div>
            </div>
        </div>

        <p class="nq-hint mt-3">
            <i class="fa-solid fa-circle-info text-amber-400"></i>
            {{ __('Real Mianwali data is generated from the killa-number Excel and one anchor coordinate. Use Bearing / Killa size to line the grid up with the fields, then we add the remaining blocks.') }}
        </p>
    </div>
</div>

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@geoman-io/leaflet-geoman-free@2.17.0/dist/leaflet-geoman.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Turf.js/6.5.0/turf.min.js"></script>
    <script src="https://unpkg.com/leaflet-imageoverlay-rotated@0.2.1/Leaflet.ImageOverlay.Rotated.js"></script>
    <script>
    (function () {
        const DEMO = @json($mouza);
        const MIAN = @json($mianwali);

        // ---- Unit helpers (revenue standard: 1 marla = 272.25 sq ft) ----
        const SQFT_PER_SQM = 1 / 0.09290304, MARLA_SQFT = 272.25, ACRE_SQFT = 43560;
        function fmtArea(sqm) {
            const sqft = sqm * SQFT_PER_SQM;
            const totalMarla = Math.round((sqft / MARLA_SQFT) * 10) / 10;
            const kanal = Math.floor(totalMarla / 20 + 1e-9);
            const marla = totalMarla - kanal * 20;
            const acre = sqft / ACRE_SQFT;
            return (kanal > 0 ? kanal + ' kanal ' : '') + marla.toFixed(1) + ' marla &middot; ' + acre.toFixed(3) + ' acre';
        }
        function fmtLen(m) { return m.toFixed(1) + ' m &middot; ' + (m / 0.3048).toFixed(1) + ' ft'; }

        // ---- Murabbabandi geometry: 5x5 killas / 4x4 murabbas, snake numbering ----
        // snake numbering, starting TOP-LEFT and going DOWN: row 0 = top, even rows L->R, odd rows R->L.
        function killaCell(n) { const top = Math.floor((n - 1) / 5), i = (n - 1) % 5; return { top, col: top % 2 === 0 ? i : 4 - i }; }
        // Murabba numbering is COLUMN-MAJOR (not snake): 1-4 down col1, 5-8 down col2, ... 13-16 down col4.
        function murabbaCell(n) { return { col: Math.floor((n - 1) / 4), top: (n - 1) % 4 }; }

        // Build the anchor's block as GeoJSON, rotated by bearing, sized by killaM.
        function buildBlock(mian, bearing, killaM) {
            const a = mian.anchor;
            const blockData = mian.blocks[a.block] || {};
            const s = killaM;
            const aM = murabbaCell(a.murabba), aK = killaCell(a.killa);
            const acx = (aM.col * 5 + aK.col + 0.5) * s;                  // anchor killa centre (east)
            const acy = ((19 - (aM.top * 5 + aK.top)) + 0.5) * s;        // anchor killa centre (north); row 0 = top
            const th = bearing * Math.PI / 180, cos = Math.cos(th), sin = Math.sin(th);
            const latR = a.lat * Math.PI / 180;
            function pt(lx, ly) {
                const e = lx - acx, n = ly - acy;
                const eT = e * cos + n * sin, nT = -e * sin + n * cos;
                return [a.lon + eT / (111320 * Math.cos(latR)), a.lat + nT / 111320];
            }
            function rect(cx0, cy0, w, h, props) {
                return { type: 'Feature', properties: props, geometry: { type: 'Polygon', coordinates: [[
                    pt(cx0, cy0), pt(cx0 + w, cy0), pt(cx0 + w, cy0 + h), pt(cx0, cy0 + h), pt(cx0, cy0)
                ]] } };
            }
            const killas = [], outlines = [], murabbas = [];
            for (let mNo = 1; mNo <= 16; mNo++) {
                const mc = murabbaCell(mNo);
                const ownedList = (blockData[mNo] || blockData[String(mNo)] || []);
                const mx0 = mc.col * 5, my0 = (3 - mc.top) * 5;          // SW corner (west col, north row-from-bottom)
                outlines.push(rect(mx0 * s, my0 * s, 5 * s, 5 * s, { murabba: mNo, block: a.block }));
                const ctr = pt((mx0 + 2.5) * s, (my0 + 2.5) * s);
                murabbas.push({ no: mNo, center: ctr });
                for (let kNo = 1; kNo <= 25; kNo++) {
                    const kc = killaCell(kNo);
                    const gx = mx0 + kc.col, gy = 19 - (mc.top * 5 + kc.top);
                    const owned = ownedList.indexOf(kNo) !== -1;
                    killas.push(rect(gx * s, gy * s, s, s, { block: a.block, murabba: mNo, killa: kNo, owned }));
                }
            }
            return {
                killas: { type: 'FeatureCollection', features: killas },
                outlines: { type: 'FeatureCollection', features: outlines },
                murabbas,
                anchor: a,
            };
        }

        function init() {
            const el = document.getElementById('nqMap');
            if (!el || el._nqInit) return;
            el._nqInit = true;

            const g = (lyrs) => L.tileLayer('https://{s}.google.com/vt/lyrs=' + lyrs + '&x={x}&y={y}&z={z}',
                { maxZoom: 21, subdomains: ['mt0', 'mt1', 'mt2', 'mt3'], attribution: 'Google' });
            const bases = {
                'Satellite + Labels': g('y'), 'Satellite': g('s'), 'Streets': g('m'), 'Terrain': g('p'),
                'Esri Imagery': L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { maxZoom: 21, attribution: 'Esri' }),
                'OpenStreetMap': L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OSM' }),
            };
            const map = L.map(el, { center: [DEMO.mouzas[0].center[1], DEMO.mouzas[0].center[0]], zoom: 16, layers: [bases['Satellite + Labels']] });
            L.control.layers(bases, {}, { position: 'bottomright', collapsed: true }).addTo(map);
            L.control.scale({ imperial: true, metric: true }).addTo(map);

            // ---- Mouza registry ----
            const mouzas = {
                'chak-demo': { id: 'chak-demo', name: DEMO.mouzas[0].name + ' — ' + DEMO.mouzas[0].name_ur, type: 'prebuilt',
                    killas: DEMO.killas, outlines: DEMO.murabbaOutlines, murabbas: DEMO.mouzas[0].murabbas },
                'mianwali': { id: 'mianwali', name: MIAN.name + ' — ' + MIAN.name_ur, type: 'gen', mian: MIAN },
            };

            let killaLayer = null, murabbaLayer = null, anchorMarker = null, current = null, labelMarkers = [];

            function clearLayers() {
                [killaLayer, murabbaLayer, anchorMarker].forEach(l => { if (l) map.removeLayer(l); });
                labelMarkers.forEach(l => map.removeLayer(l));
                killaLayer = murabbaLayer = anchorMarker = null; labelMarkers = [];
            }

            function renderMouza(key) {
                const m = mouzas[key];
                current = m;
                clearLayers();
                const cal = document.getElementById('nqCal');
                cal.classList.toggle('show', m.type === 'gen');

                let killasFC, outlinesFC, murabbas, anchor = null;
                if (m.type === 'prebuilt') {
                    killasFC = m.killas; outlinesFC = m.outlines; murabbas = m.murabbas;
                } else {
                    const bearing = parseFloat(document.getElementById('nqBearing').value) || 0;
                    const killaM = parseFloat(document.getElementById('nqKilla').value) || 63.6;
                    const b = buildBlock(m.mian, bearing, killaM);
                    killasFC = b.killas; outlinesFC = b.outlines; murabbas = b.murabbas; anchor = b.anchor;
                }

                murabbaLayer = L.geoJSON(outlinesFC, {
                    style: { color: '#f87171', weight: 2, fill: false },
                    onEachFeature: (f, layer) => {
                        if (f.properties.murabba != null) {
                            const c = layer.getBounds().getCenter();
                            labelMarkers.push(L.marker(c, { icon: L.divIcon({ className: 'nq-mur-label', html: 'M' + f.properties.murabba, iconSize: [30, 16] }), interactive: false }).addTo(map));
                        }
                    },
                }).addTo(map);

                killaLayer = L.geoJSON(killasFC, {
                    style: f => f.properties.owned
                        ? { color: '#22c55e', weight: 1.4, fillColor: '#22c55e', fillOpacity: 0.28 }
                        : { color: '#fbbf24', weight: 0.8, fillColor: '#fbbf24', fillOpacity: 0.03, dashArray: '3 3' },
                    onEachFeature: (f, layer) => {
                        const p = f.properties, sqm = turf.area(f);
                        if (p.owned || m.type === 'prebuilt') {
                            layer.bindTooltip(String(p.killa), { permanent: true, direction: 'center', className: 'nq-killa-label' });
                        }
                        layer.bindPopup('<b>Killa ' + p.killa + '</b><br>' + (p.block ? 'Block ' + p.block + ' · ' : '') +
                            'Murabba ' + p.murabba + (p.owned ? ' <span style="color:#16a34a">(owned)</span>' : '') +
                            '<br><span style="color:#b45309">' + fmtArea(sqm) + '</span>');
                        layer.on('mouseover', () => layer.setStyle({ fillOpacity: 0.4 }));
                        layer.on('mouseout', () => layer.setStyle({ fillOpacity: p.owned ? 0.28 : 0.03 }));
                    },
                }).addTo(map);

                if (anchor) {
                    anchorMarker = L.marker([anchor.lat, anchor.lon]).addTo(map)
                        .bindPopup('Anchor: Block ' + anchor.block + ' / Murabba ' + anchor.murabba + ' / Killa ' + anchor.killa);
                }
                try { map.fitBounds(killaLayer.getBounds(), { padding: [20, 20] }); } catch (e) {}

                // murabba dropdown
                const murSel = document.getElementById('nqMurabba');
                murSel.innerHTML = '<option value="">' + 'All / سب' + '</option>';
                murabbas.forEach(mb => {
                    const o = document.createElement('option');
                    o.value = mb.no; o.textContent = 'Murabba ' + mb.no;
                    o.dataset.lat = mb.center[1]; o.dataset.lon = mb.center[0];
                    murSel.appendChild(o);
                });
            }

            // ---- Mouza / murabba selects ----
            const mouzaSel = document.getElementById('nqMouza');
            Object.values(mouzas).forEach(m => { const o = document.createElement('option'); o.value = m.id; o.textContent = m.name; mouzaSel.appendChild(o); });
            mouzaSel.addEventListener('change', () => renderMouza(mouzaSel.value));
            document.getElementById('nqMurabba').addEventListener('change', (e) => {
                const opt = e.target.selectedOptions[0];
                if (opt && opt.value) map.flyTo([+opt.dataset.lat, +opt.dataset.lon], 18);
                else if (killaLayer) map.fitBounds(killaLayer.getBounds(), { padding: [20, 20] });
            });

            // ---- Calibration: re-generate live ----
            const bInput = document.getElementById('nqBearing'), bRange = document.getElementById('nqBearingR'), kInput = document.getElementById('nqKilla');
            function recal(src) {
                if (src === 'range') bInput.value = bRange.value; else bRange.value = bInput.value;
                if (current && current.type === 'gen') renderMouza(current.id);
            }
            bInput.addEventListener('input', () => recal('num'));
            bRange.addEventListener('input', () => recal('range'));
            kInput.addEventListener('input', () => { if (current && current.type === 'gen') renderMouza(current.id); });

            // ---- GPS ----
            let gpsMarker = null;
            document.getElementById('nqLocate').addEventListener('click', () => map.locate({ setView: true, maxZoom: 18, enableHighAccuracy: true }));
            map.on('locationfound', e => {
                if (gpsMarker) map.removeLayer(gpsMarker);
                gpsMarker = L.marker(e.latlng).addTo(map).bindPopup('آپ یہاں ہیں / You are here').openPopup();
                L.circle(e.latlng, { radius: e.accuracy, color: '#38bdf8', weight: 1, fillOpacity: 0.1 }).addTo(map);
            });
            map.on('locationerror', () => alert('Location not available — please allow location access.'));

            // ---- Go to coordinates ----
            document.getElementById('nqGoto').addEventListener('click', () => {
                const v = prompt('Enter coordinates (lat, lon)\nMisal: 28.86385, 70.51155');
                if (!v) return;
                const m = v.split(/[ ,]+/).map(Number).filter(n => !isNaN(n));
                if (m.length >= 2) { map.flyTo([m[0], m[1]], 18); L.marker([m[0], m[1]]).addTo(map).bindPopup(m[0].toFixed(5) + ', ' + m[1].toFixed(5)).openPopup(); }
                else alert('Could not read those coordinates.');
            });

            // ---- Drawing + measuring ----
            map.pm.addControls({ position: 'topleft', drawMarker: true, drawCircleMarker: false, drawPolyline: true,
                drawRectangle: true, drawPolygon: true, drawCircle: true, drawText: false,
                editMode: true, dragMode: true, cutPolygon: false, removalMode: true, rotateMode: false });
            map.pm.setLang('en');
            const measureBox = document.getElementById('nqMeasure'), measureBody = document.getElementById('nqMeasureBody');
            function describe(layer) {
                try {
                    if (layer instanceof L.Circle) { const r = layer.getRadius(); return 'Circle r = ' + r.toFixed(1) + ' m<br><b>Area:</b> ' + fmtArea(Math.PI * r * r); }
                    const gj = layer.toGeoJSON(), t = gj.geometry.type;
                    if (t === 'Polygon' || t === 'MultiPolygon') return '<b>Area:</b> ' + fmtArea(turf.area(gj)) + '<br><b>Perimeter:</b> ' + fmtLen(turf.length(turf.polygonToLine(gj), { units: 'meters' }));
                    if (t === 'LineString') return '<b>Distance:</b> ' + fmtLen(turf.length(gj, { units: 'meters' }));
                    if (t === 'Point') { const c = gj.geometry.coordinates; return '<b>Marker:</b><br>' + c[1].toFixed(5) + ', ' + c[0].toFixed(5); }
                } catch (e) { return 'Shape added.'; }
                return 'Shape added.';
            }
            map.on('pm:create', e => {
                const info = describe(e.layer);
                measureBody.innerHTML = info; measureBox.style.display = 'block';
                e.layer.bindPopup(info);
                e.layer.on('pm:edit', () => { const i = describe(e.layer); e.layer.setPopupContent(i); measureBody.innerHTML = i; });
                if (!(e.layer instanceof L.Marker)) e.layer.openPopup();
            });
            document.getElementById('nqClear').addEventListener('click', () => { map.pm.getGeomanLayers().forEach(l => map.removeLayer(l)); measureBox.style.display = 'none'; });

            // ---- Shajra (mussavi) image overlay, auto-placed from the anchor; rotates with Bearing ----
            const SHAJRA_URL = @json(asset('mouza/mianwali-shajra.webp'));
            const SH = { imgW: 710, imgH: 775, ax: 180, ay: 150, scale: 9.6 }; // anchor pixel + metres/pixel (calibratable)
            const A = MIAN.anchor;
            function shajraCorner(px, py, bearing) {
                const e0 = (px - SH.ax) * SH.scale, n0 = -(py - SH.ay) * SH.scale;
                const th = bearing * Math.PI / 180, c = Math.cos(th), s = Math.sin(th);
                const eT = e0 * c + n0 * s, nT = -e0 * s + n0 * c;
                return L.latLng(A.lat + nT / 111320, A.lon + eT / (111320 * Math.cos(A.lat * Math.PI / 180)));
            }
            function shajraCorners(b) { return [shajraCorner(0, 0, b), shajraCorner(SH.imgW, 0, b), shajraCorner(0, SH.imgH, b)]; }
            let shajra = null;
            const opInput = document.getElementById('nqShajraOp');
            document.getElementById('nqShajra').addEventListener('click', () => {
                if (shajra) { map.removeLayer(shajra); shajra = null; opInput.style.display = 'none'; return; }
                if (!L.imageOverlay || !L.imageOverlay.rotated) { alert('Rotated overlay not loaded.'); return; }
                const b = 0; // the shajra screenshot is north-up, so it is placed without rotation
                const c = shajraCorners(b);
                shajra = L.imageOverlay.rotated(SHAJRA_URL, c[0], c[1], c[2], { opacity: parseFloat(opInput.value) || 0.55 }).addTo(map);
                opInput.style.display = 'inline-block';
                try { map.fitBounds(L.latLngBounds([c[0], c[1], c[2], shajraCorner(SH.imgW, SH.imgH, b)]), { padding: [30, 30] }); } catch (e) {}
            });
            opInput.addEventListener('input', e => { if (shajra) shajra.setOpacity(parseFloat(e.target.value)); });
            window._nqRepositionShajra = function (b) { if (shajra) { const c = shajraCorners(b); shajra.reposition(c[0], c[1], c[2]); } };

            // Start on the real Mianwali mouza so the anchor is visible first.
            mouzaSel.value = 'mianwali';
            renderMouza('mianwali');
            setTimeout(() => map.invalidateSize(), 200);
        }

        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
    })();
    </script>
@endpush
