import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:pocket_coach_mobile/api/pocket_coach_api.dart';
import 'package:pocket_coach_mobile/models/course_search_result.dart';
import 'package:pocket_coach_mobile/models/search_course_hit.dart';
import 'package:pocket_coach_mobile/providers/api_provider.dart';
import 'package:pocket_coach_mobile/providers/session_provider.dart';
import 'package:pocket_coach_mobile/providers/user_provider.dart';
import 'package:pocket_coach_mobile/providers/tenant_slug_provider.dart';
import 'package:pocket_coach_mobile/router/app_paths.dart';

/// Global course & space discovery — parity with web `/search`.
class SearchScreen extends ConsumerStatefulWidget {
  const SearchScreen({super.key, this.initialQuery});

  final String? initialQuery;

  @override
  ConsumerState<SearchScreen> createState() => _SearchScreenState();
}

class _SearchScreenState extends ConsumerState<SearchScreen> {
  late final TextEditingController _q;
  var _loading = false;
  String? _error;
  CourseSearchResult? _result;

  @override
  void initState() {
    super.initState();
    _q = TextEditingController(text: widget.initialQuery ?? '');
    WidgetsBinding.instance.addPostFrameCallback((_) => _run());
  }

  @override
  void dispose() {
    _q.dispose();
    super.dispose();
  }

  Future<void> _run() async {
    final token = ref.read(sessionProvider).valueOrNull;
    if (token == null) {
      return;
    }
    final query = _q.text.trim();
    if (query.isNotEmpty && query.length < 2) {
      setState(() {
        _result = null;
        _error = 'Enter at least 2 characters to search.';
      });
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final result = await ref.read(apiProvider).searchCourses(bearer: token, query: query);
      if (mounted) {
        setState(() {
          _result = result;
          _loading = false;
        });
      }
    } on ApiException catch (e) {
      if (mounted) {
        setState(() {
          _loading = false;
          _error = e.message ?? 'Search failed';
        });
      }
    }
  }

  Future<void> _openCourse(SearchCourseHit hit) async {
    final slug = hit.tenantSlug;
    if (slug == null || slug.isEmpty) {
      return;
    }
    final token = ref.read(sessionProvider).valueOrNull;
    if (token != null && !hit.hasAccess) {
      try {
        await ref.read(apiProvider).joinTenant(bearer: token, tenantSlug: slug);
        ref.invalidate(currentUserProvider);
      } on ApiException {
        /* already a member or join blocked — still try course */
      }
    }
    await ref.read(tenantSlugProvider.notifier).setSlug(slug);
    if (!mounted) {
      return;
    }
    context.go(AppPaths.catalogCourse(hit.id));
  }

  @override
  Widget build(BuildContext context) {
    final query = _q.text.trim();
    final searching = query.length >= 2;
    final courses = searching ? (_result?.courses ?? []) : (_result?.featured ?? []);
    final spaces = searching ? (_result?.spaces ?? []) : [];

    return Scaffold(
      appBar: AppBar(
        title: const Text('Discover'),
      ),
      body: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
            child: Text(
              'Find published courses across PocketCoach. Join a space from a course to enroll.',
              style: Theme.of(context).textTheme.bodySmall?.copyWith(
                    color: Theme.of(context).colorScheme.onSurfaceVariant,
                  ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
            child: Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: _q,
                    decoration: const InputDecoration(
                      hintText: 'Course, topic, or coach space…',
                      border: OutlineInputBorder(),
                      isDense: true,
                    ),
                    textInputAction: TextInputAction.search,
                    onSubmitted: (_) => _run(),
                  ),
                ),
                const SizedBox(width: 8),
                FilledButton(
                  onPressed: _loading ? null : _run,
                  child: _loading
                      ? const SizedBox(
                          width: 22,
                          height: 22,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Text('Search'),
                ),
              ],
            ),
          ),
          if (_error != null)
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16),
              child: Text(_error!, style: TextStyle(color: Theme.of(context).colorScheme.error)),
            ),
          if (!searching && !_loading)
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 4, 16, 8),
              child: Text(
                'Featured across PocketCoach',
                style: Theme.of(context).textTheme.titleSmall,
              ),
            ),
          if (searching && spaces.isNotEmpty) ...[
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 4),
              child: Text('Matching spaces', style: Theme.of(context).textTheme.titleSmall),
            ),
            ...spaces.map(
              (s) => ListTile(
                leading: const Icon(Icons.hub_outlined),
                title: Text(s.name),
                subtitle: Text('Open space · ${s.slug}'),
                onTap: () async {
                  final token = ref.read(sessionProvider).valueOrNull;
                  if (token != null) {
                    try {
                      await ref.read(apiProvider).joinTenant(bearer: token, tenantSlug: s.slug);
                      ref.invalidate(currentUserProvider);
                    } on ApiException {
                      /* ignore */
                    }
                  }
                  await ref.read(tenantSlugProvider.notifier).setSlug(s.slug);
                  if (context.mounted) {
                    AppPaths.goHome(context);
                  }
                },
              ),
            ),
          ],
          Expanded(
            child: ListView.builder(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
              itemCount: courses.length,
              itemBuilder: (context, i) {
                final h = courses[i];
                return Card(
                  margin: const EdgeInsets.only(bottom: 8),
                  child: ListTile(
                    title: Text(h.title),
                    subtitle: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        if (h.tenantName != null) Text(h.tenantName!, style: Theme.of(context).textTheme.labelSmall),
                        if (h.programTitle != null) Text(h.programTitle!, style: Theme.of(context).textTheme.bodySmall),
                        if (h.summary != null && h.summary!.isNotEmpty)
                          Text(
                            h.summary!,
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: Theme.of(context).textTheme.bodySmall?.copyWith(
                                  color: Theme.of(context).colorScheme.onSurfaceVariant,
                                ),
                          ),
                        if (!h.hasAccess)
                          Text(
                            'Join space to enroll',
                            style: Theme.of(context).textTheme.labelSmall?.copyWith(
                                  color: Theme.of(context).colorScheme.primary,
                                ),
                          ),
                      ],
                    ),
                    isThreeLine: true,
                    onTap: () => _openCourse(h),
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}
