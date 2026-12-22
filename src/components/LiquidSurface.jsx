import React, { useRef, useState, useCallback } from 'react';

/**
 * Tracks pointer coordinates inside a liquid glass surface so the specular
 * highlight follows the cursor smoothly.
 */
export function useLiquidPointer() {
  const ref = useRef(null);
  const [coords, setCoords] = useState({ x: 50, y: 20, dx: 0, dy: 0, skx: 0, sky: 0, active: false });

  const onPointerMove = useCallback((e) => {
    const el = ref.current;
    if (!el) return;
    const rect = el.getBoundingClientRect();
    if (!rect.width || !rect.height) return;
    const x = Math.max(0, Math.min(100, ((e.clientX - rect.left) / rect.width) * 100));
    const y = Math.max(0, Math.min(100, ((e.clientY - rect.top) / rect.height) * 100));
    const nx = (x - 50) / 50;
    const ny = (y - 50) / 50;
    setCoords({
      x,
      y,
      dx: nx * 4,
      dy: ny * 3,
      skx: nx * -1.4,
      sky: ny * 1.1,
      active: true,
    });
  }, []);

  const onPointerLeave = useCallback(() => {
    setCoords((prev) => ({ ...prev, dx: 0, dy: 0, skx: 0, sky: 0, active: false }));
  }, []);

  const style = {
    '--lg-x': `${coords.x.toFixed(1)}%`,
    '--lg-y': `${coords.y.toFixed(1)}%`,
    '--lg-dx': `${coords.dx.toFixed(2)}px`,
    '--lg-dy': `${coords.dy.toFixed(2)}px`,
    '--lg-skx': `${coords.skx.toFixed(2)}deg`,
    '--lg-sky': `${coords.sky.toFixed(2)}deg`,
  };

  return { ref, style, active: coords.active, onPointerMove, onPointerLeave };
}

/**
 * Liquid Glass button / anchor component.
 */
export function LiquidButton({
  as = 'button',
  variant = 'default',
  className = '',
  children,
  ...props
}) {
  const { ref, style, active, onPointerMove, onPointerLeave } = useLiquidPointer();
  const Tag = as;
  const classes = [
    'lg-btn',
    variant === 'primary' ? 'lg-btn--primary' : '',
    variant === 'icon' ? 'lg-btn--icon' : '',
    active ? 'is-hovered' : '',
    className,
  ]
    .filter(Boolean)
    .join(' ');

  return (
    <Tag
      ref={ref}
      className={classes}
      style={style}
      onPointerMove={onPointerMove}
      onPointerLeave={onPointerLeave}
      {...props}
    >
      <span className="lg-btn__specular" aria-hidden="true" />
      <span className="lg-btn__content">{children}</span>
    </Tag>
  );
}
