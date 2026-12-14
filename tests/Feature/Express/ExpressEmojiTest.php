<?php

use App\Actions\Express\ExpressGame;
use App\Models\ExpressQuiz;
use App\Support\EmojiImages;
use App\Support\ExpressState;
use App\Support\TextImage;

/** How many pixels of the image are in colour (neither grey nor transparent). */
function colouredPixels(string $png): int
{
    $image = imagecreatefromstring($png);
    $count = 0;

    for ($x = 0; $x < imagesx($image); $x++) {
        for ($y = 0; $y < imagesy($image); $y++) {
            $color = imagecolorsforindex($image, imagecolorat($image, $x, $y));
            $channels = [$color['red'], $color['green'], $color['blue']];
            $count += $color['alpha'] < 64 && max($channels) - min($channels) > 60 ? 1 : 0;
        }
    }

    return $count;
}

dataset('émojis', [
    'pouce' => ["\u{1F44D}", '1f44d'],
    'pouce, couleur de peau' => ["\u{1F44D}\u{1F3FD}", '1f44d-1f3fd'],
    'drapeau noir' => ["\u{1F3F4}", '1f3f4'],
    'drapeau anglais' => ["\u{1F3F4}\u{E0067}\u{E0062}\u{E0065}\u{E006E}\u{E0067}\u{E007F}", '1f3f4-e0067-e0062-e0065-e006e-e0067-e007f'],
    'drapeau français' => ["\u{1F1EB}\u{1F1F7}", '1f1eb-1f1f7'],
    'famille' => ["\u{1F468}\u{200D}\u{1F469}\u{200D}\u{1F467}", '1f468-200d-1f469-200d-1f467'],
    'cœur' => ["\u{2764}\u{FE0F}", '2764'],
    'étoile' => ["\u{2B50}", '2b50'],
    'touche 1' => ["1\u{FE0F}\u{20E3}", '31-20e3'],
]);

it('reconnaît chaque émoji entier et sert son image, sans compte', function (string $emoji, string $key) {
    expect(preg_split(EmojiImages::PATTERN, "Voir {$emoji} ici", -1, PREG_SPLIT_DELIM_CAPTURE))->toBe(['Voir ', $emoji, ' ici'])
        ->and(EmojiImages::key($emoji))->toBe($key);

    $response = $this->get(route('emoji.show', $key))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');

    expect($response->headers->get('Cache-Control'))->toContain('immutable')->toContain('public')
        ->and($response->headers->getCookies())->toBe([])
        ->and(getimagesizefromstring($response->getContent())[0])->toBe(72);
})->with('émojis');

it('répond 404 pour un émoji sans image', function () {
    $this->get(route('emoji.show', '1f44d-1f44d'))->assertNotFound();
});

it('laisse au texte les chiffres et les flèches', function () {
    expect(preg_match(EmojiImages::PATTERN, '15 % de 240 → 36 # * © é'))->toBe(0);
});

describe('textes en images', function () {
    beforeEach(function () {
        $this->images = app(TextImage::class);

        if (! $this->images->available()) {
            $this->markTestSkipped('GD ou police absente.');
        }
    });

    it('dessine l’émoji en couleur dans l’image du texte', function () {
        $draw = fn (string $text) => $this->images->png($text, ...[...TextImage::CHOICE, '#000000']);

        expect(colouredPixels($draw('Pouce levé')))->toBe(0)
            ->and(colouredPixels($draw("\u{1F44D}")))->toBeGreaterThan(300)
            ->and(colouredPixels($draw("\u{1F1EB}\u{1F1F7}")))->toBeGreaterThan(300);
    });

    it('va à la ligne avec les émojis, sans dépasser la largeur', function () {
        $one = getimagesizefromstring($this->images->png("\u{1F44D}", ...[...TextImage::QUESTION, '#000000']));
        $many = getimagesizefromstring($this->images->png(str_repeat("Une question avec \u{1F44D} et \u{1F3F4} ", 5), ...[...TextImage::QUESTION, '#000000']));

        expect($many[0])->toBeLessThanOrEqual(TextImage::QUESTION[0])
            ->and($many[1])->toBeGreaterThan($one[1]);
    });

    it('n’envoie au téléphone que l’adresse des images, jamais le texte ni l’émoji', function () {
        $quiz = ExpressQuiz::factory()->create();
        $quiz->questions()->create(['position' => 1, 'question' => 'Sens du geste ?', 'choice_a' => "\u{1F44D}", 'choice_b' => "Drapeau \u{1F3F4}", 'correct' => 'a']);
        $game = app(ExpressGame::class);
        $session = $game->launch($quiz);
        [$marie] = $game->join($session, 'Marie');
        $game->next($session);

        $question = app(ExpressState::class)->player($session, $marie)['question'];

        expect($question['choices'][0]['text'])->toBeNull()
            ->and($question['choices'][0]['text_url'])->toContain('v='.TextImage::VERSION)
            ->and(json_encode($question, JSON_UNESCAPED_UNICODE))->not->toContain('Drapeau')->not->toContain("\u{1F44D}");
    });
});
