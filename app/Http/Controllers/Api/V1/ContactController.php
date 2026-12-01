<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexContactRequest;
use App\Http\Requests\Api\V1\StoreContactRequest;
use App\Http\Requests\Api\V1\UpdateContactRequest;
use App\Http\Resources\ContactResource;
use App\Models\Contact;
use App\Services\ContactService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ContactController extends Controller
{
    private const DEFAULT_PER_PAGE = 20;

    public function __construct(private ContactService $contactService) {}

    public function index(IndexContactRequest $request): AnonymousResourceCollection
    {
        $perPage = (int) ($request->validated('per_page') ?? self::DEFAULT_PER_PAGE);

        $contacts = Contact::with(['category', 'tags'])
            ->search($request->validated())
            ->latest()
            ->latest('id')
            ->paginate($perPage);

        return ContactResource::collection($contacts);
    }

    public function show(Contact $contact): ContactResource
    {
        return new ContactResource($contact->load(['category', 'tags']));
    }

    public function store(StoreContactRequest $request): JsonResponse
    {
        $contact = $this->contactService->create($request->validated());

        return (new ContactResource($contact->load(['category', 'tags'])))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateContactRequest $request, Contact $contact): ContactResource
    {
        $contact = $this->contactService->update($contact, $request->validated());

        return new ContactResource($contact->load(['category', 'tags']));
    }

    public function destroy(Contact $contact): JsonResponse
    {
        $contact->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}
