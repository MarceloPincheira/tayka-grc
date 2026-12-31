<?php

use App\Identity\Models\GroupLogo;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

it('configura un único logo privado antes de nombrar el grupo y conserva su transparencia y proporciones', function () {
    $officer = User::factory()->create()->assignRole('oficial');
    $this->actingAs($officer);
    $url = '/organizacion/grupo/logo';
    $page = '/organizacion?tab=empresas';
    $initial = ['url' => null, 'alignment' => 'left', 'width' => 160, 'revision' => 0];
    expect($this->get($page)->inertiaProps('groupLogo'))->toBe($initial);
    $this->get($url)->assertNotFound();

    $image = imagecreatetruecolor(2048, 512);
    imagealphablending($image, false);
    imagesavealpha($image, true);
    imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
    imagefilledrectangle($image, 300, 20, 1800, 400, 0x0088AA);
    ob_start();
    imagepng($image);
    $file = UploadedFile::fake()->createWithContent('sello-interno.png', ob_get_clean().'metadatos-privados');

    $this->from($page)->post($url, ['logo' => $file, 'alignment' => 'center', 'width' => '240', 'revision' => '0'])
        ->assertValid()->assertRedirect($page)->assertSessionHas('success', 'Logo de la organización guardado.');
    $props = $this->get($page)->inertiaProps('groupLogo');
    expect($props)->toBe(['url' => $url.'?v=1', 'alignment' => 'center', 'width' => 240, 'revision' => 1]);
    $response = $this->get($props['url'])->assertOk()->assertHeader('Content-Type', 'image/png')
        ->assertHeader('X-Content-Type-Options', 'nosniff')->assertDontSee('metadatos-privados', false);
    $png = (string) $response->getContent();
    expect($response->headers->hasCacheControlDirective('no-store'))->toBeTrue()
        ->and($response->headers->hasCacheControlDirective('private'))->toBeTrue()
        ->and(getimagesizefromstring($png))->toMatchArray([1024, 256, IMAGETYPE_PNG])
        ->and(imagecolorat(imagecreatefromstring($png), 0, 0) >> 24)->toBe(127)
        ->and(GroupLogo::current()->displayWidth())->toBe(240)
        ->and(GroupLogo::current()->displayHeight())->toBe(60);
    $this->get($page)->assertDontSee(base64_encode($png), false);
    $stored = DB::table('group_logos')->sole()->image;
    expect($stored)->not->toContain(base64_encode($png));

    $this->post($url, ['alignment' => 'right', 'width' => 40, 'revision' => 1])->assertValid()->assertRedirect();
    $this->get($props['url'])->assertNotFound();
    expect($this->get($page)->inertiaProps('groupLogo'))->toBe(['url' => $url.'?v=2', 'alignment' => 'right', 'width' => 40, 'revision' => 2])
        ->and(GroupLogo::current()->png())->toBe($png);
    $this->post($url, ['logo' => UploadedFile::fake()->image('vertical.jpg', 400, 800), 'alignment' => 'left', 'width' => 320, 'revision' => 2])
        ->assertValid()->assertRedirect();
    $tall = GroupLogo::current();
    expect($tall->displayWidth())->toBe(160)
        ->and($tall->displayHeight())->toBe(320)
        ->and(getimagesizefromstring($tall->png()))->toMatchArray([400, 800, IMAGETYPE_PNG]);
    $this->delete($url, ['revision' => 3])->assertValid()->assertRedirect()
        ->assertSessionHas('success', 'Logo de la organización retirado.');
    $this->get($url)->assertNotFound();
    expect(GroupLogo::current())->toBeNull()
        ->and(DB::table('group_logos')->sole()->image)->toBeNull()
        ->and($this->get($page)->inertiaProps('groupLogo'))->toBe([...$initial, 'revision' => 4]);
    $this->post($url, ['logo' => $file, 'alignment' => 'center', 'width' => 240, 'revision' => 0])->assertInvalid('revision');
    $events = DB::table('audit_events')->where('object_type', 'group_logo')->orderBy('id')->get();
    expect($events->pluck('event')->all())->toBe(['group.logo.created', 'group.logo.updated', 'group.logo.replaced', 'group.logo.removed'])
        ->and($events->pluck('user_id')->unique()->all())->toBe([$officer->id]);
    foreach ($events as $event) {
        $this->assertStringNotContainsString('sello-interno', $event->changes);
        $this->assertStringNotContainsString('vertical.jpg', $event->changes);
        $this->assertStringNotContainsString(base64_encode($png), $event->changes);
    }
});

it('aplica al JPEG la orientación de la vista previa antes de descartar los metadatos', function () {
    $image = imagecreatetruecolor(300, 150);
    imagefilledrectangle($image, 0, 0, 149, 149, 0xFFFFFF);
    ob_start();
    imagejpeg($image);
    $jpeg = (string) ob_get_clean();
    // EXIF sintético con una única etiqueta de orientación 6 (90 grados a la derecha).
    $exif = "Exif\0\0II*\0".pack('VvvvVVV', 8, 1, 0x0112, 3, 1, 6, 0);
    $jpeg = substr_replace($jpeg, "\xff\xe1".pack('n', strlen($exif) + 2).$exif, 2, 0);
    $file = UploadedFile::fake()->createWithContent('orientado.jpeg', $jpeg);
    $this->actingAs(User::factory()->create()->assignRole('oficial'))->post('/organizacion/grupo/logo', [
        'logo' => $file, 'alignment' => 'left', 'width' => 120, 'revision' => 0,
    ])->assertValid()->assertRedirect();
    $logo = GroupLogo::current();
    $png = $logo->png();
    $oriented = imagecreatefromstring($png);
    expect(getimagesizefromstring($png))->toMatchArray([150, 300, IMAGETYPE_PNG])
        ->and($png)->not->toContain('Exif')
        ->and(imagecolorat($oriented, 75, 10))->toBe(0xFFFFFF)
        ->and(imagecolorat($oriented, 75, 290))->toBe(0)
        ->and($logo->displayWidth())->toBe(120)
        ->and($logo->displayHeight())->toBe(240);
});

it('rechaza archivos dañados, datos ajenos y cambios obsoletos sin sobrescribir el logo', function () {
    $this->actingAs(User::factory()->create()->assignRole('oficial'));
    $url = '/organizacion/grupo/logo';
    $settings = ['alignment' => 'left', 'width' => 160, 'revision' => 0];
    $this->post($url, $settings)->assertInvalid('logo');
    $this->post($url, $settings + ['logo' => UploadedFile::fake()->image('base.png')])->assertValid()->assertRedirect();
    $settings['revision'] = 1;
    $before = GroupLogo::current()->png();
    foreach ([
        UploadedFile::fake()->createWithContent('falso.png', 'texto'),
        UploadedFile::fake()->createWithContent('activo.svg', '<svg/>'),
        UploadedFile::fake()->createWithContent('truncado.png', substr($before, 0, 35)),
        UploadedFile::fake()->image('excesivo.png', 4097, 1),
        UploadedFile::fake()->image('pesado.jpg')->size(2049),
    ] as $file) {
        $this->post($url, $settings + ['logo' => $file])->assertInvalid('logo');
    }
    foreach ([['alignment', 'start'], ['width', 39], ['width', 321], ['width', 41.5], ['user_id', 1], ['actor_id', 1], ['company_id', 1], ['revision', 0]] as [$key, $value]) {
        $this->postJson($url, [$key => $value] + $settings)->assertUnprocessable()->assertJsonValidationErrors($key);
    }
    $this->deleteJson($url, ['revision' => 0])->assertUnprocessable()->assertJsonValidationErrors('revision');
    expect(GroupLogo::current()->png())->toBe($before)
        ->and(GroupLogo::current()->revision)->toBe(1)
        ->and(DB::table('audit_events')->where('object_type', 'group_logo')->count())->toBe(1);
});

it('reserva la imagen de configuración y los cambios al oficial habilitado', function () {
    $url = '/organizacion/grupo/logo';
    $this->get($url)->assertRedirect('/login');
    $this->actingAs(User::factory()->create()->assignRole('oficial'))
        ->post($url, ['logo' => UploadedFile::fake()->image('base.jpg'), 'alignment' => 'center', 'width' => 160, 'revision' => 0])
        ->assertValid()->assertRedirect();
    foreach (['tecnico', 'arranque', 'comite'] as $role) {
        $this->actingAs(User::factory()->create()->assignRole($role));
        if ($role !== 'comite') {
            expect($this->get('/organizacion')->assertOk()->inertiaProps('groupLogo'))->toBeNull();
        }
        $this->get($url.'?v=1')->assertForbidden();
        $this->postJson($url, ['alignment' => 'right', 'width' => 120, 'revision' => 1])->assertForbidden();
        $this->deleteJson($url, ['revision' => 1])->assertForbidden();
    }
    $this->actingAs(User::factory()->create(['active' => false])->assignRole('oficial'))->delete($url, ['revision' => 1])->assertRedirect('/login');
    expect(GroupLogo::current()->revision)->toBe(1);
});
