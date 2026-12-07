<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api, errorsFrom, type Crawler, type FieldErrors } from '../api';
import ErrorNotice from '../components/ErrorNotice.vue';
import CrawlerTable from '../components/CrawlerTable.vue';
const rows = ref<Crawler[]>([]);
const errors = ref<FieldErrors>({});
const loading = ref(true);
async function load() {
    loading.value = true;
    errors.value = {};
    try {
        rows.value = await api<Crawler[]>('crawlers');
    } catch (e) {
        errors.value = errorsFrom(e);
    } finally {
        loading.value = false;
    }
}
onMounted(load);
</script>

<template>
    <div class="section-heading">
        <div>
            <p class="eyebrow text-primary mb-1">AZ ASZTAL ALATTI DICSŐSÉG</p>
            <h1>Mászó toplista</h1>
            <p class="text-secondary mb-0">
                Az összes bajnokság 0 gólos meccsei, csapatonként összesítve.
            </p>
        </div>
        <span class="badge crawl-badge p-3">0 gól = 1 mászás</span>
    </div>
    <ErrorNotice :errors="errors" />
    <p v-if="loading" class="text-secondary" role="status">
        Toplista betöltése…
    </p>
    <section v-else class="card">
        <div class="card-header">
            <h2 class="h5 mb-0">Örökranglista</h2>
            <span class="text-secondary small"
                >{{ rows.reduce((sum, r) => sum + r.count, 0) }} mászás
                összesen</span
            >
        </div>
        <CrawlerTable :rows="rows" />
    </section>
    <button
        v-if="Object.keys(errors).length"
        class="btn btn-outline-primary mt-3"
        @click="load"
    >
        Újrapróbálás
    </button>
</template>
