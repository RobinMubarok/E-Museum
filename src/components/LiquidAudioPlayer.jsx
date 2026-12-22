import React, { useEffect, useRef, useState } from 'react';
import { LiquidButton } from './LiquidSurface';
import { LiquidSlider } from './LiquidSlider';

function formatTime(sec) {
  if (!Number.isFinite(sec) || sec < 0) return '0:00';
  const m = Math.floor(sec / 60);
  const s = Math.floor(sec % 60);
  return `${m}:${String(s).padStart(2, '0')}`;
}

export function LiquidAudioPlayer({ src, label }) {
  const audioRef = useRef(null);
  const [playing, setPlaying] = useState(false);
  const [currentTime, setCurrentTime] = useState(0);
  const [duration, setDuration] = useState(0);
  const [volume, setVolume] = useState(1);
  const [muted, setMuted] = useState(false);
  const [errorMsg, setErrorMsg] = useState('');

  useEffect(() => {
    const audio = audioRef.current;
    if (!audio) return;

    const onPlay = () => setPlaying(true);
    const onPause = () => setPlaying(false);
    const onEnded = () => setPlaying(false);
    const onTimeUpdate = () => setCurrentTime(audio.currentTime || 0);
    const onLoaded = () => setDuration(audio.duration || 0);
    const onError = () => setErrorMsg('Audio gagal dimuat');

    audio.addEventListener('play', onPlay);
    audio.addEventListener('pause', onPause);
    audio.addEventListener('ended', onEnded);
    audio.addEventListener('timeupdate', onTimeUpdate);
    audio.addEventListener('loadedmetadata', onLoaded);
    audio.addEventListener('error', onError);

    return () => {
      audio.removeEventListener('play', onPlay);
      audio.removeEventListener('pause', onPause);
      audio.removeEventListener('ended', onEnded);
      audio.removeEventListener('timeupdate', onTimeUpdate);
      audio.removeEventListener('loadedmetadata', onLoaded);
      audio.removeEventListener('error', onError);
    };
  }, [src]);

  const togglePlay = () => {
    const audio = audioRef.current;
    if (!audio) return;
    if (audio.paused) {
      audio.play().catch(() => setErrorMsg('Audio tidak dapat diputar'));
    } else {
      audio.pause();
    }
  };

  const handleSeek = (pct) => {
    const audio = audioRef.current;
    if (!audio || !Number.isFinite(duration) || duration <= 0) return;
    const next = (pct / 100) * duration;
    audio.currentTime = next;
    setCurrentTime(next);
  };

  const handleVolume = (val) => {
    const audio = audioRef.current;
    setVolume(val);
    setMuted(val === 0);
    if (audio) {
      audio.volume = val;
      audio.muted = val === 0;
    }
  };

  const toggleMute = () => {
    const audio = audioRef.current;
    if (!audio) return;
    const nextMuted = !muted;
    setMuted(nextMuted);
    audio.muted = nextMuted;
  };

  const seekPct = duration > 0 ? (currentTime / duration) * 100 : 0;

  return (
    <div className="lg-player">
      <audio ref={audioRef} preload="metadata" src={src} aria-label={label} />

      <LiquidButton
        type="button"
        variant="primary"
        className="lg-player__play"
        onClick={togglePlay}
        disabled={Boolean(errorMsg)}
        aria-label={playing ? `Jeda ${label}` : `Putar ${label}`}
      >
        {playing ? (
          <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <rect x="6" y="5" width="4" height="14" rx="1.5" />
            <rect x="14" y="5" width="4" height="14" rx="1.5" />
          </svg>
        ) : (
          <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M8 5.5v13l11-6.5-11-6.5z" />
          </svg>
        )}
        <span>{playing ? 'Jeda' : 'Putar'}</span>
      </LiquidButton>

      <div className="lg-player__progress">
        <div className="lg-player__meta">
          <span className="lg-player__title-wrap">
            <span className={`lg-player__wave ${playing ? 'is-playing' : ''}`} aria-hidden="true">
              <i /><i /><i /><i />
            </span>
            <span className="lg-player__title">{label}</span>
          </span>
          <span className="lg-player__time">
            {errorMsg || `${formatTime(currentTime)} / ${formatTime(duration)}`}
          </span>
        </div>
        <LiquidSlider
          min={0}
          max={100}
          step={0.1}
          value={seekPct}
          onChange={handleSeek}
          disabled={Boolean(errorMsg) || duration <= 0}
          ariaLabel="Posisi audio"
          formatTooltip={(pct) => formatTime((pct / 100) * duration)}
        />
      </div>

      <div className="lg-player__volume">
        <LiquidButton
          type="button"
          variant="icon"
          onClick={toggleMute}
          aria-label={muted ? 'Aktifkan suara' : 'Bisukan suara'}
          title={muted ? 'Aktifkan suara' : 'Bisukan suara'}
        >
          {muted || volume === 0 ? (
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
              <path d="M11 5L6 9H2v6h4l5 4V5z" />
              <line x1="23" y1="9" x2="17" y2="15" />
              <line x1="17" y1="9" x2="23" y2="15" />
            </svg>
          ) : (
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
              <path d="M11 5L6 9H2v6h4l5 4V5z" />
              <path d="M15.54 8.46a5 5 0 0 1 0 7.07" />
              <path d="M19.07 4.93a10 10 0 0 1 0 14.14" />
            </svg>
          )}
        </LiquidButton>
        <div className="lg-player__vol-slider">
          <LiquidSlider
            min={0}
            max={1}
            step={0.05}
            value={muted ? 0 : volume}
            onChange={handleVolume}
            ariaLabel="Volume audio"
            formatTooltip={(v) => `${Math.round(v * 100)}%`}
          />
        </div>
      </div>
    </div>
  );
}
