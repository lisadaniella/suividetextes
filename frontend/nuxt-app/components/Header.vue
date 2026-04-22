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
  background: linear-gradient(135deg, #0d1e52 0%, #1642a8 38%, #1e5bcb 68%, #b57918 125%);
  box-shadow: 0 4px 20px rgba(13, 30, 82, 0.35);
  position: sticky;
  top: 0;
  z-index: 100;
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
  background: rgba(255, 255, 255, 0.15);
  color: #f5e170;
  font-size: 0.85rem;
  flex-shrink: 0;
  border: 1px solid rgba(255,255,255,0.2);
}

.title {
  margin: 0;
  font-size: 1.05rem;
  font-weight: 800;
  color: #ffffff;
  text-shadow: 0 1px 6px rgba(10, 30, 80, 0.3);
}

.subtitle {
  margin: 0;
  font-size: 0.82rem;
  color: rgba(200, 220, 255, 0.85);
}

.details-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  border: 1px solid rgba(255, 255, 255, 0.3);
  background: rgba(255, 255, 255, 0.1);
  color: #ffffff;
  padding: 0.7rem 1.1rem;
  border-radius: 10px;
  text-decoration: none;
  font-weight: 600;
  font-size: 0.92rem;
  transition: all 0.2s ease;
}

.details-btn:hover {
  border-color: rgba(255, 255, 255, 0.55);
  background: rgba(255, 255, 255, 0.2);
}

@media (max-width: 768px) {
  .header-content {
    padding: 1rem;
    flex-direction: column;
    gap: 1rem;
  }
}
</style>
