<?php
require_once __DIR__ . '/../../backend/api/auth/register.php';   // your mysqli connection
require_once __DIR__ . '/../../router/Router.php';

$home_url = Router::route('home');
$signin_url = Router::route('auth.signin');
// Preserve a redirect target (e.g. a service being booked) so a new customer is
// sent back to it after registering and signing in.
$redirect_input = $_REQUEST['redirect'] ?? '';
$redirect_path  = Router::resolve($redirect_input);
$redirect_token = $redirect_path ? Router::encode($redirect_path) : (Router::isEncoded($redirect_input) ? $redirect_input : '');
if ($redirect_token !== '') {
    $signin_url .= (strpos($signin_url, '?') === false ? '?' : '&') . 'redirect=' . rawurlencode($redirect_token);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Account — KonnectLocal</title>

  <link href="/KonnectLocal/frontend/assets/css/output.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="kl-page-bg min-h-screen flex">
  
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
        <p class="text-emerald-400 text-sm font-semibold tracking-wider uppercase mb-3">Join Our Community</p>
        <h2 class="text-white text-4xl font-bold leading-tight">Start connecting with trusted professionals today</h2>
        <p class="text-gray-400 mt-4 text-base">Whether you need a service or want to offer one — KonnectLocal is your platform.</p>
      </div>
      <ul class="space-y-3">
        <?php $features = [
          ['icon'=>'shield','text'=>'Background-checked & verified professionals'],
          ['icon'=>'star','text'=>'Transparent reviews and ratings system'],
          ['icon'=>'lock','text'=>'Secure payments — funds released after job completion'],
          ['icon'=>'clock','text'=>'24/7 support whenever you need it'],
        ]; ?>
        <?php foreach ($features as $f): ?>
        <li class="flex gap-3">
          <div class="w-7 h-7 rounded-full bg-emerald-900/60 flex items-center justify-center shrink-0 mt-0.5">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#4ade80" stroke-width="2.2">
              <?php if($f['icon']=='shield'): ?><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><?php endif; ?>
              <?php if($f['icon']=='star'): ?><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/><?php endif; ?>
              <?php if($f['icon']=='lock'): ?><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/><?php endif; ?>
              <?php if($f['icon']=='clock'): ?><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/><?php endif; ?>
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

  <!-- RIGHT PANEL -->
  <div class="flex-1 flex flex-col min-h-screen">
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
        <div class="mb-7">
          <h1 class="text-2xl font-bold text-white">Create your account</h1>
          <p class="text-slate-400 mt-1.5 text-sm">Join the community of trusted home service experts and owners.</p>
        </div>

        <!-- Display general error message if any -->
        <?php if (!empty($errors['general'])): ?>
          <div class="p-3 rounded-lg mb-5 text-sm bg-red-400/15 text-red-200 border border-red-300/30">
            <?= htmlspecialchars($errors['general']) ?>
          </div>
        <?php endif; ?>

        <!-- Role toggle (UI only – actual value stored in hidden input) -->
        <div class="flex rounded-xl border border-white/15 bg-white/[0.06] p-1 gap-1 mb-6 shadow-inset backdrop-blur-xl" role="group">
          <button type="button" class="role-btn flex-1 py-2 px-4 rounded-md text-sm font-medium text-slate-200 transition-all <?= ($old_input['role'] ?? 'customer') === 'customer' ? 'active' : '' ?>" data-role="customer">I'm a Customer</button>
          <button type="button" class="role-btn flex-1 py-2 px-4 rounded-md text-sm font-medium text-slate-200 transition-all <?= ($old_input['role'] ?? 'customer') === 'provider' ? 'active' : '' ?>" data-role="provider">I'm a Provider</button>
        </div>

        <!-- Regular form POST to the same page -->
        <form method="POST" action="" novalidate>
          <input type="hidden" name="kl_csrf_token" value="<?= htmlspecialchars($_SESSION['kl_csrf_token'] ?? '') ?>">
          <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect_token) ?>">
          
          <!-- ✅ FIXED: Hidden role input INSIDE form -->
          <input type="hidden" id="roleInput" name="role" value="<?= htmlspecialchars($old_input['role'] ?? 'customer') ?>">

          <div class="grid grid-cols-2 gap-3 mb-4">
            <div>
              <label class="block text-sm font-medium text-slate-300 mb-1.5">Full Name</label>
              <input type="text" name="full_name" value="<?= htmlspecialchars($old_input['full_name'] ?? '') ?>" class="kl-input <?= isset($errors['full_name']) ? 'border-red-500/70 bg-red-500/10' : '' ?>">
              <?php if (isset($errors['full_name'])): ?>
                <p class="text-red-500 text-xs mt-1"><?= htmlspecialchars($errors['full_name']) ?></p>
              <?php endif; ?>
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-300 mb-1.5">Phone Number</label>
              <input type="tel" name="phone" value="<?= htmlspecialchars($old_input['phone'] ?? '') ?>" class="kl-input <?= isset($errors['phone']) ? 'border-red-500/70 bg-red-500/10' : '' ?>">
              <?php if (isset($errors['phone'])): ?>
                <p class="text-red-500 text-xs mt-1"><?= htmlspecialchars($errors['phone']) ?></p>
              <?php endif; ?>
            </div>
          </div>

          <div class="mb-4">
            <label class="block text-sm font-medium text-slate-300 mb-1.5">Email Address</label>
            <input type="email" name="email" value="<?= htmlspecialchars($old_input['email'] ?? '') ?>" class="kl-input <?= isset($errors['email']) ? 'border-red-500/70 bg-red-500/10' : '' ?>">
            <?php if (isset($errors['email'])): ?>
              <p class="text-red-500 text-xs mt-1"><?= htmlspecialchars($errors['email']) ?></p>
            <?php endif; ?>
          </div>

          <div class="mb-4">
            <label class="block text-sm font-medium text-slate-300 mb-1.5">Password</label>
            <div class="relative">
              <input type="password" id="password" name="password" class="kl-input pr-11 <?= isset($errors['password']) ? 'border-red-500/70 bg-red-500/10' : '' ?>">
              <button type="button" id="togglePwd" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-200">
                <svg id="eyeOn" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg id="eyeOff" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="hidden"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
              </button>
            </div>
            <div class="mt-2">
              <div class="flex gap-1 mb-1">
                <div class="strength-bar flex-1 bg-white/10" id="s1"></div>
                <div class="strength-bar flex-1 bg-white/10" id="s2"></div>
                <div class="strength-bar flex-1 bg-white/10" id="s3"></div>
                <div class="strength-bar flex-1 bg-white/10" id="s4"></div>
              </div>
              <p class="text-xs text-slate-400" id="strengthLabel"></p>
            </div>
            <?php if (isset($errors['password'])): ?>
              <p class="text-red-500 text-xs mt-1"><?= htmlspecialchars($errors['password']) ?></p>
            <?php endif; ?>
          </div>

          <div class="mb-5">
            <label class="block text-sm font-medium text-slate-300 mb-1.5">Confirm Password</label>
            <input type="password" name="confirm_password" class="kl-input <?= isset($errors['confirm_password']) ? 'border-red-500/70 bg-red-500/10' : '' ?>">
            <?php if (isset($errors['confirm_password'])): ?>
              <p class="text-red-500 text-xs mt-1"><?= htmlspecialchars($errors['confirm_password']) ?></p>
            <?php endif; ?>
          </div>

          <div class="flex items-start gap-3 mb-6">
            <div class="custom-check mt-0.5" id="termsCheck"></div>
            <input type="hidden" name="agree_terms" value="0">
            <input type="checkbox" name="agree_terms" value="1" id="agreeTermsCheckbox" class="hidden" <?= isset($_POST['agree_terms']) ? 'checked' : '' ?>>
            <label class="text-sm text-slate-300 cursor-pointer select-none" id="termsLabel">I agree to the <a href="#legal" class="text-emerald-400 font-medium hover:text-emerald-300 hover:underline" onclick="openLegal(event, 'terms')">Terms of Service</a> and <a href="#legal" class="text-emerald-400 font-medium hover:text-emerald-300 hover:underline" onclick="openLegal(event, 'privacy')">Privacy Policy</a>.</label>
          </div>
          <?php if (isset($errors['agree_terms'])): ?>
            <p class="text-red-500 text-xs -mt-4 mb-4"><?= htmlspecialchars($errors['agree_terms']) ?></p>
          <?php endif; ?>

          <button type="submit" class="btn-primary w-full">
            Create Account
          </button>
        </form>

        <p class="text-center text-sm text-slate-400 mt-6">Already have an account? <a href="<?= htmlspecialchars($signin_url) ?>" class="text-emerald-400 font-semibold hover:text-emerald-300 hover:underline">Sign In</a></p>
      </div>
    </div>
  </div>

  <!-- ==================== LEGAL MODAL ==================== -->
  <div id="legalModal" class="hidden fixed inset-0 z-[70] flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-black/50" onclick="closeLegal(event)"></div>
    <div class="card-glass relative max-w-lg w-full max-h-[80vh] flex flex-col overflow-hidden">
      <div class="flex items-center justify-between px-6 py-4 border-b border-white/10">
        <h3 id="legalModalTitle" class="text-lg font-bold text-white">Terms of Service</h3>
        <button type="button" onclick="closeLegal(event)" class="text-slate-300 hover:text-white text-2xl leading-none" aria-label="Close">&times;</button>
      </div>
      <div id="legalModalBody" class="px-6 py-4 overflow-y-auto text-sm text-slate-300"></div>
      <div class="px-6 py-4 border-t border-white/10">
        <button type="button" onclick="closeLegal(event)" class="btn-primary w-full py-2.5">Close</button>
      </div>
    </div>
  </div>

  <script>
    // Legal modal
    const LEGAL_CONTENT = {
      terms: {
        title: 'Terms of Service',
        body: '<p>Welcome to KonnectLocal. By creating an account you agree to connect with vetted local professionals. This is a sample Terms of Service — replace it with your own legal text before launch.</p>'
      },
      privacy: {
        title: 'Privacy Policy',
        body: '<p>KonnectLocal respects your privacy. We collect only the information needed to connect you with local pros and to secure your account. This is a sample Privacy Policy — replace it with your own legal text before launch.</p>'
      }
    };
    function openLegal(e, key) {
      e.preventDefault();
      e.stopPropagation();
      const data = LEGAL_CONTENT[key];
      document.getElementById('legalModalTitle').textContent = data.title;
      document.getElementById('legalModalBody').innerHTML = data.body;
      document.getElementById('legalModal').classList.remove('hidden');
    }
    function closeLegal(e) {
      if (e) e.stopPropagation();
      document.getElementById('legalModal').classList.add('hidden');
    }

    // Role toggle (UI only – value stored in hidden input)
    const roleBtns = document.querySelectorAll('.role-btn');
    const roleInput = document.getElementById('roleInput');
    roleBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        const role = btn.dataset.role;
        roleInput.value = role;
        roleBtns.forEach(b => {
          if (b === btn) b.classList.add('active', 'bg-white', 'text-gray-900', 'shadow-sm');
          else b.classList.remove('active', 'bg-white', 'text-gray-900', 'shadow-sm');
        });
      });
    });

    // Password visibility toggle
    document.getElementById('togglePwd').addEventListener('click', () => {
      const pwd = document.getElementById('password');
      const show = pwd.type === 'password';
      pwd.type = show ? 'text' : 'password';
      document.getElementById('eyeOn').classList.toggle('hidden', show);
      document.getElementById('eyeOff').classList.toggle('hidden', !show);
    });

    // Password strength meter
    function updateStrength() {
      const val = document.getElementById('password').value;
      const bars = ['s1','s2','s3','s4'].map(id => document.getElementById(id));
      const label = document.getElementById('strengthLabel');
      let score = 0;
      if (val.length >= 6) score = 1;
      if (val.length >= 8 && /[A-Z]/.test(val) && /[0-9]/.test(val)) score = 2;
      if (val.length >= 10 && /[A-Z]/.test(val) && /[0-9]/.test(val) && /[^A-Za-z0-9]/.test(val)) score = 3;
      const colors = ['', '#ef4444', '#f97316', '#eab308', '#1a9e5c'];
      const texts = ['', 'Too short', 'Weak', 'Fair', 'Strong'];
      bars.forEach((bar, i) => { bar.style.background = i < score ? colors[score] : '#e5e7eb'; });
      label.textContent = texts[score] || '';
      label.style.color = colors[score] || '';
    }
    document.getElementById('password').addEventListener('input', updateStrength);

    // Custom checkbox sync
    const termsCheck = document.getElementById('termsCheck');
    const termsCheckbox = document.getElementById('agreeTermsCheckbox');
    const termsLabel = document.getElementById('termsLabel');
    function syncTermsCheckbox() {
      const checked = termsCheckbox.checked;
      termsCheck.classList.toggle('checked', checked);
      termsCheck.innerHTML = checked ? '<svg width="10" height="10" viewBox="0 0 12 12" fill="none" stroke="white" stroke-width="2.2"><polyline points="2 6 5 9 10 3"/></svg>' : '';
    }
    termsLabel.addEventListener('click', () => {
      termsCheckbox.checked = !termsCheckbox.checked;
      syncTermsCheckbox();
    });
    termsCheck.addEventListener('click', () => {
      termsCheckbox.checked = !termsCheckbox.checked;
      syncTermsCheckbox();
    });
    syncTermsCheckbox();
  </script>
</body>
</html>
