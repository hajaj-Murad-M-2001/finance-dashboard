<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'amount' => $this->amount,
            'description' => $this->description,
            'transaction_date' => $this->transaction_date->toDateString(),
            'category' => new CategoryResource($this->whenLoaded('category')),
        ];
    }
}