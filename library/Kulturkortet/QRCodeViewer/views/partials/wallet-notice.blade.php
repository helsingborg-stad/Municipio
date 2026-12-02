@if ($walletError !== null)
    <p role="alert" lang="{{ $walletLang }}" data-kulturkortet-wallet-notice="{{ $walletNoticeQueryVar }}">
        {{ $walletError }}
    </p>
@endif
