<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OtpAuditoria;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OtpAuditoriaController extends Controller
{
    /**
     * Consulta de auditoría OTP.
     *
     * Solo lectura.
     */
    public function index(Request $request): View
    {
        $query = OtpAuditoria::with([
            'preReserva'
        ])
        ->orderByDesc('created_at');

        // Buscar por resultado
        if ($request->filled('resultado')) {
            $query->where('resultado', $request->resultado);
        }

        // Buscar por fecha
        if ($request->filled('fecha')) {
            $query->whereDate('created_at', $request->fecha);
        }

        $auditorias = $query
            ->paginate(20)
            ->withQueryString();

        return view('admin.otp_auditoria.index', compact('auditorias'));
    }
}