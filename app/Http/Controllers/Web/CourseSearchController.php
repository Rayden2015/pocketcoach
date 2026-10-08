<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\CourseDiscoveryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourseSearchController extends Controller
{
    public function __construct(
        private CourseDiscoveryService $discovery,
    ) {}

    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $query = $query !== '' ? mb_substr($query, 0, 120) : '';

        $user = $request->user();

        $featured = $query === ''
            ? $this->discovery->attachAccessFlags($user, $this->discovery->featuredCourses(12))
            : collect();

        $courses = $query !== ''
            ? $this->discovery->searchCourses($user, $query)
            : collect();

        $spaces = $query !== ''
            ? $this->discovery->searchSpaces($query)
            : collect();

        return view('search.courses', [
            'query' => $query,
            'courses' => $courses,
            'spaces' => $spaces,
            'featured' => $featured,
        ]);
    }
}
