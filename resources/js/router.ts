import { createRouter, createWebHistory } from 'vue-router';
import HomePage from './pages/HomePage.vue';
import EntitiesPage from './pages/EntitiesPage.vue';
import ChampionshipPage from './pages/ChampionshipPage.vue';
import ResultsPage from './pages/ResultsPage.vue';
import CrawlersPage from './pages/CrawlersPage.vue';
import NotFoundPage from './pages/NotFoundPage.vue';

export default createRouter({
    history: createWebHistory(),
    scrollBehavior: () => ({ top: 0 }),
    routes: [
        { path: '/', component: HomePage },
        { path: '/players', component: EntitiesPage },
        { path: '/teams', component: EntitiesPage },
        { path: '/championships', component: EntitiesPage },
        { path: '/championships/:id(\\d+)', component: ChampionshipPage },
        { path: '/results', component: ResultsPage },
        { path: '/crawlers', component: CrawlersPage },
        { path: '/:pathMatch(.*)*', component: NotFoundPage },
    ],
});
