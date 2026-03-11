<template>
  <header class="header">
    <div class="header-content">
      <div class="logo-section">
        <img src="~/public/images/drapeau-seau.jpg" alt="République Gabonaise" class="flag" />
        <div>
          <h1 class="title">Portail Ministériel</h1>
          <p class="subtitle">Suivi des Textes Interministériels</p>
        </div>
      </div>
      <nav class="nav">
        <NuxtLink to="/login" class="login-btn">Se connecter</NuxtLink>
      </nav>
    </div>
  </header>
</template>

<script setup lang="ts">
</script>

<style scoped>
.header {
  background: white;
  box-shadow: 0 2px 10px rgba(0,0,0,0.1);
  position: sticky;
  top: 0;
  z-index: 100;
}

.header-content {
  max-width: 1200px;
  margin: 0 auto;
  padding: 1rem 2rem;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.logo-section {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.flag {
  width: 50px;
  height: 35px;
  object-fit: cover;
  border-radius: 4px;
}

.title {
  margin: 0;
  font-size: 1.5rem;
  font-weight: 700;
  color: #2c3e50;
}

.subtitle {
  margin: 0;
  font-size: 0.9rem;
  color: #7f8c8d;
}

.login-btn {
  background: #3498db;
  color: white;
  padding: 0.75rem 1.5rem;
  border-radius: 6px;
  text-decoration: none;
  font-weight: 500;
  transition: background 0.3s;
}

.login-btn:hover {
  background: #2980b9;
}

@media (max-width: 768px) {
  .header-content {
    padding: 1rem;
    flex-direction: column;
    gap: 1rem;
  }
}
</style>
