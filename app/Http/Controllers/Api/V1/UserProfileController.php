<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use DateTimeZone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UserProfileController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($request->hasFile('avatar_photo') || $request->hasFile('coach_credentials_file')) {
            return $this->applyUpdate($request, $user, includeUploads: true);
        }

        return $this->applyUpdate($request, $user, includeUploads: false);
    }

    private function applyUpdate(Request $request, User $user, bool $includeUploads): JsonResponse
    {
        $input = $request->only([
            'name',
            'headline',
            'bio',
            'phone',
            'avatar_url',
            'linkedin_url',
            'website_url',
            'twitter_url',
            'timezone',
            'locale',
            'coach_credentials_note',
        ]);

        foreach (['headline', 'bio', 'phone', 'avatar_url', 'linkedin_url', 'website_url', 'twitter_url', 'coach_credentials_note'] as $key) {
            if (! isset($input[$key]) || $input[$key] === '') {
                $input[$key] = null;

                continue;
            }
            if (is_string($input[$key])) {
                $input[$key] = trim($input[$key]);
                if ($input[$key] === '') {
                    $input[$key] = null;
                }
            }
        }

        foreach (['linkedin_url', 'website_url', 'twitter_url', 'avatar_url'] as $urlKey) {
            if (! empty($input[$urlKey]) && is_string($input[$urlKey]) && ! preg_match('#^https?://#i', $input[$urlKey])) {
                $input[$urlKey] = 'https://'.$input[$urlKey];
            }
        }

        $timezoneIds = DateTimeZone::listIdentifiers();
        $localeKeys = ['en', 'fr', 'pt', 'ar', 'tw', 'ha'];
        $localeAllowed = array_values(array_unique(array_merge(
            $localeKeys,
            array_filter([(string) $user->locale]),
        )));

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'headline' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:5000'],
            'phone' => ['nullable', 'string', 'max:48'],
            'avatar_url' => ['nullable', 'url', 'max:2048'],
            'linkedin_url' => ['nullable', 'url', 'max:512'],
            'website_url' => ['nullable', 'url', 'max:512'],
            'twitter_url' => ['nullable', 'url', 'max:512'],
            'timezone' => ['nullable', 'string', 'max:64', Rule::in($timezoneIds)],
            'locale' => ['nullable', 'string', 'max:16', Rule::in($localeAllowed)],
            'coach_credentials_note' => ['nullable', 'string', 'max:2000'],
        ];

        if ($includeUploads) {
            $validated = validator(
                array_merge($input, [
                    'avatar_photo' => $request->file('avatar_photo'),
                    'coach_credentials_file' => $request->file('coach_credentials_file'),
                ]),
                array_merge($rules, [
                    'avatar_photo' => ['nullable', 'image', 'max:2048'],
                    'coach_credentials_file' => ['nullable', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png'],
                    'remove_avatar_upload' => ['nullable', 'boolean'],
                    'remove_coach_credentials_file' => ['nullable', 'boolean'],
                ]),
            )->validate();

            if ($request->boolean('remove_avatar_upload') && $user->avatar_disk_path) {
                Storage::disk('public')->delete($user->avatar_disk_path);
                $user->avatar_disk_path = null;
            }

            if ($request->hasFile('avatar_photo')) {
                $photo = $request->file('avatar_photo');
                if ($photo instanceof UploadedFile) {
                    if ($user->avatar_disk_path) {
                        Storage::disk('public')->delete($user->avatar_disk_path);
                    }
                    $user->avatar_disk_path = $photo->store('avatars/'.$user->id, 'public');
                }
            }

            if ($request->boolean('remove_coach_credentials_file') && $user->coach_credentials_disk_path) {
                Storage::disk('public')->delete($user->coach_credentials_disk_path);
                $user->coach_credentials_disk_path = null;
            }

            if ($request->hasFile('coach_credentials_file')) {
                $cred = $request->file('coach_credentials_file');
                if ($cred instanceof UploadedFile) {
                    if ($user->coach_credentials_disk_path) {
                        Storage::disk('public')->delete($user->coach_credentials_disk_path);
                    }
                    $user->coach_credentials_disk_path = $cred->store('coach-credentials/'.$user->id, 'public');
                }
            }
        } else {
            $validated = validator($input, $rules)->validate();
        }

        $user->fill(Arr::only($validated, [
            'name',
            'headline',
            'bio',
            'phone',
            'avatar_url',
            'linkedin_url',
            'website_url',
            'twitter_url',
            'timezone',
            'locale',
            'coach_credentials_note',
        ]));
        $user->save();

        return response()->json([
            'data' => $this->serializeUser($user->fresh()),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function serializeUser(User $user): array
    {
        return array_merge($user->toArray(), [
            'resolved_avatar_url' => $user->resolvedAvatarUrl(),
        ]);
    }
}
