<x-layouts.admin :title="'Ubah Link '.$link->name" activeTab="marketing-links" headerTitle="Ubah Link Tracking Ads" :backUrl="route('admin.customers.links.index')">
    <div class="max-w-2xl mx-auto">
        <div class="bg-white rounded-3xl border border-[#FED7AA] p-5 sm:p-6 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#E4E4E7]">
                <div>
                    <div class="text-sm text-[#18181B]">{{ $link->name }}</div>
                    <div class="text-xs font-mono text-[#71717A]">{{ $link->shortUrl() }}</div>
                </div>
                <button type="button"
                        onclick="window.copyRinciinLink && window.copyRinciinLink(@js($link->shortUrl()), this)"
                        class="h-8 px-3 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] text-xs cursor-pointer">
                    Salin Link
                </button>
            </div>

            <form method="POST"
                  action="{{ route('admin.customers.links.update', $link) }}"
                  data-swal-confirm="edit"
                  data-swal-title="Simpan Perubahan Link?"
                  data-swal-text="Perubahan pengaturan UTM, tujuan redirect, dan budget akan langsung berlaku."
                  class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label for="ed_name" class="block text-xs text-[#52525B]">Nama Campaign / Iklan</label>
                        <input id="ed_name" type="text" name="name" value="{{ old('name', $link->name) }}" required class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                    </div>

                    <div class="space-y-1">
                        <label for="ed_channel" class="block text-xs text-[#52525B]">Platform / Channel</label>
                        <select id="ed_channel" name="channel" required class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                            @foreach ($channels as $chKey => $chLabel)
                                <option value="{{ $chKey }}" {{ old('channel', $link->channel) === $chKey ? 'selected' : '' }}>{{ $chLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label for="ed_target" class="block text-xs text-[#52525B]">Tujuan Redirect</label>
                        <select id="ed_target" name="target_path" required class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                            @foreach ($targetPaths as $tpKey => $tpLabel)
                                <option value="{{ $tpKey }}" {{ old('target_path', $link->target_path) === $tpKey ? 'selected' : '' }}>{{ $tpLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label for="ed_budget" class="block text-xs text-[#52525B]">Budget Iklan (Rp)</label>
                        <input id="ed_budget" type="number" name="budget_idr" min="0" step="1000" value="{{ old('budget_idr', $link->budget_idr) }}" class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm tabular-nums">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label for="ed_utm_source" class="block text-xs text-[#52525B]">UTM Source</label>
                        <input id="ed_utm_source" type="text" name="utm_source" value="{{ old('utm_source', $link->utm_source) }}" required class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                    </div>

                    <div class="space-y-1">
                        <label for="ed_utm_medium" class="block text-xs text-[#52525B]">UTM Medium</label>
                        <input id="ed_utm_medium" type="text" name="utm_medium" value="{{ old('utm_medium', $link->utm_medium) }}" required class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label for="ed_utm_campaign" class="block text-xs text-[#52525B]">UTM Campaign</label>
                        <input id="ed_utm_campaign" type="text" name="utm_campaign" value="{{ old('utm_campaign', $link->utm_campaign) }}" required class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                    </div>

                    <div class="space-y-1">
                        <label for="ed_utm_content" class="block text-xs text-[#52525B]">UTM Content (Opsional)</label>
                        <input id="ed_utm_content" type="text" name="utm_content" value="{{ old('utm_content', $link->utm_content) }}" class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                    </div>
                </div>

                <div class="space-y-1">
                    <label for="ed_notes" class="block text-xs text-[#52525B]">Catatan Kreatif / Target Audiens</label>
                    <input id="ed_notes" type="text" name="notes" value="{{ old('notes', $link->notes) }}" class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                </div>

                <input type="hidden" name="is_active" value="0">
                <label class="flex items-center gap-2 text-xs text-[#52525B] cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $link->is_active) ? 'checked' : '' }} class="rounded text-[#EA580C]">
                    <span>Link aktif menerima klik &amp; redirect</span>
                </label>

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm cursor-pointer transition">
                    Simpan Perubahan Link
                </button>
            </form>
        </div>
    </div>
</x-layouts.admin>
