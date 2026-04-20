<template>
  <div class="register-container">
    <h2>Registrar Nueva Cuenta</h2>
    <form @submit.prevent="handleRegister" id="registerForm">
      <div>
        <label>Email:</label>
        <input type="email" v-model="email" required />
      </div>
      <div>
        <label>Contraseña:</label>
        <input type="password" v-model="password" required />
      </div>
      <div>
        <label>Confirmar Contraseña:</label>
        <input type="password" v-model="confirmPassword" required />
      </div>
      <button type="submit" class="btn">Registrarse</button>
      
      <div v-if="error" class="error">{{ error }}</div>
      <div v-if="successMsg" class="success">{{ successMsg }}</div>
      
      <div class="links">
        <router-link to="/login">¿Ya tienes cuenta? Inicia sesión</router-link>
      </div>
    </form>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import $ from 'jquery';

const email = ref('');
const password = ref('');
const confirmPassword = ref('');
const error = ref('');
const successMsg = ref('');
const router = useRouter();

const handleRegister = async () => {
    error.value = '';
    successMsg.value = '';
    
    if (password.value !== confirmPassword.value) {
        error.value = 'Las contraseñas no coinciden.';
        return;
    }
    
    if (password.value.length < 6) {
        error.value = 'La contraseña debe tener al menos 6 caracteres.';
        return;
    }
    
    $('#registerForm button[type=submit]').text('Registrando...').prop('disabled', true);
    
    try {
        const response = await fetch('/api/auth/register', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ email: email.value, password: password.value })
        });
        
        const data = await response.json();
        if (response.ok) {
            successMsg.value = 'Cuenta creada exitosamente. Redirigiendo al Login...';
            setTimeout(() => {
                router.push('/login');
            }, 2000);
        } else {
            error.value = data.message || 'Error al registrar usuario.';
        }
    } catch (e) {
        error.value = 'Error de servidor. Intente más tarde.';
    } finally {
        $('#registerForm button[type=submit]').text('Registrarse').prop('disabled', false);
    }
};
</script>

<style scoped>
.register-container {
  max-width: 400px;
  margin: 50px auto;
  padding: 20px;
  border: 1px solid #ccc;
  border-radius: 8px;
  background-color: #f9f9f9;
}
.register-container div {
  margin-bottom: 12px;
}
.error { color: #d32f2f; margin-top: 10px; font-weight: bold; }
.success { color: #388e3c; margin-top: 10px; font-weight: bold; }
input { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
.btn { background: #3f51b5; color: white; border: none; padding: 10px 15px; cursor: pointer; width: 100%; border-radius: 4px; font-weight: bold; }
.btn:hover { background: #303f9f; }
.links { text-align: center; margin-top: 15px; font-size: 0.9em; }
.links a { color: #3f51b5; text-decoration: none; }
.links a:hover { text-decoration: underline; }
</style>
