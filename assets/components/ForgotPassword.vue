<template>
  <div class="auth-container">
    <h2>Recuperar Contraseña</h2>
    <p class="subtitle">Ingresa tu correo y te enviaremos instrucciones.</p>
    
    <form @submit.prevent="handleForgot" id="forgotForm">
      <div>
        <label>Email:</label>
        <input type="email" v-model="email" required placeholder="tu@correo.com" />
      </div>
      
      <button type="submit" class="btn">Enviar enlace de recuperación</button>
      
      <div v-if="error" class="error">{{ error }}</div>
      
      <!-- Simulación de correo en la UI (Para fines de la prueba técnica exclusivamente) -->
      <div v-if="successMsg" class="success-box">
        <strong>¡Correo Enviado!</strong><br>
        <p style="font-size: 0.9em; margin-top: 5px;">
           Haz click en el siguiente enlace para recuperar tu clave:<br>
           <a :href="demoLink" style="word-break: break-all; color: #1565c0;">{{ demoLink }}</a>
        </p>
      </div>
      
      <div class="links">
        <router-link to="/login">Volver al inicio de sesión</router-link>
      </div>
    </form>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import $ from 'jquery';

const email = ref('');
const error = ref('');
const successMsg = ref(false);
const demoLink = ref('');

const handleForgot = async () => {
    error.value = '';
    successMsg.value = false;
    
    $('#forgotForm button').text('Enviando...').prop('disabled', true);
    
    try {
        const response = await fetch('/api/auth/forgot-password', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ email: email.value })
        });
        
        const data = await response.json();
        
        
        if (data.simulated_email_link) {
            demoLink.value = data.simulated_email_link;
        }
        successMsg.value = true;
        
    } catch (e) {
        error.value = 'Error de conexión';
    } finally {
        $('#forgotForm button').text('Enviar enlace de recuperación').prop('disabled', false);
    }
};
</script>

<style scoped>
.auth-container { max-width: 400px; margin: 50px auto; padding: 20px; border: 1px solid #ccc; border-radius: 8px; background: #fff;}
.subtitle { font-size: 0.9em; color: #666; margin-bottom: 20px;}
.auth-container div { margin-bottom: 12px; }
.error { color: #d32f2f; margin-top: 10px; font-weight: bold; }
.success-box { background: #e8f5e9; border: 1px solid #4CAF50; color: #2e7d32; padding: 15px; border-radius: 5px; margin-top: 15px;}
input { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
.btn { background: #3f51b5; color: white; border: none; padding: 10px 15px; cursor: pointer; width: 100%; border-radius: 4px; font-weight: bold; }
.btn:hover { background: #303f9f; }
.links { text-align: center; margin-top: 15px; font-size: 0.9em; }
.links a { color: #3f51b5; text-decoration: none; }
.links a:hover { text-decoration: underline; }
</style>
