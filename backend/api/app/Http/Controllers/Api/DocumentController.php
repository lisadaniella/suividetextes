<?php

namespace App\Http\Controllers\Api;

use App\Models\Document;
use App\Models\Decret;
use App\Http\Requests\DocumentRequest as Request;
use App\Models\Loi;
use App\Models\Ordonnance;

class DocumentController extends BaseApiController
{
    public function index()
    {
        $query = Document::query();

        if (! $this->isSuperAdmin()) {
            $institutionId = $this->managedInstitutionId();
            if (! $institutionId) {
                return $this->successResponse([]);
            }

            $query->whereHasMorph('text', [Loi::class, Decret::class, Ordonnance::class], function ($builder) use ($institutionId) {
                $builder->where('institution_id', $institutionId);
            });
        }

        return $this->successResponse($query->get());
    }

    public function show($id)
    {
        $item = Document::with('text')->find($id);
        if (! $item) {
            return $this->errorResponse('Document not found', 404);
        }

        if (! $this->isSuperAdmin()) {
            $text = $item->text;
            if (! $text || ! $this->canAccessInstitutionId($text->institution_id ? (int) $text->institution_id : null)) {
                return $this->errorResponse('Accès refusé à ce document.', 403);
            }
        }

        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut créer un document.', 403);
        }

        $data = $request->only((new Document)->getFillable());
        $item = Document::create($data);
        return $this->successResponse($item, 201);
    }

    public function update(Request $request, $id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut modifier un document.', 403);
        }

        $item = Document::find($id);
        if (! $item) {
            return $this->errorResponse('Document not found', 404);
        }
        $item->update($request->only($item->getFillable()));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        if (! $this->isSuperAdmin()) {
            return $this->errorResponse('Seul un super administrateur peut supprimer un document.', 403);
        }

        $item = Document::find($id);
        if (! $item) {
            return $this->errorResponse('Document not found', 404);
        }
        $item->delete();
        return $this->successResponse(null, 204);
    }
}
