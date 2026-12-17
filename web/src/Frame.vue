<script setup lang="ts">
import { demo, error, reset } from "./client";
</script>
<template>
  <header>
    <b class="brand"><span class="icon">◩</span> Loyalty Engine</b
    ><a href="https://github.com/yunfan0809/loyalty-engine">GitHub ↗</a>
  </header>
  <div class="hero">
    <div>
      <small>ENGINEERING PORTFOLIO　/　01</small>
      <h1>紅利交易帳本</h1>
      <p>先到期先折抵，退貨沿用原批次效期。</p>
    </div>
    <div class="controls">
      <b class="chip">{{ demo ? "● 瀏覽器模擬" : "● Docker API" }}</b><button
        class="quiet"
        @click="reset"
      >
        重設工作階段 ↺
      </button>
    </div>
  </div>
  <p v-if="error" role="alert">{{ error }}</p>
  <slot />
  <footer>
    {{
      demo
        ? "資料僅在此頁運算，重新整理即清除。"
        : "本機示範資料存於資料庫，重設會切換到新帳號。"
    }}　<a href="https://github.com/yunfan0809/loyalty-engine#readme"
      >技術文件 ↗</a
    >
  </footer>
</template>
