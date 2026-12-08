<?php

use App\Livewire\Reports\AbcReport;
use App\Models\Box;
use App\Models\Branch;
use App\Models\Chamber;
use App\Models\Product;
use App\Models\StockExit;
use App\Models\User;
use App\Services\Inventory\RegisterEntry;
use App\Services\Inventory\RegisterExit;
use App\Services\Inventory\ReverseExit;
use App\Support\AbcClassification;
use Livewire\Livewire;

/**
 * @return array{chamber: Chamber, dest: Branch, super: User, warehouse: User}
 */
function abcWorld(): array
{
    $branch = Branch::factory()->create();
    $chamber = Chamber::factory()->for($branch)->create();
    $warehouse = User::factory()->warehouse($branch)->create();
    $warehouse->chambers()->attach($chamber);

    return ['chamber' => $chamber, 'dest' => Branch::factory()->create(), 'super' => User::factory()->superAdmin()->create(), 'warehouse' => $warehouse];
}

/**
 * Enters $boxes boxes of $kg kg at $price per kilo and sends $out of them to the branch.
 *
 * @param  array<string, mixed>  $w
 */
function abcMove(array $w, Product $product, int $boxes, string $price, int $out): ?StockExit
{
    app(RegisterEntry::class)->handle($w['super'], $w['chamber'], [
        ['product_id' => $product->id, 'boxes_count' => $boxes, 'weight_per_box_kg' => '10', 'price_per_kg_mxn' => $price],
    ]);

    if ($out === 0) {
        return null;
    }

    $ids = Box::query()->where('product_id', $product->id)->orderBy('id')->limit($out)->pluck('id')->all();

    return app(RegisterExit::class)->handle($w['warehouse'], $w['chamber'], $w['dest'], null, 'Ana', $ids);
}

it('classifies by cumulative share, keeping the product that crosses a cut in the better class', function () {
    $rows = array_map(fn (string $name, string $amount): array => [
        'product_id' => crc32($name), 'name' => $name, 'category' => 'X', 'out_amount' => $amount, 'out_kg' => '10.000',
        'out_boxes' => 1, 'stock_kg' => '5.000', 'stock_boxes' => 1,
    ], ['P1', 'P2', 'P3', 'P4'], ['700.00', '200.00', '60.00', '40.00']);

    $rows[] = ['product_id' => 99, 'name' => 'DORMIDO', 'category' => 'X', 'out_amount' => '0.00', 'out_kg' => '0.000', 'out_boxes' => 0, 'stock_kg' => '8.000', 'stock_boxes' => 1];

    $result = collect(AbcClassification::classify($rows, 'amount', 10))->keyBy('name');

    expect($result['P1']['class'])->toBe('A')
        ->and($result['P1']['cumulative'])->toBe('70.00')
        ->and($result['P2']['class'])->toBe('A')
        ->and($result['P3']['class'])->toBe('B')
        ->and($result['P4']['class'])->toBe('C')
        ->and($result['P4']['cumulative'])->toBe('100.00')
        ->and($result['DORMIDO']['class'])->toBe('D')
        ->and($result['P1']['coverage_days'])->toBe('5.0');
});

it('counts only confirmed exits to branches, not reversed ones nor transfers between chambers', function () {
    $w = abcWorld();
    $big = Product::factory()->create(['name' => 'GRANDE']);
    $small = Product::factory()->create(['name' => 'CHICO']);
    $reversedProduct = Product::factory()->create(['name' => 'REVERTIDO']);
    $other = Chamber::factory()->for($w['dest'])->create();

    abcMove($w, $big, 5, '100', 4);
    abcMove($w, $small, 5, '10', 1);
    $reversed = abcMove($w, $reversedProduct, 3, '50', 2);
    app(ReverseExit::class)->handle($w['super'], $reversed, 'Prueba de reversa');

    $transferBoxes = Box::query()->where('product_id', $big->id)->where('status', 'available')->limit(1)->pluck('id')->all();
    app(RegisterExit::class)->handle($w['warehouse'], $w['chamber'], $w['dest'], $other, 'Ana', $transferBoxes);

    $rows = collect(Livewire::actingAs($w['super'])->test(AbcReport::class)->viewData('rows'))->keyBy('name');

    expect($rows['GRANDE']['out_boxes'])->toBe(4)
        ->and($rows['GRANDE']['class'])->toBe('A')
        ->and($rows['CHICO']['out_boxes'])->toBe(1)
        ->and($rows['REVERTIDO']['class'])->toBe('D')
        ->and($rows['REVERTIDO']['out_boxes'])->toBe(0);
});

it('can classify by kilos and limits what a manager sees to their chambers', function () {
    $w = abcWorld();
    $product = Product::factory()->create(['name' => 'VISIBLE']);
    abcMove($w, $product, 2, '20', 1);

    $manager = User::factory()->manager()->create();
    $manager->managedBranches()->attach($w['chamber']->branch_id);

    $kgRows = Livewire::actingAs($w['super'])->test(AbcReport::class)->set('metric', 'kg')->viewData('rows');
    expect($kgRows[0]['name'])->toBe('VISIBLE');

    expect(collect(Livewire::actingAs($manager)->test(AbcReport::class)->viewData('rows'))->pluck('name')->all())->toContain('VISIBLE');

    $stranger = User::factory()->manager()->create();
    expect(Livewire::actingAs($stranger)->test(AbcReport::class)->viewData('rows'))->toBe([]);
});

it('is closed to administrators and warehouse users', function () {
    $w = abcWorld();

    $this->actingAs($w['super'])->get(route('reports.abc'))->assertOk();
    $this->actingAs($w['warehouse'])->get(route('reports.abc'))->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->get(route('reports.abc'))->assertForbidden();
});

it('gives the weighted average price per kilo of what left and of what is in stock', function () {
    $w = abcWorld();
    $product = Product::factory()->create(['name' => 'PONDERADO']);

    app(RegisterEntry::class)->handle($w['super'], $w['chamber'], [
        ['product_id' => $product->id, 'boxes_count' => 1, 'weight_per_box_kg' => '10', 'price_per_kg_mxn' => '40.00'],
    ]);
    app(RegisterEntry::class)->handle($w['super'], $w['chamber'], [
        ['product_id' => $product->id, 'boxes_count' => 1, 'weight_per_box_kg' => '30', 'price_per_kg_mxn' => '60.00'],
        ['product_id' => $product->id, 'boxes_count' => 1, 'weight_per_box_kg' => '10', 'price_per_kg_mxn' => '100.00'],
    ]);

    $ids = Box::query()->where('product_id', $product->id)->whereIn('initial_weight_kg', ['10.000', '30.000'])->where('price_per_kg_mxn', '<', 100)->pluck('id')->all();
    app(RegisterExit::class)->handle($w['warehouse'], $w['chamber'], $w['dest'], null, 'Ana', $ids);

    $row = collect(Livewire::actingAs($w['super'])->test(AbcReport::class)->viewData('rows'))->firstWhere('name', 'PONDERADO');

    expect($row['out_avg_price'])->toBe('55.00')
        ->and($row['stock_avg_price'])->toBe('100.00');
});
