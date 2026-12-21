<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppConfig;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ChannelSettingsController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'channel_email_enabled' => ['required', 'in:true,false'],
            'channel_whatsapp_enabled' => ['required', 'in:true,false'],
            'channel_sms_enabled' => ['required', 'in:true,false'],
            'channel_whatsapp_charge' => ['required', 'integer', 'min:0'],
            'channel_sms_charge' => ['required', 'integer', 'min:0'],
        ]);

        foreach ($data as $key => $value) {
            AppConfig::updateOrCreate(['key' => $key], ['value' => $value, 'type' => is_numeric($value) ? 'integer' : 'string']);
        }

        return back()->with('status', 'Invitation channel settings & charges updated successfully.');
    }
}
