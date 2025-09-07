<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DigitalCardResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'personalInfo' => [
                'name' => $this->personalInfo?->name,
                'title' => $this->personalInfo?->title,
                'location' => $this->personalInfo?->location,
                'photo' => $this->personalInfo?->photo,
            ],
            'contact' => [
                'email' => $this->contactInfo?->email,
                'phone' => $this->contactInfo?->phone,
                'linkedin' => $this->contactInfo?->linkedin,
                'website' => $this->contactInfo?->website,
                'twitter' => $this->contactInfo?->twitter,
                'instagram' => $this->contactInfo?->instagram,
                'github' => $this->contactInfo?->github,
                'youtube' => $this->contactInfo?->youtube,
                'tiktok' => $this->contactInfo?->tiktok,
                'whatsapp' => $this->contactInfo?->whatsapp,
                'facebook' => $this->contactInfo?->facebook,
            ],
            'about' => $this->when($this->aboutInfo, [
                'description' => $this->aboutInfo?->description,
                'skills' => $this->aboutInfo?->skills ?? [],
                'experience' => $this->aboutInfo?->experience,
            ]),
            'is_active' => $this->is_active,
            'is_public' => $this->is_public,
            'slug' => $this->slug,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
