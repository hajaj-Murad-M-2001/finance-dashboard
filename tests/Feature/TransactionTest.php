<?php

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->user = User::factory()->create();
    Sanctum::actingAs($this->user);
    $this->category = Category::factory()->create(['user_id' => $this->user->id]);
});

it('creates a transaction', function () {
    $this->postJson('/api/transactions', [
        'category_id' => $this->category->id,
        'amount' => 25.5,
        'transaction_date' => '2026-12-08',
    ])->assertCreated();

    $this->assertDatabaseHas('transactions', [
        'user_id' => $this->user->id,
        'category_id' => $this->category->id,
    ]);
});

it('rejects a category that belongs to another user', function () {
    $foreign = Category::factory()->create();

    $this->postJson('/api/transactions', [
        'category_id' => $foreign->id,
        'amount' => 10,
        'transaction_date' => '2026-12-08',
    ])->assertUnprocessable()->assertJsonValidationErrors(['category_id']);
});

it('rejects a non-positive amount', function () {
    $this->postJson('/api/transactions', [
        'category_id' => $this->category->id,
        'amount' => 0,
        'transaction_date' => '2026-12-08',
    ])->assertUnprocessable()->assertJsonValidationErrors(['amount']);
});

it('lists only my transactions', function () {
    Transaction::factory()->count(2)->create([
        'user_id' => $this->user->id,
        'category_id' => $this->category->id,
    ]);
    Transaction::factory()->count(3)->create();

    $this->getJson('/api/transactions')->assertOk()->assertJsonCount(2, 'data');
});

it('forbids viewing another user transaction', function () {
    $other = Transaction::factory()->create();

    $this->getJson("/api/transactions/{$other->id}")->assertForbidden();
});

it('updates and deletes my transaction', function () {
    $trx = Transaction::factory()->create([
        'user_id' => $this->user->id,
        'category_id' => $this->category->id,
    ]);

    $this->patchJson("/api/transactions/{$trx->id}", ['description' => 'Updated'])
        ->assertOk()
        ->assertJsonPath('data.description', 'Updated');

    $this->deleteJson("/api/transactions/{$trx->id}")->assertNoContent();
});