<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Page;

it('recorta el centro, publica solo la URL privada y reemplaza la foto sin conservar metadatos', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/perfil/foto')->assertNotFound();
    $this->get('/perfil')->assertInertia(fn (Page $page) => $page->where('auth.photo', null));

    $image = imagecreatetruecolor(960, 400);
    imagefilledrectangle($image, 280, 0, 679, 399, 0xFFFFFF);
    ob_start();
    imagepng($image);
    $file = UploadedFile::fake()->createWithContent('original.png', (string) ob_get_clean());
    $this->post('/perfil/foto', ['photo' => $file])->assertRedirect('/perfil')->assertValid();
    $first = DB::table('profile_photos')->sole();
    expect($first->user_id)->toBe($user->id)->and(Str::isUuid($first->version))->toBeTrue();
    $url = '/perfil/foto?v='.$first->version;
    $this->get('/perfil')->assertDontSee($first->jpeg, false)
        ->assertInertia(fn (Page $page) => $page->where('auth.photo', $url));
    $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg')
        ->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeaderMissing('Content-Disposition');
    $bytes = (string) $response->getContent();
    expect($response->headers->hasCacheControlDirective('no-store'))->toBeTrue()
        ->and($response->headers->hasCacheControlDirective('private'))->toBeTrue()
        ->and(getimagesizefromstring($bytes))->toMatchArray([320, 320, IMAGETYPE_JPEG])
        ->and(imagecolorat(imagecreatefromstring($bytes), 8, 160))->toBe(0xFFFFFF);

    $source = UploadedFile::fake()->image('origen.jpg', 96, 72)->get();
    $note = 'Comentario privado';
    $jpeg = substr_replace($source, "\xff\xfe".pack('n', strlen($note) + 2).$note, 2, 0);
    $this->post('/perfil/foto', ['photo' => UploadedFile::fake()->createWithContent('nueva.jpg', $jpeg)])
        ->assertRedirect('/perfil')->assertValid();
    $second = DB::table('profile_photos')->sole();
    expect($second->version)->not->toBe($first->version);
    $this->get($url)->assertNotFound();
    $replacement = $this->get('/perfil/foto?v='.$second->version)->assertOk()->assertDontSee($note, false);
    expect(getimagesizefromstring((string) $replacement->getContent()))->toMatchArray([72, 72, IMAGETYPE_JPEG]);

    $this->delete('/perfil/foto')->assertRedirect('/perfil');
    $this->get('/perfil/foto')->assertNotFound();
    $this->get('/perfil')->assertInertia(fn (Page $page) => $page->where('auth.photo', null));
    $this->assertDatabaseCount('profile_photos', 0);
    $events = DB::table('audit_events')->where('event', 'like', 'profile.photo%')->orderBy('id')->get();
    expect($events->pluck('event')->all())->toBe(['profile.photo_saved', 'profile.photo_saved', 'profile.photo_deleted']);
    foreach ($events as $event) {
        expect($event->user_id)->toBe($user->id)->and($event->object_id)->toBe((string) $user->id)
            ->and(json_decode($event->changes, true))->toBe([]);
    }
});

it('impide leer o modificar la foto de otra cuenta incluso al oficial', function () {
    $owner = User::factory()->create();
    $officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($owner)->post('/perfil/foto', ['photo' => UploadedFile::fake()->image('propia.png')])->assertValid();
    $version = DB::table('profile_photos')->sole()->version;
    $this->actingAs($officer)->get("/perfil/foto?v=$version&user_id=$owner->id")->assertNotFound();
    $this->post('/perfil/foto', ['user_id' => $owner->id, 'photo' => UploadedFile::fake()->image('otra.jpg')])->assertInvalid('user_id');
    $this->delete('/perfil/foto', ['user_id' => $owner->id])->assertInvalid('user_id');
    $this->post('/perfil/foto', ['photo' => UploadedFile::fake()->image('otra.jpg')])->assertValid();
    $this->get("/perfil/foto?v=$version")->assertNotFound();
    $this->delete('/perfil/foto')->assertRedirect('/perfil');
    $this->assertDatabaseCount('profile_photos', 1);
    $this->actingAs($owner)->get("/perfil/foto?v=$version")->assertOk();
});

it('conserva la foto anterior al rechazar un archivo vacío, dañado, de otro formato o demasiado grande', function () {
    $this->actingAs(User::factory()->create())->post('/perfil/foto', ['photo' => UploadedFile::fake()->image('foto.png')])->assertValid();
    $previous = DB::table('profile_photos')->sole();
    $files = [
        UploadedFile::fake()->create('vacia.jpg'),
        UploadedFile::fake()->createWithContent('ilegible.png', 'contenido de prueba'),
        UploadedFile::fake()->createWithContent('otra.jpg', UploadedFile::fake()->image('otra.gif')->get()),
        UploadedFile::fake()->createWithContent('vector.svg', '<svg/>'),
        UploadedFile::fake()->image('grande.png')->size(2049),
        UploadedFile::fake()->image('ancha.jpg', 4097, 8),
        UploadedFile::fake()->image('alta.png', 8, 4097),
    ];
    foreach ($files as $file) {
        $this->post('/perfil/foto', ['photo' => $file])->assertInvalid('photo');
    }
    expect(DB::table('profile_photos')->sole())->toEqual($previous)
        ->and(DB::table('audit_events')->where('event', 'profile.photo_saved')->count())->toBe(1);
});

it('exige una sesión vigente con segundo factor para operar sobre la foto', function (string $method) {
    $path = '/perfil/foto';
    $data = $method === 'POST' ? ['photo' => UploadedFile::fake()->image('foto.png')] : [];
    $this->call($method, $path, $data)->assertRedirect('/login');
    $this->actingAs(User::factory()->withoutMfa()->create())->withSession(['identity.deadline' => now()->addMinute()->timestamp])
        ->call($method, $path, $data)->assertRedirect('/mfa');
    $this->actingAs(User::factory()->create(['active' => false]))->call($method, $path, $data)->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->withSession(['identity.version' => 1])->call($method, $path, $data)->assertRedirect('/login');
    $this->assertDatabaseCount('profile_photos', 0);
})->with(['GET', 'POST', 'DELETE']);
