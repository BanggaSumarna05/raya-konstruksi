<script setup>
import { ref, computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { usePageMotion } from '../Composables/usePageMotion';

usePageMotion();

const props = defineProps({
    projects:    { type: Array,  required: true },
});

/* ── Stats ── */
const page = usePage();
const siteStats    = computed(() => page.props.siteStats ?? { projectCount: 44, clientCount: 25 });
const totalProjects = computed(() => props.projects.length);

/* ── Filter tabs ── */
const SERVICE_TABS = [
    { label: 'All Projects',               value: '' },
    { label: 'Fabrication & Construction', value: 'Fabrication & Construction' },
    { label: 'Operation & Maintenance',    value: 'Operation & Maintenance' },
    { label: 'Civil & Road Works',         value: 'Civil & Road Works' },
    { label: 'Catalyst Handling',          value: 'Catalyst Handling' },
];

const activeTab    = ref('');
const searchQuery  = ref('');
const PAGE_SIZE    = 9;
const visibleCount = ref(PAGE_SIZE);

const filtered = computed(() => {
    let list = props.projects;
    if (activeTab.value) {
        list = list.filter(p => p.service_type === activeTab.value);
    }
    const q = searchQuery.value.trim().toLowerCase();
    if (q) {
        list = list.filter(p =>
            p.title?.toLowerCase().includes(q) ||
            p.client?.toLowerCase().includes(q) ||
            p.location?.toLowerCase().includes(q)
        );
    }
    return list;
});

const visible  = computed(() => filtered.value.slice(0, visibleCount.value));
const hasMore  = computed(() => visibleCount.value < filtered.value.length);

function loadMore() { visibleCount.value += PAGE_SIZE; }
function setTab(val) { activeTab.value = val; visibleCount.value = PAGE_SIZE; }

/* ── Helpers ── */
const FALLBACK = '/assets/img/refresh/portfolio-hero.webp';

function imgUrl(p) {
    return p.image || FALLBACK;
}

const BADGE_COLORS = {
    'Fabrication & Construction': '#1a3a6b',
    'Operation & Maintenance':    '#14532d',
    'Civil & Road Works':         '#7c2d12',
    'Catalyst Handling':          '#581c87',
};

function badgeColor(type) {
    return BADGE_COLORS[type] ?? '#1a3a6b';
}

function shortType(type) {
    const map = {
        'Fabrication & Construction': 'Fabrication',
        'Operation & Maintenance':    'Maintenance',
        'Civil & Road Works':         'Civil Works',
        'Catalyst Handling':          'Catalyst',
    };
    return map[type] ?? type;
}

function yearFromDuration(duration) {
    if (!duration) return null;
    const m = duration.match(/\d{4}/);
    return m ? m[0] : null;
}
</script>

<template>
    <Head title="Our Projects &amp; Portfolio" />

    <!-- ══════════════════════════════════════════
         HERO — reuses global .page-hero classes
    ══════════════════════════════════════════ -->
    <section
        class="page-hero pf-hero-ext"
        style="background-image: url('/assets/img/refresh/const-hero.webp');"
    >
        <div class="page-hero-overlay pf-hero-overlay-ext"></div>

        <div class="container page-hero-body pf-hero-body-ext">
            <span class="section-eyebrow">Portfolio</span>
            <h1 class="page-hero-title">Our Projects</h1>
            <p class="page-hero-sub">
                Delivering engineering excellence through every project.
            </p>
        </div>

        <!-- Stats strip — anchored to bottom of hero -->
        <div class="pf-stats-strip site-stats-strip">
            <div class="container site-stats-inner">
                <div class="site-stat">
                    <div class="site-stat-num">{{ totalProjects }}<sup>+</sup></div>
                    <div class="site-stat-label">Projects</div>
                </div>
                <div class="site-stat">
                    <div class="site-stat-num">{{ siteStats.clientCount }}<sup>+</sup></div>
                    <div class="site-stat-label">Clients</div>
                </div>
                <div class="site-stat">
                    <div class="site-stat-num">5<sup>+</sup></div>
                    <div class="site-stat-label">Industries</div>
                </div>
            </div>
        </div>
    </section>

    <!-- ══════════════════════════════════════════
         FILTER + GRID
    ══════════════════════════════════════════ -->
    <section class="pf-section">

        <!-- Sticky controls bar -->
        <div class="pf-controls-wrap">
            <div class="container pf-controls">
                <div class="pf-search-wrap">
                    <i class="bi bi-search pf-search-icon"></i>
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search projects..."
                        class="pf-search"
                        @input="visibleCount = PAGE_SIZE"
                    />
                </div>

                <div class="pf-tabs" role="tablist">
                    <button
                        v-for="tab in SERVICE_TABS"
                        :key="tab.value"
                        role="tab"
                        class="pf-tab"
                        :class="{ 'pf-tab--active': activeTab === tab.value }"
                        @click="setTab(tab.value)"
                    >
                        {{ tab.label }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Project grid -->
        <div class="container pf-grid-container">

            <div v-if="visible.length" class="pf-grid">
                <Link
                    v-for="project in visible"
                    :key="project.id"
                    :href="project.slug ? route('projectDetail', project.slug) : '#'"
                    class="pf-card"
                >
                    <!-- Image -->
                    <div class="pf-card-img-wrap">
                        <img
                            :src="imgUrl(project)"
                            :alt="project.title"
                            class="pf-card-img"
                            loading="lazy"
                            @error="$event.target.src = FALLBACK"
                        />
                        <span
                            class="pf-card-badge"
                            :style="{ background: badgeColor(project.service_type) }"
                        >{{ shortType(project.service_type) }}</span>

                        <span
                            v-if="project.status"
                            class="pf-card-status"
                            :class="project.status === 'completed' ? 'pf-status-done' : 'pf-status-wip'"
                        >{{ project.status === 'completed' ? 'Completed' : 'On Going' }}</span>
                    </div>

                    <!-- Body -->
                    <div class="pf-card-body">
                        <h3 class="pf-card-title">{{ project.title }}</h3>

                        <ul class="pf-card-meta">
                            <li v-if="project.client">
                                <i class="bi bi-building"></i>
                                <span>{{ project.client }}</span>
                            </li>
                            <li v-if="project.location">
                                <i class="bi bi-geo-alt"></i>
                                <span>{{ project.location }}</span>
                            </li>
                            <li v-if="yearFromDuration(project.duration)">
                                <i class="bi bi-calendar3"></i>
                                <span>{{ yearFromDuration(project.duration) }}</span>
                            </li>
                        </ul>

                        <span class="pf-card-cta">
                            View Details <i class="bi bi-arrow-right"></i>
                        </span>
                    </div>
                </Link>
            </div>

            <!-- Empty state -->
            <div v-else class="pf-empty">
                <i class="bi bi-search"></i>
                <p>No projects found.</p>
            </div>

            <!-- Load More -->
            <div v-if="hasMore" class="pf-load-wrap">
                <button class="pf-load-btn" @click="loadMore">
                    Load More Projects <i class="bi bi-arrow-clockwise"></i>
                </button>
            </div>

        </div>
    </section>
</template>

<style scoped>
/* ══════════════════════════════════════════
   HERO EXTENSIONS (on top of global .page-hero)
══════════════════════════════════════════ */
.pf-hero-ext {
    min-height: 0 !important;   /* override global 72vh */
    height: auto;
    flex-direction: column;
    justify-content: flex-end;
    align-items: stretch;
    padding-bottom: 0 !important;
}

/* Override global overlay — hanya gelap di area teks hero, bukan stats strip */
.pf-hero-overlay-ext {
    background:
        linear-gradient(90deg, rgba(10,20,50,0.72) 0%, rgba(10,20,50,0.40) 55%, rgba(10,20,50,0.10) 100%),
        linear-gradient(180deg, rgba(10,20,50,0.50) 0%, rgba(10,20,50,0.08) 45%, rgba(10,20,50,0.0) 75%) !important;
    /* berhenti sebelum stats strip — z-index 1 sudah dari global */
}

.pf-hero-body-ext {
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    padding-top: 180px;
    padding-bottom: 40px;
}

/* Stats strip — background solid sendiri, tidak kena overlay foto */
.pf-stats-strip {
    position: relative;
    z-index: 2;
    width: 100%;
    flex-shrink: 0;
    margin-bottom: 0;
}

/* ══════════════════════════════════════════
   FILTER SECTION
══════════════════════════════════════════ */
.pf-section {
    background: #f0f2f8;
    padding: 0 0 72px !important;  /* override global section padding: 80px 0 */
    margin: 0;
    overflow: visible;
}

/* Sticky controls */
.pf-controls-wrap {
    background: #fff;
    border-bottom: 1px solid #e3e7f0;
    box-shadow: 0 2px 16px rgba(43, 65, 132, 0.07);
    position: sticky;
    top: 70px;
    z-index: 20;
}

.pf-controls {
    display: flex;
    align-items: center;
    gap: 20px;
    padding-top: 16px;
    padding-bottom: 16px;
    flex-wrap: wrap;
}

/* Search */
.pf-search-wrap {
    position: relative;
    flex-shrink: 0;
}
.pf-search-icon {
    position: absolute;
    left: 13px;
    top: 50%;
    transform: translateY(-50%);
    color: #9ca3af;
    font-size: 14px;
    pointer-events: none;
}
.pf-search {
    width: 240px;
    padding: 10px 14px 10px 38px;
    border: 1.5px solid #dde1ee;
    border-radius: 8px;
    font-size: 14px;
    color: #1a1a2e;
    background: #f7f8fc;
    outline: none;
    transition: border-color 0.2s, background 0.2s;
}
.pf-search::placeholder { color: #9ca3af; }
.pf-search:focus {
    border-color: #2B4184;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(43,65,132,0.08);
}

/* Tabs */
.pf-tabs {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    align-items: center;
}
.pf-tab {
    padding: 8px 18px;
    border-radius: 50px;
    border: 1.5px solid #dde1ee;
    background: transparent;
    font-size: 13px;
    font-weight: 600;
    color: #52565e;
    cursor: pointer;
    transition: background 0.2s, border-color 0.2s, color 0.2s;
    white-space: nowrap;
    line-height: 1;
}
.pf-tab:hover:not(.pf-tab--active) {
    border-color: #2B4184;
    color: #2B4184;
    background: rgba(43,65,132,0.04);
}
.pf-tab--active {
    background: #2B4184;
    border-color: #2B4184;
    color: #fff;
}

/* ══════════════════════════════════════════
   GRID
══════════════════════════════════════════ */
.pf-grid-container {
    padding-top: 36px;
}

.pf-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 28px;
}

/* ── Card ── */
.pf-card {
    background: #fff;
    border-radius: 14px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    text-decoration: none;
    border: 1px solid #e8ecf6;
    box-shadow: 0 1px 4px rgba(43,65,132,0.06), 0 4px 16px rgba(43,65,132,0.04);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.pf-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 8px 32px rgba(43,65,132,0.14);
}

/* Image area */
.pf-card-img-wrap {
    position: relative;
    aspect-ratio: 16 / 10;
    overflow: hidden;
    background: #c8d0e8;
    flex-shrink: 0;
}
.pf-card-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.5s ease;
}
.pf-card:hover .pf-card-img {
    transform: scale(1.06);
}

.pf-card-badge {
    position: absolute;
    top: 12px;
    left: 12px;
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
    color: #fff;
    z-index: 2;
    line-height: 1;
}
.pf-card-status {
    position: absolute;
    top: 12px;
    right: 12px;
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.5px;
    z-index: 2;
    line-height: 1;
}
.pf-status-done { background: rgba(21,128,61,0.88); color: #fff; }
.pf-status-wip  { background: rgba(180,83,9,0.88);  color: #fff; }

/* Card body */
.pf-card-body {
    padding: 20px 20px 20px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    flex: 1;
}

.pf-card-title {
    font-family: "Figtree", sans-serif;
    font-weight: 700;
    font-size: 15px;
    color: #1a2a4a;
    line-height: 1.45;
    margin: 0;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.pf-card-meta {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 5px;
}
.pf-card-meta li {
    display: flex;
    align-items: flex-start;
    gap: 7px;
    font-size: 12.5px;
    color: #6b7280;
    line-height: 1.4;
}
.pf-card-meta li i {
    color: #2B4184;
    font-size: 12px;
    flex-shrink: 0;
    margin-top: 2px;
}
.pf-card-meta li span {
    overflow: hidden;
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
}

.pf-card-cta {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    color: #2B4184;
    margin-top: auto;
    padding-top: 12px;
    border-top: 1px solid #eef0f8;
    transition: gap 0.2s ease;
}
.pf-card:hover .pf-card-cta { gap: 10px; }

/* ── Empty ── */
.pf-empty {
    text-align: center;
    padding: 80px 0;
    color: #9ca3af;
}
.pf-empty i { font-size: 40px; display: block; margin-bottom: 12px; }
.pf-empty p { font-size: 15px; }

/* ── Load More ── */
.pf-load-wrap {
    display: flex;
    justify-content: center;
    padding-top: 48px;
}
.pf-load-btn {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 13px 36px;
    border-radius: 50px;
    border: 2px solid #2B4184;
    background: transparent;
    color: #2B4184;
    font-size: 14px;
    font-weight: 700;
    letter-spacing: 0.5px;
    cursor: pointer;
    transition: background 0.25s, color 0.25s;
}
.pf-load-btn:hover {
    background: #2B4184;
    color: #fff;
}
.pf-load-btn i { transition: transform 0.45s ease; }
.pf-load-btn:hover i { transform: rotate(180deg); }

/* ══════════════════════════════════════════
   RESPONSIVE
══════════════════════════════════════════ */
@media (max-width: 1024px) {
    .pf-grid { grid-template-columns: repeat(2, 1fr); gap: 20px; }
    .pf-stat-sep { margin: 0 24px; }
}

@media (max-width: 768px) {
    .pf-hero-ext { min-height: auto; }
    .pf-controls { gap: 12px; }
    .pf-search { width: 100%; }
    .pf-search-wrap { width: 100%; }
    .pf-tabs {
        overflow-x: auto;
        flex-wrap: nowrap;
        scrollbar-width: none;
        padding-bottom: 2px;
    }
    .pf-tabs::-webkit-scrollbar { display: none; }
}

@media (max-width: 600px) {
    .pf-grid { grid-template-columns: 1fr; gap: 16px; }
    .pf-stat-sep { margin: 0 16px; }
    .pf-stat i { font-size: 20px; }
    .pf-stat-text strong { font-size: 20px; }
    .pf-controls-wrap { position: static; }
}
</style>
