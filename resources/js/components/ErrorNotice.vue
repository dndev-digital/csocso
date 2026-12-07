<script setup lang="ts">
import type { FieldErrors } from '../api';
defineProps<{ errors: FieldErrors }>();
</script>

<template>
    <div
        v-if="Object.keys(errors).length"
        class="alert alert-danger"
        role="alert"
    >
        <p class="fw-semibold mb-1">A művelet nem sikerült</p>
        <ul class="mb-0 ps-3">
            <li
                v-for="(message, index) in Object.values(errors).flat()"
                :key="index"
            >
                {{ message }}
            </li>
        </ul>
    </div>
</template>
