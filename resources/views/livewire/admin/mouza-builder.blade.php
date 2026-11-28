@assets
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
    <script src="https://unpkg.com/leaflet-imageoverlay-rotated@0.2.1/Leaflet.ImageOverlay.Rotated.js"></script>
@endassets

<div class="p-3 sm:p-4" x-data="{ imp: @js(! $mouza), cp: false }">
    <style>
        .mb-grid { display:grid; grid-template-columns: 300px 1fr; gap:.75rem; }
        @media (max-width: 900px){ .mb-grid{ grid-template-columns:1fr; } }
        #mbMap { height: min(80vh, 760px); min-height:460px; border-radius:.75rem; z-index:1; background:#0b1120; }
        .mb-side { background:#0b1324; border:1px solid rgba(148,163,184,.18); border-radius:.75rem; padding:.75rem; max-height:min(80vh,760px); overflow:auto; }
        .blk-row { display:flex; align-items:center; gap:.5rem; width:100%; text-align:left; padding:.4rem .5rem; border-radius:.5rem; color:#e2e8f0; font-weight:600; font-size:.85rem; border:1px solid transparent; }
        .blk-row:hover { background:#1e293b; }
        .blk-row.active { background:#1e293b; border-color:#f59e0b; }
        .dot { width:10px; height:10px; border-radius:50%; background:#64748b; flex:none; }
        .dot.placed { background:#22c55e; }
        .mb-btn { display:inline-flex; align-items:center; gap:.35rem; cursor:pointer; background:#1e293b; color:#e2e8f0; border:1px solid rgba(148,163,184,.3); border-radius:.5rem; padding:.4rem .6rem; font-weight:600; font-size:.8rem; }
        .mb-btn:hover{ background:#334155; }
        .mb-btn-amber{ background:#f59e0b; color:#0f172a; border-color:#f59e0b; }
        .mb-btn-green{ background:#22c55e; color:#0f172a; border-color:#22c55e; }
        .mb-input{ background:#0f1a30; color:#e2e8f0; border:1px solid rgba(148,163,184,.3); border-radius:.45rem; padding:.3rem .5rem; font-size:.8rem; width:100%; }
        .mb-hint{ color:#94a3b8; font-size:.74rem; }
        /* Plain killa-number label: no box/background, just text */
        .mb-killa-label, .mb-killa-label.leaflet-tooltip { background:transparent; border:0; box-shadow:none; padding:0; color:#fde68a; font-weight:800; font-size:12px; text-shadow:0 1px 2px #000, 0 0 3px #000; white-space:nowrap; }
        .mb-killa-label::before { display:none !important; border:0 !important; }
        /* Block/murabba number (e.g. 232/16) in the murabba centre, plain text */
        .mb-mur-label { background:transparent; border:0; box-shadow:none; color:#fca5a5; font-weight:800; font-size:13px; text-align:center; line-height:16px; text-shadow:0 1px 3px #000, 0 0 3px #000; white-space:nowrap; }
        /* Bare zoom buttons (map ke upar right) */
        .mb-zoom { display:flex; flex-direction:column; gap:6px; }
        .mb-zoom button { width:44px; height:44px; border-radius:10px; background:#0f172a; color:#f8fafc; border:1px solid rgba(148,163,184,.45); font-size:18px; font-weight:800; cursor:pointer; box-shadow:0 2px 8px rgba(0,0,0,.45); display:flex; align-items:center; justify-content:center; }
        .mb-zoom button:hover { background:#f59e0b; color:#0f172a; border-color:#f59e0b; }
        .mb-zoom .mb-zl { text-align:center; font-size:11px; font-weight:800; color:#fde68a; background:#0f172acc; border-radius:6px; padding:2px 0; }
        /* Search panel */
        .mb-find { background:#0f1a30; border:1px solid rgba(245,158,11,.35); border-radius:.6rem; padding:.6rem; margin-bottom:.7rem; }
        .mb-find select { appearance:auto; }
        .mb-find label { display:block; color:#94a3b8; font-size:.72rem; margin:.35rem 0 .15rem; }
        .mb-toast{ position:fixed; bottom:1rem; right:1rem; z-index:9999; background:#16a34a; color:#fff; padding:.5rem .9rem; border-radius:.6rem; font-weight:600; font-size:.85rem; display:none; }
    </style>

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <div class="flex items-center gap-2">
            <h1 class="text-lg font-black text-white flex items-center gap-2"><i class="fa-solid fa-map-location-dot text-amber-400"></i> Mouza Map Builder</h1>
            <select class="mb-input" style="width:auto" onchange="location='?mouza='+this.value">
                @foreach ($allMouzas as $mz)
                    <option value="{{ $mz->id }}" @selected($mouza && $mz->id === $mouza->id)>{{ $mz->name }} — {{ $mz->tehsil->name }}, {{ $mz->tehsil->district->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <button type="button" class="mb-btn" x-on:click="imp=!imp"><i class="fa-solid fa-file-excel text-green-400"></i> Import Excel</button>
            @if($mouza)
            <button type="button" class="mb-btn" x-on:click="if(confirm('Is mouza ka saara map data delete kar dein? Undo nahi hoga.')) $wire.deleteMouzaData()"><i class="fa-solid fa-trash text-rose-400"></i> Delete mouza</button>
            <span class="mb-hint">Status: <b id="mbStatus" class="{{ $mouza->status === 'published' ? 'text-green-400' : 'text-amber-400' }}">{{ $mouza->status }}</b></span>
            <button type="button" class="mb-btn" x-on:click="cp=!cp"><i class="fa-solid fa-crosshairs text-amber-400"></i> Control Points</button>
            <button class="mb-btn mb-btn-amber" id="mbAuto"><i class="fa-solid fa-wand-magic-sparkles"></i> Auto-arrange</button>
            <button class="mb-btn mb-btn-green" id="mbSaveAll"><i class="fa-solid fa-floppy-disk"></i> Save all</button>
            <button class="mb-btn" id="mbMove"><i class="fa-solid fa-up-down-left-right"></i> Move map</button>
            <button class="mb-btn" id="mbShajra"><i class="fa-solid fa-layer-group text-amber-400"></i> Shajra</button>
            <input type="range" id="mbShajraOp" min="0" max="1" step="0.05" value="0.55" style="width:90px;display:none">
            <button class="mb-btn mb-btn-green" wire:click="togglePublish"><i class="fa-solid fa-globe"></i> Publish / Draft</button>
            @endif
        </div>
    </div>

    {{-- Import Excel panel --}}
    <div x-show="imp" x-cloak class="mb-3 p-3 rounded-xl" style="background:#0b1324;border:1px solid rgba(148,163,184,.2)">
        <div class="text-white font-bold text-sm mb-2"><i class="fa-solid fa-file-excel text-green-400"></i> Naya mouza — Excel se import</div>
        <div class="flex flex-wrap gap-2 items-end">
            <div><div class="mb-hint">District</div><input type="text" wire:model="impDistrict" class="mb-input" placeholder="e.g. Rahim Yar Khan"></div>
            <div><div class="mb-hint">Tehsil</div><input type="text" wire:model="impTehsil" class="mb-input" placeholder="e.g. Khanpur"></div>
            <div><div class="mb-hint">Mouza</div><input type="text" wire:model="impMouza" class="mb-input" placeholder="e.g. Mianwali"></div>
            <div><div class="mb-hint">Excel (.xlsx)</div><input type="file" wire:model="excelFile" accept=".xlsx,.xls" class="mb-input"></div>
            <button type="button" class="mb-btn mb-btn-green" wire:click="importExcel" wire:loading.attr="disabled" wire:target="importExcel,excelFile">
                <span wire:loading.remove wire:target="importExcel,excelFile"><i class="fa-solid fa-upload"></i> Import &amp; build map</span>
                <span wire:loading wire:target="importExcel,excelFile">Processing…</span>
            </button>
        </div>
        @error('excelFile') <div class="text-rose-400 text-xs mt-1">{{ $message }}</div> @enderror
        @error('impDistrict') <div class="text-rose-400 text-xs mt-1">District zaroori hai.</div> @enderror
        @error('impTehsil') <div class="text-rose-400 text-xs mt-1">Tehsil zaroori hai.</div> @enderror
        @error('impMouza') <div class="text-rose-400 text-xs mt-1">Mouza zaroori hai.</div> @enderror
        <p class="mb-hint mt-2">Excel columns: <b>block/murabba</b> (jaise 232/16), <b>killa</b>, <b>lat</b>, <b>lon</b> (sirf anchor killa par). Us coordinate se poora map khud ban jayega.</p>
    </div>

    {{-- Control Points panel: known killas with real coordinates (from the official portal) --}}
    <div x-show="cp" x-cloak class="mb-3 p-3 rounded-xl" style="background:#0b1324;border:1px solid rgba(148,163,184,.2)">
        <div class="text-white font-bold text-sm mb-1"><i class="fa-solid fa-crosshairs text-amber-400"></i> Control Points — accurate placement</div>
        <p class="mb-hint mb-2">Official portal (lis.pulse.gop.pk waghera) se <b>2–4 known killas</b> ke asal coordinates daalein, phir <b>Fit grid</b>. Jitne zyada aur door door points, utni accuracy.</p>
        <div class="flex flex-wrap gap-2 items-end">
            <div><div class="mb-hint">Block</div><input type="text" wire:model="cpBlock" class="mb-input" style="width:90px" placeholder="232"></div>
            <div><div class="mb-hint">Murabba</div><input type="number" wire:model="cpMurabba" class="mb-input" style="width:90px" placeholder="16"></div>
            <div><div class="mb-hint">Killa</div><input type="number" wire:model="cpKilla" class="mb-input" style="width:80px" placeholder="15"></div>
            <div><div class="mb-hint">Lat</div><input type="text" wire:model="cpLat" class="mb-input" style="width:120px" placeholder="28.86279"></div>
            <div><div class="mb-hint">Lon</div><input type="text" wire:model="cpLon" class="mb-input" style="width:120px" placeholder="70.51432"></div>
            <button type="button" class="mb-btn mb-btn-amber" wire:click="addControlPoint"><i class="fa-solid fa-plus"></i> Add</button>
        </div>
        @error('cpBlock') <div class="text-rose-400 text-xs mt-1">{{ $message }}</div> @enderror
        @error('cpMurabba') <div class="text-rose-400 text-xs mt-1">{{ $message }}</div> @enderror
        @error('cpKilla') <div class="text-rose-400 text-xs mt-1">{{ $message }}</div> @enderror
        @error('cpLat') <div class="text-rose-400 text-xs mt-1">{{ $message }}</div> @enderror
        @error('cpLon') <div class="text-rose-400 text-xs mt-1">{{ $message }}</div> @enderror

        <div class="mt-2 flex flex-col gap-1">
            @forelse($controlPoints as $cp)
                <div class="flex items-center gap-2 text-sm text-slate-200" data-cp data-block="{{ $cp->block_no }}" data-mur="{{ $cp->murabba_no }}" data-killa="{{ $cp->killa_no }}" data-lat="{{ $cp->lat }}" data-lon="{{ $cp->lon }}">
                    <i class="fa-solid fa-location-dot text-amber-400"></i>
                    <b>{{ $cp->block_no }}/{{ $cp->murabba_no }}</b> killa {{ $cp->killa_no }}
                    <span class="mb-hint">→ {{ $cp->lat }}, {{ $cp->lon }}</span>
                    <button type="button" class="mb-btn" style="padding:.2rem .5rem" wire:click="removeControlPoint({{ $cp->id }})"><i class="fa-solid fa-xmark text-rose-400"></i></button>
                </div>
            @empty
                <div class="mb-hint">Abhi koi control point nahi. Upar se add karein.</div>
            @endforelse
        </div>

        <button type="button" class="mb-btn mb-btn-green mt-3" onclick="window._fitGrid && window._fitGrid()">
            <i class="fa-solid fa-wand-magic-sparkles"></i> Fit grid ({{ count($controlPoints) }} points)
        </button>
        <span class="mb-hint ms-2">2+ points se bearing, size aur position fit honge.</span>
    </div>

    @if($mouza)
    <div class="mb-grid" wire:ignore>
        {{-- Sidebar --}}
        <div class="mb-side">
            <div class="mb-find">
                <div class="text-white font-bold text-sm"><i class="fa-solid fa-magnifying-glass text-amber-400"></i> Murabba / Khasra dhoondein</div>
                <label for="mbFindBlock">Block</label>
                <select id="mbFindBlock" class="mb-input">
                    <option value="">— Block chunein —</option>
                    @foreach ($blocks as $b)
                        <option value="{{ $b['block_no'] }}">Block {{ $b['block_no'] }}</option>
                    @endforeach
                </select>
                <label for="mbFindMur">Murabba</label>
                <select id="mbFindMur" class="mb-input" disabled><option value="">— Pehle block —</option></select>
                <label for="mbFindKilla">Khasra / Killa</label>
                <select id="mbFindKilla" class="mb-input" disabled><option value="">— Pehle murabba —</option></select>
                <div class="flex gap-2 mt-2">
                    <button type="button" class="mb-btn mb-btn-amber" id="mbFindGo" style="flex:1;justify-content:center"><i class="fa-solid fa-location-crosshairs"></i> Map par dikhao</button>
                    <button type="button" class="mb-btn" id="mbFindClear" title="Saaf karein"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <input type="text" id="mbSearch" class="mb-input mt-2" placeholder="Ya likhein: 233/1 ya 233/1/5 → Enter">
                <div id="mbFindStatus" class="mt-1" style="font-size:.75rem;font-weight:700;min-height:1em"></div>
            </div>
            <div class="mb-hint mb-2">Blocks ({{ count($blocks) }}) — click to select, then place on the map.</div>
            <div id="mbBlocks">
                @foreach ($blocks as $b)
                    <button class="blk-row" data-block="{{ $b['block_no'] }}">
                        <span class="dot {{ $b['placed'] ? 'placed' : '' }}"></span>
                        <span>Block {{ $b['block_no'] }}</span>
                        <span class="mb-hint" style="margin-left:auto">{{ count($murabbas[$b['block_no']] ?? []) }} murabba</span>
                    </button>
                @endforeach
            </div>

            {{-- Selected block controls --}}
            <div id="mbControls" class="mt-3 pt-3" style="display:none; border-top:1px solid rgba(148,163,184,.2)">
                <div class="text-white font-bold text-sm mb-2">Block <span id="mbSelNo"></span></div>
                <div class="flex gap-2 mb-2">
                    <button class="mb-btn mb-btn-amber" id="mbPlace"><i class="fa-solid fa-crosshairs"></i> <span id="mbPlaceLbl">Place</span></button>
                    <button class="mb-btn" id="mbClear"><i class="fa-solid fa-xmark"></i> Clear</button>
                </div>
                <label class="mb-hint">Bearing (°)</label>
                <div class="flex items-center gap-2 mb-2">
                    <input type="range" id="mbBearing" min="0" max="360" step="0.5" value="0" style="flex:1">
                    <input type="number" id="mbBearingN" class="mb-input" style="width:72px" step="0.5" value="0">
                </div>
                <label class="mb-hint">Killa size (m)</label>
                <input type="number" id="mbKilla" class="mb-input mb-2" step="0.1" value="63.6">
                <button class="mb-btn mb-btn-green w-full justify-center mt-2" id="mbSave"><i class="fa-solid fa-floppy-disk"></i> Save this block</button>
                <p class="mb-hint mt-2">Tip: click <b>Place</b>, then click the map at the block's corner. Drag the pin to fine-tune, adjust bearing to line it up with the fields / shajra, then Save.</p>
            </div>
        </div>

        {{-- Map --}}
        <div><div id="mbMap"></div></div>
    </div>

    <div class="mb-toast" id="mbToast" wire:ignore></div>
    @else
    <div class="p-6 text-center" style="background:#0b1324;border:1px solid rgba(148,163,184,.2);border-radius:.75rem;color:#94a3b8">
        Koi mouza mojood nahi. Upar <b class="text-green-400">"Import Excel"</b> se Excel upload karein — Excel ke killa coordinate se poora map khud ban jayega.
    </div>
    @endif
</div>

@if($mouza)
@script
<script>
    const MOUZA = @js(['id' => $mouza->id, 'name' => $mouza->name, 'bearing' => (float) $mouza->bearing, 'killa_m' => (float) $mouza->killa_m, 'center_lat' => $mouza->center_lat, 'center_lon' => $mouza->center_lon, 'zoom' => (int) $mouza->zoom]);
    const BLOCKS = @js($blocks);
    const MURABBAS = @js($murabbas);
    const SHAJRA = @js($shajraUrl);

    // snake numbering, starting TOP-LEFT and going DOWN: row 0 = top, even rows L->R, odd rows R->L.
    // (top=row from top, col=0 is west/left). 5x5 killas, 4x4 murabbas.
    function killaCell(n){ const top=Math.floor((n-1)/5), i=(n-1)%5; return {top, col: top%2===0? i : 4-i}; }
    // Murabba numbering is COLUMN-MAJOR (not snake): 1-4 down col1, 5-8 down col2, ... 13-16 down col4.
    function murabbaCell(n){ return { col: Math.floor((n-1)/4), top: (n-1)%4 }; }

    const map = L.map('mbMap', {
        center: [MOUZA.center_lat || 30.5, MOUZA.center_lon || 71.5],
        zoom: MOUZA.center_lat ? (MOUZA.zoom || 16) : 7,
        maxZoom: 21,
        zoomControl: false,          // apne bare buttons neeche
        zoomSnap: 0.5, zoomDelta: 1, // aadha-aadha zoom, smooth
        wheelPxPerZoomLevel: 90,     // mouse wheel se aaram se zoom
        preferCanvas: true,          // hazaron killay SVG ke bajaye ek canvas par: zoom/pan tez
        renderer: L.canvas({ padding: 0.5 }),
        layers: [L.tileLayer('https://{s}.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
            maxZoom:21, maxNativeZoom:20, subdomains:['mt0','mt1','mt2','mt3'], attribution:'Google',
            updateWhenZooming:false, keepBuffer:4, // zoom ke dauraan tiles baar baar load na hon
        })],
    });

    // ---- Accurate metres ↔ degrees (WGS84), latitude ke hisaab se ----
    // Pehle dono taraf 111320 m/° tha; 29° par asal ~110,850 m/° (lat) hai — 0.4% farq = 5 km par ~20 m.
    function mPerDeg(latDeg){
        const p = latDeg*Math.PI/180;
        return {
            lat: 111132.954 - 559.822*Math.cos(2*p) + 1.175*Math.cos(4*p),
            lon: 111412.84*Math.cos(p) - 93.5*Math.cos(3*p) + 0.118*Math.cos(5*p),
        };
    }

    // ---- Killa / murabba numbers: ek canvas par, sirf screen par nazar aane wale ----
    // (Pehle har killa ka alag HTML tooltip tha — 2000+ elements, har zoom par hang.)
    const LabelLayer = L.Layer.extend({
        initialize(){ this.groups = {}; this._raf = 0; },
        setGroup(key, items){ if (items) this.groups[key] = items; else delete this.groups[key]; this.refresh(); },
        refresh(){ if (!this._map || this._raf) return; this._raf = requestAnimationFrame(() => { this._raf = 0; this.redraw(); }); },
        onAdd(m){
            this._c = L.DomUtil.create('canvas', '', m.getPane('murLabels'));
            Object.assign(this._c.style, { position:'absolute', pointerEvents:'none' });
            m.on('moveend zoomend viewreset resize', this.redraw, this);
            m.on('zoomstart', this._hide, this);
            this.redraw();
        },
        onRemove(m){ m.off('moveend zoomend viewreset resize', this.redraw, this); m.off('zoomstart', this._hide, this); this._c.remove(); },
        _hide(){ this._c.style.display = 'none'; },
        redraw(){
            const m = this._map; if (!m) return;
            const size = m.getSize(), pad = 0.3, dpr = window.devicePixelRatio || 1;
            const w = Math.round(size.x*(1+2*pad)), h = Math.round(size.y*(1+2*pad));
            const tl = m.containerPointToLayerPoint([-size.x*pad, -size.y*pad]);
            const c = this._c;
            L.DomUtil.setPosition(c, tl);
            c.width = w*dpr; c.height = h*dpr; c.style.width = w+'px'; c.style.height = h+'px'; c.style.display = '';
            const ctx = c.getContext('2d'); ctx.setTransform(dpr,0,0,dpr,0,0); ctx.clearRect(0,0,w,h);
            const z = m.getZoom();
            if (z < 14) return;                       // door se sirf lines; numbers nahi (saaf + tez)
            const showK = z >= 16;
            ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.lineJoin = 'round'; ctx.strokeStyle = '#000';
            const kFont = '800 ' + (z >= 18 ? 14 : 12) + 'px Arial,sans-serif', mFont = '800 ' + (z >= 17 ? 15 : 13) + 'px Arial,sans-serif';
            for (const key in this.groups){
                for (const it of this.groups[key]){
                    if (it.k && !showK) continue;
                    const p = m.latLngToLayerPoint(it.ll), x = p.x - tl.x, y = p.y - tl.y;
                    if (x < -40 || y < -20 || x > w+40 || y > h+20) continue;   // screen se bahar: chhor do
                    ctx.font = it.k ? kFont : mFont; ctx.lineWidth = 3;
                    ctx.strokeText(it.t, x, y);
                    ctx.fillStyle = it.k ? '#fde68a' : '#fca5a5'; ctx.fillText(it.t, x, y);
                }
            }
        },
    });
    L.control.scale({ imperial:true, metric:true }).addTo(map);

    // ---- Bare zoom buttons: + / − / poora mouza / selected block ----
    const ZoomCtl = L.Control.extend({
        options: { position:'topright' },
        onAdd(){
            const box = L.DomUtil.create('div', 'mb-zoom');
            box.innerHTML =
                '<button type="button" data-z="in" title="Zoom in (+)"><i class="fa-solid fa-plus"></i></button>' +
                '<button type="button" data-z="out" title="Zoom out (−)"><i class="fa-solid fa-minus"></i></button>' +
                '<button type="button" data-z="all" title="Poora mouza dikhao"><i class="fa-solid fa-expand"></i></button>' +
                '<button type="button" data-z="sel" title="Chuna hua block / khasra"><i class="fa-solid fa-crosshairs"></i></button>' +
                '<div class="mb-zl" id="mbZl"></div>';
            L.DomEvent.disableClickPropagation(box); L.DomEvent.disableScrollPropagation(box);
            box.addEventListener('click', e => {
                const z = e.target.closest('button')?.dataset.z; if (!z) return;
                if (z === 'in') map.zoomIn(1);
                else if (z === 'out') map.zoomOut(1);
                else if (z === 'all') fitAllBlocks();
                else if (z === 'sel') zoomToSelection();
            });
            return box;
        },
    });
    map.addControl(new ZoomCtl());
    const zl = () => { const el = document.getElementById('mbZl'); if (el) el.textContent = 'Z ' + (Math.round(map.getZoom()*2)/2); };
    map.on('zoomend', zl); zl();
    map.createPane('murLabels'); map.getPane('murLabels').style.zIndex = 680; // numbers lines ke upar
    const labels = new LabelLayer().addTo(map);

    // mutable state
    const state = BLOCKS.map(b => ({ ...b, bearing: b.bearing ?? MOUZA.bearing ?? 0, killa_m: b.killa_m ?? MOUZA.killa_m ?? 63.6, anchor_murabba: b.anchor_murabba || 1, anchor_killa: b.anchor_killa || 1 }));
    const layers = {}; let selNo = null, placeMode = false, anchorMarker = null;

    function blockByNo(no){ return state.find(b => String(b.block_no) === String(no)); }

    // First murabba/killa that actually has data, so the pin sits on a real killa
    // and the block draws AROUND the click (not ~1km away at murabba 1).
    function firstDataCell(b){
        const mm = MURABBAS[b.block_no] || {};
        const murNos = Object.keys(mm).filter(k => mm[k] && mm[k].length).map(Number).sort((a,b)=>a-b);
        if (!murNos.length) return { murabba:1, killa:1 };
        const m = murNos[0];
        const ks = (mm[m] || mm[String(m)] || []).slice().sort((a,b)=>a-b);
        return { murabba:m, killa: ks[0] || 1 };
    }

    // Block ka local grid (metres; x = east, y = north, block ka SW kona = 0,0) → [lon, lat]
    function blockFrame(b){
        if (b.anchor_lat == null || b.anchor_lon == null) return null;
        const s = +b.killa_m || 63.6, A = { murabba: b.anchor_murabba || 1, killa: b.anchor_killa || 1, lat: +b.anchor_lat, lon: +b.anchor_lon };
        const aM = murabbaCell(A.murabba), aK = killaCell(A.killa);
        const acx = (aM.col*5 + aK.col + 0.5)*s, acy = ((19-(aM.top*5+aK.top))+0.5)*s; // y increases north; row 0 = top
        const th = (b.bearing||0)*Math.PI/180, cos=Math.cos(th), sin=Math.sin(th), k = mPerDeg(A.lat);
        const pt = (lx,ly) => { const e=lx-acx, n=ly-acy, eT=e*cos+n*sin, nT=-e*sin+n*cos; return [A.lon + eT/k.lon, A.lat + nT/k.lat]; };
        return { s, pt, A };
    }
    // Grid se seedha kone nikalo — Excel mein ho ya na ho, murabba/killa ki asal jagah
    function cellCorners(f, x, y, w, h){ return [f.pt(x,y), f.pt(x+w,y), f.pt(x+w,y+h), f.pt(x,y+h)]; }
    function blockCorners(f){ return cellCorners(f, 0, 0, 20*f.s, 20*f.s); }
    function murabbaCorners(f, mNo){ const mc = murabbaCell(mNo); return cellCorners(f, mc.col*5*f.s, (3-mc.top)*5*f.s, 5*f.s, 5*f.s); }
    function killaCorners(f, mNo, kNo){ const mc = murabbaCell(mNo), kc = killaCell(kNo); return cellCorners(f, (mc.col*5+kc.col)*f.s, (19-(mc.top*5+kc.top))*f.s, f.s, f.s); }
    const toBounds = corners => L.latLngBounds(corners.map(c => [c[1], c[0]]));

    function buildBlock(b){
        const f = blockFrame(b); if (!f) return null;
        const s = f.s, pt = f.pt, A = f.A;
        const rect = (x,y,w,h,props) => ({ type:'Feature', properties:props, geometry:{ type:'Polygon', coordinates:[[pt(x,y),pt(x+w,y),pt(x+w,y+h),pt(x,y+h),pt(x,y)]] } });
        const killas=[], outlines=[], murs=[];
        const owned = MURABBAS[b.block_no] || {};
        for (let mNo=1; mNo<=16; mNo++){
            const mc = murabbaCell(mNo);
            const list = owned[mNo] || owned[String(mNo)] || [];
            if (!list.length) continue; // only Excel data — skip murabbas with no listed killas (no extra squares)
            const mx0 = mc.col*5, my0 = (3-mc.top)*5; // SW corner (west col, north row-from-bottom)
            outlines.push(rect(mx0*s, my0*s, 5*s, 5*s, { murabba:mNo }));
            murs.push({ no:mNo, center: pt((mx0+2.5)*s, (my0+4.6)*s) }); // near the murabba's top edge, away from killa numbers
            for (let kNo=1; kNo<=25; kNo++){
                if (list.indexOf(kNo) === -1) continue; // only the killas written in the Excel
                const kc = killaCell(kNo), gx=mx0+kc.col, gy=19-(mc.top*5+kc.top);
                killas.push(rect(gx*s, gy*s, s, s, { murabba:mNo, killa:kNo, owned:true, c: pt((gx+0.5)*s, (gy+0.5)*s) }));
            }
        }
        return { killas:{type:'FeatureCollection',features:killas}, outlines:{type:'FeatureCollection',features:outlines}, murs, anchorLatLng:[A.lat, A.lon] };
    }

    function renderBlock(no){
        const b = blockByNo(no);
        if (layers[no]) { map.removeLayer(layers[no]); delete layers[no]; }
        const built = buildBlock(b);
        if (!built){ labels.setGroup(no, null); return null; }
        const grp = L.layerGroup().addTo(map);
        // Killas first; then murabba outlines ON TOP so the red murabba lines stay visible over the green killas.
        L.geoJSON(built.killas, { interactive:false, style:{ color:'#16a34a', weight:1, fillColor:'#22c55e', fillOpacity:0.3 } }).addTo(grp);
        L.geoJSON(built.outlines, { interactive:false, style:{ color:'#ef4444', weight:2.5, fill:false } }).addTo(grp);
        layers[no] = grp;
        // Numbers canvas par (killa beech mein, murabba upar ke kinare ke paas)
        const items = built.killas.features.map(f => ({ k:true, t:String(f.properties.killa), ll:[f.properties.c[1], f.properties.c[0]] }));
        built.murs.forEach(m => items.push({ k:false, t:no+'/'+m.no, ll:[m.center[1], m.center[0]] }));
        labels.setGroup(no, items);
        return built;
    }

    function renderAll(){ state.forEach(b => renderBlock(b.block_no)); }
    // Drag ke dauraan: ek frame mein ek hi dafa redraw (system hang na ho)
    let renderRaf = 0, renderWhich = null;
    function renderSoon(no){
        renderWhich = (renderWhich === null || renderWhich === no) ? no : '*';
        if (renderRaf) return;
        renderRaf = requestAnimationFrame(() => { const w = renderWhich; renderRaf = 0; renderWhich = null; if (w === '*') renderAll(); else renderBlock(w); });
    }

    function fitPlaced(){
        const pts = [];
        state.forEach(b => { if (b.anchor_lat!=null) pts.push([+b.anchor_lat, +b.anchor_lon]); });
        if (pts.length) map.fitBounds(L.latLngBounds(pts).pad(0.5));
    }

    // selection + controls
    const controls = document.getElementById('mbControls');
    function selectBlock(no, keepView){
        selNo = String(no);
        document.querySelectorAll('.blk-row').forEach(r => r.classList.toggle('active', r.dataset.block === selNo));
        controls.style.display = 'block';
        document.getElementById('mbSelNo').textContent = no;
        const b = blockByNo(no);
        document.getElementById('mbBearing').value = b.bearing||0;
        document.getElementById('mbBearingN').value = b.bearing||0;
        document.getElementById('mbKilla').value = b.killa_m||63.6;
        if (anchorMarker){ map.removeLayer(anchorMarker); anchorMarker=null; }
        // (Pehle yahan poora mouza dobara banta tha — har click/search par hang. Ab zaroorat nahi.)
        const b2 = blockByNo(no);
        if (b2.anchor_lat != null){
            addAnchorMarker(b2);
            if (!keepView) map.setView([+b2.anchor_lat, +b2.anchor_lon], Math.max(map.getZoom(), 16));
        }
    }

    function addAnchorMarker(b){
        if (anchorMarker){ map.removeLayer(anchorMarker); }
        anchorMarker = L.marker([+b.anchor_lat, +b.anchor_lon], { draggable:true, zIndexOffset:1500 }).addTo(map);
        // Live: only the dragged block moves. On release: the whole mouza re-arranges from this block.
        anchorMarker.on('drag', e => { const ll=e.target.getLatLng(); b.anchor_lat=ll.lat; b.anchor_lon=ll.lng; renderSoon(b.block_no); });
        anchorMarker.on('dragend', e => { const ll=e.target.getLatLng(); b.anchor_lat=ll.lat; b.anchor_lon=ll.lng; autoArrange(b.block_no, false); toast('Position set — poora mouza is block se arrange ho gaya. Save all se mehfooz karein.'); });
    }

    document.querySelectorAll('.blk-row').forEach(r => r.addEventListener('click', () => selectBlock(r.dataset.block)));

    // place mode
    const placeBtn = document.getElementById('mbPlace');
    placeBtn.addEventListener('click', () => { placeMode = !placeMode; placeBtn.classList.toggle('mb-btn-green', placeMode); document.getElementById('mbPlaceLbl').textContent = placeMode ? 'Click map…' : 'Place'; map.getContainer().style.cursor = placeMode ? 'crosshair' : ''; });
    map.on('click', e => {
        if (!placeMode || selNo == null) return;
        const b = blockByNo(selNo);
        b.anchor_lat = e.latlng.lat; b.anchor_lon = e.latlng.lng;
        if (!b.anchor_murabba || !b.anchor_killa){ const c = firstDataCell(b); b.anchor_murabba = c.murabba; b.anchor_killa = c.killa; }
        const built = renderBlock(selNo); addAnchorMarker(b);
        if (built && built.outlines.features.length){ try { map.fitBounds(L.geoJSON(built.outlines).getBounds().pad(0.15)); } catch(err){} }
        placeMode = false; placeBtn.classList.remove('mb-btn-green'); document.getElementById('mbPlaceLbl').textContent='Place'; map.getContainer().style.cursor='';
    });

    // bearing + killa controls
    const bR = document.getElementById('mbBearing'), bN = document.getElementById('mbBearingN'), kN = document.getElementById('mbKilla');
    function applyBearing(v){ const b=blockByNo(selNo); if(!b) return; b.bearing=parseFloat(v)||0; bR.value=b.bearing; bN.value=b.bearing; renderSoon(selNo); }
    bR.addEventListener('input', e => applyBearing(e.target.value));
    bN.addEventListener('input', e => applyBearing(e.target.value));
    kN.addEventListener('input', e => { const b=blockByNo(selNo); if(!b) return; b.killa_m=parseFloat(e.target.value)||63.6; renderSoon(selNo); });

    // save / clear
    document.getElementById('mbSave').addEventListener('click', () => {
        const b = blockByNo(selNo);
        if (!b || b.anchor_lat == null){ toast('Place the block on the map first.'); return; }
        $wire.saveBlock(b.block_no, b.anchor_lat, b.anchor_lon, b.bearing, b.killa_m, b.anchor_murabba, b.anchor_killa);
        b.placed = true;
        const row = document.querySelector('.blk-row[data-block="'+b.block_no+'"] .dot'); if (row) row.classList.add('placed');
    });
    document.getElementById('mbClear').addEventListener('click', () => {
        const b = blockByNo(selNo); if (!b) return;
        $wire.clearBlock(b.block_no);
        b.placed=false; b.anchor_lat=null; b.anchor_lon=null;
        if (layers[b.block_no]){ map.removeLayer(layers[b.block_no]); delete layers[b.block_no]; }
        if (anchorMarker){ map.removeLayer(anchorMarker); anchorMarker=null; }
        const dot = document.querySelector('.blk-row[data-block="'+b.block_no+'"] .dot'); if (dot) dot.classList.remove('placed');
    });

    // shajra overlay
    let shajra = null; const opIn = document.getElementById('mbShajraOp');
    document.getElementById('mbShajra').addEventListener('click', () => {
        if (!SHAJRA){ toast('No shajra image for this mouza yet.'); return; }
        if (shajra){ map.removeLayer(shajra); shajra=null; opIn.style.display='none'; return; }
        if (!L.imageOverlay || !L.imageOverlay.rotated){ toast('Rotated overlay not loaded.'); return; }
        const c = map.getCenter(), d = 0.03;
        shajra = L.imageOverlay.rotated(SHAJRA, L.latLng(c.lat+d, c.lng-d), L.latLng(c.lat+d, c.lng+d), L.latLng(c.lat-d, c.lng-d), { opacity: parseFloat(opIn.value)||0.55 }).addTo(map);
        opIn.style.display='inline-block';
        toast('Shajra added — drag is not enabled; use it as a visual guide while placing blocks.');
    });
    opIn.addEventListener('input', e => { if (shajra) shajra.setOpacity(parseFloat(e.target.value)); });

    // toast + server feedback
    const toastEl = document.getElementById('mbToast');
    let toastT = null;
    function toast(msg){ toastEl.textContent = msg; toastEl.style.display='block'; clearTimeout(toastT); toastT=setTimeout(()=>toastEl.style.display='none', 2500); }
    $wire.on('builder-saved', (e) => { toast(e.message || 'Saved'); const st=document.getElementById('mbStatus'); });

    // ---- Auto-arrange whole mouza from one placed anchor block ----
    // Block grid rule (from the murabbabandi note): East = block+20, South = block+1.
    // So each block sits at col=floor((no-ref)/20) east, row=(no-ref)%20 south of the reference.
    // Arrange the whole mouza around a reference block (default: selected, else first placed).
    // Grid is measured from the mouza's smallest block number so any block can be the reference.
    function autoArrange(refNo, fit){
        const ref = (refNo != null && blockByNo(refNo) && blockByNo(refNo).anchor_lat != null)
            ? blockByNo(refNo) : state.find(b => b.anchor_lat != null);
        if (!ref){ toast('Pehle ek block place karein (reference), phir Auto-arrange.'); return; }
        const killaM = ref.killa_m || MOUZA.killa_m || 63.616;
        const bearing = ref.bearing || 0;
        const blockDim = 20 * killaM;                 // 4 murabbas * 5 killas
        const th = bearing*Math.PI/180, cos=Math.cos(th), sin=Math.sin(th);
        const k = mPerDeg(+ref.anchor_lat);
        const minNo = Math.min(...state.map(b => parseInt(b.block_no,10)));
        const colOf = no => Math.floor((parseInt(no,10) - minNo)/20);
        const rowOf = no => (parseInt(no,10) - minNo) % 20;
        const acol = colOf(ref.block_no), arow = rowOf(ref.block_no);
        state.forEach(b => {
            if (b.block_no === ref.block_no) return;
            const dcol = colOf(b.block_no) - acol, drow = rowOf(b.block_no) - arow;
            const east = dcol*blockDim, north = -drow*blockDim;   // south is -north
            const eT = east*cos + north*sin, nT = -east*sin + north*cos;
            b.anchor_lat = (+ref.anchor_lat) + nT/k.lat;
            b.anchor_lon = (+ref.anchor_lon) + eT/k.lon;
            b.anchor_murabba = ref.anchor_murabba; b.anchor_killa = ref.anchor_killa;
            b.bearing = bearing; b.killa_m = killaM;
        });
        renderAll();
        if (selNo && blockByNo(selNo) && blockByNo(selNo).anchor_lat != null) addAnchorMarker(blockByNo(selNo));
        document.querySelectorAll('.blk-row .dot').forEach(d=>d.classList.add('placed'));
        if (fit){
            const pts=[]; state.forEach(b=>{ if(b.anchor_lat!=null) pts.push([+b.anchor_lat,+b.anchor_lon]); });
            if (pts.length){ try{ map.fitBounds(L.latLngBounds(pts).pad(0.4)); }catch(e){} }
            toast('Auto-arranged — shajra se milao, phir "Save all".');
        }
    }
    function saveAll(){
        const arr = state.filter(b=>b.anchor_lat!=null).map(b=>({ block_no:b.block_no, lat:b.anchor_lat, lon:b.anchor_lon, bearing:b.bearing||0, killaM:b.killa_m||63.616, murabba:b.anchor_murabba||1, killa:b.anchor_killa||1 }));
        if (!arr.length){ toast('Kuch place nahi hua.'); return; }
        $wire.saveArranged(arr);
    }
    document.getElementById('mbAuto').addEventListener('click', () => autoArrange(selNo, true));

    // ---- Fit the whole grid to control points (least-squares similarity transform) ----
    // Each control point = a known killa (block/murabba/killa) with its real GPS coord.
    // 2 points fix bearing + killa size + position exactly; 3+ give a best-fit.
    function fitGrid(){
        const cps = [...document.querySelectorAll('[data-cp]')].map(el => ({
            block: el.dataset.block, mur: +el.dataset.mur, killa: +el.dataset.killa, lat: +el.dataset.lat, lon: +el.dataset.lon
        }));
        if (cps.length < 2){ toast('Kam az kam 2 control points chahiye (door door behtar).'); return; }
        const minNo = Math.min(...state.map(b => parseInt(b.block_no,10)));
        function localXY(block, mur, killa){
            const col = Math.floor((parseInt(block,10)-minNo)/20), row = (parseInt(block,10)-minNo)%20;
            const mc = murabbaCell(mur), kc = killaCell(killa);
            return { x: col*20 + mc.col*5 + kc.col + 0.5, y: -(row*20 + mc.top*5 + kc.top + 0.5) };
        }
        const lat0 = cps[0].lat, lon0 = cps[0].lon, k0 = mPerDeg(lat0);
        const pts = cps.map(cp => { const l = localXY(cp.block, cp.mur, cp.killa); return { x:l.x, y:l.y, E:(cp.lon-lon0)*k0.lon, N:(cp.lat-lat0)*k0.lat }; });
        const n = pts.length;
        let xm=0,ym=0,Em=0,Nm=0; pts.forEach(p=>{xm+=p.x;ym+=p.y;Em+=p.E;Nm+=p.N;}); xm/=n;ym/=n;Em/=n;Nm/=n;
        let na=0,nb=0,den=0;
        pts.forEach(p=>{ const xd=p.x-xm, yd=p.y-ym, Ed=p.E-Em, Nd=p.N-Nm; na += xd*Ed + yd*Nd; nb += xd*Nd - yd*Ed; den += xd*xd + yd*yd; });
        if (den < 1e-9){ toast('Points bohot paas hain — door door killas lein.'); return; }
        const a = na/den, b = nb/den;
        const tx = Em - (a*xm - b*ym), ty = Nm - (b*xm + a*ym);
        const killaSize = Math.sqrt(a*a + b*b);
        const bearing = -Math.atan2(b, a) * 180/Math.PI;
        const toLL = (x,y) => { const E=a*x-b*y+tx, N=b*x+a*y+ty; return { lat: lat0 + N/k0.lat, lon: lon0 + E/k0.lon }; };
        state.forEach(bl => {
            const col = Math.floor((parseInt(bl.block_no,10)-minNo)/20), row = (parseInt(bl.block_no,10)-minNo)%20;
            const mc = murabbaCell(1), kc = killaCell(1);
            const ll = toLL(col*20 + mc.col*5 + kc.col + 0.5, -(row*20 + mc.top*5 + kc.top + 0.5));
            bl.anchor_murabba = 1; bl.anchor_killa = 1; bl.anchor_lat = ll.lat; bl.anchor_lon = ll.lon;
            bl.bearing = bearing; bl.killa_m = killaSize;
        });
        renderAll();
        if (selNo && blockByNo(selNo) && blockByNo(selNo).anchor_lat != null) addAnchorMarker(blockByNo(selNo));
        document.querySelectorAll('.blk-row .dot').forEach(d => d.classList.add('placed'));
        const bpts=[]; state.forEach(bl => { if (bl.anchor_lat != null) bpts.push([+bl.anchor_lat, +bl.anchor_lon]); });
        if (bpts.length){ try { map.fitBounds(L.latLngBounds(bpts).pad(0.2)); } catch(e){} }
        toast('Fit: ' + n + ' points &middot; killa ' + killaSize.toFixed(2) + 'm &middot; bearing ' + bearing.toFixed(2) + '°. Save all se mehfooz karein.');
    }
    window._fitGrid = fitGrid;
    document.getElementById('mbSaveAll').addEventListener('click', saveAll);

    // ---- Zoom helpers ----
    // fitBounds (flyTo nahi): chhota zoom animate hota hai, bara zoom seedha jump — lamba "udna" aur atakna nahi.
    function zoomTo(bounds, maxZoom){
        map.fitBounds(bounds, { padding:[36,36], maxZoom: maxZoom || 20, animate:true });
    }
    function fitAllBlocks(){
        let bounds = null;
        state.forEach(b => {
            const f = blockFrame(b); if (!f) return;
            const bb = toBounds(blockCorners(f));
            bounds = bounds ? bounds.extend(bb) : bb;
        });
        if (bounds) zoomTo(bounds, 17); else toast('Abhi koi block place nahi hua.');
    }
    let lastFocus = null, lastFocusZ = 20; // aakhri dhoonde gaye block/murabba/killa
    function zoomToSelection(){
        if (lastFocus){ zoomTo(lastFocus, lastFocusZ); return; }
        const f = selNo && blockByNo(selNo) && blockFrame(blockByNo(selNo));
        if (f){ zoomTo(toBounds(blockCorners(f)), 17); return; }
        toast('Pehle koi block / murabba chunein.');
    }

    // ---- Search: Block → Murabba → Khasra (killa) ----
    // Bina highlight ke, seedha usi jagah zoom. Jagah grid se nikalti hai (Excel mein ho ya na ho),
    // is liye 233/1 hamesha murabba 1 ki asal jagah par jata hai — block par nahi.
    const findStatus = document.getElementById('mbFindStatus');
    function setStatus(msg, bad){ if (findStatus){ findStatus.textContent = msg; findStatus.style.color = bad ? '#fda4af' : '#86efac'; } }

    function goTo(blockNo, murNo, killaNo){
        blockNo = String(blockNo).trim();
        const b = blockByNo(blockNo);
        if (!b){ setStatus('Block ' + blockNo + ' is mouza mein nahi.', true); return false; }
        const f = blockFrame(b);
        if (!f){ setStatus('Block ' + blockNo + ' abhi place nahi hua — pehle Auto-arrange karein.', true); return false; }
        if (murNo && (murNo < 1 || murNo > 16)){ setStatus('Murabba 1 se 16 tak hota hai.', true); return false; }
        if (killaNo && (killaNo < 1 || killaNo > 25)){ setStatus('Killa 1 se 25 tak hota hai.', true); return false; }
        let corners, z, label;
        if (murNo && killaNo){ corners = killaCorners(f, murNo, killaNo); z = 20;  label = blockNo + '/' + murNo + '//' + killaNo; }
        else if (murNo){       corners = murabbaCorners(f, murNo);         z = 18.5; label = blockNo + '/' + murNo; }
        else {                 corners = blockCorners(f);                  z = 17;  label = 'Block ' + blockNo; }
        if (String(selNo) !== blockNo) selectBlock(blockNo, true);   // sidebar controls isi block ke
        lastFocus = toBounds(corners); lastFocusZ = z;
        zoomTo(lastFocus, z);
        const inExcel = !murNo ? true : (killaNo ? killasOf(blockNo, murNo).includes(killaNo) : murabbasOf(blockNo).includes(murNo));
        setStatus(label + (inExcel ? '' : '  (Excel mein data nahi — sirf jagah)'), false);
        return true;
    }

    const fB = document.getElementById('mbFindBlock'), fM = document.getElementById('mbFindMur'), fK = document.getElementById('mbFindKilla');
    function murabbasOf(blockNo){
        const mm = MURABBAS[blockNo] || {};
        return Object.keys(mm).filter(k => (mm[k] || []).length).map(Number);
    }
    function killasOf(blockNo, murNo){
        const mm = MURABBAS[blockNo] || {};
        return (mm[murNo] || mm[String(murNo)] || []).map(Number);
    }
    // Saare 16 murabbay / 25 killay dikhao; jin ka Excel data hai un par ✓
    function fillMur(bn){
        if (!bn){ fM.innerHTML = '<option value="">— Pehle block —</option>'; fM.disabled = true; return; }
        let h = '<option value="">— Saara block —</option>';
        for (let m = 1; m <= 16; m++){ const n = killasOf(bn, m).length; h += '<option value="' + m + '">' + bn + '/' + m + (n ? '  ✓ ' + n + ' killay' : '') + '</option>'; }
        fM.innerHTML = h; fM.disabled = false;
    }
    function fillKilla(bn, mn){
        if (!bn || !mn){ fK.innerHTML = '<option value="">— Pehle murabba —</option>'; fK.disabled = true; return; }
        const have = killasOf(bn, mn);
        let h = '<option value="">— Saara murabba —</option>';
        for (let k = 1; k <= 25; k++) h += '<option value="' + k + '">' + mn + '//' + k + (have.includes(k) ? '  ✓' : '') + '</option>';
        fK.innerHTML = h; fK.disabled = false;
    }
    fB.addEventListener('change', () => { fillMur(fB.value); fillKilla(null); if (fB.value) goTo(fB.value); });
    fM.addEventListener('change', () => { const mn = parseInt(fM.value, 10) || null; fillKilla(fB.value, mn); if (fB.value) goTo(fB.value, mn); });
    fK.addEventListener('change', () => { if (fB.value) goTo(fB.value, parseInt(fM.value, 10) || null, parseInt(fK.value, 10) || null); });
    document.getElementById('mbFindGo').addEventListener('click', () => {
        if (!fB.value){ setStatus('Pehle block chunein.', true); return; }
        goTo(fB.value, parseInt(fM.value, 10) || null, parseInt(fK.value, 10) || null);
    });
    document.getElementById('mbFindClear').addEventListener('click', () => {
        fB.value = ''; fillMur(null); fillKilla(null);
        document.getElementById('mbSearch').value = ''; lastFocus = null; setStatus('');
    });

    // Likh kar: 233 · 233/1 · 233/1/5 · 233/1//5 · "233 1 5"
    function doSearch(q){
        const parts = (q||'').trim().split(/[\/\s,\-]+/).filter(Boolean);
        if (!parts.length) return;
        const bn = parts[0], mn = parseInt(parts[1], 10) || null, kn = mn ? (parseInt(parts[2], 10) || null) : null;
        if (!goTo(bn, mn, kn)) return;
        fB.value = bn; fillMur(bn); fM.value = mn ? String(mn) : '';
        fillKilla(bn, mn); fK.value = kn ? String(kn) : '';   // dropdowns bhi wahi dikhayein (map dobara nahi hilta)
    }
    const sIn = document.getElementById('mbSearch');
    sIn.addEventListener('keydown', e => { if (e.key === 'Enter'){ e.preventDefault(); doSearch(sIn.value); } });

    // ---- Move the whole map: click where you want the handle, then drag it; all blocks shift together ----
    let moveHandle = null, moveMode = false, movePrev = null, moveRaf = false;
    function placeMoveHandle(latlng){
        if (moveHandle) map.removeLayer(moveHandle);
        moveHandle = L.marker(latlng, { draggable:true, zIndexOffset:2000, icon:L.divIcon({ className:'', html:'<div style="background:#f59e0b;color:#0f172a;border-radius:50%;width:38px;height:38px;display:flex;align-items:center;justify-content:center;box-shadow:0 0 0 4px rgba(245,158,11,.35)"><i class="fa-solid fa-up-down-left-right"></i></div>', iconSize:[38,38], iconAnchor:[19,19] }) }).addTo(map);
        movePrev = moveHandle.getLatLng();
        moveHandle.on('drag', e => {
            const cur = e.target.getLatLng();
            const dLat = cur.lat - movePrev.lat, dLng = cur.lng - movePrev.lng; movePrev = cur;
            state.forEach(b => { if (b.anchor_lat != null){ b.anchor_lat = (+b.anchor_lat) + dLat; b.anchor_lon = (+b.anchor_lon) + dLng; } });
            // Throttle to one redraw per frame so dragging stays smooth on slow machines.
            if (!moveRaf){ moveRaf = true; requestAnimationFrame(() => { moveRaf = false; renderAll(); }); }
        });
        moveHandle.on('dragend', () => renderAll());
    }
    document.getElementById('mbMove').addEventListener('click', () => {
        const btn = document.getElementById('mbMove');
        if (moveHandle || moveMode){
            if (moveHandle){ map.removeLayer(moveHandle); moveHandle = null; }
            moveMode = false; btn.classList.remove('mb-btn-amber'); map.getContainer().style.cursor = '';
            return;
        }
        if (!state.some(b => b.anchor_lat != null)){ toast('Pehle Auto-arrange ya ek block place karein.'); return; }
        moveMode = true; btn.classList.add('mb-btn-amber'); map.getContainer().style.cursor = 'crosshair';
        toast('Map par click karein jahan handle chahiye, phir use drag kar ke poora mouza move karein.');
    });
    map.on('click', e => {
        if (!moveMode) return;
        placeMoveHandle(e.latlng); moveMode = false; map.getContainer().style.cursor = '';
        toast('Orange handle ko drag karein — poora mouza aage/peeche/upar/neeche move hoga.');
    });

    // initial draw
    renderAll();
    if (MOUZA.center_lat) { fitPlaced(); }
    setTimeout(() => map.invalidateSize(), 200);
</script>
@endscript
@endif
