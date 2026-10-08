@if (session('course_completed'))
    @php($celebration = session('course_completed'))
    <div id="course-completed-modal" class="fixed inset-0 z-[100] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="course-completed-title">
        <div class="absolute inset-0 bg-stone-900/60 backdrop-blur-sm" data-celebration-dismiss></div>
        <div class="relative w-full max-w-md rounded-3xl border border-teal-200/80 bg-white p-8 text-center shadow-2xl">
            <p class="text-4xl" aria-hidden="true">🎉</p>
            <h2 id="course-completed-title" class="mt-4 text-2xl font-bold tracking-tight text-stone-900">Course complete!</h2>
            <p class="mt-2 text-sm text-stone-600">You finished <strong class="text-teal-800">{{ $celebration['course_title'] ?? 'this course' }}</strong>. Great work staying with it.</p>
            <div class="mt-8 flex flex-col gap-2 sm:flex-row sm:justify-center">
                <a href="{{ $celebration['course_url'] ?? route('my-learning') }}" class="inline-flex justify-center rounded-full bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-teal-700">
                    View course
                </a>
                <a href="{{ $celebration['my_learning_url'] ?? route('my-learning') }}" class="inline-flex justify-center rounded-full border border-stone-300 bg-white px-5 py-2.5 text-sm font-semibold text-stone-800 hover:bg-stone-50">
                    My learning
                </a>
            </div>
            <button type="button" class="mt-4 text-sm font-medium text-stone-500 hover:text-stone-800" data-celebration-dismiss>Close</button>
        </div>
    </div>
    <script>
        (function () {
            const root = document.getElementById('course-completed-modal');
            if (!root) return;
            root.querySelectorAll('[data-celebration-dismiss]').forEach(function (el) {
                el.addEventListener('click', function () { root.remove(); });
            });
        })();
    </script>
@endif
