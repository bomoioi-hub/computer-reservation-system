<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Extensions\ExtensionRegistry;
use App\Domain\Support\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Module;

/** Module Manager: aktif/nonaktifkan modul. Modul Planned/Not Installed tidak dapat diaktifkan. */
class ModuleController extends Controller
{
    public function index(ExtensionRegistry $registry)
    {
        return view('admin.modules', [
            'modules' => Module::query()->orderByRaw("CASE type WHEN 'core' THEN 1 WHEN 'addon' THEN 2 ELSE 3 END")->orderBy('id')->get(),
            'extensions' => $registry->all(),
        ]);
    }

    public function toggle(Module $module)
    {
        if ($module->is_required) {
            return back()->with('error', 'Modul inti wajib tidak dapat dinonaktifkan.');
        }
        if ($module->status !== 'installed') {
            return back()->with('error', 'Modul berstatus '.$module->status.' belum dapat diaktifkan.');
        }
        $module->update(['is_enabled' => ! $module->is_enabled]);
        AuditLogger::log($module->is_enabled ? 'module.enabled' : 'module.disabled', $module);

        return back()->with('success', 'Modul '.$module->name.' '.($module->is_enabled ? 'diaktifkan' : 'dinonaktifkan').'.');
    }
}
