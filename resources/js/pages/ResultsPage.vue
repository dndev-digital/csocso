<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import {
    api,
    errorsFrom,
    today,
    type Championship,
    type ChampionshipDetail,
    type FieldErrors,
} from '../api';
import ErrorNotice from '../components/ErrorNotice.vue';
const route = useRoute();
const router = useRouter();
const championships = ref<Championship[]>([]);
const detail = ref<ChampionshipDetail | null>(null);
const errors = ref<FieldErrors>({});
const loading = ref(true);
const selecting = ref(false);
const saving = ref(false);
const correctionId = ref<number | null>(null);
const form = reactive({
    championship_id: '',
    team1_id: '',
    team2_id: '',
    played_at: today(),
    score: '',
});
const eligiblePairs = computed(
    () => detail.value?.games.filter((g) => g.goals1 === null) ?? [],
);
async function selectChampionship(gameId?: number, correction = false) {
    detail.value = null;
    form.team1_id = '';
    form.team2_id = '';
    form.score = '';
    errors.value = {};
    correctionId.value = null;
    if (!form.championship_id) return;
    selecting.value = true;
    try {
        detail.value = await api<ChampionshipDetail>(
            `championships/${form.championship_id}`,
        );
        form.played_at = detail.value.today;
        if (gameId) {
            const game = detail.value.games.find((g) => g.id === gameId);
            if (!game || (correction && game.goals1 === null))
                throw new Error('Invalid match');
            form.team1_id = String(game.team1_id);
            form.team2_id = String(game.team2_id);
            if (correction) {
                correctionId.value = game.id;
                form.played_at = game.played_at!;
                form.score = `${game.goals1}:${game.goals2}`;
            }
        }
    } catch (e) {
        errors.value = errorsFrom(e);
    } finally {
        selecting.value = false;
    }
}
function pickPair(value: string) {
    const game = eligiblePairs.value.find((g) => g.id === Number(value));
    if (game) {
        form.team1_id = String(game.team1_id);
        form.team2_id = String(game.team2_id);
    }
}
async function save() {
    saving.value = true;
    errors.value = {};
    try {
        await api(
            correctionId.value ? `results/${correctionId.value}` : 'results',
            correctionId.value ? 'PUT' : 'POST',
            form,
        );
        await router.push({
            path: `/championships/${form.championship_id}`,
            query: { saved: '1' },
        });
    } catch (e) {
        errors.value = errorsFrom(e);
    } finally {
        saving.value = false;
    }
}
async function load() {
    loading.value = true;
    errors.value = {};
    detail.value = null;
    correctionId.value = null;
    Object.assign(form, {
        championship_id: '',
        team1_id: '',
        team2_id: '',
        played_at: today(),
        score: '',
    });
    try {
        championships.value = await api<Championship[]>('championships');
        if (route.query.championship) {
            form.championship_id = String(route.query.championship);
            await selectChampionship(
                Number(route.query.game) || undefined,
                route.query.edit === '1',
            );
        }
    } catch (e) {
        errors.value = errorsFrom(e);
    } finally {
        loading.value = false;
    }
}
watch(() => route.fullPath, load);
onMounted(load);
</script>

<template>
    <div class="section-heading">
        <div>
            <p class="eyebrow text-primary mb-1">
                A MECCS VÉGET ÉRT. JÖHET A TABELLÁRA.
            </p>
            <h1>
                {{ correctionId ? 'Eredmény javítása' : 'Eredményrögzítés' }}
            </h1>
            <p class="text-secondary mb-0">
                {{
                    correctionId
                        ? 'Javítsd a dátumot vagy a gólszámokat. A toplisták automatikusan frissülnek.'
                        : 'Válaszd ki a párosítást, és rögzítsd a végeredményt.'
                }}
            </p>
        </div>
    </div>
    <ErrorNotice :errors="errors" />
    <p v-if="loading" role="status" class="text-secondary">Betöltés…</p>
    <div v-else-if="!championships.length" class="empty-state">
        <h2 class="h5">Előbb hozz létre egy bajnokságot</h2>
        <p class="text-secondary">
            Eredményt csak kisorsolt párosításhoz lehet rögzíteni.
        </p>
        <RouterLink to="/championships" class="btn btn-primary"
            >Bajnokságok</RouterLink
        ><button
            v-if="Object.keys(errors).length"
            class="btn btn-outline-primary ms-2"
            @click="load"
        >
            Újrapróbálás
        </button>
    </div>
    <div v-else class="row g-4">
        <div class="col-lg-8">
            <section class="card">
                <div class="card-body p-4">
                    <form @submit.prevent="save" novalidate>
                        <div class="mb-4">
                            <label for="championship" class="form-label"
                                >Bajnokság</label
                            ><select
                                id="championship"
                                v-model="form.championship_id"
                                class="form-select"
                                :class="{
                                    'is-invalid': errors.championship_id,
                                }"
                                :disabled="
                                    saving || !!correctionId || selecting
                                "
                                @change="selectChampionship()"
                            >
                                <option value="">Válassz bajnokságot</option>
                                <option
                                    v-for="c in championships"
                                    :key="c.id"
                                    :value="String(c.id)"
                                >
                                    {{ c.name }}
                                </option>
                            </select>
                            <div class="invalid-feedback">
                                {{ errors.championship_id?.[0] }}
                            </div>
                        </div>
                        <p
                            v-if="selecting"
                            role="status"
                            class="text-secondary"
                        >
                            Párosítások betöltése…
                        </p>
                        <template v-if="detail"
                            ><div
                                v-if="!correctionId && eligiblePairs.length"
                                class="mb-4"
                            >
                                <label for="pair" class="form-label"
                                    >Gyors párosításválasztás</label
                                ><select
                                    id="pair"
                                    class="form-select"
                                    :disabled="saving"
                                    @change="
                                        pickPair(
                                            ($event.target as HTMLSelectElement)
                                                .value,
                                        )
                                    "
                                >
                                    <option value="">
                                        Válassz a lejátszandó meccsek közül
                                    </option>
                                    <option
                                        v-for="g in eligiblePairs"
                                        :key="g.id"
                                        :value="g.id"
                                    >
                                        {{ g.team1 }} – {{ g.team2 }}
                                    </option>
                                </select>
                            </div>
                            <p
                                v-if="!correctionId && !eligiblePairs.length"
                                class="alert alert-info"
                            >
                                Minden párosításnak van eredménye. Javításhoz
                                nyisd meg a bajnokság meccslistáját.
                            </p>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label for="team1" class="form-label"
                                        >Csapat 1</label
                                    ><select
                                        id="team1"
                                        v-model="form.team1_id"
                                        class="form-select"
                                        :class="{
                                            'is-invalid': errors.team1_id,
                                        }"
                                        :disabled="saving || !!correctionId"
                                    >
                                        <option value="">
                                            Válassz csapatot
                                        </option>
                                        <option
                                            v-for="t in detail.teams"
                                            :key="t.id"
                                            :value="String(t.id)"
                                        >
                                            {{ t.name }}
                                        </option>
                                    </select>
                                    <div class="invalid-feedback">
                                        {{ errors.team1_id?.[0] }}
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label for="team2" class="form-label"
                                        >Csapat 2</label
                                    ><select
                                        id="team2"
                                        v-model="form.team2_id"
                                        class="form-select"
                                        :class="{
                                            'is-invalid': errors.team2_id,
                                        }"
                                        :disabled="saving || !!correctionId"
                                    >
                                        <option value="">
                                            Válassz csapatot
                                        </option>
                                        <option
                                            v-for="t in detail.teams"
                                            :key="t.id"
                                            :value="String(t.id)"
                                            :disabled="
                                                String(t.id) === form.team1_id
                                            "
                                        >
                                            {{ t.name }}
                                        </option>
                                    </select>
                                    <div class="invalid-feedback">
                                        {{ errors.team2_id?.[0] }}
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label for="played-at" class="form-label"
                                        >Dátum</label
                                    ><input
                                        id="played-at"
                                        v-model="form.played_at"
                                        type="date"
                                        class="form-control"
                                        :class="{
                                            'is-invalid': errors.played_at,
                                        }"
                                        :disabled="saving"
                                    />
                                    <div class="invalid-feedback">
                                        {{ errors.played_at?.[0] }}
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label for="score" class="form-label"
                                        >Eredmény (csapat 1 : csapat 2)</label
                                    ><input
                                        id="score"
                                        v-model="form.score"
                                        placeholder="10:2"
                                        class="form-control score-input"
                                        :class="{ 'is-invalid': errors.score }"
                                        :disabled="saving"
                                        aria-describedby="score-help"
                                    />
                                    <div class="invalid-feedback">
                                        {{ errors.score?.[0] }}
                                    </div>
                                    <div id="score-help" class="form-text">
                                        Két különböző, nemnegatív egész szám,
                                        kettősponttal.
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <button
                                    class="btn btn-primary"
                                    :disabled="
                                        saving ||
                                        selecting ||
                                        (!correctionId && !eligiblePairs.length)
                                    "
                                >
                                    {{
                                        saving
                                            ? 'Mentés…'
                                            : correctionId
                                              ? 'Javítás mentése'
                                              : 'Eredmény mentése'
                                    }}</button><RouterLink
                                    :to="`/championships/${form.championship_id}`"
                                    class="btn btn-outline-secondary"
                                    >Vissza a bajnoksághoz</RouterLink
                                >
                            </div></template
                        ><button
                            v-else-if="form.championship_id && !selecting"
                            type="button"
                            class="btn btn-outline-primary"
                            @click="selectChampionship()"
                        >
                            Párosítások újratöltése
                        </button>
                    </form>
                </div>
            </section>
        </div>
        <aside class="col-lg-4">
            <div class="tips-card">
                <p class="eyebrow text-primary">JÓ TUDNI</p>
                <h2 class="h5">A győzelem egy pont.</h2>
                <p class="text-secondary">
                    A győztes 10 gólt ér el, döntetlen nincs. Minden csapat
                    egyszer játszik minden másikkal, és egy párosításhoz egy
                    eredmény tartozik.
                </p>
                <hr />
                <h2 class="h5">Nulla gól? Irány az asztal alá!</h2>
                <p class="text-secondary mb-0">
                    A 0 gólos csapat automatikusan kap egy mászást. Ezt a
                    meccslistában és a mászó toplistán is látod.
                </p>
            </div>
        </aside>
    </div>
</template>
