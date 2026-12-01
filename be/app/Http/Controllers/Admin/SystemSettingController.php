<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSystemSettingRequest;
use App\Models\SystemSetting;
use App\Services\SystemSettingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SystemSettingController extends Controller
{
    private const TEXT_FIELDS = [
        'midtrans_environment',
        'midtrans_client_key',
        'midtrans_server_key',
        'midtrans_merchant_id',
        'qris_merchant_name',
        'qris_instructions',
        'transfer_bank_name',
        'transfer_account_number',
        'transfer_account_holder',
        'transfer_admin_whatsapp',
        'transfer_instructions',
        'proof_max_kb',
        'payment_expiry_minutes',
    ];

    public function index()
    {
        return view('pages.system-setting.index', [
            'title' => 'Pengaturan Sistem',
            'setting' => SystemSetting::singleton(),
        ]);
    }

    public function update(UpdateSystemSettingRequest $request)
    {
        DB::beginTransaction();

        try {
            $setting = SystemSetting::singleton();
            $data = $request->only(self::TEXT_FIELDS);

            if (blank($request->input('midtrans_server_key'))) {
                unset($data['midtrans_server_key']);
            }

            $data['midtrans_enabled'] = $request->boolean('midtrans_enabled');
            $data['qris_enabled'] = $request->boolean('qris_enabled');
            $data['transfer_enabled'] = $request->boolean('transfer_enabled');

            if ($request->hasFile('qris_image')) {
                $this->deleteQrisImage($setting);
                $data['qris_image_path'] = $request->file('qris_image')->store('payment-settings/qris', 'public');
            } elseif ($request->boolean('remove_qris_image')) {
                $this->deleteQrisImage($setting);
                $data['qris_image_path'] = null;
            }

            $setting->update($data);
            DB::commit();

            SystemSettingService::apply();

            return redirect()->route('system-setting.index')->with('success', 'Pengaturan sistem berhasil disimpan.');
        } catch (Throwable $th) {
            DB::rollBack();

            return redirect()->back()->withInput()->with('error', $this->safeErrorMessage($th));
        }
    }

    private function deleteQrisImage(SystemSetting $setting): void
    {
        if ($setting->qris_image_path && Storage::disk('public')->exists($setting->qris_image_path)) {
            Storage::disk('public')->delete($setting->qris_image_path);
        }
    }
}
