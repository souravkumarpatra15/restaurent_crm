<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="google-site-verification" content="8CkCPZqOWCLBKsqUu2oyl7h_WrFUygeQFetIQgXEeNc" />

  <link rel="icon" href="<?= base_url('images/favicon.ico') ?>" sizes="any">
  <link rel="icon" type="image/png" sizes="16x16" href="<?= base_url('images/favicon-16x16.png') ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= base_url('images/favicon-32x32.png') ?>">
  <link rel="apple-touch-icon" href="<?= base_url('images/apple-touch-icon.png') ?>">
  <meta name="theme-color" content="#0B1E3D">


  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@graph": [
      {
        "@type": "WebSite",
        "@id": "https://www.dinovix.ngwebd.com/#website",
        "url": "https://www.dinovix.ngwebd.com/",
        "name": "DinoviX",
        "description": "Restaurant Management and POS Software",
        "publisher": {
          "@id": "https://www.dinovix.ngwebd.com/#organization"
        },
        "inLanguage": "en-IN"
      },
      {
        "@type": "Organization",
        "@id": "https://www.dinovix.ngwebd.com/#organization",
        "name": "NGWebD Digital Solutions",
        "url": "https://ngwebd.com/"
      }
    ]
  }
  </script>


  <title>Restaurant Management &amp; POS Software in India | DinoviX</title>
  <meta name="description"
        content="Manage your restaurant with DinoviX restaurant software. Get POS billing, QR ordering, KOT, kitchen display, takeaway, delivery and multi-branch management in one platform.">
  <meta name="robots" content="index, follow">
  <link rel="canonical" href="<?= esc(base_url('/'), 'attr') ?>">
  <!-- Open Graph: Facebook, WhatsApp and social sharing -->
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="DinoviX">
  <meta property="og:title" content="DinoviX - Restaurant Management &amp; POS Software">
  <meta property="og:description"
        content="Manage POS billing, QR ordering, kitchen orders, takeaway, delivery and restaurant operations with DinoviX.">
  <meta property="og:url" content="<?= esc(base_url('/'), 'attr') ?>">
  <meta property="og:image" content="<?= esc(base_url('images/restaurant-dining.jpg'), 'attr') ?>">

  <!-- Twitter / X -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="DinoviX - Restaurant Management Software">
  <meta name="twitter:description"
        content="Smart POS, QR ordering, KOT, kitchen display and restaurant management software.">
  <meta name="twitter:image" content="<?= esc(base_url('images/restaurant-dining.jpg'), 'attr') ?>">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Instrument+Sans:wght@400;500;600;700&family=Courier+Prime:wght@400;700&display=swap" rel="stylesheet">
  <script>
    document.documentElement.classList.add('js')
  </script>
  <style>
    *,
    *::before,
    *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0
    }

    :root {
      color-scheme: dark;
      --ink: #EAF0FA;
      --ink-2: #A9B7D0;
      --ink-3: #7F8EA8;
      --paper: #07142B;
      --white: #0F2240;
      --line: rgba(255, 255, 255, .1);
      --navy: #0B1B37;
      --navy-2: #14305C;
      --fire: #FF5A00;
      --fire-d: #FF7A2E;
      --fire-soft: rgba(255, 90, 0, .16);
      --leaf: #4ADE80;
      --leaf-soft: rgba(74, 222, 128, .14);
      --amber: #F5B33D;
      --head: 'Bricolage Grotesque', system-ui, sans-serif;
      --body: 'Instrument Sans', system-ui, sans-serif;
      --slip: 'Courier Prime', ui-monospace, monospace;
      --max: 1160px;
    }

    html {
      scroll-behavior: smooth
    }

    body {
      background: var(--paper);
      color: var(--ink);
      font: 400 16px/1.6 var(--body);
      -webkit-font-smoothing: antialiased
    }

    a {
      color: inherit;
      text-decoration: none
    }

    img {
      max-width: 100%;
      display: block
    }

    :focus-visible {
      outline: 3px solid var(--fire);
      outline-offset: 3px;
      border-radius: 4px
    }

    .wrap {
      max-width: var(--max);
      margin: 0 auto;
      padding: 0 1.5rem
    }

    section {
      padding: 5.5rem 0
    }

    h1,
    h2,
    h3 {
      font-family: var(--head);
      letter-spacing: -.03em;
      line-height: 1.05
    }

    h2 {
      font-size: clamp(2rem, 4vw, 3.1rem);
      font-weight: 800;
      margin-bottom: 1rem
    }

    .lead {
      color: var(--ink-2);
      max-width: 54ch;
      font-size: 1.05rem
    }

    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: .5rem;
      font: 600 .95rem var(--body);
      padding: .85rem 1.5rem;
      border-radius: 999px;
      border: 2px solid transparent;
      cursor: pointer;
      transition: background .2s, color .2s, border-color .2s
    }

    .btn-fire {
      background: var(--fire);
      color: #fff
    }

    .btn-fire:hover {
      background: var(--fire-d)
    }

    .btn-line {
      border-color: var(--ink);
      color: var(--ink)
    }

    .btn-line:hover {
      background: var(--ink);
      color: #07142B
    }

    .on-dark .btn-line {
      border-color: #fff;
      color: #fff
    }

    .on-dark .btn-line:hover {
      background: #fff;
      color: #07142B
    }

    /* header */
    header {
      position: sticky;
      top: 0;
      z-index: 50;
      background: rgba(7, 20, 43, .88);
      backdrop-filter: blur(12px);
      border-bottom: 1px solid var(--line)
    }

    .bar {
      display: flex;
      align-items: center;
      gap: 2rem;
      height: 68px
    }

    .bar img {
      width: 112px
    }

    .menu {
      display: flex;
      gap: 1.8rem;
      margin-left: auto;
      align-items: center;
      font-weight: 500;
      font-size: .93rem;
      color: var(--ink-2)
    }

    .menu a:hover {
      color: var(--fire)
    }

    .menu .btn {
      padding: .55rem 1.2rem;
      font-size: .88rem;
      color: #fff
    }

    .burger {
      display: none;
      margin-left: auto;
      background: none;
      border: 2px solid var(--ink);
      border-radius: 10px;
      padding: .35rem .7rem;
      font: 600 .85rem var(--body);
      cursor: pointer
    }

    /* hero */
    .hero {
      padding: 4.5rem 0 5rem;
      background: radial-gradient(ellipse 60% 70% at 10% 0%, rgba(255, 90, 0, .14), transparent 65%)
    }

    .hero-grid {
      display: grid;
      grid-template-columns: 1.05fr 1fr;
      gap: 3.5rem;
      align-items: center
    }

    .hero h1 {
      font-size: clamp(2.8rem, 6vw, 5rem);
      font-weight: 800;
      margin-bottom: 1.3rem
    }

    .hero .lead {
      margin-bottom: 1.8rem
    }

    .cta-row {
      display: flex;
      gap: .8rem;
      flex-wrap: wrap;
      margin-bottom: 1.6rem
    }

    .checks {
      display: flex;
      gap: 1.4rem;
      flex-wrap: wrap;
      font-size: .88rem;
      color: var(--ink-2);
      list-style: none
    }

    .checks li::before {
      content: '✓ ';
      color: var(--leaf);
      font-weight: 700
    }

    .stage {
      position: relative;
      min-height: 520px;
      border-radius: 28px;
      overflow: hidden;
      background: var(--navy)
    }

    .stage::before {
      content: '';
      position: absolute;
      inset: -7%;
      background: url('<?= base_url('images/restaurant-dining.jpg') ?>') center/cover;
      animation: kb 20s ease-in-out infinite alternate
    }

    .stage::after {
      content: '';
      position: absolute;
      inset: 0;
      background: linear-gradient(180deg, rgba(11, 30, 61, .15), rgba(11, 30, 61, .78))
    }

    .rail {
      position: absolute;
      z-index: 2;
      left: 1.2rem;
      right: 1.2rem;
      bottom: 1.2rem;
      display: flex;
      gap: .8rem;
      align-items: flex-end
    }

    .slip {
      flex: 1;
      min-width: 0;
      background: #FFFDF6;
      color: #222;
      font: 400 .78rem/1.5 var(--slip);
      padding: .9rem .9rem 1.1rem;
      border-radius: 4px 4px 0 0;
      box-shadow: 0 14px 30px rgba(0, 0, 0, .35);
      position: relative;
      animation: feed .5s ease-out
    }

    .slip::after {
      content: '';
      position: absolute;
      left: 0;
      right: 0;
      bottom: -7px;
      height: 8px;
      background: linear-gradient(-45deg, transparent 5px, #FFFDF6 0) 0 0/10px 8px, linear-gradient(45deg, transparent 5px, #FFFDF6 0) 0 0/10px 8px;
      background-repeat: repeat-x
    }

    .slip b {
      display: flex;
      justify-content: space-between;
      font-weight: 700;
      border-bottom: 1px dashed #999;
      padding-bottom: .35rem;
      margin-bottom: .35rem
    }

    .slip .t {
      color: var(--fire-d)
    }

    .slip em {
      display: block;
      margin-top: .4rem;
      font-style: normal;
      font-weight: 700;
      font-size: .7rem;
      color: var(--leaf)
    }

    @keyframes feed {
      from {
        transform: translateY(-24px);
        opacity: 0
      }

      to {
        transform: none;
        opacity: 1
      }
    }

    .chip {
      position: absolute;
      z-index: 2;
      top: 1.2rem;
      left: 1.2rem;
      background: rgba(7, 20, 43, .85);
      backdrop-filter: blur(12px);
      border: 1px solid rgba(255, 255, 255, .14);
      color: #fff;
      border-radius: 14px;
      padding: .7rem 1rem;
      box-shadow: 0 10px 26px rgba(0, 0, 0, .35)
    }

    .chip small {
      display: block;
      font-size: .72rem;
      color: #A9B7D0
    }

    .chip strong {
      font: 800 1.5rem var(--head);
      letter-spacing: -.02em
    }

    .chip span {
      font-size: .78rem;
      color: var(--leaf);
      font-weight: 600
    }

    /* numbers */
    .numbers {
      background: var(--navy);
      color: #fff;
      padding: 2.6rem 0;
      border-block: 1px solid var(--line)
    }

    .numbers .wrap {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 1.5rem
    }

    .numbers strong {
      display: block;
      font: 800 2.4rem var(--head);
      letter-spacing: -.03em;
      line-height: 1
    }

    .numbers span {
      font-size: .85rem;
      color: #A9B7D0
    }

    /* features */
    .photos {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 1rem;
      margin: 2.8rem 0
    }

    .photos img {
      height: 220px;
      width: 100%;
      object-fit: cover;
      border-radius: 18px
    }

    .photos img:nth-child(2) {
      border-radius: 90px 90px 18px 18px
    }

    .rows {
      border-top: 2px solid var(--ink)
    }

    .row {
      display: grid;
      grid-template-columns: 3rem 1fr 1.1fr;
      gap: 1.5rem;
      padding: 1.5rem 0;
      border-bottom: 1px solid var(--line);
      align-items: start
    }

    .row .ic {
      font-size: 1.6rem;
      line-height: 1
    }

    .row h3 {
      font-size: 1.25rem;
      font-weight: 700;
      margin-bottom: .3rem
    }

    .row p {
      color: var(--ink-2);
      font-size: .95rem
    }

    .row ul {
      list-style: none;
      font-size: .9rem;
      color: var(--ink-2)
    }

    .row li {
      padding: .15rem 0 .15rem 1.2rem;
      position: relative
    }

    .row li::before {
      content: '';
      position: absolute;
      left: 0;
      top: .7rem;
      width: .55rem;
      height: 2px;
      background: var(--fire)
    }

    .tag {
      display: inline-block;
      margin-left: .5rem;
      font: 600 .72rem var(--body);
      background: var(--fire-soft);
      color: var(--fire-d);
      padding: .15rem .6rem;
      border-radius: 999px;
      vertical-align: middle
    }

    /* showcase */
    .show {
      display: grid;
      grid-template-columns: 1fr 1.1fr;
      gap: 4rem;
      align-items: center
    }

    .show.flip {
      grid-template-columns: 1.1fr 1fr
    }

    .steps {
      list-style: none;
      margin-top: 1.8rem;
      display: grid;
      gap: 1.1rem;
      counter-reset: s
    }

    .steps li {
      counter-increment: s;
      display: grid;
      grid-template-columns: 2.2rem 1fr;
      gap: .9rem
    }

    .steps li::before {
      content: counter(s);
      width: 2.2rem;
      height: 2.2rem;
      border-radius: 50%;
      background: var(--fire);
      color: #fff;
      font: 700 .9rem var(--head);
      display: grid;
      place-items: center
    }

    .steps b {
      display: block;
      font-weight: 600
    }

    .steps span {
      font-size: .92rem;
      color: var(--ink-2)
    }

    .dark {
      background: var(--navy);
      color: #fff
    }

    .dark .lead,
    .dark .steps span {
      color: #B9C6DE
    }

    .phone {
      width: 260px;
      margin: 0 auto;
      background: #0F2240;
      color: var(--ink);
      border: 8px solid #26385C;
      border-radius: 36px;
      padding: 1rem;
      box-shadow: 0 30px 60px rgba(0, 0, 0, .45)
    }

    .phone h4 {
      font: 800 1rem var(--head)
    }

    .phone .tb {
      display: inline-block;
      background: var(--fire);
      color: #fff;
      font-size: .7rem;
      font-weight: 700;
      padding: .1rem .6rem;
      border-radius: 999px;
      margin: .2rem 0 .8rem
    }

    .mi {
      display: flex;
      align-items: center;
      gap: .6rem;
      border: 1px solid var(--line);
      border-radius: 12px;
      padding: .6rem;
      margin-bottom: .5rem;
      font-size: .82rem
    }

    .mi b {
      display: block
    }

    .mi small {
      color: var(--fire-d);
      font-weight: 600
    }

    .mi i {
      margin-left: auto;
      font-style: normal;
      width: 26px;
      height: 26px;
      border-radius: 50%;
      background: var(--fire);
      color: #fff;
      display: grid;
      place-items: center;
      border: 0;
      cursor: pointer;
      font-weight: 700
    }

    .mi i.on {
      background: var(--leaf)
    }

    .fab {
      margin-top: .8rem;
      background: #1B2F55;
      color: #fff;
      border-radius: 999px;
      padding: .65rem 1rem;
      display: flex;
      justify-content: space-between;
      font-size: .8rem;
      font-weight: 600
    }

    .kds {
      background: var(--white);
      color: var(--ink);
      border-radius: 22px;
      padding: 1.1rem;
      border: 1px solid var(--line);
      box-shadow: 0 30px 60px rgba(0, 0, 0, .4)
    }

    .kds-top {
      display: flex;
      justify-content: space-between;
      font: 700 .85rem var(--slip);
      margin-bottom: .8rem
    }

    .kds-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: .7rem
    }

    .kot {
      border-radius: 12px;
      padding: .8rem;
      background: rgba(255, 255, 255, .05);
      border-top: 6px solid var(--leaf);
      font: 400 .82rem/1.5 var(--slip)
    }

    .kot.warn {
      border-color: #E8A200
    }

    .kot.late {
      border-color: #F04438
    }

    .kot b {
      display: flex;
      justify-content: space-between
    }

    .kot.late .tm {
      color: #FF6B5E
    }

    .map {
      background: var(--white);
      border: 1px solid var(--line);
      border-radius: 22px;
      padding: 1rem;
      box-shadow: 0 30px 60px rgba(0, 0, 0, .4);
      position: relative
    }

    .map svg {
      width: 100%;
      height: auto;
      display: block
    }

    .map .eta {
      position: absolute;
      right: 1.2rem;
      bottom: 1.2rem;
      background: var(--leaf-soft);
      color: var(--leaf);
      font-weight: 700;
      font-size: .8rem;
      padding: .35rem .8rem;
      border-radius: 999px
    }

    /* how */
    .how {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 2.5rem;
      margin-top: 3rem
    }

    .how div {
      position: relative;
      padding-top: 1.2rem
    }

    .how span {
      font: 800 .9rem var(--head);
      color: var(--fire)
    }

    .how h3 {
      font-size: 1.3rem;
      margin: .3rem 0 .5rem;
      font-weight: 700
    }

    .how p {
      color: var(--ink-2);
      font-size: .95rem
    }

    /* pricing */
    .plans {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 1.2rem;
      margin-top: 3rem;
      align-items: stretch
    }

    .plan {
      background: var(--white);
      border: 1px solid var(--line);
      border-radius: 22px;
      padding: 1.8rem;
      display: flex;
      flex-direction: column;
      position: relative
    }

    .plan.pop {
      background: linear-gradient(160deg, #14305C, #0F2240);
      color: #fff;
      border-color: var(--fire)
    }

    .plan .badge {
      position: absolute;
      top: -.8rem;
      left: 1.8rem;
      background: var(--fire);
      color: #fff;
      font: 700 .75rem var(--body);
      padding: .25rem .8rem;
      border-radius: 999px
    }

    .plan h3 {
      font-size: 1.2rem;
      font-weight: 700
    }

    .plan .p {
      font: 800 3rem var(--head);
      letter-spacing: -.04em;
      line-height: 1;
      margin: .8rem 0 .2rem
    }

    .plan .p sup {
      font-size: 1.2rem;
      vertical-align: top;
      margin-right: .1rem
    }

    .plan .p small {
      font: 500 .9rem var(--body);
      color: var(--ink-3);
      letter-spacing: 0
    }

    .plan.pop .p small,
    .plan.pop .d {
      color: #B9C6DE
    }

    .plan .y {
      color: var(--leaf);
      font-weight: 600;
      font-size: .85rem
    }

    .plan.pop .y {
      color: #4ADE80
    }

    .plan .d {
      color: var(--ink-2);
      font-size: .9rem;
      margin: 1rem 0;
      padding-bottom: 1rem;
      border-bottom: 1px solid var(--line)
    }

    .plan.pop .d {
      border-color: rgba(255, 255, 255, .18)
    }

    .plan ul {
      list-style: none;
      display: grid;
      gap: .5rem;
      margin-bottom: 1.6rem;
      font-size: .92rem;
      flex: 1
    }

    .plan li::before {
      content: '✓ ';
      color: var(--leaf);
      font-weight: 700
    }

    .plan li.no {
      color: var(--ink-3);
      text-decoration: line-through
    }

    .plan li.no::before {
      content: '– ';
      color: var(--ink-3)
    }

    .plan.pop li::before {
      color: #4ADE80
    }

    .note {
      margin-top: 1.6rem;
      color: var(--ink-2);
      font-size: .92rem
    }

    .note a {
      color: var(--fire-d);
      font-weight: 600
    }

    /* testimonials */
    .quotes {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 1.2rem;
      margin-top: 2.5rem
    }

    .quote {
      position: relative;
      overflow: hidden;
      background: var(--white);
      border-radius: 22px;
      padding: 1.6rem;
      border: 1px solid var(--line)
    }

    .quote p {
      font: 500 1.05rem/1.55 var(--head);
      letter-spacing: -.01em;
      margin-bottom: 1.2rem
    }

    .who {
      display: flex;
      gap: .7rem;
      align-items: center;
      font-size: .85rem
    }

    .who i {
      font-style: normal;
      width: 38px;
      height: 38px;
      border-radius: 50%;
      background: var(--fire);
      color: #fff;
      display: grid;
      place-items: center;
      font: 700 .85rem var(--head)
    }

    .who b {
      display: block
    }

    .who small {
      color: var(--ink-3)
    }

    .stars {
      color: #E8A200;
      font-size: .8rem
    }

    /* faq */
    .faq {
      max-width: 760px;
      margin-top: 2.5rem
    }

    details {
      border-bottom: 1px solid var(--line)
    }

    summary {
      list-style: none;
      cursor: pointer;
      padding: 1.2rem 0;
      font: 600 1.05rem var(--body);
      display: flex;
      justify-content: space-between;
      gap: 1rem
    }

    summary::-webkit-details-marker {
      display: none
    }

    summary::after {
      content: '+';
      font-size: 1.4rem;
      line-height: 1;
      color: var(--fire);
      transition: transform .25s
    }

    details[open] summary::after {
      transform: rotate(45deg)
    }

    details p {
      padding: 0 0 1.2rem;
      color: var(--ink-2);
      max-width: 62ch
    }

    /* cta */
    .cta {
      position: relative;
      isolation: isolate;
      color: #fff;
      text-align: center;
      padding: 6.5rem 0
    }

    .cta::before {
      content: '';
      position: absolute;
      inset: 0;
      z-index: -2;
      background: url('<?= base_url('images/restaurant-interior.jpg') ?>') center/cover
    }

    .cta::after {
      content: '';
      position: absolute;
      inset: 0;
      z-index: -1;
      background: rgba(11, 30, 61, .86)
    }

    .cta h2 {
      font-size: clamp(2.2rem, 5vw, 4rem)
    }

    .cta p {
      color: #C8D3E8;
      margin: 0 auto 2rem;
      max-width: 46ch
    }

    .cta .cta-row {
      justify-content: center
    }

    .cta small {
      color: #A9B7D0
    }

    /* footer */
    footer {
      background: #040C1D;
      color: #B9C6DE;
      padding: 3rem 0 2rem;
      font-size: .9rem
    }

    .f-grid {
      display: grid;
      grid-template-columns: 1.5fr 1fr 1fr 1fr;
      gap: 2.5rem
    }

    footer img {
      width: 104px;
      margin-bottom: .9rem;
      filter: brightness(0) invert(1)
    }

    footer h4 {
      color: #fff;
      font: 700 .9rem var(--body);
      margin-bottom: .8rem
    }

    footer a {
      display: block;
      margin-bottom: .45rem
    }

    footer a:hover {
      color: var(--fire)
    }

    .f-bot {
      margin-top: 2.2rem;
      padding-top: 1.2rem;
      border-top: 1px solid rgba(255, 255, 255, .12);
      display: flex;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: .6rem;
      font-size: .82rem
    }


    /* ===== ANIMATION LAYER ===== */
    body {
      overflow-x: clip
    }

    .progress {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      height: 3px;
      z-index: 80;
      background: linear-gradient(90deg, var(--fire), #FFB380);
      transform-origin: left;
      transform: scaleX(var(--p, 0))
    }

    @keyframes fadeUp {
      from {
        opacity: 0;
        transform: translateY(26px)
      }

      to {
        opacity: 1;
        transform: none
      }
    }

    @keyframes wordUp {
      to {
        transform: none
      }
    }

    @keyframes pop {
      from {
        opacity: 0;
        transform: scale(.7)
      }

      to {
        opacity: 1;
        transform: none
      }
    }

    @keyframes bob {

      0%,
      100% {
        transform: translateY(0)
      }

      50% {
        transform: translateY(-8px)
      }
    }

    @keyframes kb {
      from {
        transform: scale(1) translate(0, 0)
      }

      to {
        transform: scale(1.12) translate(-2%, -2%)
      }
    }

    @keyframes blink {

      0%,
      100% {
        opacity: 1
      }

      50% {
        opacity: .2
      }
    }

    @keyframes ping {
      0% {
        transform: scale(1);
        opacity: .9
      }

      100% {
        transform: scale(3.2);
        opacity: 0
      }
    }

    @keyframes flow {
      to {
        stroke-dashoffset: -22
      }
    }

    @keyframes marq {
      to {
        transform: translateX(-50%)
      }
    }

    @keyframes lateGlow {

      0%,
      100% {
        box-shadow: 0 0 0 0 rgba(240, 68, 56, 0)
      }

      50% {
        box-shadow: 0 0 0 4px rgba(240, 68, 56, .25)
      }
    }

    @keyframes glow {

      0%,
      100% {
        box-shadow: 0 18px 44px rgba(255, 90, 0, .14)
      }

      50% {
        box-shadow: 0 0 0 5px rgba(255, 90, 0, .14), 0 22px 60px rgba(255, 90, 0, .34)
      }
    }

    @keyframes btnPulse {
      0% {
        box-shadow: 0 0 0 0 rgba(255, 90, 0, .55)
      }

      70% {
        box-shadow: 0 0 0 16px rgba(255, 90, 0, 0)
      }

      100% {
        box-shadow: 0 0 0 0 rgba(255, 90, 0, 0)
      }
    }

    @keyframes bump {
      50% {
        transform: scale(1.06)
      }
    }

    @keyframes ring {
      from {
        transform: scale(.4);
        opacity: 0
      }

      to {
        transform: none;
        opacity: 1
      }
    }

    /* hero entrance */
    .js .hero h1 .w {
      display: inline-block;
      overflow: hidden;
      vertical-align: top;
      padding-bottom: .14em;
      margin-bottom: -.14em
    }

    .js .hero h1 .w>span {
      display: inline-block;
      transform: translateY(112%);
      animation: wordUp .9s cubic-bezier(.2, .8, .2, 1) forwards;
      animation-delay: calc(.12s*var(--i) + .1s)
    }

    .js .hero .lead {
      animation: fadeUp .9s .7s both cubic-bezier(.2, .8, .2, 1)
    }

    .js .hero .cta-row {
      animation: fadeUp .9s .9s both cubic-bezier(.2, .8, .2, 1)
    }

    .js .hero .checks {
      animation: fadeUp .9s 1.1s both cubic-bezier(.2, .8, .2, 1)
    }

    .hero .btn-fire,
    .cta .btn-fire {
      animation: btnPulse 2.4s 2s infinite
    }

    .stage {
      animation: fadeUp 1.1s .25s both cubic-bezier(.2, .8, .2, 1)
    }

    .chip {
      animation: pop .7s 1.3s both cubic-bezier(.3, 1.6, .5, 1), bob 5s 2.2s ease-in-out infinite
    }

    .slip {
      animation: fadeUp .6s both cubic-bezier(.2, .9, .3, 1.2)
    }

    .rail .slip:nth-child(1) {
      animation-delay: 1.2s
    }

    .rail .slip:nth-child(2) {
      animation-delay: 1.5s
    }

    /* scroll reveals */
    .js .rv {
      opacity: 0;
      transform: translateY(38px);
      transition: opacity .85s cubic-bezier(.2, .7, .2, 1), transform .85s cubic-bezier(.2, .7, .2, 1);
      transition-delay: var(--d, 0s)
    }

    .js .rv.l {
      transform: translateX(-56px)
    }

    .js .rv.r {
      transform: translateX(56px)
    }

    .js .rv.z {
      transform: scale(.88)
    }

    .js .rv.in {
      opacity: 1;
      transform: none
    }

    .js .rv.done {
      transition-delay: 0s;
      transition-duration: .3s
    }

    .js .photos img.rv {
      opacity: 1;
      transform: scale(1.18);
      clip-path: inset(100% 0 0 0);
      transition: clip-path 1.1s cubic-bezier(.7, 0, .2, 1) var(--d, 0s), transform 1.4s cubic-bezier(.2, .7, .2, 1) var(--d, 0s)
    }

    .js .photos img.rv.in {
      clip-path: inset(0 0 0 0);
      transform: none
    }

    .js .photos img.rv.done {
      transition-duration: .5s
    }

    /* marquee */
    .marq {
      overflow: hidden;
      border-bottom: 1px solid var(--line);
      padding: 1rem 0;
      background: var(--paper)
    }

    .marq div {
      display: flex;
      gap: 2.2rem;
      width: max-content;
      animation: marq 34s linear infinite;
      font: 700 1.15rem var(--head);
      letter-spacing: -.01em;
      color: var(--ink-3);
      white-space: nowrap
    }

    .marq:hover div {
      animation-play-state: paused
    }

    .marq b {
      color: var(--fire)
    }

    /* features */
    .row {
      transition: background .35s, padding .35s
    }

    .row:hover {
      background: linear-gradient(90deg, var(--fire-soft), transparent 70%);
      padding-left: .9rem
    }

    .row .ic {
      transition: transform .4s cubic-bezier(.3, 1.6, .5, 1)
    }

    .row:hover .ic {
      transform: scale(1.3) rotate(-8deg)
    }

    .photos img {
      transition: filter .4s
    }

    .photos img:hover {
      filter: brightness(1.12) saturate(1.15)
    }

    /* steps / how */
    .js .steps li.in::before {
      animation: ring .6s cubic-bezier(.3, 1.6, .5, 1) both;
      animation-delay: var(--d, 0s)
    }

    .how div::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 2px;
      background: linear-gradient(90deg, var(--fire), var(--ink-3));
      transform: scaleX(0);
      transform-origin: left;
      transition: transform 1.1s .25s cubic-bezier(.7, 0, .2, 1)
    }

    .how div.in::before,
    html:not(.js) .how div::before {
      transform: scaleX(1)
    }

    .how span {
      display: inline-block;
      transition: transform .3s
    }

    .how div:hover span {
      transform: translateX(6px)
    }

    /* phone */
    .phone.done,
    html:not(.js) .phone {
      animation: bob 6s ease-in-out infinite
    }

    .mi {
      transition: transform .3s, border-color .3s
    }

    .mi:hover {
      transform: translateX(5px);
      border-color: var(--fire)
    }

    .fab.bump {
      animation: bump .35s
    }

    /* kitchen */
    .kds-top span:first-child::before {
      content: '';
      display: inline-block;
      width: .55rem;
      height: .55rem;
      border-radius: 50%;
      background: #F04438;
      margin-right: .5rem;
      animation: blink 1.2s infinite
    }

    .kot {
      transition: border-color .6s
    }

    .kot.late {
      animation: lateGlow 1.8s infinite
    }

    /* delivery */
    #route {
      animation: flow 1s linear infinite
    }

    .ping {
      transform-box: fill-box;
      transform-origin: center;
      animation: ping 2.2s ease-out infinite
    }

    .ping.b {
      animation-delay: 1.1s
    }

    /* cards: lift + cursor spotlight */
    .plan,
    .quote {
      transition: transform .35s cubic-bezier(.2, .7, .2, 1), border-color .3s
    }

    .plan::before,
    .quote::before {
      content: '';
      position: absolute;
      inset: 0;
      border-radius: inherit;
      background: radial-gradient(320px circle at var(--mx, 50%) var(--my, 50%), rgba(255, 122, 46, .18), transparent 60%);
      opacity: 0;
      transition: opacity .3s;
      pointer-events: none
    }

    .plan:hover::before,
    .quote:hover::before {
      opacity: 1
    }

    .js .plan.rv.done:hover,
    .js .quote.rv.done:hover {
      transform: translateY(-8px)
    }

    .plan.pop {
      animation: glow 3.2s ease-in-out infinite
    }

    /* faq */
    details[open] p {
      animation: fadeUp .4s both
    }

    summary {
      transition: color .2s
    }

    summary:hover {
      color: var(--fire-d)
    }

    /* cta */
    .cta::before {
      background-position: center calc(50% + var(--py, 0px));
      transform: scale(1.15)
    }

    .cta h2 {
      background: linear-gradient(100deg, #fff 30%, #FFB380 50%, #fff 70%) 0 0/200% 100%;
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
      animation: shine 6s linear infinite
    }

    @keyframes shine {
      to {
        background-position: -200% 0
      }
    }

    footer a {
      transition: color .2s, transform .2s
    }

    footer a:hover {
      transform: translateX(4px)
    }

    @media(max-width:960px) {
      .menu {
        position: absolute;
        top: 68px;
        left: 0;
        right: 0;
        background: var(--paper);
        flex-direction: column;
        align-items: flex-start;
        padding: 1rem 1.5rem 1.5rem;
        border-bottom: 1px solid var(--line);
        display: none
      }

      .menu.open {
        display: flex
      }

      .burger {
        display: block
      }

      .hero-grid,
      .show,
      .show.flip {
        grid-template-columns: 1fr;
        gap: 2.5rem
      }

      .stage {
        min-height: 420px
      }

      .row {
        grid-template-columns: 2.4rem 1fr
      }

      .row ul {
        grid-column: 2
      }

      .how {
        grid-template-columns: 1fr
      }

      .numbers .wrap {
        grid-template-columns: repeat(2, 1fr)
      }

      .f-grid {
        grid-template-columns: 1fr 1fr
      }
    }

    @media(max-width:600px) {
      section {
        padding: 3.5rem 0
      }

      .photos {
        grid-template-columns: 1fr
      }

      .photos img {
        height: 180px
      }

      .rail .slip:nth-child(n+3) {
        display: none
      }

      .f-grid {
        grid-template-columns: 1fr
      }

      .cta-row .btn {
        width: 100%
      }
    }

    /* ===== GRAPHICS + RESPONSIVE ===== */
    section {
      position: relative;
      overflow-x: clip
    }

    .wrap {
      position: relative;
      z-index: 1
    }

    h1,
    h2 {
      text-wrap: balance
    }

    .show>*,
    .hero-grid>* {
      min-width: 0
    }

    html.lenis,
    html.lenis body {
      height: auto
    }

    .lenis.lenis-smooth {
      scroll-behavior: auto !important
    }

    .burger {
      min-height: 44px;
      padding: .5rem .95rem
    }

    .dark,
    #pricing,
    #faq {
      background-image: radial-gradient(circle at 88% 8%, rgba(255, 90, 0, .14), transparent 42%), radial-gradient(circle at 6% 96%, rgba(74, 222, 128, .07), transparent 40%), radial-gradient(rgba(255, 255, 255, .055) 1px, transparent 1.2px);
      background-size: auto, auto, 26px 26px
    }

    .js .hero h1 .w:last-child>span {
      background: linear-gradient(100deg, #FF5A00, #FFB380);
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent
    }

    .squig {
      display: block;
      width: min(260px, 60%);
      height: 14px;
      margin: -.5rem 0 1.4rem;
      color: var(--fire)
    }

    .squig path {
      stroke-dasharray: 340;
      stroke-dashoffset: 340;
      animation: draw 1.4s 1.2s forwards cubic-bezier(.6, 0, .2, 1)
    }

    @keyframes draw {
      to {
        stroke-dashoffset: 0
      }
    }

    .orn {
      display: flex;
      align-items: center;
      gap: .8rem;
      margin-bottom: 1.1rem;
      color: var(--fire)
    }

    .orn i {
      height: 2px;
      width: 56px;
      background: linear-gradient(90deg, var(--fire), transparent)
    }

    .orn i:last-child {
      transform: scaleX(-1)
    }

    .orn svg {
      width: 22px;
      height: 22px
    }

    .cta .orn {
      justify-content: center
    }

    .deco {
      position: absolute;
      z-index: 0;
      pointer-events: none;
      opacity: .95;
      will-change: transform
    }

    .deco svg {
      display: block;
      width: calc(var(--w)*1px);
      height: auto;
      aspect-ratio: 1;
      filter: drop-shadow(0 16px 20px rgba(0, 0, 0, .45));
      animation: floatR 7s ease-in-out infinite;
      animation-delay: var(--fd, 0s)
    }

    @keyframes floatR {

      0%,
      100% {
        transform: translateY(0) rotate(-4deg)
      }

      50% {
        transform: translateY(-12px) rotate(5deg)
      }
    }

    .steam {
      animation: steam 3s ease-in-out infinite
    }

    @keyframes steam {

      0%,
      100% {
        opacity: .25;
        transform: translateY(2px)
      }

      50% {
        opacity: .75;
        transform: translateY(-4px)
      }
    }

    @media(max-width:1100px) {
      .deco {
        opacity: .35
      }
    }

    @media(hover:none) {
      .row:hover {
        padding-left: 0;
        background: none
      }

      .row:hover .ic {
        transform: none
      }

      .mi:hover {
        transform: none
      }
    }

    @media(max-width:960px) {
      .menu {
        max-height: calc(100dvh - 68px);
        overflow: auto
      }

      .menu a {
        padding: .3rem 0
      }

      .menu .btn {
        width: 100%
      }

      .hero {
        padding: 3rem 0 3.5rem
      }

      .hero h1 {
        font-size: clamp(2.4rem, 10vw, 3.6rem)
      }

      .stage {
        min-height: 440px
      }

      .show {
        gap: 2.5rem
      }

      .hero .deco {
        opacity: .9
      }

      .hero .deco.hm {
        display: none
      }

      .deco svg {
        width: calc(var(--w)*.7px)
      }
    }

    @media(max-width:600px) {
      .wrap {
        padding: 0 1.1rem
      }

      .bar {
        gap: 1rem
      }

      .stage {
        min-height: 380px;
        border-radius: 22px
      }

      .chip {
        top: .8rem;
        left: .8rem;
        padding: .55rem .8rem
      }

      .chip strong {
        font-size: 1.2rem
      }

      .rail {
        left: .7rem;
        right: .7rem;
        bottom: .7rem;
        gap: .5rem
      }

      .slip {
        font-size: .7rem;
        padding: .7rem .7rem .9rem
      }

      .row {
        grid-template-columns: 2rem 1fr;
        gap: .9rem
      }

      .row .ic {
        font-size: 1.35rem
      }

      .numbers strong {
        font-size: 1.9rem
      }

      .numbers .wrap {
        gap: 1.2rem
      }

      .how {
        gap: 1.8rem
      }

      .plan {
        padding: 1.5rem
      }

      .f-bot {
        flex-direction: column
      }

      .cta {
        padding: 4.5rem 0
      }

      .lead {
        font-size: 1rem
      }

      .orn i {
        width: 36px
      }

      .deco {
        opacity: .28
      }

      .hero .deco {
        opacity: .85
      }

      .deco svg {
        width: calc(var(--w)*.55px)
      }
    }

    @media(max-width:480px) {
      .kds-grid {
        grid-template-columns: 1fr
      }

      .phone {
        width: min(260px, 100%)
      }
    }

    @media(prefers-reduced-motion:reduce) {
      * {
        animation: none !important;
        transition: none !important;
        scroll-behavior: auto !important
      }

      .js .hero h1 .w>span {
        transform: none !important
      }

      .js .rv {
        opacity: 1 !important;
        transform: none !important
      }

      .js .photos img.rv {
        clip-path: none !important
      }

      .cta h2 {
        color: #fff;
        -webkit-text-fill-color: #fff
      }

      .squig path {
        stroke-dashoffset: 0
      }
    }
  </style>
</head>

<body>
  <div class="progress" id="prog" aria-hidden="true"></div>
  <svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
    <defs>
      <symbol id="g-burger" viewBox="0 0 120 120">
        <path d="M16 88h88c0 12-8 20-22 20H38c-14 0-22-8-22-20z" fill="#F5A524" />
        <rect x="14" y="72" width="92" height="16" rx="8" fill="#7A3B1E" />
        <path d="M14 64h92v8H80l-6 12-6-12H14z" fill="#FFC53D" />
        <path d="M12 56q8 9 16 0t16 0 16 0 16 0 16 0 16 0v8H12z" fill="#4ADE80" />
        <path d="M16 56C16 30 36 14 60 14s44 16 44 42z" fill="#F5A524" />
        <path d="M26 46c7-13 20-19 34-19" stroke="#FFD27A" stroke-width="4" fill="none" stroke-linecap="round" opacity=".75" />
        <g fill="#FFF1CC">
          <ellipse cx="46" cy="34" rx="3.5" ry="2" transform="rotate(-20 46 34)" />
          <ellipse cx="64" cy="27" rx="3.5" ry="2" />
          <ellipse cx="80" cy="36" rx="3.5" ry="2" transform="rotate(25 80 36)" />
          <ellipse cx="56" cy="45" rx="3.5" ry="2" transform="rotate(10 56 45)" />
          <ellipse cx="74" cy="48" rx="3.5" ry="2" transform="rotate(-15 74 48)" />
        </g>
      </symbol>
      <symbol id="g-pizza" viewBox="0 0 120 120">
        <path d="M60 114L8 28Q60 2 112 28z" fill="#FFC53D" />
        <path d="M8 28Q60 2 112 28l-4 9Q60 13 12 37z" fill="#D9822B" />
        <circle cx="48" cy="48" r="8" fill="#E5484D" />
        <circle cx="73" cy="46" r="8" fill="#E5484D" />
        <circle cx="60" cy="76" r="7" fill="#E5484D" />
        <circle cx="60" cy="56" r="3" fill="#4ADE80" />
        <circle cx="46" cy="66" r="2.5" fill="#4ADE80" />
        <circle cx="74" cy="64" r="2.5" fill="#4ADE80" />
      </symbol>
      <symbol id="g-bowl" viewBox="0 0 120 120">
        <g class="steam" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" opacity=".6">
          <path d="M44 40c-7-8 7-12 0-22" />
          <path d="M60 38c-7-8 7-12 0-24" />
          <path d="M76 40c-7-8 7-12 0-22" />
        </g>
        <path d="M18 58c10-12 20-12 30 0s20 12 30 0 14-8 24 0v8H18z" fill="#FFE2A8" />
        <path d="M12 62h96c0 30-22 48-48 48S12 92 12 62z" fill="#FF5A00" />
        <path d="M12 62h96" stroke="#FF7A2E" stroke-width="8" stroke-linecap="round" />
        <path d="M30 78q30 12 60 0" stroke="#FFB380" stroke-width="3" fill="none" opacity=".6" />
        <rect x="34" y="108" width="52" height="6" rx="3" fill="#D94A00" />
      </symbol>
      <symbol id="g-cloche" viewBox="0 0 120 120">
        <path d="M12 88a48 48 0 0 1 96 0z" fill="#E6EDF7" />
        <circle cx="60" cy="34" r="7" fill="#B9C6DE" />
        <rect x="4" y="88" width="112" height="10" rx="5" fill="#B9C6DE" />
        <path d="M30 76a34 34 0 0 1 22-26" stroke="#fff" stroke-width="5" fill="none" stroke-linecap="round" opacity=".85" />
      </symbol>
      <symbol id="g-chili" viewBox="0 0 120 120">
        <path d="M82 26C46 28 20 62 20 104c32-6 62-24 70-64 1-6-2-14-8-14z" fill="#E5484D" />
        <path d="M30 92c10-24 28-42 48-50" stroke="#FF8A8F" stroke-width="5" fill="none" stroke-linecap="round" opacity=".7" />
        <path d="M82 26c2-10 10-14 20-12" stroke="#22A559" stroke-width="7" fill="none" stroke-linecap="round" />
      </symbol>
      <symbol id="g-tomato" viewBox="0 0 120 120">
        <circle cx="60" cy="68" r="42" fill="#E5484D" />
        <path d="M36 52a30 30 0 0 1 18-14" stroke="#FF8A8F" stroke-width="5" fill="none" stroke-linecap="round" opacity=".8" />
        <path d="M60 30l-14-8 8 14-16 2 14 8-6 14 14-10 14 10-6-14 14-8-16-2 8-14z" fill="#22A559" />
      </symbol>
      <symbol id="g-leaf" viewBox="0 0 120 120">
        <path d="M20 100C14 50 50 14 104 16c2 50-28 88-84 84z" fill="#22A559" />
        <path d="M24 96C48 70 70 48 98 22" stroke="#86EFAC" stroke-width="4" fill="none" stroke-linecap="round" />
      </symbol>
      <symbol id="g-chai" viewBox="0 0 120 120">
        <g class="steam" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" opacity=".55">
          <path d="M48 34c-6-7 6-10 0-18" />
          <path d="M68 34c-6-7 6-10 0-18" />
        </g>
        <path d="M26 44h68l-8 58a8 8 0 0 1-8 7H42a8 8 0 0 1-8-7z" fill="#C2693A" />
        <path d="M26 44h68l-1.5 10h-65z" fill="#E08A55" />
        <path d="M94 56c16 0 16 24 0 24" stroke="#C2693A" stroke-width="7" fill="none" stroke-linecap="round" />
      </symbol>
      <symbol id="g-fork" viewBox="0 0 24 24">
        <path d="M7 2v8a3 3 0 0 0 2 2.8V22h2V12.8A3 3 0 0 0 13 10V2h-1.5v6h-1V2H9v6H8V2zM17 2c-2 2-3 5-3 8 0 2 1 3 3 3v9h2V2z" fill="currentColor" />
      </symbol>
    </defs>
  </svg>

  <header>
    <div class="wrap bar">
      <a href="<?= base_url() ?>"><img src="<?= base_url('images/logo2.png') ?>" alt="DinoviX"></a>
      <button class="burger" id="burger" aria-expanded="false" aria-controls="menu">Menu</button>
      <nav class="menu" id="menu">
        <a href="#features">Features</a>
        <a href="#how-it-works">How it works</a>
        <a href="#pricing">Pricing</a>
        <a href="#faq">FAQ</a>
        <a href="/book">Table booking</a>
        <a href="/login">Login</a>
        <a href="/register" class="btn btn-fire">Get started free</a>
      </nav>
    </div>
  </header>

  <main>
    <!-- HERO -->
    <section class="hero">
      <div class="wrap hero-grid">
        <div>
          <h1>Restaurant Management Software
    That Makes Every Order Smarter</h1>
          <svg class="squig" viewBox="0 0 300 14" fill="none" aria-hidden="true">
            <path d="M3 9c32-10 52 8 84 0s52-10 84 0 52 8 84 0 30-5 42 0" stroke="currentColor" stroke-width="4" stroke-linecap="round" />
          </svg>
          <p class="lead">From the first order to the final bill, manage your entire restaurant with one platform: QR ordering, kitchen display, POS and billing.</p>
          <div class="cta-row">
            <a href="/register" class="btn btn-fire">Start your free trial</a>
            <a href="#how-it-works" class="btn btn-line">See how it works</a>
          </div>
          <ul class="checks">
            <li>No complicated setup</li>
            <li>Built for modern restaurants</li>
            <li>Smart management</li>
          </ul>
        </div>
        <div class="stage" aria-label="Live kitchen tickets">
          <div class="chip"><small>Revenue today</small><strong>₹48,620</strong><span>↑ 18.4% vs yesterday</span></div>
          <div class="rail" id="rail" aria-live="polite">
            <div class="slip"><b><span>T02 #1841</span><span class="t">06:12</span></b>2× Chicken Tikka<br>1× Butter Naan<em>READY</em></div>
            <div class="slip"><b><span>T06 #1842</span><span class="t">03:41</span></b>1× Chicken Biryani<br>1× Mango Lassi<em>COOKING</em></div>
          </div>
        </div>
      </div>
    </section>

    <!-- NUMBERS -->
    <div class="numbers">
      <div class="wrap">
        <div><strong>500+</strong><span>Restaurants onboarded</span></div>
        <div><strong>240K+</strong><span>Orders processed</span></div>
        <div><strong>99.9%</strong><span>Uptime</span></div>
        <div><strong>8 sec</strong><span>Average QR-to-kitchen time</span></div>
      </div>
    </div>

    <div class="marq" aria-hidden="true">
      <div><span>QR ordering</span><b>⚡</b><span>Kitchen display</span><b>⚡</b><span>Smart POS</span><b>⚡</b><span>Rider dispatch</span><b>⚡</b><span>UPI QR payments</span><b>⚡</b><span>Split bills</span><b>⚡</b><span>Table bookings</span><b>⚡</b><span>Loyalty &amp; coupons</span><b>⚡</b><span>GST reports</span><b>⚡</b><span>Multi-branch</span><b>⚡</b><span>Thermal printing</span><b>⚡</b><span>Staff permissions</span><b>⚡</b><span>QR ordering</span><b>⚡</b><span>Kitchen display</span><b>⚡</b><span>Smart POS</span><b>⚡</b><span>Rider dispatch</span><b>⚡</b><span>UPI QR payments</span><b>⚡</b><span>Split bills</span><b>⚡</b><span>Table bookings</span><b>⚡</b><span>Loyalty &amp; coupons</span><b>⚡</b><span>GST reports</span><b>⚡</b><span>Multi-branch</span><b>⚡</b><span>Thermal printing</span><b>⚡</b><span>Staff permissions</span><b>⚡</b></div>
    </div>

    <!-- FEATURES -->
    <section id="features">
      <div class="wrap">
        <h2>Everything your restaurant needs, in one place.</h2>
        <p class="lead">From the customer's phone to the rider's app, every step of an order is covered.</p>
        <div class="photos">
          <img src="<?= base_url('images/indian-cuisine.jpg') ?>" alt="Indian cuisine" loading="lazy">
          <img src="<?= base_url('images/kitchen-chef.jpg') ?>" alt="Chef in kitchen" loading="lazy">
          <img src="<?= base_url('images/restaurant-staff.jpg') ?>" alt="Restaurant staff" loading="lazy">
        </div>
        <div class="rows">
          <div class="row">
            <div class="ic">📱</div>
            <div>
              <h3>QR self-ordering <span class="tag">Most loved</span></h3>
              <p>A unique QR per table. The menu opens in the browser with zero downloads.</p>
            </div>
            <ul>
              <li>Full menu with photos, categories and bestseller badges</li>
              <li>Customers track status: Received → Cooking → Ready</li>
              <li>Works on any phone, no app needed</li>
            </ul>
          </div>
          <div class="row">
            <div class="ic">👨‍🍳</div>
            <div>
              <h3>Live kitchen display</h3>
              <p>Every confirmed order becomes a KOT card with a running timer.</p>
            </div>
            <ul>
              <li>Colour-coded aging, so late orders stand out</li>
              <li>One tap to mark items cooking or ready</li>
              <li>Sound alert on every new KOT</li>
            </ul>
          </div>
          <div class="row">
            <div class="ic">🖥️</div>
            <div>
              <h3>Smart POS and billing</h3>
              <p>Floor-map POS on any screen for dine-in, takeaway and delivery.</p>
            </div>
            <ul>
              <li>Split bills, discounts and coupons</li>
              <li>GST-compliant receipts</li>
            </ul>
          </div>
          <div class="row">
            <div class="ic">💸</div>
            <div>
              <h3>UPI QR and split payments</h3>
              <p>A scannable UPI QR at checkout. The customer pays, the cashier verifies.</p>
            </div>
            <ul>
              <li>Split across cash, card and UPI</li>
              <li>Duplicate-UTR guard</li>
            </ul>
          </div>
          <div class="row">
            <div class="ic">🪑</div>
            <div>
              <h3>Table bookings</h3>
              <p>A public booking page for each branch. Customers reserve in seconds.</p>
            </div>
            <ul>
              <li>Auto-sets the table to “Booked”</li>
              <li>Slots, lead time and capacity</li>
            </ul>
          </div>
          <div class="row">
            <div class="ic">🛵</div>
            <div>
              <h3>Rider dispatch and delivery fleet <span class="tag">Just upgraded</span></h3>
              <p>One tap assigns the nearest free rider, or pick one from the rider cards.</p>
            </div>
            <ul>
              <li>Your own riders or the DinoviX fleet</li>
              <li>Full-screen alert with repeating chime on the rider app</li>
              <li>Live GPS tracking with COD management</li>
            </ul>
          </div>
          <div class="row">
            <div class="ic">🎁</div>
            <div>
              <h3>Loyalty and coupons</h3>
              <p>Earn and redeem points at checkout, or apply flat and percentage discounts.</p>
            </div>
            <ul>
              <li>Auto-apply coupons with usage limits and expiry</li>
              <li>Customer directory with visit history and spend</li>
            </ul>
          </div>
          <div class="row">
            <div class="ic">🏪</div>
            <div>
              <h3>Multi-branch</h3>
              <p>Every location from one dashboard.</p>
            </div>
            <ul>
              <li>Consolidated reports</li>
              <li>Per-branch menus and staff</li>
            </ul>
          </div>
          <div class="row">
            <div class="ic">🖨️</div>
            <div>
              <h3>Thermal printer</h3>
              <p>80mm and 57mm ESC/POS over WiFi.</p>
            </div>
            <ul>
              <li>Auto-print KOTs and bills</li>
              <li>Bluetooth printing</li>
            </ul>
          </div>
          <div class="row">
            <div class="ic">📊</div>
            <div>
              <h3>Sales and GST reports</h3>
              <p>Daily, weekly and monthly sales with tax slabs.</p>
            </div>
            <ul>
              <li>Category and item-wise views</li>
              <li>GSTR-1 export ready</li>
            </ul>
          </div>
          <div class="row">
            <div class="ic">🛡️</div>
            <div>
              <h3>Roles, permissions and PIN</h3>
              <p>A 22-option permission matrix per role. Tick exactly what each role can do.</p>
            </div>
            <ul>
              <li>Manager PIN unlocks sensitive actions live</li>
              <li>Every approval is audited, and dashboards filter per role</li>
            </ul>
          </div>
          <div class="row">
            <div class="ic">💬</div>
            <div>
              <h3>Customer feedback loop</h3>
              <p>A post-bill feedback link sends ratings straight to your dashboard.</p>
            </div>
            <ul>
              <li>Happy customers become public testimonials</li>
              <li>Low ratings flag issues before they reach Google reviews</li>
            </ul>
          </div>
        </div>
      </div>
    </section>

    <!-- QR -->
    <section id="qr" class="dark on-dark">
      <div class="wrap show">
        <div class="phone" aria-label="Sample QR menu">
          <h4>Spice Garden</h4><span class="tb">Table T06</span>
          <div class="mi"><span>🍗</span>
            <div><b>Chicken Tikka</b><small>₹280 · Bestseller</small></div><i class="on">✓</i>
          </div>
          <div class="mi"><span>🍛</span>
            <div><b>Chicken Biryani</b><small>₹280 · Chef's pick</small></div><i class="add">+</i>
          </div>
          <div class="mi"><span>🥭</span>
            <div><b>Mango Lassi</b><small>₹80</small></div><i class="add">+</i>
          </div>
          <div class="fab"><span id="fabN">1 item in order</span><span>View order</span></div>
        </div>
        <div>
          <h2>From scan to kitchen in seconds.</h2>
          <p class="lead">No dedicated device and no printed menus. Customers use their own phone, and your kitchen gets the order instantly.</p>
          <ol class="steps">
            <li>
              <div><b>Customer scans the table QR</b><span>Each table has a unique QR. No login, no app. The menu opens instantly.</span></div>
            </li>
            <li>
              <div><b>Browses the menu and places the order</b><span>Categories, search, images and bestseller badges.</span></div>
            </li>
            <li>
              <div><b>Cashier confirms, kitchen cooks</b><span>The POS notifies your cashier. One tap and the KOT appears on the kitchen display.</span></div>
            </li>
            <li>
              <div><b>Customer tracks live status</b><span>Received → Confirmed → Cooking → Ready, with zero calls to the waiter.</span></div>
            </li>
          </ol>
        </div>
      </div>
    </section>

    <!-- KITCHEN -->
    <section id="kitchen">
      <div class="wrap show flip">
        <div>
          <h2>No paper slips. No shouting.</h2>
          <p class="lead">Orders land on the kitchen screen the moment they're confirmed, with timers, table numbers and the full item list.</p>
          <ol class="steps">
            <li>
              <div><b>Colour-coded aging</b><span>Timers go amber, then red. The oldest order is always obvious.</span></div>
            </li>
            <li>
              <div><b>Big touch targets</b><span>Tap to mark cooking, ready or served. Built for busy hands.</span></div>
            </li>
            <li>
              <div><b>Instant sound alerts</b><span>A chime on every new KOT, so no rush-hour order is missed.</span></div>
            </li>
          </ol>
        </div>
        <div class="kds">
          <div class="kds-top"><span>KITCHEN — LIVE</span><span id="clock">--:--:--</span></div>
          <div class="kds-grid">
            <div class="kot late"><b>T02 · #1041 <span class="tm">06:12</span></b>2× Chicken Tikka<br>1× Butter Naan</div>
            <div class="kot warn"><b>T06 · #1042 <span class="tm">03:41</span></b>1× Chicken Biryani<br>1× Mango Lassi</div>
            <div class="kot"><b>T10 · #1043 <span class="tm">01:05</span></b>3× Paneer Tikka<br>1× Dal Makhani</div>
            <div class="kot"><b>T01 · #1044 <span class="tm">00:18</span></b>2× Mutton Rogan<br>2× Rumali Roti</div>
          </div>
        </div>
      </div>
    </section>

    <!-- DELIVERY -->
    <section id="delivery" class="dark on-dark">
      <div class="wrap show">
        <div class="map" aria-label="Delivery route illustration">
          <svg viewBox="0 0 400 260" fill="none">
            <rect width="400" height="260" rx="14" fill="#0A1A35" />
            <path d="M0 120H400M0 200H400M120 0V260M270 0V260" stroke="#1B3560" stroke-width="14" />
            <path id="route" d="M50 220C110 170 150 210 195 170C245 120 300 175 345 70" stroke="#FF5A00" stroke-width="4" stroke-dasharray="10 12" stroke-linecap="round" />
            <circle class="ping" cx="50" cy="220" r="9" fill="none" stroke="#4ADE80" stroke-width="2" />
            <circle cx="50" cy="220" r="9" fill="#17803D" /><text x="40" y="226" font-size="14">🏪</text>
            <circle class="ping b" cx="345" cy="70" r="9" fill="none" stroke="#FF5A00" stroke-width="2" />
            <circle cx="345" cy="70" r="9" fill="#FF5A00" /><text x="337" y="76" font-size="14">🏠</text>
            <text font-size="20" x="-10" y="-8">🛵
              <animateMotion dur="6s" repeatCount="indefinite" path="M50 220C110 170 150 210 195 170C245 120 300 175 345 70" />
            </text>
          </svg>
          <span class="eta">ETA 8 min · 2.1 km</span>
        </div>
        <div>
          <h2>Billed and assigned on one screen.</h2>
          <p class="lead">Right after billing a delivery order, the till shows a dispatch panel. Auto-assign the nearest free rider, or hand-pick one.</p>
          <ol class="steps">
            <li>
              <div><b>Order billed at POS</b><span>The dispatch panel opens right on the success screen.</span></div>
            </li>
            <li>
              <div><b>Auto or manual, and you see which is on</b><span>One tap picks the nearest free rider, or choose from cards showing free or busy status, duty and distance.</span></div>
            </li>
            <li>
              <div><b>Rider alerted with sound</b><span>Full-screen alert and repeating chime. They tap pickup, delivered or failed, and COD is tracked automatically.</span></div>
            </li>
          </ol>
        </div>
      </div>
    </section>

    <!-- HOW IT WORKS -->
    <section id="how-it-works">
      <div class="wrap">
        <h2>Your restaurant live in 3 steps.</h2>
        <div class="how">
          <div><span>Step 1</span>
            <h3>Create your restaurant</h3>
            <p>Enter your restaurant details, GST number and branding. Add branches, floors and tables. It takes about 5 minutes.</p>
          </div>
          <div><span>Step 2</span>
            <h3>Upload your menu</h3>
            <p>Add categories, items, prices and photos. Mark bestsellers and set tax rates. Your QR menu is live instantly.</p>
          </div>
          <div><span>Step 3</span>
            <h3>Start taking orders</h3>
            <p>Print the QR codes for your tables, connect your thermal printer and open the POS. You're live.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- PRICING -->
    <section id="pricing" style="background:var(--navy)">
      <div class="wrap">
        <h2>Choose the right plan for your restaurant.</h2>
        <p class="lead">Start with a free trial. Upgrade anytime.</p>
        <div class="plans">
          <?php foreach ($plans as $plan): ?>
            <?php $popular = strtolower($plan['name']) === 'growth'; ?>
            <div class="plan <?= $popular ? 'pop' : '' ?>">
              <?php if ($popular): ?><div class="badge">Most popular</div><?php endif; ?>
              <h3><?= esc($plan['name']) ?></h3>
              <div class="p"><sup>₹</sup><?= number_format($plan['price_monthly']) ?> <small>/ month</small></div>
              <div class="y">₹<?= number_format($plan['price_yearly']) ?> / year</div>
              <div class="d">
                <?php
                switch (strtolower($plan['name'])) {
                  case 'starter':
                    echo "Perfect for small restaurants starting with digital operations.";
                    break;
                  case 'growth':
                    echo "Best for growing restaurants with multiple staff and advanced features.";
                    break;
                  case 'enterprise':
                    echo "Designed for restaurant chains and large businesses.";
                    break;
                  default:
                    echo "Powerful restaurant management solution.";
                }
                ?>
              </div>
              <ul>
                <li><?= $plan['max_branches'] < 0 ? 'Unlimited' : $plan['max_branches'] ?> branches</li>
                <li><?= $plan['max_users'] < 0 ? 'Unlimited' : $plan['max_users'] ?> staff accounts</li>
                <li><?= $plan['max_menu_items'] < 0 ? 'Unlimited' : $plan['max_menu_items'] ?> menu items</li>
                <li class="<?= $plan['allow_online_ordering'] ? '' : 'no' ?>">Online ordering</li>
                <li class="<?= $plan['allow_loyalty'] ? '' : 'no' ?>">Loyalty program</li>
                <li class="<?= $plan['allow_reports_advanced'] ? '' : 'no' ?>">Advanced reports</li>
                <li class="<?= $plan['allow_api_access'] ? '' : 'no' ?>">API access</li>
              </ul>
              <a href="<?= base_url('register?plan=' . $plan['id']) ?>" class="btn <?= $popular ? 'btn-fire' : 'btn-line' ?>">Start free trial</a>
            </div>
          <?php endforeach; ?>
        </div>
        <p class="note">Need help choosing? <a href="tel:+919593026451">Talk to us</a> and we'll help you pick the best plan.</p>
      </div>
    </section>

    <!-- TESTIMONIALS -->
    <section>
      <div class="wrap">
        <h2>Loved by restaurants.</h2>
        <div class="quotes">
          <?php $autoTestis = array_slice(($testimonials ?? []), 0, 3);
          if (!empty($autoTestis)): ?>
            <?php foreach ($autoTestis as $t): ?>
              <figure class="quote">
                <p>“<?= esc($t['comment'] ?: 'DinoviX has simplified how we run our restaurant every single day.') ?>”</p>
                <figcaption class="who">
                  <i><?= esc(mb_strtoupper(mb_substr($t['display_name'] ?? 'R', 0, 2))) ?></i>
                  <div><b><?= esc($t['display_name'] ?? 'Restaurant Owner') ?></b><small><?= esc($t['restaurant_name'] ?? 'Restaurant Partner') ?></small>
                    <div class="stars"><?= str_repeat('★', (int)$t['rating']) . str_repeat('☆', max(0, 5 - (int)$t['rating'])) ?></div>
                  </div>
                </figcaption>
              </figure>
            <?php endforeach; ?>
          <?php else: ?>
            <figure class="quote">
              <p>“The QR ordering completely changed how our peak hours work. Tables turn faster, staff isn't running to take orders, and the kitchen actually knows what's happening.”</p>
              <figcaption class="who"><i>RK</i>
                <div><b>Rajesh Kumar</b><small>Owner, The Biryani House · Kolkata</small>
                  <div class="stars">★★★★★</div>
                </div>
              </figcaption>
            </figure>
            <figure class="quote">
              <p>“We have 3 branches and one dashboard for everything. The reports are clean, staff permissions work properly, and setup took less than a day per branch.”</p>
              <figcaption class="who"><i>PM</i>
                <div><b>Priya Mehta</b><small>F&amp;B Manager, Spice Routes · Delhi</small>
                  <div class="stars">★★★★★</div>
                </div>
              </figcaption>
            </figure>
            <figure class="quote">
              <p>“Our kitchen staff love the KOT display. No more paper slips getting lost, no more shouting across the kitchen. Every order comes in clear with a timer.”</p>
              <figcaption class="who"><i>AS</i>
                <div><b>Amit Sharma</b><small>Head Chef, Coastal Kitchen · Mumbai</small>
                  <div class="stars">★★★★★</div>
                </div>
              </figcaption>
            </figure>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <!-- FAQ -->
    <section id="faq" style="background:var(--navy)">
      <div class="wrap">
        <h2>Questions we get asked a lot.</h2>
        <div class="faq">
          <details>
            <summary>Do my customers need to download an app?</summary>
            <p>No. The QR menu opens in their browser on any phone. No app, no login, no friction.</p>
          </details>
          <details>
            <summary>Can I use my existing thermal printer?</summary>
            <p>Yes. DinoviX works with any ESC/POS-compatible 80mm or 57mm thermal printer connected over your WiFi network (TCP/IP). No drivers needed.</p>
          </details>
          <details>
            <summary>What happens when my internet goes down?</summary>
            <p>The POS and kitchen display continue to work as long as your local WiFi is up. Orders already in the system remain accessible. Cloud sync resumes when connectivity returns.</p>
          </details>
          <details>
            <summary>Is GST billing supported?</summary>
            <p>Yes. DinoviX supports CGST/SGST/IGST, multiple tax slabs per item, and tax-inclusive and tax-exclusive pricing. Bills and reports are GST-compliant.</p>
          </details>
          <details>
            <summary>How many restaurants can I manage?</summary>
            <p>Starter supports 1 branch, Growth supports 3 branches, and Enterprise is unlimited. Each branch can have its own menu, staff, tables and reports, all managed from one admin account.</p>
          </details>
          <details>
            <summary>Can I try it before paying?</summary>
            <p>Yes. Every plan includes a free trial with no credit card required. If you decide DinoviX isn't for you, just don't renew.</p>
          </details>
          <details>
            <summary>Do you offer support in Hindi?</summary>
            <p>Yes. Our support team is available in English and Hindi via WhatsApp, email and phone during business hours (9 AM – 8 PM IST).</p>
          </details>
        </div>
      </div>
    </section>

    <!-- CTA -->
    <section class="cta on-dark">
      <div class="wrap">
        <h2>Ready to modernize your restaurant?</h2>
        <p>Take control of your restaurant operations with smarter technology. Start your DinoviX journey today.</p>
        <div class="cta-row">
          <a href="/register" class="btn btn-fire">Get started</a>
          <a href="https://wa.me/919593026451?text=Hello%20DinoviX%2C%20I%20want%20to%20know%20more%20about%20your%20Restaurant%20ERP." class="btn btn-line">Contact sales on WhatsApp</a>
        </div>
        <small>No credit card · No setup fee · Cancel anytime</small>
      </div>
    </section>
  </main>

  <footer>
    <div class="wrap">
      <div class="f-grid">
        <div><img src="<?= base_url('images/logo2.png') ?>" alt="DinoviX">
          <p style="max-width:30ch">Modern restaurant management for the Indian food industry. QR ordering, live kitchen display, POS and billing in one platform.</p>
        </div>
        <div>
          <h4>Product</h4><a href="#features">Features</a><a href="#qr">QR ordering</a><a href="#kitchen">Kitchen display</a><a href="#delivery">Delivery dispatch</a><a href="#pricing">Pricing</a><a href="/login">Login</a><a href="/book">Book a table</a>
        </div>
        <div>
          <h4>Support</h4><a href="mailto:info.DinoviX@gmail.com">Email support</a><a href="https://wa.me/919593026451?text=Hello%20DinoviX%2C%20I%20want%20to%20know%20more%20about%20your%20Restaurant%20ERP.">WhatsApp</a><a href="#">Documentation</a><a href="#">Setup guide</a>
        </div>
        <div>
          <h4>Legal</h4><a href="#">Privacy policy</a><a href="#">Terms of service</a><a href="#">Refund policy</a>
        </div>
      </div>
      <div class="f-bot"><span>© 2026 DinoviX · Made with ❤️ in India</span><span>Contact: <a href="mailto:info.DinoviX@gmail.com" style="display:inline;color:#fff">info.DinoviX@gmail.com</a></span></div>
    </div>
  </footer>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/lenis@1.1.13/dist/lenis.min.js"></script>
  <script>
    // Mobile menu
    var burger = document.getElementById('burger'),
      menu = document.getElementById('menu');
    burger.addEventListener('click', function() {
      var o = menu.classList.toggle('open');
      burger.setAttribute('aria-expanded', o)
    });
    menu.querySelectorAll('a').forEach(function(a) {
      a.addEventListener('click', function() {
        menu.classList.remove('open');
        burger.setAttribute('aria-expanded', false)
      })
    });

    // Phone demo: add items
    document.querySelectorAll('.mi .add').forEach(function(b) {
      b.addEventListener('click', function() {
        b.textContent = '✓';
        b.classList.add('on');
        b.classList.remove('add');
        var n = document.querySelectorAll('.mi .on').length;
        document.getElementById('fabN').textContent = n + ' item' + (n > 1 ? 's' : '') + ' in order';
      })
    });

    // Kitchen clock
    var clock = document.getElementById('clock');

    function tick() {
      if (clock) clock.textContent = new Date().toLocaleTimeString('en-IN', {
        hour12: false
      }) + ' IST'
    }
    tick();
    setInterval(function() {
      if (!document.hidden) tick()
    }, 1000);

    // Hero: new kitchen ticket arrives every few seconds
    (function() {
      var rail = document.getElementById('rail');
      if (!rail) return;
      var feed = [
        ['T10', '#1843', '2× Paneer Tikka<br>1× Dal Makhani'],
        ['T01', '#1844', '2× Mutton Rogan<br>2× Rumali Roti'],
        ['T04', '#1845', '1× Veg Thali<br>2× Masala Chaas'],
        ['T08', '#1846', '3× Chicken Roll<br>1× Fries']
      ];
      var i = 0;
      setInterval(function() {
        if (document.hidden) return;
        var f = feed[i++ % feed.length],
          s = document.createElement('div');
        s.className = 'slip';
        s.innerHTML = '<b><span>' + f[0] + ' ' + f[1] + '</span><span class="t">00:05</span></b>' + f[2] + '<em>NEW</em>';
        rail.appendChild(s);
        while (rail.children.length > 3) rail.removeChild(rail.firstChild);
      }, 3500);
    })();

    // ===== Animation layer =====
    (function() {
      var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
      var $ = function(q, c) {
        return Array.prototype.slice.call((c || document).querySelectorAll(q))
      };

      // hero headline: split into words
      var h = document.querySelector('.hero h1');
      if (h) {
        h.innerHTML = h.textContent.trim().split(/\s+/).map(function(w, i) {
          return '<span class="w"><span style="--i:' + i + '">' + w + '</span></span>'
        }).join(' ')
      }

      // tag elements for scroll reveal
      function tag(sel, cls, step, mod) {
        $(sel).forEach(function(el, i) {
          el.classList.add('rv');
          if (cls) el.classList.add(cls);
          if (step) el.style.setProperty('--d', ((i % mod) * step).toFixed(2) + 's')
        })
      }
      tag('.wrap>h2');
      tag('.wrap>.lead');
      tag('.numbers .wrap>div', 'z', .1, 4);
      tag('.photos img', '', .15, 3);
      tag('.row', '', .05, 3);
      tag('.show>:first-child', 'l');
      tag('.show.flip>:first-child', 'l');
      tag('.show>:last-child', 'r');
      tag('.mi', 'r', .12, 3);
      tag('.steps li', '', .14, 4);
      tag('.kot', 'z', .12, 4);
      tag('.how>div', '', .18, 3);
      tag('.plan', '', .14, 4);
      tag('.quote', 'z', .14, 3);
      tag('.faq details', '', .07, 7);
      tag('.cta .wrap>*', '', .12, 5);
      tag('.f-grid>div', '', .1, 4);

      var io = new IntersectionObserver(function(es) {
        es.forEach(function(e) {
          if (!e.isIntersecting) return;
          var el = e.target;
          io.unobserve(el);
          el.classList.add('in');
          var d = parseFloat(el.style.getPropertyValue('--d')) || 0;
          setTimeout(function() {
            el.classList.add('done')
          }, (d + 1) * 1000);
        })
      }, {
        threshold: .12,
        rootMargin: '0px 0px -6% 0px'
      });
      $('.rv').forEach(function(el) {
        io.observe(el)
      });
      window.addEventListener('load', function() {
        setTimeout(function() {
          $('.rv').forEach(function(el) {
            el.classList.add('in', 'done')
          })
        }, 4000)
      });

      // count-up numbers
      function fmt(n, dec, comma) {
        return comma ? n.toLocaleString('en-IN', {
          minimumFractionDigits: dec,
          maximumFractionDigits: dec
        }) : n.toFixed(dec)
      }
      var co = new IntersectionObserver(function(es) {
        es.forEach(function(e) {
          if (!e.isIntersecting) return;
          var el = e.target;
          co.unobserve(el);
          var m = el.textContent.match(/^([^\d]*)([\d,.]+)(.*)$/);
          if (!m || reduce) return;
          var to = parseFloat(m[2].replace(/,/g, '')),
            dec = (m[2].split('.')[1] || '').length,
            comma = m[2].indexOf(',') > -1,
            t0 = performance.now(),
            dur = 1600;
          (function step(t) {
            var p = Math.min(1, (t - t0) / dur),
              k = 1 - Math.pow(1 - p, 4);
            el.textContent = m[1] + fmt(to * k, dec, comma) + m[3];
            if (p < 1) requestAnimationFrame(step)
          })(t0);
        })
      }, {
        threshold: .6
      });
      $('.numbers strong,.chip strong').forEach(function(el) {
        co.observe(el)
      });

      // kitchen timers tick and re-colour as orders age
      function pad(n) {
        return (n < 10 ? '0' : '') + n
      }
      if (!reduce) setInterval(function() {
        if (document.hidden) return;
        $('.kot').forEach(function(k) {
          var t = k.querySelector('.tm'),
            m = t.textContent.split(':'),
            sec = (+m[0]) * 60 + (+m[1]) + 1;
          if (sec >= 12 * 60) sec = 5;
          t.textContent = pad(Math.floor(sec / 60)) + ':' + pad(sec % 60);
          k.classList.toggle('late', sec >= 360);
          k.classList.toggle('warn', sec >= 180 && sec < 360);
        });
      }, 1000);

      // phone: bump the order bar on add
      $('.mi .add').forEach(function(b) {
        b.addEventListener('click', function() {
          var f = document.querySelector('.fab');
          f.classList.remove('bump');
          void f.offsetWidth;
          f.classList.add('bump');
        })
      });

      // cursor spotlight on cards
      $('.plan,.quote').forEach(function(c) {
        c.addEventListener('pointermove', function(e) {
          var r = c.getBoundingClientRect();
          c.style.setProperty('--mx', (e.clientX - r.left) + 'px');
          c.style.setProperty('--my', (e.clientY - r.top) + 'px');
        })
      });

      // scroll progress + CTA parallax
      var prog = document.getElementById('prog'),
        cta = document.querySelector('.cta'),
        tick = false;

      function onScroll() {
        var max = document.documentElement.scrollHeight - innerHeight;
        prog.style.setProperty('--p', max > 0 ? Math.min(1, scrollY / max) : 0);
        if (cta && !reduce) {
          var r = cta.getBoundingClientRect();
          if (r.top < innerHeight && r.bottom > 0) cta.style.setProperty('--py', (-r.top * .18) + 'px')
        }
        tick = false;
      }
      addEventListener('scroll', function() {
        if (!tick) {
          tick = true;
          requestAnimationFrame(onScroll)
        }
      }, {
        passive: true
      });
      onScroll();
    })();

    // ===== Plugins: Lenis (smooth scroll) + GSAP ScrollTrigger (parallax) + graphics =====
    (function() {
      var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
      var $ = function(q, c) {
        return Array.prototype.slice.call((c || document).querySelectorAll(q))
      };
      var hasGsap = window.gsap && window.ScrollTrigger;
      if (hasGsap) gsap.registerPlugin(ScrollTrigger);

      // Lenis smooth scrolling
      if (window.Lenis && !reduce) {
        var lenis = new Lenis({
          duration: 1.15,
          smoothWheel: true
        });
        if (hasGsap) {
          lenis.on('scroll', ScrollTrigger.update);
          gsap.ticker.add(function(t) {
            lenis.raf(t * 1000)
          });
          gsap.ticker.lagSmoothing(0)
        } else {
          (function raf(t) {
            lenis.raf(t);
            requestAnimationFrame(raf)
          })(0)
        }
        $('a[href^="#"]').forEach(function(a) {
          a.addEventListener('click', function(e) {
            var id = a.getAttribute('href');
            if (id.length < 2) return;
            var t = document.querySelector(id);
            if (t) {
              e.preventDefault();
              lenis.scrollTo(t, {
                offset: -68
              })
            }
          })
        });
      }

      // fork & knife ornament above every section heading
      $('.wrap>h2').forEach(function(h) {
        var o = document.createElement('div');
        o.className = 'orn';
        o.setAttribute('aria-hidden', 'true');
        o.innerHTML = '<i></i><svg><use href="#g-fork"/></svg><i></i>';
        h.parentNode.insertBefore(o, h);
      });

      // illustrated food graphics: [host, symbol, css, size, parallax speed, extra class]
      var q = document.querySelector('.quotes'),
        qs = q && q.closest('section');
      if (qs) qs.id = qs.id || 'reviews';
      var cfg = [
        ['.hero-grid', 'g-burger', 'right:-30px;top:-44px', 112, -.35, 'hm'],
        ['.hero-grid', 'g-chili', 'left:46%;top:-10px', 70, .3, 'hm'],
        ['.hero-grid', 'g-pizza', 'right:34%;bottom:-52px', 104, .35, ''],
        ['#features', 'g-chili', 'right:5%;top:70px', 84, -.3, ''],
        ['#features', 'g-tomato', 'right:14%;top:320px', 66, .25, ''],
        ['#qr', 'g-tomato', 'left:2%;bottom:50px', 98, .25, ''],
        ['#qr', 'g-leaf', 'right:4%;top:50px', 82, -.25, ''],
        ['#kitchen', 'g-cloche', 'right:3%;top:40px', 112, -.3, ''],
        ['#kitchen', 'g-chili', 'left:3%;bottom:40px', 80, .3, ''],
        ['#delivery', 'g-chai', 'right:4%;bottom:50px', 92, -.25, ''],
        ['#delivery', 'g-burger', 'left:3%;top:40px', 90, .25, ''],
        ['#how-it-works', 'g-bowl', 'right:4%;top:40px', 112, -.3, ''],
        ['#pricing', 'g-pizza', 'left:3%;top:60px', 100, .25, ''],
        ['#pricing', 'g-cloche', 'right:3%;bottom:40px', 92, -.25, ''],
        ['#reviews', 'g-bowl', 'left:3%;top:50px', 96, .25, ''],
        ['#faq', 'g-leaf', 'right:4%;top:40px', 82, -.2, ''],
        ['.cta', 'g-pizza', 'left:5%;bottom:30px', 150, .3, ''],
        ['.cta', 'g-burger', 'right:5%;top:40px', 140, -.3, '']
      ];
      cfg.forEach(function(c) {
        var host = document.querySelector(c[0]);
        if (!host) return;
        var d = document.createElement('span');
        d.className = 'deco' + (c[5] ? ' ' + c[5] : '');
        d.setAttribute('aria-hidden', 'true');
        d.style.cssText = c[2];
        d.style.setProperty('--w', c[3]);
        d.style.setProperty('--fd', (-Math.random() * 6).toFixed(1) + 's');
        d.innerHTML = '<svg viewBox="0 0 120 120"><use href="#' + c[1] + '"/></svg>';
        host.appendChild(d);
        if (hasGsap && !reduce) gsap.to(d, {
          y: c[4] * 170,
          rotation: c[4] * 22,
          ease: 'none',
          scrollTrigger: {
            trigger: host,
            start: 'top bottom',
            end: 'bottom top',
            scrub: .9
          }
        });
      });
    })();
  </script>
</body>

</html>