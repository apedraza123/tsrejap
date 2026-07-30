<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MailConfiguration;
use App\Services\MailConfigurationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class MailConfigurationController extends Controller
{
    /**
     * Muestra la configuración SMTP.
     */
    public function index()
    {
        $config = MailConfiguration::first() ?? new MailConfiguration([
            'description'      => 'Configuración Principal',
            'mailer'           => 'smtp',
            'port'             => 587,
            'encryption'       => 'tls',
            'timeout'          => 30,
            'max_retries'      => 3,
            'authentication'   => true,
            'is_enabled'       => true,
        ]);

        return view('admin.mail_configuration.index', compact('config'));
    }

    /**
     * Guarda la configuración SMTP.
     */
    public function update(Request $request)
    {
        $data = $request->validate([
            'description'      => 'nullable|string|max:255',

            'mailer'           => 'required|in:smtp,ses,mailgun,log',

            'host'             => 'required|string|max:255',

            'port'             => 'required|integer|between:1,65535',

            'username'         => 'nullable|string|max:255',

            'password'         => 'nullable|string',

            'encryption'       => 'nullable|in:tls,ssl',

            'timeout'          => 'required|integer|min:1|max:300',

            'max_retries'      => 'required|integer|min:0|max:10',

            'from_address'     => 'required|email|max:255',

            'from_name'        => 'required|string|max:255',

            'reply_to_address' => 'nullable|email|max:255',

            'reply_to_name'    => 'nullable|string|max:255',
        ]);

        // Checkboxes
        $data['authentication'] = $request->boolean('authentication');
        $data['is_enabled']     = $request->boolean('is_enabled');

        // Mantener la contraseña existente si el campo viene vacío
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $config = MailConfiguration::first() ?? new MailConfiguration();

        $config->fill($data);

        // Solo existe una configuración SMTP en esta versión
        $config->is_default = true;

        $config->save();

        return back()->with(
            'success',
            'Configuración de correo guardada correctamente.'
        );
    }

    /**
     * Envía un correo de prueba.
     */
    public function testConnection(
        Request $request,
        MailConfigurationService $mailService
    ) {
        $request->validate([
            'test_email' => 'required|email|max:255',
        ]);

        $config = MailConfiguration::current();

        if (!$config) {
            return back()->with(
                'error',
                'No existe una configuración SMTP habilitada para realizar la prueba.'
            );
        }

        try {

            $mailService->aplicarConfiguracion();

            Mail::raw(
                '¡Felicidades! La configuración SMTP del Sistema de Reserva de Fichas funciona correctamente.',
                function ($message) use ($request) {

                    $message->to($request->test_email)
                            ->subject('Prueba SMTP - Sistema de Reserva de Fichas');
                }
            );

            $config->update([
                'last_test_at'      => now(),
                'last_test_result'  => 'SUCCESS',
                'last_test_message' => 'Correo enviado correctamente.',
            ]);

            return back()->with(
                'success',
                'Correo de prueba enviado correctamente a ' . $request->test_email
            );

        } catch (\Throwable $e) {

            $config->update([
                'last_test_at'      => now(),
                'last_test_result'  => 'FAILED',
                'last_test_message' => $e->getMessage(),
            ]);

            return back()->with(
                'error',
                'No fue posible enviar el correo: ' . $e->getMessage()
            );
        }
    }
}