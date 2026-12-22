import React from 'react';
import { createRoot } from 'react-dom/client';
import { LiquidNavbar } from './components/LiquidNavbar';
import { LiquidAudioPlayer } from './components/LiquidAudioPlayer';
import { LiquidPanoramaViewer } from './components/LiquidPanoramaViewer';
import { LiquidCollectionTools } from './components/LiquidCollectionTools';
import { mountGlassRefractFilter } from './components/GlassFilter';
import FluidGlass from './components/FluidGlass';

function enhanceStaticGlassControls() {
  document.querySelectorAll('.glass, .kartu-koleksi, .panel').forEach((el) => {
    if (el.dataset.lgBound) return;
    el.dataset.lgBound = '1';
    el.addEventListener('pointermove', (e) => {
      const rect = el.getBoundingClientRect();
      if (!rect.width || !rect.height) return;
      const x = Math.max(0, Math.min(100, ((e.clientX - rect.left) / rect.width) * 100));
      const y = Math.max(0, Math.min(100, ((e.clientY - rect.top) / rect.height) * 100));
      const nx = (x - 50) / 50;
      const ny = (y - 50) / 50;
      const factor = el.classList.contains('glass') ? 1 : 0.55;
      el.style.setProperty('--lg-x', `${x.toFixed(1)}%`);
      el.style.setProperty('--lg-y', `${y.toFixed(1)}%`);
      el.style.setProperty('--lg-dx', `${(nx * 4 * factor).toFixed(2)}px`);
      el.style.setProperty('--lg-dy', `${(ny * 3 * factor).toFixed(2)}px`);
      el.style.setProperty('--lg-skx', `${(nx * -1.4 * factor).toFixed(2)}deg`);
      el.style.setProperty('--lg-sky', `${(ny * 1.1 * factor).toFixed(2)}deg`);
    });
    el.addEventListener('pointerleave', () => {
      el.style.setProperty('--lg-dx', '0px');
      el.style.setProperty('--lg-dy', '0px');
      el.style.setProperty('--lg-skx', '0deg');
      el.style.setProperty('--lg-sky', '0deg');
    });
  });
}

function setupScrollReveal() {
  const targets = document.querySelectorAll('.hero .panel, .hero-ornamen, .an-divider, .bagian, .kartu-koleksi, .grid-dua > .panel');
  if (!targets.length) return;

  const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (prefersReduced || typeof IntersectionObserver === 'undefined') {
    targets.forEach((el) => el.classList.add('is-visible'));
    return;
  }

  targets.forEach((el, idx) => {
    el.classList.add('an-reveal');
    if (el.classList.contains('kartu-koleksi')) {
      el.style.setProperty('--reveal-delay', `${(idx % 6) * 70}ms`);
    }
  });

  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    },
    { threshold: 0.08, rootMargin: '0px 0px -24px 0px' }
  );

  targets.forEach((el) => observer.observe(el));
}

function mountIslands() {
  mountGlassRefractFilter();
  // 1. Right-side Liquid Glass Navbar
  const navHost = document.getElementById('react-navbar-root');
  if (navHost) {
    try {
      const payload = JSON.parse(navHost.dataset.props || '{}');
      createRoot(navHost).render(
        <LiquidNavbar
          items={payload.items || []}
          activeKey={payload.activeKey || ''}
          brand={payload.brand || {}}
        />
      );
    } catch {
      // Fallback HTML remains visible if JSON fails
    }
  }

  // 2. Liquid Glass Audio Players
  document.querySelectorAll('[data-react-audio]').forEach((host) => {
    try {
      const props = JSON.parse(host.dataset.reactAudio || '{}');
      createRoot(host).render(<LiquidAudioPlayer src={props.src} label={props.label} />);
    } catch {
      // Fallback HTML remains
    }
  });

  // 3. Liquid Glass Panorama Viewer
  document.querySelectorAll('[data-react-pano]').forEach((host) => {
    try {
      const props = JSON.parse(host.dataset.reactPano || '{}');
      createRoot(host).render(
        <LiquidPanoramaViewer
          sceneTitle={props.sceneTitle}
          panoramaUrl={props.panoramaUrl}
          hotspots={props.hotspots || []}
          activeHotspotId={props.activeHotspotId}
        />
      );
    } catch {
      // Fallback HTML remains
    }
  });

  // 4. Collection Filter & Card Density Slider
  const kolToolsHost = document.getElementById('react-koleksi-tools');
  if (kolToolsHost) {
    createRoot(kolToolsHost).render(<LiquidCollectionTools gridSelector=".grid-koleksi" />);
  }

  // 5. ReactBits FluidGlass organic blob (mounted inside .an-canvas-inner behind text)
  const canvasHost = document.querySelector('.an-canvas-inner');
  if (canvasHost) {
    let lensHost = document.getElementById('react-fluid-glass-root');
    if (!lensHost) {
      lensHost = document.createElement('div');
      lensHost.id = 'react-fluid-glass-root';
      canvasHost.prepend(lensHost);
    }
    createRoot(lensHost).render(
      <FluidGlass
        shape="lens"
        size={260}
        refraction={1}
        dispersion={0.35}
        interaction="follow"
        frost={0}
        color="#ffffff"
        tint={0}
        reflection={1}
        shadow={0.5}
        elevation={0.4}
        smoothness={0.5}
        wobble={0.5}
        spin={0.3}
        idle
        morphOnClick
        intro
      />
    );
  }

  enhanceStaticGlassControls();
  setupScrollReveal();
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', mountIslands);
} else {
  mountIslands();
}
