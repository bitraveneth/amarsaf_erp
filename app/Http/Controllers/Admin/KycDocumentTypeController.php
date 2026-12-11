<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KycDocumentType;
use Illuminate\Http\Request;

class KycDocumentTypeController extends Controller
{
    public function index()
    {
        return redirect()->route('admin.agent-master.index')->withFragment('kyc');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:kyc_document_types,name',
        ]);

        KycDocumentType::create([
            'name' => trim($data['name']),
            'sort_order' => (int) (KycDocumentType::max('sort_order') + 10),
        ]);

        return redirect()->route('admin.agent-master.index')->withFragment('kyc')->with('status', 'KYC document type added.');
    }

    public function destroy(KycDocumentType $kycDocumentType)
    {
        $used = $kycDocumentType->usageCount();
        if ($used > 0) {
            return redirect()
                ->route('admin.agent-master.index')
                ->withFragment('kyc')
                ->with('error', $kycDocumentType->name.' is used on '.$used.' agent'.($used === 1 ? '' : 's').' and cannot be deleted.');
        }

        $kycDocumentType->delete();

        return redirect()->route('admin.agent-master.index')->withFragment('kyc')->with('status', 'KYC document type deleted.');
    }
}
