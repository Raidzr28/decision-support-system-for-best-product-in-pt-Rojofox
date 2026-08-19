<?php
// includes/splash.php — Splash screen animation
// Hanya tampil sekali setelah login berhasil (via session flag show_splash)
if (empty($_SESSION['show_splash'])) return;
unset($_SESSION['show_splash']);
?>
<div id="splash-screen">
  <div class="splash-inner">
    <div class="splash-logo-wrap">
      <div class="splash-rings">
        <div class="ring r1"></div>
        <div class="ring r2"></div>
        <div class="ring r3"></div>
      </div>
      <div class="splash-logo-box">
        <img src="logo.png" alt="Rojofox Logo" class="splash-logo-img">
      </div>
    </div>
    <div class="splash-brand">
      <span class="splash-brand-main">PT Rojofox</span>
      <span class="splash-brand-sub">SMART Decision System</span>
    </div>
    <div class="splash-loader">
      <div class="splash-progress">
        <div class="splash-bar"></div>
      </div>
      <span class="splash-status">Memuat sistem...</span>
    </div>
  </div>
</div>

<style>
#splash-screen {
  position: fixed;
  inset: 0;
  z-index: 9999;
  background: linear-gradient(135deg, #FF6B35 0%, #FF8C42 40%, #e85820 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  transition: opacity .5s ease, visibility .5s ease;
  overflow: hidden;
}
#splash-screen::before {
  content: '';
  position: absolute;
  inset: 0;
  background:
    radial-gradient(circle at 20% 80%, rgba(255,255,255,.08) 0%, transparent 50%),
    radial-gradient(circle at 80% 20%, rgba(255,255,255,.06) 0%, transparent 50%);
  pointer-events: none;
}
#splash-screen.splash-hide {
  opacity: 0;
  visibility: hidden;
}
.splash-inner {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 24px;
  animation: splashFadeIn .6s ease both;
}
@keyframes splashFadeIn {
  from { opacity: 0; transform: translateY(24px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* LOGO + RINGS */
.splash-logo-wrap {
  position: relative;
  width: 140px;
  height: 140px;
  display: flex;
  align-items: center;
  justify-content: center;
}
.splash-rings {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
}
.ring {
  position: absolute;
  border-radius: 50%;
  border: 2px solid rgba(255,255,255,.25);
  animation: ringPulse 2.4s ease-in-out infinite;
}
.r1 { width: 100px; height: 100px; animation-delay: 0s; }
.r2 { width: 120px; height: 120px; animation-delay: .4s; border-color: rgba(255,255,255,.15); }
.r3 { width: 140px; height: 140px; animation-delay: .8s; border-color: rgba(255,255,255,.08); }
@keyframes ringPulse {
  0%,100% { transform: scale(1);   opacity: 1; }
  50%      { transform: scale(1.08); opacity: .5; }
}

.splash-logo-box {
  width: 80px;
  height: 80px;
  background: rgba(255,255,255,.2);
  backdrop-filter: blur(8px);
  border-radius: 22px;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 8px 32px rgba(0,0,0,.2), inset 0 1px 0 rgba(255,255,255,.3);
  animation: logoFloat 3s ease-in-out infinite;
}
@keyframes logoFloat {
  0%,100% { transform: translateY(0); }
  50%      { transform: translateY(-6px); }
}
.splash-logo-img {
  width: 48px;
  height: auto;
  filter: brightness(0) invert(1);
  animation: logoReveal .8s .4s ease both;
}
@keyframes logoReveal {
  from { opacity: 0; transform: scale(.8); }
  to   { opacity: 1; transform: scale(1); }
}

/* BRAND TEXT */
.splash-brand {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
  animation: splashFadeIn .6s .3s ease both;
}
.splash-brand-main {
  font-family: 'Inter', sans-serif;
  font-size: 28px;
  font-weight: 800;
  color: #fff;
  letter-spacing: -.5px;
  text-shadow: 0 2px 12px rgba(0,0,0,.15);
}
.splash-brand-sub {
  font-family: 'Inter', sans-serif;
  font-size: 12px;
  font-weight: 500;
  color: rgba(255,255,255,.75);
  letter-spacing: 1.5px;
  text-transform: uppercase;
}

/* LOADER */
.splash-loader {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  animation: splashFadeIn .6s .5s ease both;
}
.splash-progress {
  width: 200px;
  height: 4px;
  background: rgba(255,255,255,.2);
  border-radius: 99px;
  overflow: hidden;
}
.splash-bar {
  height: 100%;
  background: rgba(255,255,255,.9);
  border-radius: 99px;
  width: 0%;
  animation: progressFill 2.4s .3s cubic-bezier(.4,0,.2,1) forwards;
  box-shadow: 0 0 12px rgba(255,255,255,.6);
}
@keyframes progressFill {
  0%   { width: 0%; }
  30%  { width: 35%; }
  60%  { width: 65%; }
  85%  { width: 88%; }
  100% { width: 100%; }
}
.splash-status {
  font-family: 'Inter', sans-serif;
  font-size: 11px;
  color: rgba(255,255,255,.65);
  letter-spacing: .5px;
  animation: statusCycle 2.4s .3s ease forwards;
}
</style>

<script>
(function() {
  var msgs = ['Memuat sistem...', 'Menginisialisasi SMART...', 'Menyiapkan data...', 'Hampir selesai...'];
  var el = document.querySelector('.splash-status');
  var i = 0;
  var iv = setInterval(function() {
    i++;
    if (i < msgs.length && el) el.textContent = msgs[i];
  }, 600);

  setTimeout(function() {
    clearInterval(iv);
    var s = document.getElementById('splash-screen');
    if (s) {
      s.classList.add('splash-hide');
      setTimeout(function() { s.style.display = 'none'; }, 500);
    }
  }, 2800);
})();
</script>
