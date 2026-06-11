<?php
// bantuan.php - Halaman Bantuan Beautify
// Uncomment session_start() dan include header sesuai struktur project kamu
// session_start();
// include 'includes/header.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Bantuan – Beautify</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;1,400&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet" />
  <style>
    /* ── Design tokens (selaras dengan Beautify) ── */
    :root {
      --rose:      #E8737A;
      --rose-soft: #F2B4B7;
      --rose-bg:   #FDF0F0;
      --sage:      #C5CEAA;
      --cream:     #FAF6F1;
      --dark:      #2D1F1F;
      --mid:       #7A5C5C;
      --light:     #B09090;
      --white:     #FFFFFF;
      --radius:    14px;
      --font-display: 'Playfair Display', Georgia, serif;
      --font-body:    'DM Sans', system-ui, sans-serif;
    }

    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      background: var(--cream);
      color: var(--dark);
      font-family: var(--font-body);
      font-size: 15px;
      line-height: 1.65;
    }

    /* ── Navbar (minimal, bisa di-replace dengan include) ── */
    .navbar {
      background: var(--white);
      border-bottom: 1px solid #F0E4E4;
      padding: 14px 40px;
      display: flex;
      align-items: center;
      gap: 24px;
    }
    .navbar .logo {
      font-family: var(--font-display);
      font-size: 1.6rem;
      color: var(--rose);
      text-decoration: none;
      font-style: italic;
      letter-spacing: -0.5px;
    }
    .navbar nav { margin-left: auto; display: flex; gap: 20px; }
    .navbar nav a {
      color: var(--mid);
      text-decoration: none;
      font-size: 14px;
      font-weight: 500;
      transition: color .2s;
    }
    .navbar nav a:hover { color: var(--rose); }
    .navbar nav a.active { color: var(--rose); border-bottom: 2px solid var(--rose); padding-bottom: 2px; }

    /* ── Hero bantuan ── */
    .help-hero {
      background: linear-gradient(135deg, var(--rose-bg) 0%, #FFF7ED 100%);
      padding: 56px 40px 48px;
      text-align: center;
      border-bottom: 1px solid #F0E4E4;
    }
    .help-hero .eyebrow {
      font-size: 11px;
      font-weight: 600;
      letter-spacing: 2.5px;
      text-transform: uppercase;
      color: var(--rose);
      margin-bottom: 12px;
    }
    .help-hero h1 {
      font-family: var(--font-display);
      font-size: 2.4rem;
      font-weight: 500;
      color: var(--dark);
      margin-bottom: 12px;
    }
    .help-hero h1 em { font-style: italic; color: var(--rose); }
    .help-hero p { color: var(--mid); max-width: 460px; margin: 0 auto 28px; }

    /* Search box */
    .search-wrap {
      display: flex;
      justify-content: center;
    }
    .search-wrap input {
      width: 100%;
      max-width: 480px;
      padding: 13px 20px;
      border: 1.5px solid var(--rose-soft);
      border-radius: 40px 0 0 40px;
      font-family: var(--font-body);
      font-size: 14px;
      outline: none;
      background: var(--white);
      color: var(--dark);
    }
    .search-wrap input::placeholder { color: var(--light); }
    .search-wrap button {
      padding: 13px 22px;
      background: var(--rose);
      border: none;
      border-radius: 0 40px 40px 0;
      color: var(--white);
      font-size: 16px;
      cursor: pointer;
      transition: background .2s;
    }
    .search-wrap button:hover { background: #d45f66; }

    /* ── Layout utama ── */
    .help-body {
      max-width: 1000px;
      margin: 0 auto;
      padding: 48px 24px 80px;
      display: grid;
      grid-template-columns: 220px 1fr;
      gap: 40px;
      align-items: start;
    }

    /* ── Sidebar navigasi ── */
    .help-sidebar {
      position: sticky;
      top: 24px;
    }
    .help-sidebar h3 {
      font-size: 11px;
      font-weight: 600;
      letter-spacing: 2px;
      text-transform: uppercase;
      color: var(--light);
      margin-bottom: 14px;
    }
    .sidebar-nav { list-style: none; display: flex; flex-direction: column; gap: 4px; }
    .sidebar-nav a {
      display: block;
      padding: 9px 14px;
      border-radius: 10px;
      color: var(--mid);
      text-decoration: none;
      font-size: 14px;
      font-weight: 500;
      transition: background .15s, color .15s;
    }
    .sidebar-nav a:hover { background: var(--rose-bg); color: var(--rose); }
    .sidebar-nav a.active { background: var(--rose-bg); color: var(--rose); font-weight: 600; }
    .sidebar-nav .icon { margin-right: 8px; }

    /* ── Konten utama ── */
    .help-content { min-width: 0; }

    .section-block {
      background: var(--white);
      border: 1px solid #F0E4E4;
      border-radius: var(--radius);
      margin-bottom: 28px;
      overflow: hidden;
    }
    .section-header {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 20px 24px;
      background: var(--rose-bg);
      border-bottom: 1px solid #F0E4E4;
    }
    .section-header .sec-icon {
      width: 36px; height: 36px;
      background: var(--rose);
      border-radius: 10px;
      display: flex; align-items: center; justify-content: center;
      color: var(--white);
      font-size: 17px;
      flex-shrink: 0;
    }
    .section-header h2 {
      font-family: var(--font-display);
      font-size: 1.15rem;
      font-weight: 500;
      color: var(--dark);
    }
    .section-header p {
      font-size: 13px;
      color: var(--mid);
      margin-top: 2px;
    }

    /* ── Accordion FAQ ── */
    .faq-list { list-style: none; }
    .faq-item { border-bottom: 1px solid #F6EDED; }
    .faq-item:last-child { border-bottom: none; }

    .faq-question {
      width: 100%;
      background: none;
      border: none;
      padding: 16px 24px;
      text-align: left;
      font-family: var(--font-body);
      font-size: 14.5px;
      font-weight: 600;
      color: var(--dark);
      cursor: pointer;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      transition: background .15s;
    }
    .faq-question:hover { background: var(--rose-bg); }
    .faq-question[aria-expanded="true"] { color: var(--rose); background: var(--rose-bg); }

    .faq-chevron {
      flex-shrink: 0;
      width: 20px; height: 20px;
      border-radius: 50%;
      background: var(--rose-bg);
      display: flex; align-items: center; justify-content: center;
      color: var(--rose);
      font-size: 12px;
      transition: transform .25s;
    }
    .faq-question[aria-expanded="true"] .faq-chevron { transform: rotate(180deg); background: var(--rose); color: var(--white); }

    .faq-answer {
      max-height: 0;
      overflow: hidden;
      transition: max-height .3s ease, padding .3s ease;
    }
    .faq-answer.open { max-height: 500px; }
    .faq-answer-inner {
      padding: 0 24px 18px;
      color: var(--mid);
      font-size: 14px;
      line-height: 1.7;
    }
    .faq-answer-inner ol, .faq-answer-inner ul { padding-left: 20px; margin-top: 8px; }
    .faq-answer-inner li { margin-bottom: 5px; }
    .faq-answer-inner strong { color: var(--dark); }

    /* ── Panduan steps ── */
    .guide-list { list-style: none; padding: 20px 24px; display: flex; flex-direction: column; gap: 0; }
    .guide-step {
      display: grid;
      grid-template-columns: 32px 1fr;
      gap: 14px;
      padding: 14px 0;
      border-bottom: 1px solid #F6EDED;
    }
    .guide-step:last-child { border-bottom: none; }
    .step-num {
      width: 32px; height: 32px;
      background: var(--rose);
      color: var(--white);
      border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      font-size: 13px;
      font-weight: 700;
      flex-shrink: 0;
      margin-top: 2px;
    }
    .step-body h4 { font-size: 14.5px; font-weight: 600; color: var(--dark); margin-bottom: 3px; }
    .step-body p  { font-size: 13.5px; color: var(--mid); }

    /* ── Kontak card ── */
    .contact-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 16px;
      padding: 20px 24px;
    }
    .contact-card {
      background: var(--rose-bg);
      border: 1px solid #F0E4E4;
      border-radius: 12px;
      padding: 20px 16px;
      text-align: center;
      text-decoration: none;
      color: var(--dark);
      transition: box-shadow .2s, transform .2s;
      display: block;
    }
    .contact-card:hover { box-shadow: 0 4px 16px rgba(232,115,122,.15); transform: translateY(-2px); }
    .contact-card .cc-icon { font-size: 28px; margin-bottom: 8px; }
    .contact-card h4 { font-size: 14px; font-weight: 600; margin-bottom: 4px; }
    .contact-card p { font-size: 12.5px; color: var(--mid); }

    /* ── Footer minimal ── */
    .help-footer {
      background: var(--white);
      border-top: 1px solid #F0E4E4;
      padding: 24px 40px;
      text-align: center;
      font-size: 13px;
      color: var(--light);
    }
    .help-footer a { color: var(--rose); text-decoration: none; }

    /* ── Responsif ── */
    @media (max-width: 720px) {
      .help-body { grid-template-columns: 1fr; gap: 24px; padding: 28px 16px 60px; }
      .help-sidebar { position: static; }
      .sidebar-nav { flex-direction: row; flex-wrap: wrap; }
      .sidebar-nav a { font-size: 13px; padding: 7px 12px; }
      .help-hero { padding: 40px 20px 36px; }
      .help-hero h1 { font-size: 1.7rem; }
      .contact-grid { grid-template-columns: 1fr 1fr; }
      .navbar { padding: 14px 20px; }
    }
  </style>
</head>
<body>

<!-- ══ NAVBAR ══ -->
<header class="navbar">
  <a class="logo" href="index.php">Beautify</a>
  <nav>
    <a href="index.php">Home</a>
    <a href="index.php">Produk</a>
    <a href="cart.php">Keranjang</a>
    <a href="bantuan.php" class="active">Bantuan</a>
  </nav>
</header>

<!-- ══ HERO ══ -->
<section class="help-hero">
  <p class="eyebrow">Pusat Bantuan</p>
  <h1>Ada yang bisa kami bantu<em>?</em></h1>
  <p>Temukan jawaban atas pertanyaan seputar pesanan, pengiriman, dan pembayaran di sini.</p>
  <div class="search-wrap">
    <input type="text" id="searchInput" placeholder="Cari pertanyaan, misal: lacak pesanan…" oninput="filterFAQ()" />
    <button aria-label="Cari">🔍</button>
  </div>
</section>

<!-- ══ BODY ══ -->
<div class="help-body">

  <!-- Sidebar -->
  <aside class="help-sidebar">
    <h3>Topik</h3>
    <ul class="sidebar-nav">
      <li><a href="#faq" class="active"><span class="icon">💬</span>FAQ</a></li>
      <li><a href="#panduan-daftar"><span class="icon">👤</span>Daftar Akun</a></li>
      <li><a href="#panduan-checkout"><span class="icon">🛒</span>Cara Checkout</a></li>
      <li><a href="#kontak"><span class="icon">📞</span>Hubungi Kami</a></li>
    </ul>
  </aside>

  <!-- Konten -->
  <main class="help-content">

    <!-- ══ FAQ ══ -->
    <div class="section-block" id="faq">
      <div class="section-header">
        <div class="sec-icon">💬</div>
        <div>
          <h2>Pertanyaan Umum (FAQ)</h2>
          <p>Pertanyaan yang paling sering ditanyakan pelanggan Beautify</p>
        </div>
      </div>
      <ul class="faq-list" id="faqList">

        <?php
        $faqs = [
          [
            "q" => "Bagaimana cara memesan produk?",
            "a" => "<ol>
                      <li>Pilih produk yang kamu inginkan, lalu klik <strong>Tambah ke Keranjang</strong>.</li>
                      <li>Buka halaman <strong>Keranjang</strong> dan periksa kembali produk yang dipilih.</li>
                      <li>Klik <strong>Checkout</strong>, isi alamat pengiriman, pilih metode pembayaran.</li>
                      <li>Konfirmasi pesanan dan selesaikan pembayaran — kamu akan menerima email konfirmasi.</li>
                    </ol>"
          ],
          [
            "q" => "Berapa lama estimasi pengiriman?",
            "a" => "Estimasi pengiriman bergantung pada lokasi tujuan:
                    <ul>
                      <li><strong>Pulau Jawa:</strong> 1–3 hari kerja</li>
                      <li><strong>Luar Jawa:</strong> 3–7 hari kerja</li>
                      <li><strong>Daerah terpencil:</strong> 7–14 hari kerja</li>
                    </ul>
                    Pesanan diproses di hari yang sama jika dilakukan sebelum pukul <strong>14.00 WIB</strong>."
          ],
          [
            "q" => "Apakah saya bisa melakukan retur atau refund?",
            "a" => "Ya, Beautify menerima retur dalam <strong>7 hari</strong> sejak produk diterima, dengan syarat:
                    <ul>
                      <li>Produk belum dibuka/digunakan</li>
                      <li>Kemasan masih dalam kondisi sempurna</li>
                      <li>Disertai foto bukti kerusakan (jika produk rusak saat tiba)</li>
                    </ul>
                    Refund diproses dalam <strong>3–5 hari kerja</strong> ke metode pembayaran asal."
          ],
          [
            "q" => "Metode pembayaran apa saja yang tersedia?",
            "a" => "Beautify menerima berbagai metode pembayaran:
                    <ul>
                      <li>Transfer bank (BCA, BNI, BRI, Mandiri)</li>
                      <li>Virtual Account semua bank</li>
                      <li>Dompet digital: GoPay, OVO, Dana, ShopeePay</li>
                      <li>Kartu kredit/debit Visa & Mastercard</li>
                      <li>COD (Bayar di Tempat) — tersedia di kota tertentu</li>
                    </ul>"
          ],
          [
            "q" => "Bagaimana cara melacak pesanan saya?",
            "a" => "Kamu bisa melacak pesanan melalui dua cara:
                    <ol>
                      <li>Buka halaman <strong>Akun &rarr; Pesanan Saya</strong>, pilih pesanan yang ingin dilacak, lalu klik <strong>Lacak Pengiriman</strong>.</li>
                      <li>Gunakan nomor resi yang dikirimkan via email/SMS ke situs kurir yang bersangkutan.</li>
                    </ol>"
          ],
          [
            "q" => "Apakah Beautify menjamin keaslian produk?",
            "a" => "Seluruh produk di Beautify adalah <strong>100% original</strong> dan bersumber langsung dari brand atau distributor resmi. Jika kamu menerima produk yang diduga tidak asli, hubungi kami segera dan kami akan menangani klaim tersebut dalam 1×24 jam."
          ],
          [
            "q" => "Apakah ada gratis ongkir?",
            "a" => "Ya! Beautify memberikan <strong>gratis ongkir</strong> untuk setiap pembelian minimal <strong>Rp 50.000</strong> ke seluruh Indonesia. Promo ini berlaku untuk pengiriman reguler via kurir yang tersedia di areamu."
          ],
        ];

        foreach ($faqs as $i => $faq) {
          $id = "faq-" . $i;
          echo "<li class='faq-item'>";
          echo "<button class='faq-question' aria-expanded='false' aria-controls='{$id}' onclick='toggleFAQ(this)'>";
          echo htmlspecialchars($faq['q']);
          echo "<span class='faq-chevron'>▾</span>";
          echo "</button>";
          echo "<div class='faq-answer' id='{$id}' role='region'>";
          echo "<div class='faq-answer-inner'>{$faq['a']}</div>";
          echo "</div>";
          echo "</li>";
        }
        ?>

      </ul>
    </div><!-- /faq -->

    <!-- ══ Panduan Daftar Akun ══ -->
    <div class="section-block" id="panduan-daftar">
      <div class="section-header">
        <div class="sec-icon">👤</div>
        <div>
          <h2>Cara Daftar Akun</h2>
          <p>Buat akun Beautify dan mulai belanja dalam 2 menit</p>
        </div>
      </div>
      <ul class="guide-list">
        <?php
        $steps_daftar = [
          ["Buka halaman Daftar", "Klik tombol <strong>Daftar</strong> di pojok kanan atas halaman atau kunjungi <em>/register.php</em>."],
          ["Isi data diri", "Masukkan nama lengkap, alamat email aktif, dan password minimal 8 karakter."],
          ["Verifikasi email", "Cek inbox emailmu dan klik tautan verifikasi yang kami kirimkan. Cek folder Spam jika tidak ditemukan."],
          ["Lengkapi profil", "Tambahkan nomor HP dan alamat pengiriman default supaya proses checkout lebih cepat."],
          ["Mulai belanja!", "Akun kamu sudah aktif. Gunakan email dan password untuk masuk kapan saja."],
        ];
        foreach ($steps_daftar as $i => $s) {
          echo "<li class='guide-step'>";
          echo "<span class='step-num'>" . ($i + 1) . "</span>";
          echo "<div class='step-body'><h4>" . $s[0] . "</h4><p>" . $s[1] . "</p></div>";
          echo "</li>";
        }
        ?>
      </ul>
    </div>

    <!-- ══ Panduan Checkout ══ -->
    <div class="section-block" id="panduan-checkout">
      <div class="section-header">
        <div class="sec-icon">🛒</div>
        <div>
          <h2>Cara Checkout</h2>
          <p>Dari keranjang hingga pesanan dikonfirmasi</p>
        </div>
      </div>
      <ul class="guide-list">
        <?php
        $steps_checkout = [
          ["Tambahkan ke Keranjang", "Pada halaman produk, pilih varian (jika ada) lalu klik <strong>+ Tambah ke Keranjang</strong>."],
          ["Tinjau Keranjang", "Buka ikon keranjang di navbar. Periksa jumlah dan jenis produk, lalu klik <strong>Checkout</strong>."],
          ["Isi Alamat Pengiriman", "Pilih alamat tersimpan atau tambahkan alamat baru. Pastikan nama penerima dan nomor HP sudah benar."],
          ["Pilih Metode Pengiriman", "Pilih kurir dan layanan pengiriman yang sesuai. Estimasi tiba dan ongkir akan tampil otomatis."],
          ["Pilih Pembayaran & Konfirmasi", "Pilih metode pembayaran, masukkan kode promo (jika ada), lalu klik <strong>Buat Pesanan</strong> dan selesaikan pembayaran."],
        ];
        foreach ($steps_checkout as $i => $s) {
          echo "<li class='guide-step'>";
          echo "<span class='step-num'>" . ($i + 1) . "</span>";
          echo "<div class='step-body'><h4>" . $s[0] . "</h4><p>" . $s[1] . "</p></div>";
          echo "</li>";
        }
        ?>
      </ul>
    </div>

    <!-- ══ Kontak ══ -->
    <div class="section-block" id="kontak">
      <div class="section-header">
        <div class="sec-icon">📞</div>
        <div>
          <h2>Hubungi Kami</h2>
          <p>Tim Beautify siap membantu kamu setiap hari 08.00–20.00 WIB</p>
        </div>
      </div>
      <div class="contact-grid">
        <a class="contact-card" href="https://wa.me/6281234567890" target="_blank" rel="noopener">
          <div class="cc-icon">💬</div>
          <h4>WhatsApp</h4>
          <p>Respon cepat, langsung ke agen kami</p>
        </a>
        <a class="contact-card" href="mailto:cs@beautify.id">
          <div class="cc-icon">✉️</div>
          <h4>Email</h4>
          <p>support@beautify.id — dibalas &lt; 24 jam</p>
        </a>
        <a class="contact-card" href="https://instagram.com/beautify" target="_blank" rel="noopener">
          <div class="cc-icon">📞</div>
          <h4>Telepon</h4>
          <p>0831123456</p>
        </a>
      </div>
    </div>

  </main>
</div><!-- /help-body -->

<!-- ══ FOOTER ══ -->
<footer class="help-footer">
  © <?= date('Y') ?> Beautify. Semua hak dilindungi. &nbsp;&nbsp;
</footer>

<script>
  /* ── Accordion FAQ ── */
  function toggleFAQ(btn) {
    const expanded = btn.getAttribute('aria-expanded') === 'true';
    // tutup semua
    document.querySelectorAll('.faq-question').forEach(b => {
      b.setAttribute('aria-expanded', 'false');
      document.getElementById(b.getAttribute('aria-controls')).classList.remove('open');
    });
    // buka yang diklik (kecuali sudah terbuka)
    if (!expanded) {
      btn.setAttribute('aria-expanded', 'true');
      document.getElementById(btn.getAttribute('aria-controls')).classList.add('open');
    }
  }

  /* ── Filter FAQ real-time ── */
  function filterFAQ() {
    const q = document.getElementById('searchInput').value.toLowerCase().trim();
    document.querySelectorAll('.faq-item').forEach(item => {
      const text = item.querySelector('.faq-question').textContent.toLowerCase()
                 + item.querySelector('.faq-answer-inner').textContent.toLowerCase();
      item.style.display = (!q || text.includes(q)) ? '' : 'none';
    });
  }

  /* ── Sidebar active highlight on scroll ── */
  const sections = document.querySelectorAll('.section-block');
  const navLinks = document.querySelectorAll('.sidebar-nav a');
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        const id = '#' + entry.target.id;
        navLinks.forEach(a => {
          a.classList.toggle('active', a.getAttribute('href') === id);
        });
      }
    });
  }, { rootMargin: '-30% 0px -60% 0px' });
  sections.forEach(s => observer.observe(s));
</script>

</body>
</html>