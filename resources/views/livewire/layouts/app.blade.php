<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta http-equiv="Content-Security-Policy" content="default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://js.pusherapp.com https://*.pusherapp.com https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https: blob:; connect-src 'self' wss://*.pusherapp.com wss://*.pusher.com https://*.pusherapp.com https://*.pusher.com https://os.square-ltd.com; frame-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self';">
    <script>
        function headerApp() {
            return {
                open: false
            };
        }

        function footerLoader() {
            return {
                percent: 100,
                currentStep: 'System Ready.',
                actions: [],
                currentAction: null,
                isCompact: true,
                init() {},
                hasActiveActions() { return false; },
                getProgressClasses() { return 'h-1 rounded-full bg-green-500'; },
                getActionColor() { return 'bg-blue-500'; },
                addOrUpdateAction() {},
                removeActionFromQueue() {},
                updateDisplay() {},
                scheduleReset() {},
                clearActionTimeout() {}
            };
        }

        function scrollToBottom(el) {
            if (!el) return;
            setTimeout(function() {
                el.scrollTop = el.scrollHeight;
            }, 500);
        }

        window.headerApp = window.headerApp || headerApp;
        window.footerLoader = window.footerLoader || footerLoader;
        window.scrollToBottom = window.scrollToBottom || scrollToBottom;
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { background-color: #0b0e14; color: #e6edf3; font-family: 'Inter', sans-serif; }
        .nexus-card { background-color: #161b22; border: 1px solid #30363d; border-radius: 12px; }
        .nexus-gradient { background: linear-gradient(135deg, #1f6feb 0%, #8957e5 100%); }
    </style>
    @livewireStyles

    <!-- CMD+K Global Keyboard Shortcut -->
    <script>
        let searchOpen = false;

        document.addEventListener('keydown', function(e) {
            if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
                e.preventDefault();
                searchOpen = true;
                Livewire.emit('openSearch');
            }
            
            // ESC to close search
            if (e.key === 'Escape' && searchOpen) {
                searchOpen = false;
                Livewire.emit('closeSearch');
            }
        });

        // Listen for search state changes from Livewire
        document.addEventListener('searchOpened', () => { searchOpen = true; });
        document.addEventListener('searchClosed', () => { searchOpen = false; });
    </script>
</head>
<body class="antialiased flex flex-col min-h-screen" role="document">

    <livewire:header />

    <main class="flex-1 w-full max-w-7xl mx-auto p-6" role="main">
        {{ $slot }}
    </main>

    <livewire:footer-status />
    <livewire:omni-modal />

    <!-- Toast Notification Container -->
    <div id="toast-container" class="fixed top-4 right-4 z-[9999] flex flex-col gap-2 pointer-events-none" aria-live="polite"></div>

    <style>
        @keyframes slideIn {
            from { opacity: 0; transform: translateX(100%); }
            to { opacity: 1; transform: translateX(0); }
        }
        @keyframes slideOut {
            from { opacity: 1; transform: translateX(0); }
            to { opacity: 0; transform: translateX(100%); }
        }
        .toast-notification {
            animation: slideIn 0.3s ease-out;
        }
        .toast-hide {
            animation: slideOut 0.3s ease-in forwards;
        }
    </style>

    @livewireScripts
</body>

</html>
