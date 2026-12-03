<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { apiGet, type HealthResponse } from '../api';

const state = ref<'loading' | 'success' | 'error'>('loading');

async function checkConnection() {
    state.value = 'loading';
    try {
        const health = await apiGet<HealthResponse>('health');
        state.value = health.status === 'ok' ? 'success' : 'error';
    } catch {
        state.value = 'error';
    }
}

onMounted(checkConnection);
</script>

<template>
    <h1 class="mb-3">Csocsó Bajnokság Nyilvántartó</h1>
    <p class="lead text-secondary">Az alkalmazás alapjai elkészültek.</p>
    <section class="card mt-4" aria-labelledby="connection-heading">
        <div class="card-body">
            <h2 id="connection-heading" class="h5">Kapcsolat állapota</h2>
            <div aria-live="polite" role="status">
                <p v-if="state === 'loading'" class="text-secondary mb-0">
                    Kapcsolódás…
                </p>
                <p v-else-if="state === 'success'" class="text-success mb-0">
                    A kapcsolat sikeres.
                </p>
                <p v-else class="text-danger mb-0">
                    A kapcsolat nem érhető el. Próbáld újra.
                </p>
            </div>
            <button
                class="btn btn-outline-primary mt-3"
                type="button"
                :disabled="state === 'loading'"
                @click="checkConnection"
            >
                Újraellenőrzés
            </button>
        </div>
    </section>
</template>
