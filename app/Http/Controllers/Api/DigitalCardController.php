<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DigitalCardResource;
use App\Models\DigitalCard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DigitalCardController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $digitalCards = DigitalCard::with(['personalInfo', 'contactInfo', 'aboutInfo'])
            ->where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return DigitalCardResource::collection($digitalCards);
    }

    public function store(Request $request): DigitalCardResource
    {
        $validated = $request->validate([
            'personalInfo.name' => 'required|string|max:255',
            'personalInfo.title' => 'nullable|string|max:255',
            'personalInfo.location' => 'nullable|string|max:255',
            'personalInfo.photo' => 'nullable|string|max:255',
            'contact.email' => 'nullable|email|max:255',
            'contact.phone' => 'nullable|string|max:20',
            'contact.linkedin' => 'nullable|url|max:255',
            'contact.website' => 'nullable|url|max:255',
            'contact.twitter' => 'nullable|url|max:255',
            'contact.instagram' => 'nullable|url|max:255',
            'contact.github' => 'nullable|url|max:255',
            'contact.youtube' => 'nullable|url|max:255',
            'contact.tiktok' => 'nullable|url|max:255',
            'contact.whatsapp' => 'nullable|string|max:20',
            'contact.facebook' => 'nullable|url|max:255',
            'about.description' => 'nullable|string',
            'about.skills' => 'nullable|array',
            'about.experience' => 'nullable|integer|min:0|max:50',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
        ]);

        try {
            return DB::transaction(function () use ($validated) {
                $digitalCard = DigitalCard::create([
                    'user_id' => Auth::id(),
                    'is_active' => $validated['is_active'] ?? true,
                    'is_public' => $validated['is_public'] ?? true,
                    'slug' => $this->generateUniqueSlug($validated['personalInfo']['name']),
                ]);

                if (isset($validated['personalInfo'])) {
                    $digitalCard->personalInfo()->create($validated['personalInfo']);
                }

                if (isset($validated['contact'])) {
                    $digitalCard->contactInfo()->create($validated['contact']);
                }

                if (isset($validated['about'])) {
                    $digitalCard->aboutInfo()->create($validated['about']);
                }

                return new DigitalCardResource($digitalCard->load(['personalInfo', 'contactInfo', 'aboutInfo']));
            });
        } catch (\Exception $e) {
            throw ValidationException::withMessages([
                'error' => 'Error creating digital card: ' . $e->getMessage()
            ]);
        }
    }

    public function show(string $id): DigitalCardResource
    {
        $digitalCard = DigitalCard::with(['personalInfo', 'contactInfo', 'aboutInfo'])
            ->where(function ($query) use ($id) {
                if (is_numeric($id)) {
                    $query->where('id', $id);
                } else {
                    $query->where('slug', $id);
                }
            })
            ->firstOrFail();

        // Verificar permisos después de obtener la tarjeta
        if ($digitalCard->user_id !== Auth::id() && 
            (!$digitalCard->is_public || !$digitalCard->is_active)) {
            abort(404);
        }

        return new DigitalCardResource($digitalCard);
    }

    public function update(Request $request, DigitalCard $digitalCard): DigitalCardResource
    {
        // Verificar que la tarjeta pertenece al usuario autenticado
        if ($digitalCard->user_id !== Auth::id()) {
            abort(404);
        }

        $validated = $request->validate([
            'personalInfo.name' => 'sometimes|required|string|max:255',
            'personalInfo.title' => 'nullable|string|max:255',
            'personalInfo.location' => 'nullable|string|max:255',
            'personalInfo.photo' => 'nullable|string|max:255',
            'contact.email' => 'nullable|email|max:255',
            'contact.phone' => 'nullable|string|max:20',
            'contact.linkedin' => 'nullable|url|max:255',
            'contact.website' => 'nullable|url|max:255',
            'contact.twitter' => 'nullable|url|max:255',
            'contact.instagram' => 'nullable|url|max:255',
            'contact.github' => 'nullable|url|max:255',
            'contact.youtube' => 'nullable|url|max:255',
            'contact.tiktok' => 'nullable|url|max:255',
            'contact.whatsapp' => 'nullable|string|max:20',
            'contact.facebook' => 'nullable|url|max:255',
            'about.description' => 'nullable|string',
            'about.skills' => 'nullable|array',
            'about.experience' => 'nullable|integer|min:0|max:50',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
        ]);

        try {
            return DB::transaction(function () use ($digitalCard, $validated) {
                $digitalCard->update([
                    'is_active' => $validated['is_active'] ?? $digitalCard->is_active,
                    'is_public' => $validated['is_public'] ?? $digitalCard->is_public,
                ]);

                if (isset($validated['personalInfo'])) {
                    $digitalCard->personalInfo()->updateOrCreate(
                        ['digital_card_id' => $digitalCard->id],
                        $validated['personalInfo']
                    );
                    
                    if (isset($validated['personalInfo']['name']) && 
                        $validated['personalInfo']['name'] !== $digitalCard->personalInfo?->name) {
                        $digitalCard->update([
                            'slug' => $this->generateUniqueSlug($validated['personalInfo']['name'], $digitalCard->id)
                        ]);
                    }
                }

                if (isset($validated['contact'])) {
                    $digitalCard->contactInfo()->updateOrCreate(
                        ['digital_card_id' => $digitalCard->id],
                        $validated['contact']
                    );
                }

                if (isset($validated['about'])) {
                    $digitalCard->aboutInfo()->updateOrCreate(
                        ['digital_card_id' => $digitalCard->id],
                        $validated['about']
                    );
                }

                return new DigitalCardResource($digitalCard->fresh(['personalInfo', 'contactInfo', 'aboutInfo']));
            });
        } catch (\Exception $e) {
            throw ValidationException::withMessages([
                'error' => 'Error updating digital card: ' . $e->getMessage()
            ]);
        }
    }

    public function destroy(DigitalCard $digitalCard): JsonResponse
    {
        // Verificar que la tarjeta pertenece al usuario autenticado
        if ($digitalCard->user_id !== Auth::id()) {
            abort(404);
        }
        
        try {
            $digitalCard->delete();
            return response()->json(['message' => 'Digital card deleted successfully'], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error deleting digital card'], 500);
        }
    }

    public function getBySlug(string $slug): DigitalCardResource
    {
        $digitalCard = DigitalCard::with(['personalInfo', 'contactInfo', 'aboutInfo'])
            ->where('slug', $slug)
            ->where('is_public', true)
            ->where('is_active', true)
            ->firstOrFail();

        return new DigitalCardResource($digitalCard);
    }

    public function toggleStatus(Request $request, DigitalCard $digitalCard): DigitalCardResource
    {
        // Verificar que la tarjeta pertenece al usuario autenticado
        if ($digitalCard->user_id !== Auth::id()) {
            abort(404);
        }

        $validated = $request->validate([
            'is_active' => 'sometimes|boolean',
            'is_public' => 'sometimes|boolean',
        ]);

        $digitalCard->update($validated);

        return new DigitalCardResource($digitalCard->load(['personalInfo', 'contactInfo', 'aboutInfo']));
    }

    private function generateUniqueSlug(string $name, ?int $excludeId = null): string
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug;
        $counter = 1;

        while (DigitalCard::where('slug', $slug)
               ->when($excludeId, fn($query) => $query->where('id', '!=', $excludeId))
               ->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        return $slug;
    }
}
