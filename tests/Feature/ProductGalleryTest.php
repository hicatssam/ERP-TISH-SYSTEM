<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Location;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use App\Services\ProductGalleryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ProductGalleryTest extends TestCase
{
    use RefreshDatabase;

    private function setupProduct(): Product
    {
        Notification::fake();
        Storage::fake('public');
        $branch = Location::create(['name'=>'Gallery branch','code'=>'GALLERY-BR','type'=>'branch','is_active'=>true]);
        $user = User::factory()->create();
        $user->employee->locations()->attach($branch->id,['is_primary'=>true]);
        foreach (['products.view','products.create','products.update'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission,'web'));
        }
        $this->actingAs($user);
        $category = Category::firstOrCreate(['slug'=>'gallery-test'],['name'=>'Gallery','is_active'=>true]);
        $this->post(route('products.store'), [
            'name'=>'Gallery product','category_id'=>$category->id,'unit_id'=>Unit::where('code','piece')->firstOrFail()->id,
            'product_type'=>'standard','base_selling_price'=>10,
        ])->assertSessionHasNoErrors();
        $product = Product::query()->where('name','Gallery product')->firstOrFail();
        Storage::disk('public')->put('products/original.jpg','original');
        $product->update(['image'=>'products/original.jpg']);
        return $product;
    }

    public function test_upload_reorder_remove_and_preserve_primary_image(): void
    {
        $product = $this->setupProduct();
        $route = route('products.gallery.update',$product);
        $this->post($route,['gallery_photos'=>[
            UploadedFile::fake()->image('one.jpg'), UploadedFile::fake()->image('two.png'),
        ]])->assertSessionHasNoErrors();
        $service = app(ProductGalleryService::class);
        $rows = $service->images($product->id);
        $this->assertCount(2,$rows);
        $this->post($route,['gallery_order'=>[$rows[0]->id=>2,$rows[1]->id=>1]])->assertSessionHasNoErrors();
        $this->assertSame($rows[1]->id,$service->images($product->id)->first()->id);
        $this->post($route,['gallery_remove'=>[$rows[0]->id]])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($rows[0]->path);
        Storage::disk('public')->assertExists($rows[1]->path);
        Storage::disk('public')->assertExists('products/original.jpg');
        $this->assertSame('products/original.jpg',$product->fresh()->image);
        $this->get(route('products.show',$product))->assertOk()->assertSee('معرض صور المنتج');
    }

    public function test_filter_state_is_restored_and_explicit_reset_clears_it(): void
    {
        $product = $this->setupProduct();
        $filters = ['q'=>'Gallery product','category_id'=>$product->category_id,'status'=>'active'];
        $this->get(route('products.index',$filters))->assertOk();
        $this->get(route('products.index'))->assertRedirect(route('products.index',$filters));
        $this->post(route('products.gallery.update',$product),['return_query'=>http_build_query($filters)])
            ->assertRedirect(route('products.show',[$product,'return_query'=>http_build_query($filters)]));
        $this->get(route('products.index',['reset_filters'=>1]))->assertRedirect(route('products.index'));
        $this->get(route('products.index'))->assertOk();
    }

    public function test_invalid_file_and_excess_upload_are_rejected(): void
    {
        $product = $this->setupProduct();
        $route = route('products.gallery.update',$product);
        $this->post($route,['gallery_photos'=>[UploadedFile::fake()->create('document.pdf',10,'application/pdf')]])
            ->assertSessionHasErrors('gallery_photos.0');
        $this->post($route,['gallery_photos'=>array_map(fn($i)=>UploadedFile::fake()->image($i.'.jpg'),range(1,6))])
            ->assertSessionHasErrors('gallery_photos');
        $this->assertCount(0,app(ProductGalleryService::class)->images($product->id));
    }

    public function test_branch_and_permission_checks_protect_gallery(): void
    {
        $product = $this->setupProduct();
        $other = User::factory()->create();
        $branch = Location::create(['name'=>'Other gallery branch','code'=>'OTHER-GALLERY','type'=>'branch','is_active'=>true]);
        $other->employee->locations()->attach($branch->id,['is_primary'=>true]);
        $other->givePermissionTo(Permission::findOrCreate('products.update','web'));
        $this->actingAs($other)->post(route('products.gallery.update',$product),[])->assertForbidden();
        $other->revokePermissionTo('products.update');
        $this->actingAs($other)->post(route('products.gallery.update',$product),[])->assertForbidden();
    }
}
