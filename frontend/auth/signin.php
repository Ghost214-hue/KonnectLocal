<?php
require_once __DIR__ . '/../../backend/api/auth/login.php';
require_once __DIR__ . '/../../router/Router.php';

$redirect_input = $_REQUEST['redirect'] ?? '';
$redirect_path = Router::resolve($redirect_input);
$redirect_token = $redirect_path ? Router::encode($redirect_path) : (Router::isEncoded($redirect_input) ? $redirect_input : '');
$home_url = Router::route('home');
$signup_url = Router::route('auth.signup');
if ($redirect_token !== '') {
    $signup_url .= (strpos($signup_url, '?') === false ? '?' : '&') . 'redirect=' . rawurlencode($redirect_token);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In — KonnectLocal</title>
  <link href="/KonnectLocal/frontend/assets/css/output.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="kl-page-bg min-h-screen flex">
  <!-- ==================== LEFT PANEL ==================== -->
  <div class="gradient-left hidden lg:flex flex-col justify-between w-[480px] min-h-screen p-10 shrink-0 shadow-[24px_0_70px_rgba(6,78,59,0.20)]">
    <a href="<?= htmlspecialchars($home_url) ?>" class="flex items-center gap-2.5 no-underline">
      <div class="w-9 h-9 bg-emerald-600 rounded-lg flex items-center justify-center">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.2">
          <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
        </svg>
      </div>
      <span class="text-white font-bold text-xl tracking-tight">KonnectLocal</span>
    </a>
    <div class="space-y-6">
      <div>
        <p class="text-emerald-400 text-sm font-semibold tracking-wider uppercase mb-3">Welcome Back</p>
        <h2 class="text-white text-4xl font-bold leading-tight">Good to see you again</h2>
        <p class="text-gray-400 mt-4 text-base">Sign in to manage your bookings, connect with pros, or continue offering your services.</p>
      </div>
      <ul class="space-y-3">
        <?php $features = [
          ['icon'=>'shield', 'text'=>'Your account is protected with secure encryption'],
          ['icon'=>'star',   'text'=>'Pick up right where you left off'],
          ['icon'=>'lock',   'text'=>'Payments and personal data kept safe'],
          ['icon'=>'clock',  'text'=>'24/7 support whenever you need it'],
        ]; ?>
        <?php foreach ($features as $f): ?>
        <li class="flex gap-3">
          <div class="w-7 h-7 rounded-full bg-emerald-900/60 flex items-center justify-center shrink-0 mt-0.5">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#4ade80" stroke-width="2.2">
              <?php if ($f['icon'] === 'shield'): ?><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><?php endif; ?>
              <?php if ($f['icon'] === 'star'):   ?><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/><?php endif; ?>
              <?php if ($f['icon'] === 'lock'):   ?><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/><?php endif; ?>
              <?php if ($f['icon'] === 'clock'):  ?><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/><?php endif; ?>
            </svg>
          </div>
          <span class="text-gray-300 text-sm"><?= htmlspecialchars($f['text']) ?></span>
        </li>
        <?php endforeach; ?>
      </ul>
      <div class="grid grid-cols-2 gap-3">
        <div class="rounded-xl border border-white/15 bg-white/10 p-4 shadow-[inset_0_1px_0_rgba(255,255,255,0.18)] backdrop-blur-xl">
          <p class="text-xl font-bold text-white">10k+</p>
          <p class="text-gray-400 text-xs mt-0.5">Jobs Completed</p>
        </div>
        <div class="rounded-xl border border-white/15 bg-white/10 p-4 shadow-[inset_0_1px_0_rgba(255,255,255,0.18)] backdrop-blur-xl">
          <p class="text-xl font-bold text-white">500+</p>
          <p class="text-gray-400 text-xs mt-0.5">Verified Pros</p>
        </div>
      </div>
    </div>
    <p class="text-gray-500 text-xs">© 2026 KonnectLocal Inc.</p>
  </div>
  <!-- ==================== RIGHT PANEL ==================== -->
  <div class="flex-1 flex flex-col min-h-screen">
    <!-- Mobile header -->
    <div class="lg:hidden flex items-center gap-2 px-6 py-5 bg-slate-900/60 border-b border-white/10 backdrop-blur-xl">
      <div class="w-8 h-8 bg-emerald-600 rounded-lg flex items-center justify-center">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.2">
          <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
        </svg>
      </div>
      <span class="font-bold text-white text-lg">Konnect<span class="text-emerald-400">Local</span></span>
    </div>
    <div class="flex-1 flex items-center justify-center px-6 py-10">
      <div class="card-glass w-full max-w-[460px] p-7">
        <!-- Heading -->
        <div class="mb-7">
          <h1 class="text-2xl font-bold text-white">Sign in to your account</h1>
          <p class="text-slate-400 mt-1.5 text-sm">Welcome back! Enter your credentials to continue.</p>
        </div>
        <!-- Success message (after registration redirect) -->
        <?php if (!empty($_SESSION['success_message'])): ?>
          <div class="p-3 rounded-lg mb-5 text-sm bg-emerald-400/15 text-emerald-200 border border-emerald-300/30">
            <?= htmlspecialchars($_SESSION['success_message']) ?>
          </div>
          <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        <!-- General error -->
        <?php if (!empty($errors['general'])): ?>
          <div class="p-3 rounded-lg mb-5 text-sm bg-red-400/15 text-red-200 border border-red-300/30">
            <?= htmlspecialchars($errors['general']) ?>
          </div>
        <?php endif; ?>
        <!-- Login Form -->
        <?php if (!empty($redirect_token)): ?>
          <div class="p-3 rounded-lg mb-5 text-sm bg-white/10 text-slate-200 border border-white/15">
            <p class="font-semibold text-white">You will continue after signing in.</p>
          </div>
        <?php endif; ?>
        <form method="POST" action="" novalidate>
          <input type="hidden" name="kl_csrf_token" value="<?= htmlspecialchars($_SESSION['kl_csrf_token'] ?? '') ?>">
          <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect_token) ?>">
          <!-- Email -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-slate-300 mb-1.5" for="email">
              Email Address
            </label>
            <input
              type="email"
              id="email"
              name="email"
              value="<?= htmlspecialchars($old_input['email'] ?? '') ?>"
              placeholder="you@example.com"
              class="kl-input <?= isset($errors['email']) ? 'border-red-500/70 bg-red-500/10' : '' ?>"
            >
            <?php if (isset($errors['email'])): ?>
              <p class="text-red-500 text-xs mt-1"><?= htmlspecialchars($errors['email']) ?></p>
            <?php endif; ?>
          </div>
          <!-- Password -->
          <div class="mb-5">
            <div class="flex justify-between items-center mb-1.5">
              <label class="block text-sm font-medium text-slate-300" for="password">Password</label>
              <a href="#" class="text-xs text-emerald-400 hover:text-emerald-300 hover:underline font-medium" onclick="openForgot(event)">Forgot password?</a>
            </div>
            <div class="relative">
              <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter your password"
                class="kl-input pr-11 <?= isset($errors['password']) ? 'border-red-500/70 bg-red-500/10' : '' ?>"
              >
              <button type="button" id="togglePwd" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-200">
                <svg id="eyeOn" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                  <circle cx="12" cy="12" r="3"/>
                </svg>
                <svg id="eyeOff" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="hidden">
                  <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
                  <line x1="1" y1="1" x2="23" y2="23"/>
                </svg>
              </button>
            </div>
            <?php if (isset($errors['password'])): ?>
              <p class="text-red-500 text-xs mt-1"><?= htmlspecialchars($errors['password']) ?></p>
            <?php endif; ?>
          </div>
          <!-- Remember me -->
          <div class="flex items-center gap-3 mb-6">
            <div class="custom-check" id="rememberCheck"></div>
            <input type="checkbox" name="remember" value="1" id="rememberCheckbox" class="hidden" <?= !empty($old_input['remember']) ? 'checked' : '' ?>>
            <label class="text-sm text-slate-300 cursor-pointer select-none" id="rememberLabel">
              Keep me signed in for 30 days
            </label>
          </div>
          <!-- Submit -->
          <button type="submit" class="btn-primary w-full">
            Sign In
          </button>
        </form>
        <p class="text-center text-sm text-slate-400 mt-6">
          Don't have an account?
          <a href="<?= htmlspecialchars($signup_url) ?>" class="text-emerald-400 font-semibold hover:text-emerald-300 hover:underline">Create one</a>
        </p>
      </div>
    </div>
  </div>
  <!-- ==================== FORGOT PASSWORD MODAL ==================== -->
  <div id="forgotModal" class="hidden fixed inset-0 z-[70] flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-black/50" onclick="closeForgot()"></div>
    <div class="card-glass relative max-w-md w-full p-6">
      <button type="button" onclick="closeForgot()" class="absolute right-4 top-4 text-slate-300 hover:text-white text-2xl leading-none" aria-label="Close">&times;</button>
      <h3 class="text-lg font-bold text-white mb-1">Reset your password</h3>
      <p class="text-sm text-slate-400 mb-4">Enter the email associated with your account and we'll send you a link to reset your password.</p>
      <form onsubmit="handleForgot(event)">
        <input type="email" id="forgotEmail" required placeholder="you@example.com"
               class="kl-input mb-4">
        <div id="forgotMsg" class="hidden mb-4 p-3 rounded-lg bg-emerald-400/15 border border-emerald-300/30 text-emerald-200 text-sm font-medium"></div>
        <button type="submit" id="forgotBtn" class="btn-primary w-full">Send reset link</button>
      </form>
    </div>
  </div>

  <!-- ==================== JAVASCRIPT ==================== -->
  <script>
    // Forgot password modal
    function openForgot(e) {
      e.preventDefault();
      document.getElementById('forgotEmail').value = '';
      document.getElementById('forgotMsg').classList.add('hidden');
      document.getElementById('forgotBtn').textContent = 'Send reset link';
      document.getElementById('forgotModal').classList.remove('hidden');
    }
    function closeForgot() {
      document.getElementById('forgotModal').classList.add('hidden');
    }
    function handleForgot(e) {
      e.preventDefault();
      const email = document.getElementById('forgotEmail').value.trim();
      const btn = document.getElementById('forgotBtn');
      const msg = document.getElementById('forgotMsg');
      btn.textContent = 'Sending…';
      // Placeholder – wire this to a password-reset endpoint when available.
      setTimeout(() => {
        btn.textContent = 'Send reset link';
        msg.textContent = 'If an account exists for ' + email + ', a reset link has been sent.';
        msg.classList.remove('hidden');
      }, 700);
    }
    // Password visibility toggle
    document.getElementById('togglePwd').addEventListener('click', () => {
      const pwd = document.getElementById('password');
      const show = pwd.type === 'password';
      pwd.type = show ? 'text' : 'password';
      document.getElementById('eyeOn').classList.toggle('hidden', show);
      document.getElementById('eyeOff').classList.toggle('hidden', !show);
    });
    // Remember me custom checkbox
    const rememberCheck    = document.getElementById('rememberCheck');
    const rememberCheckbox = document.getElementById('rememberCheckbox');
    const rememberLabel    = document.getElementById('rememberLabel');
    function syncRemember() {
      const checked = rememberCheckbox.checked;
      rememberCheck.classList.toggle('checked', checked);
      rememberCheck.innerHTML = checked
        ? '<svg width="10" height="10" viewBox="0 0 12 12" fill="none" stroke="white" stroke-width="2.2"><polyline points="2 6 5 9 10 3"/></svg>'
        : '';
    }
    rememberLabel.addEventListener('click', () => {
      rememberCheckbox.checked = !rememberCheckbox.checked;
      syncRemember();
    });
    rememberCheck.addEventListener('click', () => {
      rememberCheckbox.checked = !rememberCheckbox.checked;
      syncRemember();
    });
    syncRemember();
  </script>
</body>
</html>
