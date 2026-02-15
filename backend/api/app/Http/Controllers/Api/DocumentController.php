<?php

namespace App\Http\Controllers\Api;

use App\Models\Document;
use App\Http\Requests\DocumentRequest as Request;

class DocumentController extends BaseApiController
{
    public function index()
    {
        return $this->successResponse(Document::all());
    }

    public function show($id)
    {
        $item = Document::find($id);
        if (! $item) {
            return $this->errorResponse('Document not found', 404);
        }
        return $this->successResponse($item);
    }

    public function store(Request $request)
    {
        $data = $request->only((new Document)->getFillable());
        $item = Document::create($data);
        return $this->successResponse($item, 201);
    }

    public function update(Request $request, $id)
    {
        $item = Document::find($id);
        if (! $item) {
            return $this->errorResponse('Document not found', 404);
        }
        $item->update($request->only($item->getFillable()));
        return $this->successResponse($item);
    }

    public function destroy($id)
    {
        $item = Document::find($id);
        if (! $item) {
            return $this->errorResponse('Document not found', 404);
        }
        $item->delete();
        return $this->successResponse(null, 204);
    }
}
