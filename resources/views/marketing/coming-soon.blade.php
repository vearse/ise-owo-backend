<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Ise Owo — Coming June 1st</title>
  <link rel="icon" href="/images/favicon/favicon.ico" sizes="any" />
  <link rel="icon" type="image/png" sizes="32x32" href="/images/favicon/favicon-32x32.png" />
  <link rel="apple-touch-icon" sizes="180x180" href="/images/favicon/apple-touch-icon.png" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,700&family=DM+Sans:wght@300;400;500&display=swap"
    rel="stylesheet" />

  <style>
    :root {
      --green: #1a6b4a;
      --green-dark: #0f3d2a;
      --green-deep: #071f15;
      --green-light: #e8f5ee;
      --gold: #c9a84c;
      --gold-light: #f0d98a;
      --cream: #faf7f2;
      --muted: rgba(232, 245, 238, 0.5);
    }

    *,
    *::before,
    *::after {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    html {
      scroll-behavior: smooth;
    }

    body {
      font-family: 'DM Sans', sans-serif;
      background: var(--green-deep);
      color: var(--cream);
      min-height: 100vh;
      overflow-x: hidden;
      position: relative;
    }

    /* ── Noise texture overlay ── */
    body::before {
      content: '';
      position: fixed;
      inset: 0;
      background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)' opacity='0.035'/%3E%3C/svg%3E");
      pointer-events: none;
      z-index: 0;
      opacity: 0.6;
    }

    /* ── Background mesh ── */
    .bg-mesh {
      position: fixed;
      inset: 0;
      z-index: 0;
      overflow: hidden;
    }

    .bg-mesh::before {
      content: '';
      position: absolute;
      width: 700px;
      height: 700px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(26, 107, 74, 0.35) 0%, transparent 70%);
      top: -200px;
      left: -200px;
      animation: drift1 18s ease-in-out infinite alternate;
    }

    .bg-mesh::after {
      content: '';
      position: absolute;
      width: 500px;
      height: 500px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(201, 168, 76, 0.12) 0%, transparent 70%);
      bottom: -100px;
      right: -100px;
      animation: drift2 14s ease-in-out infinite alternate;
    }

    @keyframes drift1 {
      from {
        transform: translate(0, 0);
      }

      to {
        transform: translate(60px, 40px);
      }
    }

    @keyframes drift2 {
      from {
        transform: translate(0, 0);
      }

      to {
        transform: translate(-40px, -60px);
      }
    }

    /* ── Grid lines ── */
    .grid-lines {
      position: fixed;
      inset: 0;
      z-index: 0;
      background-image:
        linear-gradient(rgba(26, 107, 74, 0.06) 1px, transparent 1px),
        linear-gradient(90deg, rgba(26, 107, 74, 0.06) 1px, transparent 1px);
      background-size: 60px 60px;
    }

    /* ── Main layout ── */
    .page {
      position: relative;
      z-index: 1;
      min-height: 100vh;
      display: grid;
      grid-template-rows: auto 1fr auto;
      padding: 2.5rem clamp(1.5rem, 6vw, 5rem);
      max-width: 1100px;
      margin: 0 auto;
    }

    /* ── Header ── */
    header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding-bottom: 2rem;
      border-bottom: 1px solid rgba(232, 245, 238, 0.08);
      animation: fadeDown 0.8s ease both;
    }

    .logo-mark {
      display: flex;
      align-items: center;
      gap: 0.75rem;
    }

    .logo-badge {
      width: 124px;
      height: 60px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      overflow: hidden;
      background: transparent;
    }

    .logo-badge img {
      width: 100%;
      height: 100%;
      object-fit: contain;
      display: block;
    }

    .logo-text {
      font-family: 'Playfair Display', serif;
      font-weight: 700;
      font-size: 1.15rem;
      color: var(--cream);
      letter-spacing: 0.04em;
    }

    .header-pill {
      background: rgba(26, 107, 74, 0.25);
      border: 1px solid rgba(26, 107, 74, 0.4);
      color: var(--green-light);
      padding: 0.35rem 1rem;
      border-radius: 999px;
      font-size: 0.72rem;
      font-weight: 500;
      letter-spacing: 0.1em;
      text-transform: uppercase;
    }

    /* ── Hero ── */
    .hero {
      display: flex;
      flex-direction: column;
      justify-content: center;
      padding: 4rem 0 3rem;
      gap: 0;
    }

    .eyebrow {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      margin-bottom: 1.5rem;
      animation: fadeUp 0.8s 0.1s ease both;
    }

    .eyebrow-line {
      width: 32px;
      height: 1px;
      background: var(--gold);
      opacity: 0.7;
    }

    .eyebrow-text {
      font-size: 0.72rem;
      font-weight: 500;
      letter-spacing: 0.18em;
      text-transform: uppercase;
      color: var(--gold);
      opacity: 0.9;
    }

    .headline {
      font-family: 'Playfair Display', serif;
      font-weight: 900;
      font-size: clamp(3.2rem, 9vw, 7.5rem);
      line-height: 0.95;
      letter-spacing: -0.03em;
      margin-bottom: 0.15em;
      animation: fadeUp 0.8s 0.2s ease both;
    }

    .headline em {
      font-style: italic;
      color: var(--gold);
    }

    .headline-sub {
      font-family: 'Playfair Display', serif;
      font-weight: 700;
      font-style: italic;
      font-size: clamp(1.1rem, 3vw, 2rem);
      color: rgba(232, 245, 238, 0.45);
      margin-bottom: 2.5rem;
      animation: fadeUp 0.8s 0.3s ease both;
    }

    .desc {
      font-size: clamp(0.95rem, 1.8vw, 1.1rem);
      font-weight: 300;
      color: rgba(232, 245, 238, 0.65);
      line-height: 1.75;
      max-width: 500px;
      margin-bottom: 3.5rem;
      animation: fadeUp 0.8s 0.4s ease both;
    }

    .desc strong {
      color: var(--cream);
      font-weight: 500;
    }

    /* ── Countdown ── */
    .countdown-wrap {
      margin-bottom: 3.5rem;
      animation: fadeUp 0.8s 0.45s ease both;
    }

    .countdown-label {
      font-size: 0.68rem;
      letter-spacing: 0.15em;
      text-transform: uppercase;
      color: var(--muted);
      margin-bottom: 1rem;
    }

    .countdown {
      display: flex;
      gap: clamp(0.75rem, 2vw, 1.5rem);
      align-items: flex-end;
    }

    .cd-unit {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 0.4rem;
    }

    .cd-num {
      font-family: 'Playfair Display', serif;
      font-weight: 900;
      font-size: clamp(2.2rem, 6vw, 4rem);
      line-height: 1;
      color: var(--cream);
      background: rgba(26, 107, 74, 0.2);
      border: 1px solid rgba(26, 107, 74, 0.35);
      border-radius: 12px;
      width: clamp(64px, 12vw, 100px);
      text-align: center;
      padding: 0.5rem 0.25rem;
      transition: color 0.3s ease;
    }

    .cd-unit:first-child .cd-num {
      color: var(--gold-light);
    }

    .cd-lbl {
      font-size: 0.62rem;
      letter-spacing: 0.12em;
      text-transform: uppercase;
      color: var(--muted);
    }

    .cd-sep {
      font-family: 'Playfair Display', serif;
      font-size: clamp(1.8rem, 4vw, 2.8rem);
      color: rgba(26, 107, 74, 0.5);
      padding-bottom: 1.2rem;
      line-height: 1;
    }

    /* ── Actions ── */
    .actions {
      display: flex;
      flex-wrap: wrap;
      gap: 1rem;
      align-items: center;
      animation: fadeUp 0.8s 0.55s ease both;
    }

    .btn-primary {
      display: inline-flex;
      align-items: center;
      gap: 0.6rem;
      background: var(--gold);
      color: var(--green-deep);
      padding: 0.9rem 2rem;
      border-radius: 10px;
      font-family: 'DM Sans', sans-serif;
      font-weight: 500;
      font-size: 0.92rem;
      text-decoration: none;
      letter-spacing: 0.01em;
      transition: background 0.2s, transform 0.2s, box-shadow 0.2s;
      box-shadow: 0 4px 24px rgba(201, 168, 76, 0.25);
      border: none;
      cursor: pointer;
    }

    .btn-primary:hover {
      background: var(--gold-light);
      transform: translateY(-2px);
      box-shadow: 0 8px 32px rgba(201, 168, 76, 0.35);
    }

    .btn-primary svg {
      flex-shrink: 0;
    }

    .btn-ghost {
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      background: transparent;
      color: rgba(232, 245, 238, 0.6);
      padding: 0.9rem 1.5rem;
      border-radius: 10px;
      border: 1px solid rgba(232, 245, 238, 0.12);
      font-family: 'DM Sans', sans-serif;
      font-weight: 400;
      font-size: 0.88rem;
      text-decoration: none;
      transition: border-color 0.2s, color 0.2s, background 0.2s;
      cursor: pointer;
    }

    .btn-ghost:hover {
      border-color: rgba(232, 245, 238, 0.28);
      color: var(--cream);
      background: rgba(232, 245, 238, 0.04);
    }

    /* ── Email form inline ── */
    .notify-form {
      display: flex;
      gap: 0.6rem;
      flex-wrap: wrap;
      margin-top: 1.5rem;
      animation: fadeUp 0.8s 0.6s ease both;
    }

    .notify-input {
      flex: 1;
      min-width: 220px;
      max-width: 320px;
      background: rgba(26, 107, 74, 0.15);
      border: 1px solid rgba(26, 107, 74, 0.35);
      border-radius: 10px;
      padding: 0.85rem 1.2rem;
      color: var(--cream);
      font-family: 'DM Sans', sans-serif;
      font-size: 0.9rem;
      outline: none;
      transition: border-color 0.2s, background 0.2s;
    }

    .notify-input::placeholder {
      color: rgba(232, 245, 238, 0.3);
    }

    .notify-input:focus {
      border-color: var(--green);
      background: rgba(26, 107, 74, 0.22);
    }

    .notify-submit {
      background: var(--green);
      border: 1px solid rgba(26, 107, 74, 0.6);
      color: var(--cream);
      padding: 0.85rem 1.6rem;
      border-radius: 10px;
      font-family: 'DM Sans', sans-serif;
      font-size: 0.9rem;
      font-weight: 500;
      cursor: pointer;
      transition: background 0.2s, transform 0.2s;
      white-space: nowrap;
    }

    .notify-submit:hover {
      background: #22885e;
      transform: translateY(-1px);
    }

    .notify-submit:disabled {
      opacity: 0.7;
      cursor: not-allowed;
      transform: none;
    }

    /* ── Floating category chips ── */
    .chips-row {
      display: flex;
      flex-wrap: wrap;
      gap: 0.6rem;
      margin-top: 3rem;
      animation: fadeUp 0.8s 0.65s ease both;
    }

    .chip {
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
      background: rgba(26, 107, 74, 0.18);
      border: 1px solid rgba(26, 107, 74, 0.3);
      color: rgba(232, 245, 238, 0.65);
      padding: 0.35rem 0.9rem;
      border-radius: 999px;
      font-size: 0.75rem;
      font-weight: 400;
      letter-spacing: 0.02em;
      transition: background 0.2s, color 0.2s;
    }

    .chip:hover {
      background: rgba(26, 107, 74, 0.3);
      color: var(--cream);
    }

    .chip-dot {
      width: 5px;
      height: 5px;
      border-radius: 50%;
      background: var(--green);
      flex-shrink: 0;
    }

    /* ── Right side decorative panel (large screens) ── */
    @media (min-width: 860px) {
      .hero {
        flex-direction: row;
        align-items: stretch;
      }

      .hero-left {
        flex: 1;
        padding-right: 4rem;
      }

      .hero-right {
        width: 280px;
        flex-shrink: 0;
        display: flex;
        flex-direction: column;
        justify-content: center;
        gap: 1rem;
      }
    }

    @media (max-width: 859px) {
      .hero-right {
        display: none;
      }
    }

    .service-card {
      background: rgba(26, 107, 74, 0.12);
      border: 1px solid rgba(26, 107, 74, 0.25);
      border-radius: 16px;
      padding: 1.25rem;
      transition: background 0.2s, transform 0.2s;
      animation: fadeLeft 0.8s ease both;
    }

    .service-card:nth-child(1) {
      animation-delay: 0.5s;
    }

    .service-card:nth-child(2) {
      animation-delay: 0.65s;
    }

    .service-card:nth-child(3) {
      animation-delay: 0.8s;
    }

    .service-card:hover {
      background: rgba(26, 107, 74, 0.22);
      transform: translateX(-4px);
    }

    .sc-icon {
      width: 36px;
      height: 36px;
      background: rgba(26, 107, 74, 0.35);
      border-radius: 9px;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 0.75rem;
      font-size: 1.1rem;
    }

    .sc-name {
      font-size: 0.85rem;
      font-weight: 500;
      color: var(--cream);
      margin-bottom: 0.2rem;
    }

    .sc-meta {
      font-size: 0.72rem;
      color: rgba(232, 245, 238, 0.45);
    }

    .sc-price {
      font-size: 0.8rem;
      color: var(--gold);
      margin-top: 0.5rem;
      font-weight: 500;
    }

    /* ── Footer ── */
    footer {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 1rem;
      padding-top: 2rem;
      border-top: 1px solid rgba(232, 245, 238, 0.06);
      animation: fadeUp 0.8s 0.9s ease both;
    }

    .footer-left {
      font-size: 0.8rem;
      color: rgba(232, 245, 238, 0.3);
    }

    .footer-socials {
      display: flex;
      gap: 1rem;
    }

    .footer-socials a {
      color: rgba(232, 245, 238, 0.35);
      font-size: 0.78rem;
      text-decoration: none;
      letter-spacing: 0.05em;
      transition: color 0.2s;
    }

    .footer-socials a:hover {
      color: var(--gold);
    }

    /* ── Success state ── */
    .notify-success {
      display: none;
      align-items: center;
      gap: 0.6rem;
      background: rgba(26, 107, 74, 0.22);
      border: 1px solid rgba(26, 107, 74, 0.4);
      border-radius: 10px;
      padding: 0.85rem 1.2rem;
      font-size: 0.88rem;
      color: var(--green-light);
      margin-top: 1.5rem;
      animation: fadeUp 0.4s ease both;
    }

    .notify-success.show {
      display: flex;
    }

    .notify-error {
      display: none;
      align-items: center;
      gap: 0.6rem;
      background: rgba(220, 38, 38, 0.12);
      border: 1px solid rgba(220, 38, 38, 0.4);
      border-radius: 10px;
      padding: 0.85rem 1.2rem;
      font-size: 0.88rem;
      color: #fecaca;
      margin-top: 1rem;
      animation: fadeUp 0.4s ease both;
    }

    .notify-error.show {
      display: flex;
    }

    .whatsapp-cta {
      margin-top: 1.75rem;
      padding: 1.1rem 1.25rem;
      border-radius: 12px;
      background: rgba(26, 107, 74, 0.18);
      border: 1px solid rgba(26, 107, 74, 0.35);
      animation: fadeUp 0.8s 0.62s ease both;
    }

    .whatsapp-cta .whatsapp-lead {
      font-size: 1rem;
      color: var(--cream);
      margin-bottom: 0.65rem;
      line-height: 1.45;
    }

    .whatsapp-cta .whatsapp-lead strong {
      font-weight: 700;
    }

    .whatsapp-cta .whatsapp-line {
      font-size: 0.92rem;
      color: rgba(232, 245, 238, 0.85);
      line-height: 1.55;
    }

    .whatsapp-cta .whatsapp-line strong {
      font-weight: 700;
      color: var(--cream);
    }

    .whatsapp-cta a {
      color: var(--gold-light);
      font-weight: 600;
      text-decoration: underline;
      text-underline-offset: 3px;
    }

    .whatsapp-cta a:hover {
      color: var(--gold);
    }

    .whatsapp-cta .whatsapp-join-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      margin-top: 1rem;
      padding: 0.65rem 1.35rem;
      border-radius: 999px;
      background: var(--gold);
      color: var(--green-deep) !important;
      font-weight: 700;
      text-decoration: none !important;
      font-size: 0.95rem;
      transition: background 0.2s ease, transform 0.15s ease;
    }

    .whatsapp-cta .whatsapp-join-btn:hover {
      background: var(--gold-light);
      color: var(--green-deep) !important;
      transform: translateY(-1px);
    }

    /* ── Animations ── */
    @keyframes fadeUp {
      from {
        opacity: 0;
        transform: translateY(24px);
      }

      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    @keyframes fadeDown {
      from {
        opacity: 0;
        transform: translateY(-16px);
      }

      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    @keyframes fadeLeft {
      from {
        opacity: 0;
        transform: translateX(24px);
      }

      to {
        opacity: 1;
        transform: translateX(0);
      }
    }

    /* ── Responsive ── */
    @media (max-width: 480px) {
      .countdown {
        gap: 0.5rem;
      }

      .cd-sep {
        display: none;
      }

      .actions {
        flex-direction: column;
        align-items: flex-start;
      }

      .btn-primary,
      .btn-ghost {
        width: 100%;
        justify-content: center;
      }
    }
  </style>
</head>

<body>

  <div class="bg-mesh"></div>
  <div class="grid-lines"></div>

  <div class="page">

    <!-- Header -->
    <header>
      <div class="logo-mark">
        <div class="logo-badge">
          <img src="/icon.png" alt="Ise Owo" width="44" height="44" />
        </div>
        <span class="logo-text">Ise Owo</span>
      </div>
      <div class="header-pill">Lagos, Nigeria</div>
    </header>

    <!-- Hero -->
    <main class="hero">

      <div class="hero-left" style="width: 110%;">
        <div class="eyebrow">
          <div class="eyebrow-line"></div>
          <span class="eyebrow-text">Launching June 1st, 2026</span>
        </div>

        <h1 class="headline">
          Skilled
          <em>Hands</em><br>
          for Your
          Home.
        </h1>

        <p class="headline-sub">Ise Owo — The Artisan</p>

        <p class="desc">
          Nigeria's most  home services marketplace.<br>
          <strong>Verified artisans</strong> for cleaning, electrical, plumbing,
          cooking, carpentry and more — booked in minutes,
          delivered to your door.
        </p>

        <!-- Countdown -->
        <div class="countdown-wrap">
          <p class="countdown-label">Launching in</p>
          <div class="countdown">
            <div class="cd-unit">
              <div class="cd-num" id="cd-days">--</div>
              <span class="cd-lbl">Days</span>
            </div>
            <span class="cd-sep">:</span>
            <div class="cd-unit">
              <div class="cd-num" id="cd-hours">--</div>
              <span class="cd-lbl">Hours</span>
            </div>
            <span class="cd-sep">:</span>
            <div class="cd-unit">
              <div class="cd-num" id="cd-mins">--</div>
              <span class="cd-lbl">Mins</span>
            </div>
            <span class="cd-sep">:</span>
            <div class="cd-unit">
              <div class="cd-num" id="cd-secs">--</div>
              <span class="cd-lbl">Secs</span>
            </div>
          </div>
        </div>

        <!-- Notify form -->
        <div class="notify-form" id="notify-form">
          <input class="notify-input" type="email" id="email-input" placeholder="Enter your email for early access"
            autocomplete="email" />
          <button class="notify-submit" id="notify-submit-btn" type="button" onclick="handleNotify()">
            Notify Me
          </button>
        </div>
        <div class="notify-success" id="notify-success">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
            stroke-linecap="round" stroke-linejoin="round">
            <polyline points="20 6 9 17 4 12" />
          </svg>
          You're on the list. We'll reach you on {{ $launchLabel }}. 🎉
        </div>
        <div class="notify-error" id="notify-error"></div>

        <div class="whatsapp-cta" id="whatsapp-cta">
          <p class="whatsapp-lead"><strong>Join the Artisan community on WhatsApp</strong></p>
          <p class="whatsapp-line">Get updates, tips, and early access — open the group in one tap.</p>
          <a class="whatsapp-join-btn" href="https://chat.whatsapp.com/C8laUBPEI8hJeOG8V3aFCq" target="_blank" rel="noopener noreferrer">Click to join</a>
        </div>

        <!-- Service chips -->
        <div class="chips-row">
          <span class="chip"><span class="chip-dot"></span>Cleaning</span>
          <span class="chip"><span class="chip-dot"></span>Electrical</span>
          <span class="chip"><span class="chip-dot"></span>Plumbing</span>
          <span class="chip"><span class="chip-dot"></span>Cooking</span>
          <span class="chip"><span class="chip-dot"></span>Carpentry</span>
          <span class="chip"><span class="chip-dot"></span>AC Repair</span>
          <span class="chip"><span class="chip-dot"></span>Painting</span>
          <span class="chip"><span class="chip-dot"></span>+ more</span>
        </div>
      </div>

      <!-- Right decorative panel -->
      <div class="hero-right">

        <div class="service-card">
          <div class="sc-icon">🔌</div>
          <div class="sc-name">Electrical</div>
          <div class="sc-meta">Wiring · Installation · Repairs</div>
          <div class="sc-price">from ₦2,500</div>
        </div>

        <div class="service-card">
          <div class="sc-icon">🚿</div>
          <div class="sc-name">Plumbing</div>
          <div class="sc-meta">Pipe repairs · Installations</div>
          <div class="sc-price">from ₦2,000</div>
        </div>

        <div class="service-card">
          <div class="sc-icon">🧹</div>
          <div class="sc-name">Cleaning</div>
          <div class="sc-meta">Home · Office · Deep clean</div>
          <div class="sc-price">from ₦1,500</div>
        </div>

      </div>
    </main>

    <!-- Footer -->
    <footer>
      <div class="footer-left">© 2026 Ise Owo Technologies Ltd · All rights reserved</div>
      <div class="footer-socials">
        <a href="https://web.facebook.com/profile.php?id=61590699652299" target="_blank" rel="noopener noreferrer">Facebook</a>
        <a href="https://www.instagram.com/iseowoapp" target="_blank" rel="noopener noreferrer">Instagram</a>
        <a href="https://www.tiktok.com/@iseowoapp" target="_blank" rel="noopener noreferrer">TikTok</a>
        <a href="https://x.com/iseowoapp" target="_blank" rel="noopener noreferrer">X</a>
      </div>
    </footer>

  </div>

  <script>
    // Countdown to June 1 2026
    function updateCountdown() {
      const target = new Date(@json($launchAtIso));
      const now = new Date();
      const diff = target - now;

      if (diff <= 0) {
        document.getElementById('cd-days').textContent = '00';
        document.getElementById('cd-hours').textContent = '00';
        document.getElementById('cd-mins').textContent = '00';
        document.getElementById('cd-secs').textContent = '00';
        return;
      }

      const days = Math.floor(diff / (1000 * 60 * 60 * 24));
      const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
      const mins = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
      const secs = Math.floor((diff % (1000 * 60)) / 1000);

      document.getElementById('cd-days').textContent = String(days).padStart(2, '0');
      document.getElementById('cd-hours').textContent = String(hours).padStart(2, '0');
      document.getElementById('cd-mins').textContent = String(mins).padStart(2, '0');
      document.getElementById('cd-secs').textContent = String(secs).padStart(2, '0');
    }

    updateCountdown();
    setInterval(updateCountdown, 1000);

    // Notify form
    async function handleNotify() {
      const input = document.getElementById('email-input');
      const button = document.getElementById('notify-submit-btn');
      const form = document.getElementById('notify-form');
      const success = document.getElementById('notify-success');
      const error = document.getElementById('notify-error');
      const val = input.value.trim();
      const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

      error.classList.remove('show');
      error.textContent = '';

      if (!re.test(val)) {
        input.style.borderColor = '#dc2626';
        input.focus();
        setTimeout(() => { input.style.borderColor = ''; }, 1500);
        return;
      }

      button.disabled = true;
      button.textContent = 'Joining...';

      try {
        const response = await fetch('https://formspree.io/f/xykoydpl', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
          },
          body: JSON.stringify({
            email: val,
            source: 'coming-soon-page'
          })
        });

        if (!response.ok) {
          throw new Error('Failed to submit waitlist form');
        }

        form.style.display = 'none';
        success.classList.add('show');
      } catch (err) {
        error.textContent = 'We could not submit right now. Please try again in a moment.';
        error.classList.add('show');
      } finally {
        button.disabled = false;
        button.textContent = 'Notify Me';
      }
    }

    // Allow Enter key on email input
    document.getElementById('email-input').addEventListener('keydown', function (e) {
      if (e.key === 'Enter') handleNotify();
    });
  </script>
</body>

</html>