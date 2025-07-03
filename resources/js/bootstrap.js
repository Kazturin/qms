import axios from 'axios';
window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// --- Начало конфигурации Echo ---
// import Echo from 'laravel-echo';
// import Pusher from 'pusher-js';

import './echo'

// window.Pusher = Pusher;

// window.Echo = new Echo({
//     broadcaster: 'reverb',
//     key: import.meta.env.VITE_REVERB_APP_KEY,
//     wsHost: import.meta.env.VITE_REVERB_HOST,
//     wsPort: import.meta.env.VITE_REVERB_PORT, // Убираем `?? 80`
//     wssPort: import.meta.env.VITE_REVERB_PORT, // Убираем `?? 443`, порт должен быть один и тот же
//     forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'http') === 'https',
//     enabledTransports: ['ws', 'wss'],
// });
