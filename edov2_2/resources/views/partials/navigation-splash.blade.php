<div id="edo-navigation-splash"
     data-state="{{ $splash ? 'loading' : 'idle' }}"
     data-path="{{ $splash['path'] ?? '' }}"
     aria-hidden="true"
     @if (!$splash) hidden @endif>
    <div class="edo-splash-card">
        <div class="edo-splash-logo">
            <img src="/images/edo.png" alt="" width="24" height="48" />
        </div>
        <div class="edo-splash-label" data-splash-label>{{ $splash['label'] ?? '' }}</div>
        <div class="edo-splash-title" data-splash-title>{{ $splash['title'] ?? '' }}</div>
        <div class="edo-splash-status">
            <div class="edo-splash-track"><span></span></div>
            <div class="edo-splash-hint" data-splash-hint>{{ $splash['hint'] ?? '' }}</div>
        </div>
    </div>
</div>
@if ($splash)
    <script>
        (function () {
            var splash = document.getElementById('edo-navigation-splash');
            splash.dataset.startedAt = String(performance.now());
            setTimeout(function () {
                if (!splash.hasAttribute('data-managed')) splash.hidden = true;
            }, 30000);
        })();
    </script>
@endif
