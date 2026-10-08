import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:http/http.dart' as http;
import 'package:image_picker/image_picker.dart';
import 'package:pocket_coach_mobile/api/pocket_coach_api.dart';
import 'package:pocket_coach_mobile/providers/api_provider.dart';
import 'package:pocket_coach_mobile/providers/membership_providers.dart';
import 'package:pocket_coach_mobile/providers/session_provider.dart';
import 'package:pocket_coach_mobile/providers/user_provider.dart';
import 'package:pocket_coach_mobile/services/web_links.dart';

/// Profile & account — parity with web `/profile`.
class ProfileScreen extends ConsumerStatefulWidget {
  const ProfileScreen({super.key});

  @override
  ConsumerState<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends ConsumerState<ProfileScreen> {
  final _name = TextEditingController();
  final _headline = TextEditingController();
  final _bio = TextEditingController();
  final _phone = TextEditingController();
  final _avatarUrl = TextEditingController();
  final _linkedin = TextEditingController();
  final _website = TextEditingController();
  final _twitter = TextEditingController();
  final _coachNote = TextEditingController();
  String? _timezone;
  String? _locale;
  String? _avatarPreviewUrl;
  String? _pendingAvatarPath;
  var _hydrated = false;
  var _saving = false;
  final _picker = ImagePicker();

  static const _timezonesBase = <String>[
    'UTC',
    'Africa/Accra',
    'Africa/Lagos',
    'Africa/Nairobi',
    'Europe/London',
    'America/New_York',
    'America/Los_Angeles',
  ];

  static const _locales = <String, String>{
    'en': 'English',
    'fr': 'Français',
    'pt': 'Português',
    'ar': 'العربية',
    'tw': 'Twi',
    'ha': 'Hausa',
  };

  @override
  void dispose() {
    _name.dispose();
    _headline.dispose();
    _bio.dispose();
    _phone.dispose();
    _avatarUrl.dispose();
    _linkedin.dispose();
    _website.dispose();
    _twitter.dispose();
    _coachNote.dispose();
    super.dispose();
  }

  Future<void> _pickAvatar() async {
    final file = await _picker.pickImage(source: ImageSource.gallery, maxWidth: 1200, imageQuality: 85);
    if (file == null) {
      return;
    }
    setState(() => _pendingAvatarPath = file.path);
  }

  List<String> _timezoneChoices() {
    final list = List<String>.from(_timezonesBase);
    final tz = _timezone;
    if (tz != null && tz.isNotEmpty && !list.contains(tz)) {
      list.insert(0, tz);
    }
    return list;
  }

  Map<String, String> _localeChoices() {
    final map = Map<String, String>.from(_locales);
    final l = _locale;
    if (l != null && l.isNotEmpty && !map.containsKey(l)) {
      map[l] = l;
    }
    return map;
  }

  void _hydrate(Map<String, dynamic> u) {
    if (_hydrated) {
      return;
    }
    _hydrated = true;
    _name.text = (u['name'] as String?) ?? '';
    _headline.text = (u['headline'] as String?) ?? '';
    _bio.text = (u['bio'] as String?) ?? '';
    _phone.text = (u['phone'] as String?) ?? '';
    _avatarUrl.text = (u['avatar_url'] as String?) ?? '';
    _linkedin.text = (u['linkedin_url'] as String?) ?? '';
    _website.text = (u['website_url'] as String?) ?? '';
    _twitter.text = (u['twitter_url'] as String?) ?? '';
    _coachNote.text = (u['coach_credentials_note'] as String?) ?? '';
    _timezone = u['timezone'] as String? ?? 'UTC';
    _locale = u['locale'] as String? ?? 'en';
    _avatarPreviewUrl = (u['resolved_avatar_url'] as String?) ?? (u['avatar_url'] as String?);
  }

  Map<String, String> _profileFields() {
    String? opt(String v) => v.trim().isEmpty ? null : v.trim();
    return {
      'name': _name.text.trim(),
      if (opt(_headline.text) != null) 'headline': opt(_headline.text)!,
      if (opt(_bio.text) != null) 'bio': opt(_bio.text)!,
      if (opt(_phone.text) != null) 'phone': opt(_phone.text)!,
      if (opt(_avatarUrl.text) != null) 'avatar_url': opt(_avatarUrl.text)!,
      if (opt(_linkedin.text) != null) 'linkedin_url': opt(_linkedin.text)!,
      if (opt(_website.text) != null) 'website_url': opt(_website.text)!,
      if (opt(_twitter.text) != null) 'twitter_url': opt(_twitter.text)!,
      if (opt(_coachNote.text) != null) 'coach_credentials_note': opt(_coachNote.text)!,
      if (_timezone != null) 'timezone': _timezone!,
      if (_locale != null) 'locale': _locale!,
    };
  }

  Future<void> _save() async {
    setState(() => _saving = true);
    try {
      final token = ref.read(sessionProvider).valueOrNull;
      if (token == null) {
        throw StateError('Not signed in');
      }
      final fields = _profileFields();
      if (_pendingAvatarPath != null) {
        final file = await http.MultipartFile.fromPath('avatar_photo', _pendingAvatarPath!);
        await ref.read(apiProvider).updateProfileMultipart(
              bearer: token,
              fields: fields,
              files: [file],
            );
        _pendingAvatarPath = null;
      } else {
        await ref.read(apiProvider).updateProfile(
              bearer: token,
              fields: fields,
            );
      }
      ref.invalidate(currentUserProvider);
      _hydrated = false;
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Profile saved')),
        );
      }
    } on ApiException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(e.message ?? 'Could not save')),
        );
      }
    } finally {
      if (mounted) {
        setState(() => _saving = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(currentUserProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Profile'),
        actions: [
          IconButton(
            icon: const Icon(Icons.search),
            tooltip: 'Search courses',
            onPressed: () => context.push('/search'),
          ),
          IconButton(
            icon: const Icon(Icons.logout),
            tooltip: 'Sign out',
            onPressed: () => ref.read(sessionProvider.notifier).logout(),
          ),
        ],
      ),
      body: async.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => Center(child: Padding(padding: const EdgeInsets.all(24), child: Text('$e'))),
        data: (u) {
          _hydrate(u);
          final email = u['email'] as String? ?? '';

          return ListView(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 32),
            children: [
              Text(
                email,
                style: Theme.of(context).textTheme.bodySmall?.copyWith(
                      color: Theme.of(context).colorScheme.onSurfaceVariant,
                    ),
              ),
              Center(
                child: CircleAvatar(
                  radius: 40,
                  backgroundImage: _pendingAvatarPath != null
                      ? FileImage(File(_pendingAvatarPath!))
                      : (_avatarPreviewUrl != null && _avatarPreviewUrl!.isNotEmpty)
                          ? NetworkImage(_avatarPreviewUrl!)
                          : null,
                  child: (_pendingAvatarPath == null &&
                          (_avatarPreviewUrl == null || _avatarPreviewUrl!.isEmpty))
                      ? Text(_name.text.isNotEmpty ? _name.text[0].toUpperCase() : '?')
                      : null,
                ),
              ),
              const SizedBox(height: 8),
              Center(
                child: TextButton.icon(
                  onPressed: _saving ? null : _pickAvatar,
                  icon: const Icon(Icons.photo_camera_outlined),
                  label: const Text('Upload photo'),
                ),
              ),
              if (ref.watch(isStaffInCurrentTenantProvider)) ...[
                const SizedBox(height: 12),
                ListTile(
                  contentPadding: EdgeInsets.zero,
                  leading: const Icon(Icons.event_note_outlined),
                  title: const Text('Coach bookings'),
                  subtitle: const Text('Confirm or decline requests'),
                  onTap: () => context.push('/catalog/coach-bookings'),
                ),
              ],
              const SizedBox(height: 12),
              ListTile(
                contentPadding: EdgeInsets.zero,
                leading: const Icon(Icons.school_outlined),
                title: const Text('Become a coach'),
                subtitle: const Text('Create a coaching space on the web'),
                trailing: const Icon(Icons.open_in_new),
                onTap: () => openTenantWebPath('/create-space'),
              ),
              const SizedBox(height: 20),
              TextField(
                controller: _name,
                decoration: const InputDecoration(
                  labelText: 'Name',
                  border: OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _headline,
                decoration: const InputDecoration(
                  labelText: 'Headline',
                  border: OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _bio,
                minLines: 2,
                maxLines: 5,
                decoration: const InputDecoration(
                  labelText: 'Bio',
                  border: OutlineInputBorder(),
                  alignLabelWithHint: true,
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _phone,
                keyboardType: TextInputType.phone,
                decoration: const InputDecoration(
                  labelText: 'Phone',
                  border: OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _avatarUrl,
                decoration: const InputDecoration(
                  labelText: 'Profile photo URL (optional)',
                  border: OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _linkedin,
                decoration: const InputDecoration(
                  labelText: 'LinkedIn',
                  border: OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _website,
                decoration: const InputDecoration(
                  labelText: 'Website',
                  border: OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _twitter,
                decoration: const InputDecoration(
                  labelText: 'Social link',
                  border: OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _coachNote,
                minLines: 2,
                maxLines: 4,
                decoration: const InputDecoration(
                  labelText: 'Coach credentials note (optional)',
                  border: OutlineInputBorder(),
                  alignLabelWithHint: true,
                ),
              ),
              const SizedBox(height: 12),
              InputDecorator(
                decoration: const InputDecoration(
                  labelText: 'Timezone',
                  border: OutlineInputBorder(),
                ),
                child: DropdownButtonHideUnderline(
                  child: DropdownButton<String>(
                    isExpanded: true,
                    value: _timezone,
                    items: _timezoneChoices()
                        .map((z) => DropdownMenuItem(value: z, child: Text(z)))
                        .toList(),
                    onChanged: (v) => setState(() => _timezone = v),
                  ),
                ),
              ),
              const SizedBox(height: 12),
              InputDecorator(
                decoration: const InputDecoration(
                  labelText: 'Language',
                  border: OutlineInputBorder(),
                ),
                child: DropdownButtonHideUnderline(
                  child: DropdownButton<String>(
                    isExpanded: true,
                    value: _locale,
                    items: _localeChoices()
                        .entries
                        .map((e) => DropdownMenuItem(value: e.key, child: Text(e.value)))
                        .toList(),
                    onChanged: (v) => setState(() => _locale = v),
                  ),
                ),
              ),
              const SizedBox(height: 24),
              FilledButton(
                onPressed: _saving ? null : _save,
                child: _saving
                    ? const SizedBox(
                        height: 22,
                        width: 22,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : const Text('Save profile'),
              ),
            ],
          );
        },
      ),
    );
  }
}
