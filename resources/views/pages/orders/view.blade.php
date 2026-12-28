@extends('layouts.app')

@section('title', __('Pesanan :no', ['no' => $order->order_number]))

@section('main')
<section class="section">
    <x-page-header :title="$order->order_number"
        :subtitle="formatDate($order->transaction_time, 'l, d F Y · H:i')"
        :breadcrumbs="[['label' => __('Pesanan'), 'url' => route('order.index')], ['label' => $order->order_number]]">
        <x-slot:actions>
            <x-order-status-badge :status="$order->status" class="fs-6 align-self-center" />
            <x-button :href="route('order.receipt', $order)" target="_blank" variant="outline-secondary" icon="print">{{ __('Cetak Struk') }}</x-button>
            <x-button :href="route('order.invoice-pdf', $order)" variant="outline-secondary" icon="file-pdf">{{ __('Invoice PDF') }}</x-button>
            @can('refund', $order)
                <x-button type="button" variant="warning" icon="undo" data-bs-toggle="modal" data-bs-target="#refundModal">{{ __('Refund') }}</x-button>
            @endcan
            @can('delete', $order)
                <x-button type="button" variant="outline-danger" icon="trash" class="confirm-delete"
                    data-action="{{ route('order.destroy', $order) }}"
                    data-title="{{ __('Hapus pesanan :no?', ['no' => $order->order_number]) }}"
                    data-text="{{ __('Stok produk akan dikembalikan. Aksi ini tidak bisa dibatalkan.') }}">{{ __('messages.delete') }}</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($order->status === App\Models\Order::STATUS_REFUNDED)
        <div class="alert alert-info">
            <i class="fas fa-undo me-1"></i>
            {{ __('Direfund :amount pada :date oleh :by.', [
                'amount' => rupiah($order->refund_amount),
                'date' => formatDate($order->refunded_at),
                'by' => $order->refundedBy->name ?? '—',
            ]) }}
            @if ($order->refund_reason) {{ __('Alasan') }}: {{ $order->refund_reason }}. @endif
            @if ($order->refund_note) <div class="small">{{ $order->refund_note }}</div> @endif
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <x-card :title="__('Item Pesanan')" :subtitle="__(':n produk', ['n' => $orderItems->count()])" noPadding>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="text-uppercase small text-muted">
                            <tr>
                                <th class="ps-3">{{ __('Produk') }}</th>
                                <th class="text-end">{{ __('Harga') }}</th>
                                <th class="text-center">{{ __('Qty') }}</th>
                                <th class="text-end pe-3">{{ __('Subtotal') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orderItems as $it)
                                <tr>
                                    <td class="ps-3">
                                        <div class="d-flex align-items-center">
                                            @if ($it->product?->image)
                                                <img src="{{ $it->product->image_url }}" alt="" class="product-thumb me-2" style="width:40px;height:40px">
                                            @else
                                                <div class="product-thumb product-thumb-empty me-2" style="width:40px;height:40px"><i class="fas fa-image"></i></div>
                                            @endif
                                            <div>
                                                <div class="fw-semibold">{{ $it->product?->name ?? __('[produk dihapus]') }}</div>
                                                <div class="small text-muted">#{{ $it->product_id }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    {{-- Harga satuan saat transaksi (bukan harga produk sekarang) --}}
                                    <td class="text-end text-nowrap">{{ rupiah($it->quantity ? $it->total_price / $it->quantity : 0) }}</td>
                                    <td class="text-center">{{ $it->quantity }}</td>
                                    <td class="text-end fw-medium pe-3 text-nowrap">{{ rupiah($it->total_price) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
            @if ($order->notes)
                <x-card :title="__('Catatan')">
                    <p class="mb-0 text-muted">{{ $order->notes }}</p>
                </x-card>
            @endif
        </div>

        <div class="col-lg-4">
            <x-card :title="__('Ringkasan')">
                <dl class="row mb-0 summary-list">
                    <dt class="col-6">{{ __('Subtotal') }}</dt><dd class="col-6 text-end">{{ rupiah($order->subtotal) }}</dd>
                    @if ($order->discount > 0)
                        <dt class="col-6">{{ __('Diskon') }} @if ($order->promo)<span class="small">({{ $order->promo->code ?? $order->promo->name }})</span>@endif</dt>
                        <dd class="col-6 text-end text-danger">-{{ rupiah($order->discount) }}</dd>
                    @endif
                    @forelse ($order->taxes as $t)
                        <dt class="col-6">{{ $t->pivot->name }}</dt><dd class="col-6 text-end">{{ rupiah($t->pivot->amount) }}</dd>
                    @empty
                        @if ($order->tax > 0)
                            <dt class="col-6">{{ __('Pajak') }}</dt><dd class="col-6 text-end">{{ rupiah($order->tax) }}</dd>
                        @endif
                    @endforelse
                    <dt class="col-6 fw-bold border-top pt-2 mt-1 text-body">{{ __('Total') }}</dt>
                    <dd class="col-6 text-end fw-bold border-top pt-2 mt-1 h5 mb-0">{{ rupiah($order->total_price) }}</dd>
                </dl>
                <hr>
                <dl class="row mb-0 summary-list">
                    <dt class="col-6">{{ __('Pembayaran') }}</dt><dd class="col-6 text-end">{{ __($order->paymentLabel()) }}</dd>
                    @if ($order->amount_paid > 0)
                        <dt class="col-6">{{ __('Dibayar') }}</dt><dd class="col-6 text-end">{{ rupiah($order->amount_paid) }}</dd>
                        <dt class="col-6">{{ __('Kembalian') }}</dt><dd class="col-6 text-end mb-0">{{ rupiah($order->change_amount) }}</dd>
                    @endif
                </dl>
            </x-card>

            <x-card :title="__('Info')">
                <dl class="row mb-0 summary-list">
                    <dt class="col-5">{{ __('Kasir') }}</dt><dd class="col-7">{{ $order->kasir->name ?? '—' }}</dd>
                    <dt class="col-5">{{ __('Pelanggan') }}</dt><dd class="col-7">{{ $order->customer_name ?: '—' }}</dd>
                    <dt class="col-5">{{ __('Total Item') }}</dt><dd class="col-7">{{ $order->total_item }}</dd>
                    @if ($order->cash_session_id && Route::has('cash-session.show'))
                        <dt class="col-5">{{ __('Shift') }}</dt>
                        <dd class="col-7 mb-0"><a href="{{ route('cash-session.show', $order->cash_session_id) }}">#{{ $order->cash_session_id }}</a></dd>
                    @endif
                </dl>
            </x-card>
        </div>
    </div>
</section>
@can('refund', $order)
    <x-modal id="refundModal" :title="__('Refund :no', ['no' => $order->order_number])">
        <form action="{{ route('order.refund', $order) }}" method="POST" id="refund-form"
              data-confirm="{{ __('Refund pesanan ini?') }}" data-confirm-text="{{ __('Status menjadi Refund, stok produk dikembalikan. Tidak bisa dibatalkan.') }}"
              data-confirm-button="{{ __('Ya, refund') }}" data-confirm-color="#F59E0B">
            @csrf
            <div class="alert alert-warning small">
                {{ __('Dana yang dikembalikan ke pelanggan') }}: <strong>{{ rupiah($order->total_price) }}</strong> ({{ __($order->paymentLabel()) }})
            </div>
            <x-form-select name="reason" :label="__('Alasan')" required :placeholder="__('Pilih alasan')"
                :options="collect(['Barang rusak', 'Salah pesanan', 'Pelanggan batal', 'Salah input kasir', 'Lainnya'])->mapWithKeys(fn ($r) => [$r => __($r)])" />
            <x-form-textarea name="note" :label="__('Catatan')" rows="2" maxlength="500" />
        </form>
        <x-slot:footer>
            <x-button type="button" variant="light" data-bs-dismiss="modal">{{ __('messages.cancel') }}</x-button>
            <x-button form="refund-form" variant="warning" icon="undo">{{ __('Proses Refund') }}</x-button>
        </x-slot:footer>
    </x-modal>
@endcan
@endsection

@push('scripts')
    @if ($errors->hasAny(['reason', 'note']))
        <script>document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance('#refundModal').show());</script>
    @endif
@endpush

