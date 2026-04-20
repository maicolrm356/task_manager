<template>
  <div class="app-container">
    <nav class="navbar">
      <h1>Sistema de Gestión de Tareas</h1>
      <div>
        <!-- <router-link to="/">Dashboard</router-link> -->
        <button v-if="isAuthenticated" @click="logout" class="btn btn-sm">Salir</button>
        <!-- <router-link v-else to="/login" class="btn btn-sm">Entrar</router-link> -->
      </div>
    </nav>
    <main class="content">
      <router-view @auth-success="checkAuth"></router-view>
    </main>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import $ from 'jquery';

const router = useRouter();
const isAuthenticated = ref(!!localStorage.getItem('token'));

const logout = () => {
    localStorage.removeItem('token');
    localStorage.removeItem('refresh_token');
    checkAuth();
    router.push('/login');
};

const checkAuth = () => {
    isAuthenticated.value = !!localStorage.getItem('token');
};

onMounted(() => {
    //jQuery
    $('.navbar').hide().fadeIn(1500);
});
</script>

<style scoped>
.app-container {
  font-family: Arial, sans-serif;
}
.navbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background-color: #3f51b5;
  color: white;
  padding: 10px 20px;
}
.content {
  padding: 20px;
}
.btn {
  background: white;
  color: #3f51b5;
  border: none;
  padding: 5px 10px;
  cursor: pointer;
  border-radius: 4px;
}
</style>
