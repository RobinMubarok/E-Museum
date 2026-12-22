import React, { useRef, useState, useEffect, useCallback } from 'react';
import { LiquidButton } from './LiquidSurface';
import { LiquidSlider } from './LiquidSlider';

export function LiquidPanoramaViewer({
  sceneTitle,
  panoramaUrl,
  hotspots = [],
  activeHotspotId = null,
}) {
  const viewportRef = useRef(null);
  const worldRef = useRef(null);

  const [panPct, setPanPct] = useState(25);
  const [zoom, setZoom] = useState(1);
  const [dragging, setDragging] = useState(false);

  const dragStartRef = useRef({ clientX: 0, startPct: 25 });

  const getMaxOffset = useCallback(() => {
    const vp = viewportRef.current;
    const world = worldRef.current;
    if (!vp || !world) return 0;
    return Math.max(0, world.offsetWidth * zoom - vp.clientWidth);
  }, [zoom]);

  const offsetPx = -((panPct / 100) * getMaxOffset());

  const onPointerDown = (e) => {
    if (e.target.closest('a, button, input, .lg-pano-hud')) return;
    setDragging(true);
    dragStartRef.current = { clientX: e.clientX, startPct: panPct };
  };

  useEffect(() => {
    if (!dragging) return;

    const onMove = (e) => {
      const maxOffset = getMaxOffset();
      if (maxOffset <= 0) return;
      const deltaPx = e.clientX - dragStartRef.current.clientX;
      const deltaPct = (deltaPx / maxOffset) * 100;
      const nextPct = Math.max(0, Math.min(100, dragStartRef.current.startPct - deltaPct));
      setPanPct(nextPct);
    };

    const onUp = () => setDragging(false);

    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', onUp);
    window.addEventListener('pointercancel', onUp);

    return () => {
      window.removeEventListener('pointermove', onMove);
      window.removeEventListener('pointerup', onUp);
      window.removeEventListener('pointercancel', onUp);
    };
  }, [dragging, getMaxOffset]);

  const stepPan = (delta) => {
    setPanPct((prev) => Math.max(0, Math.min(100, prev + delta)));
  };

  const onKeyDown = (e) => {
    if (e.key === 'ArrowLeft') {
      stepPan(-8);
      e.preventDefault();
    } else if (e.key === 'ArrowRight') {
      stepPan(8);
      e.preventDefault();
    }
  };

  return (
    <div className="lg-pano-shell">
      <div
        ref={viewportRef}
        className={`pano-viewport ${dragging ? 'menggeser' : ''}`}
        tabIndex={0}
        role="region"
        aria-label={`Panorama ${sceneTitle}. Geser dengan mouse, sentuh, atau tombol panah.`}
        onPointerDown={onPointerDown}
        onKeyDown={onKeyDown}
      >
        <div
          ref={worldRef}
          className="pano-dunia"
          style={{
            backgroundImage: panoramaUrl ? `url('${panoramaUrl}')` : undefined,
            transform: `translateX(${offsetPx.toFixed(1)}px) scale(${zoom})`,
            transformOrigin: 'left center',
          }}
        >
          {hotspots.map((hs) => {
            const isCurrent = Number(hs.id) === Number(activeHotspotId);
            return (
              <a
                key={hs.id}
                href={hs.href}
                className={`hotspot lg-hotspot ${isCurrent ? 'is-active' : ''}`}
                style={{ left: `${hs.x}%`, top: `${hs.y}%` }}
                aria-label={`Titik informasi: ${hs.title}`}
                aria-current={isCurrent ? 'true' : undefined}
              >
                <span className="lg-hotspot__pulse" aria-hidden="true" />
                <span className="lg-hotspot__icon" aria-hidden="true">
                  {hs.type === 'pindah' ? '↗' : hs.type === 'koleksi' ? '❖' : '+'}
                </span>
                <span className="lg-hotspot__label">{hs.title}</span>
              </a>
            );
          })}
        </div>

        {!panoramaUrl && (
          <div className="pano-kosong-label" aria-hidden="true">
            Panorama 360° untuk area ini belum diunggah pengelola.
          </div>
        )}

        {/* Liquid Glass HUD */}
        <div className="lg-pano-hud" aria-label="Kontrol panorama">
          <div className="lg-pano-hud__row">
            <LiquidButton
              type="button"
              variant="icon"
              onClick={() => stepPan(-12)}
              aria-label="Geser ke kiri"
              title="Geser ke kiri"
            >
              ‹
            </LiquidButton>

            <div className="lg-pano-hud__slider">
              <span className="lg-pano-hud__tag">Sudut Pandang</span>
              <LiquidSlider
                min={0}
                max={100}
                step={0.5}
                value={panPct}
                onChange={setPanPct}
                ariaLabel="Geser sudut panorama"
                formatTooltip={(v) => `${Math.round((v / 100) * 360)}°`}
              />
            </div>

            <LiquidButton
              type="button"
              variant="icon"
              onClick={() => stepPan(12)}
              aria-label="Geser ke kanan"
              title="Geser ke kanan"
            >
              ›
            </LiquidButton>
          </div>

          <div className="lg-pano-hud__zoom">
            <span className="lg-pano-hud__tag">Perbesar</span>
            <LiquidSlider
              min={1}
              max={1.8}
              step={0.05}
              value={zoom}
              onChange={setZoom}
              ariaLabel="Perbesar tampilan panorama"
              formatTooltip={(v) => `${v.toFixed(1)}×`}
            />
          </div>
        </div>
      </div>
    </div>
  );
}
