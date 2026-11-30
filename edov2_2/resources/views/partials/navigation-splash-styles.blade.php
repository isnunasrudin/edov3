{{-- Inline agar akses URL langsung bisa menampilkan splash sebelum modul tujuan dimuat. --}}
<style>
    #edo-navigation-splash[hidden] { display: none; }
    #edo-navigation-splash:not([hidden]) ~ #nprogress { visibility: hidden; }
    #edo-navigation-splash {
        position: fixed;
        inset: 0;
        z-index: 100;
        box-sizing: border-box;
        display: grid;
        place-items: center;
        padding: 1.25rem 1rem;
        background: radial-gradient(ellipse at 50% 43%, #0b2a5e, #050d1f 72%);
        color: #fff;
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
        opacity: 1;
        transition: opacity 260ms ease-in-out;
    }
    #edo-navigation-splash[data-state="closing"] { opacity: 0; pointer-events: none; }
    .edo-splash-card {
        box-sizing: border-box;
        width: min(100%, 20rem);
        padding: clamp(1.25rem, 5vw, 2rem);
        border: 1px solid rgb(255 255 255 / 0.15);
        border-radius: 1.75rem;
        background: rgb(255 255 255 / 0.06);
        box-shadow: 0 24px 72px -28px rgb(0 0 0 / 0.58), inset 0 1px 0 rgb(255 255 255 / 0.08);
        text-align: center;
        animation: edo-splash-in 420ms cubic-bezier(0.16, 1, 0.3, 1) both;
    }
    .edo-splash-logo {
        display: grid;
        place-items: center;
        width: 4.25rem;
        height: 4.25rem;
        margin-inline: auto;
        border-radius: 1.25rem;
        background: #fff;
        box-shadow: 0 8px 16px rgb(0 0 0 / 0.16);
    }
    .edo-splash-logo img { display: block; width: 1.5rem; height: 3rem; object-fit: contain; }
    .edo-splash-label {
        margin-top: 1.25rem;
        color: rgb(255 255 255 / 0.72);
        font-size: 0.625rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.22em;
    }
    .edo-splash-title {
        margin-top: 0.375rem;
        font-size: clamp(1.375rem, 4vw, 1.75rem);
        font-weight: 600;
        line-height: 1.2;
        letter-spacing: -0.025em;
        text-wrap: balance;
    }
    .edo-splash-status { width: min(100%, 9rem); margin: 1.5rem auto 0; }
    .edo-splash-track { height: 0.375rem; overflow: hidden; border-radius: 99px; background: rgb(255 255 255 / 0.15); }
    .edo-splash-track span {
        display: block;
        width: 40%;
        height: 100%;
        border-radius: inherit;
        background: linear-gradient(90deg, rgb(96 165 250 / 0.3), #bfdbfe 65%, #93c5fd);
        animation: edo-splash-sweep 1s linear infinite;
    }
    .edo-splash-hint { margin-top: 0.625rem; color: rgb(255 255 255 / 0.68); font-size: 0.6875rem; }
    @keyframes edo-splash-in {
        from { opacity: 0; transform: translateY(8px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes edo-splash-sweep {
        from { transform: translateX(-100%); }
        to { transform: translateX(250%); }
    }
    @media print { #edo-navigation-splash { display: none; } }
</style>
