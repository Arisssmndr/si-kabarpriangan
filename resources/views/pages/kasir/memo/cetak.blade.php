@include('pages.partials.cetak_memo_word', [
    'memo'            => $memo,
    'fallbackBackUrl' => route('kasir.memo.history'),
])
