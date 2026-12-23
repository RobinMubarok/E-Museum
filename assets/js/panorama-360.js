/*
 * Native WebGL equirectangular panorama viewer for E-Museum.
 * No external library/CDN is required. Hotspot coordinates retain the existing
 * database convention: X=longitude (0..100%), Y=vertical latitude (0..100%).
 */
(() => {
  'use strict';

  const TAU = Math.PI * 2;
  const clamp = (value, min, max) => Math.max(min, Math.min(max, value));
  const wrapAngle = (value) => ((value + Math.PI) % TAU + TAU) % TAU - Math.PI;

  function makeShader(gl, type, source) {
    const shader = gl.createShader(type);
    if (!shader) throw new Error('Tidak dapat membuat shader WebGL.');
    gl.shaderSource(shader, source);
    gl.compileShader(shader);
    if (!gl.getShaderParameter(shader, gl.COMPILE_STATUS)) {
      const reason = gl.getShaderInfoLog(shader) || 'Shader tidak valid.';
      gl.deleteShader(shader);
      throw new Error(reason);
    }
    return shader;
  }

  function makeProgram(gl) {
    const vertexSource = `
      attribute vec2 aPosition;
      varying vec2 vUv;
      void main() {
        vUv = aPosition * 0.5 + 0.5;
        gl_Position = vec4(aPosition, 0.0, 1.0);
      }
    `;
    const fragmentSource = `
      precision highp float;
      varying vec2 vUv;
      uniform sampler2D uPanorama;
      uniform float uAspect;
      uniform float uTanHalfFov;
      uniform float uYaw;
      uniform float uPitch;
      const float PI = 3.14159265358979323846;
      void main() {
        vec2 ndc = vUv * 2.0 - 1.0;
        vec3 ray = normalize(vec3(ndc.x * uAspect * uTanHalfFov,
                                  ndc.y * uTanHalfFov, 1.0));
        float cp = cos(uPitch);
        float sp = sin(uPitch);
        vec3 pitched = vec3(ray.x,
                            cp * ray.y + sp * ray.z,
                           -sp * ray.y + cp * ray.z);
        float cy = cos(uYaw);
        float sy = sin(uYaw);
        vec3 world = vec3(cy * pitched.x + sy * pitched.z,
                          pitched.y,
                         -sy * pitched.x + cy * pitched.z);
        float longitude = atan(world.x, world.z);
        float latitude = asin(clamp(world.y, -1.0, 1.0));
        float u = fract(longitude / (2.0 * PI) + 0.5);
        float v = 0.5 - latitude / PI;
        gl_FragColor = texture2D(uPanorama, vec2(u, v));
      }
    `;
    const vertex = makeShader(gl, gl.VERTEX_SHADER, vertexSource);
    const fragment = makeShader(gl, gl.FRAGMENT_SHADER, fragmentSource);
    const program = gl.createProgram();
    if (!program) throw new Error('Tidak dapat membuat program WebGL.');
    gl.attachShader(program, vertex);
    gl.attachShader(program, fragment);
    gl.linkProgram(program);
    gl.deleteShader(vertex);
    gl.deleteShader(fragment);
    if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
      const reason = gl.getProgramInfoLog(program) || 'Program WebGL tidak dapat ditautkan.';
      gl.deleteProgram(program);
      throw new Error(reason);
    }
    return program;
  }

  function init(host) {
    let payload;
    try {
      payload = JSON.parse(host.getAttribute('data-panorama-360') || '{}');
    } catch {
      return;
    }

    const viewport = host.querySelector('[data-pano-360-viewport]');
    if (!viewport || !payload.panoramaUrl) return;

    const legacyWorld = viewport.querySelector('.pano-dunia');
    const emptyMessage = viewport.querySelector('.pano-kosong-label');
    const canvas = document.createElement('canvas');
    canvas.className = 'pano360-canvas';
    canvas.setAttribute('aria-hidden', 'true');
    const status = document.createElement('div');
    status.className = 'pano360-status';
    status.setAttribute('role', 'status');
    status.textContent = 'Memuat panorama 360°…';
    viewport.append(canvas, status);

    let gl;
    let program;
    let texture;
    let buffer;
    let u = {};
    let aPosition = -1;
    let imageReady = false;
    let width = 0;
    let height = 0;
    const view = { yaw: 0, pitch: 0, zoom: 1 };
    const hotspots = [];

    try {
      gl = canvas.getContext('webgl', {
        alpha: false,
        antialias: true,
        powerPreference: 'high-performance',
        preserveDrawingBuffer: false,
      }) || canvas.getContext('experimental-webgl');
      if (!gl) throw new Error('WebGL tidak tersedia pada peramban ini.');
      program = makeProgram(gl);
      gl.useProgram(program);
      aPosition = gl.getAttribLocation(program, 'aPosition');
      u = {
        panorama: gl.getUniformLocation(program, 'uPanorama'),
        aspect: gl.getUniformLocation(program, 'uAspect'),
        fov: gl.getUniformLocation(program, 'uTanHalfFov'),
        yaw: gl.getUniformLocation(program, 'uYaw'),
        pitch: gl.getUniformLocation(program, 'uPitch'),
      };
      buffer = gl.createBuffer();
      if (!buffer) throw new Error('Tidak dapat menyiapkan geometri panorama.');
      gl.bindBuffer(gl.ARRAY_BUFFER, buffer);
      gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([
        -1, -1, 1, -1, -1, 1, 1, 1,
      ]), gl.STATIC_DRAW);
      gl.enableVertexAttribArray(aPosition);
      gl.vertexAttribPointer(aPosition, 2, gl.FLOAT, false, 0, 0);
      gl.uniform1i(u.panorama, 0);
      gl.clearColor(0.12, 0.10, 0.08, 1);
    } catch (error) {
      canvas.remove();
      status.textContent = `${error.message} Gunakan peramban yang mendukung WebGL.`;
      return;
    }

    const image = new Image();
    image.decoding = 'async';
    image.onload = () => {
      try {
        texture = gl.createTexture();
        if (!texture) throw new Error('Tidak dapat membuat tekstur panorama.');
        gl.activeTexture(gl.TEXTURE0);
        gl.bindTexture(gl.TEXTURE_2D, texture);
        gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, false);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGB, gl.RGB, gl.UNSIGNED_BYTE, image);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.REPEAT);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
        gl.generateMipmap(gl.TEXTURE_2D);
        imageReady = true;
        if (legacyWorld) legacyWorld.classList.add('pano360-legacy-hidden');
        if (emptyMessage) emptyMessage.remove();
        status.hidden = true;
        createHotspots();
        createControls();
        resizeAndDraw();
      } catch (error) {
        canvas.remove();
        status.hidden = false;
        status.textContent = `Panorama gagal ditampilkan: ${error.message}`;
      }
    };
    image.onerror = () => {
      canvas.remove();
      status.hidden = false;
      status.textContent = 'Berkas panorama tidak dapat dimuat. Periksa unggahan dan alamat berkas pada menu admin.';
    };
    image.src = payload.panoramaUrl;

    function resizeAndDraw() {
      if (!imageReady) return;
      const rect = viewport.getBoundingClientRect();
      width = Math.max(1, Math.floor(rect.width));
      height = Math.max(1, Math.floor(rect.height));
      const dpr = Math.min(window.devicePixelRatio || 1, 2);
      const pixelWidth = Math.max(1, Math.floor(width * dpr));
      const pixelHeight = Math.max(1, Math.floor(height * dpr));
      if (canvas.width !== pixelWidth || canvas.height !== pixelHeight) {
        canvas.width = pixelWidth;
        canvas.height = pixelHeight;
      }
      gl.viewport(0, 0, canvas.width, canvas.height);
      gl.useProgram(program);
      gl.bindBuffer(gl.ARRAY_BUFFER, buffer);
      gl.enableVertexAttribArray(aPosition);
      gl.vertexAttribPointer(aPosition, 2, gl.FLOAT, false, 0, 0);
      gl.activeTexture(gl.TEXTURE0);
      gl.bindTexture(gl.TEXTURE_2D, texture);
      gl.uniform1f(u.aspect, width / height);
      gl.uniform1f(u.fov, Math.tan((Math.PI / 4) / view.zoom));
      gl.uniform1f(u.yaw, view.yaw);
      gl.uniform1f(u.pitch, view.pitch);
      gl.clear(gl.COLOR_BUFFER_BIT);
      gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
      updateHotspots();
      syncControls();
    }

    function createHotspots() {
      const layer = document.createElement('div');
      layer.className = 'pano360-hotspots';
      layer.setAttribute('aria-label', 'Titik informasi pada panorama');
      (Array.isArray(payload.hotspots) ? payload.hotspots : []).forEach((item) => {
        const link = document.createElement('a');
        link.className = `hotspot lg-hotspot${Number(item.id) === Number(payload.activeHotspotId) ? ' is-active' : ''}`;
        link.href = String(item.href || '#panel-hotspot');
        link.setAttribute('aria-label', `Titik informasi: ${String(item.title || 'Informasi')}`);
        if (Number(item.id) === Number(payload.activeHotspotId)) link.setAttribute('aria-current', 'true');
        const pulse = document.createElement('span');
        pulse.className = 'lg-hotspot__pulse';
        pulse.setAttribute('aria-hidden', 'true');
        const icon = document.createElement('span');
        icon.className = 'lg-hotspot__icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = item.type === 'pindah' ? '↗' : item.type === 'koleksi' ? '❖' : '+';
        const label = document.createElement('span');
        label.className = 'lg-hotspot__label';
        label.textContent = String(item.title || 'Informasi');
        link.append(pulse, icon, label);
        layer.append(link);
        hotspots.push({
          element: link,
          x: clamp(Number(item.x ?? 50), 0, 100),
          y: clamp(Number(item.y ?? 50), 0, 100),
        });
      });
      viewport.append(layer);
    }

    function updateHotspots() {
      if (!width || !height) return;
      const cy = Math.cos(view.yaw);
      const sy = Math.sin(view.yaw);
      const cp = Math.cos(view.pitch);
      const sp = Math.sin(view.pitch);
      const tanHalfFov = Math.tan((Math.PI / 4) / view.zoom);
      const aspect = width / height;
      hotspots.forEach((hotspot) => {
        const longitude = ((hotspot.x / 100) - 0.5) * TAU;
        const latitude = (0.5 - hotspot.y / 100) * Math.PI;
        const cosLat = Math.cos(latitude);
        const dx = Math.sin(longitude) * cosLat;
        const dy = Math.sin(latitude);
        const dz = Math.cos(longitude) * cosLat;

        // Inverse camera rotation: world direction -> camera coordinates.
        const x1 = cy * dx - sy * dz;
        const z1 = sy * dx + cy * dz;
        const y2 = cp * dy - sp * z1;
        const z2 = sp * dy + cp * z1;
        if (z2 <= 0.001) {
          hotspot.element.style.visibility = 'hidden';
          return;
        }
        const ndcX = (x1 / z2) / (tanHalfFov * aspect);
        const ndcY = (y2 / z2) / tanHalfFov;
        const sx = ((ndcX + 1) / 2) * width;
        const syScreen = ((1 - ndcY) / 2) * height;
        const visible = sx >= -24 && sx <= width + 24 && syScreen >= -24 && syScreen <= height + 24;
        hotspot.element.style.visibility = visible ? 'visible' : 'hidden';
        if (visible) {
          hotspot.element.style.left = `${sx.toFixed(1)}px`;
          hotspot.element.style.top = `${syScreen.toFixed(1)}px`;
        }
      });
    }

    function createControls() {
      const hud = document.createElement('div');
      hud.className = 'lg-pano-hud';
      hud.setAttribute('aria-label', 'Kontrol panorama 360 derajat');
      hud.innerHTML = `
        <div class="lg-pano-hud__row">
          <button type="button" class="glass pano360-control pano360-step" data-pan-step="-12" aria-label="Lihat ke kiri" title="Lihat ke kiri">‹</button>
          <div class="lg-pano-hud__slider">
            <span class="lg-pano-hud__tag">Sudut Pandang</span>
            <div class="pano360-range-wrap">
              <input class="pano360-range" data-pan-slider type="range" min="0" max="100" step="0.5" value="50" aria-label="Geser sudut panorama">
              <output class="pano360-value" data-pan-value>180°</output>
            </div>
          </div>
          <button type="button" class="glass pano360-control pano360-step" data-pan-step="12" aria-label="Lihat ke kanan" title="Lihat ke kanan">›</button>
        </div>
        <div class="lg-pano-hud__zoom">
          <span class="lg-pano-hud__tag">Perbesar</span>
          <div class="pano360-range-wrap">
            <input class="pano360-range" data-zoom-slider type="range" min="1" max="1.8" step="0.05" value="1" aria-label="Perbesar tampilan panorama">
            <output class="pano360-value" data-zoom-value>1,0×</output>
          </div>
        </div>`;
      viewport.append(hud);

      hud.querySelectorAll('[data-pan-step]').forEach((button) => {
        button.addEventListener('click', () => {
          view.yaw = wrapAngle(view.yaw + (Number(button.dataset.panStep) / 100) * TAU);
          resizeAndDraw();
        });
      });
      const panSlider = hud.querySelector('[data-pan-slider]');
      panSlider.addEventListener('input', () => {
        view.yaw = (Number(panSlider.value) / 100) * TAU - Math.PI;
        resizeAndDraw();
      });
      const zoomSlider = hud.querySelector('[data-zoom-slider]');
      zoomSlider.addEventListener('input', () => {
        view.zoom = clamp(Number(zoomSlider.value), 1, 1.8);
        resizeAndDraw();
      });
    }

    function syncControls() {
      const panSlider = viewport.querySelector('[data-pan-slider]');
      const panValue = viewport.querySelector('[data-pan-value]');
      const zoomSlider = viewport.querySelector('[data-zoom-slider]');
      const zoomValue = viewport.querySelector('[data-zoom-value]');
      const normalized = ((view.yaw + Math.PI) % TAU + TAU) % TAU;
      if (panSlider) panSlider.value = String((normalized / TAU) * 100);
      if (panValue) panValue.textContent = `${Math.round((normalized / TAU) * 360)}°`;
      if (zoomSlider) zoomSlider.value = String(view.zoom);
      if (zoomValue) zoomValue.textContent = `${view.zoom.toFixed(1).replace('.', ',')}×`;
    }

    let drag = null;
    viewport.addEventListener('pointerdown', (event) => {
      if (event.target.closest('a, button, input, .lg-pano-hud')) return;
      if (!imageReady) return;
      drag = { x: event.clientX, y: event.clientY, yaw: view.yaw, pitch: view.pitch };
      viewport.classList.add('menggeser');
      if (viewport.setPointerCapture) viewport.setPointerCapture(event.pointerId);
      event.preventDefault();
    });
    viewport.addEventListener('pointermove', (event) => {
      if (!drag) return;
      const dx = event.clientX - drag.x;
      const dy = event.clientY - drag.y;
      const baseFov = (Math.PI / 2) / view.zoom;
      view.yaw = wrapAngle(drag.yaw - (dx / Math.max(width, 1)) * baseFov * 1.55);
      view.pitch = clamp(drag.pitch - (dy / Math.max(height, 1)) * baseFov * 1.55, -1.35, 1.35);
      resizeAndDraw();
      event.preventDefault();
    });
    const stopDrag = () => {
      drag = null;
      viewport.classList.remove('menggeser');
    };
    viewport.addEventListener('pointerup', stopDrag);
    viewport.addEventListener('pointercancel', stopDrag);
    viewport.addEventListener('lostpointercapture', stopDrag);
    viewport.addEventListener('keydown', (event) => {
      if (event.target.matches('input, button, a')) return;
      const step = 0.12;
      if (event.key === 'ArrowLeft') view.yaw = wrapAngle(view.yaw - step);
      else if (event.key === 'ArrowRight') view.yaw = wrapAngle(view.yaw + step);
      else if (event.key === 'ArrowUp') view.pitch = clamp(view.pitch + step, -1.35, 1.35);
      else if (event.key === 'ArrowDown') view.pitch = clamp(view.pitch - step, -1.35, 1.35);
      else return;
      event.preventDefault();
      resizeAndDraw();
    });

    if ('ResizeObserver' in window) {
      new ResizeObserver(resizeAndDraw).observe(viewport);
    } else {
      window.addEventListener('resize', resizeAndDraw, { passive: true });
    }
  }

  function start() {
    document.querySelectorAll('[data-panorama-360]').forEach(init);
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start, { once: true });
  } else {
    start();
  }
})();
