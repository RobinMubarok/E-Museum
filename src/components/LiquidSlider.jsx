import React, { useState } from 'react';

/**
 * Accessible Liquid Glass range slider with recessed glass track,
 * liquid gold/teal fill, and specular droplet thumb.
 */
export function LiquidSlider({
  min = 0,
  max = 100,
  step = 1,
  value = 0,
  onChange,
  ariaLabel,
  className = '',
  disabled = false,
  formatTooltip,
}) {
  const [dragging, setDragging] = useState(false);
  const range = max - min;
  const pct = range > 0 ? Math.max(0, Math.min(100, ((value - min) / range) * 100)) : 0;

  return (
    <div
      className={`lg-slider ${dragging ? 'is-dragging' : ''} ${disabled ? 'is-disabled' : ''} ${className}`}
      style={{ '--lg-pct': `${pct.toFixed(2)}%` }}
    >
      <div className="lg-slider__track" aria-hidden="true">
        <div className="lg-slider__fill" />
        <div className="lg-slider__thumb">
          <span className="lg-slider__thumb-glow" />
        </div>
      </div>
      {dragging && formatTooltip && (
        <div className="lg-slider__tooltip" aria-hidden="true">
          {formatTooltip(value)}
        </div>
      )}
      <input
        type="range"
        className="lg-slider__input"
        min={min}
        max={max}
        step={step}
        value={value}
        disabled={disabled}
        aria-label={ariaLabel}
        onChange={(e) => onChange?.(Number(e.target.value))}
        onPointerDown={() => setDragging(true)}
        onPointerUp={() => setDragging(false)}
        onPointerCancel={() => setDragging(false)}
        onBlur={() => setDragging(false)}
      />
    </div>
  );
}
