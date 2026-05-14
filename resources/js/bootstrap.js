import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: 'pusher',
    key: import.meta.env.VITE_PUSHER_APP_KEY,
    cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER,
    forceTLS: true,
});

// Listen for messages globally
window.Echo.channel('chats')
    .listen('.MessageReceived', (e) => {
        if (window.Livewire) {
            window.Livewire.dispatch('message-received', e);
        }
    })
    .listen('UserTyping', (e) => {
        if (window.Livewire) {
            window.Livewire.dispatch('user-typing', e);
        }
    })
    .listen('UserStoppedTyping', () => {
        if (window.Livewire) {
            window.Livewire.dispatch('user-stopped-typing');
        }
    });

