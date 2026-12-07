<script setup lang="ts">
import { ref } from 'vue';
const menuOpen = ref(false);
</script>

<template>
    <header class="app-header">
        <nav
            class="navbar navbar-expand-lg container py-3"
            aria-label="Fő navigáció"
        >
            <RouterLink
                class="navbar-brand brand"
                to="/"
                @click="menuOpen = false"
                ><span class="brand-symbol" aria-hidden="true">⚽</span>
                CSOCSÓ<span class="brand-subtitle"
                    >BAJNOKSÁG NYILVÁNTARTÓ</span
                ></RouterLink
            >
            <button
                type="button"
                class="btn btn-outline-light d-lg-none"
                :aria-expanded="menuOpen"
                aria-controls="main-nav"
                @click="menuOpen = !menuOpen"
            >
                Menü
            </button>
            <div
                id="main-nav"
                class="navbar-collapse"
                :class="menuOpen ? '' : 'collapse'"
            >
                <div class="navbar-nav ms-auto gap-lg-1">
                    <RouterLink
                        class="nav-link"
                        to="/"
                        @click="menuOpen = false"
                        >Áttekintés</RouterLink
                    >
                    <RouterLink
                        class="nav-link"
                        to="/championships"
                        @click="menuOpen = false"
                        >Bajnokságok</RouterLink
                    >
                    <RouterLink
                        class="nav-link"
                        to="/teams"
                        @click="menuOpen = false"
                        >Csapatok</RouterLink
                    >
                    <RouterLink
                        class="nav-link"
                        to="/players"
                        @click="menuOpen = false"
                        >Játékosok</RouterLink
                    >
                    <RouterLink
                        class="nav-link"
                        to="/crawlers"
                        @click="menuOpen = false"
                        >Mászó toplista</RouterLink
                    >
                    <RouterLink
                        class="btn btn-accent ms-lg-3"
                        to="/results"
                        @click="menuOpen = false"
                        >+ Eredményrögzítés</RouterLink
                    >
                </div>
            </div>
        </nav>
    </header>
    <main id="main" class="container py-4 py-lg-5"><RouterView /></main>
    <footer
        class="container py-4 mt-4 border-top text-secondary small d-flex flex-wrap justify-content-between gap-2"
    >
        <span>Csocsó Bajnokság Nyilvántartó</span
        ><span>Minden gól számít. A nulla is.</span>
    </footer>
</template>
