<?php

use App\Models\ArchivoPublico;
use App\Models\StockItem;
use App\Models\User;
use App\Support\FotosPublicas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(fn () => Storage::fake('public'));

function adminDeFotos(): User
{
    $user = User::factory()->create(['code' => 'U-F1', 'username' => 'admin_fotos', 'rol' => 'administrador']);
    Sanctum::actingAs($user);

    return $user;
}

it('guarda la foto del repuesto en la base, achicada, y la sirve por /fotos', function () {
    adminDeFotos();

    $respuesta = $this->post('/api/stock', [
        'name' => 'Pantalla A56', 'categoria' => 'Pantallas', 'qty' => 2, 'precio' => 300,
        'foto' => UploadedFile::fake()->image('pantalla.jpg', 3000, 2000),
    ], ['Accept' => 'application/json'])->assertCreated();

    $ruta = StockItem::firstOrFail()->foto_path;
    $archivo = ArchivoPublico::where('ruta', $ruta)->firstOrFail();
    [$ancho, $alto] = getimagesizefromstring(base64_decode($archivo->contenido));

    expect($ancho)->toBe(1280)->and($alto)->toBe(853)
        ->and($respuesta->json('foto_url'))->toEndWith('/fotos/'.$ruta);

    $this->get('/fotos/'.$ruta)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
});

it('la foto se sigue viendo aunque Render haya borrado el disco', function () {
    $ruta = FotosPublicas::guardar(UploadedFile::fake()->image('a.png', 400, 300), 'historial');

    Storage::disk('public')->delete($ruta); // como tras un reinicio en Render

    $this->get('/fotos/'.$ruta)->assertOk();
});

it('las fotos viejas que solo están en el disco también se ven', function () {
    Storage::disk('public')->put('stock/vieja.png', UploadedFile::fake()->image('v.png', 10, 10)->getContent());

    $this->get('/fotos/stock/vieja.png')->assertOk()->assertHeader('Content-Type', 'image/png');
});

it('al borrar el repuesto se borra su foto de la base', function () {
    adminDeFotos();
    $ruta = FotosPublicas::guardar(UploadedFile::fake()->image('b.jpg', 200, 200), 'stock');
    $item = StockItem::create(['code' => 'REP-001', 'name' => 'Batería', 'categoria' => 'Baterías', 'qty' => 1, 'min' => 1, 'precio' => 50, 'foto_path' => $ruta]);

    $this->deleteJson("/api/stock/{$item->id}")->assertOk();

    expect(ArchivoPublico::where('ruta', $ruta)->exists())->toBeFalse();
});

it('no sirve rutas raras ni archivos que no son imágenes', function () {
    Storage::disk('public')->put('notas.txt', 'hola');

    $this->get('/fotos/../.env')->assertNotFound();
    $this->get('/fotos/notas.txt')->assertNotFound();
    $this->get('/fotos/stock/no-existe.jpg')->assertNotFound();
});

it('las URL externas de stock se respetan tal cual', function () {
    expect(FotosPublicas::url('https://ejemplo.com/a.jpg'))->toBe('https://ejemplo.com/a.jpg')
        ->and(FotosPublicas::url(null))->toBeNull();
});

it('fotos:importar sube a la base las fotos del disco sin cambiarles la ruta', function () {
    Storage::disk('public')->put('perfiles/arez.jpg', UploadedFile::fake()->image('p.jpg', 2000, 2000)->getContent());
    Storage::disk('public')->put('leeme.txt', 'no es foto');

    $this->artisan('fotos:importar')->assertSuccessful();
    $this->artisan('fotos:importar')->expectsOutputToContain('0 fotos importadas')->assertSuccessful();

    expect(ArchivoPublico::pluck('ruta')->all())->toBe(['perfiles/arez.jpg']);
});
