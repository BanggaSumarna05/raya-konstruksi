<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { usePageMotion } from '../Composables/usePageMotion';
import { createTrackCarousel } from '../Composables/useTrackCarousel';

usePageMotion();

const props = defineProps({
    blogs: Object,
    instagramPosts: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const instagramUrl = computed(() => page.props.social?.instagram || 'https://www.instagram.com/raya.konstruksi');
const instagramHandle = computed(() => {
    const match = instagramUrl.value.match(/instagram\.com\/([^/?#]+)/i);
    return match ? '@' + match[1].replace(/^@/, '') : '@raya.konstruksi';
});

const igTrack = ref(null);
const igPage = ref(0);
const igPageCount = ref(1);

const igCarousel = createTrackCarousel(igTrack, '.ig-post', igPage, igPageCount);

onMounted(() => {
    igCarousel.update();
    window.addEventListener('resize', igCarousel.update);
});

onUnmounted(() => {
    window.removeEventListener('resize', igCarousel.update);
});

const NEWS_FALLBACK_IMAGE = '/assets/img/projects/lotte-catalyst/catalyst (4).webp';

const allBlogs = ref([...props.blogs.data]);
const currentPage = ref(props.blogs.current_page);
const lastPage = ref(props.blogs.last_page);
const loading = ref(false);

function cardImage(blog) {
    return blog.image ? '/storage/' + blog.image : NEWS_FALLBACK_IMAGE;
}

function onCardImageError(e) {
    if (e.target.dataset.fallback) {
        e.target.style.visibility = 'hidden';
        return;
    }
    e.target.dataset.fallback = '1';
    e.target.src = NEWS_FALLBACK_IMAGE;
}

const loadMore = () => {
    if (currentPage.value >= lastPage.value) return;
    loading.value = true;
    router.get(route('news'), { page: currentPage.value + 1 }, {
        preserveScroll: true,
        preserveState: true,
        only: ['blogs'],
        onSuccess: (page) => {
            allBlogs.value.push(...page.props.blogs.data);
            currentPage.value = page.props.blogs.current_page;
            loading.value = false;
        }
    });
};
</script>

<template>
    <Head title="News &amp; Events" />

    <!-- ── Page Hero ── -->
    <section class="page-hero" style="background-image: url('/assets/img/refresh/news-hero.webp');">
        <div class="page-hero-overlay"></div>
        <div class="container page-hero-body">
            <span class="section-eyebrow">Project Updates</span>
            <h1 class="page-hero-title">News &amp; Events</h1>
            <p class="page-hero-sub">Latest updates, project milestones, and company news from across Indonesia.</p>
        </div>
    </section>

    <!-- ── News Grid (hidden) ── -->
    <section class="news-list-section" style="display:none">
        <div class="news-section-header">
            <div>
                <span class="section-eyebrow">Project Updates</span>
                <h2 class="section-title mt-1 mb-0">Latest News &amp; Updates</h2>
                <div class="section-divider"></div>
            </div>
        </div>
        <div class="news-grid">
            <a v-for="(blog, idx) in allBlogs" :key="blog.id"
               :href="route('newsDetail', blog.slug)"
               class="news-list-card"
               data-rv :data-rv-delay="idx % 4 * 80">
                <span class="news-card-mark" aria-hidden="true">R</span>
                <img class="news-card-bg" :src="cardImage(blog)" alt="" loading="lazy" @error="onCardImageError" />
                <div class="news-card-overlay"></div>
                <div class="news-card-content">
                    <p class="news-card-date"><i class="bi bi-calendar3"></i> {{ new Date(blog.published_at).toLocaleDateString('en-GB', { year: 'numeric', month: 'long', day: 'numeric' }) }}</p>
                    <h3 class="news-card-title">{{ blog.title }}</h3>
                    <p class="news-card-excerpt">{{ blog.content.replace(/<[^>]*>/g, '').slice(0, 80) + '…' }}</p>
                    <span class="news-card-readmore">Read More <i class="bi bi-arrow-right"></i></span>
                </div>
                <div class="news-card-border"></div>
            </a>
        </div>

        <!-- Load More -->
        <div v-if="currentPage < lastPage" class="text-center mt-5 pb-5">
            <button @click="loadMore" :disabled="loading" class="btn-primary">
                <span v-if="loading"><i class="bi bi-arrow-repeat spin me-2"></i>Loading…</span>
                <span v-else>Load More Articles</span>
            </button>
        </div>
    </section>

    <!-- ── Instagram ── -->
    <section class="ig-section">
        <div class="container">

            <!-- Header -->
            <div class="ig-section-head" data-rv>
                <div class="ig-section-head-left">
                    <span class="ig-eyebrow"><span class="ig-eyebrow-bar" aria-hidden="true"></span>Instagram</span>
                    <h2 class="ig-heading">Stay Updated with<br>Our Latest <span>Instagram Posts</span></h2>
                    <p class="ig-lead">Get the latest updates, project highlights, and behind-the-scenes moments from Raya Konstruksi.</p>
                </div>
                <a :href="instagramUrl" target="_blank" rel="noopener noreferrer" class="ig-view-btn">
                    View Instagram
                    <span class="ig-view-btn-arrow"><i class="bi bi-arrow-right" aria-hidden="true"></i></span>
                </a>
            </div>

            <!-- Carousel Wrapper -->
            <div v-if="instagramPosts.length" class="ig-carousel-wrap" data-rv>
                <button type="button" class="ig-nav ig-nav-prev" @click="igCarousel.scroll(-1)" aria-label="Previous posts">
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                </button>
                <button type="button" class="ig-nav ig-nav-next" @click="igCarousel.scroll(1)" aria-label="Next posts">
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </button>

                <div ref="igTrack" class="ig-track" @scroll="igCarousel.update">
                    <div v-for="post in instagramPosts" :key="post.id" class="ig-post">
                        <div class="ig-post-inner">
                            <div class="ig-post-embed">
                                <iframe :src="post.embed" title="Instagram post"
                                    frameborder="0" scrolling="no" loading="lazy"
                                    allowfullscreen></iframe>
                            </div>
                            <div class="ig-post-footer">
                                <p class="ig-post-caption">{{ post.caption || '' }}</p>
                                <a :href="post.url" target="_blank" rel="noopener noreferrer" class="ig-post-open">
                                    <i class="bi bi-instagram"></i> Open
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="ig-dots">
                    <button v-for="n in igPageCount" :key="n" type="button" class="ig-dot"
                        :class="{ 'is-active': igPage === n - 1 }" :aria-label="'Go to page ' + n"
                        @click="igCarousel.go(n - 1)"></button>
                </div>
            </div>

        </div>
    </section>
</template>

<style scoped>
.news-list-section { padding: 0; background: var(--paper); }
.news-section-header {
    display: flex; align-items: flex-end; justify-content: space-between;
    padding: 64px clamp(20px,5vw,80px) 36px; gap: 20px; flex-wrap: wrap; background: var(--paper);
}
.news-grid {
    display: grid; grid-template-columns: repeat(4, 1fr);
    background: var(--navy);
}
.news-list-card {
    position: relative; min-height: 380px; display: flex;
    flex-direction: column; justify-content: flex-end;
    padding: 28px 24px; overflow: hidden; text-decoration: none;
    cursor: pointer;
    background: linear-gradient(150deg, #33499A 0%, #24366E 55%, #1B2A5A 100%);
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.07);
}
.news-card-mark {
    position: absolute;
    right: -0.04em;
    bottom: -0.22em;
    font-family: var(--font-head);
    font-size: clamp(140px, 15vw, 220px);
    font-weight: 800;
    line-height: 1;
    color: rgba(255, 255, 255, 0.06);
    pointer-events: none;
}
.news-card-bg {
    position: absolute; inset: 0; z-index: 1;
    width: 100%; height: 100%; object-fit: cover;
    transition: transform 0.7s cubic-bezier(0.25,0.46,0.45,0.94);
}
.news-list-card:hover .news-card-bg { transform: scale(1.08); }
.news-card-overlay {
    position: absolute; inset: 0; z-index: 1;
    background: linear-gradient(to top, rgba(13,20,40,0.92) 0%, rgba(13,20,40,0.42) 52%, rgba(13,20,40,0.08) 100%);
}
.news-card-content { position: relative; z-index: 3; display: flex; flex-direction: column; gap: 8px; }
.news-card-date { font-size: 11px; font-weight: 700; color: var(--tint); text-transform: uppercase; letter-spacing: 1px; margin: 0; display: flex; align-items: center; gap: 6px; }
.news-card-title { font-family: "Figtree", sans-serif; font-weight: 800; font-size: 15px; color: #fff; line-height: 1.4; margin: 0; }
.news-card-excerpt { font-size: 12px; color: rgba(255,255,255,0.65); line-height: 1.6; margin: 0; max-height: 0; overflow: hidden; opacity: 0; transition: max-height 0.4s ease, opacity 0.35s ease; will-change: max-height; contain: layout; }
.news-list-card:hover .news-card-excerpt { max-height: 60px; opacity: 1; }
.news-card-readmore { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: var(--tint); margin-top: 4px; }
.news-card-readmore i, .news-card-readmore svg { transition: transform 0.25s ease; }
.news-list-card:hover .news-card-readmore i, .news-list-card:hover .news-card-readmore svg { transform: translateX(4px); }
.news-card-border { position: absolute; bottom: 0; left: 0; height: 3px; width: 100%; background: var(--tint); z-index: 4; transform: scaleX(0); transform-origin: left; transition: transform 0.45s ease; }
.news-list-card:hover .news-card-border { transform: scaleX(1); }
.news-list-card + .news-list-card::before { content: ''; position: absolute; top: 10%; left: 0; width: 1px; height: 80%; background: rgba(255,255,255,0.08); z-index: 4; pointer-events: none; }
@media (max-width: 991px) { .news-grid { grid-template-columns: repeat(2, 1fr); } .news-list-card + .news-list-card::before { display: none; } }
@media (max-width: 575px) { .news-grid { grid-template-columns: 1fr; } .news-list-card { min-height: 300px; } .news-card-excerpt { max-height: 60px; opacity: 1; } }

@keyframes spin { to { transform: rotate(360deg); } }
.spin { display: inline-block; animation: spin 1s linear infinite; }

/* ══════════════════════════════════════════
   Instagram Section — matches homepage News card style
   ══════════════════════════════════════════ */
.ig-section {
    padding: 80px 0 100px;
    background: var(--off, #F7F8FA);
    overflow: hidden;
    position: relative;
}
.ig-section::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 1px;
    background: var(--border, #D9DDE5);
}

/* ── Section Header ── */
.ig-section-head {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 32px;
    margin-bottom: 48px;
    flex-wrap: wrap;
}
.ig-section-head-left { max-width: 600px; }

.ig-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    font-family: "Figtree", sans-serif;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.22em;
    text-transform: uppercase;
    color: var(--navy, #2B4184);
    margin-bottom: 14px;
}
.ig-eyebrow-bar {
    width: 24px;
    height: 3px;
    border-radius: 999px;
    background: var(--navy, #2B4184);
    flex: none;
}

.ig-heading {
    margin: 0 0 14px;
    font-family: "Figtree", sans-serif;
    font-size: clamp(28px, 3.6vw, 48px);
    font-weight: 800;
    line-height: 1.08;
    letter-spacing: -0.02em;
    color: var(--eerie, #1E1E1E);
}
.ig-heading span { color: var(--navy, #2B4184); }

.ig-lead {
    margin: 0;
    font-size: 15px;
    line-height: 1.65;
    color: var(--muted, #687080);
    max-width: 480px;
}

/* "View Instagram" button — matches "View All Updates" */
.ig-view-btn {
    display: inline-flex;
    align-items: center;
    gap: 14px;
    padding: 12px 12px 12px 24px;
    height: 52px;
    border-radius: 9999px;
    border: 1px solid var(--border, #D9DDE5);
    background: var(--paper, #fff);
    font-family: "Figtree", sans-serif;
    font-size: 14px;
    font-weight: 700;
    color: var(--eerie, #1E1E1E);
    text-decoration: none;
    white-space: nowrap;
    flex-shrink: 0;
    align-self: flex-end;
    transition: background 0.22s ease, border-color 0.22s ease, transform 0.22s ease, box-shadow 0.22s ease;
    box-shadow: 0 2px 10px rgba(0,0,0,0.06);
}
.ig-view-btn:hover {
    background: var(--navy, #2B4184);
    color: #fff;
    border-color: var(--navy, #2B4184);
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(43,65,132,0.22);
}
.ig-view-btn-arrow {
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: var(--off, #F7F8FA);
    font-size: 13px;
    transition: background 0.22s ease;
}
.ig-view-btn:hover .ig-view-btn-arrow { background: rgba(255,255,255,0.18); }

/* ── Carousel Wrapper ── */
.ig-carousel-wrap {
    position: relative;
}

.ig-nav {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    z-index: 4;
    width: 46px;
    height: 46px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    border: 1px solid var(--border, #D9DDE5);
    border-radius: 50%;
    background: var(--paper, #fff);
    color: var(--eerie, #1E1E1E);
    box-shadow: 0 4px 16px rgba(43,65,132,0.1);
    cursor: pointer;
    transition: background 0.2s ease, border-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
}
.ig-nav-prev { left: -23px; }
.ig-nav-next { right: -23px; }
.ig-nav:hover {
    background: var(--navy, #2B4184);
    border-color: var(--navy, #2B4184);
    color: #fff;
    box-shadow: 0 8px 24px rgba(43,65,132,0.25);
    transform: translateY(-50%) scale(1.06);
}

/* ── Track ── */
.ig-track {
    display: grid;
    grid-auto-flow: column;
    grid-auto-columns: calc((100% - 32px) / 3);
    gap: 16px;
    overflow-x: auto;
    scroll-snap-type: x mandatory;
    scrollbar-width: none;
    padding: 8px 2px 16px;
}
.ig-track::-webkit-scrollbar { display: none; }

/* ── Post Card ── */
.ig-post {
    scroll-snap-align: start;
    min-width: 0;
}
.ig-post-inner {
    background: var(--paper, #fff);
    border-radius: 20px;
    overflow: hidden;
    border: 1px solid var(--border, #D9DDE5);
    box-shadow: 0 4px 20px rgba(43,65,132,0.07);
    transition: transform 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94), box-shadow 0.3s ease;
    display: flex;
    flex-direction: column;
}
.ig-post-inner:hover {
    transform: translateY(-6px);
    box-shadow: 0 20px 48px rgba(43,65,132,0.13);
}

.ig-post-embed {
    position: relative;
    width: 100%;
    overflow: hidden;
    background: var(--off, #F7F8FA);
}
.ig-post-embed iframe {
    display: block;
    width: 1px;
    min-width: 100%;
    height: 600px;
    border: 0;
    background: var(--off, #F7F8FA);
}

/* Footer row inside each card */
.ig-post-footer {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 16px 16px;
    border-top: 1px solid var(--border, #D9DDE5);
}

.ig-post-caption {
    margin: 0;
    font-size: 13px;
    line-height: 1.55;
    color: var(--muted, #687080);
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
    flex: 1;
    min-width: 0;
}

.ig-post-open {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    border-radius: 999px;
    background: var(--off, #F7F8FA);
    border: 1px solid var(--border, #D9DDE5);
    font-family: "Figtree", sans-serif;
    font-size: 12px;
    font-weight: 700;
    color: var(--eerie, #1E1E1E);
    text-decoration: none;
    white-space: nowrap;
    flex-shrink: 0;
    transition: background 0.2s ease, border-color 0.2s ease, color 0.2s ease;
}
.ig-post-open:hover {
    background: var(--navy, #2B4184);
    color: #fff;
    border-color: var(--navy, #2B4184);
}

/* ── Dots ── */
.ig-dots {
    display: flex;
    justify-content: center;
    gap: 0;
    margin-top: 8px;
}
.ig-dot {
    position: relative;
    width: 32px;
    height: 44px;
    padding: 0;
    border: 0;
    background: transparent;
    cursor: pointer;
}
.ig-dot::before {
    content: "";
    position: absolute;
    top: 50%;
    left: 50%;
    width: 8px;
    height: 8px;
    margin: -4px 0 0 -4px;
    border-radius: 50%;
    background: var(--tint, #CAD0E0);
    transition: background 0.2s ease, transform 0.2s ease;
}
.ig-dot.is-active::before {
    background: var(--navy, #2B4184);
    transform: scale(1.2);
}

/* ── Responsive ── */
@media (max-width: 1199px) {
    .ig-track { grid-auto-columns: calc((100% - 16px) / 2); }
}
@media (max-width: 991px) {
    .ig-nav-prev { left: 4px; }
    .ig-nav-next { right: 4px; }
}
@media (max-width: 767px) {
    .ig-section { padding: 60px 0 72px; }
    .ig-section-head { flex-direction: column; align-items: flex-start; }
    .ig-track { grid-auto-columns: calc((100% - 16px) / 2); }
}
@media (max-width: 575px) {
    .ig-track { grid-auto-columns: 86%; }
    .ig-view-btn { width: 100%; justify-content: center; }
}
</style>
