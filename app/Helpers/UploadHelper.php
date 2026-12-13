<?php

namespace App\Helpers;

use Illuminate\Http\UploadedFile;

/**
 * One source of truth for upload limits, so the admin form, the validation rules
 * and the server's php.ini can never disagree. PHP enforces upload_max_filesize
 * and post_max_size before Laravel sees the request, so every limit here is read
 * from PHP at runtime instead of being hardcoded in the controller.
 */
class UploadHelper
{
    /** Our own ceiling per file, even when the server would allow more. */
    public const APP_MAX_FILE_BYTES = 10 * 1048576;

    /**
     * Effective per-file limit: the lower of our 10 MB cap and the server's
     * upload_max_filesize (which is itself capped by post_max_size).
     */
    public static function maxFileBytes(): int
    {
        return (int) min(self::APP_MAX_FILE_BYTES, UploadedFile::getMaxFilesize());
    }

    /** Same limit in kilobytes, ready for Laravel's `max:` validation rule. */
    public static function maxFileKb(): int
    {
        return (int) floor(self::maxFileBytes() / 1024);
    }

    /** Human-readable per-file limit, e.g. "2 MB". */
    public static function maxFileLabel(): string
    {
        return FormatHelper::megabytes(self::maxFileBytes());
    }

    /** post_max_size covers the whole multipart request: every file plus the text fields. */
    public static function maxPostBytes(): int
    {
        return FormatHelper::toBytes((string) ini_get('post_max_size'));
    }

    /** Human-readable whole-form limit, e.g. "8 MB". */
    public static function maxPostLabel(): string
    {
        return FormatHelper::megabytes(ini_get('post_max_size'));
    }
}
