<script setup lang="ts">
import type { Crawler } from '../api';
defineProps<{ rows: Crawler[] }>();
</script>

<template>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">Csapat</th>
                    <th scope="col" class="text-end">Mászások</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="row in rows" :key="row.team_id">
                    <th scope="row" class="fw-medium">{{ row.name }}</th>
                    <td class="text-end">
                        <span
                            :class="
                                row.count
                                    ? 'badge crawl-badge'
                                    : 'text-secondary'
                            "
                            >{{ row.count }}</span
                        >
                    </td>
                </tr>
                <tr v-if="!rows.length">
                    <td colspan="2" class="text-secondary py-4">
                        Még nincsenek csapatok.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
