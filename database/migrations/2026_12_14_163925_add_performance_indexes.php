<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add missing performance indexes.
 *
 * Before these indexes:
 *  - blogs: every list/detail query does a full table scan on is_published + published_at
 *  - projects: filter on slug=NOT NULL does a full scan
 *  - careers, offices, instagram_posts, threads_posts, linkedin_posts:
 *    is_active + order filter with no index
 *  - settings: key lookup on every Setting::get() does a full scan
 */
return new class extends Migration
{
    public function up(): void
    {
        // blogs — most-used query: WHERE is_published=1 ORDER BY published_at DESC
        Schema::table('blogs', function (Blueprint $table) {
            if (!$this->hasIndex('blogs', 'blogs_is_published_published_at_index')) {
                $table->index(['is_published', 'published_at'], 'blogs_is_published_published_at_index');
            }
        });

        // projects — filter WHERE slug IS NOT NULL ORDER BY created_at DESC
        Schema::table('projects', function (Blueprint $table) {
            if (!$this->hasIndex('projects', 'projects_slug_created_at_index')) {
                $table->index(['created_at'], 'projects_created_at_index');
            }
        });

        // careers — WHERE is_active=1 ORDER BY order
        Schema::table('careers', function (Blueprint $table) {
            if (!$this->hasIndex('careers', 'careers_is_active_order_index')) {
                $table->index(['is_active', 'order'], 'careers_is_active_order_index');
            }
        });

        // offices — WHERE is_active=1 ORDER BY order
        Schema::table('offices', function (Blueprint $table) {
            if (!$this->hasIndex('offices', 'offices_is_active_order_index')) {
                $table->index(['is_active', 'order'], 'offices_is_active_order_index');
            }
        });

        // instagram_posts — WHERE is_active=1 ORDER BY order
        Schema::table('instagram_posts', function (Blueprint $table) {
            if (!$this->hasIndex('instagram_posts', 'instagram_posts_is_active_order_index')) {
                $table->index(['is_active', 'order'], 'instagram_posts_is_active_order_index');
            }
        });

        // threads_posts — WHERE is_active=1 ORDER BY order
        Schema::table('threads_posts', function (Blueprint $table) {
            if (!$this->hasIndex('threads_posts', 'threads_posts_is_active_order_index')) {
                $table->index(['is_active', 'order'], 'threads_posts_is_active_order_index');
            }
        });

        // linkedin_posts — WHERE is_active=1 ORDER BY order
        Schema::table('linkedin_posts', function (Blueprint $table) {
            if (!$this->hasIndex('linkedin_posts', 'linkedin_posts_is_active_order_index')) {
                $table->index(['is_active', 'order'], 'linkedin_posts_is_active_order_index');
            }
        });

        // clients — WHERE is_active=1 AND is_hero=1 ORDER BY order
        Schema::table('clients', function (Blueprint $table) {
            if (!$this->hasIndex('clients', 'clients_is_active_order_index')) {
                $table->index(['is_active', 'order'], 'clients_is_active_order_index');
            }
        });

        // settings — WHERE key=? (lookup every Setting::get call)
        Schema::table('settings', function (Blueprint $table) {
            if (!$this->hasIndex('settings', 'settings_key_index')) {
                $table->index(['key'], 'settings_key_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('blogs', fn (Blueprint $t) => $t->dropIndex('blogs_is_published_published_at_index'));
        Schema::table('projects', fn (Blueprint $t) => $t->dropIndex('projects_created_at_index'));
        Schema::table('careers', fn (Blueprint $t) => $t->dropIndex('careers_is_active_order_index'));
        Schema::table('offices', fn (Blueprint $t) => $t->dropIndex('offices_is_active_order_index'));
        Schema::table('instagram_posts', fn (Blueprint $t) => $t->dropIndex('instagram_posts_is_active_order_index'));
        Schema::table('threads_posts', fn (Blueprint $t) => $t->dropIndex('threads_posts_is_active_order_index'));
        Schema::table('linkedin_posts', fn (Blueprint $t) => $t->dropIndex('linkedin_posts_is_active_order_index'));
        Schema::table('clients', fn (Blueprint $t) => $t->dropIndex('clients_is_active_order_index'));
        Schema::table('settings', fn (Blueprint $t) => $t->dropIndex('settings_key_index'));
    }

    /**
     * Check if an index already exists (safe re-run).
     */
    private function hasIndex(string $table, string $indexName): bool
    {
        $indexes = \DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]);
        return count($indexes) > 0;
    }
};
