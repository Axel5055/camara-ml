<?php

use App\Exceptions\InventoryException;
use App\Livewire\Admin\ChamberPlan;
use App\Livewire\Inventory\CreateEntry;
use App\Livewire\Inventory\CreateExit;
use App\Livewire\Inventory\Stock;
use App\Models\Box;
use App\Models\Branch;
use App\Models\Chamber;
use App\Models\ChamberSection;
use App\Models\EntryRequest;
use App\Models\Product;
use App\Models\User;
use App\Services\Inventory\RegisterEntry;
use Livewire\Livewire;

/**
 * @return array{chamber: Chamber, warehouse: User, super: User, product: Product}
 */
function sectionWorld(): array
{
    $branch = Branch::factory()->create();
    $chamber = Chamber::factory()->for($branch)->create();
    $warehouse = User::factory()->warehouse($branch)->create();
    $warehouse->chambers()->attach($chamber);

    return ['chamber' => $chamber, 'warehouse' => $warehouse, 'super' => User::factory()->superAdmin()->create(), 'product' => Product::factory()->create()];
}

/**
 * Registers an entry of one box in the given section and returns that box.
 *
 * @param  array{chamber: Chamber, super: User, product: Product}  $w
 */
function placeBoxes(array $w, ChamberSection $section): Box
{
    app(RegisterEntry::class)->handle($w['super'], $w['chamber'], [
        ['product_id' => $w['product']->id, 'boxes_count' => 1, 'weight_per_box_kg' => '10', 'price_per_kg_mxn' => '5', 'chamber_section_id' => $section->id],
    ]);

    return Box::query()->where('chamber_section_id', $section->id)->firstOrFail();
}

it('lets only the super admin open the plan editor', function () {
    $w = sectionWorld();

    $this->actingAs($w['warehouse'])->get(route('admin.chambers.plan', $w['chamber']))->assertForbidden();
    $this->actingAs($w['super'])->get(route('admin.chambers.plan', $w['chamber']))->assertOk();
});

it('creates sections on the plan and rejects overlaps and sections outside the grid', function () {
    $w = sectionWorld();

    $editor = Livewire::actingAs($w['super'])->test(ChamberPlan::class, ['chamber' => $w['chamber']])
        ->set('name', 'a1')->set('gridColumn', 1)->set('gridRow', 1)->set('columnSpan', 2)->set('rowSpan', 3)
        ->call('save')->assertHasNoErrors();

    expect(ChamberSection::query()->sole())->name->toBe('A1');

    $editor->set('name', 'B1')->set('gridColumn', 2)->set('gridRow', 2)->set('columnSpan', 1)->set('rowSpan', 1)
        ->call('save')->assertHasErrors('columnSpan');

    $editor->set('gridColumn', 10)->set('columnSpan', 2)->call('save')->assertHasErrors('columnSpan');

    expect(ChamberSection::query()->count())->toBe(1);
});

it('draws, moves and stretches sections on the plan, never over another one', function () {
    $w = sectionWorld();
    $first = ChamberSection::factory()->for($w['chamber'])->create(['name' => 'R1']);

    $editor = Livewire::actingAs($w['super'])->test(ChamberPlan::class, ['chamber' => $w['chamber']])
        ->call('drawSection', 3, 1, 2, 2)->assertSet('name', 'R2')->assertSet('drafting', true)
        ->call('save')->assertHasNoErrors()->assertSet('drafting', false);

    $second = ChamberSection::query()->where('name', 'R2')->sole();

    $editor->call('placeSection', $second->id, 5, 2, 3, 1)->assertHasNoErrors();
    expect($second->fresh())->grid_column->toBe(5)->grid_row->toBe(2)->column_span->toBe(3)->row_span->toBe(1);

    $editor->call('placeSection', $second->id, $first->grid_column, $first->grid_row, 1, 1)->assertHasErrors('operation')
        ->call('placeSection', $second->id, 10, 1, 2, 1)->assertHasErrors('operation')
        ->call('drawSection', $first->grid_column, $first->grid_row, 1, 1)->assertHasErrors('operation')->assertSet('drafting', false);

    expect($second->fresh()->grid_column)->toBe(5);

    $editor->call('stepPlan', 'rows', 1)->assertHasNoErrors();
    expect($w['chamber']->fresh()->plan_rows)->toBe(11);
});

it('does not delete a section that already holds boxes', function () {
    $w = sectionWorld();
    $section = ChamberSection::factory()->for($w['chamber'])->create();
    placeBoxes($w, $section);

    Livewire::actingAs($w['super'])->test(ChamberPlan::class, ['chamber' => $w['chamber']])
        ->call('askDelete', $section->id)->call('delete')->assertHasErrors('operation');

    expect($section->fresh())->not->toBeNull();
});

it('requires a section on entries to chambers that have a plan', function () {
    $w = sectionWorld();
    $section = ChamberSection::factory()->for($w['chamber'])->create(['name' => 'A1']);
    $group = ['product_id' => $w['product']->id, 'boxes_count' => 2, 'weight_per_box_kg' => '10', 'price_per_kg_mxn' => '5'];

    expect(fn () => app(RegisterEntry::class)->handle($w['super'], $w['chamber'], [$group]))->toThrow(InventoryException::class);

    $entry = app(RegisterEntry::class)->handle($w['super'], $w['chamber'], [[...$group, 'chamber_section_id' => $section->id]]);

    expect($entry->items->sole()->chamber_section_id)->toBe($section->id)
        ->and(Box::query()->where('chamber_section_id', $section->id)->count())->toBe(2);
});

it('rejects a section from another chamber or an inactive one', function () {
    $w = sectionWorld();
    ChamberSection::factory()->for($w['chamber'])->create();
    $foreign = ChamberSection::factory()->create();
    $group = ['product_id' => $w['product']->id, 'boxes_count' => 1, 'weight_per_box_kg' => '10', 'price_per_kg_mxn' => '5', 'chamber_section_id' => $foreign->id];

    expect(fn () => app(RegisterEntry::class)->handle($w['super'], $w['chamber'], [$group]))->toThrow(InventoryException::class);
});

it('keeps working without a section in chambers that have no plan', function () {
    $w = sectionWorld();

    $entry = app(RegisterEntry::class)->handle($w['super'], $w['chamber'], [
        ['product_id' => $w['product']->id, 'boxes_count' => 1, 'weight_per_box_kg' => '10', 'price_per_kg_mxn' => '5'],
    ]);

    expect($entry->items->sole()->chamber_section_id)->toBeNull();
});

it('asks for the section when capturing an entry and sends it with the request', function () {
    $w = sectionWorld();
    $section = ChamberSection::factory()->for($w['chamber'])->create(['name' => 'A1']);

    $capture = Livewire::actingAs($w['warehouse'])->test(CreateEntry::class)
        ->set('chamberId', $w['chamber']->id)
        ->set('productId', $w['product']->id)
        ->set('boxesCount', '2')->set('weight', '10')->set('cost', '50')
        ->call('addLine')->assertHasErrors('sectionId');

    $capture->call('selectSection', $section->id)->call('addLine')->assertHasNoErrors()->call('save');

    expect(EntryRequest::query()->sole()->groups[0]['chamber_section_id'])->toBe($section->id);
});

it('shows the section of the product while capturing an exit', function () {
    $w = sectionWorld();
    $a = ChamberSection::factory()->for($w['chamber'])->create(['name' => 'A1']);
    $b = ChamberSection::factory()->for($w['chamber'])->create(['name' => 'B2', 'grid_column' => 2]);
    placeBoxes($w, $a);
    placeBoxes($w, $b);

    Livewire::actingAs($w['warehouse'])->test(CreateExit::class)
        ->set('productId', $w['product']->id)
        ->assertViewHas('productLocations', 'A1 (1), B2 (1)')
        ->assertViewHas('planCounts', [$a->id => 1, $b->id => 1])
        ->assertSeeHtml('data-test="chamber-plan"')
        ->set('quantity', '1')->call('addProduct')
        ->assertViewHas('summaries', fn (array $summaries): bool => $summaries[0]['locations'] === 'A1 (1)')
        ->assertSeeHtml('data-test="exit-line-sections"');
});

it('shows the section of each variant when the exit has to be split', function () {
    $w = sectionWorld();
    $a = ChamberSection::factory()->for($w['chamber'])->create(['name' => 'A1']);
    $b = ChamberSection::factory()->for($w['chamber'])->create(['name' => 'B2', 'grid_column' => 2]);

    app(RegisterEntry::class)->handle($w['super'], $w['chamber'], [
        ['product_id' => $w['product']->id, 'boxes_count' => 1, 'weight_per_box_kg' => '10', 'price_per_kg_mxn' => '5', 'chamber_section_id' => $a->id],
        ['product_id' => $w['product']->id, 'boxes_count' => 2, 'weight_per_box_kg' => '20', 'price_per_kg_mxn' => '6', 'chamber_section_id' => $b->id],
    ]);

    Livewire::actingAs($w['warehouse'])->test(CreateExit::class)
        ->set('productId', $w['product']->id)->set('quantity', '2')->call('addProduct')
        ->assertViewHas('variantLocations', ['A1 (1)', 'B2 (2)']);
});

it('filters the stock by section and shows it on the box', function () {
    $w = sectionWorld();
    $a = ChamberSection::factory()->for($w['chamber'])->create(['name' => 'A1']);
    $b = ChamberSection::factory()->for($w['chamber'])->create(['name' => 'B1', 'grid_column' => 2]);
    $boxA = placeBoxes($w, $a);
    $boxB = placeBoxes($w, $b);

    Livewire::actingAs($w['super'])->test(Stock::class)
        ->set('chamberId', $w['chamber']->id)
        ->set('sectionId', $a->id)
        ->assertSee($boxA->barcode)
        ->assertDontSee($boxB->barcode);
});

it('deletes an unused section after confirming in the modal', function () {
    $w = sectionWorld();
    $section = ChamberSection::factory()->for($w['chamber'])->create();

    Livewire::actingAs($w['super'])->test(ChamberPlan::class, ['chamber' => $w['chamber']])
        ->call('askDelete', $section->id)->assertSet('deletingId', $section->id)
        ->call('delete')->assertHasNoErrors();

    expect(ChamberSection::query()->count())->toBe(0);
});
