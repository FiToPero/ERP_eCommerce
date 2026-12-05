<?php

namespace Tests\Feature;

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Models\Category;
use App\Models\User;
use App\Services\CategoryHierarchy;
use Database\Seeders\FactoriesSeeders\CategorySeeder;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryHierarchyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create());
        Gate::before(fn (): bool => true);
    }

    public function test_selector_shows_full_paths_without_a_50_option_limit(): void
    {
        $root = Category::factory()->create(['name' => 'Electrónica']);
        $child = Category::factory()->childOf($root)->create(['name' => 'Computación']);
        $leaf = Category::factory()->childOf($child)->create(['name' => 'Portátiles']);
        Category::factory()->count(55)->create();

        Livewire::test(CreateCategory::class)
            ->assertFormFieldExists('parent_id', function (Select $field) use ($root, $child, $leaf): bool {
                $options = $field->getOptions();

                return $options[$root->id] === 'Electrónica'
                    && $options[$child->id] === 'Electrónica → Computación'
                    && $options[$leaf->id] === 'Electrónica → Computación → Portátiles'
                    && count($options) === 58
                    && $field->getOptionsLimit() >= 58
                    && $field->isSearchable()
                    && ! $field->isRequired();
            });
    }

    public function test_create_and_edit_support_roots_and_subcategories(): void
    {
        $parent = Category::factory()->create(['name' => 'Electrónica']);

        Livewire::test(CreateCategory::class)
            ->fillForm(['name' => 'Computación', 'slug' => 'computacion', 'parent_id' => $parent->id])
            ->call('create')
            ->assertHasNoFormErrors();

        $child = Category::where('slug', 'computacion')->sole();
        $this->assertSame($parent->id, $child->parent_id);

        Livewire::test(EditCategory::class, ['record' => $child->getRouteKey()])
            ->assertFormSet(['parent_id' => $parent->id])
            ->fillForm(['parent_id' => null])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertNull($child->fresh()->parent_id);

        Livewire::test(CreateCategory::class)
            ->fillForm(['name' => 'Hogar', 'slug' => 'hogar', 'parent_id' => null])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertNull(Category::where('slug', 'hogar')->sole()->parent_id);
    }

    public function test_edit_excludes_own_branch_and_rejects_forged_parent_values(): void
    {
        $root = Category::factory()->create(['name' => 'Root']);
        $child = Category::factory()->childOf($root)->create(['name' => 'Child']);
        $leaf = Category::factory()->childOf($child)->create(['name' => 'Leaf']);
        $other = Category::factory()->create(['name' => 'Other']);

        Livewire::test(EditCategory::class, ['record' => $child->getRouteKey()])
            ->assertFormFieldExists('parent_id', function (Select $field) use ($root, $child, $leaf, $other): bool {
                $options = $field->getOptions();

                return isset($options[$root->id], $options[$other->id])
                    && ! isset($options[$child->id], $options[$leaf->id]);
            });

        foreach ([$child->id, $leaf->id, 999999] as $invalidId) {
            Livewire::test(EditCategory::class, ['record' => $child->getRouteKey()])
                ->fillForm(['parent_id' => $invalidId])
                ->call('save')
                ->assertHasFormErrors(['parent_id']);
            $this->assertSame($root->id, $child->fresh()->parent_id);
        }

        Livewire::test(EditCategory::class, ['record' => $child->getRouteKey()])
            ->fillForm(['parent_id' => $other->id])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame($other->id, $child->fresh()->parent_id);
    }

    public function test_model_rejects_cycles_and_missing_or_deleted_parents(): void
    {
        $root = Category::factory()->create();
        $child = Category::factory()->childOf($root)->create();
        $leaf = Category::factory()->childOf($child)->create();
        $deleted = Category::factory()->create();
        DB::table('categories')->where('id', $deleted->id)->update(['deleted_at' => now()]);

        foreach ([$root->id, $leaf->id, $deleted->id, 999999, ''] as $invalidId) {
            try {
                $root->update(['parent_id' => $invalidId]);
                $this->fail('The invalid parent should have been rejected.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('parent_id', $exception->errors());
                $this->assertNull($root->fresh()->parent_id);
            }
        }
    }

    public function test_category_seeder_preserves_nested_categories_and_is_idempotent(): void
    {
        $this->seed(CategorySeeder::class);
        $count = Category::count();
        $iphone = Category::where('slug', 'iphone')->sole();
        $options = app(CategoryHierarchy::class)->parentOptions();
        $this->assertSame('Electrónica → Smartphones → iPhone', $options[$iphone->id]);

        $iphone->update(['parent_id' => Category::where('slug', 'hogar')->sole()->id]);
        $this->seed(CategorySeeder::class);
        $this->assertSame($count, Category::count());
        $this->assertSame('hogar', $iphone->fresh()->parent->slug);
    }

    public function test_category_api_keeps_its_nested_response(): void
    {
        $root = Category::factory()->create(['name' => 'Root']);
        $child = Category::factory()->childOf($root)->create(['name' => 'Child']);
        $leaf = Category::factory()->childOf($child)->create(['name' => 'Leaf']);

        $this->getJson('/api/categories/index')
            ->assertOk()
            ->assertJsonPath('0.id', $root->id)
            ->assertJsonPath('0.children.0.id', $child->id)
            ->assertJsonPath('0.children.0.children.0.id', $leaf->id);
    }
}
