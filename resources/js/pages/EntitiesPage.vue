<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import {
    api,
    errorsFrom,
    type Championship,
    type Player,
    type Team,
    type FieldErrors,
} from '../api';
import ErrorNotice from '../components/ErrorNotice.vue';
const route = useRoute();
type Entity = Player | Team | Championship;
const entity = computed(() => route.path.slice(1));
const title = computed(
    () =>
        ({
            players: 'Játékosok',
            teams: 'Csapatok',
            championships: 'Bajnokságok',
        })[entity.value],
);
const singular = computed(
    () =>
        ({ players: 'játékos', teams: 'csapat', championships: 'bajnokság' })[
            entity.value
        ],
);
const rows = ref<Entity[]>([]);
const players = ref<Player[]>([]);
const errors = ref<FieldErrors>({});
const loading = ref(true);
const saving = ref(false);
const deleting = ref<number | null>(null);
const editing = ref<number | null>(null);
const formOpen = ref(false);
const success = ref('');
const form = reactive({ name: '', goalkeeper_id: '', striker_id: '' });
const locked = computed(
    () =>
        !!(rows.value.find((r) => r.id === editing.value) as Team | undefined)
            ?.membership_locked,
);
const availablePlayers = computed(() =>
    players.value.filter(
        (p) => p.team_id === null || p.team_id === editing.value,
    ),
);
async function load() {
    loading.value = true;
    errors.value = {};
    try {
        rows.value = await api<Entity[]>(entity.value);
        players.value =
            entity.value === 'teams' ? await api<Player[]>('players') : [];
    } catch (e) {
        errors.value = errorsFrom(e);
    } finally {
        loading.value = false;
    }
}
function start(row?: Entity) {
    editing.value = row?.id ?? null;
    form.name = row?.name ?? '';
    const team = row as Team | undefined;
    form.goalkeeper_id = team?.goalkeeper_id?.toString() ?? '';
    form.striker_id = team?.striker_id?.toString() ?? '';
    errors.value = {};
    success.value = '';
    formOpen.value = true;
}
async function save() {
    saving.value = true;
    errors.value = {};
    try {
        await api(
            entity.value + (editing.value ? `/${editing.value}` : ''),
            editing.value ? 'PUT' : 'POST',
            form,
        );
        formOpen.value = false;
        success.value = 'Sikeres mentés.';
        await load();
    } catch (e) {
        errors.value = errorsFrom(e);
    } finally {
        saving.value = false;
    }
}
async function remove(row: Entity) {
    if (!window.confirm(`Biztosan törlöd? ${row.name}`)) return;
    deleting.value = row.id;
    errors.value = {};
    success.value = '';
    try {
        await api(`${entity.value}/${row.id}`, 'DELETE');
        success.value = 'Sikeres törlés.';
        await load();
    } catch (e) {
        errors.value = errorsFrom(e);
    } finally {
        deleting.value = null;
    }
}
watch(entity, () => {
    formOpen.value = false;
    success.value = '';
    void load();
});
onMounted(load);
</script>

<template>
    <div class="section-heading">
        <div>
            <p class="eyebrow text-primary mb-1">BAJNOKSÁG NYILVÁNTARTÓ</p>
            <h1>{{ title }}</h1>
            <p class="text-secondary mb-0">
                {{
                    entity === 'championships'
                        ? 'Minden csapat játszik. Minden párosítás automatikus.'
                        : entity === 'teams'
                          ? 'Két játékos, egy csapat. Válaszd ki a kapust és a csatárt.'
                          : 'Akik a gólok mögött állnak.'
                }}
            </p>
        </div>
        <button class="btn btn-primary" @click="start()">
            + Új {{ singular }}
        </button>
    </div>
    <div v-if="success" class="alert alert-success" role="status">
        {{ success }}
    </div>
    <ErrorNotice :errors="errors" />
    <section v-if="formOpen" class="card mb-4 form-card">
        <div class="card-body p-4">
            <h2 class="h5 mb-4">
                {{ editing ? 'Adatok szerkesztése' : `Új ${singular}` }}
            </h2>
            <form @submit.prevent="save" novalidate>
                <div class="row g-3">
                    <div
                        class="col-12"
                        :class="entity === 'teams' ? 'col-lg-4' : 'col-lg-8'"
                    >
                        <label for="entity-name" class="form-label">{{
                            entity === 'players'
                                ? 'Játékos neve'
                                : entity === 'teams'
                                  ? 'Csapatnév'
                                  : 'Bajnokság neve'
                        }}</label><input
                            id="entity-name"
                            v-model="form.name"
                            class="form-control"
                            :class="{ 'is-invalid': errors.name }"
                            maxlength="255"
                            required
                            :disabled="saving"
                        />
                        <div v-if="errors.name" class="invalid-feedback">
                            {{ errors.name[0] }}
                        </div>
                    </div>
                    <template v-if="entity === 'teams'"
                        ><div class="col-md-6 col-lg-4">
                            <label for="goalkeeper" class="form-label"
                                >Kapus</label
                            ><select
                                id="goalkeeper"
                                v-model="form.goalkeeper_id"
                                class="form-select"
                                :class="{ 'is-invalid': errors.goalkeeper_id }"
                                :disabled="saving || locked"
                            >
                                <option value="">Válassz játékost</option>
                                <option
                                    v-for="p in availablePlayers"
                                    :key="p.id"
                                    :value="String(p.id)"
                                >
                                    {{ p.name }}
                                </option>
                            </select>
                            <div class="invalid-feedback">
                                {{ errors.goalkeeper_id?.[0] }}
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-4">
                            <label for="striker" class="form-label"
                                >Csatár</label
                            ><select
                                id="striker"
                                v-model="form.striker_id"
                                class="form-select"
                                :class="{ 'is-invalid': errors.striker_id }"
                                :disabled="saving || locked"
                            >
                                <option value="">Válassz játékost</option>
                                <option
                                    v-for="p in availablePlayers"
                                    :key="p.id"
                                    :value="String(p.id)"
                                    :disabled="
                                        String(p.id) === form.goalkeeper_id
                                    "
                                >
                                    {{ p.name }}
                                </option>
                            </select>
                            <div class="invalid-feedback">
                                {{ errors.striker_id?.[0] }}
                            </div>
                        </div>
                        <p v-if="locked" class="small text-secondary mb-0">
                            A csapat már szerepel bajnokságban, ezért a
                            játékosai nem módosíthatók.
                        </p>
                        <p v-else class="small text-secondary mb-0">
                            Csak szabad játékosok választhatók. Egy játékos egy
                            csapat tagja lehet.
                        </p></template
                    >
                </div>
                <p
                    v-if="entity === 'championships' && !editing"
                    class="small text-secondary mt-3"
                >
                    Az összes jelenlegi csapat bekerül. Legalább két csapat
                    szükséges. A sorsolás később nem változik.
                </p>
                <div class="d-flex gap-2 mt-4">
                    <button class="btn btn-primary" :disabled="saving">
                        {{ saving ? 'Mentés…' : 'Mentés' }}</button><button
                        type="button"
                        class="btn btn-outline-secondary"
                        :disabled="saving"
                        @click="
                            formOpen = false;
                            errors = {};
                        "
                    >
                        Mégse
                    </button>
                </div>
            </form>
        </div>
    </section>
    <p v-if="loading" role="status" class="text-secondary">Betöltés…</p>
    <section v-else class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">
                            {{
                                entity === 'players'
                                    ? 'Név'
                                    : entity === 'teams'
                                      ? 'Csapat'
                                      : 'Bajnokság'
                            }}
                        </th>
                        <template v-if="entity === 'teams'"
                            ><th scope="col">Kapus</th>
                            <th scope="col">Csatár</th></template
                        ><template v-if="entity === 'championships'"
                            ><th scope="col">Csapatok</th>
                            <th scope="col">Meccsek</th></template
                        >
                        <th v-if="entity === 'players'" scope="col">Státusz</th>
                        <th scope="col" class="text-end">Műveletek</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in rows" :key="row.id">
                        <th scope="row" class="fw-semibold">
                            <RouterLink
                                v-if="entity === 'championships'"
                                :to="`/championships/${row.id}`"
                                class="text-link"
                                >{{ row.name }}</RouterLink><span v-else>{{
                                row.name
                            }}</span>
                        </th>
                        <template v-if="entity === 'teams'"
                            ><td>{{ (row as Team).goalkeeper }}</td>
                            <td>{{ (row as Team).striker }}</td></template
                        ><template v-if="entity === 'championships'"
                            ><td>{{ (row as Championship).teams_count }}</td>
                            <td>
                                {{ (row as Championship).played_count }} /
                                {{ (row as Championship).games_count }}
                                lejátszva
                            </td></template
                        >
                        <td v-if="entity === 'players'">
                            <span
                                class="badge"
                                :class="
                                    (row as Player).team_id
                                        ? 'status-badge'
                                        : 'text-bg-light'
                                "
                                >{{
                                    (row as Player).team_id
                                        ? 'Csapattag'
                                        : 'Szabad játékos'
                                }}</span
                            >
                        </td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-2">
                                <button
                                    class="btn btn-sm btn-outline-primary"
                                    :disabled="deleting !== null"
                                    :aria-label="`${row.name} szerkesztése`"
                                    @click="start(row)"
                                >
                                    Szerkesztés</button
                                ><button
                                    class="btn btn-sm btn-outline-danger"
                                    :disabled="deleting !== null"
                                    :aria-label="`${row.name} törlése`"
                                    @click="remove(row)"
                                >
                                    {{
                                        deleting === row.id
                                            ? 'Törlés…'
                                            : 'Törlés'
                                    }}
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!rows.length">
                        <td
                            :colspan="4"
                            class="text-center py-5 text-secondary"
                        >
                            Még nincs felvitt {{ singular }}. Kezdd az „Új
                            {{ singular }}” gombbal.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
    <button
        v-if="!loading && Object.keys(errors).length && !formOpen"
        class="btn btn-outline-primary mt-3"
        @click="load"
    >
        Lista újratöltése
    </button>
</template>
