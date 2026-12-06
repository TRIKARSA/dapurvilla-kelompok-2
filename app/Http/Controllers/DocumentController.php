<?php
namespace App\Http\Controllers;

use App\Models\Document;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DocumentController
{
    public function __invoke(Request $request, Document $document, string $format)
    {
        Gate::authorize('view', $document);
        $view = view('document',['doc'=>$document,'s'=>$document->snapshot,'format'=>$format]);
        if ($format !== 'pdf') {
            return response($view->render())->header('Cache-Control','private, no-store');
        }
        $options = new Options();
        $options->set('chroot', public_path());
        $pdf = new Dompdf($options);
        $pdf->loadHtml($view->render(),'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();
        return response($pdf->output(),200,['Content-Type'=>'application/pdf',
            'Content-Disposition'=>'attachment; filename="dapurvilla-'.$document->id.'.pdf"',
            'Cache-Control'=>'private, no-store']);
    }
}
