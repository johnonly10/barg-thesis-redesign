<?php

namespace App\Http\Requests\Admin;

use App\Models\Contact;
use Illuminate\Auth\Access\Response;

class ReplyToContactRequest extends AdminRequest
{
    private ?Contact $contact = null;

    public function contact(): Contact
    {
        return $this->contact ??= Contact::findOrFail($this->route('id'));
    }

    /**
     * Directors can read the messages, only admins can answer them.
     */
    public function authorize(): bool|Response
    {
        $this->contact();

        return $this->user()->isAdmin() ? true : Response::deny('Only admins can reply to contacts.');
    }

    public function rules(): array
    {
        return ['replyMessage' => 'required|string|max:5000'];
    }
}
