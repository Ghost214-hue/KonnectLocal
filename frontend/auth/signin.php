<?php
require_once __DIR__ . '/../../backend/api/auth/login.php';
require_once __DIR__ . '/../../router/Router.php';

$redirect_input = $_REQUEST['redirect'] ?? '';
$redirect_path = Router::resolve($redirect_input);
$redirect_token = $redirect_path ? Router::encode($redirect_path) : (Router::isEncoded($redirect_input) ? $redirect_input : '');
$home_url = Router::route('home');
$signup_url = Router::route('auth.signup');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In — KonnectLocal</title>
  <link href="/KonnectLocal/frontend/assets/css/output.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    .gradient-left {
      background: linear-gradient(160deg, #064e3b 0%, #065f46 50%, #047857 100%);
    }
    .strength-bar { height: 3px; border-radius: 9999px; transition: background 0.3s; }
    .custom-check {
      width: 18px; height: 18px; border-radius: 4px;
      border: 2px solid #d1d5db; background: white;
      display: flex; align-items: center; justify-content: center;
      cursor: pointer; shrink: 0; transition: all 0.15s;
    }
    .custom-check.checked { background: #059669; border-color: #059669; }
  </style>
</head>
<body class="min-h-screen flex">
  <!-- ==================== LEFT PANEL ==================== -->
  <div class="gradient-left hidden lg:flex flex-col justify-between w-[480px] min-h-screen p-10 shrink-0">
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
        <div class="bg-white/5 border border-white/10 rounded-xl p-4 backdrop-blur-sm">
          <p class="text-xl font-bold text-white">10k+</p>
          <p class="text-gray-400 text-xs mt-0.5">Jobs Completed</p>
        </div>
        <div class="bg-white/5 border border-white/10 rounded-xl p-4 backdrop-blur-sm">
          <p class="text-xl font-bold text-white">500+</p>
          <p class="text-gray-400 text-xs mt-0.5">Verified Pros</p>
        </div>
      </div>
    </div>
    <p class="text-gray-500 text-xs">© 2026 KonnectLocal Inc.</p>
  </div>
  <!-- ==================== RIGHT PANEL ==================== -->
  <div class="flex-1 flex flex-col min-h-screen bg-gray-50">
    <!-- Mobile header -->
    <div class="lg:hidden flex items-center gap-2 px-6 py-5 bg-white border-b border-gray-100">
      <div class="w-8 h-8 bg-emerald-600 rounded-lg flex items-center justify-center">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.2">
          <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
        </svg>
      </div>
      <span class="font-bold text-gray-900 text-lg">KonnectLocal</span>
    </div>
    <div class="flex-1 flex items-center justify-center px-6 py-10">
      <div class="w-full max-w-[460px]">
        <!-- Heading -->
        <div class="mb-7">
          <h1 class="text-2xl font-bold text-gray-900">Sign in to your account</h1>
          <p class="text-gray-500 mt-1.5 text-sm">Welcome back! Enter your credentials to continue.</p>
        </div>
        <!-- Success message (after registration redirect) -->
        <?php if (!empty($_SESSION['success_message'])): ?>
          <div class="p-3 rounded-lg mb-5 text-sm bg-emerald-50 text-emerald-700 border border-emerald-200">
            <?= htmlspecialchars($_SESSION['success_message']) ?>
          </div>
          <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        <!-- General error -->
        <?php if (!empty($errors['general'])): ?>
          <div class="p-3 rounded-lg mb-5 text-sm bg-red-50 text-red-700 border border-red-200">
            <?= htmlspecialchars($errors['general']) ?>
          </div>
        <?php endif; ?>
        <!-- Login Form -->
        <?php if (!empty($redirect_token)): ?>
          <div class="p-3 rounded-lg mb-5 text-sm bg-slate-50 text-slate-700 border border-slate-200">
            <p class="font-semibold text-slate-800">You will continue after signing in.</p>
          </div>
        <?php endif; ?>
        <form method="POST" action="" novalidate>
          <input type="hidden" name="kl_csrf_token" value="<?= htmlspecialchars($_SESSION['kl_csrf_token'] ?? '') ?>">
          <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect_token) ?>">
          <!-- Email -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1.5" for="email">
              Email Address
            </label>
            <input
              type="email"
              id="email"
              name="email"
              value="<?= htmlspecialchars($old_input['email'] ?? '') ?>"
              placeholder="you@example.com"
              class="w-full p-3 border border-gray-200 rounded-lg bg-gray-50 focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition outline-none <?= isset($errors['email']) ? 'border-red-500 bg-red-50' : '' ?>"
            >
            <?php if (isset($errors['email'])): ?>
              <p class="text-red-500 text-xs mt-1"><?= htmlspecialchars($errors['email']) ?></p>
            <?php endif; ?>
          </div>
          <!-- Password -->
          <div class="mb-5">
            <div class="flex justify-between items-center mb-1.5">
              <label class="block text-sm font-medium text-gray-700" for="password">Password</label>
              <a href="#" class="text-xs text-emerald-600 hover:underline font-medium">Forgot password?</a>
            </div>
            <div class="relative">
              <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter your password"
                class="w-full p-3 pr-11 border border-gray-200 rounded-lg bg-gray-50 focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition outline-none <?= isset($errors['password']) ? 'border-red-500 bg-red-50' : '' ?>"
              >
              <button type="button" id="togglePwd" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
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
            <label class="text-sm text-gray-600 cursor-pointer select-none" id="rememberLabel">
              Keep me signed in for 30 days
            </label>
          </div>
          <!-- Submit -->
          <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-3 px-4 rounded-lg transition">
            Sign In
          </button>
        </form>
        <p class="text-center text-sm text-gray-500 mt-6">
          Don't have an account?
          <a href="<?= htmlspecialchars($signup_url) ?>" class="text-emerald-600 font-semibold hover:underline">Create one</a>
        </p>
      </div>
    </div>
  </div>
  <!-- ==================== JAVASCRIPT ==================== -->
  <script>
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
