<div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-3 border-b border-line">
    <div class="flex gap-6 flex gap-6 overflow-x-auto overflow-y-hidden">
        <template x-for="tab in tabs" :key="tab.key">
            <button type="button" @click="pilihTab(tab.key)"
                    :class="filter === tab.key ? 'border-ink text-ink' : 'border-transparent text-muted hover:text-ink'"
                    class="-mb-px pb-3 text-sm font-semibold border-b-2 whitespace-nowrap">
                <span x-text="tab.label"></span>
                <span class="ml-1 font-normal tabular-nums" x-text="data.ringkasan[tab.key]"></span>
            </button>
        </template>
    </div>
    <input type="search" x-model="q" @input.debounce.300ms="muat()" aria-label="Cari pasien" placeholder="Cari nama atau No. RM"
           class="mb-2 w-full sm:w-60 px-3 py-1.5 rounded border border-line text-sm placeholder:text-muted/70">
</div>