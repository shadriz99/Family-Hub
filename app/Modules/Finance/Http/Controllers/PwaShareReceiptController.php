<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Finance\Services\ReceiptOcrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Throwable;

final class PwaShareReceiptController extends Controller
{
    public function handle(Request $request, ReceiptOcrService $ocrService): RedirectResponse
    {
        $request->validate([
            'receipt' => ['nullable', 'image', 'max:15360'],
            'title' => ['nullable', 'string', 'max:200'],
            'text' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var UploadedFile|null $file */
        $file = $request->file('receipt');
        $sharedText = trim((string) ($request->input('text') ?: $request->input('title') ?: ''));

        if ($file !== null && $file->isValid()) {
            try {
                $result = $ocrService->scan($file->getRealPath());

                session()->flash('pwa_shared_receipt', [
                    'payee' => $result['payee'],
                    'amount' => $result['amount'],
                    'occurred_on' => $result['occurred_on']?->toDateString(),
                    'confidence' => $result['confidence'],
                    'note' => $sharedText !== '' ? $sharedText : null,
                ]);
            } catch (Throwable $e) {
                session()->flash('pwa_shared_receipt', [
                    'error' => 'Gagal memindai struk yang dibagikan: ' . $e->getMessage(),
                ]);
            }
        } elseif ($sharedText !== '') {
            session()->flash('pwa_shared_receipt', [
                'payee' => mb_substr($sharedText, 0, 100),
                'amount' => null,
                'occurred_on' => null,
                'confidence' => 0.0,
                'note' => $sharedText,
            ]);
        }

        return redirect()->to('/finance/transactions/create?type=expense', 303);
    }
}
