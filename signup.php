<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign Up &mdash; RFID Access</title>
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
    padding: 24px;
  }

  .card {
    background: rgba(255,255,255,0.07);
    backdrop-filter: blur(16px);
    border: 1px solid rgba(255,255,255,0.15);
    border-radius: 24px;
    padding: 44px 40px;
    width: 100%;
    max-width: 420px;
    text-align: center;
    box-shadow: 0 20px 60px rgba(0,0,0,0.4);
  }

  .logo {
    width: 80px; height: 80px;
    background: linear-gradient(135deg, #e94560, #0f3460);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 20px;
    font-size: 34px;
  }

  h1 { font-size: 21px; font-weight: 700; margin-bottom: 4px; }
  .sub { font-size: 13px; color: rgba(255,255,255,0.5); margin-bottom: 28px; }

  /* ---- STEP INDICATOR ---- */
  .steps { display: flex; align-items: center; justify-content: center; gap: 8px; margin-bottom: 28px; }
  .step {
    width: 28px; height: 28px; border-radius: 50%;
    border: 2px solid rgba(255,255,255,0.2);
    display: flex; align-items: center; justify-content: center;
    font-size: 12px; font-weight: 700;
    color: rgba(255,255,255,0.35);
    transition: all .3s;
  }
  .step.active { border-color: #e94560; color: #e94560; }
  .step.done   { background: #e94560; border-color: #e94560; color: #fff; }
  .step-line   { flex: 1; max-width: 40px; height: 2px; background: rgba(255,255,255,0.12); border-radius: 2px; }

  /* ---- RFID RING ---- */
  .rfid-wrap { margin: 0 auto 24px; position: relative; width: 120px; height: 120px; }
  .rfid-ring {
    width: 120px; height: 120px;
    border-radius: 50%;
    border: 3px solid rgba(255,255,255,0.08);
    display: flex; align-items: center; justify-content: center;
    position: relative;
  }
  .rfid-ring::before {
    content: '';
    position: absolute; inset: -10px; border-radius: 50%;
    border: 3px solid transparent;
    border-top-color: #e94560;
    animation: spin 1.4s linear infinite;
  }
  .rfid-ring::after {
    content: '';
    position: absolute; inset: -22px; border-radius: 50%;
    border: 3px solid transparent;
    border-top-color: rgba(233,69,96,0.3);
    animation: spin 2s linear infinite reverse;
  }
  .rfid-ring.success::before { border-top-color: #28a745; }
  .rfid-ring.success::after  { border-top-color: rgba(40,167,69,0.3); }
  .rfid-ring.paused::before,
  .rfid-ring.paused::after   { animation-play-state: paused; }
  @keyframes spin { to { transform: rotate(360deg); } }
  .rfid-icon { font-size: 40px; }

  #scan-msg {
    font-size: 14px; color: rgba(255,255,255,0.7);
    margin-bottom: 8px; min-height: 20px;
  }
  .uid-display {
    font-family: monospace; font-size: 13px;
    color: #4da6ff; background: rgba(77,166,255,0.1);
    border: 1px solid rgba(77,166,255,0.25);
    border-radius: 8px; padding: 8px 14px;
    margin-bottom: 20px;
    display: none;
  }

  /* ---- FORM ---- */
  #form-section { display: none; text-align: left; }

  .field { margin-bottom: 16px; }
  label  { display: block; font-size: 12px; color: rgba(255,255,255,0.5); margin-bottom: 6px; letter-spacing: 0.5px; text-transform: uppercase; }
  input[type=text], input[type=email] {
    width: 100%; padding: 12px 16px;
    background: rgba(255,255,255,0.06);
    border: 1px solid rgba(255,255,255,0.15);
    border-radius: 10px;
    color: #fff; font-size: 14px;
    outline: none; transition: border-color .2s;
  }
  input:focus { border-color: #e94560; }
  input::placeholder { color: rgba(255,255,255,0.25); }

  .btn {
    width: 100%; padding: 13px;
    border: none; border-radius: 10px;
    font-size: 15px; font-weight: 700;
    cursor: pointer; transition: opacity .2s;
    margin-top: 4px;
  }
  .btn:hover { opacity: .88; }
  .btn-primary { background: linear-gradient(135deg, #e94560, #c73652); color: #fff; }
  .btn-secondary {
    background: rgba(255,255,255,0.07);
    border: 1px solid rgba(255,255,255,0.15);
    color: rgba(255,255,255,0.7);
    margin-top: 10px;
  }

  .alert {
    padding: 10px 14px; border-radius: 8px;
    font-size: 13px; margin-bottom: 14px; display: none;
  }
  .alert-error   { background: rgba(220,53,69,0.2); border: 1px solid #dc3545; color: #ff6b7a; }
  .alert-success { background: rgba(40,167,69,0.2); border: 1px solid #28a745; color: #5ce65c; }

  .divider { border: none; border-top: 1px solid rgba(255,255,255,0.1); margin: 20px 0; }
  .footer  { font-size: 12px; color: rgba(255,255,255,0.35); }
  .footer a { color: #4da6ff; text-decoration: none; }
</style>
</head>
<body>
<div class="card">
  <div class="logo">&#128100;</div>
  <h1>Create Account</h1>
  <p class="sub">Register your RFID card to get access</p>

  <div class="steps">
    <div class="step active" id="s1">1</div>
    <div class="step-line"></div>
    <div class="step" id="s2">2</div>
    <div class="step-line"></div>
    <div class="step" id="s3">&#10003;</div>
  </div>

  <!-- Step 1: Scan card -->
  <div id="step1">
    <div class="rfid-wrap">
      <div class="rfid-ring" id="ring"><span class="rfid-icon">&#128272;</span></div>
    </div>
    <div id="scan-msg">Tap your RFID card on the reader</div>
    <div class="uid-display" id="uid-display"></div>
  </div>

  <!-- Step 2: Fill details -->
  <div id="form-section">
    <div class="alert alert-error" id="err-msg"></div>
    <div class="field">
      <label>Full Name *</label>
      <input type="text" id="inp-name" placeholder="Enter your name" required>
    </div>
    <div class="field">
      <label>Email (optional)</label>
      <input type="email" id="inp-email" placeholder="your@email.com">
    </div>
    <div class="field">
      <label>Card UID</label>
      <input type="text" id="inp-uid" readonly style="cursor:not-allowed;color:#4da6ff;">
    </div>
    <button class="btn btn-primary" onclick="submitForm()">Create Account</button>
    <button class="btn btn-secondary" onclick="resetToScan()">&#8592; Tap a different card</button>
  </div>

  <hr class="divider">
  <p class="footer">Already registered? <a href="login.php">Login here</a></p>
</div>

<script>
let capturedUID = '';
let pollTimer   = null;
let polling     = true;

function startPolling() {
  polling = true;
  pollTimer = setInterval(pollScan, 1200);
}

async function pollScan() {
  if (!polling) return;
  try {
    const res  = await fetch('api/check_scan.php');
    const data = await res.json();

    if (data.status === 'none') return;

    if (data.registered) {
      // Card already in DB → send to login
      stopPolling();
      document.getElementById('scan-msg').textContent = 'Card already registered! Redirecting to login…';
      setTimeout(() => { window.location.href = 'login.php'; }, 1500);
      return;
    }

    // Unregistered card captured
    if (data.uid && data.uid !== capturedUID) {
      capturedUID = data.uid;
      stopPolling();
      showForm(data.uid);
    }
  } catch(e) {}
}

function stopPolling() {
  polling = false;
  clearInterval(pollTimer);
}

function showForm(uid) {
  document.getElementById('ring').classList.add('success', 'paused');
  document.getElementById('scan-msg').textContent = 'Card detected!';

  const uidEl = document.getElementById('uid-display');
  uidEl.textContent = 'UID: ' + uid;
  uidEl.style.display = 'block';

  document.getElementById('s1').className = 'step done';
  document.getElementById('s2').className = 'step active';

  setTimeout(() => {
    document.getElementById('step1').style.display    = 'none';
    document.getElementById('uid-display').style.display = 'none';
    document.getElementById('form-section').style.display = 'block';
    document.getElementById('inp-uid').value = uid;
    document.getElementById('inp-name').focus();
  }, 600);
}

function resetToScan() {
  capturedUID = '';
  document.getElementById('step1').style.display    = 'block';
  document.getElementById('form-section').style.display = 'none';
  document.getElementById('err-msg').style.display  = 'none';
  document.getElementById('ring').classList.remove('success','paused');
  document.getElementById('scan-msg').textContent   = 'Tap your RFID card on the reader';
  document.getElementById('uid-display').style.display = 'none';
  document.getElementById('s1').className = 'step active';
  document.getElementById('s2').className = 'step';
  startPolling();
}

async function submitForm() {
  const name  = document.getElementById('inp-name').value.trim();
  const email = document.getElementById('inp-email').value.trim();
  const uid   = document.getElementById('inp-uid').value.trim();
  const errEl = document.getElementById('err-msg');

  errEl.style.display = 'none';

  if (!name) {
    errEl.textContent    = 'Please enter your name.';
    errEl.style.display  = 'block';
    return;
  }

  try {
    const res  = await fetch('api/register.php', {
      method:  'POST',
      headers: { 'Content-Type': 'application/json' },
      body:    JSON.stringify({ name, email, uid }),
    });
    const data = await res.json();

    if (!res.ok) {
      errEl.textContent   = data.error || 'Registration failed.';
      errEl.style.display = 'block';
      return;
    }

    // Auto-login: poll check_login with the returned token
    document.getElementById('s2').className = 'step done';
    document.getElementById('s3').className = 'step active';

    const loginRes  = await fetch('api/check_login.php?token=' + encodeURIComponent(data.token));
    const loginData = await loginRes.json();

    if (loginData.status === 'ok') {
      window.location.href = loginData.redirect;
    } else {
      // Token used up — go to login page
      window.location.href = 'login.php';
    }
  } catch(e) {
    errEl.textContent   = 'Network error. Try again.';
    errEl.style.display = 'block';
  }
}

startPolling();
</script>
</body>
</html>
