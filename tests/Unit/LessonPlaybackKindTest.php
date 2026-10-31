<?php

namespace Tests\Unit;

use App\Models\Lesson;
use Tests\TestCase;

class LessonPlaybackKindTest extends TestCase
{
    public function test_video_lesson_with_mp3_path_plays_as_audio(): void
    {
        $lesson = new Lesson([
            'lesson_type' => Lesson::TYPE_VIDEO,
            'media_disk_path' => 'lessons/9/day-0.mp3',
        ]);

        $this->assertTrue($lesson->looksLikeAudio());
        $this->assertSame(Lesson::TYPE_AUDIO, $lesson->playbackKind());
    }

    public function test_video_mp4_stays_video(): void
    {
        $lesson = new Lesson([
            'lesson_type' => Lesson::TYPE_VIDEO,
            'media_disk_path' => 'lessons/9/intro.mp4',
        ]);

        $this->assertFalse($lesson->looksLikeAudio());
        $this->assertSame(Lesson::TYPE_VIDEO, $lesson->playbackKind());
    }

    public function test_drive_urls_are_not_inline_playable(): void
    {
        $this->assertFalse(Lesson::urlIsInlinePlayable('https://drive.google.com/file/d/abc/view'));
        $this->assertTrue(Lesson::urlIsInlinePlayable('https://cdn.example.com/lesson.mp4'));
    }
}
