<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A file of a sequence to download (PDF, document…), stored on the private
 * disk like its images and served by an authenticated route.
 *
 * @property int $id
 * @property int $sequence_id
 * @property string $path
 * @property string $original_name
 * @property string $mime_type
 * @property int $size
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['path', 'original_name', 'mime_type', 'size'])]
class SequenceAttachment extends Model
{
    public const string DISK = SequenceImage::DISK;

    /**
     * Web pages (exercises, animations…): opened in the browser, but in a
     * sandbox, cut off from the site and the reader's session.
     */
    public const array PAGES = ['html', 'htm', 'xhtml', 'xht'];

    /**
     * The sandbox of a page: its scripts, forms and pop-ups work, but it
     * gets an origin of its own (no allow-same-origin), so it cannot read
     * the site nor act with the reader's session.
     */
    public const string PAGE_SANDBOX = 'sandbox allow-scripts allow-forms allow-popups allow-popups-to-escape-sandbox allow-modals allow-downloads';

    /**
     * Opened by the browser, these would run as the reader: always
     * downloaded instead.
     */
    public const array NEVER_INLINE = ['svg', 'xml', 'js', 'mjs', 'php', 'phtml'];

    /**
     * Accepted files, by extension, with the type they are served with:
     * config/attachments.php (refused extensions win over accepted ones).
     *
     * @return array<string, string>
     */
    public static function types(): array
    {
        /** @var array<string, string> $accepted */
        $accepted = config('attachments.accepted', []);
        /** @var list<string> $refused */
        $refused = config('attachments.refused', []);

        return array_diff_key($accepted, array_flip($refused));
    }

    /**
     * @return list<string>
     */
    public static function extensions(): array
    {
        return array_keys(self::types());
    }

    /** Opened in the browser rather than downloaded. */
    public function opensInBrowser(): bool
    {
        /** @var list<string> $inline */
        $inline = config('attachments.inline', []);

        return $this->isPage()
            || (in_array($this->extension(), $inline, true) && ! in_array($this->extension(), self::NEVER_INLINE, true));
    }

    /** A web page, opened in its sandbox. */
    public function isPage(): bool
    {
        return in_array($this->extension(), self::PAGES, true);
    }

    /**
     * @return BelongsTo<Sequence, $this>
     */
    public function sequence(): BelongsTo
    {
        return $this->belongsTo(Sequence::class);
    }

    public function extension(): string
    {
        return strtolower(pathinfo($this->original_name, PATHINFO_EXTENSION));
    }

    /**
     * The Markdown link to this file, e.g. [fiche.pdf](fichier:12).
     */
    public function markdown(): string
    {
        $text = str_replace(['[', ']'], '', $this->original_name);

        return "[{$text}](fichier:{$this->id})";
    }
}
