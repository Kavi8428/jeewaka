<!-- Heartbeat Loader Component -->
<div id="heartbeat-loader" class="fixed inset-0 z-[9999] bg-slate-950/90 backdrop-blur-md flex flex-col items-center justify-center text-white transition-all duration-500 opacity-100 pointer-events-auto">
  <style>
    @keyframes heartbeat-ecg {
      0% {
        stroke-dashoffset: 600;
      }
      100% {
        stroke-dashoffset: 0;
      }
    }
    @keyframes heartbeat-pulse {
      0%, 100% {
        transform: scale(1);
        filter: drop-shadow(0 0 10px rgba(16, 185, 129, 0.6));
      }
      15% {
        transform: scale(1.25);
        filter: drop-shadow(0 0 20px rgba(16, 185, 129, 0.9));
      }
      30% {
        transform: scale(1);
        filter: drop-shadow(0 0 10px rgba(16, 185, 129, 0.6));
      }
      45% {
        transform: scale(1.15);
        filter: drop-shadow(0 0 15px rgba(16, 185, 129, 0.8));
      }
    }
    @keyframes glow-pulse {
      0%, 100% { opacity: 0.4; transform: scale(0.95); }
      50% { opacity: 0.8; transform: scale(1.05); }
    }
    .ecg-line {
      stroke-dasharray: 600;
      stroke-dashoffset: 600;
      animation: heartbeat-ecg 1.8s cubic-bezier(0.4, 0, 0.2, 1) infinite;
    }
    .heart-icon-pulse {
      animation: heartbeat-pulse 1.8s ease-in-out infinite;
    }
    .bg-glow-pulse {
      animation: glow-pulse 2s ease-in-out infinite;
    }
  </style>

  <div class="relative flex flex-col items-center">
    <!-- Background Glow Aura -->
    <div class="absolute -inset-10 bg-emerald-500/20 rounded-full blur-3xl bg-glow-pulse"></div>

    <!-- Central Medical Pulse Icon -->
    <div class="relative mb-6 w-20 h-20 rounded-2xl bg-gradient-to-br from-slate-900 to-slate-800 border border-emerald-500/30 flex items-center justify-center shadow-2xl shadow-emerald-500/20 heart-icon-pulse">
      <svg class="w-10 h-10 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.646a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
      </svg>
    </div>

    <!-- Animated ECG Waveform -->
    <div class="w-80 h-20 relative flex items-center justify-center my-2 overflow-hidden">
      <svg class="w-full h-full" viewBox="0 0 500 100" fill="none">
        <!-- Background guide line -->
        <path d="M 0 50 L 120 50 L 135 40 L 150 60 L 165 50 L 190 50 L 205 10 L 225 90 L 245 40 L 260 55 L 275 50 L 310 50 L 325 35 L 340 50 L 500 50" 
              stroke="rgba(16, 185, 129, 0.15)" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
        
        <!-- Animated glowing ECG Line -->
        <path d="M 0 50 L 120 50 L 135 40 L 150 60 L 165 50 L 190 50 L 205 10 L 225 90 L 245 40 L 260 55 L 275 50 L 310 50 L 325 35 L 340 50 L 500 50" 
              class="ecg-line" stroke="#10b981" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"
              style="filter: drop-shadow(0 0 8px #10b981);" />
      </svg>
    </div>

    <!-- Branding & Loading Text -->
    <div class="text-center mt-4 space-y-1">
      <h3 class="text-xs font-bold tracking-[0.3em] uppercase text-emerald-400/90">Jeewaka Medical Center</h3>
      <p class="text-sm font-medium text-slate-300 animate-pulse">Loading Clinical Dashboard...</p>
    </div>
  </div>
</div>

<script>
window.dismissHeartbeatLoader = function() {
  const loader = document.getElementById('heartbeat-loader');
  if (loader && !loader.classList.contains('dismissed')) {
    loader.classList.add('dismissed');
    loader.style.opacity = '0';
    loader.style.pointerEvents = 'none';
    setTimeout(() => {
      loader.style.display = 'none';
    }, 500);
  }
};
</script>
