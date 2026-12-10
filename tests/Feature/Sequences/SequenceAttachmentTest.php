<?php

use App\Models\LearningPath;
use App\Models\Promotion;
use App\Models\Sequence;
use App\Models\SequenceAttachment;
use App\Models\User;
use App\Support\MarkdownRenderer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->trainer = User::factory()->trainer()->create();
    $this->sequence = Sequence::factory()->create();
});

function attachToSequence(Sequence $sequence, string $name = 'facture.pdf'): SequenceAttachment
{
    $id = test()->actingAs(test()->trainer)
        ->postJson(route('sequences.attachments.store', $sequence), ['file' => UploadedFile::fake()->create($name, 120)])
        ->assertCreated()
        ->json('id');

    return SequenceAttachment::query()->findOrFail($id);
}

it('ajoute une pièce jointe et renvoie le lien Markdown à insérer', function () {
    $attachment = attachToSequence($this->sequence, 'Feuille de soins.pdf');

    expect($attachment->sequence_id)->toBe($this->sequence->id)
        ->and($attachment->mime_type)->toBe('application/pdf')
        ->and($attachment->markdown())->toBe("[Feuille de soins.pdf](fichier:{$attachment->id})");
    Storage::disk('local')->assertExists($attachment->path);
});

it('refuse les fichiers qui pourraient s’exécuter, et ceux de plus de 5 Mo', function (UploadedFile $file) {
    $this->actingAs($this->trainer)
        ->postJson(route('sequences.attachments.store', $this->sequence), ['file' => $file])
        ->assertJsonValidationErrors('file');

    expect(SequenceAttachment::count())->toBe(0);
})->with([
    'script' => fn () => UploadedFile::fake()->create('outil.js', 10),
    'page web' => fn () => UploadedFile::fake()->create('page.html', 10),
    'svg' => fn () => UploadedFile::fake()->create('logo.svg', 10),
    'trop lourd' => fn () => UploadedFile::fake()->create('gros.pdf', 5121),
]);

it('transforme les liens fichier: en téléchargement, pour les fichiers de la séquence seulement', function () {
    $attachment = attachToSequence($this->sequence);
    $foreign = attachToSequence(Sequence::factory()->create(), 'autre.pdf');

    $html = app(MarkdownRenderer::class)->toHtml(
        "[La facture](fichier:{$attachment->id}) et [l’autre](fichier:{$foreign->id})",
        $this->sequence,
    );

    expect($html)->toContain('href="'.route('sequences.attachments.show', [$this->sequence, $attachment]).'"')
        ->toContain('target="_blank"')
        ->toContain('l’autre')
        ->not->toContain("fichier:{$foreign->id}");
});

it('sert les pièces jointes au formateur et aux apprenants de la séquence ouverte', function () {
    $pdf = attachToSequence($this->sequence);
    $docx = attachToSequence($this->sequence, 'courrier.docx');
    $learner = User::factory()->create();

    $this->get(route('sequences.attachments.show', [$this->sequence, $pdf]))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'inline; filename=facture.pdf');

    $this->actingAs($learner)->get(route('sequences.attachments.show', [$this->sequence, $pdf]))->assertNotFound();

    $promotion = Promotion::factory()->create();
    $promotion->learners()->attach($learner);
    $path = LearningPath::factory()->create();
    $path->sequences()->attach($this->sequence);
    $promotion->learningPaths()->attach($path);
    $promotion->sequenceReleases()->create(['sequence_id' => $this->sequence->id, 'released_at' => now()]);

    $this->get(route('sequences.attachments.show', [$this->sequence, $docx]))
        ->assertOk()
        ->assertHeader('Content-Disposition', 'attachment; filename=courrier.docx');
    $this->get(route('sequences.attachments.show', [Sequence::factory()->create(), $docx]))->assertNotFound();
});

it('copie les pièces jointes avec la séquence, et les efface avec elle', function () {
    $attachment = attachToSequence($this->sequence);
    $this->sequence->update(['content' => "Voir [la facture](fichier:{$attachment->id})."]);

    $this->post(route('sequences.duplicate', $this->sequence))->assertRedirect();
    $copy = Sequence::query()->latest('id')->firstOrFail();
    $copied = $copy->attachments()->sole();

    expect($copy->content)->toBe("Voir [la facture](fichier:{$copied->id}).");
    Storage::disk('local')->assertExists($copied->path);

    $this->delete(route('sequences.destroy', $this->sequence));
    Storage::disk('local')->assertMissing($attachment->path);
    Storage::disk('local')->assertExists($copied->path);
});

it('accepte les scripts et carnets Python, à télécharger', function () {
    $script = attachToSequence($this->sequence, 'exercice.py');
    $notebook = attachToSequence($this->sequence, 'cours.ipynb');

    expect($script->mime_type)->toBe('text/x-python')
        ->and($notebook->mime_type)->toBe('application/x-ipynb+json');

    $this->get(route('sequences.attachments.show', [$this->sequence, $script]))
        ->assertOk()
        ->assertHeader('Content-Disposition', 'attachment; filename=exercice.py');
});

it('suit la configuration : une extension refusée l’emporte, une extension ajoutée est acceptée', function () {
    config([
        'attachments.accepted' => [...config('attachments.accepted'), 'r' => 'application/octet-stream'],
        'attachments.refused' => [...config('attachments.refused'), 'zip'],
    ]);

    attachToSequence($this->sequence, 'analyse.r');

    $this->postJson(route('sequences.attachments.store', $this->sequence), ['file' => UploadedFile::fake()->create('archive.zip', 10)])
        ->assertJsonValidationErrors('file');
});

/**
 * config/attachments.php as read with these .env values (put back after).
 *
 * @param  array<string, string>  $values
 * @return array{accepted: array<string, string>, refused: list<string>, inline: list<string>}
 */
function attachmentsConfigWith(array $values): array
{
    $keys = ['ATTACHMENTS_ACCEPTED', 'ATTACHMENTS_REFUSED'];
    $saved = [];

    // env() reads $_SERVER and $_ENV before putenv(): a .env copied from
    // .env.example (as in the CI) holds these keys, empty.
    foreach ($keys as $key) {
        $saved[$key] = [$_SERVER[$key] ?? null, $_ENV[$key] ?? null, getenv($key)];
        $value = $values[$key] ?? '';
        $_SERVER[$key] = $_ENV[$key] = $value;
        putenv("{$key}={$value}");
    }

    try {
        return require config_path('attachments.php');
    } finally {
        foreach ($saved as $key => [$server, $env, $process]) {
            if ($server === null) {
                unset($_SERVER[$key]);
            } else {
                $_SERVER[$key] = $server;
            }

            if ($env === null) {
                unset($_ENV[$key]);
            } else {
                $_ENV[$key] = $env;
            }

            putenv($process === false ? $key : "{$key}={$process}");
        }
    }
}

it('lit dans le .env les extensions ajoutées et refusées', function () {
    $config = attachmentsConfigWith(['ATTACHMENTS_ACCEPTED' => 'r, .SQL', 'ATTACHMENTS_REFUSED' => 'zip']);

    expect($config['accepted'])->toHaveKeys(['r', 'sql', 'py'])
        ->and($config['refused'])->toContain('zip', 'php', 'html');
});

it('laisse le .env accepter une extension refusée par défaut, sauf si le .env la refuse aussi', function () {
    $config = attachmentsConfigWith(['ATTACHMENTS_ACCEPTED' => 'html,htm']);

    expect($config['accepted'])->toHaveKey('html', 'application/octet-stream')
        ->and($config['refused'])->not->toContain('html')->not->toContain('htm')->toContain('php', 'svg');

    $both = attachmentsConfigWith(['ATTACHMENTS_ACCEPTED' => 'html', 'ATTACHMENTS_REFUSED' => 'html']);

    expect($both['refused'])->toContain('html');
});

it('ouvre une page web acceptée dans le navigateur, isolée du site et de la session', function () {
    config([
        'attachments.accepted' => [...config('attachments.accepted'), 'html' => 'application/octet-stream'],
        'attachments.refused' => array_values(array_diff(config('attachments.refused'), ['html'])),
    ]);

    $page = attachToSequence($this->sequence, 'exercice.html');

    $response = $this->get(route('sequences.attachments.show', [$this->sequence, $page]))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/html; charset=utf-8')
        ->assertHeader('Content-Disposition', 'inline; filename=exercice.html');

    // Scripts run, but in an origin of their own: no allow-same-origin.
    expect($response->headers->get('Content-Security-Policy'))
        ->toStartWith('sandbox ')
        ->toContain('allow-scripts')
        ->not->toContain('allow-same-origin')
        ->not->toContain('allow-top-navigation');
});

it('fait toujours télécharger un SVG accepté, jamais l’ouvrir', function () {
    config([
        'attachments.accepted' => [...config('attachments.accepted'), 'svg' => 'application/octet-stream'],
        'attachments.refused' => array_values(array_diff(config('attachments.refused'), ['svg'])),
        // Even listed here by mistake.
        'attachments.inline' => [...config('attachments.inline'), 'svg'],
    ]);

    $drawing = attachToSequence($this->sequence, 'schema.svg');

    $this->get(route('sequences.attachments.show', [$this->sequence, $drawing]))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/octet-stream')
        ->assertHeader('Content-Disposition', 'attachment; filename=schema.svg');
});

it('donne la liste des extensions acceptées aux pages du formateur seulement', function () {
    $this->actingAs($this->trainer)->get(route('sequences.index'))
        ->assertInertia(fn ($page) => $page->where('attachmentExtensions', fn ($list) => collect($list)->contains('py') && ! collect($list)->contains('html')));

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('attachmentExtensions', null));
});
