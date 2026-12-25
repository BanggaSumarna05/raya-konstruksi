<?php

namespace App\Providers;

use App\Listeners\LogAuthenticationEvents;
use App\Models\Blog;
use App\Models\Career;
use App\Models\Client;
use App\Models\Office;
use App\Models\Project;
use App\Models\ThreadsPost;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // ── Security event logging (OWASP A09) ───────────────────────────────
        $logger = new LogAuthenticationEvents();
        Event::listen(Login::class,         [$logger, 'handleLogin']);
        Event::listen(Failed::class,        [$logger, 'handleFailed']);
        Event::listen(Lockout::class,       [$logger, 'handleLockout']);
        Event::listen(Logout::class,        [$logger, 'handleLogout']);
        Event::listen(PasswordReset::class, [$logger, 'handlePasswordReset']);

        // Register reCAPTCHA validator
        Validator::extend(
            'recaptcha',
            'App\\Validators\\ReCaptcha@validate'
        );

        // Share reCAPTCHA site key to all Inertia pages
        Inertia::share([
            'config' => [
                'google_recaptcha_key' => config('services.recaptcha.site_key'),
            ],
        ]);

        // Rate limiter for the inquiry form — max 5 submissions per minute per IP
        RateLimiter::for('inquiry', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        /*
         * Invalidasi cache di level model — menjamin situs selalu menampilkan
         * data terbaru setelah create/edit/delete/bulk-delete dari panel admin.
         */

        // Blog: homepage + listing news + halaman detail per-slug
        $clearBlogCaches = function (Blog $blog) {
            Cache::forget('home_blogs');
            Cache::forget("blog_{$blog->slug}");
            foreach (range(1, 30) as $page) {
                Cache::forget("news_listing_{$page}");
            }
        };
        Blog::saved($clearBlogCaches);
        Blog::deleted($clearBlogCaches);
        Blog::restored($clearBlogCaches);

        // Project: homepage + halaman portfolio
        $clearProjectCaches = function () {
            Cache::forget('home_projects');
            Cache::forget('portfolio_projects');
            Cache::forget('who_we_are_projects');
        };
        Project::saved($clearProjectCaches);
        Project::deleted($clearProjectCaches);

        // Client: carousel hero + daftar client
        $clearClientCaches = function () {
            Cache::forget('clients_hero');
            Cache::forget('clients_active');
            Cache::forget('active_clients'); // cache key lama
        };
        Client::saved($clearClientCaches);
        Client::deleted($clearClientCaches);
        Client::restored($clearClientCaches);

        // Career: halaman careers
        $clearCareerCaches = function () {
            Cache::forget('career_list');
            Cache::forget('career_linkedin_posts');
        };
        Career::saved($clearCareerCaches);
        Career::deleted($clearCareerCaches);

        // ThreadsPost: embed di halaman careers
        $clearThreadsCaches = function () {
            Cache::forget('career_threads_posts');
        };
        ThreadsPost::saved($clearThreadsCaches);
        ThreadsPost::deleted($clearThreadsCaches);

        // Office: halaman contact
        $clearOfficeCaches = function () {
            Cache::forget('contact_offices');
        };
        Office::saved($clearOfficeCaches);
        Office::deleted($clearOfficeCaches);
    }
}
