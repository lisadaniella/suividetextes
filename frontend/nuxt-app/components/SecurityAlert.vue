<template>
  <section class="security-alert">
    <div class="alert-container">
      <div class="alert-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
        </svg>
      </div>
      <div class="alert-content">
        <h3>Accès Sécurisé Obligatoire</h3>
        <p>L'accès à chaque espace ministériel nécessite une authentification par matricule officiel. Rassurer-vous d'avoir vos identifiants à portée de main.</p>
      </div>
      <NuxtLink to="/auth-guide" class="btn-guide">Guide d'Authentification</NuxtLink>
    </div>
  </section>
</template>

<script setup lang="ts">
</script>

<style scoped>
.security-alert {
  background: #f8f9fa;
  border-top: 1px solid #e1e8ed;
  padding: 2rem;
}

.alert-container {
  max-width: 1200px;
  margin: 0 auto;
  display: flex;
  align-items: center;
  gap: 2rem;
}

.alert-icon {
  flex-shrink: 0;
  width: 60px;
  height: 60px;
  background: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #3498db;
  border: 2px solid #e1e8ed;
}

.alert-icon svg {
  width: 32px;
  height: 32px;
}

.alert-content {
  flex: 1;
}

.alert-content h3 {
  margin: 0 0 0.5rem 0;
  color: #2c3e50;
  font-size: 1.1rem;
  font-weight: 600;
}

.alert-content p {
  margin: 0;
  color: #7f8c8d;
  font-size: 0.95rem;
  line-height: 1.5;
}

.btn-guide {
  flex-shrink: 0;
  padding: 0.75rem 1.5rem;
  background: white;
  border: 2px solid #3498db;
  color: #3498db;
  text-decoration: none;
  border-radius: 6px;
  font-weight: 600;
  transition: all 0.3s;
  cursor: pointer;
}

.btn-guide:hover {
  background: #3498db;
  color: white;
}

@media (max-width: 768px) {
  .alert-container {
    flex-direction: column;
    text-align: center;
  }

  .alert-icon {
    margin-bottom: 1rem;
  }

  .btn-guide {
    width: 100%;
  }
}
</style>
