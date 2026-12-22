<div class="social-links" aria-label="Follow KryptoExtract">
    @foreach ($socialLinks as $network => $url)
        <a class="social-icon social-{{ $network }}" href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $siteName }} on {{ $network === 'x' ? 'X' : ucfirst($network) }} (opens in a new tab)" title="{{ $network === 'x' ? 'X' : ucfirst($network) }}">
            @if ($network === 'x')
                <svg viewBox="0 0 24 24" aria-hidden="true" fill="currentColor"><path d="M18.9 2H22l-6.8 7.8L23.2 22h-6.3l-4.9-7.4L5.5 22H2.4l7.3-8.4L1.9 2h6.4l4.5 6.8L18.9 2Zm-1.1 18h1.7L7.3 3.9H5.5L17.8 20Z"/></svg>
            @elseif ($network === 'instagram')
                <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>
            @elseif ($network === 'facebook')
                <svg viewBox="0 0 24 24" aria-hidden="true" fill="currentColor"><path d="M13.5 22v-8.8h3l.45-3.4H13.5V7.65c0-.99.28-1.65 1.71-1.65H17V2.97A22 22 0 0 0 14.4 2c-2.57 0-4.34 1.57-4.34 4.46V9.8H7.15v3.4h2.91V22h3.44Z"/></svg>
            @else
                <svg viewBox="0 0 24 24" aria-hidden="true" fill="currentColor"><path d="M5.2 3a2.1 2.1 0 1 0 0 4.2 2.1 2.1 0 0 0 0-4.2ZM3.4 8.7H7V21H3.4V8.7Zm5.8 0h3.45v1.68h.05c.48-.91 1.66-1.87 3.41-1.87 3.64 0 4.31 2.39 4.31 5.5V21h-3.6v-6.2c0-1.48-.03-3.38-2.06-3.38-2.07 0-2.39 1.61-2.39 3.28V21h-3.6V8.7Z"/></svg>
            @endif
        </a>
    @endforeach
</div>
