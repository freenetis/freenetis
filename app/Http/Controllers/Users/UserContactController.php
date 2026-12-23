<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Domain\Contacts\Actions\ChangeContact;
use App\Domain\Contacts\Actions\GiveContact;
use App\Domain\Contacts\Actions\TakeContact;
use App\Domain\Contacts\Queries\ContactHolders;
use App\Exceptions\Conflict;
use App\Http\Controllers\Controller;
use App\Http\Forms\Contacts\ContactForm;
use App\Http\Requests\Contacts\StoreContactRequest;
use App\Http\Requests\Contacts\UpdateContactRequest;
use App\Http\Resources\FormResource;
use App\Http\Tables\Users\UserContactTable;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** The contacts of a user, each of whom others may share. */
final class UserContactController extends Controller
{
    public function index(Request $request, User $user, #[CurrentUser] User $reader): AnonymousResourceCollection
    {
        $table = UserContactTable::for($reader, $user);

        return $table->answer($table->rows($user->contacts()->with(['contactType.translations', 'countries']), $request));
    }

    public function create(User $user): FormResource
    {
        return FormResource::make(ContactForm::of(new Contact, $user));
    }

    public function store(StoreContactRequest $request, User $user, GiveContact $give): JsonResponse
    {
        ['type' => $type, 'value' => $value, 'country' => $country, 'comment' => $comment, 'redirected' => $redirected]
            = $request->form()->read($request->values());
        $contact = $give->handle($user, $type, $value, $country, $comment, $redirected);

        return new JsonResponse(['data' => ['id' => $contact->id], 'meta' => ['message' => __('contacts.messages.added')]], 201);
    }

    public function edit(User $user, Contact $contact): FormResource
    {
        return FormResource::make(ContactForm::of($contact, $user));
    }

    public function update(UpdateContactRequest $request, User $user, Contact $contact, ChangeContact $change): JsonResponse
    {
        ['value' => $value, 'country' => $country, 'comment' => $comment, 'redirected' => $redirected]
            = $request->form()->read($request->values());
        $contact = $change->handle($user, $contact, $value, $country, $comment, $redirected);

        return new JsonResponse(['data' => ['id' => $contact->id], 'meta' => ['message' => __('contacts.messages.saved')]]);
    }

    public function destroy(User $user, Contact $contact, TakeContact $take, ContactHolders $holders): JsonResponse
    {
        if ($holders->isLast($user, $contact) && ! Gate::allows('deleteLast', $contact)) {
            throw new Conflict((string) __('contacts.messages.last'));
        }

        $take->handle($user, $contact);

        return new JsonResponse(['meta' => ['message' => __('contacts.messages.deleted')]]);
    }
}
