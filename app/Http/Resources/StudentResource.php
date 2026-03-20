<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {   // Why $this instead of $student?
        //Because Laravel internally wraps your model inside the Resource
        return [
            // Basic fields 
                 
            'id' => $this->id, 
        ];
    }
}
