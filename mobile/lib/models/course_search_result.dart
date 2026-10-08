import 'package:pocket_coach_mobile/models/search_course_hit.dart';

class SearchSpaceHit {
  const SearchSpaceHit({
    required this.slug,
    required this.name,
    this.publishedProgramsCount = 0,
    this.publishedStandaloneCoursesCount = 0,
  });

  factory SearchSpaceHit.fromJson(Map<String, dynamic> j) {
    return SearchSpaceHit(
      slug: j['slug'] as String? ?? '',
      name: j['name'] as String? ?? '',
      publishedProgramsCount: _int(j['published_programs_count']),
      publishedStandaloneCoursesCount: _int(j['published_standalone_courses_count']),
    );
  }

  final String slug;
  final String name;
  final int publishedProgramsCount;
  final int publishedStandaloneCoursesCount;
}

class CourseSearchResult {
  const CourseSearchResult({
    required this.courses,
    required this.featured,
    required this.spaces,
  });

  factory CourseSearchResult.fromJson(Map<String, dynamic> map) {
    List<SearchCourseHit> parseList(Object? raw) {
      if (raw is! List) {
        return [];
      }
      return raw
          .whereType<Map<String, dynamic>>()
          .map(SearchCourseHit.fromJson)
          .toList();
    }

    return CourseSearchResult(
      courses: parseList(map['data']),
      featured: parseList(map['featured']),
      spaces: map['spaces'] is List
          ? (map['spaces'] as List)
              .whereType<Map<String, dynamic>>()
              .map(SearchSpaceHit.fromJson)
              .toList()
          : [],
    );
  }

  final List<SearchCourseHit> courses;
  final List<SearchCourseHit> featured;
  final List<SearchSpaceHit> spaces;
}

int _int(Object? v) {
  if (v is int) {
    return v;
  }
  if (v is num) {
    return v.toInt();
  }
  return int.tryParse('$v') ?? 0;
}
