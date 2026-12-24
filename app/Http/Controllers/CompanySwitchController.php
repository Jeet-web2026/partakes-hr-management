<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class CompanySwitchController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate(['company_id' => 'required']);

        $allowed = collect(session('company_information', []))->contains(
            fn($info) => (string) $info->organisation?->Orga_UIN === (string) $data['company_id']
        );

        abort_unless($allowed, 403);

        session(['selected_company_id' => $data['company_id']]);

        return back();
    }
}
