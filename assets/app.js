import './styles/app.css';
import { createApp } from 'vue';
import { createRouter, createWebHistory } from 'vue-router';
import App from './components/App.vue';
import TaskList from './components/TaskList.vue';
import Login from './components/Login.vue';
import Register from './components/Register.vue';
import ForgotPassword from './components/ForgotPassword.vue';
import ResetPassword from './components/ResetPassword.vue';
import HolaMichael from './components/Hola.vue';
// Demostración de coexistencia con jQuery
import $ from 'jquery';
window.$ = $;
window.jQuery = $;

const routes = [
    { path: '/', component: TaskList },
    { path: '/login', component: Login },
    { path: '/register', component: Register },
    { path: '/forgot-password', component: ForgotPassword },
    { path: '/hola-michael', component: HolaMichael },
    { path: '/reset-password', component: ResetPassword }
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

const app = createApp(App);
app.use(router);
app.mount('#app');
