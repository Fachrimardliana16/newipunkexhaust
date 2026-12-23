<div class="space-y-5">

    @php
        $jenisLabel = fn (?string $j): string => \App\Models\EmailLog::labelJenisUntuk($j);
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="part-no">Email delivery</p>
            <h1 class="mt-1 font-display text-2xl font-semibold">Email Log</h1>
            <p class="mt-1 max-w-2xl text-sm text-muted">
                Every order and notification email is recorded here. When sending fails — for example because the
                hosting account reached its daily limit — the reason and a suggested explanation for the customer
                appear below the entry.
            </p>
        </div>

        @can('hapusData', \App\Models\User::class)
            <button type="button" class="btn btn-outline text-danger"
                    wire:click="bersihkan"
                    wire:confirm="Delete all email log entries? This cannot be undone."
                    wire:loading.attr="disabled" wire:target="bersihkan">
                <x-ikon name="trash" :size="16" />
                <span wire:loading.remove wire:target="bersihkan">Clear log</span>
                <span wire:loading wire:target="bersihkan">Clearing…</span>
            </button>
        @endcan
    </div>

    @if (session('pesan-admin'))
        <div class="plate border-l-2 border-ok p-3 text-sm" role="status">{{ session('pesan-admin') }}</div>
    @endif

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="plate p-4">
            <div class="flex items-center justify-between">
                <p class="part-no">Failed email (7 days)</p>
                <x-ikon name="alert" :size="17" class="{{ $ringkas['gagal_7'] > 0 ? 'text-danger' : 'text-dim' }}" />
            </div>
            <p class="tech mt-3 text-xl font-medium lg:text-2xl {{ $ringkas['gagal_7'] > 0 ? 'text-danger' : '' }}">
                {{ number_format($ringkas['gagal_7']) }}
            </p>
        </div>
        <div class="plate p-4">
            <div class="flex items-center justify-between">
                <p class="part-no">Failed total</p>
                <x-ikon name="alert" :size="17" class="text-dim" />
            </div>
            <p class="tech mt-3 text-xl font-medium lg:text-2xl">{{ number_format($ringkas['gagal']) }}</p>
        </div>
        <div class="plate p-4">
            <div class="flex items-center justify-between">
                <p class="part-no">Sent</p>
                <x-ikon name="mail" :size="17" class="text-dim" />
            </div>
            <p class="tech mt-3 text-xl font-medium lg:text-2xl">{{ number_format($ringkas['terkirim']) }}</p>
        </div>
    </div>

    <div class="plate flex flex-wrap items-center gap-2 p-3">
        <span class="part-no">Status</span>
        @foreach ([
            'gagal' => 'Failed',
            'terkirim' => 'Sent',
            'mengirim' => 'Sending',
            'semua' => 'All',
        ] as $nilai => $label)
            <button type="button" wire:click="aturStatus('{{ $nilai }}')"
                    class="btn {{ $status === $nilai ? 'btn-primary' : 'btn-outline' }} btn-sm">
                {{ $label }}
            </button>
        @endforeach

        @if ($jenisList->isNotEmpty())
            <label class="ml-auto flex items-center gap-2 text-xs text-muted">
                <span class="part-no">Type</span>
                <select wire:model.live="jenis" class="field py-1.5 text-xs" aria-label="Filter email type">
                    <option value="semua">All types</option>
                    @foreach ($jenisList as $j)
                        <option value="{{ $j }}">{{ $jenisLabel($j) }}</option>
                    @endforeach
                </select>
            </label>
        @endif
    </div>

    <div class="plate overflow-hidden">
        @if ($daftar->isEmpty())
            <div class="p-8 text-center">
                <p class="font-semibold">No email logs match this filter.</p>
                <p class="mt-1 text-sm text-muted">
                    @if ($status === 'gagal')
                        No failed emails recorded. Switch to “Sent” or “All” to see delivered messages.
                    @else
                        Logs will appear here when the application sends email.
                    @endif
                </p>
            </div>
        @else
            <ul class="divide-y divide-line-soft">
                @foreach ($daftar as $log)
                    <li wire:key="email-log-{{ $log->id }}" class="p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="badge {{ $log->gagal() ? 'badge-danger' : ($log->status === 'terkirim' ? 'badge-ok' : 'badge-warn') }}">
                                        {{ $log->labelStatus() }}
                                    </span>
                                    <span class="text-sm font-medium">{{ $jenisLabel($log->jenis) }}</span>
                                    @if ($log->labelKejadian())
                                        <span class="text-xs text-muted">· {{ $log->labelKejadian() }}</span>
                                    @endif
                                    @if ($log->order)
                                        <a href="{{ route('admin.orders.show', $log->order->ulid) }}"
                                           wire:navigate class="tech text-xs text-accent hover:underline">
                                            {{ $log->order->order_number }}
                                        </a>
                                    @endif
                                </div>

                                <p class="mt-1.5 break-words text-sm">
                                    <span class="text-muted">To:</span>
                                    <span class="font-medium">{{ $log->penerima ?: '—' }}</span>
                                </p>
                                @if (filled($log->subjek))
                                    <p class="mt-0.5 break-words text-xs text-muted">Subject: {{ $log->subjek }}</p>
                                @endif
                            </div>

                            <div class="flex-none text-right text-xs text-dim">
                                <p class="tech">{{ $log->updated_at?->format('d M Y H:i') }}</p>
                                <p class="mt-0.5">Attempt {{ $log->percobaan }}</p>
                                @if ($log->terkirim_pada)
                                    <p class="mt-0.5 text-ok">Sent {{ $log->terkirim_pada->format('H:i') }}</p>
                                @endif
                            </div>
                        </div>

                        @if ($log->gagal())
                            <div class="mt-3 rounded-lg border border-danger/30 bg-danger/5 p-3">
                                <p class="text-sm font-semibold text-danger">{{ $log->labelSebab() }}</p>
                                <p class="mt-1 text-sm text-muted">{{ $log->saranSebab() }}</p>

                                @if ($log->galat)
                                    <details class="mt-2">
                                        <summary class="cursor-pointer text-xs font-medium text-muted hover:text-ink">
                                            Technical detail
                                        </summary>
                                        <pre class="mt-2 overflow-x-auto whitespace-pre-wrap break-words rounded bg-surface p-2 text-[length:var(--t-xs)] text-muted">{{ $log->galat }}</pre>
                                    </details>
                                @endif

                                @if ($log->pesanUntukPelanggan())
                                    <details class="mt-2">
                                        <summary class="cursor-pointer text-xs font-medium text-muted hover:text-ink">
                                            Suggested message for the customer
                                        </summary>
                                        <p class="mt-2 rounded bg-surface p-2 text-xs leading-relaxed text-muted">
                                            {{ $log->pesanUntukPelanggan() }}
                                        </p>
                                    </details>
                                @endif

                                @if ($log->order)
                                    <p class="mt-2 text-xs text-muted">
                                        After fixing the mail server, open the order and use
                                        <a href="{{ route('admin.orders.show', $log->order->ulid) }}" wire:navigate class="font-medium text-accent hover:underline">Resend notification</a>.
                                    </p>
                                @endif
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line-soft p-3">
                <p class="tech text-xs text-dim">
                    Showing {{ $daftar->firstItem() }}–{{ $daftar->lastItem() }} of {{ $daftar->total() }} emails
                </p>
                @if ($daftar->hasPages())
                    {{ $daftar->links() }}
                @endif
            </div>
        @endif
    </div>

    <p class="text-xs text-dim">
        Recipient addresses, subjects, and SMTP error details are stored encrypted. Email content is never stored
        here; only delivery metadata is kept so failed messages can be explained and resent.
    </p>
</div>
