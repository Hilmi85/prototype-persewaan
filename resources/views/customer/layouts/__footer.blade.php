<footer id="footer" class="footer-brand">
    <div class="container">
        <div class="qs-footer-cta">
            <div>
                <span class="section-eyebrow d-block mb-2">Masih bingung memilih?</span>
                <h2 class="mb-2">Temukan paket yang sesuai dalam beberapa langkah.</h2>
                <p class="mb-0">Jawab lima kebutuhan acara, lalu sistem mencocokkan paket aktif untuk Anda.</p>
            </div>
            <a href="{{ route('recommendation.index') }}" class="btn btn-cream rounded-pill flex-shrink-0">
                Mulai Rekomendasi
                <i class="fa fa-arrow-right ms-2" aria-hidden="true"></i>
            </a>
        </div>

        <div class="qs-footer-grid">
            <div class="qs-footer-about">
                <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-3 text-decoration-none mb-3">
                    <span class="brand-monogram brand-monogram-light" aria-hidden="true">Q</span>
                    <span>
                        <strong class="footer-title d-block">Quin Salon</strong>
                        <small class="footer-subtitle">Pakaian & jasa rias</small>
                    </span>
                </a>
                <p class="mb-0">
                    Persewaan pakaian adat dan karnaval, aksesoris, jasa rias,
                    serta paket acara yang praktis untuk kebutuhan Anda.
                </p>
            </div>

            <div>
                <h3 class="footer-heading">Jelajahi</h3>
                <nav class="qs-footer-links" aria-label="Navigasi footer">
                    <a href="{{ route('catalog') }}">Katalog pakaian</a>
                    <a href="{{ route('accessories.index') }}">Aksesoris</a>
                    <a href="{{ route('rias.index') }}">Jasa rias</a>
                    <a href="{{ route('recommendation.index') }}">Rekomendasi paket</a>
                </nav>
            </div>

            <div>
                <h3 class="footer-heading">Bantuan</h3>
                <nav class="qs-footer-links" aria-label="Bantuan customer">
                    <a href="{{ route('order.track.index') }}">Cek status pesanan</a>
                    <a href="{{ route('cart.index') }}">Keranjang</a>
                    <span>QRIS atau tunai</span>
                    <span>Jombang, Jawa Timur</span>
                </nav>
            </div>

            <div>
                <h3 class="footer-heading">Hubungi kami</h3>
                <div class="qs-footer-contact">
                    <a href="mailto:admin@quinsalon.com">
                        <i class="fa fa-envelope" aria-hidden="true"></i>
                        <span>admin@quinsalon.com</span>
                    </a>
                    <a href="https://wa.me/6281234567890" target="_blank" rel="noopener noreferrer">
                        <i class="fab fa-whatsapp" aria-hidden="true"></i>
                        <span>0812 3456 7890</span>
                    </a>
                </div>
                <div class="d-flex gap-2 mt-4">
                    <a class="footer-social" href="#" aria-label="Instagram" title="Instagram">
                        <i class="fab fa-instagram" aria-hidden="true"></i>
                        <span class="visually-hidden">Instagram</span>
                    </a>
                    <a class="footer-social" href="#" aria-label="TikTok" title="TikTok">
                        <i class="fab fa-tiktok" aria-hidden="true"></i>
                        <span class="visually-hidden">TikTok</span>
                    </a>
                    <a class="footer-social" href="#" aria-label="Facebook" title="Facebook">
                        <i class="fab fa-facebook-f" aria-hidden="true"></i>
                        <span class="visually-hidden">Facebook</span>
                    </a>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <span>© <span id="currentYear"></span> Quin Salon. Hak cipta dilindungi.</span>
            <span>Dibuat untuk proses sewa yang lebih mudah.</span>
        </div>
    </div>
</footer>
