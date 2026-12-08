<x-layouts.app :title="$group->displayTitle().' — Research Library'" :activeGroup="$group">
    <div class="mx-auto max-w-6xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-[#3B1E77]">United Research Inventory (RRL & Asset Vault)</h1>
                <p class="text-xs text-gray-600">{{ $group->displayTitle() }} • Active Citation Standard: <strong>{{ $group->citation_style }}</strong></p>
            </div>
            <div class="flex items-center gap-1.5 text-xs">
                <a href="{{ route('inventory.index', $group) }}" class="rounded-md px-2.5 py-1 font-semibold {{ !$filterType ? 'bg-[#43189E] text-white' : 'border border-gray-200 bg-white text-gray-700' }}">All</a>
                <a href="{{ route('inventory.index', [$group, 'type' => 'rrl_pdf']) }}" class="rounded-md px-2.5 py-1 font-semibold {{ $filterType === 'rrl_pdf' ? 'bg-[#43189E] text-white' : 'border border-gray-200 bg-white text-gray-700' }}">RRL PDFs</a>
                <a href="{{ route('inventory.index', [$group, 'type' => 'figure']) }}" class="rounded-md px-2.5 py-1 font-semibold {{ $filterType === 'figure' ? 'bg-[#43189E] text-white' : 'border border-gray-200 bg-white text-gray-700' }}">Figures & Diagrams</a>
                <a href="{{ route('inventory.index', [$group, 'type' => 'image']) }}" class="rounded-md px-2.5 py-1 font-semibold {{ $filterType === 'image' ? 'bg-[#43189E] text-white' : 'border border-gray-200 bg-white text-gray-700' }}">Images</a>
                <a href="{{ route('inventory.index', [$group, 'type' => 'media']) }}" class="rounded-md px-2.5 py-1 font-semibold {{ $filterType === 'media' ? 'bg-[#43189E] text-white' : 'border border-gray-200 bg-white text-gray-700' }}">Media</a>
            </div>
        </div>

        @if ($canUpload)
            <div class="rounded-lg border border-gray-200 bg-white p-4">
                <h2 class="mb-3 text-sm font-extrabold text-[#3B1E77]">Upload RRL Literature or Research Asset</h2>
                <form method="POST" action="{{ route('inventory.store', $group) }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-4">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700">Asset Category *</label>
                            <select name="type" id="inv-type-select" onchange="document.getElementById('rrl-fields').classList.toggle('hidden', this.value !== 'rrl_pdf')" class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs font-semibold">
                                <option value="rrl_pdf">RRL PDF / Scholarly Literature</option>
                                <option value="figure">Captioned Figure / Diagram</option>
                                <option value="image">Photograph / Field Image</option>
                                <option value="media">Audio / Video / Dataset Media</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-gray-700">Title *</label>
                            <input type="text" name="title" required placeholder="Article title or figure label..." class="w-full rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700">Attach File (PDF/Image/Media)</label>
                            <input type="file" name="asset_file" class="w-full rounded-md border border-gray-300 bg-gray-50 px-2 py-1 text-xs">
                        </div>
                    </div>

                    {{-- RRL Bibliographic Metadata --}}
                    <div id="rrl-fields" class="grid grid-cols-1 gap-2.5 rounded-md border border-purple-100 bg-[#F5F3FF] p-3 sm:grid-cols-4">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-[11px] font-bold text-[#3B1E77]">Author(s) * (e.g., Dela Cruz, J., & Santos, M.)</label>
                            <input type="text" name="authors" placeholder="Surname, F. M., & Coauthor, A. B." class="w-full rounded-md border border-purple-200 bg-white px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-bold text-[#3B1E77]">Publication Year *</label>
                            <input type="text" name="year" value="2025" class="w-full rounded-md border border-purple-200 bg-white px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-bold text-[#3B1E77]">Journal / Publisher</label>
                            <input type="text" name="journal" placeholder="Philippine Journal of Science" class="w-full rounded-md border border-purple-200 bg-white px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-bold text-[#3B1E77]">Volume</label>
                            <input type="text" name="volume" placeholder="154" class="w-full rounded-md border border-purple-200 bg-white px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-bold text-[#3B1E77]">Issue</label>
                            <input type="text" name="issue" placeholder="2" class="w-full rounded-md border border-purple-200 bg-white px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-bold text-[#3B1E77]">Pages</label>
                            <input type="text" name="pages" placeholder="112-128" class="w-full rounded-md border border-purple-200 bg-white px-2.5 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-bold text-[#3B1E77]">DOI or URL</label>
                            <input type="text" name="doi" placeholder="10.1016/j.marpol.2025.01" class="w-full rounded-md border border-purple-200 bg-white px-2.5 py-1.5 text-xs">
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <input type="text" name="figure_number" placeholder="Figure # (optional, e.g., Figure 1.1)" class="w-48 rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                        <input type="text" name="caption" placeholder="Caption or RRL key takeaway notes..." class="min-w-60 flex-1 rounded-md border border-gray-300 px-2.5 py-1.5 text-xs">
                        <button type="submit" class="cursor-pointer rounded-md bg-[#43189E] px-4 py-1.5 text-xs font-bold text-white hover:bg-[#351280]">
                            + Add to Vault
                        </button>
                    </div>
                </form>
            </div>
        @endif

        {{-- Vault Grid --}}
        <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2">
            @forelse ($items as $item)
                <div class="flex flex-col justify-between rounded-lg border border-gray-200 bg-white p-4">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="rounded-md bg-[#EDE9FE] px-2 py-0.5 text-[10px] font-extrabold text-[#43189E] uppercase">
                                {{ str_replace('_', ' ', $item->type) }}
                                @if ($item->figure_number) • {{ $item->figure_number }} @endif
                            </span>
                            <span class="text-[11px] text-gray-400">Uploaded by {{ $item->uploader->displayFirstName() }}</span>
                        </div>

                        <h3 class="mt-2 text-sm font-bold text-gray-900">{{ $item->title }}</h3>
                        @if ($item->caption)
                            <p class="mt-1 text-xs text-gray-600">{{ $item->caption }}</p>
                        @endif

                        @if ($item->type === 'rrl_pdf' && isset($compiledCitations[$item->id]))
                            <div class="mt-2.5 rounded-md border border-purple-100 bg-[#F5F3FF] p-2.5 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-[#3B1E77]">Inline ({{ $group->citation_style }}): <code>{{ $compiledCitations[$item->id]['inline'] }}</code></span>
                                    <button type="button" onclick="window.CaptainUI.copyText('{{ addslashes($compiledCitations[$item->id]['inline']) }}', this)" class="cursor-pointer rounded-sm bg-white px-2 py-0.5 text-[10px] font-bold text-[#43189E] shadow-2xs">Copy Cite</button>
                                </div>
                                <p class="mt-1 font-serif text-[11px] text-gray-700">{{ $compiledCitations[$item->id]['reference'] }}</p>
                            </div>
                        @endif
                    </div>

                    <div class="mt-3 flex items-center justify-between border-t border-gray-100 pt-2.5 text-xs">
                        @if ($item->file_path)
                            <a href="{{ $item->file_path }}" target="_blank" class="font-semibold text-[#6D28D9] hover:underline">Open Attached File ({{ $item->file_name }}) ↗</a>
                        @else
                            <span class="text-gray-400">Bibliographic / Metadata Record</span>
                        @endif

                        @if ($canUpload)
                            <form method="POST" action="{{ route('inventory.destroy', [$group, $item]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="cursor-pointer font-semibold text-rose-600 hover:underline">Remove</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-2 rounded-lg border border-dashed border-gray-300 bg-white p-8 text-center text-xs text-gray-500">
                    No inventory items in this category yet. Upload RRL PDFs or figures above to cite and embed them in your Paper Sheet.
                </div>
            @endforelse
        </div>
    </div>
</x-layouts.app>

