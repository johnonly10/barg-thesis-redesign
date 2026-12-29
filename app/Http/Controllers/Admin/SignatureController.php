<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ArchivesRecords;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSignatureRequest;
use App\Http\Requests\Admin\UpdateSignatureRequest;
use App\Models\Signature;
use App\Services\Admin\SignatureService;
use Illuminate\Http\Request;

class SignatureController extends Controller
{
    use ArchivesRecords;

    protected function archivableModel(): string
    {
        return Signature::class;
    }

    protected function indexRoute(): string
    {
        return 'admin.signatures.index';
    }

    protected function archiveRoute(): string
    {
        return 'admin.signatures.archive';
    }

    public function __construct(private SignatureService $signatures) {}

    public function index(Request $request)
    {
        $signatures = $this->signatures->paginate($request->only(['search', 'category', 'report_type', 'status', 'sort_by']));

        if ($request->ajax()) {
            return response()->json([
                'signatures' => view('admin.signatures.partials.table', compact('signatures'))->render(),
                'mobile' => view('admin.signatures.partials.mobile', compact('signatures'))->render(),
                'pagination' => view('admin.signatures.partials.pagination', compact('signatures'))->render(),
                'count' => $signatures->total(),
            ]);
        }

        return view('admin.signatures.index', compact('signatures'));
    }

    public function create()
    {
        return view('admin.signatures.create');
    }

    public function store(StoreSignatureRequest $request)
    {
        $this->signatures->create($request->signatureData());

        return redirect()->route('admin.signatures.index')->with('success', 'Signature created successfully.');
    }

    public function edit(Signature $signature)
    {
        return view('admin.signatures.edit', compact('signature'));
    }

    public function update(UpdateSignatureRequest $request, Signature $signature)
    {
        $this->signatures->update($signature, $request->signatureData());

        return redirect()->route('admin.signatures.index')->with('success', 'Signature updated successfully');
    }

    public function archive(Request $request)
    {
        return view('admin.signatures.archive', [
            'signatures' => Signature::onlyTrashed()->search($request->input('search'))->latest('deleted_at')->paginate(10),
        ]);
    }
}
