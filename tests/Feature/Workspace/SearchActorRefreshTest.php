<?php

use App\Models\User;
use App\Workspace\Data\SearchData;
use App\Workspace\Queries\EvidenceSearchQuery;
use App\Workspace\Queries\SearchQuery;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Support\RiskEvidence;

beforeEach(function () {
    Storage::fake('private');
    config(['semantic.enabled' => true]);
    $this->officer = User::factory()->create()->assignRole('oficial');
    $this->company = DB::table('companies')->insertGetId(['name' => 'Unidad zafiro', 'country' => 'CL']);
    $this->actingAs($this->officer)->post('/evidencias/documentos', [
        'company_id' => $this->company, 'kind' => 'procedure', 'title' => 'Instructivo de cuarzo',
        'valid_from' => today()->toDateString(), 'markdown' => 'Procedimiento del laboratorio de cuarzo.',
    ])->assertRedirect()->assertValid();
    DB::table('positions')->insert(['name' => 'OSI']);
    [$control, $this->id] = RiskEvidence::create($this->company, $this->officer);
    DB::table('control_editions')->where('control_id', $control)->update(['framework' => 'annex']);
    $pages = [['page' => 1, 'method' => 'ocr', 'text' => 'Comprobación de reservas de granito']];
    DB::table('evidence_texts')->insert([
        'version_id' => $this->id, 'source_sha256' => hash('sha256', 'x'), 'actor_id' => $this->officer->id,
        'attempt' => 1, 'revision' => 1, 'status' => 'ready', 'pages' => Crypt::encryptString(json_encode($pages, JSON_THROW_ON_ERROR)),
    ]);
    Http::preventStrayRequests();
});

it('retira documentos, evidencias y filtros si se pierde el acceso durante la inferencia', function (string $trigger) {
    $actor = $this->officer;
    Http::fake(['http://semantic:8081/score' => function (Request $request) use ($actor, $trigger) {
        if (str_contains(implode(' ', $request['texts']), $trigger)) {
            // La baja ocurre por otra sesión. La instancia del buscador ya cargó los roles.
            if ($trigger === 'granito') {
                User::findOrFail($actor->id)->removeRole('oficial');
            } else {
                User::whereKey($actor->id)->update(['active' => false]);
            }
        }

        return Http::response(['scores' => array_fill(0, count($request['texts']), 0.9)]);
    }]);
    $result = app(SearchQuery::class)->results($actor, new SearchData('Cómo restablecer operaciones'));
    Http::assertSent(fn (Request $request) => str_contains(implode(' ', $request['texts']), $trigger));
    expect($result['results'])->toBeEmpty()
        ->and($result['companies'])->toBeEmpty()
        ->and($result['types'])->toBeEmpty()
        ->and($result['pagination']['total'])->toBe(0);
    if ($trigger === 'granito') {
        Http::assertNotSent(fn (Request $request) => str_contains(implode(' ', $request['texts']), 'cuarzo'));
    }
})->with(['granito', 'cuarzo']);

it('vuelve a consultar el rol para las referencias del historial y las comparaciones', function () {
    $document = DB::table('document_versions')->where('id', '!=', $this->id)->sole()->id;
    $refs = ["documents:$document:$this->company", "evidence_files:$this->id:$this->company"];
    $history = app(SearchQuery::class);
    $evidence = app(EvidenceSearchQuery::class);
    expect($history->references($this->officer, $refs))->toHaveCount(2)
        ->and($evidence->references($this->officer, [$this->id]))->toHaveCount(1);
    $stale = clone $this->officer;
    User::findOrFail($this->officer->id)->removeRole('oficial');
    expect($history->references($this->officer, $refs))->toBeEmpty()
        ->and($evidence->references($stale, [$this->id]))->toBeEmpty();
});
