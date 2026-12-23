<?php

namespace App\Support;

/** Test nazorati darajalari va hodisa turlari. */
class Proctoring
{
    public const LEVELS = ['none' => 0, 'screen' => 1, 'screen_camera' => 2];

    /** Mijozdan keladigan hodisalar. */
    public const CLIENT_EVENT_TYPES = [
        'tab_hidden', 'window_blur', 'fullscreen_exit', 'screen_share_ended', 'camera_ended',
        'face_missing', 'multiple_faces', 'second_monitor', 'copy_attempt', 'detector_unavailable',
    ];

    /** Faqat server yozadigan hodisalar. */
    public const SERVER_EVENT_TYPES = ['resumed', 'device_changed', 'ip_changed', 'proctoring_lowered'];

    /** Qoidabuzarlik hisoblanadiganlar: texnik va xizmat hodisalaridan tashqari hammasi. */
    public const VIOLATION_TYPES = [
        'tab_hidden', 'window_blur', 'fullscreen_exit', 'screen_share_ended', 'camera_ended',
        'face_missing', 'multiple_faces', 'second_monitor', 'copy_attempt',
        'device_changed', 'ip_changed',
    ];

    public static function rank(string $level): int
    {
        return self::LEVELS[$level] ?? 0;
    }
}
