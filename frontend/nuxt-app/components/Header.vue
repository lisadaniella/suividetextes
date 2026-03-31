<template>
  <header class="header">
    <div class="header-content">
      <div class="logo-section">
        <div class="logo-badge">◈</div>
        <div>
          <h1 class="title">InterMin Texts Tracker</h1>
          <p class="subtitle">Suivi interministériel sécurisé</p>
        </div>
      </div>
      <nav class="nav">
        <a href="/#tracking" class="details-btn">Détails</a>
      </nav>
    </div>
  </header>
</template>

<script setup lang="ts">
</script>

<style scoped>
.header {
  background: rgba(255, 255, 255, 0.92);
  box-shadow: 0 1px 0 rgba(15, 23, 42, 0.06);
  position: sticky;
  top: 0;
  z-index: 100;
  backdrop-filter: blur(14px);
}

.header-content {
  max-width: 1240px;
  margin: 0 auto;
  padding: 0.95rem 2rem;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.logo-section {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.logo-badge {
  width: 28px;
  height: 28px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #1e293b;
  color: white;
  font-size: 0.85rem;
  flex-shrink: 0;
}

.title {
  margin: 0;
  font-size: 1.05rem;
  font-weight: 800;
  color: #243447;
}

.subtitle {
  margin: 0;
  font-size: 0.82rem;
  color: #7b8794;
}

.details-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  border: 1px solid #d7dee7;
  background: white;
  color: #243447;
  padding: 0.7rem 1.1rem;
  border-radius: 10px;
  text-decoration: none;
  font-weight: 600;
  font-size: 0.92rem;
  transition: all 0.2s ease;
}

.details-btn:hover {
  border-color: #b8c5d3;
  background: #f8fafc;
}

@media (max-width: 768px) {
  .header-content {
    padding: 1rem;
    flex-direction: column;
    gap: 1rem;
  }
}
</style>
