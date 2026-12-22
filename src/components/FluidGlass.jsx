import React, { useEffect, useRef, useState } from 'react';

/**
 * ReactBits-inspired FluidGlass organic blob.
 * Positioned behind typography inside `.an-canvas-inner` so text never blurs
 * when the liquid blob glides underneath.
 */
export function FluidGlassLens() {
  const lensRef = useRef(null);
  const [visible, setVisible] = useState(false);

  useEffect(() => {
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const isTouch = window.matchMedia('(pointer: coarse)').matches;
    if (prefersReduced || isTouch) return;

    const canvas = document.querySelector('.an-canvas-inner');
    if (!canvas) return;

    let targetX = 0;
    let targetY = 0;
    let currentX = 0;
    let currentY = 0;
    let velX = 0;
    let velY = 0;
    let rafId = null;
    let active = false;

    const onMove = (e) => {
      const rect = canvas.getBoundingClientRect();
      targetX = e.clientX - rect.left;
      targetY = e.clientY - rect.top;
      if (!active) {
        currentX = targetX;
        currentY = targetY;
        active = true;
        setVisible(true);
      }
    };

    const onLeave = () => {
      active = false;
      setVisible(false);
    };

    const tick = () => {
      const dx = targetX - currentX;
      const dy = targetY - currentY;
      velX = velX * 0.72 + dx * 0.18;
      velY = velY * 0.72 + dy * 0.18;
      currentX += velX;
      currentY += velY;

      const el = lensRef.current;
      if (el) {
        const speed = Math.min(20, Math.hypot(velX, velY));
        const angle = Math.atan2(velY, velX) * (180 / Math.PI);
        const stretchX = 1 + speed * 0.016;
        const stretchY = 1 - speed * 0.009;
        el.style.transform = `translate3d(${currentX}px, ${currentY}px, 0) translate(-50%, -50%) rotate(${angle.toFixed(1)}deg) scale(${stretchX.toFixed(3)}, ${stretchY.toFixed(3)})`;
      }

      rafId = requestAnimationFrame(tick);
    };

    canvas.addEventListener('pointermove', onMove);
    canvas.addEventListener('pointerleave', onLeave);
    rafId = requestAnimationFrame(tick);

    return () => {
      canvas.removeEventListener('pointermove', onMove);
      canvas.removeEventListener('pointerleave', onLeave);
      if (rafId) cancelAnimationFrame(rafId);
    };
  }, []);

  return (
    <div
      ref={lensRef}
      className={`rb-fluid-lens ${visible ? 'is-visible' : ''}`}
      aria-hidden="true"
    />
  );
}
