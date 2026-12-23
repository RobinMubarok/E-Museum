<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/helpers.php';

$scenes = db_all('SELECT * FROM scene ORDER BY urutan, id');
$payloadScenes = [];
foreach ($scenes as $scene) {
    $hotspots = db_all(
        'SELECT * FROM hotspot WHERE scene_id = ? ORDER BY id',
        'i',
        [(int)$scene['id']]
    );
    $payloadHotspots = [];
    foreach ($hotspots as $hotspot) {
        $collection = null;
        if ($hotspot['tipe'] === 'koleksi' && (int)($hotspot['koleksi_id'] ?? 0) > 0) {
            $collection = db_baris(
                "SELECT id, judul, foto FROM koleksi WHERE id = ? AND status = 'aktif'",
                'i',
                [(int)$hotspot['koleksi_id']]
            );
        }
        $payloadHotspots[] = [
            'id' => (int)$hotspot['id'],
            'title' => (string)$hotspot['judul'],
            'description' => (string)($hotspot['deskripsi'] ?? ''),
            'type' => (string)$hotspot['tipe'],
            'collectionId' => $collection ? (int)$collection['id'] : 0,
            'collectionTitle' => $collection ? (string)$collection['judul'] : '',
            'collectionImage' => $collection && $collection['foto'] ? berkas_url($collection['foto']) : '',
            'collectionUrl' => $collection ? url('koleksi-detail.php?id=' . (int)$collection['id']) : '',
            'x' => (float)$hotspot['posisi_x'],
            'y' => (float)$hotspot['posisi_y'],
            'sceneTarget' => (int)($hotspot['scene_tujuan_id'] ?? 0),
            'audio' => $hotspot['audio'] ? berkas_url($hotspot['audio']) : '',
        ];
    }
    $payloadScenes[] = [
        'id' => (int)$scene['id'],
        'title' => (string)$scene['judul'],
        'panorama' => $scene['panorama'] ? berkas_url($scene['panorama']) : '',
        'hotspots' => $payloadHotspots,
    ];
}
$payload = json_encode($payloadScenes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$gmapsUrl = pengaturan('gmaps_url');
$gmapsUrlJson = json_encode($gmapsUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>Virtual Tour Museum Wayang</title>
  <style>
    * { box-sizing: border-box; }
    html, body { width: 100%; height: 100%; margin: 0; overflow: hidden; background: #111; }
    body { color: #fff; font-family: Arial, sans-serif; }
    #viewer { position: fixed; inset: 0; overflow: hidden; background: #181818; touch-action: none; }
    canvas { position: absolute; inset: 0; width: 100%; height: 100%; }
    #viewer canvas, #viewer #scene-hotspots {
      transition: opacity .32s ease, transform .32s ease, filter .32s ease;
    }
    #viewer.scene-transition-out canvas,
    #viewer.scene-transition-out #scene-hotspots {
      opacity: 0;
      transform: scale(1.025);
      filter: blur(5px);
    }
    #viewer.scene-transition-in canvas,
    #viewer.scene-transition-in #scene-hotspots {
      animation: scene-view-enter .52s cubic-bezier(.2,.75,.2,1) both;
    }
    @keyframes scene-view-enter {
      from { opacity: 0; transform: scale(.965); filter: blur(7px); }
      to { opacity: 1; transform: scale(1); filter: blur(0); }
    }
    #vr-view { display: none; }
    #viewer.vr-mode canvas { display: block; width: 50%; }
    #viewer.vr-mode #vr-view { left: 50%; }
    #viewer.vr-mode #scene-hotspots { display: none; }
    #controls { position: fixed; left: 50%; bottom: 18px; transform: translateX(-50%); z-index: 20; display: flex; gap: 10px; }
    #controls button, #start-menu-list button, .direction {
      border: 0;
      background:
        linear-gradient(180deg, rgba(255,255,255,.58) 0%, rgba(255,255,255,.16) 48%, rgba(73,142,180,.18) 52%, rgba(255,255,255,.25) 100%);
      background-color: rgba(87,145,178,.28);
      color: #fff;
      text-shadow: 0 1px 2px rgba(0,0,0,.78);
      box-shadow:
        inset 0 1px 1px rgba(255,255,255,.92),
        inset 0 -8px 14px rgba(35,92,132,.18),
        0 2px 12px rgba(0,0,0,.28);
      backdrop-filter: blur(14px) saturate(145%);
      -webkit-backdrop-filter: blur(14px) saturate(145%);
    }
    #controls button {
      width: 58px;
      height: 58px;
      min-height: 58px;
      padding: 0;
      border-radius: 50%;
      cursor: pointer;
      font-size: 0;
    }
    #controls button::before {
      display: inline-grid;
      place-items: center;
      width: 100%;
      height: 100%;
      font-size: 20px;
      line-height: 1;
      font-family: Arial, sans-serif;
    }
    #controls #location::before { content: "⌖"; }
    #controls #audio::before { content: "♪"; }
    #controls #gyro::before { content: "◉"; }
    #controls #vr::before { content: "VR"; font-size: 13px; font-weight: 700; }
    #controls #fullscreen::before { content: "⛶"; }
    #controls #hotspots-toggle::before { content: "◎"; }
    #start-menu-list button {
      min-height: 36px; padding: 0 13px; border-radius: 22px; cursor: pointer;
    }
    #controls button:hover, #start-menu-list button:hover, .direction:hover {
      background:
        linear-gradient(180deg, rgba(255,255,255,.72) 0%, rgba(255,255,255,.22) 48%, rgba(73,174,224,.28) 52%, rgba(255,255,255,.34) 100%);
    }
    #controls button.is-active,
    #controls button[aria-pressed="true"] {
      background:
        linear-gradient(180deg, rgba(255,255,255,.78) 0%, rgba(255,255,255,.28) 48%, rgba(71,183,235,.42) 52%, rgba(255,255,255,.42) 100%);
      box-shadow:
        inset 0 2px 7px rgba(255,255,255,.62),
        inset 0 -10px 18px rgba(30,111,160,.34),
        0 0 0 2px rgba(173,226,255,.58),
        0 3px 16px rgba(0,0,0,.38);
    }
    #controls button:focus-visible {
      outline: 2px solid rgba(214,241,255,.88);
      outline-offset: 3px;
    }
    #controls button:active, #start-menu-list button:active, .direction:active {
      box-shadow: inset 0 2px 8px rgba(0,0,0,.42), 0 1px 4px rgba(0,0,0,.22);
    }
    #start-menu { position: fixed; left: 18px; bottom: 18px; z-index: 40; }
    #start-button {
      width: 58px; height: 58px; padding: 6px; border: 0; border-radius: 50%; cursor: pointer;
      background: linear-gradient(180deg, rgba(255,255,255,.58), rgba(255,255,255,.14) 48%, rgba(73,142,180,.22) 52%, rgba(255,255,255,.28));
      box-shadow: inset 0 1px 1px rgba(255,255,255,.92), 0 3px 16px rgba(0,0,0,.38);
      backdrop-filter: blur(14px) saturate(145%); -webkit-backdrop-filter: blur(14px) saturate(145%);
    }
    #start-button img { display:block; width:100%; height:100%; object-fit:contain; border-radius:50%; }
    #start-menu-panel {
      position: absolute; left: 0; bottom: 70px; width: min(320px, calc(100vw - 36px)); display: none;
      padding: 10px; border: 0; border-radius: 18px;
      background: linear-gradient(180deg, rgba(255,255,255,.58), rgba(58,91,111,.82));
      box-shadow: inset 0 1px 1px rgba(255,255,255,.92), 0 12px 35px rgba(0,0,0,.48);
      backdrop-filter: blur(18px) saturate(155%); -webkit-backdrop-filter: blur(18px) saturate(155%);
    }
    #start-menu.open #start-menu-panel { display: block; }
    #start-menu-list { display: grid; gap: 8px; }
    #start-menu-list button {
      width: 100%; min-height: 44px; border: 0; border-radius: 12px; color:#fff; text-align:left; cursor:pointer;
      background: rgba(20,20,20,.30); text-shadow: 0 1px 2px rgba(0,0,0,.78);
    }
    #start-menu-list button.active {
      background:
        linear-gradient(180deg, rgba(255,255,255,.68), rgba(255,255,255,.22) 48%, rgba(231,177,64,.42) 52%, rgba(255,255,255,.32));
      box-shadow:
        inset 0 1px 1px rgba(255,255,255,.92),
        inset 0 -8px 14px rgba(181,126,31,.20),
        0 2px 12px rgba(0,0,0,.28);
    }
    #start-menu-back { width:100%; min-height:42px; margin-top:8px; border:0; border-radius:12px; color:#fff; cursor:pointer; background:rgba(20,20,20,.38); }
    #scene-hotspots { position: absolute; inset: 0; z-index: 10; pointer-events: none; }
    #scene-hotspots.is-hidden { display: none; }
    .hotspot {
      position: absolute; transform: translate(-50%, -50%); pointer-events: auto;
      border: 0; border-radius: 50%; width: 38px; height: 38px;
      background: linear-gradient(180deg, rgba(255,255,255,.72), rgba(255,255,255,.18) 48%, rgba(73,142,180,.24) 52%, rgba(255,255,255,.34));
      background-color: rgba(87,145,178,.28); color: #fff; font-weight: bold; cursor: pointer;
      box-shadow: inset 0 1px 1px rgba(255,255,255,.92), inset 0 -8px 14px rgba(35,92,132,.18), 0 3px 14px rgba(0,0,0,.38);
      backdrop-filter: blur(14px) saturate(145%); -webkit-backdrop-filter: blur(14px) saturate(145%);
    }
    .hotspot.is-active {
      box-shadow: inset 0 2px 7px rgba(255,255,255,.62), inset 0 -10px 18px rgba(30,111,160,.34), 0 0 0 2px rgba(173,226,255,.58), 0 3px 16px rgba(0,0,0,.38);
    }
    .direction {
      position: absolute; z-index: 11; display: none; align-items: center; justify-content: center;
      width: 44px; height: 44px; border: 0; border-radius: 50%; padding: 0;
      pointer-events: auto; cursor: pointer; font-size: 20px;
    }
    .direction.is-active {
      box-shadow: inset 0 2px 7px rgba(255,255,255,.62), inset 0 -10px 18px rgba(30,111,160,.34), 0 0 0 2px rgba(173,226,255,.58);
    }
    #status { position: fixed; left: 16px; bottom: 16px; z-index: 20; max-width: min(360px, calc(100% - 32px)); background: rgba(20,20,20,.72); padding: 8px 12px; border-radius: 8px; display: none; }
    #info { position: fixed; left: 50%; bottom: 70px; z-index: 30; width: min(440px, calc(100% - 32px)); transform: translateX(-50%); display: none; background: rgba(20,20,20,.92); border-radius: 12px; padding: 16px; }
    #info button {
      float: right; width: 38px; height: 38px; border: 0; border-radius: 50%;
      background: linear-gradient(180deg, rgba(255,255,255,.72), rgba(255,255,255,.18) 48%, rgba(73,142,180,.24) 52%, rgba(255,255,255,.34));
      color: #fff; font-size: 20px; cursor: pointer;
      box-shadow: inset 0 1px 1px rgba(255,255,255,.92), 0 2px 12px rgba(0,0,0,.28);
    }
    #info audio { width: 100%; margin-top: 12px; }
    #info .virtual-info-image {
      display: block;
      width: min(260px, 100%);
      max-height: 280px;
      object-fit: contain;
      margin: 12px auto;
      border-radius: 12px;
    }
    #info a { color: #dff4ff; }
    .mobile-only { display: none !important; }
    body.mobile-device .mobile-only { display: inline-block !important; }
    @media (max-width: 700px), (pointer: coarse) {
      #controls { bottom: 12px; gap: 7px; max-width: calc(100vw - 90px); }
      #controls button { width: 54px; height: 54px; min-height: 54px; }
      #start-menu { left: 12px; bottom: 12px; }
      #start-button { width:54px; height:54px; }
    }
  </style>
</head>
<body>
  <div id="viewer">
    <canvas id="panorama"></canvas>
    <canvas id="vr-view"></canvas>
    <div id="scene-hotspots"></div>
  </div>
  <div id="start-menu">
    <div id="start-menu-panel" role="menu" aria-label="Daftar tempat">
      <div id="start-menu-list"></div>
      <button id="start-menu-back" type="button">← Back</button>
    </div>
    <button id="start-button" type="button" aria-label="Daftar tempat" aria-expanded="false">
      <img src="<?= e(url('assets/images/logo-emuseum.png')) ?>" alt="E-Museum">
    </button>
  </div>
  <div id="controls">
    <button id="location" type="button" aria-label="Lokasi" title="Lokasi" aria-pressed="false"></button>
    <button id="audio" type="button" aria-label="Audio" title="Audio" aria-pressed="false"></button>
    <button id="gyro" class="mobile-only" type="button" aria-label="Gyroscope" title="Gyroscope" aria-pressed="false"></button>
    <button id="vr" class="mobile-only" type="button" aria-label="VR" title="VR" aria-pressed="false"></button>
    <button id="hotspots-toggle" type="button" aria-label="Tampilkan atau sembunyikan hotspot" title="Hotspot" aria-pressed="true"></button>
    <button id="fullscreen" type="button" aria-label="Fullscreen" title="Fullscreen" aria-pressed="false"></button>
  </div>
  <div id="status" role="status"></div>
  <div id="info"><button type="button" aria-label="Tutup">×</button><div id="info-copy"></div></div>

  <script>
    const scenes = <?= $payload ?: '[]' ?>;
    const viewer = document.getElementById('viewer');
    const canvas = document.getElementById('panorama');
    const vrCanvas = document.getElementById('vr-view');
    const hotspotLayer = document.getElementById('scene-hotspots');
    const status = document.getElementById('status');
    const info = document.getElementById('info');
    if (matchMedia('(pointer: coarse)').matches || navigator.maxTouchPoints > 0) {
      document.body.classList.add('mobile-device');
    }
    const startMenu = document.getElementById('start-menu');
    const startButton = document.getElementById('start-button');
    startButton.addEventListener('click', () => {
      const open = startMenu.classList.toggle('open');
      startButton.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.getElementById('start-menu-back').addEventListener('click', () => {
      window.location.href = <?= json_encode(url('tour.php')) ?>;
    });
    let sceneIndex = 0;
    let yaw = 0, pitch = 0, drag = null, imageReady = false, image = null;
    let gl, program, texture, buffer, uniforms;

    const TAU = Math.PI * 2;
    const clamp = (v, a, b) => Math.max(a, Math.min(b, v));
    const wrap = v => ((v + Math.PI) % TAU + TAU) % TAU - Math.PI;

    function shader(gl, type, source) {
      const s = gl.createShader(type);
      gl.shaderSource(s, source); gl.compileShader(s);
      if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) throw new Error(gl.getShaderInfoLog(s));
      return s;
    }
    function makeProgram(gl) {
      const vs = 'attribute vec2 p; varying vec2 uv; void main(){uv=p*.5+.5;gl_Position=vec4(p,0.,1.);}';
      const fs = 'precision highp float; varying vec2 uv; uniform sampler2D tex; uniform float aspect,tanFov,yaw,pitch; const float PI=3.141592653589793; void main(){vec2 n=uv*2.-1.;vec3 r=normalize(vec3(n.x*aspect*tanFov,n.y*tanFov,1.));float cp=cos(pitch),sp=sin(pitch);vec3 q=vec3(r.x,cp*r.y+sp*r.z,-sp*r.y+cp*r.z);float cy=cos(yaw),sy=sin(yaw);vec3 w=vec3(cy*q.x+sy*q.z,q.y,-sy*q.x+cy*q.z);float lon=atan(w.x,w.z);float lat=asin(clamp(w.y,-1.,1.));gl_FragColor=texture2D(tex,vec2(fract(lon/(2.*PI)+.5),.5-lat/PI));}';
      const pr = gl.createProgram();
      gl.attachShader(pr, shader(gl, gl.VERTEX_SHADER, vs));
      gl.attachShader(pr, shader(gl, gl.FRAGMENT_SHADER, fs));
      gl.linkProgram(pr);
      if (!gl.getProgramParameter(pr, gl.LINK_STATUS)) throw new Error(gl.getProgramInfoLog(pr));
      return pr;
    }
    function initGL(target) {
      const g = target.getContext('webgl', { antialias: true }) || target.getContext('experimental-webgl');
      if (!g) throw new Error('WebGL tidak tersedia.');
      const pr = makeProgram(g);
      g.useProgram(pr);
      const pos = g.getAttribLocation(pr, 'p');
      const buf = g.createBuffer();
      g.bindBuffer(g.ARRAY_BUFFER, buf);
      g.bufferData(g.ARRAY_BUFFER, new Float32Array([-1,-1,1,-1,-1,1,1,1]), g.STATIC_DRAW);
      g.enableVertexAttribArray(pos); g.vertexAttribPointer(pos, 2, g.FLOAT, false, 0, 0);
      const u = {
        tex:g.getUniformLocation(pr,'tex'), aspect:g.getUniformLocation(pr,'aspect'),
        tan:g.getUniformLocation(pr,'tanFov'), yaw:g.getUniformLocation(pr,'yaw'), pitch:g.getUniformLocation(pr,'pitch')
      };
      g.uniform1i(u.tex, 0);
      return {g,pr,buf,u};
    }
    function draw(target, renderer, vrOffset) {
      if (!imageReady) return;
      const g = renderer.g, rect = target.getBoundingClientRect();
      const dpr = Math.min(devicePixelRatio || 1, 2);
      target.width = Math.max(1, Math.floor(rect.width*dpr));
      target.height = Math.max(1, Math.floor(rect.height*dpr));
      g.viewport(0,0,target.width,target.height);
      g.useProgram(renderer.pr);
      g.bindBuffer(g.ARRAY_BUFFER, renderer.buf);
      g.activeTexture(g.TEXTURE0); g.bindTexture(g.TEXTURE_2D, renderer.texture);
      g.uniform1f(renderer.u.aspect, rect.width/rect.height);
      g.uniform1f(renderer.u.tan, Math.tan(Math.PI/4));
      g.uniform1f(renderer.u.yaw, yaw + vrOffset);
      g.uniform1f(renderer.u.pitch, pitch);
      g.drawArrays(g.TRIANGLE_STRIP,0,4);
    }
    function render() {
      draw(canvas, mainRenderer, 0);
      if (viewer.classList.contains('vr-mode')) draw(vrCanvas, vrRenderer, 0.018);
      updateHotspots();
    }
    let mainRenderer, vrRenderer;
    try { mainRenderer = initGL(canvas); vrRenderer = initGL(vrCanvas); } catch(e) { showStatus(e.message); }

    function loadScene(index, immediate = false) {
      if (!immediate && imageReady) {
        viewer.classList.remove('scene-transition-in');
        viewer.classList.add('scene-transition-out');
        setTimeout(() => startSceneLoad(index), 260);
        return;
      }
      startSceneLoad(index);
    }

    function startSceneLoad(index) {
      sceneIndex = index;
      const scene = scenes[index];
      if (!scene) return;
      imageReady = false;
      viewer.classList.remove('scene-transition-out');
      image = new Image();
      image.onload = () => {
        [mainRenderer.g, vrRenderer.g].forEach(g => {
          const renderer = g === mainRenderer.g ? mainRenderer : vrRenderer;
          renderer.texture = g.createTexture();
          g.activeTexture(g.TEXTURE0); g.bindTexture(g.TEXTURE_2D, renderer.texture);
          g.pixelStorei(g.UNPACK_FLIP_Y_WEBGL,false);
          g.texImage2D(g.TEXTURE_2D,0,g.RGB,g.RGB,g.UNSIGNED_BYTE,image);
          g.texParameteri(g.TEXTURE_2D,g.TEXTURE_WRAP_S,g.REPEAT);
          g.texParameteri(g.TEXTURE_2D,g.TEXTURE_WRAP_T,g.CLAMP_TO_EDGE);
          g.texParameteri(g.TEXTURE_2D,g.TEXTURE_MIN_FILTER,g.LINEAR);
          g.texParameteri(g.TEXTURE_2D,g.TEXTURE_MAG_FILTER,g.LINEAR);
        });
        imageReady = true;
        buildHotspots();
        render();
        viewer.classList.remove('scene-transition-out');
        viewer.classList.add('scene-transition-in');
        setTimeout(() => viewer.classList.remove('scene-transition-in'), 560);
      };
      image.onerror = () => {
        viewer.classList.remove('scene-transition-out');
        showStatus('Panorama scene tidak dapat dimuat.');
      };
      image.src = scene.panorama;
    }

    function buildSceneList() {
      const list = document.getElementById('start-menu-list');
      scenes.forEach((scene,i) => {
        const b = document.createElement('button');
        b.textContent = scene.title;
        b.className = i === sceneIndex ? 'active' : '';
        b.setAttribute('aria-pressed', i === sceneIndex ? 'true' : 'false');
        b.onclick = () => {
          sceneIndex=i;
          document.querySelectorAll('#start-menu-list button').forEach((x,j)=>{
            x.classList.toggle('active',j===i);
            x.setAttribute('aria-pressed', j===i ? 'true' : 'false');
          });
          loadScene(i);
          document.getElementById('start-menu').classList.remove('open');
          document.getElementById('start-button').setAttribute('aria-expanded','false');
        };
        list.appendChild(b);
      });
    }
    function buildHotspots() {
      hotspotLayer.innerHTML = '';
      (scenes[sceneIndex].hotspots || []).forEach(h => {
        const b = document.createElement('button');
        b.className = 'hotspot'; b.textContent = h.type === 'pindah' ? '↗' : '+'; b.dataset.id = h.id;
        b.onclick = () => openHotspot(h);
        hotspotLayer.appendChild(b);
        h.element = b;
        if (h.type === 'pindah') {
          const d = document.createElement('button');
          d.className = 'direction'; d.textContent = '➤';
          d.setAttribute('aria-label', h.title);
          d.title = h.title;
          d.onclick = () => openHotspot(h);
          hotspotLayer.appendChild(d); h.direction = d;
        }
      });
    }
    function openHotspot(h) {
      (scenes[sceneIndex]?.hotspots || []).forEach(item=>{
        item.element?.classList.toggle('is-active', item.id === h.id);
        item.direction?.classList.toggle('is-active', item.id === h.id);
      });
      if (h.type === 'pindah' && h.sceneTarget) {
        const target = scenes.findIndex(s => s.id === h.sceneTarget);
        if (target >= 0) { document.querySelectorAll('#start-menu-list button')[target].click(); return; }
      }
      const copy = document.getElementById('info-copy');
      copy.innerHTML = '<h3>' + escapeHtml(h.title) + '</h3><p>' + escapeHtml(h.description || 'Informasi belum tersedia.') + '</p>';
      if (h.type === 'koleksi') {
        if (h.collectionImage) {
          copy.innerHTML += '<img class="virtual-info-image" src="' + escapeAttribute(h.collectionImage) + '" alt="' + escapeAttribute(h.collectionTitle || h.title) + '">';
        }
        if (h.collectionTitle) {
          copy.innerHTML += '<p><strong>' + escapeHtml(h.collectionTitle) + '</strong></p>';
        }
        if (h.collectionUrl) {
          copy.innerHTML += '<p><a href="' + escapeAttribute(h.collectionUrl) + '">Lihat detail koleksi</a></p>';
        }
      }
      if (h.audio) copy.innerHTML += '<audio controls src="' + h.audio + '"></audio>';
      info.style.display = 'block';
    }
    function escapeHtml(v) { const d=document.createElement('div'); d.textContent=v; return d.innerHTML; }
    function escapeAttribute(v) {
      return escapeHtml(String(v)).replace(/'/g, '&#39;');
    }
    function updateHotspots() {
      const rect = viewer.getBoundingClientRect();
      (scenes[sceneIndex]?.hotspots || []).forEach(h => {
        const lon = (h.x/100-.5)*TAU;
        const lat = (.5-h.y/100)*Math.PI;
        const dx=Math.sin(lon)*Math.cos(lat), dy=Math.sin(lat), dz=Math.cos(lon)*Math.cos(lat);
        const cy=Math.cos(yaw), sy=Math.sin(yaw), cp=Math.cos(pitch), sp=Math.sin(pitch);
        const x1=cy*dx-sy*dz, z1=sy*dx+cy*dz;
        const y2=cp*dy-sp*z1, z2=sp*dy+cp*z1;
        if (h.element) {
          if (z2 <= .08) { h.element.style.display='none'; if(h.direction) h.direction.style.display='flex'; }
          else {
            h.element.style.display='block'; h.element.style.left=(rect.width*(.5+x1/z2/(1.1*rect.width/rect.height)/2))+'px';
            h.element.style.top=(rect.height*(.5-y2/z2/1.1/2))+'px';
            if(h.direction) h.direction.style.display='none';
          }
          if(h.direction) { h.direction.style.left='16px'; h.direction.style.top='50%'; h.direction.style.transform='translateY(-50%)'; }
        }
      });
    }
    function showStatus(text) { status.textContent=text; status.style.display='block'; setTimeout(()=>status.style.display='none',4000); }

    canvas.addEventListener('pointerdown', e => { drag={x:e.clientX,y:e.clientY,yaw,pitch}; canvas.setPointerCapture?.(e.pointerId); });
    canvas.addEventListener('pointermove', e => { if(!drag)return; yaw=wrap(drag.yaw-(e.clientX-drag.x)*.006); pitch=clamp(drag.pitch-(e.clientY-drag.y)*.006,-1.35,1.35); render(); });
    canvas.addEventListener('pointerup',()=>drag=null);
    window.addEventListener('resize',render);
    const fullscreenButton=document.getElementById('fullscreen');
    const setPressed=(button,pressed)=>{
      button.setAttribute('aria-pressed', pressed ? 'true' : 'false');
      button.classList.toggle('is-active', pressed);
    };
    const hotspotsButton=document.getElementById('hotspots-toggle');
    hotspotsButton.onclick=()=>{
      const hidden=hotspotLayer.classList.toggle('is-hidden');
      setPressed(hotspotsButton,!hidden);
      hotspotLayer.style.display=hidden ? 'none' : '';
    };
    fullscreenButton.onclick=()=>{
      if(!document.fullscreenElement) document.documentElement.requestFullscreen?.();
      else document.exitFullscreen?.();
    };
    document.addEventListener('fullscreenchange',()=>setPressed(fullscreenButton,Boolean(document.fullscreenElement)));
    const gmapsUrl = <?= $gmapsUrlJson ?: '""' ?>;
    const locationButton=document.getElementById('location');
    locationButton.onclick=()=>{
      if (!gmapsUrl) {
        showStatus('Lokasi Google Maps belum ditentukan oleh pengelola.');
        return;
      }
      setPressed(locationButton,true);
      setTimeout(()=>setPressed(locationButton,false),600);
      window.location.href = gmapsUrl;
    };

    const audioButton=document.getElementById('audio');
    audioButton.onclick=()=>{
      const tracks=document.querySelectorAll('#info audio');
      if (!tracks.length) { showStatus('Audio hotspot tersedia saat hotspot dengan audio dibuka.'); return; }
      const playing=[...tracks].some(track=>!track.paused);
      tracks.forEach(track=>playing ? track.pause() : track.play().catch(()=>{}));
      audioButton.textContent=playing ? 'Audio: off' : 'Audio: on';
      setPressed(audioButton,!playing);
    };
    document.getElementById('info').querySelector('button').onclick=()=>info.style.display='none';

    const gyroButton=document.getElementById('gyro');
    gyroButton.onclick=async()=>{
      try {
        if (typeof DeviceOrientationEvent !== 'undefined' && typeof DeviceOrientationEvent.requestPermission==='function') await DeviceOrientationEvent.requestPermission();
        window.addEventListener('deviceorientation', e=>{
          if (e.alpha != null) yaw=wrap(e.alpha*Math.PI/180);
          if (e.beta != null) pitch=clamp((e.beta-45)*Math.PI/180,-1.35,1.35);
          render();
        }, {once:false});
        setPressed(gyroButton,true);
        showStatus('Gyroscope aktif.');
      } catch(e) { setPressed(gyroButton,false); showStatus('Gyroscope tidak dapat diaktifkan.'); }
    };
    const vrButton=document.getElementById('vr');
    vrButton.onclick=()=>{ 
      const enabled=viewer.classList.toggle('vr-mode');
      setPressed(vrButton,enabled);
      if(enabled) document.documentElement.requestFullscreen?.();
      render();
    };

    buildSceneList();
    if (scenes.length) loadScene(0, true); else showStatus('Belum ada scene panorama.');
  </script>
</body>
</html>
