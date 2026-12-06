<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Http\Request;

class CustomerDocumentController
{
    public function index(Request $request)
    {
        $documents = Document::whereHas('order', fn ($q) => $q->where('user_id', $request->user()->id))->with('order')->latest('issued_at')->paginate(20);
        return view('customer.documents.index', compact('documents'));
    }
}
