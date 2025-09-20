<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tymon\JWTAuth\Facades\JWTAuth;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->adminUser = User::factory()->create(['role' => 'admin']);
        $this->category = Category::factory()->create();
    }

    public function test_admin_can_get_products_list(): void
    {
        Product::factory()->count(3)->create(['category_id' => $this->category->id]);

        $token = JWTAuth::fromUser($this->adminUser);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/admin/products');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        'data' => [
                            '*' => [
                                'id',
                                'name',
                                'price',
                                'category'
                            ]
                        ]
                    ]
                ]);
    }

    public function test_non_admin_cannot_access_admin_products(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $token = JWTAuth::fromUser($user);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/admin/products');

        $response->assertStatus(403);
    }

    public function test_unauthenticated_user_cannot_access_admin_products(): void
    {
        $response = $this->getJson('/api/admin/products');

        $response->assertStatus(401);
    }
}