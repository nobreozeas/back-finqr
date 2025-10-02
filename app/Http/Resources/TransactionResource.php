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
            'type' => $this->type,
            'description' => $this->description,
            'amount' => (float) $this->amount,
            'date' => $this->date->format('Y-m-d'),
            'category' => $this->when($this->category, function () {
                return new CategoryResource($this->category);
            }),
            'qr_code_data' => $this->qr_code_data,
            'created_at' => $this->created_at->toISOString(),
        ];
    }
}
