import Alpine from 'alpinejs';
import './bootstrap';
import './toast-notifications';
import './nexus-cache';

/* ══════════════════════════════════════════════════════
   FOOTER LOADER  (Jenkins-style progress strip)
   Exposed globally so the footer footerLoader() gorilla
   patch in app.blade.php can call .getProgressClasses()
══════════════════════════════════════════════════════ */
window.footerLoader = function () {
    return {
        percent:        100,
        currentStep:    'System Ready.',
        actions:        [],
        currentAction:  null,
        actionTimeouts: {},
        isCompact:      true,

        init() {
            if (typeof window.Echo !== 'undefined') {
                window.Echo.channel('system')
                    .listen('.SystemLogEvent', (e) => this.handleSystemEvent(e));
            }
        },

        handleSystemEvent(e) {
            const actionId = e.actionId || null;
            if (e.progress >= 100) {
                this.removeActionFromQueue(actionId);
                this.clearActionTimeout(actionId);
            } else {
                this.addOrUpdateAction({
                    actionId:  actionId,
                    type:      e.actionType || 'default',
                    description: e.message,
                    percent:   e.progress,
                    estimatedDuration: e.estimatedDuration,
                    timestamp: e.timestamp || Date.now(),
                });
            }
            this.updateDisplay(e, actionId);
            if (e.progress >= 100 && !actionId) this.scheduleReset(e.message);
        },

        addOrUpdateAction(action) {
            const idx = this.actions.findIndex(a => a.actionId === action.actionId);
            if (idx >= 0) this.actions[idx] = action;
            else          this.actions.push(action);
            this.currentAction = action;
            this.percent       = action.percent;
        },

        removeActionFromQueue(actionId) {
            if (!actionId) return;
            this.actions = this.actions.filter(a => a.actionId !== actionId);
            if (this.currentAction?.actionId === actionId) {
                this.currentAction = this.actions[0] || null;
                this.percent       = this.currentAction ? this.currentAction.percent : 100;
            }
        },

        updateDisplay(e, actionId) {
            if (!actionId) { this.currentStep = e.message; this.percent = e.progress; }
        },

        scheduleReset(message) {
            clearTimeout(this.resetTimeout);
            this.resetTimeout = setTimeout(() => {
                if (this.currentStep === message) { this.currentStep = 'System Ready.'; this.percent = 100; }
            }, 5000);
        },

        clearActionTimeout(actionId) {
            if (this.actionTimeouts[actionId]) { clearTimeout(this.actionTimeouts[actionId]); delete this.actionTimeouts[actionId]; }
        },

        hasActiveActions() { return this.actions.length > 0; },

        /* Returns the Tailwind class string for the progress bar */
        getProgressClasses() {
            const base = 'h-1 rounded-full transition-all duration-300 ease-linear';
            if (this.percent >= 100) return base + ' bg-accent-green';
            return base + ' ' + this.getActionColor(this.currentAction?.type ?? null);
        },

        /* Returns an inline background gradient for the infinitesimal top strip */
        getProgressGradient() {
            if (this.percent >= 100) return 'linear-gradient(90deg,#22c55e,#4ade80)';
            const c = this.getActionColor(this.currentAction?.type ?? null);
            // extract rgb from a simple map
            const map = {
                'bg-accent-green':  'linear-gradient(90deg,#22c55e,#4ade80)',
                'bg-accent-cyan':   'linear-gradient(90deg,#06b6d4,#67e8f9)',
                'bg-accent-purple': 'linear-gradient(90deg,#8b5cf6,#a78bfa)',
                'bg-blue-500':      'linear-gradient(90deg,#3b82f6,#60a5fa)',
                'bg-accent-amber':  'linear-gradient(90deg,#f59e0b,#fcd34d)',
                'bg-orange-500':    'linear-gradient(90deg,#f97316,#fb923c)',
                'bg-accent-red':    'linear-gradient(90deg,#ef4444,#f87171)',
            };
            return map[c] || 'linear-gradient(90deg,#3b82f6,#60a5fa)';
        },

        getActionColor(type) {
            const colors = {
                message_send: 'bg-accent-green',
                message_fetch: 'bg-accent-cyan',
                navigation:   'bg-accent-purple',
                query:        'bg-blue-500',
                task:         'bg-accent-amber',
                api_request:  'bg-orange-500',
                contact_sync: 'bg-pink-500',
                default:      'bg-blue-500',
            };
            return colors[type] || colors.default;
        },
    };
};

/* ══════════════════════════════════════════════════════
   SCROLL UTILITY
══════════════════════════════════════════════════════ */
window.scrollToBottom = function(el) {
    if (!el || typeof el.scrollHeight === 'undefined') return;
    setTimeout(function() { el.scrollTop = el.scrollHeight; }, 500);
};

/* ══════════════════════════════════════════════════════
   MOBILE HEADER SHRINK ON SCROLL
   Replaces compact button on mobile for smoother feel
══════════════════════════════════════════════════════ */
document.addEventListener('alpine:init', () => {
    Alpine.directive('mobile-shrink', (el, { modifiers, expression }) => {
        let ticking = false;
        el._originalHeight     = '3.5rem'; // 56px = h-14
        el._compactHeight       = '3rem';   // 48px = h-12
        el.addEventListener('scroll', () => {
            if (ticking) return;
            ticking = true;
            requestAnimationFrame(() => {
                el.style.height = window.scrollY > 80 ? el._compactHeight : el._originalHeight;
                ticking = false;
            });
        }, { passive: true });
    });
});

/* ══════════════════════════════════════════════════════
   HEADER MOBILE STATE
══════════════════════════════════════════════════════ */
window.headerApp = function() {
    return { open: false };
};

export default window.footerLoader;
