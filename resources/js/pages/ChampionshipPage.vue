<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import {
    api,
    errorsFrom,
    type ChampionshipDetail,
    type FieldErrors,
} from '../api';
import ErrorNotice from '../components/ErrorNotice.vue';
import CrawlerTable from '../components/CrawlerTable.vue';
const route = useRoute();
const detail = ref<ChampionshipDetail | null>(null);
const loading = ref(true);
const errors = ref<FieldErrors>({});
const played = computed(
    () => detail.value?.games.filter((g) => g.goals1 !== null) ?? [],
);
const pending = computed(
    () => detail.value?.games.filter((g) => g.goals1 === null) ?? [],
);
async function load() {
    loading.value = true;
    errors.value = {};
    detail.value = null;
    try {
        detail.value = await api<ChampionshipDetail>(
            `championships/${route.params.id}`,
        );
    } catch (e) {
        errors.value = errorsFrom(e);
    } finally {
        loading.value = false;
    }
}
watch(() => route.params.id, load);
onMounted(load);
</script>

<template>
    <RouterLink class="text-link small" to="/championships"
        >← Bajnokságok</RouterLink
    >
    <ErrorNotice :errors="errors" />
    <p v-if="loading" class="text-secondary mt-4" role="status">
        Bajnokság betöltése…
    </p>
    <button
        v-else-if="!detail"
        class="btn btn-outline-primary mt-3"
        @click="load"
    >
        Újrapróbálás
    </button>
    <template v-if="detail">
        <div class="section-heading mt-3">
            <div>
                <p class="eyebrow text-primary mb-1">
                    {{ detail.championship.teams_count }} CSAPAT ·
                    {{ detail.championship.games_count }} MÉRKŐZÉS
                </p>
                <h1>{{ detail.championship.name }}</h1>
                <p class="text-secondary mb-0">
                    {{ played.length }} lejátszott ·
                    {{ pending.length }} hátralévő meccs
                </p>
            </div>
            <RouterLink
                :to="{
                    path: '/results',
                    query: { championship: detail.championship.id },
                }"
                class="btn btn-primary"
                >+ Eredményrögzítés</RouterLink
            >
        </div>
        <div v-if="route.query.saved" class="alert alert-success" role="status">
            Az eredmény mentve. A tabella és a mászó toplista frissült.
        </div>
        <section class="card mb-4">
            <div class="card-header">
                <h2 class="h5 mb-0">Tabella</h2>
                <span class="text-secondary small">1 győzelem = 1 pont</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Csapat</th>
                            <th scope="col" class="text-center">Meccs</th>
                            <th scope="col" class="text-center">Győzelem</th>
                            <th scope="col" class="text-center">Vereség</th>
                            <th scope="col" class="text-center">Gól</th>
                            <th scope="col" class="text-center">Gólkül.</th>
                            <th scope="col" class="text-end">Pont</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="row in detail.standings"
                            :key="row.team_id"
                            :class="{
                                'leader-row':
                                    row.rank === 1 && played.length > 0,
                            }"
                        >
                            <td>
                                <span
                                    class="rank-number"
                                    :class="{
                                        'rank-first':
                                            row.rank === 1 && played.length > 0,
                                    }"
                                    >{{ row.rank }}</span
                                >
                            </td>
                            <th scope="row">{{ row.name }}</th>
                            <td class="text-center">{{ row.played }}</td>
                            <td class="text-center">{{ row.wins }}</td>
                            <td class="text-center text-secondary">
                                {{ row.losses }}
                            </td>
                            <td class="text-center text-nowrap">
                                {{ row.goals_for }} : {{ row.goals_against }}
                            </td>
                            <td class="text-center">
                                {{ row.goal_difference > 0 ? '+' : ''
                                }}{{ row.goal_difference }}
                            </td>
                            <td class="text-end fw-bold text-primary fs-5">
                                {{ row.points }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="card-footer small text-secondary">
                Holtverseny: egymás elleni győzelem; több csapatnál
                mini-tabella, majd gólkülönbség, lőtt gól és csapatnév.
            </div>
        </section>
        <section class="card mb-4">
            <div class="card-header">
                <h2 class="h5 mb-0">Lejátszott meccsek</h2>
                <span class="badge text-bg-light">{{ played.length }}</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Dátum</th>
                            <th scope="col">Csapat 1</th>
                            <th scope="col">Csapat 2</th>
                            <th scope="col">Eredmény</th>
                            <th scope="col">Győztes</th>
                            <th scope="col">
                                <span class="visually-hidden">Művelet</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="g in played" :key="g.id">
                            <td class="text-nowrap text-secondary">
                                {{ g.played_at }}
                            </td>
                            <td>
                                {{ g.team1 }}
                                <span
                                    v-if="g.crawler_id === g.team1_id"
                                    class="badge crawl-badge"
                                    >Mászás</span
                                >
                            </td>
                            <td>
                                {{ g.team2 }}
                                <span
                                    v-if="g.crawler_id === g.team2_id"
                                    class="badge crawl-badge"
                                    >Mászás</span
                                >
                            </td>
                            <td class="fw-bold text-nowrap">
                                {{ g.goals1 }} : {{ g.goals2 }}
                            </td>
                            <td>
                                <span class="winner-badge">{{
                                    g.winner_id === g.team1_id
                                        ? g.team1
                                        : g.team2
                                }}</span>
                            </td>
                            <td class="text-end">
                                <RouterLink
                                    class="btn btn-sm btn-outline-secondary"
                                    :to="{
                                        path: '/results',
                                        query: {
                                            championship:
                                                detail.championship.id,
                                            game: g.id,
                                            edit: '1',
                                        },
                                    }"
                                    :aria-label="`${g.team1} – ${g.team2} eredményének javítása`"
                                    >Javítás</RouterLink
                                >
                            </td>
                        </tr>
                        <tr v-if="!played.length">
                            <td
                                colspan="6"
                                class="text-secondary text-center py-4"
                            >
                                Még nincs lejátszott meccs. Az első eredmény
                                után itt láthatod a győztest.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
        <div class="row g-4">
            <div class="col-lg-8">
                <section class="card h-100">
                    <div class="card-header">
                        <h2 class="h5 mb-0">Lejátszandó meccsek</h2>
                        <span class="badge text-bg-light">{{
                            pending.length
                        }}</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Párosítás</th>
                                    <th scope="col" class="text-end">
                                        Eredmény
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="g in pending" :key="g.id">
                                    <td class="fw-medium">
                                        {{ g.team1 }}
                                        <span class="text-secondary px-2"
                                            >–</span
                                        >
                                        {{ g.team2 }}
                                    </td>
                                    <td class="text-end">
                                        <RouterLink
                                            class="btn btn-sm btn-outline-primary text-nowrap"
                                            :to="{
                                                path: '/results',
                                                query: {
                                                    championship:
                                                        detail.championship.id,
                                                    game: g.id,
                                                },
                                            }"
                                            >Rögzítés</RouterLink
                                        >
                                    </td>
                                </tr>
                                <tr v-if="!pending.length">
                                    <td
                                        colspan="2"
                                        class="text-center text-success py-4"
                                    >
                                        Minden meccs lejátszva. A bajnokság
                                        véget ért!
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
            <div class="col-lg-4">
                <section class="card h-100">
                    <div class="card-header">
                        <h2 class="h5 mb-0">Mászó toplista</h2>
                        <span class="badge crawl-badge">0 gól</span>
                    </div>
                    <p class="small text-secondary px-3 pt-3 mb-2">
                        Egy gól nélküli meccs = egy mászás az asztal alatt.
                    </p>
                    <CrawlerTable :rows="detail.crawlers" />
                </section>
            </div>
        </div>
    </template>
</template>
