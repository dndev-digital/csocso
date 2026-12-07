<script setup lang="ts">
import { onMounted, ref } from 'vue';
import {
    api,
    errorsFrom,
    type Championship,
    type Player,
    type Team,
    type FieldErrors,
} from '../api';
import ErrorNotice from '../components/ErrorNotice.vue';
const championships = ref<Championship[]>([]);
const teamCount = ref(0);
const playerCount = ref(0);
const loading = ref(true);
const errors = ref<FieldErrors>({});
async function load() {
    loading.value = true;
    errors.value = {};
    try {
        const [c, t, p] = await Promise.all([
            api<Championship[]>('championships'),
            api<Team[]>('teams'),
            api<Player[]>('players'),
        ]);
        championships.value = c;
        teamCount.value = t.length;
        playerCount.value = p.length;
    } catch (error) {
        errors.value = errorsFrom(error);
    } finally {
        loading.value = false;
    }
}
onMounted(load);
</script>

<template>
    <section class="hero mb-4">
        <div class="hero-content">
            <p class="eyebrow">AZ ASZTAL MELLETT KEZDŐDIK</p>
            <h1>A következő gól.<br /><span>A következő bajnok.</span></h1>
            <p class="hero-description">
                Csapatok, meccsek és nagy fordítások egy helyen.<br
                    class="d-none d-md-block"
                />
                Kövesd a bajnokságot az első sorsolástól az utolsó gólig.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <RouterLink to="/championships" class="btn btn-accent"
                    >Bajnokságok megnyitása
                    <span aria-hidden="true">→</span></RouterLink
                ><RouterLink to="/results" class="btn btn-outline-light"
                    >Eredmény rögzítése</RouterLink
                >
            </div>
        </div>
        <div class="table-art" aria-hidden="true">
            <div class="pitch-line"></div>
            <div class="pitch-circle"></div>
            <div
                v-for="n in 4"
                :key="n"
                class="foosball-rod"
                :style="{ top: `${n * 19}%` }"
            >
                <i></i><i></i><i></i>
            </div>
            <div class="pitch-ball"></div>
        </div>
    </section>
    <ErrorNotice :errors="errors" />
    <button
        v-if="Object.keys(errors).length"
        class="btn btn-outline-primary mb-4"
        @click="load"
    >
        Újrapróbálás
    </button>
    <p v-if="loading" role="status" class="text-secondary">Adatok betöltése…</p>
    <template v-else-if="!Object.keys(errors).length">
        <div class="row g-3 mb-5">
            <div
                class="col-6 col-lg-3"
                v-for="stat in [
                    { value: championships.length, label: 'Bajnokság' },
                    { value: teamCount, label: 'Csapat' },
                    { value: playerCount, label: 'Játékos' },
                    {
                        value: championships.reduce(
                            (s, c) => s + c.played_count,
                            0,
                        ),
                        label: 'Lejátszott meccs',
                    },
                ]"
                :key="stat.label"
            >
                <div class="stat-card">
                    <span class="stat-number">{{ stat.value }}</span><span
                        class="text-secondary"
                        >{{ stat.label }}</span
                    >
                </div>
            </div>
        </div>
        <div class="section-heading">
            <div>
                <p class="eyebrow text-primary mb-1">IRÁNY AZ ASZTAL</p>
                <h2>Bajnokságok</h2>
            </div>
            <RouterLink to="/championships" class="text-link"
                >Összes kezelése →</RouterLink
            >
        </div>
        <div v-if="!championships.length" class="empty-state">
            <span class="empty-icon" aria-hidden="true">⚑</span>
            <h3 class="h5">Indulhat az első bajnokság!</h3>
            <p class="text-secondary">
                A csapatok készen állnak? Hozz létre egy bajnokságot, a
                párosításokat mi elkészítjük.
            </p>
            <RouterLink class="btn btn-primary" to="/championships"
                >Bajnokság létrehozása</RouterLink
            >
        </div>
        <div class="row g-3" v-else>
            <div
                class="col-md-6 col-xl-4"
                v-for="c in championships"
                :key="c.id"
            >
                <RouterLink
                    :to="`/championships/${c.id}`"
                    class="championship-card"
                    ><div class="d-flex justify-content-between mb-4">
                        <span class="card-emblem" aria-hidden="true">⚑</span
                        ><span
                            class="badge rounded-pill"
                            :class="
                                c.played_count === c.games_count
                                    ? 'text-bg-success'
                                    : 'status-badge'
                            "
                            >{{
                                c.played_count === c.games_count
                                    ? 'Befejezett'
                                    : c.played_count
                                      ? 'Folyamatban'
                                      : 'Indulásra kész'
                            }}</span
                        >
                    </div>
                    <h3 class="h5">{{ c.name }}</h3>
                    <p class="text-secondary small">
                        {{ c.teams_count }} csapat ·
                        {{ c.games_count }} mérkőzés
                    </p>
                    <div
                        class="progress mb-2"
                        role="progressbar"
                        aria-label="Bajnokság haladása"
                        :aria-valuenow="c.played_count"
                        :aria-valuemax="c.games_count"
                        aria-valuemin="0"
                    >
                        <div
                            class="progress-bar"
                            :style="{
                                width: `${c.games_count ? (c.played_count / c.games_count) * 100 : 0}%`,
                            }"
                        ></div>
                    </div>
                    <div class="d-flex justify-content-between small">
                        <span class="text-secondary"
                            >{{ c.played_count }} /
                            {{ c.games_count }} lejátszva</span
                        ><span class="text-primary fw-semibold"
                            >Megnyitás →</span
                        >
                    </div></RouterLink
                >
            </div>
        </div>
    </template>
</template>
