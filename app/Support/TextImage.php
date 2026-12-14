<?php

namespace App\Support;

/**
 * Draws a text as a PNG image, so the participants' browsers have no text
 * to translate (quiz express). Needs GD with FreeType and a TrueType font:
 * the one set in config('express.font'), or one usually installed with
 * the system (DejaVu Sans on Linux, Arial on Windows and macOS).
 */
class TextImage
{
    private const array FONTS = [
        '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
        '/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf',
        '/usr/share/fonts/TTF/DejaVuSans-Bold.ttf',
        'C:\\Windows\\Fonts\\arialbd.ttf',
        '/System/Library/Fonts/Supplemental/Arial Bold.ttf',
    ];

    /** Changed with the drawing: caches keep the images by version. */
    public const int VERSION = 3;

    /** Width at most and text size, in pixels, of a question and of a choice. */
    public const array QUESTION = [800, 44];

    public const array CHOICE = [640, 40];

    public function __construct(private EmojiImages $emojis) {}

    public function available(): bool
    {
        return function_exists('imagettftext') && $this->font() !== null;
    }

    public function font(): ?string
    {
        $configured = config('express.font');

        foreach ([...(is_string($configured) && $configured !== '' ? [$configured] : []), ...self::FONTS] as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * The text wrapped to the width at most, on a transparent background;
     * the image is no wider than its longest line, so pages can show all
     * the images at one scale (same text size, short answers included).
     * The font has no emojis in colour: their images are pasted in, on a
     * white backing (a black flag shows on the night tile too).
     *
     * @param  string  $color  hexadecimal, e.g. #0e0926
     */
    public function png(string $text, int $width, int $size, string $color): string
    {
        $font = $this->requireFont();
        $layout = $this->layout($text, $font, $size, $width);

        $image = imagecreatetruecolor(max(1, $layout['width']), max(1, $layout['height']));
        imagesavealpha($image, true);
        imagealphablending($image, false);
        imagefill($image, 0, 0, (int) imagecolorallocatealpha($image, 0, 0, 0, 127));
        imagealphablending($image, true);

        [$red, $green, $blue] = $this->rgb($color);
        $ink = (int) imagecolorallocate($image, $red, $green, $blue);

        foreach ($layout['runs'] as $run) {
            if ($run['emoji']) {
                $this->pasteEmoji($image, $run['text'], $run['x'], $run['y'], $size);
            } else {
                imagettftext($image, $size * 0.75, 0, $run['x'], $run['y'], $ink, $font, $run['text']);
            }
        }

        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    /**
     * @param  int  $x  left of the emoji's place
     * @param  int  $y  baseline of its line
     */
    private function pasteEmoji(\GdImage $image, string $emoji, int $x, int $y, int $size): void
    {
        $source = imagecreatefromstring((string) $this->emojis->png(EmojiImages::key($emoji)));

        if ($source === false) {
            return;
        }

        // The backing, drawn four times larger then reduced: smooth corners.
        $width = $this->emojiWidth($size) - (int) round($size * 0.1);
        $height = (int) round($size * 1.25);
        $backing = imagecreatetruecolor(max(1, $width * 4), max(1, $height * 4));
        imagealphablending($backing, false);
        imagefill($backing, 0, 0, (int) imagecolorallocatealpha($backing, 255, 255, 255, 127));
        $white = (int) imagecolorallocate($backing, 255, 255, 255);
        [$right, $bottom, $radius] = [$width * 4 - 1, $height * 4 - 1, $size];
        imagefilledrectangle($backing, $radius, 0, $right - $radius, $bottom, $white);
        imagefilledrectangle($backing, 0, $radius, $right, $bottom - $radius, $white);

        foreach ([[$radius, $radius], [$right - $radius, $radius], [$radius, $bottom - $radius], [$right - $radius, $bottom - $radius]] as [$cornerX, $cornerY]) {
            imagefilledellipse($backing, $cornerX, $cornerY, $radius * 2, $radius * 2, $white);
        }

        $left = $x + (int) round($size * 0.05);
        $top = $y - (int) round($size * 0.97);
        imagecopyresampled($image, $backing, $left, $top, 0, 0, $width, $height, $width * 4, $height * 4);

        $side = (int) round($size * 1.05);
        imagecopyresampled(
            $image, $source,
            $left + intdiv($width - $side, 2), $top + intdiv($height - $side, 2), 0, 0,
            $side, $side, imagesx($source), imagesy($source),
        );
    }

    private function requireFont(): string
    {
        return $this->font() ?? throw new \RuntimeException('Aucune police TrueType trouvée.');
    }

    /**
     * The wrapped text as runs, each placed on the image: plain text, or
     * one emoji.
     *
     * @return array{width: int, height: int, runs: list<array{text: string, emoji: bool, x: int, y: int}>}
     */
    private function layout(string $text, string $font, int $size, int $width): array
    {
        $lineHeight = (int) ceil($size * 1.35);
        $lines = $this->wrap(trim($text), $font, $size, $width);
        $runs = [];
        $used = 0;

        foreach ($lines as $index => $line) {
            $x = 0;

            foreach ($this->runs($line) as $run) {
                $runs[] = [...$run, 'x' => $x, 'y' => $size + $index * $lineHeight];
                $x += $this->runWidth($run, $font, $size);
            }

            $used = max($used, $x);
        }

        return [
            'width' => min($width, $used + (int) ceil($size * 0.2)),
            'height' => $lineHeight * count($lines),
            'runs' => $runs,
        ];
    }

    /**
     * @return list<array{text: string, emoji: bool}>
     */
    private function runs(string $line): array
    {
        $runs = [];

        foreach (preg_split(EmojiImages::PATTERN, $line, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [] as $part) {
            // A symbol without an image is left to the font.
            $runs[] = [
                'text' => $part,
                'emoji' => preg_match(EmojiImages::PATTERN, $part) === 1 && $this->emojis->has(EmojiImages::key($part)),
            ];
        }

        return $runs;
    }

    /** Room kept for an emoji, its white backing included. */
    private function emojiWidth(int $size): int
    {
        return (int) ceil($size * 1.5);
    }

    /**
     * @return array{0: int<0, 255>, 1: int<0, 255>, 2: int<0, 255>}
     */
    private function rgb(string $color): array
    {
        $hex = str_pad(substr(ltrim($color, '#'), 0, 6), 6, '0');
        $channel = fn (int $offset): int => max(0, min(255, (int) hexdec(substr($hex, $offset, 2))));

        return [$channel(0), $channel(2), $channel(4)];
    }

    /**
     * Words on lines no wider than the width (a word too long is cut).
     *
     * @return list<string>
     */
    private function wrap(string $text, string $font, int $size, int $width): array
    {
        $lines = [];

        foreach (preg_split('/\R/u', $text) ?: [$text] as $paragraph) {
            $line = '';

            foreach (preg_split('/\s+/u', trim($paragraph)) ?: [] as $word) {
                $candidate = $line === '' ? $word : "{$line} {$word}";

                if ($this->measure($candidate, $font, $size) <= $width) {
                    $line = $candidate;

                    continue;
                }

                if ($line !== '') {
                    $lines[] = $line;
                }

                // A word wider than the line is cut where it no longer fits.
                // (between characters as read: never inside an emoji).
                while ($this->measure($word, $font, $size) > $width && count($letters = $this->characters($word)) > 1) {
                    $cut = count($letters) - 1;

                    while ($cut > 1 && $this->measure(implode('', array_slice($letters, 0, $cut)), $font, $size) > $width) {
                        $cut--;
                    }

                    $lines[] = implode('', array_slice($letters, 0, $cut));
                    $word = implode('', array_slice($letters, $cut));
                }

                $line = $word;
            }

            $lines[] = $line;
        }

        return $lines;
    }

    /**
     * @return list<string>
     */
    private function characters(string $word): array
    {
        $characters = [];

        foreach ($this->runs($word) as $run) {
            $characters = [...$characters, ...($run['emoji'] ? [$run['text']] : mb_str_split($run['text']))];
        }

        return $characters;
    }

    private function measure(string $text, string $font, int $size): int
    {
        return array_sum(array_map(fn (array $run) => $this->runWidth($run, $font, $size), $this->runs($text)));
    }

    /**
     * @param  array{text: string, emoji: bool}  $run
     */
    private function runWidth(array $run, string $font, int $size): int
    {
        if ($run['emoji']) {
            return $this->emojiWidth($size);
        }

        $box = imagettfbbox($size * 0.75, 0, $font, $run['text']);

        return $box === false ? 0 : abs($box[2] - $box[0]);
    }
}
