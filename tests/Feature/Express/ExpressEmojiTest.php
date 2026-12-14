<?php

use App\Actions\Express\ExpressGame;
use App\Models\ExpressQuiz;
use App\Support\ExpressState;
use App\Support\TextImage;

beforeEach(function () {
    $this->images = app(TextImage::class);

    if (! $this->images->available()) {
        $this->markTestSkipped('GD ou police absente.');
    }
});

it('repère chaque émoji d’un texte, entier, avec sa place sur l’image', function (string $emoji) {
    $drawn = $this->images->emojis("Voir {$emoji} ici", ...TextImage::CHOICE);

    expect($drawn['items'])->toHaveCount(1)
        ->and($drawn['items'][0]['emoji'])->toBe($emoji)
        ->and($drawn['items'][0]['x'])->toBeGreaterThan(0)
        ->and($drawn['items'][0]['x'] + $drawn['box'])->toBeLessThan($drawn['width']);
})->with([
    'pouce' => "\u{1F44D}",
    'pouce, couleur de peau' => "\u{1F44D}\u{1F3FD}",
    'drapeau noir' => "\u{1F3F4}",
    'drapeau anglais' => "\u{1F3F4}\u{E0067}\u{E0062}\u{E0065}\u{E006E}\u{E0067}\u{E007F}",
    'drapeau français' => "\u{1F1EB}\u{1F1F7}",
    'famille' => "\u{1F468}\u{200D}\u{1F469}\u{200D}\u{1F467}",
    'cœur' => "\u{2764}\u{FE0F}",
    'étoile' => "\u{2B50}",
    'touche 1' => "1\u{FE0F}\u{20E3}",
]);

it('laisse sans émoji un texte ordinaire, chiffres et flèches compris', function () {
    expect($this->images->emojis('15 % de 240 → 36 # * © é', ...TextImage::CHOICE))->toBeNull();
});

it('garde à l’image la taille annoncée, émojis sur plusieurs lignes compris', function () {
    $text = str_repeat("Une question avec \u{1F44D} et \u{1F3F4} ", 5);
    $drawn = $this->images->emojis($text, ...TextImage::QUESTION);
    [$width, $height] = getimagesizefromstring($this->images->png($text, ...[...TextImage::QUESTION, '#0e0926']));

    expect([$width, $height])->toBe([$drawn['width'], $drawn['height']])
        ->and($drawn['items'])->toHaveCount(10)
        ->and(collect($drawn['items'])->pluck('y')->unique()->count())->toBeGreaterThan(1)
        ->and(collect($drawn['items'])->max('x') + $drawn['box'])->toBeLessThanOrEqual(TextImage::QUESTION[0]);
});

it('envoie au téléphone les émojis d’une réponse, toujours sans son texte', function () {
    $quiz = ExpressQuiz::factory()->create();
    $quiz->questions()->create(['position' => 1, 'question' => 'Sens du geste ?', 'choice_a' => "\u{1F44D}", 'choice_b' => "Drapeau \u{1F3F4}", 'correct' => 'a']);
    $game = app(ExpressGame::class);
    $session = $game->launch($quiz);
    [$marie] = $game->join($session, 'Marie');
    $game->next($session);

    $question = app(ExpressState::class)->player($session, $marie)['question'];

    expect($question['emojis'])->toBeNull()
        ->and($question['choices'][0]['emojis']['items'][0]['emoji'])->toBe("\u{1F44D}")
        ->and($question['choices'][1]['emojis']['items'][0]['emoji'])->toBe("\u{1F3F4}")
        ->and($question['choices'][1]['text'])->toBeNull()
        ->and(json_encode($question))->not->toContain('Drapeau');
});
