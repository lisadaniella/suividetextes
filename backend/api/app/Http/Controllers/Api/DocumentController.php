<?php

namespace App\Http\Controllers\Api;

use App\Models\Document;
use App\Models\Decret;
use App\Http\Requests\DocumentRequest as Request;
use App\Models\Loi;
use App\Models\Ordonnance;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;

class DocumentController extends BaseApiController
{
    public function index()
    {
        $query = Document::query();

        // Filtrage optionnel par texte
        $textType = request('text_type');
        $textId   = request('text_id');
        if ($textType && $textId) {
            // Normaliser le type (App\Models\Loi ou simplement 'loi')
            $normalizedType = $this->resolveTextModelClass($textType);
            $query->where('text_type', $normalizedType)
                  ->where('text_id', (int) $textId);
        }

        if (! $this->isSuperAdmin()) {
            $institutionId = $this->managedInstitutionId();
            if (! $institutionId && ! $textId) {
                return $this->successResponse([]);
            }

            if ($this->isEntityAdminCurrentUser() && ! $textId) {
                $query->whereHasMorph('text', [Loi::class, Decret::class, Ordonnance::class], function ($builder) use ($institutionId) {
                    $builder->where('institution_id', $institutionId);
                });
            }
        }

        return $this->successResponse($query->orderBy('created_at', 'desc')->get());
    }

    public function show($id)
    {
        $item = Document::with('text')->find($id);
        if (! $item) {
            return $this->errorResponse('Document not found', 404);
        }

        if (! $this->canAccessDocument($item)) {
            return $this->errorResponse('Accès refusé à ce document.', 403);
        }

        return $this->successResponse($item);
    }

    public function download($id)
    {
        $item = Document::with('text')->find($id);
        if (! $item) {
            return $this->errorResponse('Document not found', 404);
        }

        if (! $this->canAccessDocument($item)) {
            return $this->errorResponse('Accès refusé à ce document.', 403);
        }

        if (! $item->file_path || ! Storage::disk('public')->exists($item->file_path)) {
            return $this->errorResponse('Fichier introuvable.', 404);
        }

        $absolutePath = Storage::disk('public')->path($item->file_path);
        $mimeType = $item->file_type ?: Storage::disk('public')->mimeType($item->file_path) ?: 'application/octet-stream';
        $disposition = request()->boolean('download') ? 'attachment' : 'inline';
        $fileName = $item->name ?: basename($item->file_path);

        return Response::file($absolutePath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => $disposition.'; filename="'.addslashes($fileName).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Créer un document avec upload de fichier physique.
     * Accessible aux agents authentifiés (pas uniquement super-admin).
     */
    public function store(HttpRequest $request)
    {
        $textType  = $request->input('text_type', '');
        $textId    = (int) $request->input('text_id', 0);

        if (! $textType || ! $textId) {
            return $this->errorResponse('text_type et text_id sont obligatoires.', 422);
        }

        // Vérifier que le texte appartient à l'institution de l'agent
        $textModel = $this->resolveTextModel($textType, $textId);
        if (! $textModel) {
            return $this->errorResponse('Texte introuvable.', 404);
        }

        if (! $this->isSuperAdmin()) {
            $workflowType = $this->workflowTextTypeFromInput($textType);
            $circuitId = $textModel->circuit_id ? (int) $textModel->circuit_id : null;

            // Trois profils légitimes peuvent joindre un document à un texte :
            // (a) l'institution propriétaire du texte, (b) l'institution de l'étape
            // active courante (motif de rejet, accusé de réception...), (c) l'institution
            // qui doit renvoyer une correction pendant un retour.
            $canAsOwner = $this->canAccessInstitutionId($textModel->institution_id ? (int) $textModel->institution_id : null);
            $canAsActiveStep = $workflowType !== ''
                && $this->canActOnActiveWorkflowStep($workflowType, $textId, $circuitId);
            $canAsCorrector = $workflowType !== ''
                && $this->canSubmitCorrectionForReturn(
                    $workflowType,
                    $textId,
                    $circuitId,
                    $textModel->institution_id ? (int) $textModel->institution_id : null
                );

            if (! ($canAsOwner || $canAsActiveStep || $canAsCorrector)) {
                return $this->errorResponse('Accès refusé : vous ne pouvez pas attacher de document à ce texte.', 403);
            }
        }

        $filePath = null;
        $fileName = $request->input('name', 'document');
        $fileType = null;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileType = $file->getClientMimeType();
            $fileName = $file->getClientOriginalName();
            $stored = $file->store('documents', 'public');
            $filePath = $stored ?: null;
        }

        $item = Document::create([
            'text_type'   => $textType,
            'text_id'     => $textId,
            'text_step_id'=> $request->input('text_step_id'),
            'name'        => $fileName,
            'file_path'   => $filePath,
            'file_type'   => $fileType,
            'is_signed'   => false,
            'uploaded_by' => auth()->id(),
        ]);

        return $this->successResponse($item, 201);
    }

    public function update(HttpRequest $request, $id)
    {
        $item = Document::find($id);
        if (! $item) {
            return $this->errorResponse('Document not found', 404);
        }

        if (! $this->isSuperAdmin()) {
            // Seul l'uploader ou un admin peut modifier
            if ((int) $item->uploaded_by !== (int) auth()->id()) {
                return $this->errorResponse('Seul l\'auteur du document peut le modifier.', 403);
            }
        }

        $item->update($request->only(['name', 'is_signed', 'signed_at']));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        $item = Document::find($id);
        if (! $item) {
            return $this->errorResponse('Document not found', 404);
        }

        if (! $this->isSuperAdmin()) {
            // Seul l'uploader ou un admin de la même institution peut supprimer
            $textModel = $this->resolveTextModel($item->text_type, (int) $item->text_id);
            $canDelete = (int) $item->uploaded_by === (int) auth()->id()
                || ($textModel && $this->canAccessInstitutionId($textModel->institution_id ? (int) $textModel->institution_id : null));

            if (! $canDelete) {
                return $this->errorResponse('Vous n\'êtes pas autorisé à supprimer ce document.', 403);
            }
        }

        // Supprimer le fichier physique si présent
        if ($item->file_path) {
            Storage::disk('public')->delete($item->file_path);
        }

        $item->delete();
        return $this->successResponse(null, 204);
    }

    // ────────────────────────────────────────────────────────────────────
    private function resolveTextModel(string $textType, int $textId): ?\Illuminate\Database\Eloquent\Model
    {
        return match ($textType) {
            'loi', 'App\\Models\\Loi'          => Loi::find($textId),
            'decret', 'App\\Models\\Decret'     => Decret::find($textId),
            'ordonnance', 'App\\Models\\Ordonnance' => Ordonnance::find($textId),
            default => null,
        };
    }

    private function resolveTextModelClass(string $textType): string
    {
        return match (strtolower($textType)) {
            'loi'        => 'App\\Models\\Loi',
            'decret'     => 'App\\Models\\Decret',
            'ordonnance' => 'App\\Models\\Ordonnance',
            default      => $textType,
        };
    }

    private function workflowTextTypeFromInput(string $textType): string
    {
        return match ($textType) {
            'loi', 'App\\Models\\Loi' => 'loi',
            'decret', 'App\\Models\\Decret' => 'decret',
            'ordonnance', 'App\\Models\\Ordonnance' => 'ordonnance',
            default => '',
        };
    }

    private function canAccessDocument(Document $document): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        // Politique lecture: tous les utilisateurs authentifiés peuvent consulter
        // les textes en cours; les pièces jointes suivent la même règle.
        if ($this->currentUser()) {
            return true;
        }

        $text = $document->text;
        if (! $text) {
            return false;
        }

        $textType = match ($document->text_type) {
            'App\\Models\\Loi', 'loi' => 'loi',
            'App\\Models\\Decret', 'decret' => 'decret',
            'App\\Models\\Ordonnance', 'ordonnance' => 'ordonnance',
            default => '',
        };

        if ($textType === '') {
            return false;
        }

        return $this->canAccessTextByWorkflow(
            $textType,
            (int) $document->text_id,
            $text->institution_id ? (int) $text->institution_id : null,
            $text->circuit_id ? (int) $text->circuit_id : null,
        );
    }
}
