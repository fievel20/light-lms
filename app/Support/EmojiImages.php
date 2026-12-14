<?php

namespace App\Support;

use ZipArchive;

/**
 * The emojis of the quizzes as images (Twemoji, resources/emoji): the same
 * on every phone and computer, whatever fonts they have.
 */
class EmojiImages
{
    /**
     * One emoji as read, whatever it is made of: a flag (two letters, or a
     * black flag and its tags), a digit in a box, a symbol with its skin
     * tone, several joined into one (a family…). Same rule in emoji.ts.
     */
    public const string PATTERN = '/('
        .'[\x{1F1E6}-\x{1F1FF}]{2}'
        .'|[0-9#*]\x{FE0F}?\x{20E3}'
        .'|(?:'.self::SYMBOL.')(?:\x{200D}(?:'.self::SYMBOL.'))*'
        .')/u';

    private const string SYMBOL = '(?:[\x{1F000}-\x{1FAFF}\x{231A}\x{231B}\x{2328}\x{23CF}\x{23E9}-\x{23F3}\x{23F8}-\x{23FA}\x{2600}-\x{27BF}\x{2B05}-\x{2B07}\x{2B1B}\x{2B1C}\x{2B50}\x{2B55}]'
        .'|[\x{00A9}\x{00AE}\x{203C}-\x{3299}](?=\x{FE0F}))'
        .'[\x{FE0E}\x{FE0F}]?[\x{1F3FB}-\x{1F3FF}]?[\x{E0020}-\x{E007F}]*';

    private ?ZipArchive $archive = null;

    /**
     * The name of an emoji's image: its code points in hexadecimal, without
     * the presentation selectors (e.g. 1f44d-1f3fd).
     */
    public static function key(string $emoji): string
    {
        $codes = array_map(fn (string $character) => dechex(mb_ord($character, 'UTF-8')), mb_str_split($emoji));

        return implode('-', array_diff($codes, ['fe0e', 'fe0f']));
    }

    /**
     * The 72x72 PNG of this name, or null when there is none.
     */
    public function png(string $key): ?string
    {
        $png = $this->archive()?->getFromName("{$key}.png");

        return is_string($png) ? $png : null;
    }

    public function has(string $key): bool
    {
        $archive = $this->archive();

        return $archive !== null && $archive->locateName("{$key}.png") !== false;
    }

    private function archive(): ?ZipArchive
    {
        if ($this->archive === null && class_exists(ZipArchive::class)) {
            $archive = new ZipArchive;

            if ($archive->open(resource_path('emoji/twemoji-72.zip'), ZipArchive::RDONLY) === true) {
                $this->archive = $archive;
            }
        }

        return $this->archive;
    }
}
