{{-- Sumber tunggal font & warna untuk toko, halaman login, dan panel admin. --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800;900&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
    :root {
        --navy: #3B7092;     /* biru baja: menu, kartu aktif, pita */
        --navy-dk: #2D5A78;  /* hover */
        --leaf: #245270;     /* judul & teks biru */
        --gold: #8A5A1E;     /* label kecil, hover tautan */
        --gold-dk: #6E4615;
        --cta: #F4D35E;      /* tombol kuning */
        --cta-dk: #E9C342;
        --panel: #CFE5F0;    /* panel hero, lingkaran Populer, Matur Nuwun */
        --cream: #FFFFFF;    /* latar halaman */
        --surface: #EEF8FE;  /* kartu & kotak di atas latar putih */
        --footer: #E0F0F8;
        --ghost: #E5F2F8;    /* tulisan besar di bawah footer */
        --sun: #D6E9F0;      /* garis & permukaan lembut */
        --pastel: #FAE9D9;   /* banner */
        --butter: #FBF0C8;   /* banner kuning */
        --tile: #E5F0F6;     /* latar gambar produk */
        --badge: #F4D35E;    /* badge Laris, angka keranjang */
        --pin: #1152A4;
        --ink: #151B22;      /* teks */
    }
    body { font-family: 'Plus Jakarta Sans', sans-serif; color: var(--ink); }
    .font-display { font-family: 'Montserrat', sans-serif; }
    .bg-navy { background-color: var(--navy); }
    .text-navy, .hover\:text-navy:hover { color: var(--leaf); }
    .border-navy { border-color: var(--navy); }
    .text-gold, .hover\:text-gold:hover { color: var(--gold); }
    .bg-gold { background-color: var(--gold); }
    .border-gold, .hover\:border-gold:hover { border-color: var(--gold); }
    .bg-cream { background-color: var(--cream); }

    /* Skala judul — dipakai di semua halaman */
    .h-page, .h-section, .h-card, .h-bar { font-family: 'Montserrat', sans-serif; line-height: 1.15; }
    .h-page { font-size: clamp(1.75rem, 3vw, 2.25rem); font-weight: 900; text-transform: uppercase; letter-spacing: -.01em; }
    .h-section { font-size: clamp(1.5rem, 2.6vw, 2rem); font-weight: 900; text-transform: uppercase; }
    .h-card { font-size: 1.125rem; font-weight: 800; }
    .h-bar { font-size: clamp(1rem, 4.2vw, 1.25rem); font-weight: 900; text-transform: uppercase; }

    /* Tombol */
    .btn-primary, .btn-ghost, .btn-danger, .btn-auth, .btn-gold { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; padding: .7rem 1.6rem; border: 1.5px solid transparent; border-radius: 9999px; font-size: .9375rem; font-weight: 700; line-height: 1.3; text-align: center; transition: background-color .2s, box-shadow .2s, border-color .2s, color .2s; }
    .btn-primary, .btn-auth, .btn-gold { background: var(--cta); color: var(--ink); }
    .btn-primary:hover, .btn-auth:hover, .btn-gold:hover { background: var(--cta-dk); box-shadow: 0 10px 22px -8px rgba(214,170,40,.6); }
    .btn-auth { width: 100%; }
    .btn-accent { font-size: 1.2rem; box-shadow: 0 14px 28px -8px rgba(214,170,40,.55); }
    .btn-ghost { background: #fff; border-color: var(--sun); color: var(--leaf); }
    .btn-ghost:hover { border-color: var(--navy); background: var(--surface); }
    .btn-danger { background: #C43232; color: #fff; }
    .btn-danger:hover { background: #A32727; }
    .btn-xs { display: inline-flex; align-items: center; padding: .35rem .85rem; border: 1.5px solid var(--sun); border-radius: 9999px; background: #fff; color: var(--leaf); font-size: .8125rem; font-weight: 600; white-space: nowrap; }
    .btn-xs:hover { border-color: var(--navy); background: var(--surface); }
    .btn-xs-danger { color: #B42C2C; border-color: #F3CFCF; }
    .btn-xs-danger:hover { background: #FDF1F1; border-color: #C43232; }
    .btn-xs-solid { background: var(--navy); color: #fff; border-color: var(--navy); }
    .btn-xs-solid:hover { background: var(--navy-dk); }
</style>
