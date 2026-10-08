<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\CourseReview;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\LessonResource;
use App\Models\Module;
use App\Models\Product;
use App\Models\Program;
use App\Models\ReflectionPrompt;
use App\Models\SpaceAnnouncement;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Extra demo content so every major surface has realistic data (discovery, reviews, announcements, resources, progress).
 */
class PocketCoachShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->enrichNorthstar();
        $this->seedKemiWellnessTenant();
        $this->seedAdeolaExtras();
        $this->seedProgressAndReviews();
    }

    private function enrichNorthstar(): void
    {
        $tenant = Tenant::query()->where('slug', 'northstar')->first();
        $coach = User::query()->where('email', 'kwesi@pocketcoach.test')->first();
        if ($tenant === null || $coach === null) {
            return;
        }

        $tenant->forceFill([
            'branding' => array_replace_recursive((array) ($tenant->branding ?? []), [
                'welcome_headline' => 'Lead with clarity — Northstar Leadership Studio.',
            ]),
            'settings' => array_replace_recursive((array) ($tenant->settings ?? []), [
                'catalog' => [
                    'intro_markdown' => "## Northstar Leadership Studio\n\nPrograms for **new and growing leads** — self-awareness, dialogue, and team cadence.\n\nSearch *leadership* or *dialogue* on Discover to find us, or browse the catalog below.",
                    'show_featured_first' => true,
                ],
            ]),
        ])->save();

        Program::query()->where('tenant_id', $tenant->id)->update(['is_featured' => true, 'catalog_view_count' => 180]);
        Course::query()->where('tenant_id', $tenant->id)->update(['catalog_view_count' => 240]);

        ReflectionPrompt::query()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'title' => 'Reflection — One leadership win this week'],
            [
                'author_id' => $coach->id,
                'body' => 'What is one moment you led well — even if small? What made it work?',
                'is_published' => true,
                'published_at' => now()->subHours(5),
            ],
        );

        SpaceAnnouncement::query()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'title' => 'New cohort office hours'],
            [
                'author_id' => $coach->id,
                'body' => 'Join live Q&A every Thursday 18:00 GMT. Link posted in the team channel.',
                'is_published' => true,
                'published_at' => now()->subDay(),
            ],
        );
    }

    private function seedKemiWellnessTenant(): void
    {
        $coach = User::query()->firstOrCreate(
            ['email' => 'kemi@pocketcoach.test'],
            ['name' => 'Coach Kemi', 'password' => 'password', 'email_verified_at' => now()],
        );

        $tenant = Tenant::query()->firstOrCreate(
            ['slug' => 'kemi-wellness'],
            [
                'name' => 'Kemi Wellness Collective',
                'status' => Tenant::STATUS_ACTIVE,
                'branding' => ['primary' => '#be185d', 'accent' => '#fbbf24', 'welcome_headline' => 'Move, breathe, reset.'],
            ],
        );

        TenantMembership::query()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'user_id' => $coach->id],
            ['role' => 'owner'],
        );

        $program = Program::query()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => 'mind-body'],
            [
                'title' => 'Mind & body reset',
                'summary' => 'Gentle yoga, breathwork, and recovery for busy professionals.',
                'sort_order' => 1,
                'is_published' => true,
                'is_featured' => true,
                'catalog_view_count' => 310,
            ],
        );

        $courseYoga = Course::query()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => 'morning-yoga'],
            [
                'program_id' => $program->id,
                'title' => 'Morning yoga foundations',
                'summary' => '15-minute flows to start the day without burnout.',
                'sort_order' => 1,
                'is_published' => true,
                'is_featured' => true,
                'catalog_view_count' => 520,
            ],
        );

        $modFlow = Module::query()->firstOrCreate(
            ['course_id' => $courseYoga->id, 'slug' => 'gentle-flow'],
            [
                'tenant_id' => $tenant->id,
                'title' => 'Gentle flow',
                'sort_order' => 1,
                'is_published' => true,
            ],
        );

        Lesson::query()->firstOrCreate(
            ['course_id' => $courseYoga->id, 'slug' => 'sun-salutation-a'],
            [
                'tenant_id' => $tenant->id,
                'module_id' => $modFlow->id,
                'title' => 'Sun salutation A (slow)',
                'lesson_type' => 'text',
                'body' => "Move with breath — **no perfect poses**. Three rounds, rest as needed.",
                'sort_order' => 1,
                'is_published' => true,
            ],
        );

        $courseBreath = Course::query()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => 'breathwork-basics'],
            [
                'program_id' => $program->id,
                'title' => 'Breathwork basics',
                'summary' => 'Box breathing and extended exhale for calm focus.',
                'sort_order' => 2,
                'is_published' => true,
                'is_featured' => false,
                'catalog_view_count' => 190,
            ],
        );

        $modBreath = Module::query()->firstOrCreate(
            ['course_id' => $courseBreath->id, 'slug' => 'calm-breath'],
            [
                'tenant_id' => $tenant->id,
                'title' => 'Calm breath',
                'sort_order' => 1,
                'is_published' => true,
            ],
        );

        Lesson::query()->firstOrCreate(
            ['course_id' => $courseBreath->id, 'slug' => 'box-breathing'],
            [
                'tenant_id' => $tenant->id,
                'module_id' => $modBreath->id,
                'title' => 'Box breathing (4-4-4-4)',
                'lesson_type' => 'text',
                'body' => "Inhale **4**, hold **4**, exhale **4**, hold **4**. Repeat for two minutes. Stop if dizzy.",
                'sort_order' => 1,
                'is_published' => true,
            ],
        );

        Product::query()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => 'yoga-free'],
            [
                'name' => 'Morning yoga — community',
                'type' => Product::TYPE_FREE,
                'currency' => 'NGN',
                'course_id' => $courseYoga->id,
                'is_active' => true,
            ],
        );

        SpaceAnnouncement::query()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'title' => 'Welcome — start with Morning yoga'],
            [
                'author_id' => $coach->id,
                'body' => 'New here? Enroll in **Morning yoga foundations** — free this month.',
                'is_published' => true,
                'published_at' => now()->subHours(8),
            ],
        );
    }

    private function seedAdeolaExtras(): void
    {
        $tenant = Tenant::query()->where('slug', 'adeola')->first();
        $coach = User::query()->where('email', 'coach@pocketcoach.test')->first();
        if ($tenant === null || $coach === null) {
            return;
        }

        $welcome = Lesson::query()
            ->where('tenant_id', $tenant->id)
            ->where('slug', 'welcome')
            ->first();

        if ($welcome !== null) {
            LessonResource::query()->firstOrCreate(
                ['lesson_id' => $welcome->id, 'title' => 'Sprint worksheet (PDF link)'],
                [
                    'tenant_id' => $tenant->id,
                    'kind' => LessonResource::KIND_LINK,
                    'external_url' => 'https://example.com/mindset-sprint-worksheet',
                    'sort_order' => 1,
                ],
            );
            LessonResource::query()->firstOrCreate(
                ['lesson_id' => $welcome->id, 'title' => 'Recommended reading'],
                [
                    'tenant_id' => $tenant->id,
                    'kind' => LessonResource::KIND_LINK,
                    'external_url' => 'https://example.com/articles/habit-stacking',
                    'sort_order' => 2,
                ],
            );
        }

        SpaceAnnouncement::query()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'title' => 'Mindset Sprint — Week 2 is live'],
            [
                'author_id' => $coach->id,
                'body' => 'If you finished Week 1, open **Week 2 — Momentum** in the catalog. Reply to today’s reflection with your focus block plan.',
                'is_published' => true,
                'published_at' => now()->subHours(12),
            ],
        );
    }

    private function seedProgressAndReviews(): void
    {
        $learner = User::query()->where('email', 'learner@pocketcoach.test')->first();
        $adeola = Tenant::query()->where('slug', 'adeola')->first();
        if ($learner === null || $adeola === null) {
            return;
        }

        $lessons = Lesson::query()
            ->where('tenant_id', $adeola->id)
            ->where('is_published', true)
            ->orderBy('id')
            ->limit(4)
            ->get();

        foreach ($lessons as $i => $lesson) {
            LessonProgress::query()->updateOrCreate(
                [
                    'tenant_id' => $adeola->id,
                    'user_id' => $learner->id,
                    'lesson_id' => $lesson->id,
                ],
                [
                    'notes' => 'Demo notes for '.$lesson->title,
                    'completed_at' => $i < 2 ? now()->subDays(2 - $i) : null,
                    'content_progress_percent' => $i < 2 ? 100 : 40,
                ],
            );
        }

        $course = Course::query()->where('tenant_id', $adeola->id)->where('slug', 'week-1-foundations')->first();
        if ($course !== null) {
            CourseReview::query()->firstOrCreate(
                [
                    'course_id' => $course->id,
                    'user_id' => $learner->id,
                ],
                [
                    'tenant_id' => $adeola->id,
                    'rating' => 5,
                    'comment' => 'Clear, practical, and easy to fit into my mornings.',
                    'first_submitted_at' => now()->subDays(4),
                ],
            );
        }

        $northstarCourse = Course::query()
            ->whereHas('tenant', fn ($q) => $q->where('slug', 'northstar'))
            ->where('slug', 'self-awareness')
            ->first();

        $amina = User::query()->where('email', 'amina@pocketcoach.test')->first();
        if ($northstarCourse !== null && $amina !== null) {
            CourseReview::query()->firstOrCreate(
                [
                    'course_id' => $northstarCourse->id,
                    'user_id' => $amina->id,
                ],
                [
                    'tenant_id' => $northstarCourse->tenant_id,
                    'rating' => 4,
                    'comment' => 'The values audit lesson sparked a great team conversation.',
                    'first_submitted_at' => now()->subDays(6),
                ],
            );
        }
    }
}
