<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Category;
use App\Models\Country;
use App\Models\Location;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCrudAndOriginLockTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_products_and_customer_is_forbidden(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee']);
        $indonesia = Country::create([
            'code' => 'ID',
            'name' => 'Indonesia',
            'region' => 'Southeast Asia',
            'default_port' => 'Belawan Port, Medan',
            'latitude' => 3.7833,
            'longitude' => 98.6833,
            'is_origin' => true,
        ]);

        // Customer cannot access /products
        $this->actingAs($customer)->get(route('products.index'))->assertStatus(403);

        // Admin can view /products
        $this->actingAs($admin)->get(route('products.index'))->assertStatus(200);

        // Admin can create product
        $resCreate = $this->actingAs($admin)->post(route('products.store'), [
            'name' => 'Gayo Wine Process Arabica',
            'category_id' => $category->id,
            'origin_country_id' => $indonesia->id,
            'grade' => 'Specialty Grade 1',
            'price' => 6400,
            'unit' => 'MT',
            'stock_availability' => 120,
            'product_status' => 'Available',
            'description' => 'Kopi fermentasi Gayo dataran tinggi.',
            'is_featured' => '1',
        ]);
        $resCreate->assertRedirect(route('products.index'));

        $product = Product::where('name', 'Gayo Wine Process Arabica')->first();
        $this->assertNotNull($product);
        $this->assertEquals(6400, $product->price);

        // Admin can edit & update product
        $this->actingAs($admin)->get(route('products.edit', $product->id))->assertStatus(200);
        $resUpdate = $this->actingAs($admin)->put(route('products.update', $product->id), [
            'name' => 'Gayo Wine Process Arabica Updated',
            'category_id' => $category->id,
            'origin_country_id' => $indonesia->id,
            'grade' => 'Specialty Grade 1',
            'price' => 6800,
            'unit' => 'MT',
            'stock_availability' => 90,
            'product_status' => 'Low Stock',
            'description' => 'Updated description.',
        ]);
        $resUpdate->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Gayo Wine Process Arabica Updated',
            'price' => 6800,
            'product_status' => 'Low Stock',
        ]);

        // Admin can delete product (without orders)
        $resDelete = $this->actingAs($admin)->delete(route('products.destroy', $product->id));
        $resDelete->assertRedirect(route('products.index'));
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_order_origin_port_is_locked_to_product_origin_country(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $category = Category::create(['name' => 'Coffee', 'slug' => 'coffee']);

        $indonesia = Country::create([
            'code' => 'ID', 'name' => 'Indonesia', 'region' => 'Southeast Asia',
            'default_port' => 'Belawan Port, Medan', 'latitude' => 3.78, 'longitude' => 98.68, 'is_origin' => true,
        ]);
        $ghana = Country::create([
            'code' => 'GH', 'name' => 'Ghana', 'region' => 'West Africa',
            'default_port' => 'Tema Port, Ghana', 'latitude' => 5.62, 'longitude' => -0.01, 'is_origin' => true,
        ]);

        $idPort = Location::create([
            'code' => 'IDBLW', 'name' => 'Belawan Port, Medan', 'city' => 'Medan',
            'country' => 'Indonesia', 'country_code' => 'ID', 'latitude' => 3.78, 'longitude' => 98.68, 'type' => 'PORT',
        ]);
        $ghPort = Location::create([
            'code' => 'GHTEM', 'name' => 'Tema Port, Ghana', 'city' => 'Tema',
            'country' => 'Ghana', 'country_code' => 'GH', 'latitude' => 5.62, 'longitude' => -0.01, 'type' => 'PORT',
        ]);
        $nlCountry = Country::create([
            'code' => 'NL', 'name' => 'Netherlands', 'region' => 'Europe',
            'default_port' => 'Port of Rotterdam', 'latitude' => 51.95, 'longitude' => 4.05, 'is_destination' => true,
        ]);
        $nlPort = Location::create([
            'code' => 'NLRTM', 'name' => 'Port of Rotterdam', 'city' => 'Rotterdam',
            'country' => 'Netherlands', 'country_code' => 'NL', 'latitude' => 51.95, 'longitude' => 4.05, 'type' => 'PORT',
        ]);

        $carrier = Carrier::create([
            'code' => 'MAEU', 'name' => 'Maersk Line', 'mode' => 'SEA', 'is_active' => true,
        ]);

        $indoCoffee = Product::create([
            'category_id' => $category->id,
            'origin_country_id' => $indonesia->id,
            'name' => 'Sumatra Mandheling',
            'slug' => 'sumatra-mandheling',
            'grade' => 'Grade 1',
            'price' => 5200,
            'unit' => 'MT',
            'stock_availability' => 300,
            'product_status' => 'Available',
        ]);

        // Order create page locks originLocations ONLY to Indonesia, while destinationLocations shows all ports
        $res = $this->actingAs($customer)->get(route('orders.create', ['product_id' => $indoCoffee->id]));
        $res->assertStatus(200);
        $res->assertViewHas('originLocations', function ($origins) use ($idPort, $ghPort) {
            return $origins->contains('id', $idPort->id) && !$origins->contains('id', $ghPort->id);
        });
        $res->assertViewHas('destinationLocations', function ($dests) use ($idPort, $ghPort, $nlPort) {
            return $dests->contains('id', $nlPort->id) && $dests->contains('id', $ghPort->id) && $dests->contains('id', $idPort->id);
        });

        // Submitting order with Ghana port for Indonesian coffee must fail validation
        $resInvalid = $this->actingAs($customer)->post(route('orders.store'), [
            'product_id' => $indoCoffee->id,
            'quantity_mt' => 20,
            'origin_id' => $ghPort->id,
            'destination_id' => $nlPort->id,
            'carrier_id' => $carrier->id,
            'consignee_company' => 'PT Test',
            'consignee_address' => 'Jakarta',
            'contact_phone' => '08123456789',
            'payment_method' => 'VIRTUAL_ACCOUNT',
        ]);
        $resInvalid->assertSessionHasErrors('origin_id');

        // Submitting order with Indonesian port succeeds
        $resValid = $this->actingAs($customer)->post(route('orders.store'), [
            'product_id' => $indoCoffee->id,
            'quantity_mt' => 20,
            'origin_id' => $idPort->id,
            'destination_id' => $nlPort->id,
            'carrier_id' => $carrier->id,
            'consignee_company' => 'PT Test',
            'consignee_address' => 'Jakarta',
            'contact_phone' => '08123456789',
            'payment_method' => 'VIRTUAL_ACCOUNT',
        ]);
        $resValid->assertRedirect();
        $resValid->assertSessionHasNoErrors();
    }
}
