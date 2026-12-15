<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Acceptable Use Policy - HSC Asset Management System</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600&family=IBM+Plex+Serif:wght@500;600&display=swap" rel="stylesheet">
<style>
  :root {
    --paper: #fafafa;
    --surface: #ffffff;
    --ink: #1c2430;
    --muted: #5b6573;
    --rule: #dcdcd5;
    --accent: #0A5C3E;
    --alert: #b4321f;
    --serif: "IBM Plex Serif", Georgia, "Times New Roman", serif;
    --sans: "IBM Plex Sans", -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
  }
  @media (prefers-color-scheme: dark) {
    :root {
      --paper: #12161c;
      --surface: #181d25;
      --ink: #e8ebef;
      --muted: #9aa4b2;
      --rule: #2a313b;
      --accent: #10A368;
      --alert: #ef8b7a;
    }
  }
  * { box-sizing: border-box; }
  html { scroll-behavior: smooth; }
  @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }
  body {
    margin: 0;
    background: var(--paper);
    color: var(--ink);
    font-family: var(--sans);
    font-size: 17px;
    line-height: 1.65;
    -webkit-font-smoothing: antialiased;
    position: relative;
  }
  body::before {
    content: "";
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 500px;
    height: 500px;
    background-image: url('{{ asset("images/hsc-logo.png") }}');
    background-size: contain;
    background-repeat: no-repeat;
    background-position: center;
    opacity: 0.03;
    pointer-events: none;
    z-index: 0;
  }
  a { color: var(--accent); text-underline-offset: 3px; }
  a:focus-visible { outline: 2px solid var(--accent); outline-offset: 3px; border-radius: 2px; }
  .page { max-width: 1080px; margin: 0 auto; padding: 0 24px; position: relative; z-index: 1; }
  /* Masthead */
  .masthead { display: flex; align-items: center; justify-content: space-between; padding: 22px 0; border-bottom: 1px solid var(--rule); }
  .wordmark { display: flex; align-items: center; gap: 12px; text-decoration: none; color: var(--ink); }
  .wordmark b {
    font-family: var(--serif); font-weight: 600; font-size: 15px;
    border: 1.5px solid var(--ink); padding: 3px 7px; letter-spacing: .02em;
  }
  .wordmark span { font-size: 15px; font-weight: 500; line-height: 1.25; }
  .wordmark small { display: block; font-weight: 400; color: var(--muted); font-size: 13px; }
  .home { font-size: 15px; font-weight: 500; }
  /* Hero */
  .hero { display: block; padding: 40px 0 32px; }
  .hero > div { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
  .hero h1 {
    font-family: var(--serif); font-weight: 600;
    font-size: 24px; line-height: 1.3; letter-spacing: -.01em;
    margin: 0;
  }
  .back-link {
    font-size: 15px; font-weight: 500; color: var(--accent); text-decoration: none;
    display: inline-flex; align-items: center; gap: 6px;
  }
  .back-link:hover { text-decoration: underline; }
  .lede { font-size: 19px; line-height: 1.55; color: var(--muted); max-width: 34em; margin: 0 0 12px; }
  .updated { font-size: 14px; color: var(--muted); margin: 0; }
  /* Layout: rail + content */
  .layout { display: grid; grid-template-columns: 210px minmax(0, 1fr); gap: 56px; padding-bottom: 80px; border-top: 1px solid var(--rule); padding-top: 40px; }
  .rail { position: sticky; top: 28px; align-self: start; font-size: 15px; }
  .rail p { margin: 0 0 10px; font-weight: 600; font-size: 14px; color: var(--muted); }
  .rail ol { list-style: none; margin: 0; padding: 0; border-left: 1px solid var(--rule); }
  .rail a {
    display: block; padding: 6px 0 6px 14px; margin-left: -1px;
    border-left: 2px solid transparent; color: var(--muted); text-decoration: none;
  }
  .rail a:hover { color: var(--ink); }
  .rail a.on { color: var(--ink); border-left-color: var(--accent); font-weight: 500; }
  main { max-width: 680px; }
  /* Short version */
  .short { margin: 0 0 40px; padding: 0 0 0 22px; border-left: 3px solid var(--accent); }
  .short h2 { font-family: var(--serif); font-size: 20px; margin: 0 0 10px; }
  .short ul { margin: 0; padding-left: 18px; }
  .short li { margin: 6px 0; }
  /* Who to tell */
  .tell { margin: 0 0 56px; }
  .tell h2 { font-family: var(--serif); font-size: 20px; margin: 0 0 6px; }
  .tell > p { margin: 0 0 16px; color: var(--muted); }
  .tell-row { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; padding: 14px 0; border-top: 1px solid var(--rule); }
  .tell-row:last-child { border-bottom: 1px solid var(--rule); }
  .tell-row strong { font-weight: 600; }
  .tell-row span { color: var(--muted); }
  /* Sections */
  .sec { display: grid; grid-template-columns: 56px minmax(0, 1fr); margin-bottom: 32px; scroll-margin-top: 24px; }
  .sec:last-of-type { margin-bottom: 16px; }
  .sec-num { font-family: var(--serif); font-size: 34px; line-height: 1.1; color: var(--accent); font-weight: 500; }
  .sec h2 { font-family: var(--serif); font-weight: 600; font-size: 28px; line-height: 1.2; margin: 0 0 14px; letter-spacing: -.01em; }
  .sec p { margin: 0 0 14px; }
  .clause { display: grid; grid-template-columns: 44px minmax(0, 1fr); padding: 16px 0; border-top: 1px solid var(--rule); }
  .clause:last-of-type { border-bottom: 1px solid var(--rule); }
  .ref { font-size: 14px; color: var(--muted); font-variant-numeric: tabular-nums; padding-top: 3px; }
  .clause h3 { font-size: 17px; font-weight: 600; margin: 0 0 4px; }
  .clause p { margin: 0; color: var(--muted); }
  /* Prohibited table */
  table { width: 100%; border-collapse: collapse; margin: 6px 0 20px; }
  th { text-align: left; font-size: 14px; font-weight: 500; color: var(--muted); padding: 0 0 8px; border-bottom: 1.5px solid var(--ink); }
  td { padding: 13px 16px 13px 0; border-bottom: 1px solid var(--rule); vertical-align: top; }
  td:first-child { font-weight: 600; width: 36%; white-space: nowrap; }
  td:first-child::before {
    content: ""; display: inline-block; width: 8px; height: 8px; margin-right: 10px;
    background: var(--alert); transform: rotate(45deg);
  }
  td:last-child { color: var(--muted); padding-right: 0; }
  .consequence { border-left: 3px solid var(--alert); padding: 2px 0 2px 18px; margin: 24px 0 0; font-weight: 500; }
  /* Action buttons */
  .actions { display: flex; gap: 16px; margin: 48px 0 32px; flex-wrap: wrap; }
  .btn {
    padding: 12px 24px; border-radius: 6px; font-weight: 500; text-decoration: none;
    display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s; font-size: 15px;
  }
  .btn-secondary {
    background: var(--surface); color: var(--ink); border: 1.5px solid var(--rule);
  }
  .btn-secondary:hover { border-color: var(--accent); }
  .btn-primary {
    background: var(--accent); color: white; border: 1.5px solid var(--accent);
  }
  .btn-primary:hover { background: #0E7C54; border-color: #0E7C54; }
  footer { border-top: 1px solid var(--rule); }
  .foot { display: flex; flex-wrap: wrap; gap: 8px 24px; justify-content: space-between; padding: 24px 0 40px; font-size: 14px; color: var(--muted); }
  @media (max-width: 880px) {
    .hero { padding: 40px 0; }
    .layout { grid-template-columns: 1fr; gap: 28px; }
    .rail { position: static; }
    .rail ol { display: flex; flex-wrap: wrap; gap: 4px 18px; border-left: 0; }
    .rail a { padding: 4px 0; border-left: 0; }
    .rail a.on { text-decoration: underline; text-underline-offset: 4px; }
  }
  @media (max-width: 560px) {
    body { font-size: 16px; }
    .sec { grid-template-columns: 1fr; }
    .sec-num { font-size: 26px; margin-bottom: 2px; }
    .tell-row { grid-template-columns: 1fr; gap: 4px; }
    td:first-child { white-space: normal; width: auto; }
    table, tbody, tr, td { display: block; }
    thead { display: none; }
    tr { padding: 12px 0; border-bottom: 1px solid var(--rule); }
    td { border: 0; padding: 0 0 2px; }
  }
  @media print {
    .masthead .home, .rail, .actions { display: none; }
    .layout { grid-template-columns: 1fr; }
    body { background: #fff; color: #000; }
  }
</style>
</head>
<body>
<div class="page">
  <section class="hero">
    <div>
      <div>
        <h1>Acceptable Use Policy</h1>
        <p class="updated">Last updated {{ date('j F Y') }}</p>
      </div>
      <a href="{{ route('login') }}" class="back-link">
        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back to Login
      </a>
    </div>
  </section>
  <div class="layout">
    <nav class="rail" aria-label="On this page">
      <p>On this page</p>
      <ol>
        <li><a href="#purpose">Purpose</a></li>
        <li><a href="#security">Account security</a></li>
        <li><a href="#custody">Asset custody</a></li>
        <li><a href="#offboarding">Offboarding and transfers</a></li>
        <li><a href="#compliance">Compliance and audit</a></li>
      </ol>
    </nav>
    <main>
      <div class="short">
        <h2>The short version</h2>
        <p>Keep your password private and use only the access your role allows. Assets checked out to your Employment Number are your responsibility until you return them. Record transfers, condition updates, maintenance and location changes promptly and accurately. Report problems straight away. Every action in the system is logged and can be audited.</p>
      </div>
      <section class="sec" id="purpose">
        <div class="sec-num">1</div>
        <div>
          <h2>Purpose</h2>
          <p>This policy establishes rules for the responsible use of the Health Service Commission (HSC) Asset Management System and the custody of organizational assets assigned through it.</p>
        </div>
      </section>
      <section class="sec" id="security">
        <div class="sec-num">2</div>
        <div>
          <h2>Account security and confidentiality</h2>
          <div class="clause">
            <span class="ref">2.1</span>
            <div>
              <h3>Credential protection</h3>
              <p>Users must keep their login credentials strictly confidential. Sharing passwords or allowing unauthorized persons to access your account is prohibited.</p>
            </div>
          </div>
          <div class="clause">
            <span class="ref">2.2</span>
            <div>
              <h3>Authorized access</h3>
              <p>You may only view, update, or manage asset records permitted under your assigned System Role (e.g., Standard User, Approver, Asset Manager, or Super Admin).</p>
            </div>
          </div>
          <div class="clause">
            <span class="ref">2.3</span>
            <div>
              <h3>Immediate reporting</h3>
              <p>Suspected unauthorized account access or compromised passwords must be reported immediately to the ICT / Asset Management Unit.</p>
            </div>
          </div>
        </div>
      </section>
      <section class="sec" id="custody">
        <div class="sec-num">3</div>
        <div>
          <h2>Asset custody and accountability</h2>
          <div class="clause">
            <span class="ref">3.1</span>
            <div>
              <h3>Personal responsibility</h3>
              <p>All hardware, equipment, and organizational assets checked out to your Employment Number remain the property of the Health Service Commission. You are responsible for their safekeeping and proper care.</p>
            </div>
          </div>
          <div class="clause">
            <span class="ref">3.2</span>
            <div>
              <h3>Accurate records</h3>
              <p>Users and Asset Managers must ensure all asset transfers, condition updates, maintenance logs, and location changes are recorded promptly and accurately in the system.</p>
            </div>
          </div>
          <div class="clause">
            <span class="ref">3.3</span>
            <div>
              <h3>Incident reporting</h3>
              <p>Loss, theft, or damage to any assigned asset must be reported immediately through the system and to your immediate supervisor or facility administrator.</p>
            </div>
          </div>
        </div>
      </section>
      <section class="sec" id="offboarding">
        <div class="sec-num">4</div>
        <div>
          <h2>Offboarding and transfers</h2>
          <p>Upon transfer to another facility/department, resignation, or termination of service, all assigned HSC assets must be formally returned and cleared in the Asset Management System prior to exit.</p>
        </div>
      </section>
      <section class="sec" id="compliance">
        <div class="sec-num">5</div>
        <div>
          <h2>Compliance and audit</h2>
          <p>All system actions are logged for audit and accountability purposes. The following activities are prohibited and may result in disciplinary action.</p>
          <table>
            <thead><tr><th scope="col">Prohibited activity</th><th scope="col">What it covers</th></tr></thead>
            <tbody>
              <tr><td>Unauthorized access</td><td>Misuse of the system or accessing restricted areas.</td></tr>
              <tr><td>Record falsification</td><td>Falsification of asset records or custody information.</td></tr>
              <tr><td>Asset negligence</td><td>Negligence resulting in asset loss or damage.</td></tr>
              <tr><td>Failure to report</td><td>Not reporting incidents or asset-related issues.</td></tr>
              <tr><td>Unauthorized transfer</td><td>Unauthorized transfer or lending of HSC assets.</td></tr>
            </tbody>
          </table>
          <p class="consequence">Violations may result in disciplinary action in accordance with Health Service Commission regulations and Zimbabwe Labour Law.</p>
        </div>
      </section>
    </main>
  </div>
</div>
<footer>
  <div class="page foot">
    <span>&copy; {{ date('Y') }} Health Service Commission, Zimbabwe. All rights reserved.</span>
  </div>
</footer>
<script>
  (function () {
    try {
      var links = document.querySelectorAll('.rail a');
      var map = {};
      links.forEach(function (a) { map[a.getAttribute('href').slice(1)] = a; });
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (e) {
          if (e.isIntersecting && map[e.target.id]) {
            links.forEach(function (a) { a.classList.remove('on'); });
            map[e.target.id].classList.add('on');
          }
        });
      }, { rootMargin: '0px 0px -65% 0px' });
      document.querySelectorAll('main .sec').forEach(function (s) { io.observe(s); });
    } catch (e) {}
  })();
</script>
</body>
</html>
