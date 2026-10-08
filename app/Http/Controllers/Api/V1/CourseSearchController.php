<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Services\CourseDiscoveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseSearchController extends Controller
{
    public function __construct(
        private CourseDiscoveryService $discovery,
    ) {}

    /**
     * Search published courses on public catalogs (discovery). Direct links still work for any shared URL.
     */
    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $q = $q !== '' ? mb_substr($q, 0, 120) : '';

        $user = $request->user();

        if ($q === '' || mb_strlen($q) < 2) {
            $featured = $this->discovery->attachAccessFlags($user, $this->discovery->featuredCourses(12));

            return response()->json([
                'data' => [],
                'featured' => $this->mapCourses($featured),
            ]);
        }

        $courses = $this->discovery->searchCourses($user, $q);
        $spaces = $this->discovery->searchSpaces($q);

        return response()->json([
            'data' => $this->mapCourses($courses),
            'spaces' => $spaces->map(fn ($tenant) => [
                'slug' => $tenant->slug,
                'name' => $tenant->name,
                'published_programs_count' => (int) ($tenant->published_programs_count ?? 0),
                'published_standalone_courses_count' => (int) ($tenant->published_standalone_courses_count ?? 0),
            ])->values()->all(),
        ]);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Course>  $courses
     * @return list<array<string, mixed>>
     */
    private function mapCourses($courses): array
    {
        return $courses->map(function (Course $course): array {
            return [
                'id' => $course->id,
                'title' => $course->title,
                'summary' => $course->summary,
                'tenant_slug' => $course->tenant?->slug,
                'tenant_name' => $course->tenant?->name,
                'program_title' => $course->program?->title,
                'has_access' => (bool) $course->getAttribute('discovery_has_access'),
                'is_featured' => (bool) $course->is_featured,
            ];
        })->values()->all();
    }
}
