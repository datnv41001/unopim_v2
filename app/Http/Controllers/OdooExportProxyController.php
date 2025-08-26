<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class OdooExportProxyController extends Controller
{
    public function bulkExport(Request $request)
    {
        $value = $request->input('mass_action_option') ?? $request->input('value');

        if ($value == 17) {
            return app(OdooExportController17::class)->bulkExport($request);
        } elseif ($value == 18) {
            return app(OdooExportController18::class)->bulkExport($request);
        }

        // Nếu là Odoo 15 (value là server key)
        $odoo15Servers = array_keys(config('odoo.odoo15_servers', []));
        if (in_array($value, $odoo15Servers)) {
            // Truyền key server vào request cho controller 15
            $request->merge(['v15' => $value]);
            return app(OdooExportController15::class)->bulkExport($request);
        }

        // Nếu không khớp, trả về lỗi
        return response()->json(['message' => 'Version không hợp lệ!'], 400);
    }
}
