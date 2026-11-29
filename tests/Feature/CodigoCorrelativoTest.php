<?php

use App\Models\ServiceOrder;
use App\Models\StockItem;
use App\Models\User;
use App\Support\CodigoCorrelativo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function personalDeCodigos(): User
{
    $user = User::factory()->create(['code' => 'U-CC1', 'username' => 'admin_codigos', 'rol' => 'administrador']);
    Sanctum::actingAs($user);

    return $user;
}

it('crea la orden aunque el código «último id + 1» ya exista (datos importados)', function () {
    personalDeCodigos();
    // Como tras la mudanza a Render: el id 1 ya tiene el código #OS-0041
    ServiceOrder::create(['code' => '#OS-0041', 'client' => 'Egor Kamado', 'device' => 'A56', 'service' => 'Cambio de pantalla', 'status' => 'listo', 'monto' => 100]);

    $this->postJson('/api/orders', ['client' => 'Ian Layme', 'phone' => '69582221', 'device' => 'Redmi 9A', 'service' => 'Eliminación cuenta Google', 'monto' => 50])
        ->assertCreated()
        ->assertJsonPath('code', '#OS-0042');
});

it('con la tabla vacía las órdenes siguen empezando en #OS-0041', function () {
    expect(CodigoCorrelativo::siguiente(ServiceOrder::class, 'code', '#OS-', 4, piso: 40))->toBe('#OS-0041');
});

it('los repuestos tampoco repiten un código existente', function () {
    StockItem::create(['code' => 'REP-005', 'name' => 'Pantalla', 'categoria' => 'Pantallas', 'qty' => 1, 'min' => 1, 'precio' => 10]);

    expect(CodigoCorrelativo::siguiente(StockItem::class, 'code', 'REP-', 3))->toBe('REP-006');
});
