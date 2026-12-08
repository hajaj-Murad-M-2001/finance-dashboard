<?php

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->user = User::factory()->create();
    Sanctum::actingAs($this->user);
});

it('creates a category', function () {
    $this->postJson('/api/categories', ['name' => 'Food', 'type' => 'expense'])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Food');
});

it('rejects a duplicate category', function () {
    Category::factory()->create(['user_id' => $this->user->id, 'name' => 'Food', 'type' => 'expense']);

    $this->postJson('/api/categories', ['name' => 'Food', 'type' => 'expense'])
        ->assertUnprocessable();
});

it('lists only my categories', function () {
    Category::factory()->count(2)->create(['user_id' => $this->user->id]);
    Category::factory()->count(3)->create();

    $this->getJson('/api/categories')->assertOk()->assertJsonCount(2, 'data');
});

it('blocks deleting a category that has transactions', function () {
    $category = Category::factory()->create(['user_id' => $this->user->id]);
    Transaction::factory()->create(['user_id' => $this->user->id, 'category_id' => $category->id]);

    $this->deleteJson("/api/categories/{$category->id}")->assertStatus(409);
});

it('forbids deleting another user category', function () {
    $other = Category::factory()->create();

    $this->deleteJson("/api/categories/{$other->id}")->assertForbidden();
});