<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SpeciesResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'latin_name' => $this->latin_name, 'iucn_status' => $this->iucn_status, 'traits' => $this->traits, 'habitat' => $this->habitat, 'threats' => $this->threats, 'population' => $this->population, 'data_source' => $this->data_source];
    }
}
