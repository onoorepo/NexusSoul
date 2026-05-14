// Toast Notification Handler
// Scope: Nexus Web UI toast only (Livewire events).
// Fixes: toast stacking / not hiding by preventing duplicate listener registration.

(function () {
     if (window.__nexusToastListenersRegistered) return;
     window.__nexusToastListenersRegistered = true;

      function createToast(container, html, type) {
         const toast = document.createElement('div');
         toast.className = 'toast-notification';
         toast.innerHTML = html;
         container.appendChild(toast);

         // Auto-dismiss
         window.setTimeout(() => {
             if (!toast || !toast.parentNode) return;
             toast.classList.add('toast-hide');
             window.setTimeout(() => {
                 if (toast && toast.parentNode) toast.parentNode.removeChild(toast);
             }, 300);
         }, 3000);

         return toast;
     }

function playNotificationSound() {
          try {
              const volume = localStorage.getItem('nexusNotificationVolume') || 0.8;
              const AudioCtx = window.AudioContext || window.webkitAudioContext;
              if (AudioCtx) {
                  const ctx = new AudioCtx();
                  const osc = ctx.createOscillator();
                  const gain = ctx.createGain();
                  osc.connect(gain);
                  gain.connect(ctx.destination);
                  osc.frequency.value = 800;
                  gain.gain.value = parseFloat(volume) * 0.15;
                  osc.type = 'sine';
                  osc.start();
                  osc.stop(ctx.currentTime + 0.15);
              }
          } catch(e) {}
      }

     document.addEventListener('livewire:initialized', () => {
         Livewire.on('showToast', (data) => {
             const container = document.getElementById('toast-container');
             if (!container) {
                 console.warn('Toast container not found');
                 return;
             }

             const message = typeof data === 'object' ? data.message : data;
             const type = (typeof data === 'object' && data.type) || 'info';

             const colors = {
                 success: { bg: '#1a3a2a', border: '#22c55e', text: '#4ade80', icon: '✓' },
                 error: { bg: '#3a1a1a', border: '#ef4444', text: '#f87171', icon: '✕' },
                 warning: { bg: '#3a2a1a', border: '#f59e0b', text: '#fbbf24', icon: '⚠' },
                 info: { bg: '#1a2a3a', border: '#3b82f6', text: '#60a5fa', icon: 'ℹ' },
             };

             const c = colors[type] || colors.info;

             const toastHtml = `
                 <div style="
                     background: ${c.bg};
                     border: 1px solid ${c.border};
                     border-left: 3px solid ${c.border};
                     color: ${c.text};
                     padding: 10px 16px;
                     border-radius: 8px;
                     font-size: 12px;
                     font-family: 'Instrument Sans', sans-serif;
                     box-shadow: 0 4px 12px rgba(0,0,0,0.3);
                     pointer-events: auto;
                     max-width: 360px;
                     animation: slideIn 0.3s ease-out;
                     display: flex;
                     align-items: center;
                     gap: 8px;
                 ">
                     <span style="font-size:14px;">${c.icon}</span>
                     <span>${message}</span>
                 </div>
             `;

             createToast(container, toastHtml, type);
         });

         // Play notification sound for incoming messages
         Livewire.on('chatUpdated', () => {
             playNotificationSound();
         });

         Livewire.on('failed', (message) => {
             const container = document.getElementById('toast-container');
             if (!container) return;

             const toastHtml = `
                 <div style="
                     background: #3a1a1a;
                     border: 1px solid #ef4444;
                     border-left: 3px solid #ef4444;
                     color: #f87171;
                     padding: 10px 16px;
                     border-radius: 8px;
                     font-size: 12px;
                     pointer-events: auto;
                     max-width: 360px;
                     animation: slideIn 0.3s ease-out;
                     display: flex;
                     align-items: center;
                     gap: 8px;
                 ">
                     <span style="font-size:14px;">✕</span>
                     <span>${message || 'An error occurred'}</span>
                 </div>
             `;

             createToast(container, toastHtml, 'error');
         });

         // Listen for notification sound toggle events
         Livewire.on('notificationSoundToggled', (enabled) => {
             localStorage.setItem('nexusNotificationsEnabled', enabled);
         });

         Livewire.on('notificationVolumeChanged', (volume) => {
             localStorage.setItem('nexusNotificationVolume', volume);
         });
     });
 })();

