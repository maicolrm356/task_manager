<template>
  <div class="auth-container">
    <h2>Restablecer Contraseña</h2>
    
    <div v-if="successMsg" class="success-box">
      {{ successMsg }} <br><br>
      <router-link to="/login">Ir a Iniciar Sesión</router-link>
    </div>
    
    <form v-else @submit.prevent="handleReset" id="resetForm">
      <div>
        <label>Nueva Contraseña:</label>
        <input type="password" v-model="password" required />
      </div>
      <div>
        <label>Confirmar Nueva Contraseña:</label>
        <input type="password" v-model="confirmPassword" required />
      </div>
      
      <button type="submit" class="btn">Guardar Contraseña</button>
      
      <div v-if="error" class="error">{{ error }}</div>
    </form>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRoute } from 'vue-router';
import $ from 'jquery';

const password = ref('');
const confirmPassword = ref('');
const error = ref('');
const successMsg = ref('');
const route = useRoute();

const handleReset = async () => {
    error.value = '';
    
    if (password.value !== confirmPassword.value) {
        error.value = 'Las contraseñas no coinciden.';
        return;
    }
    
    const token = route.query.token;
    if (!token) {
        error.value = 'Enlace inválido o sin token visible.';
        return;
    }
    
    $('#resetForm button').text('Actualizando...').prop('disabled', true);
    
    try {
        const response = await fetch('/api/auth/reset-password', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ token: token, password: password.value })
        });
        
        const data = await response.json();
        if (response.ok) {
            successMsg.value = data.message;
        } else {
            error.value = data.message;
        }
    } catch (e) {
        error.value = 'Error de conexión';
    } finally {
        $('#resetForm button').text('Guardar Contraseña').prop('disabled', false);
    }
};
</script>

<style scoped>
.auth-container { max-width: 400px; margin: 50px auto; padding: 20px; border: 1px solid #ccc; border-radius: 8px; background: #fff;}
.auth-container div { margin-bottom: 12px; }
.error { color: #d32f2f; margin-top: 10px; font-weight: bold; }
.success-box { background: #e8f5e9; border: 1px solid #4CAF50; color: #2e7d32; padding: 15px; border-radius: 5px; text-align: center;}
input { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
.btn { background: #3f51b5; color: white; border: none; padding: 10px 15px; cursor: pointer; width: 100%; border-radius: 4px; font-weight: bold; }
.btn:hover { background: #303f9f; }
</style>
