<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>RFID Login</title>
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
    font-family: 'Segoe UI', Arial, sans-serif;
    color: #fff;
  }

  .card {
    background: rgba(255,255,255,0.07);
    backdrop-filter: blur(16px);
    border: 1px solid rgba(255,255,255,0.15);
    border-radius: 24px;
    padding: 48px 40px;
    width: 360px;
    text-align: center;
    box-shadow: 0 20px 60px rgba(0,0,0,0.4);
  }

  .logo {
    width: 90px;
    height: 90px;
    background: linear-gradient(135deg, #e94560, #0f3460);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 24px;
    font-size: 40px;
  }

  h1 { font-size: 22px; font-weight: 700; margin-bottom: 6px; }
  p.sub { font-size: 13px; color: rgba(255,255,255,0.55); margin-bottom: 36px; }

  .rfid-ring {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    border: 3px solid rgba(255,255,255,0.1);
    margin: 0 auto 28px;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
  }
  .rfid-ring::before {
    content: '';
    position: absolute;
    inset: -10px;
    border-radius: 50%;
    border: 3px solid transparent;
    border-top-color: #e94560;
    animation: spin 1.4s linear infinite;
  }
  .rfid-ring::after {
    content: '';
    position: absolute;
    inset: -22px;
    border-radius: 50%;
    border: 3px solid transparent;
    border-top-color: rgba(233,69,96,0.35);
    animation: spin 2s linear infinite reverse;
  }
  @keyframes spin { to { transform: rotate(360deg); } }

  .rfid-icon { font-size: 42px; }

  #status-msg {
    font-size: 15px;
    color: rgba(255,255,255,0.75);
    margin-bottom: 32px;
    min-height: 44px;
    line-height: 1.5;
  }

  .badge {
    display: inline-block;
    padding: 6px 18px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.5px;
    margin-bottom: 24px;
  }
  .badge-waiting  { background: rgba(255,255,255,0.12); }
  .badge-granted  { background: rgba(40,167,69,0.3); color: #5ce65c; border: 1px solid #28a745; }
  .badge-denied   { background: rgba(220,53,69,0.3); color: #ff6b7a; border: 1px solid #dc3545; }

  .divider { border: none; border-top: 1px solid rgba(255,255,255,0.1); margin: 20px 0; }

  .footer { font-size: 11px; color: rgba(255,255,255,0.3); }
</style>
</head>
<body>

<div class="card">
  <div class="logo">&#128272;</div>
  <h1>RFID Access Control</h1>
  <p class="sub">Scan your card to log in</p>

  <div class="rfid-ring" id="ring">
    <span class="rfid-icon">&#128148;</span>
  </div>

  <div id="badge" class="badge badge-waiting">WAITING</div>
  <div id="status-msg">Please tap your RFID card<br>on the reader.</div>

  <hr class="divider">
  <p class="footer">No account? <a href="signup.php" style="color:#4da6ff;text-decoration:none;">Register your card</a></p>
</div>

<script>
// The ESP32 POSTs to api/rfid_scan.php and returns a token.
// We poll api/check_login.php?token=<token> every second.
// Token is shared via localStorage so the polling page stays in sync
// even if the ESP32 web response and the browser are separate windows.

// Browser polls check_login.php every second automatically.
// When ESP32 posts a card scan, the session is created server-side
// and the next poll picks it up — no token passing needed.
setInterval(async () => {
  try {
    const res  = await fetch('api/check_login.php');
    const data = await res.json();
    if (data.status === 'ok') {
      setBadge('granted', 'ACCESS GRANTED');
      document.getElementById('status-msg').textContent = 'Login successful! Redirecting…';
      setTimeout(() => { window.location.href = data.redirect; }, 800);
    }
  } catch (e) {}
}, 1000);

// Also poll rfid_scans to update the UI badge when a card is tapped
setInterval(async () => {
  try {
    const res  = await fetch('api/check_scan.php');
    const data = await res.json();
    if (data.status === 'none') return;
    if (data.registered) {
      setBadge('granted', 'CARD DETECTED');
      document.getElementById('status-msg').textContent = 'Card recognised! Logging in…';
    } else {
      setBadge('denied', 'NOT REGISTERED');
      document.getElementById('status-msg').innerHTML =
        'Card not registered.<br><a href="signup.php" style="color:#4da6ff;font-weight:600;">Sign up here &rarr;</a>';
    }
  } catch (e) {}
}, 1200);

function setBadge(type, text) {
  const b = document.getElementById('badge');
  b.className = 'badge badge-' + type;
  b.textContent = text;
}
</script>
</body>
</html>
