<?php

use App\Livewire\Reports\WeightedPriceReport;
use App\Models\Box;
use App\Models\Branch;
use App\Models\Chamber;
use App\Models\Product;
use App\Models\User;
use App\Services\Inventory\RegisterEntry;
use App\Services\Inventory\RegisterExit;
use App\Support\WeightedPrice;
use Livewire\Livewire;

it('weighs each price by its kilos', function () {
    $summary = WeightedPrice::summarize([
        ['price' => '200.00', 'kg' => '10.000', 'value' => '2000.00', 'boxes' => 1],
        ['price' => '100.00', 'kg' => '90.000', 'value' => '9000.00', 'boxes' => 9],
    ]);

    expect($summary['average'])->toBe('110.00')
        ->and($summary['simple'])->toBe('150.00')
        ->and($summary['difference'])->toBe('-40.00')
        ->and($summary['lots'][0]['weight'])->toBe('90.00')
        ->and($summary['lots'][0]['contribution'])->toBe('90.00')
        ->and(WeightedPrice::withPurchase($summary['value'], $summary['kg'], '100', '130'))->toBe('120.00')
        ->and(WeightedPrice::summarize([]))->toBeNull();
});

it('reports stock or exits, simulates a purchase and is closed to warehouse users', function () {
    $branch = Branch::factory()->create();
    $chamber = Chamber::factory()->for($branch)->create();
    $warehouse = User::factory()->warehouse($branch)->create();
    $warehouse->chambers()->attach($chamber);
    $super = User::factory()->superAdmin()->create();
    $product = Product::factory()->create(['name' => 'PONDERADO']);

    app(RegisterEntry::class)->handle($super, $chamber, [
        ['product_id' => $product->id, 'boxes_count' => 1, 'weight_per_box_kg' => '10', 'price_per_kg_mxn' => '40.00'],
        ['product_id' => $product->id, 'boxes_count' => 1, 'weight_per_box_kg' => '30', 'price_per_kg_mxn' => '60.00'],
        ['product_id' => $product->id, 'boxes_count' => 1, 'weight_per_box_kg' => '10', 'price_per_kg_mxn' => '100.00'],
    ]);
    $ids = Box::query()->where('product_id', $product->id)->where('price_per_kg_mxn', '<', 100)->pluck('id')->all();
    app(RegisterExit::class)->handle($warehouse, $chamber, Branch::factory()->create(), null, 'Ana', $ids);

    $component = Livewire::actingAs($super)->test(WeightedPriceReport::class);
    expect($component->viewData('rows')[0]['average'])->toBe('100.00');

    $component->set('simKg', '40')->set('simPrice', '65');
    expect($component->viewData('simulation'))->toBe(['average' => '72.00', 'change' => '-28.00']);

    $component->set('source', 'exits');
    expect($component->viewData('rows')[0]['average'])->toBe('55.00');

    expect($component->viewData('simulation'))->toBeNull();

    $this->actingAs($super)->get(route('reports.weighted-price'))->assertOk();
    $this->actingAs($warehouse)->get(route('reports.weighted-price'))->assertForbidden();
});

it('paginates the products and goes back to the first page when the order changes', function () {
    $chamber = Chamber::factory()->create();
    $super = User::factory()->superAdmin()->create();

    app(RegisterEntry::class)->handle($super, $chamber, Product::factory()->count(12)->create()->map(fn (Product $product): array => [
        'product_id' => $product->id, 'boxes_count' => 1, 'weight_per_box_kg' => '10', 'price_per_kg_mxn' => '50.00',
    ])->all());

    $component = Livewire::actingAs($super)->test(WeightedPriceReport::class);
    expect($component->viewData('pageRows')->count())->toBe(10)
        ->and($component->viewData('pageRows')->total())->toBe(12);

    $component->call('gotoPage', 2);
    expect($component->viewData('pageRows')->count())->toBe(2);

    $component->set('simKg', '5');
    expect($component->viewData('pageRows')->currentPage())->toBe(2);

    $component->call('sort', 'name');
    expect($component->viewData('pageRows')->currentPage())->toBe(1);
});
