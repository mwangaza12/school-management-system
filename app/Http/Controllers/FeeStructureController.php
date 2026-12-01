<?php

namespace App\Http\Controllers;

use App\Models\FeeStructure;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class FeeStructureController extends Controller
{
    public function previewByTerm($term)
    {
        // Only valid terms are allowed; unknown terms return 404 instead of a confusing redirect.
        abort_unless(in_array($term, FeeStructure::TERMS, true), 404);

        $fees = FeeStructure::where('term', $term)->orderBy('name')->get();

        if ($fees->isEmpty()) {
            return redirect()->back()->with('error', 'No fees found for the selected term.');
        }

        $pdf = Pdf::loadView('pdf.fee_structure', compact('fees', 'term'));

        return $pdf->stream("fee_structure_{$term}.pdf");
    }
}

