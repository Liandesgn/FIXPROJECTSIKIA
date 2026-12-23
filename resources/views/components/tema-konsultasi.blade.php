<style>
    /* Warna: pink (utama) + analogus muda, hijau (komplementer) hanya untuk status Online */
    .kia-tema + div { background:#FFF7FA; padding:clamp(.75rem,3vw,1.75rem); }
    .kia-tema + div > div:first-child,
    .kia-tema + div > .w-full,
    .kia-tema + div > .grid { width:100%; max-width:65rem; margin-inline:auto; }

    /* Hirarki */
    .kia-tema + div h1 { color:#542D3D; font-size:clamp(1.25rem,2.5vw,1.75rem); }
    .kia-tema + div h2 { color:#542D3D; font-size:.95rem; }
    .kia-tema + div [class*="text-[9px]"],
    .kia-tema + div [class*="text-[10px]"] { font-size:.75rem; line-height:1.4; }

    /* Kesatuan: kartu dan garis */
    .kia-tema + div .rounded-xl.border-gray-200 { border-color:#F1D5E0; box-shadow:0 4px 16px rgb(201 81 126 / .08); }
    .kia-tema + div .border-b,
    .kia-tema + div .border-t { border-color:#F1D5E0; }
    .kia-tema + div div.rounded-full.bg-gray-200 { background:#FCE7F0; color:#C9517E; }
    .kia-tema + div span.bg-gray-200 { background:#FCE7F0; color:#8F3157; }

    /* Area chat */
    .kia-tema + div #area-chat,
    .kia-tema + div #area-pesan,
    .kia-tema + div #area-riwayat { background:#FFFBFC; }
    .kia-tema + div #area-pesan { height:clamp(18rem,60dvh,36rem); }
    .kia-tema + div #area-chat { min-height:0; }

    /* Kontras: pesan sendiri pink, pesan lawan putih */
    .kia-tema + div .justify-end .rounded-br-sm,
    .kia-tema + div .justify-end .rounded-tr-sm { background:#B8436F; border-color:#B8436F; }
    .kia-tema + div .justify-end .rounded-br-sm :is(p,span),
    .kia-tema + div .justify-end .rounded-tr-sm p { color:#fff; }
    .kia-tema + div .justify-end .rounded-br-sm span.text-blue-500 { color:#BFE9FF; }
    .kia-tema + div .justify-start .rounded-bl-sm,
    .kia-tema + div .justify-start .rounded-tl-sm { background:#fff; border:1px solid #F1D5E0; }
    .kia-tema + div [class*="max-w-[340px]"] { background:#FFF7FA; border-color:#E99AB7; color:#542D3D; }

    /* Penekanan: tombol aksi */
    .kia-tema + div button[type="submit"]:not(:disabled),
    .kia-tema + div a.bg-gray-300 { background:#C9517E; color:#fff; }
    .kia-tema + div button[type="submit"]:not(:disabled):hover,
    .kia-tema + div a.bg-gray-300:hover { background:#A93D67; }
    .kia-tema + div a.bg-gray-200,
    .kia-tema + div a.border-gray-300 { background:#FCE7F0; border-color:#E99AB7; color:#8F3157; }
</style>

<style>
    /* HP/tablet bidan: daftar nama -> klik -> langsung ruang chat */
    @media (max-width: 1023px) {
        .kia-tema + div:has(#area-chat) > div:first-child,
        .kia-tema + div > .grid:has(#area-chat) > div:first-child,
        .kia-tema + div > .grid:has(#daftar-konsultasi):not(:has(#area-chat)) > div:nth-child(2) { display:none; }

        .kia-tema + div > .grid > div:has(#area-chat) { height:min(calc(100dvh - 5rem), 42rem); min-height:28rem; }
    }
    @media (min-width: 1024px) {
        .kia-tema + div > .grid > div:has(#area-chat) { height:42rem; }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const header = document.getElementById('area-chat')?.previousElementSibling;

    if (!header || header.querySelector('[aria-label="Kembali ke daftar Ibu"]')) return;

    const kembali = document.createElement('a');
    kembali.href = @json(url('bidan/konsultasi'));
    kembali.className = 'shrink-0 px-1 text-xl text-[#C9517E] lg:hidden';
    kembali.setAttribute('aria-label', 'Kembali ke daftar Ibu');
    kembali.textContent = '←';

    header.prepend(kembali);
});
</script>

<style>
    /* Samakan posisi judul dan lebar dengan halaman lain (mis. Edukasi) */
    .kia-tema + div { padding:0; background:transparent; min-height:0; }
    .kia-tema + div > div:first-child,
    .kia-tema + div > .w-full,
    .kia-tema + div > .grid { max-width:100%; margin-inline:0; }
    .kia-tema + div h1 { font-size:clamp(1.5rem,2.5vw,1.875rem); line-height:1.2; }
    .kia-tema + div > div:first-child p { font-size:.875rem; font-weight:500; }

    /* Laptop: kartu pas setinggi layar, daftar nama bisa digulir */
    @media (min-width: 1024px) {
        .kia-tema + div > .grid:has(#daftar-konsultasi) {
            height:calc(clamp(18rem,60dvh,36rem) + 8rem); min-height:0; grid-template-rows:minmax(0,1fr);
        }
        .kia-tema + div > .grid:has(#daftar-konsultasi) > div { min-height:0; }
        .kia-tema + div > .grid > div:has(#area-chat) { height:100%; min-height:0; }
        .kia-tema + div > .grid > div:has(#daftar-konsultasi) { display:flex; flex-direction:column; }
        .kia-tema + div #daftar-konsultasi { flex:1; min-height:0; max-height:none; }
    }
</style>

<style>
    /* Tombol kembali lebih besar dan mudah disentuh */
    @media (max-width: 1023px) {
        .kia-tema + div a[aria-label="Kembali ke daftar Ibu"] {
            display:flex; align-items:center; justify-content:center;
            width:2.75rem; height:2.75rem; border-radius:9999px;
            font-size:2rem; line-height:1; font-weight:700;
        }
        .kia-tema + div a[aria-label="Kembali ke daftar Ibu"]:active { background:#FCE7F0; }
    }
</style>

<style>
    /* Judul tetap tampil; ruang chat dipanjangkan, sama untuk ibu dan bidan */
    .kia-tema + div > .grid:has(#daftar-konsultasi),
    .kia-tema + div div:has(> #area-pesan) {
        height:min(calc(100dvh - 7rem), 44rem); min-height:26rem;
    }
    .kia-tema + div > .grid:has(#daftar-konsultasi) { grid-template-rows:minmax(0,1fr); }
    .kia-tema + div div:has(> #area-pesan) { display:flex; flex-direction:column; }
    .kia-tema + div #area-pesan { height:auto; flex:1; min-height:0; }
    .kia-tema + div > .grid > div:has(#area-chat) { height:100%; min-height:0; }
</style>

<span class="kia-tema hidden"></span>