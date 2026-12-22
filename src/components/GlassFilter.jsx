import { useEffect } from 'react';

/**
 * ReactBits-inspired SVG Optical Refraction Filter for Liquid Glass.
 * Uses exact 0%..100% filter bounds so Chromium never clips rounded elements
 * into a rectangle on hover/transform.
 */
export function mountGlassRefractFilter() {
  if (document.getElementById('rb-glass-svg')) return;

  const svgNs = 'http://www.w3.org/2000/svg';
  const mapSvg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200">
    <defs>
      <linearGradient id="rx" x1="0%" y1="0%" x2="100%" y2="0%">
        <stop offset="0%" stop-color="#ff0000"/>
        <stop offset="50%" stop-color="#808080"/>
        <stop offset="100%" stop-color="#0000ff"/>
      </linearGradient>
      <linearGradient id="ry" x1="0%" y1="0%" x2="0%" y2="100%">
        <stop offset="0%" stop-color="#00ff00"/>
        <stop offset="50%" stop-color="#808080"/>
        <stop offset="100%" stop-color="#0000ff"/>
      </linearGradient>
    </defs>
    <rect width="200" height="200" fill="#808080"/>
    <rect width="200" height="200" fill="url(#rx)" opacity="0.55"/>
    <rect width="200" height="200" fill="url(#ry)" opacity="0.55" style="mix-blend-mode:screen"/>
    <rect x="10" y="10" width="180" height="180" rx="48" fill="#808080" opacity="0.86"/>
  </svg>`;

  const mapUri = `data:image/svg+xml;utf8,${encodeURIComponent(mapSvg)}`;

  const svg = document.createElementNS(svgNs, 'svg');
  svg.setAttribute('id', 'rb-glass-svg');
  svg.setAttribute('aria-hidden', 'true');
  svg.style.cssText = 'position:fixed;width:0;height:0;pointer-events:none;opacity:0;';

  svg.innerHTML = `
    <defs>
      <filter id="rb-glass-refract" color-interpolation-filters="sRGB" x="0%" y="0%" width="100%" height="100%">
        <feImage href="${mapUri}" result="dispMap" preserveAspectRatio="none"/>
        <feDisplacementMap in="SourceGraphic" in2="dispMap" scale="14" xChannelSelector="R" yChannelSelector="G" result="dispR"/>
        <feColorMatrix in="dispR" type="matrix" values="1 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 1 0" result="red"/>
        <feDisplacementMap in="SourceGraphic" in2="dispMap" scale="11" xChannelSelector="R" yChannelSelector="G" result="dispG"/>
        <feColorMatrix in="dispG" type="matrix" values="0 0 0 0 0  0 1 0 0 0  0 0 0 0 0  0 0 0 1 0" result="green"/>
        <feDisplacementMap in="SourceGraphic" in2="dispMap" scale="8" xChannelSelector="R" yChannelSelector="G" result="dispB"/>
        <feColorMatrix in="dispB" type="matrix" values="0 0 0 0 0  0 0 0 0 0  0 0 1 0 0  0 0 0 1 0" result="blue"/>
        <feBlend in="red" in2="green" mode="screen" result="rg"/>
        <feBlend in="rg" in2="blue" mode="screen"/>
      </filter>
    </defs>
  `;

  document.body.appendChild(svg);
}

export function GlassFilter() {
  useEffect(() => {
    mountGlassRefractFilter();
  }, []);
  return null;
}
