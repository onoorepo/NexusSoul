import Alpine from 'alpinejs';
import './bootstrap';
import './toast-notifications';
import './nexus-cache';

// Expose footerLoader globally for Alpine.js x-data in footer
// Livewire 3 handles Alpine.js initialization, so we don't call Alpine.start() here
window.footerLoader = function () {
    return {
        percent: 100,
        currentStep: 'System Ready.',
        actions: [],
        currentAction: null,
        actionTimeouts: {},
        isCompact: true,

        init() {
            if (typeof window.Echo !== 'undefined') {
                window.Echo.channel('system')
                    .listen('.SystemLogEvent', (e) => {
                        this.handleSystemEvent(e);
                    });
            }
        },

        handleSystemEvent(e) {
            const actionId = e.actionId || null;

            if (e.progress >= 100) {
                this.removeActionFromQueue(actionId);
                this.clearActionTimeout(actionId);
            } else {
                this.addOrUpdateAction({
                    actionId: actionId,
                    type: e.actionType || 'default',
                    description: e.message,
                    percent: e.progress,
                    estimatedDuration: e.estimatedDuration,
                    timestamp: e.timestamp || Date.now()
                });
            }

            this.updateDisplay(e, actionId);

            if (e.progress >= 100 && !actionId) {
                this.scheduleReset(e.message);
            }
        },

        addOrUpdateAction(action) {
            const existingIndex = this.actions.findIndex(a => a.actionId === action.actionId);
            if (existingIndex >= 0) {
                this.actions[existingIndex] = action;
            } else {
                this.actions.push(action);
            }
            this.currentAction = action;
            this.percent = action.percent;
        },

        removeActionFromQueue(actionId) {
            if (actionId) {
                this.actions = this.actions.filter(a => a.actionId !== actionId);
                if (this.currentAction && this.currentAction.actionId === actionId) {
                    this.currentAction = this.actions.length > 0 ? this.actions[0] : null;
                    this.percent = this.currentAction ? this.currentAction.percent : 100;
                }
            }
        },

        updateDisplay(e, actionId) {
            if (!actionId) {
                this.currentStep = e.message;
                this.percent = e.progress;
            }
        },

        scheduleReset(message) {
            clearTimeout(this.resetTimeout);
            this.resetTimeout = setTimeout(() => {
                if (this.currentStep === message) {
                    this.currentStep = 'System Ready.';
                    this.percent = 100;
                }
            }, 5000);
        },

        clearActionTimeout(actionId) {
            if (this.actionTimeouts[actionId]) {
                clearTimeout(this.actionTimeouts[actionId]);
                delete this.actionTimeouts[actionId];
            }
        },

        hasActiveActions() {
            return this.actions.length > 0;
        },

        getProgressClasses() {
            const base = 'h-1 rounded-full transition-all duration-300 ease-out';
            if (this.percent >= 100) {
                return base + ' bg-green-500';
            }
            const color = this.getActionColor(this.currentAction ? this.currentAction.type : null);
            return base + ' ' + color;
        },

        getActionColor(type) {
            const colors = {
                'message_send': 'bg-green-500',
                'message_fetch': 'bg-cyan-500',
                'navigation': 'bg-blue-500',
                'query': 'bg-purple-500',
                'task': 'bg-indigo-500',
                'api_request': 'bg-orange-500',
                'contact_sync': 'bg-pink-500',
                'default': 'bg-blue-500'
            };
            return colors[type] || colors.default;
        }
    };
};

// CSP-safe scroll utility for x-init
window.scrollToBottom = function(el) {
    if (!el || typeof el.scrollHeight === 'undefined') {
        return;
    }
    setTimeout(function() {
        el.scrollTop = el.scrollHeight;
    }, 500);
};

// Header mobile menu state (used in header.blade.php)
window.headerApp = function() {
    return {
        open: false
        // Extend with more header state as needed
    };
};
