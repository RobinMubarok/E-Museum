import React, { useEffect, useState } from 'react';
import { LiquidButton } from './LiquidSurface';
import { LiquidSlider } from './LiquidSlider';

/**
 * Interactive Liquid Glass filter bar + card-size slider for the collection grid.
 */
export function LiquidCollectionTools({ gridSelector = '.grid-koleksi' }) {
  const [query, setQuery] = useState('');
  const [cardWidth, setCardWidth] = useState(250);
  const [matchCount, setMatchCount] = useState(null);

  useEffect(() => {
    const grid = document.querySelector(gridSelector);
    if (!grid) return;
    grid.style.setProperty('--kol-min', `${cardWidth}px`);
  }, [cardWidth, gridSelector]);

  useEffect(() => {
    const grid = document.querySelector(gridSelector);
    if (!grid) return;
    const items = Array.from(grid.children);
    const q = query.trim().toLowerCase();
    let visible = 0;

    items.forEach((li) => {
      const text = li.textContent?.toLowerCase() || '';
      const show = !q || text.includes(q);
      li.style.display = show ? '' : 'none';
      if (show) visible += 1;
    });

    setMatchCount(visible);
  }, [query, gridSelector]);

  return (
    <div className="lg-kol-tools" role="region" aria-label="Pengaturan tampilan koleksi">
      <div className="lg-kol-tools__search">
        <label htmlFor="lg-kol-search" className="sr-only">Cari koleksi</label>
        <input
          id="lg-kol-search"
          type="search"
          className="lg-input"
          placeholder="Cari judul atau jenis wayang..."
          value={query}
          onChange={(e) => setQuery(e.target.value)}
        />
        {query && (
          <LiquidButton
            type="button"
            variant="icon"
            onClick={() => setQuery('')}
            aria-label="Hapus pencarian"
          >
            ✕
          </LiquidButton>
        )}
      </div>

      <div className="lg-kol-tools__density">
        <span className="lg-kol-tools__label">Ukuran Kartu</span>
        <LiquidSlider
          min={200}
          max={340}
          step={10}
          value={cardWidth}
          onChange={setCardWidth}
          ariaLabel="Ukuran kartu koleksi"
          formatTooltip={(v) => `${v}px`}
        />
      </div>

      {matchCount !== null && (
        <span className="lg-kol-tools__count" aria-live="polite">
          {matchCount} koleksi
        </span>
      )}
    </div>
  );
}
