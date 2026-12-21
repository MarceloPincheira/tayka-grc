<?php

namespace Tests\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

final readonly class RiskCycleFixture
{
    public User $actor;

    public int $company;

    public int $position;

    public int $id;

    /**
     * @var array{
     *     name: string, asset_id: int, owner_position_id: int,
     *     company_id: int, threat: string, vulnerability: string
     * }
     */
    public array $scenario;

    /**
     * @var array{
     *     name: string, company_id: int, method: string, starts_on: string, ends_on: string,
     *     review_on: string, risk_ids: list<int>, threshold: int, criteria: string
     * }
     */
    public array $cycle;

    public function __construct()
    {
        $this->actor = User::factory()->create()->assignRole('oficial');
        actingAs($this->actor);
        $this->company = DB::table('companies')->insertGetId(['name' => 'Pruebas Delta', 'country' => 'CL']);
        $this->position = DB::table('positions')->insertGetId(['name' => 'OSI']);
        $asset = DB::table('assets')->insertGetId(['name' => 'Registro de reservas', 'company_id' => $this->company]);
        $this->scenario = [
            'name' => 'Retraso en reservas', 'asset_id' => $asset, 'owner_position_id' => $this->position,
            'company_id' => $this->company, 'threat' => 'Falla del enlace', 'vulnerability' => 'Sin redundancia',
        ];
        post('/riesgos', $this->scenario)->assertValid();
        $this->id = DB::table('risks')->sole()->id;
        $this->cycle = [
            'name' => 'Revisión de reservas', 'company_id' => $this->company, 'method' => 'simple',
            'starts_on' => today()->subDay()->toDateString(), 'ends_on' => today()->toDateString(),
            'review_on' => today()->addMonth()->toDateString(), 'risk_ids' => [$this->id],
            'threshold' => 40, 'criteria' => 'Reducir interrupciones en temporada alta',
        ];
    }

    /** @param array<string, int|string|list<int>> $overrides */
    public function start(array $overrides = []): string
    {
        post('/riesgos/ciclos', $overrides + $this->cycle + ['user_id' => 9999])->assertValid()->assertRedirect();
        $cycle = DB::table('risk_cycles')->sole();
        expect($cycle->created_by)->toBe($this->actor->id);

        return '/riesgos/ciclos/'.$cycle->id;
    }

    /** @param array<string, int|string|list<int>> $extra */
    public function assess(string $kind, array $extra = []): int
    {
        $rating = ['kind' => $kind, 'scale' => 5, 'impact' => 4, 'likelihood' => 3, 'assessed_on' => today()->toDateString(), 'justification' => 'Evaluación de la operación'];
        post("/riesgos/$this->id/evaluaciones", $extra + $rating)->assertValid()->assertRedirect();

        return DB::table('risk_assessments')->max('id');
    }
}
