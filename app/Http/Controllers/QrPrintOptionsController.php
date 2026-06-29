<?php

namespace App\Http\Controllers;

use App\Enums\QrPrintTemplateType;
use App\Filament\Support\QrPrintOptionsFormSchema;
use App\Models\Asset;
use App\Models\Desk;
use App\Models\QrPrintTemplate;
use Illuminate\Contracts\View\View;

class QrPrintOptionsController extends Controller
{
    public function asset(Asset $asset): View
    {
        abort_unless(auth()->user()?->canRepairAssets(), 403);

        return $this->renderOptions(
            type: QrPrintTemplateType::Asset,
            title: 'ตั้งค่าก่อนพิมพ์ QR ครุภัณฑ์',
            subtitle: $asset->asset_code,
            printUrl: route('qr.print.asset', $asset),
        );
    }

    public function desk(Desk $desk): View
    {
        abort_unless(auth()->user()?->canRepairAssets(), 403);

        $desk->loadMissing('room.building');

        return $this->renderOptions(
            type: QrPrintTemplateType::Desk,
            title: 'ตั้งค่าก่อนพิมพ์ QR โต๊ะ',
            subtitle: $desk->displayLabel(),
            printUrl: route('qr.print.desk', $desk),
        );
    }

    private function renderOptions(
        QrPrintTemplateType $type,
        string $title,
        string $subtitle,
        string $printUrl,
    ): View {
        $defaults = QrPrintOptionsFormSchema::defaultFormState($type);

        return view('qr.print-options', [
            'title' => $title,
            'subtitle' => $subtitle,
            'printUrl' => $printUrl,
            'templates' => QrPrintTemplate::query()
                ->where('type', $type)
                ->orderByDesc('is_default')
                ->orderBy('name')
                ->get(),
            'defaults' => $defaults,
            'sheetPapers' => config('qr_print.sheet_papers', []),
            'sheetOrientations' => config('qr_print.sheet_orientations', []),
            'templateSheetDefaults' => QrPrintTemplate::query()
                ->where('type', $type)
                ->get()
                ->mapWithKeys(fn (QrPrintTemplate $template): array => [
                    $template->id => QrPrintOptionsFormSchema::sheetDefaultsFromTemplate($template),
                ])
                ->all(),
        ]);
    }
}
