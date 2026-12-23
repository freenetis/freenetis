<?php

declare(strict_types=1);

namespace App\Http\Requests\Contacts;

use App\Http\Forms\Contacts\ContactForm;
use App\Http\Requests\Concerns\ReadsForm;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class StoreContactRequest extends FormRequest
{
    use ReadsForm;

    public function authorize(): Response
    {
        return Gate::inspect('createContact', $this->subject());
    }

    public function form(): ContactForm
    {
        return ContactForm::of(new Contact, $this->subject());
    }

    private function subject(): User
    {
        $user = $this->route('user');

        return $user instanceof User ? $user : abort(404);
    }
}
