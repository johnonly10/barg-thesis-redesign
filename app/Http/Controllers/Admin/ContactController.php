<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReplyToContactRequest;
use App\Models\Contact;
use App\Services\Admin\ContactService;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function __construct(private ContactService $contacts) {}

    public function index(Request $request)
    {
        $contacts = $this->contacts->paginate($request->only(['search', 'sort_by', 'date_filter', 'start_date', 'end_date']));

        if ($request->ajax()) {
            return response()->json([
                'contacts' => view('admin.contacts.partials.cards', compact('contacts'))->render(),
                'pagination' => view('admin.contacts.partials.pagination', compact('contacts'))->render(),
            ]);
        }

        return view('admin.contacts.index', compact('contacts'));
    }

    public function destroy($id)
    {
        Contact::findOrFail($id)->delete();

        return redirect()->route('admin.contacts')->with('status', 'Contact has been deleted successfully!');
    }

    public function reply(ReplyToContactRequest $request)
    {
        $this->contacts->reply($request->contact(), $request->user(), $request->validated('replyMessage'));

        return redirect()->route('admin.contacts')->with('status', 'Reply sent successfully!');
    }
}
