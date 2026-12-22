import React, { useEffect, useId, useRef, useState } from 'react';

/**
 * Generates a smooth organic path in pixel coordinates (0..size).
 * For `shape="lens"`, produces a true circular optical lens that gently
 * flexes on movement/click without any outline.
 */
function buildShapePath(cx, cy, radius, shape, time, wobbleAmount, clickPulse) {
  const points = 48;
  const coords = [];
  const isLens = shape === 'lens';
  const amp = isLens
    ? (wobbleAmount * 0.018 + clickPulse * 0.045) * radius
    : (0.08 + wobbleAmount * 0.08 + clickPulse * 0.14) * radius;

  for (let i = 0; i < points; i += 1) {
    const theta = (i / points) * Math.PI * 2;
    const r = isLens
      ? radius + Math.sin(theta * 2 + time * 1.6) * amp
      : radius +
        Math.sin(theta * 3 + time * 1.4) * amp * 0.55 +
        Math.cos(theta * 4 - time * 1.1) * amp * 0.35 +
        Math.sin(theta * 2 + time * 0.8) * amp * 0.3;
    coords.push([cx + Math.cos(theta) * r, cy + Math.sin(theta) * r]);
  }

  let d = '';
  for (let i = 0; i < points; i += 1) {
    const p0 = coords[(i - 1 + points) % points];
    const p1 = coords[i];
    const p2 = coords[(i + 1) % points];
    const p3 = coords[(i + 2) % points];

    if (i === 0) {
      d += `M ${p1[0].toFixed(2)} ${p1[1].toFixed(2)} `;
    }
    const cp1x = p1[0] + (p2[0] - p0[0]) / 6;
    const cp1y = p1[1] + (p2[1] - p0[1]) / 6;
    const cp2x = p2[0] - (p3[0] - p1[0]) / 6;
    const cp2y = p2[1] - (p3[1] - p1[1]) / 6;
    d += `C ${cp1x.toFixed(2)} ${cp1y.toFixed(2)}, ${cp2x.toFixed(2)} ${cp2y.toFixed(2)}, ${p2[0].toFixed(2)} ${p2[1].toFixed(2)} `;
  }
  return `${d}Z`;
}

export default function FluidGlass({
  shape = 'lens',
  size = 260,
  refraction = 1,
  dispersion = 0.35,
  interaction = 'follow',
  frost = 0,
  color = '#ffffff',
  tint = 0,
  reflection = 1,
  shadow = 0.5,
  elevation = 0.4,
  smoothness = 0.5,
  wobble = 0.5,
  spin = 0.3,
  idle = false,
  morphOnClick = false,
  intro = false,
}) {
  const uid = useId().replace(/:/g, '');
  const wrapRef = useRef(null);
  const backdropRef = useRef(null);
  const bodyPathRef = useRef(null);
  const [entered, setEntered] = useState(!intro);
  const [visible, setVisible] = useState(true);

  const half = size / 2;
  const baseRadius = size * 0.42;

  useEffect(() => {
    if (!intro) return;
    const id = requestAnimationFrame(() => setEntered(true));
    return () => cancelAnimationFrame(id);
  }, [intro]);

  useEffect(() => {
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const container = wrapRef.current?.parentElement?.parentElement;
    if (!container) return;

    const rect = container.getBoundingClientRect();
    let targetX = rect.width * 0.58;
    let targetY = Math.min(Math.max(rect.height * 0.38, 180), 320);
    let curX = targetX;
    let curY = targetY;
    let velX = 0;
    let velY = 0;
    let clickPulse = 0;
    let rotAngle = 0;
    let rafId = null;

    const lerp = Math.max(0.06, Math.min(0.35, 0.28 - smoothness * 0.22));
    const damping = 0.68 + smoothness * 0.14;

    const onMove = (e) => {
      if (interaction !== 'follow') return;
      const r = container.getBoundingClientRect();
      targetX = e.clientX - r.left;
      targetY = e.clientY - r.top;
      setVisible(true);
    };

    const onLeave = () => {
      if (!idle) setVisible(false);
    };

    const onDown = () => {
      if (morphOnClick) clickPulse = 1;
    };

    const start = performance.now();

    const tick = (now) => {
      const t = (now - start) / 1000;

      if (!prefersReduced) {
        const dx = targetX - curX;
        const dy = targetY - curY;
        velX = velX * damping + dx * lerp;
        velY = velY * damping + dy * lerp;
        curX += velX;
        curY += velY;
        if (idle) {
          rotAngle += spin * 0.35;
        }
      } else {
        curX += (targetX - curX) * lerp;
        curY += (targetY - curY) * lerp;
      }

      clickPulse *= 0.9;
      const speed = Math.min(24, Math.hypot(velX, velY));
      const dynamicWobble = prefersReduced ? 0 : wobble + speed * 0.04;

      const d = buildShapePath(half, half, baseRadius, shape, t, dynamicWobble, clickPulse);

      if (bodyPathRef.current) bodyPathRef.current.setAttribute('d', d);
      if (backdropRef.current && shape !== 'lens') {
        backdropRef.current.style.clipPath = `path('${d}')`;
      }

      const el = wrapRef.current;
      if (el) {
        const stretchX = 1 + speed * 0.008 + clickPulse * 0.08;
        const stretchY = 1 - speed * 0.005 + clickPulse * 0.06;
        const introScale = entered ? 1 : 0.72;
        el.style.transform = `translate3d(${curX.toFixed(1)}px, ${curY.toFixed(1)}px, 0) translate(-50%, -50%) rotate(${rotAngle.toFixed(1)}deg) scale(${(stretchX * introScale).toFixed(3)}, ${(stretchY * introScale).toFixed(3)})`;
      }

      rafId = requestAnimationFrame(tick);
    };

    container.addEventListener('pointermove', onMove);
    container.addEventListener('pointerleave', onLeave);
    if (morphOnClick) window.addEventListener('pointerdown', onDown);
    rafId = requestAnimationFrame(tick);

    return () => {
      container.removeEventListener('pointermove', onMove);
      container.removeEventListener('pointerleave', onLeave);
      if (morphOnClick) window.removeEventListener('pointerdown', onDown);
      if (rafId) cancelAnimationFrame(rafId);
    };
  }, [shape, half, baseRadius, interaction, smoothness, wobble, spin, idle, morphOnClick, entered]);

  const specGradId = `rb-lens-spec-${uid}`;
  const initialD = buildShapePath(half, half, baseRadius, shape, 0, wobble, 0);
  const isLens = shape === 'lens';

  return (
    <div
      ref={wrapRef}
      className={`rb-fluid-glass ${visible && entered ? 'is-visible' : ''}`}
      style={{
        width: `${size}px`,
        height: `${size}px`,
        filter:
          shadow > 0
            ? `drop-shadow(0 ${(14 * elevation).toFixed(1)}px ${(26 * shadow).toFixed(1)}px rgba(36, 30, 22, ${(0.18 * shadow).toFixed(2)}))`
            : undefined,
      }}
      aria-hidden="true"
    >
      <div
        ref={backdropRef}
        className="rb-fluid-glass__backdrop"
        style={{
          inset: isLens ? '8%' : 0,
          borderRadius: isLens ? '50%' : undefined,
          clipPath: isLens ? undefined : `path('${initialD}')`,
          backdropFilter: `blur(${(frost * 10).toFixed(1)}px) saturate(${170 + refraction * 55}%) contrast(${1 + refraction * 0.08}) brightness(1.04)`,
          WebkitBackdropFilter: `blur(${(frost * 10).toFixed(1)}px) saturate(${170 + refraction * 55}%) contrast(${1 + refraction * 0.08}) brightness(1.04)`,
          boxShadow: isLens
            ? `inset 0 2px 10px rgba(255, 255, 255, ${(0.88 * reflection).toFixed(2)}), inset 0 -2px 10px rgba(44, 34, 27, 0.14), inset 3px 0 10px rgba(212, 155, 56, ${(0.45 * dispersion).toFixed(2)}), inset -3px 0 10px rgba(47, 122, 114, ${(0.42 * dispersion).toFixed(2)})`
            : undefined,
        }}
      />
      {!isLens && (
        <svg className="rb-fluid-glass__svg" viewBox={`0 0 ${size} ${size}`} fill="none">
          <defs>
            <radialGradient id={specGradId} cx="32%" cy="26%" r="72%">
              <stop offset="0%" stopColor={color} stopOpacity={0.32 * reflection} />
              <stop offset="48%" stopColor="#c9963b" stopOpacity={0.06 + tint * 0.18} />
              <stop offset="100%" stopColor={color} stopOpacity={0.01 + tint * 0.15} />
            </radialGradient>
          </defs>
          <path ref={bodyPathRef} d={initialD} fill={`url(#${specGradId})`} />
        </svg>
      )}
    </div>
  );
}
