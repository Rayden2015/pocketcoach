<?php

namespace App\Providers;

use App\Contracts\Payments\PaymentGateway;
use App\Contracts\TaskBoard\TaskBoardGateway;
use App\Listeners\LogNotificationFailed;
use App\Listeners\LogNotificationSent;
use App\Listeners\LogQueueJobFailed;
use App\Listeners\SendFcmPushOnNotification;
use App\Models\Booking;
use App\Models\LessonProgress;
use App\Models\LessonResource;
use App\Models\ReflectionPrompt;
use App\Models\ReflectionResponse;
use App\Models\SpaceAnnouncement;
use App\Models\Tenant;
use App\Observers\ReflectionPromptObserver;
use App\Services\Payments\PaystackClient;
use App\Services\Payments\PaystackGateway;
use App\Services\TaskBoard\NullTaskBoardGateway;
use App\Services\TaskBoard\TrelloTaskBoardGateway;
use App\View\Composers\AppLayoutComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // MySQL utf8mb4: indexed varchar(255) can exceed InnoDB max key length (~1000 bytes on some hosts).
        // Set in register() before boot/migrate; unqualified Blueprint::string() uses this at migration runtime.
        Schema::defaultStringLength(191);

        $this->app->singleton(PaystackClient::class, function ($app): PaystackClient {
            return new PaystackClient(
                secretKey: (string) config('services.paystack.secret_key', ''),
                baseUrl: (string) config('services.paystack.base_url', 'https://api.paystack.co'),
            );
        });

        $this->app->singleton(PaymentGateway::class, PaystackGateway::class);

        $this->app->singleton(TaskBoardGateway::class, function (): TaskBoardGateway {
            $driver = (string) config('task_board.driver', 'null');

            if ($driver === 'trello') {
                $gateway = new TrelloTaskBoardGateway(
                    apiKey: (string) config('task_board.trello.api_key', ''),
                    token: (string) config('task_board.trello.token', ''),
                    explicitListId: (string) config('task_board.trello.default_list_id', ''),
                    boardId: (string) config('task_board.trello.board_id', ''),
                    baseUrl: rtrim((string) config('task_board.trello.base_url', 'https://api.trello.com/1'), '/'),
                );

                if ($gateway->isEnabled()) {
                    return $gateway;
                }

                Log::warning('task_board.trello.misconfigured_using_null_driver');
            }

            return new NullTaskBoardGateway;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('bookings', function (Request $request): Limit {
            return Limit::perMinute(20)->by($request->ip());
        });

        Event::listen(NotificationFailed::class, LogNotificationFailed::class);
        Event::listen(NotificationSent::class, LogNotificationSent::class);
        Event::listen(NotificationSent::class, SendFcmPushOnNotification::class);
        Event::listen(JobFailed::class, LogQueueJobFailed::class);

        ReflectionPrompt::observe(ReflectionPromptObserver::class);

        View::composer('layouts.app', AppLayoutComposer::class);

        Route::bind('tenant', function (string $value): Tenant {
            $slug = strtolower($value);
            if (in_array($slug, config('tenancy.reserved_slugs', []), true)) {
                abort(404);
            }

            return Tenant::query()
                ->where('slug', $slug)
                ->firstOrFail();
        });

        Route::bind('adminTenant', function (string $value): Tenant {
            return Tenant::query()->findOrFail((int) $value);
        });

        $reflectionPromptInTenant = function (string $value, \Illuminate\Routing\Route $route): ReflectionPrompt {
            $tenant = $route->parameter('tenant');
            if (! $tenant instanceof Tenant) {
                abort(404);
            }

            return ReflectionPrompt::query()
                ->where('tenant_id', $tenant->id)
                ->whereKey($value)
                ->firstOrFail();
        };

        // Learn routes use `{reflection_prompt}`; coach `Route::resource('reflections', …)` uses `{reflection}`.
        Route::bind('reflection_prompt', $reflectionPromptInTenant);
        Route::bind('reflection', $reflectionPromptInTenant);

        Route::bind('booking', function (string $value, \Illuminate\Routing\Route $route): Booking {
            $tenant = $route->parameter('tenant');
            if (! $tenant instanceof Tenant) {
                abort(404);
            }

            return Booking::query()
                ->where('tenant_id', $tenant->id)
                ->whereKey($value)
                ->firstOrFail();
        });

        Route::bind('reflectionResponse', function (string $value, \Illuminate\Routing\Route $route): ReflectionResponse {
            $tenant = $route->parameter('tenant');
            if (! $tenant instanceof Tenant) {
                abort(404);
            }

            return ReflectionResponse::query()
                ->whereKey($value)
                ->whereHas('reflectionPrompt', fn ($q) => $q->where('tenant_id', $tenant->id))
                ->firstOrFail();
        });

        Route::bind('announcement', function (string $value, \Illuminate\Routing\Route $route): SpaceAnnouncement {
            $tenant = $route->parameter('tenant');
            if (! $tenant instanceof Tenant) {
                abort(404);
            }

            return SpaceAnnouncement::query()
                ->where('tenant_id', $tenant->id)
                ->whereKey($value)
                ->firstOrFail();
        });

        Route::bind('lessonResource', function (string $value, \Illuminate\Routing\Route $route): LessonResource {
            $tenant = $route->parameter('tenant');
            if (! $tenant instanceof Tenant) {
                if (! is_string($tenant)) {
                    abort(404);
                }
                $tenant = Tenant::query()->where('slug', strtolower($tenant))->firstOrFail();
            }

            $lesson = $route->parameter('lesson');
            if (! $lesson instanceof \App\Models\Lesson) {
                if (! is_numeric($lesson)) {
                    abort(404);
                }
                $lesson = \App\Models\Lesson::query()
                    ->where('tenant_id', $tenant->id)
                    ->whereKey((int) $lesson)
                    ->firstOrFail();
            }

            return LessonResource::query()
                ->where('tenant_id', $tenant->id)
                ->where('lesson_id', $lesson->id)
                ->whereKey($value)
                ->firstOrFail();
        });

        Route::bind('lessonProgress', function (string $value, \Illuminate\Routing\Route $route): LessonProgress {
            $tenant = $route->parameter('tenant');
            if (! $tenant instanceof Tenant) {
                abort(404);
            }

            return LessonProgress::query()
                ->whereKey($value)
                ->where('tenant_id', $tenant->id)
                ->firstOrFail();
        });
    }
}
