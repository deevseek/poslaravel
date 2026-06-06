import axios from 'axios';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

window.Pusher = Pusher;

const configuredReverbHost = import.meta.env.VITE_REVERB_HOST;
const configuredReverbPort = import.meta.env.VITE_REVERB_PORT;
const configuredReverbScheme = import.meta.env.VITE_REVERB_SCHEME;
const pageIsSecure = window.location.protocol === 'https:';
const configuredHostIsLocal = ['127.0.0.1', 'localhost', '0.0.0.0'].includes(configuredReverbHost);
const wsHost = configuredReverbHost && !(pageIsSecure && configuredHostIsLocal)
    ? configuredReverbHost
    : window.location.hostname;
const forceTLS = configuredReverbScheme
    ? configuredReverbScheme === 'https'
    : pageIsSecure;
const defaultReverbPort = forceTLS ? 443 : 80;
const reverbPort = configuredReverbPort ? Number(configuredReverbPort) : defaultReverbPort;
const echoOptions = {
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost,
    forceTLS,
    enabledTransports: forceTLS ? ['wss'] : ['ws', 'wss'],
};

if (!Number.isNaN(reverbPort) && ![80, 443].includes(reverbPort)) {
    echoOptions.wsPort = reverbPort;
    echoOptions.wssPort = reverbPort;
}

window.Echo = new Echo(echoOptions);
