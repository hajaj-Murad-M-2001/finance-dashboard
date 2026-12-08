<?php

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->user = User::factory()->create();
    Sanctum::actingAs($this->user);
});

it('calculates the monthly summary', function () {
    $income = Category::factory()->create(['user_id' => $this->user->id, 'type' => 'income']);
    $expense = Category::factory()->create(['user_id' => $this->user->id, 'type' => 'expense']);

    Transaction::factory()->create([
        'user_id' => $this->user->id, 'category_id' => $income->id,
        'amount' => 1000, 'transaction_date' => '2026-12-01',
    ]);
    Transaction::factory()->create([
        'user_id' => $this->user->id, 'category_id' => $expense->id,
        'amount' => 25.50, 'transaction_date' => '2026-12-05',
    ]);

    $this->getJson('/api/reports/summary?month=2026-12')
        ->assertOk()
        ->assertJsonPath('income', '1000.00')
        ->assertJsonPath('expense', '25.50')
        ->assertJsonPath('balance', '974.50');
});

it('ignores other months and other users', function () {
    $expense = Category::factory()->create(['user_id' => $this->user->id, 'type' => 'expense']);

    Transaction::factory()->create([
        'user_id' => $this->user->id, 'category_id' => $expense->id,
        'amount' => 50, 'transaction_date' => '2026-11-10',
    ]);
    Transaction::factory()->create(['amount' => 999, 'transaction_date' => '2026-12-10']);

    $this->getJson('/api/reports/summary?month=2026-12')
        ->assertOk()
        ->assertJsonPath('expense', '0.00');
});

it('groups totals by category', function () {
    $food = Category::factory()->create(['user_id' => $this->user->id, 'type' => 'expense']);

    Transaction::factory()->count(2)->create([
        'user_id' => $this->user->id, 'category_id' => $food->id,
        'amount' => 10, 'transaction_date' => '2026-12-03',
    ]);

    $this->getJson('/api/reports/by-category?month=2026-12')
        ->assertOk()
        ->assertJsonPath('data.0.total', '20.00')
        ->assertJsonPath('data.0.transactions_count', 2);
});

it('rejects an invalid month format', function () {
    $this->getJson('/api/reports/summary?month=december')->assertUnprocessable();
});