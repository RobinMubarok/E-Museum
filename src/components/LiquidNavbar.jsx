import React, { useEffect, useState } from 'react';
import { LiquidButton } from './LiquidSurface';

/**
 * Left-hand Editorial Museum Navigation Sidebar (desktop)
 * and Liquid Glass slide-over drawer (mobile).
 */
export function LiquidNavbar({ items = [], activeKey = '', brand = {} }) {
  const [drawerOpen, setDrawerOpen] = useState(false);

  useEffect(() => {
    const onKey = (e) => {
      if (e.key === 'Escape') setDrawerOpen(false);
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, []);

  useEffect(() => {
    document.body.classList.toggle('nav-drawer-open', drawerOpen);
    return () => document.body.classList.remove('nav-drawer-open');
  }, [drawerOpen]);

  return (
    <>
      {/* Mobile / Tablet Top Bar */}
      <div className="an-mobile-bar">
        <a className="brand" href={brand.homeUrl || 'index.php'}>
          <svg className="brand-tanda" viewBox="0 0 40 40" width="34" height="34" aria-hidden="true">
            <path d="M20 4 C10 4 6 14 8 22 C10 30 16 34 20 36 C24 34 30 30 32 22 C34 14 30 4 20 4 Z" fill="none" stroke="currentColor" strokeWidth="2" />
            <path d="M14 24 C18 20 20 26 24 20 C26 17 28 16 30 17" fill="none" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" />
          </svg>
          <span className="brand-teks">{brand.name || 'Museum Wayang Banyumas'}</span>
        </a>

        <LiquidButton
          type="button"
          className="an-mobile-toggle"
          aria-expanded={drawerOpen}
          aria-controls="nav-kanan-rail"
          onClick={() => setDrawerOpen((v) => !v)}
        >
          <span>{drawerOpen ? 'Tutup' : 'Menu'}</span>
        </LiquidButton>
      </div>

      {/* Backdrop for mobile drawer */}
      {drawerOpen && (
        <div
          className="an-nav-backdrop"
          aria-hidden="true"
          onClick={() => setDrawerOpen(false)}
        />
      )}

      {/* Left-Hand Editorial Museum Sidebar */}
      <aside
        id="nav-kanan-rail"
        className={`an-right-nav ${drawerOpen ? 'is-open' : ''}`}
        aria-label="Navigasi utama"
      >
        <a className="an-right-nav__brand" href={brand.homeUrl || 'index.php'}>
          <span className="an-right-nav__crest" aria-hidden="true">
            <svg viewBox="0 0 40 40" width="32" height="32">
              <path d="M20 4 C10 4 6 14 8 22 C10 30 16 34 20 36 C24 34 30 30 32 22 C34 14 30 4 20 4 Z" fill="none" stroke="currentColor" strokeWidth="2" />
              <path d="M14 24 C18 20 20 26 24 20 C26 17 28 16 30 17" fill="none" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" />
            </svg>
          </span>
          <span className="an-right-nav__title">{brand.name || 'Museum Wayang Banyumas'}</span>
        </a>

        <p className="an-right-nav__desc">
          Museum wayang gaya Banyumasan dan wahana tur virtual 360 derajat.
        </p>

        <nav className="an-right-nav__menu" aria-label="Menu situs">
          <ul>
            {items.map((item) => {
              const isActive = item.key === activeKey;
              return (
                <li key={item.key}>
                  <a
                    href={item.href}
                    className={`an-nav-link ${isActive ? 'is-active' : ''}`}
                    aria-current={isActive ? 'page' : undefined}
                    onClick={() => setDrawerOpen(false)}
                  >
                    {item.label}
                  </a>
                </li>
              );
            })}
          </ul>
        </nav>

        <div className="an-right-nav__footer">
          <p className="an-right-nav__meta-label">Pengelola</p>
          <a className="an-right-nav__admin" href={brand.adminUrl || 'admin/login.php'}>
            Masuk pengelola
          </a>
        </div>
      </aside>
    </>
  );
}
