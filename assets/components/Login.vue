<template>
  <div class="login-container">
    <h2>Inicio de Sesión</h2>
    <form @submit.prevent="handleLogin" id="loginForm">
      <div>
        <label>Email:</label>
        <input type="email" v-model="email" required />
      </div>
      <div>
        <label>Password:</label>
        <input type="password" v-model="password" required />
      </div>
      <button type="submit" class="btn">Acceder</button>
      <div v-if="error" class="error">{{ error }}</div>
      
      <div class="links">
        <router-link to="/forgot-password" class="small-link">¿Olvidaste tu contraseña?</router-link><br><br>
        <router-link to="/register">¿No tienes cuenta? Regístrate aquí</router-link>
      </div>
    </form>
  </div>
</template>

<script setup>
import { ref, defineEmits } from 'vue';
import { useRouter } from 'vue-router';
import $ from 'jquery';

const email = ref('admin_prueba@gmail.com');
const password = ref('1234');
const error = ref('');
const router = useRouter();
const emit = defineEmits(['auth-success']);

const handleLogin = async () => {
    // Ejemplo de animación jquery al loguear
    $('#loginForm button').text('Cargando...').prop('disabled', true);
    
    try {
        const response = await fetch('/api/auth/login', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ email: email.value, password: password.value })
        });
        
        const data = await response.json();
        if (response.ok) {
            localStorage.setItem('token', data.token);
            if (data.refresh_token) {
                localStorage.setItem('refresh_token', data.refresh_token);
            }
            emit('auth-success');
            router.push('/');
        } else {
            error.value = 'Credenciales inválidas';
        }
    } catch (e) {
        error.value = 'Error de servidor';
    } finally {
        $('#loginForm button').text('Acceder').prop('disabled', false);
    }
};
</script>

<style scoped>
.login-container {
  max-width: 400px;
  margin: 50px auto;
  padding: 20px;
  border: 1px solid #ccc;
  border-radius: 8px;
}
.login-container div {
  margin-bottom: 10px;
}
.error { color: red; margin-top: 10px; }
input { width: 100%; padding: 8px; box-sizing: border-box; }
.btn { background: #3f51b5; color: white; border: none; padding: 10px 15px; cursor: pointer; width: 100%; }
.links { text-align: center; margin-top: 15px; font-size: 0.9em; }
.links a { color: #3f51b5; text-decoration: none; }
.links a:hover { text-decoration: underline; }
.small-link { font-size: 0.85em; color: #757575 !important;}
</style>
