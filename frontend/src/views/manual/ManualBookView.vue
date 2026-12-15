<template>
  <div class="manual-shell" :class="{ dark: isDark }">
    <!-- Standalone Top Bar (Tanpa Sidebar) -->
    <header class="manual-topbar print-hide">
      <div class="manual-topbar-inner">
        <div class="manual-brand">
          <img src="/logo-ygpkb.png" alt="Logo YGPKB" class="manual-brand-logo" />
          <div>
            <div class="manual-brand-title">Manual Book SIPARAS</div>
            <div class="manual-brand-sub">Panduan Alur Kerja Sarana &amp; Prasarana YGPKB</div>
          </div>
        </div>

        <nav class="manual-quick-links" aria-label="Navigasi cepat">
          <a href="#tujuan" class="quick-nav-link">Tujuan</a>
          <a href="#flowchart-utama" class="quick-nav-link">Flowchart</a>
          <a href="#bagian-1" class="quick-nav-link">Bagian 1</a>
          <a href="#bagian-2" class="quick-nav-link">Bagian 2</a>
        </nav>

        <div class="manual-topbar-actions">
          <button
            type="button"
            class="btn btn-outline btn-sm btn-icon-only"
            @click="toggleDark"
            :title="isDark ? 'Aktifkan Mode Terang' : 'Aktifkan Mode Gelap'"
            :aria-label="isDark ? 'Aktifkan Mode Terang' : 'Aktifkan Mode Gelap'"
          >
            <Sun v-if="isDark" :size="15" :stroke-width="1.75" />
            <Moon v-else :size="15" :stroke-width="1.75" />
          </button>
          <button
            type="button"
            class="btn btn-outline btn-sm"
            :disabled="downloadingPdf"
            @click="downloadPdfManual"
            title="Unduh file PDF resmi Manual Book SIPARAS (otomatis tersinkron dengan Master Data SLO)"
          >
            <Loader2 v-if="downloadingPdf" :size="14" :stroke-width="1.75" class="icon-spin" />
            <Download v-else :size="14" :stroke-width="1.75" />
            <span>{{ downloadingPdf ? 'Menyiapkan PDF...' : 'Unduh PDF' }}</span>
          </button>
          <button
            type="button"
            class="btn btn-primary btn-sm manual-home-btn"
            @click="goHome"
          >
            <ArrowLeft :size="14" :stroke-width="1.75" />
            <span>Kembali ke Home</span>
          </button>
        </div>
      </div>
    </header>

    <!-- Main Reading Container -->
    <main class="manual-container">
      <!-- Hero Title + Search -->
      <section class="manual-hero-card">
        <div class="manual-hero-meta">
          <span class="hero-tag">
            <BookOpen :size="14" :stroke-width="1.75" />
            <span>Edisi Panduan Resmi</span>
          </span>
          <span class="hero-role-tag">
            <UserCheck :size="14" :stroke-width="1.75" />
            <span>Akun Anda: {{ activeRoleLabel }}</span>
          </span>
        </div>
        <h1 class="hero-title">Panduan Penggunaan Sistem SIPARAS</h1>
        <p class="hero-lead">
          Halaman ini disusun ringkas agar seluruh alur operasional mudah dipahami dalam sekali lihat:
          mulai dari <strong>Bagian 1 (Tiketing &amp; Persetujuan hingga disetujui KD)</strong>
          hingga <strong>Bagian 2 (Tindak Lanjut PO, Berita Acara BAST, &amp; Laporan)</strong>.
        </p>

        <div class="hero-search-row print-hide">
          <div class="search-box">
            <Search :size="15" :stroke-width="1.75" class="search-icon" />
            <input
              v-model="searchQuery"
              type="text"
              class="form-input search-input"
              placeholder="Cari kata kunci (contoh: SLO, Mutasi, Preventif, PO/YGPKB, BAST, Dept. YGPKB)..."
            />
            <button v-if="searchQuery" type="button" class="search-clear" @click="searchQuery = ''" title="Hapus pencarian">
              <X :size="14" :stroke-width="1.75" />
            </button>
          </div>
          <span v-if="isSearching" class="search-hint">Menampilkan bagian yang cocok dengan “{{ searchQuery.trim() }}”.</span>
        </div>
      </section>

      <!-- SECTION 1: TUJUAN YANG JELAS -->
      <section id="tujuan" class="manual-block">
        <div class="block-heading">
          <span class="block-step tabular-nums">01</span>
          <div>
            <h2 class="block-title">Tujuan Pembagian 2 Bagian Utama</h2>
            <p class="block-sub">Pemisahan alur agar pemohon, penyetuju, dan tim pelaksana memahami fokus tugas masing-masing.</p>
          </div>
        </div>

        <div class="goals-grid">
          <article
            v-for="g in MANUAL_GOALS"
            :key="g.part"
            class="goal-card"
            :class="`goal-card--${g.color}`"
          >
            <div class="goal-badge">{{ g.part }}</div>
            <p class="goal-statement">{{ g.goal }}</p>
            <ul class="goal-list">
              <li v-for="(item, idx) in g.highlights" :key="idx">{{ item }}</li>
            </ul>
          </article>
        </div>
      </section>

      <!-- SECTION 2: GAMBAR FLOWCHART UTAMA (SINGKAT & VISUAL) -->
      <section id="flowchart-utama" class="manual-block">
        <div class="block-heading">
          <span class="block-step tabular-nums">02</span>
          <div>
            <h2 class="block-title">Gambar Flowchart Alur Utama (Singkat &amp; Menyeluruh)</h2>
            <p class="block-sub">Peta utuh dari titik pengajuan kebutuhan hingga pengarsipan dokumen dan rekap laporan.</p>
          </div>
        </div>

        <div class="diagram-card">
          <p class="mobile-swipe-hint print-hide">
            <Lightbulb :size="14" :stroke-width="1.75" />
            <span>Geser ke kanan/kiri pada layar ponsel untuk melihat seluruh diagram.</span>
          </p>
          <div class="svg-scroll-frame">
            <svg viewBox="0 0 980 328" class="flowchart-svg" role="img" aria-label="Flowchart Alur Kerja Utama SIPARAS">
              <defs>
                <marker id="arrow-navy" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
                  <path d="M 0 1 L 10 5 L 0 9 z" fill="#1a3a6b" />
                </marker>
                <marker id="arrow-slate" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
                  <path d="M 0 1 L 10 5 L 0 9 z" fill="#64748b" />
                </marker>
                <marker id="arrow-green" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
                  <path d="M 0 1 L 10 5 L 0 9 z" fill="#15803d" />
                </marker>
              </defs>

              <!-- Zone Containers (SOP Lanes) -->
              <rect x="12" y="12" width="498" height="302" rx="4" class="svg-zone" />
              <line x1="12" y1="42" x2="510" y2="42" class="svg-zone-divider" />
              <text x="24" y="31" class="svg-zone-title svg-text-navy">BAGIAN 1 — TIKETING HINGGA DISETUJUI KD</text>

              <rect x="546" y="12" width="422" height="302" rx="4" class="svg-zone" />
              <line x1="546" y1="42" x2="968" y2="42" class="svg-zone-divider" />
              <text x="558" y="31" class="svg-zone-title svg-text-navy">BAGIAN 2 — PO, BAST &amp; LAPORAN</text>

              <!-- Box 1A: Buat Tiket -->
              <rect x="28" y="60" width="174" height="68" rx="4" class="svg-node svg-node--card" />
              <rect x="28" y="60" width="3" height="68" class="svg-accent--navy" />
              <text x="115" y="88" text-anchor="middle" class="svg-node-title">Ajukan Tiket Baru</text>
              <text x="115" y="106" text-anchor="middle" class="svg-node-sub">Perbaikan / Pengadaan /</text>
              <text x="115" y="120" text-anchor="middle" class="svg-node-sub">Mutasi / Pemutihan</text>

              <!-- Box 1B: Jadwal Preventif -->
              <rect x="28" y="152" width="174" height="68" rx="4" class="svg-node svg-node--card" />
              <rect x="28" y="152" width="3" height="68" class="svg-accent--amber" />
              <text x="115" y="180" text-anchor="middle" class="svg-node-title">Jadwal Preventif</text>
              <text x="115" y="198" text-anchor="middle" class="svg-node-sub">Terbitkan Tiket Servis</text>
              <text x="115" y="212" text-anchor="middle" class="svg-node-sub">(Non-Dept. YGPKB)</text>

              <!-- Lines 1A & 1B -> Box 2 -->
              <path d="M 202 94 L 222 94 L 222 140 L 240 140" fill="none" stroke="#64748b" stroke-width="1.5" marker-end="url(#arrow-slate)" />
              <path d="M 202 186 L 222 186 L 222 140" fill="none" stroke="#64748b" stroke-width="1.5" />

              <!-- Box 2: Review & SLO -->
              <rect x="242" y="102" width="146" height="76" rx="4" class="svg-node svg-node--card" />
              <rect x="242" y="102" width="3" height="76" class="svg-accent--navy" />
              <text x="315" y="128" text-anchor="middle" class="svg-node-title">Tinjauan &amp; SLO</text>
              <text x="315" y="147" text-anchor="middle" class="svg-node-sub">ASP Wilayah (Sekolah)</text>
              <text x="315" y="162" text-anchor="middle" class="svg-node-sub">atau Langsung KD</text>

              <!-- Arrow Box 2 -> Diamond -->
              <line x1="388" y1="140" x2="416" y2="140" stroke="#64748b" stroke-width="1.5" marker-end="url(#arrow-slate)" />

              <!-- Diamond Decision: Setuju? -->
              <polygon points="460,104 502,140 460,176 418,140" class="svg-diamond" />
              <text x="460" y="138" text-anchor="middle" class="svg-diamond-text">Disetujui</text>
              <text x="460" y="152" text-anchor="middle" class="svg-diamond-text">KD?</text>

              <!-- Branch Revisi / Tolak -->
              <path d="M 460 176 L 460 264 L 392 264" fill="none" stroke="#64748b" stroke-width="1.5" stroke-dasharray="4,3" marker-end="url(#arrow-slate)" />
              <text x="452" y="220" text-anchor="end" class="svg-edge-lbl svg-text-muted">Revisi / Tolak</text>

              <rect x="242" y="236" width="146" height="56" rx="4" class="svg-node svg-node--dashed" />
              <text x="315" y="261" text-anchor="middle" class="svg-node-title">Minta Revisi / Tolak</text>
              <text x="315" y="279" text-anchor="middle" class="svg-node-sub">Pemohon perbaiki ulang</text>

              <!-- Return arrow Revisi -> Box 2 -->
              <line x1="315" y1="236" x2="315" y2="182" stroke="#64748b" stroke-width="1.5" stroke-dasharray="4,3" marker-end="url(#arrow-slate)" />
              <text x="307" y="212" text-anchor="end" class="svg-edge-lbl svg-text-muted">Kirim Ulang</text>

              <!-- Bridge Arrow Bagian 1 -> Bagian 2 -->
              <line x1="502" y1="140" x2="558" y2="140" stroke="#15803d" stroke-width="1.75" marker-end="url(#arrow-green)" />
              <text x="528" y="129" text-anchor="middle" class="svg-edge-lbl svg-text-green">Ya</text>

              <!-- Box 3: Eksekusi Kerja -->
              <rect x="560" y="102" width="166" height="76" rx="4" class="svg-node svg-node--card" />
              <rect x="560" y="102" width="3" height="76" class="svg-accent--navy" />
              <text x="643" y="127" text-anchor="middle" class="svg-node-title">Eksekusi Kerja</text>
              <text x="643" y="146" text-anchor="middle" class="svg-node-sub">Buat PO (jika Vendor)</text>
              <text x="643" y="161" text-anchor="middle" class="svg-node-sub">atau Tim Internal</text>

              <!-- Box 4: Isi BA & Foto -->
              <rect x="760" y="56" width="192" height="70" rx="4" class="svg-node svg-node--card" />
              <rect x="760" y="56" width="3" height="70" class="svg-accent--green" />
              <text x="856" y="83" text-anchor="middle" class="svg-node-title">Isi Berita Acara (BA)</text>
              <text x="856" y="101" text-anchor="middle" class="svg-node-sub">Biaya Riil + Foto Hasil</text>
              <text x="856" y="115" text-anchor="middle" class="svg-node-sub">→ Tombol PDF BA Aktif</text>

              <!-- Connector Box 3 -> Box 4 -->
              <path d="M 726 140 L 743 140 L 743 91 L 758 91" fill="none" stroke="#64748b" stroke-width="1.5" marker-end="url(#arrow-slate)" />

              <!-- Down arrow Box 4 -> Box 5 -->
              <line x1="856" y1="126" x2="856" y2="158" stroke="#64748b" stroke-width="1.5" marker-end="url(#arrow-slate)" />

              <!-- Box 5: Upload Scan -->
              <rect x="760" y="160" width="192" height="64" rx="4" class="svg-node svg-node--card" />
              <rect x="760" y="160" width="3" height="64" class="svg-accent--green" />
              <text x="856" y="186" text-anchor="middle" class="svg-node-title">Upload Scan TTD Basah</text>
              <text x="856" y="205" text-anchor="middle" class="svg-node-sub">Status Arsip Scan Permanen</text>

              <!-- Down arrow Box 5 -> Box 6 -->
              <line x1="856" y1="224" x2="856" y2="246" stroke="#64748b" stroke-width="1.5" marker-end="url(#arrow-slate)" />

              <!-- Box 6: Laporan Output -->
              <rect x="560" y="248" width="392" height="48" rx="4" class="svg-node svg-node--navy" />
              <text x="756" y="270" text-anchor="middle" class="svg-node-title-light">Terekam di Menu Laporan Resmi</text>
              <text x="756" y="286" text-anchor="middle" class="svg-node-sub-light">Cetak PDF Landscape &amp; Excel (.xlsx) · Siklus Preventif Otomatis Terbarui</text>
            </svg>
          </div>
        </div>
      </section>

      <!-- SECTION 3: DETAIL FLOWCHART DIPISAH 6 POV TIKETING + 1 ALUR BERSAMA -->
      <section class="manual-block">
        <div class="block-heading block-heading--between">
          <div class="block-heading-left">
            <span class="block-step tabular-nums">03</span>
            <div>
              <h2 class="block-title">Flowchart Detail Per Peran &amp; Alur Tindak Lanjut</h2>
              <p class="block-sub">
                Hanya bagian <strong>Tiketing</strong> yang berbeda antar-6 peran (dibuat panel lipat). Sedangkan proses <strong>PO, BAST &amp; Laporan</strong> sama untuk semua pihak.
              </p>
            </div>
          </div>
          <div class="block-controls print-hide">
            <button type="button" class="btn btn-outline btn-xs" @click="setAllPovs(true)">Buka Semua POV</button>
            <button type="button" class="btn btn-outline btn-xs" @click="setAllPovs(false)">Tutup Semua</button>
          </div>
        </div>

        <!-- 6 Kotak Collapse Per POV Tiketing -->
        <div class="pov-stack">
          <article
            v-for="pov in filteredPovFlows"
            :key="pov.id"
            class="pov-accordion"
            :class="{ 'is-active-role': pov.roles.includes(userRole) }"
          >
            <button
              type="button"
              class="pov-head-btn"
              @click="togglePov(pov.id)"
              :aria-expanded="isPovOpen(pov.id) ? 'true' : 'false'"
            >
              <div class="pov-head-left">
                <span class="pov-icon-box">
                  <component :is="getIconComponent(pov.iconKey)" :size="16" :stroke-width="1.75" />
                </span>
                <div>
                  <div class="pov-head-title-row">
                    <span class="pov-head-title">{{ pov.title }}</span>
                    <span v-if="pov.roles.includes(userRole)" class="pov-you-pill">Peran Anda</span>
                    <span class="pov-route-pill">{{ pov.badge }}</span>
                  </div>
                  <p class="pov-head-purpose">{{ pov.purpose }}</p>
                </div>
              </div>
              <span class="collapse-chevron print-hide" :class="{ open: isPovOpen(pov.id) }">
                <ChevronDown :size="15" :stroke-width="1.75" />
              </span>
            </button>

            <div v-show="isPovOpen(pov.id)" class="pov-content">
              <!-- Mini Vector SVG Flowchart Per POV -->
              <div class="svg-scroll-frame">
                <svg viewBox="0 0 980 118" class="pov-mini-svg" role="img" :aria-label="pov.title">
                  <template v-for="(node, idx) in pov.nodes" :key="idx">
                    <rect
                      :x="12 + idx * 248"
                      y="14"
                      width="222"
                      height="90"
                      rx="4"
                      class="svg-mini-box"
                      :class="{ 'svg-mini-box--dashed': node.dashed }"
                      :stroke-dasharray="node.dashed ? '4,3' : null"
                    />
                    <rect
                      :x="12 + idx * 248"
                      y="14"
                      width="222"
                      height="3"
                      :class="`svg-top-${node.tone}`"
                    />
                    <text :x="123 + idx * 248" y="42" text-anchor="middle" class="svg-node-title">{{ node.title }}</text>
                    <text :x="123 + idx * 248" y="64" text-anchor="middle" class="svg-node-sub">{{ node.sub[0] }}</text>
                    <text v-if="node.sub[1]" :x="123 + idx * 248" y="81" text-anchor="middle" class="svg-node-sub">{{ node.sub[1] }}</text>
                    <line
                      v-if="idx < pov.nodes.length - 1"
                      :x1="234 + idx * 248"
                      y1="59"
                      :x2="258 + idx * 248"
                      y2="59"
                      stroke="#64748b"
                      stroke-width="1.5"
                      marker-end="url(#arrow-slate)"
                    />
                  </template>
                </svg>
              </div>
              <ul class="pov-bullets">
                <li v-for="(pt, pIdx) in pov.points" :key="pIdx">{{ pt }}</li>
              </ul>
            </div>
          </article>
        </div>

        <!-- Kotak Terpisah: Flowchart Bersama Bagian 2 (PO, BAST & Laporan) -->
        <article class="shared-diagram-card">
          <button
            type="button"
            class="pov-head-btn"
            @click="isSharedOpen = !isSharedOpen"
            :aria-expanded="isSharedOpen || isSearching ? 'true' : 'false'"
          >
            <div class="pov-head-left">
              <span class="pov-icon-box pov-icon-box--green">
                <Package :size="16" :stroke-width="1.75" />
              </span>
              <div>
                <div class="pov-head-title-row">
                  <span class="pov-head-title">Alur Bersama Bagian 2 — PO, BAST &amp; Laporan (Semua Tiket)</span>
                  <span class="shared-pill">Berlaku Sama Setelah KD Setujui</span>
                </div>
                <p class="pov-head-purpose">
                  Setelah tiket disetujui (atau ada PO Langsung di luar tiket), alur pengerjaan terbagi 2 cabang sebelum bermuara di Berita Acara &amp; Laporan.
                </p>
              </div>
            </div>
            <span class="collapse-chevron print-hide" :class="{ open: isSharedOpen || isSearching }">
              <ChevronDown :size="15" :stroke-width="1.75" />
            </span>
          </button>

          <div v-show="isSharedOpen || isSearching" class="pov-content">
            <div class="svg-scroll-frame">
              <svg viewBox="0 0 980 296" class="flowchart-svg" role="img" aria-label="Flowchart Bersama Bagian 2 PO BAST dan Laporan">
                <!-- Entry -->
                <rect x="16" y="106" width="166" height="82" rx="4" class="svg-node svg-node--card" />
                <rect x="16" y="106" width="3" height="82" class="svg-accent--navy" />
                <text x="99" y="135" text-anchor="middle" class="svg-node-title">Tiket Disetujui KD</text>
                <text x="99" y="155" text-anchor="middle" class="svg-node-sub">atau PO Langsung</text>
                <text x="99" y="170" text-anchor="middle" class="svg-node-sub">di luar tiket</text>

                <!-- Line to Decision -->
                <line x1="182" y1="147" x2="212" y2="147" stroke="#64748b" stroke-width="1.5" marker-end="url(#arrow-slate)" />

                <!-- Diamond: Pakai Vendor? -->
                <polygon points="258,108 304,147 258,186 212,147" class="svg-diamond" />
                <text x="258" y="144" text-anchor="middle" class="svg-diamond-text">Pakai</text>
                <text x="258" y="159" text-anchor="middle" class="svg-diamond-text">Vendor?</text>

                <!-- Upper Branch: Ya (PO) -->
                <path d="M 258 108 L 258 54 L 314 54" fill="none" stroke="#1a3a6b" stroke-width="1.5" marker-end="url(#arrow-navy)" />
                <text x="284" y="46" text-anchor="middle" class="svg-edge-lbl svg-text-navy">Ya</text>

                <rect x="316" y="18" width="204" height="72" rx="4" class="svg-node svg-node--card" />
                <rect x="316" y="18" width="3" height="72" class="svg-accent--navy" />
                <text x="418" y="44" text-anchor="middle" class="svg-node-title">Draf PO &amp; Nomor Resmi</text>
                <text x="418" y="62" text-anchor="middle" class="svg-node-sub">[No]/PO/YGPKB/[Romawi]/[Thn]</text>
                <text x="418" y="76" text-anchor="middle" class="svg-node-sub">Oleh Admin / KD Sarpras</text>

                <line x1="520" y1="54" x2="552" y2="54" stroke="#64748b" stroke-width="1.5" marker-end="url(#arrow-slate)" />

                <rect x="554" y="18" width="174" height="72" rx="4" class="svg-node svg-node--card" />
                <rect x="554" y="18" width="3" height="72" class="svg-accent--navy" />
                <text x="641" y="45" text-anchor="middle" class="svg-node-title">Cetak &amp; Scan PO</text>
                <text x="641" y="64" text-anchor="middle" class="svg-node-sub">TTD Basah → Arsip PO</text>
                <text x="641" y="78" text-anchor="middle" class="svg-node-sub">Vendor otomatis sinkron ke BA</text>

                <path d="M 728 54 L 748 54 L 748 135 L 766 135" fill="none" stroke="#64748b" stroke-width="1.5" marker-end="url(#arrow-slate)" />

                <!-- Lower Branch: Tidak (Tim Internal) -->
                <path d="M 258 186 L 258 240 L 314 240" fill="none" stroke="#64748b" stroke-width="1.5" marker-end="url(#arrow-slate)" />
                <text x="292" y="226" text-anchor="middle" class="svg-edge-lbl svg-text-muted">Internal</text>

                <rect x="316" y="204" width="412" height="72" rx="4" class="svg-node svg-node--card" />
                <rect x="316" y="204" width="3" height="72" class="svg-accent--slate" />
                <text x="522" y="232" text-anchor="middle" class="svg-node-title">Pekerjaan Tim Internal / Mutasi / Pemutihan</text>
                <text x="522" y="252" text-anchor="middle" class="svg-node-sub">Tanpa Draf PO — Pelaksana default Tim Internal Sarpras → langsung ke BA</text>

                <path d="M 728 240 L 748 240 L 748 162 L 766 162" fill="none" stroke="#64748b" stroke-width="1.5" marker-end="url(#arrow-slate)" />

                <!-- Converge: Isi BA & Foto -->
                <rect x="768" y="106" width="196" height="82" rx="4" class="svg-node svg-node--card" />
                <rect x="768" y="106" width="3" height="82" class="svg-accent--green" />
                <text x="866" y="133" text-anchor="middle" class="svg-node-title">Isi BA &amp; Foto Hasil</text>
                <text x="866" y="152" text-anchor="middle" class="svg-node-sub">Cetak PDF BA → TTD 3 Pihak</text>
                <text x="866" y="168" text-anchor="middle" class="svg-node-sub">→ Upload Scan BAST</text>

                <line x1="866" y1="188" x2="866" y2="212" stroke="#64748b" stroke-width="1.5" marker-end="url(#arrow-slate)" />

                <!-- Final Archive & Laporan -->
                <rect x="768" y="214" width="196" height="64" rx="4" class="svg-node svg-node--navy" />
                <text x="866" y="241" text-anchor="middle" class="svg-node-title-light">Arsip &amp; Menu Laporan</text>
                <text x="866" y="260" text-anchor="middle" class="svg-node-sub-light">Cetak PDF &amp; Excel (.xlsx)</text>
              </svg>
            </div>
          </div>
        </article>
      </section>

      <!-- SECTION 4: BAGIAN 1 — JALUR, SLO & 5 KATEGORI TIKET -->
      <section id="bagian-1" class="manual-block">
        <div class="block-heading">
          <span class="block-step tabular-nums">04</span>
          <div>
            <h2 class="block-title">Bagian 1 — Penjelasan Kategori, Jalur &amp; SLO</h2>
            <p class="block-sub">Ringkasan padat tentang cara pengajuan tiket bekerja sampai titik persetujuan KD.</p>
          </div>
        </div>

        <!-- Ringkasan 4 Jalur -->
        <div v-if="filteredRouting.length" class="doc-card">
          <h3 class="doc-card-title">A. Empat Jalur Persetujuan Tiket</h3>
          <div class="routing-cards-grid">
            <div v-for="rt in filteredRouting" :key="rt.code" class="clean-subcard">
              <div class="subcard-top">
                <span class="pill pill-blue">{{ rt.code }}</span>
                <span class="subcard-who">{{ rt.who }}</span>
              </div>
              <h4>{{ rt.title }}</h4>
              <div class="path-strip">{{ rt.path }}</div>
              <p>{{ rt.note }}</p>
            </div>
          </div>
        </div>

        <!-- Ringkasan SLO -->
        <div v-if="showSloBlock" class="doc-card">
          <h3 class="doc-card-title">B. Target Waktu SLO (Per Perpindahan Tahapan)</h3>
          <p class="doc-card-desc">
            Untuk melihat sisa waktu &amp; riwayat perpindahan tahapan pada suatu tiket, cukup lihat panel
            <strong>Pelacakan SLO</strong> di kolom kanan atau bagian <strong>Riwayat Aktivitas</strong> pada halaman Detail Tiket.
          </p>
          <div class="slo-three-grid">
            <div v-for="sr in SLO_SIMPLE_RULES" :key="sr.stage" class="clean-subcard">
              <h4>{{ sr.stage }}</h4>
              <p>{{ sr.desc }}</p>
            </div>
          </div>

          <!-- Status Sinkronisasi Master Data SLO & Filter Prosedur -->
          <div class="slo-sync-bar">
            <div class="slo-sync-info">
              <span v-if="sloLoading" class="sync-pill sync-pill--loading">
                <Loader2 :size="14" :stroke-width="1.75" class="icon-spin" />
                <span>Menyinkronkan Master Data SLO...</span>
              </span>
              <span v-else-if="sloSyncError" class="sync-pill sync-pill--warn">
                <AlertTriangle :size="14" :stroke-width="1.75" />
                <span>Gagal memuat Master Data — menampilkan standar bawaan</span>
              </span>
              <span v-else class="sync-pill sync-pill--ok">
                <span class="sync-dot"></span>
                <span>Tersinkron langsung dari Master Data SLO</span>
              </span>
              <span v-if="sloUpdatedLabel" class="slo-sync-time tabular-nums">Pembaruan terakhir Master Data: {{ sloUpdatedLabel }}</span>
            </div>
            <div class="slo-sync-actions print-hide">
              <button
                type="button"
                class="btn btn-outline btn-xs"
                :disabled="sloLoading"
                @click="fetchSloConfigs"
                title="Muat ulang target waktu terbaru dari Master Data SLO"
              >
                <RefreshCw :size="14" :stroke-width="1.75" :class="{ 'icon-spin': sloLoading }" />
                <span>Segarkan</span>
              </button>
              <router-link v-if="canManageSlo" to="/master-data/slo" class="slo-manage-link">
                <span>Kelola Master SLO</span>
                <ArrowRight :size="14" :stroke-width="1.75" />
              </router-link>
            </div>
          </div>

          <div v-if="sloGroupedRows.length" class="slo-proc-tabs print-hide">
            <button
              type="button"
              class="slo-proc-tab"
              :class="{ active: selectedSloProc === 'all' }"
              @click="selectedSloProc = 'all'"
            >
              Semua Prosedur
            </button>
            <button
              v-for="grp in sloAllProcTabs"
              :key="grp.proc"
              type="button"
              class="slo-proc-tab"
              :class="{ active: selectedSloProc === grp.proc }"
              @click="selectedSloProc = grp.proc"
            >
              <component :is="getProcIcon(grp.proc)" :size="14" :stroke-width="1.75" />
              <span>{{ grp.label }}</span>
            </button>
          </div>

          <div class="table-scroll">
            <table v-if="sloGroupedRows.length" class="clean-table">
              <thead>
                <tr>
                  <th>Prosedur</th>
                  <th>Tingkat Urgensi</th>
                  <th>Batas ASP Wilayah</th>
                  <th>Batas KD Sarpras</th>
                  <th>Jatah Revisi Pemohon</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <template v-for="grp in sloGroupedRows" :key="grp.proc">
                  <tr
                    v-for="(row, rIdx) in grp.rows"
                    :key="row.id"
                    :class="{ 'row-slo-inactive': !row.is_active }"
                  >
                    <td v-if="rIdx === 0" :rowspan="grp.rows.length" class="slo-proc-cell">
                      <span class="pill pill-slate">{{ grp.label }}</span>
                    </td>
                    <td>
                      <span class="urgency-tag" :class="'urg-' + row.urgency_level">
                        {{ formatUrgencyLabel(row.urgency_level, row.urgency_label) }}
                      </span>
                    </td>
                    <td class="tabular-nums">{{ formatSloDuration(row.asp_target_hours) }}</td>
                    <td class="tabular-nums">{{ formatSloDuration(row.kd_target_hours) }}</td>
                    <td class="tabular-nums">{{ formatSloDuration(row.revision_target_hours) }}</td>
                    <td>
                      <span class="pill" :class="row.is_active ? 'pill-green' : 'pill-slate'">
                        <span class="pill-dot" :class="row.is_active ? 'dot-green' : 'dot-slate'"></span>
                        <span>{{ row.is_active ? 'Aktif' : 'Nonaktif' }}</span>
                      </span>
                    </td>
                  </tr>
                </template>
              </tbody>
            </table>

            <!-- Fallback apabila offline/gagal memanggil API Master SLO -->
            <table v-else class="clean-table">
              <thead>
                <tr>
                  <th>Tingkat Urgensi</th>
                  <th>Batas ASP Wilayah</th>
                  <th>Batas KD Sarpras</th>
                  <th>Jatah Revisi Pemohon</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="t in SLO_DEFAULT_TARGETS" :key="t.urgency">
                  <td><strong>{{ t.urgency }}</strong></td>
                  <td class="tabular-nums">{{ t.asp }}</td>
                  <td class="tabular-nums">{{ t.kd }}</td>
                  <td class="tabular-nums">{{ t.rev }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Tabel Perbandingan 5 Kategori Tiket -->
        <div v-if="filteredCategories.length" class="doc-card">
          <h3 class="doc-card-title">C. Perbandingan 5 Kategori Tiket (Beserta Kasus Pemeliharaan)</h3>
          <p class="doc-card-desc">Setiap kategori memiliki isian formulir dan hasil Berita Acara (BAST) tersendiri.</p>
          <div class="table-scroll">
            <table class="clean-table clean-table--comfortable">
              <thead>
                <tr>
                  <th style="width:190px;">Kategori</th>
                  <th style="width:165px;">Asal Pengajuan</th>
                  <th>Yang Diisi Saat Mengajukan</th>
                  <th>Hasil di Detail &amp; Berita Acara</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="c in filteredCategories" :key="c.key" :class="{ 'row-highlight-amber': c.special }">
                  <td>
                    <span class="cat-cell-title">
                      <component :is="getIconComponent(c.iconKey)" :size="14" :stroke-width="1.75" class="cat-cell-icon" />
                      <span>{{ c.name }}</span>
                    </span>
                  </td>
                  <td>
                    <span class="pill" :class="c.special ? 'pill-amber' : 'pill-slate'">{{ c.origin }}</span>
                  </td>
                  <td>{{ c.inputFocus }}</td>
                  <td>{{ c.outputBast }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- SECTION 5: BAGIAN 2 — PO, BAST & LAPORAN -->
      <section id="bagian-2" class="manual-block">
        <div class="block-heading">
          <span class="block-step block-step--green tabular-nums">05</span>
          <div>
            <h2 class="block-title">Bagian 2 — Penjelasan PO, Berita Acara &amp; Laporan</h2>
            <p class="block-sub">Langkah tindak lanjut yang seragam setelah pengajuan disetujui KD Sarpras.</p>
          </div>
        </div>

        <div v-if="filteredPart2Steps.length" class="part2-steps-grid">
          <article
            v-for="step in filteredPart2Steps"
            :key="step.title"
            class="part2-card"
            :class="`part2-card--${step.tone}`"
          >
            <span class="pill pill-slate">{{ step.badge }}</span>
            <h3>{{ step.title }}</h3>
            <p>{{ step.summary }}</p>
          </article>
        </div>

        <div class="doc-card doc-card--report-note">
          <h3 class="doc-card-title">Menu Laporan &amp; Hak Cetak Sesuai Peran</h3>
          <ul class="clean-bullets">
            <li><strong>Kepala Sekolah:</strong> Membuka <em>Laporan Unit</em> (terkunci khusus unit sekolahnya).</li>
            <li><strong>ASP Wilayah:</strong> Membuka <em>Laporan Wilayah</em> (terbatas unit di wilayah kerjanya).</li>
            <li><strong>Admin &amp; KD Sarpras:</strong> Membuka <em>Laporan Sarpras</em> mencakup seluruh unit YGPKB.</li>
            <li><strong>Koordinator SKI &amp; Utama:</strong> Membuka <em>Laporan Eksekutif</em> (12 Sekolah untuk SKI; Semua Unit untuk Koordinator Utama).</li>
            <li><strong>Departemen YGPKB:</strong> Tidak menggunakan menu Laporan maupun Jadwal Preventif; cukup memantau progres pengajuannya masing-masing di Daftar Tiket.</li>
          </ul>
        </div>
      </section>

      <!-- Bottom Return Action -->
      <footer class="manual-bottom-bar print-hide">
        <span class="bottom-copy">© 2026 SIPARAS YGPKB · Manual Book Resmi</span>
        <button type="button" class="btn btn-primary btn-sm" @click="goHome">
          <ArrowLeft :size="14" :stroke-width="1.75" />
          <span>Kembali ke Home</span>
        </button>
      </footer>
    </main>

    <ToastNotification />
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { useRouter } from 'vue-router';
import {
  Sun, Moon, Download, Loader2, ArrowLeft, ArrowRight, BookOpen, UserCheck,
  Search, X, Lightbulb, ChevronDown, BarChart3, AlertTriangle, RefreshCw,
  School, Building2, ShieldCheck, Briefcase, Settings, Package,
  Wrench, ShoppingCart, Truck, Trash2, Calendar,
} from 'lucide-vue-next';
import { useAuthStore } from '@/stores/auth';
import api from '@/services/api';
import { useToast } from '@/composables/useToast';
import { downloadApiFile } from '@/utils/downloadFile';
import { formatUrgencyLabel } from '@/utils/sloFormat';
import ToastNotification from '@/components/ToastNotification.vue';
import {
  MANUAL_ROLE_LABELS,
  ROLE_TO_POV_ID,
  MANUAL_GOALS,
  TICKETING_POV_FLOWS,
  ROUTING_SUMMARY,
  SLO_SIMPLE_RULES,
  SLO_DEFAULT_TARGETS,
  CATEGORY_COMPARISON_TABLE,
  PART2_STEPS_SIMPLE,
} from '@/data/manualBookData';

const router = useRouter();
const authStore = useAuthStore();
const toast = useToast();

const userRole = computed(() => authStore.user?.role || '');
const activeRoleLabel = computed(() => MANUAL_ROLE_LABELS[userRole.value] || userRole.value || 'Pengguna');

const isDark = ref(localStorage.getItem('siparas-dark') === 'true');
watch(
  isDark,
  (val) => {
    document.documentElement.classList.toggle('dark', val);
  },
  { immediate: true }
);
const toggleDark = () => {
  isDark.value = !isDark.value;
  localStorage.setItem('siparas-dark', String(isDark.value));
};

const searchQuery = ref('');
const isSearching = computed(() => searchQuery.value.trim().length > 0);
const normalizedQuery = computed(() => searchQuery.value.trim().toLowerCase());
const downloadingPdf = ref(false);

const defaultPovId = ROLE_TO_POV_ID[authStore.user?.role] || 'pov-kepsek';
const openPovs = ref(new Set([defaultPovId]));
const isSharedOpen = ref(true);

const canManageSlo = computed(() =>
  ['superadmin', 'kd_sarpras', 'admin_sarpras'].includes(userRole.value)
);

const sloConfigs = ref([]);
const sloLoading = ref(false);
const sloSyncError = ref(false);
const selectedSloProc = ref('all');

const ICON_MAP = {
  school: School,
  building: Building2,
  shield: ShieldCheck,
  briefcase: Briefcase,
  settings: Settings,
  chart: BarChart3,
  wrench: Wrench,
  cart: ShoppingCart,
  truck: Truck,
  trash: Trash2,
  calendar: Calendar,
};
const getIconComponent = (key) => ICON_MAP[key] || BookOpen;

const SLO_PROC_ORDER = ['perbaikan', 'pengadaan', 'mutasi', 'pemutihan', 'pemeliharaan'];
const SLO_PROC_LABELS = {
  perbaikan: 'Perbaikan',
  pengadaan: 'Pengadaan',
  mutasi: 'Mutasi Aset',
  pemutihan: 'Pemutihan',
  pemeliharaan: 'Pemeliharaan',
};
const PROC_ICON_MAP = {
  perbaikan: Wrench,
  pengadaan: ShoppingCart,
  mutasi: Truck,
  pemutihan: Trash2,
  pemeliharaan: Calendar,
};
const getProcIcon = (proc) => PROC_ICON_MAP[proc] || Wrench;

const formatSloDuration = (totalHours) => {
  const hrs = Number(totalHours || 0);
  if (hrs <= 0) return '—';
  if (hrs < 24) return `${hrs} Jam`;
  const days = Math.floor(hrs / 24);
  const rem = hrs % 24;
  return rem === 0
    ? `${days} Hari (${hrs} Jam)`
    : `${days} Hari ${rem} Jam (${hrs} Jam)`;
};

const sloUpdatedLabel = computed(() => {
  if (!sloConfigs.value.length) return '';
  let maxMs = 0;
  for (const cfg of sloConfigs.value) {
    if (cfg.updated_at) {
      const ms = new Date(cfg.updated_at).getTime();
      if (!Number.isNaN(ms) && ms > maxMs) maxMs = ms;
    }
  }
  if (!maxMs) return '';
  return new Date(maxMs).toLocaleString('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    timeZone: 'Asia/Jakarta',
  }) + ' WIB';
});

const fetchSloConfigs = async () => {
  if (sloLoading.value) return;
  sloLoading.value = true;
  sloSyncError.value = false;
  try {
    const res = await api.get('/master/slos');
    sloConfigs.value = Array.isArray(res?.data) ? res.data : [];
  } catch {
    sloSyncError.value = true;
  } finally {
    sloLoading.value = false;
  }
};

const sloAllProcTabs = computed(() => {
  const present = new Set(sloConfigs.value.map(c => c.procedure_type));
  return SLO_PROC_ORDER
    .filter(p => present.has(p))
    .map(p => ({ proc: p, label: SLO_PROC_LABELS[p] || p }));
});

const sloGroupedRows = computed(() => {
  if (!sloConfigs.value.length) return [];
  const groups = [];
  for (const proc of SLO_PROC_ORDER) {
    if (selectedSloProc.value !== 'all' && selectedSloProc.value !== proc && !isSearching.value) {
      continue;
    }
    const rows = sloConfigs.value.filter(cfg => {
      if (cfg.procedure_type !== proc) return false;
      if (!isSearching.value) return true;
      const text = `${SLO_PROC_LABELS[proc] || proc} ${formatUrgencyLabel(cfg.urgency_level, cfg.urgency_label)} ${formatSloDuration(cfg.asp_target_hours)} ${formatSloDuration(cfg.kd_target_hours)} ${formatSloDuration(cfg.revision_target_hours)} ${cfg.is_active ? 'aktif' : 'nonaktif'}`.toLowerCase();
      return text.includes(normalizedQuery.value) || 'slo target waktu revisi master'.includes(normalizedQuery.value);
    });
    if (rows.length) {
      groups.push({ proc, label: SLO_PROC_LABELS[proc] || proc, rows });
    }
  }
  return groups;
});

const handleWindowFocus = () => {
  if (document.visibilityState === 'visible') {
    fetchSloConfigs();
  }
};

const goHome = () => {
  router.push('/dashboard');
};

onMounted(() => {
  window.scrollTo(0, 0);
  document.title = 'Manual Book SIPARAS — YGPKB';
  fetchSloConfigs();
  window.addEventListener('focus', fetchSloConfigs);
  document.addEventListener('visibilitychange', handleWindowFocus);
});

onUnmounted(() => {
  document.title = 'SIPARAS — YGPKB';
  window.removeEventListener('focus', fetchSloConfigs);
  document.removeEventListener('visibilitychange', handleWindowFocus);
});

const downloadPdfManual = async () => {
  if (downloadingPdf.value) return;
  downloadingPdf.value = true;
  try {
    await downloadApiFile('/manual-book/pdf', {}, 'Manual-Book-SIPARAS-YGPKB.pdf');
    toast.success('Manual Book PDF resmi berhasil diunduh.');
  } catch (err) {
    toast.error(err?.message || 'Gagal mengunduh Manual Book PDF.');
  } finally {
    downloadingPdf.value = false;
  }
};

const isPovOpen = (id) => isSearching.value || openPovs.value.has(id);
const togglePov = (id) => {
  const next = new Set(openPovs.value);
  if (next.has(id)) next.delete(id);
  else next.add(id);
  openPovs.value = next;
};
const setAllPovs = (open) => {
  openPovs.value = open ? new Set(TICKETING_POV_FLOWS.map(p => p.id)) : new Set();
};

const matches = (item) => !isSearching.value || JSON.stringify(item).toLowerCase().includes(normalizedQuery.value);

const filteredPovFlows = computed(() => TICKETING_POV_FLOWS.filter(matches));
const filteredRouting = computed(() => ROUTING_SUMMARY.filter(matches));
const showSloBlock = computed(() => !isSearching.value || matches(SLO_SIMPLE_RULES) || matches(SLO_DEFAULT_TARGETS) || sloGroupedRows.value.length > 0 || 'slo target waktu revisi master'.includes(normalizedQuery.value));
const filteredCategories = computed(() => CATEGORY_COMPARISON_TABLE.filter(matches));
const filteredPart2Steps = computed(() => PART2_STEPS_SIMPLE.filter(matches));
</script>

<style scoped>
.manual-shell {
  min-height: 100vh;
  background: var(--bg-page, #f1f5f9);
  color: var(--text-primary, #0f172a);
  font-size: 14px;
  line-height: 1.6;
}
.manual-shell.dark {
  color-scheme: dark;
  --bg-page: #111113;
  --bg-card: #18191c;
  --bg-surface-subtle: #202226;
  --bg-hover: #282b30;
  --text-primary: #f1f3f7;
  --text-secondary: #a6adbb;
  --text-muted: #767f90;
  --border-color: #2a303c;
  --border-subtle: #202530;
  background: #111113;
  color: #f1f3f7;
}
.manual-shell.dark .form-input {
  background: #121316;
  border-color: #343b49;
  color: #f1f3f7;
}
.manual-shell.dark .btn-outline {
  border-color: #2a303c;
  color: #f1f3f7;
  background: #18191c;
}
.manual-shell.dark .btn-outline:hover {
  background: #282b30;
  border-color: #60a5fa;
  color: #60a5fa;
}

.icon-spin {
  animation: manualSpin 0.9s linear infinite;
}
@keyframes manualSpin {
  to { transform: rotate(360deg); }
}

/* Top Navigation Bar (Standalone) */
.manual-topbar {
  position: sticky;
  top: 0;
  z-index: 60;
  background: var(--bg-card, #ffffff);
  border-bottom: 1px solid var(--border-color, #cbd5e1);
}
.manual-topbar-inner {
  max-width: 1120px;
  margin: 0 auto;
  padding: 0.65rem 1.25rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.85rem;
  flex-wrap: wrap;
}
.manual-brand {
  display: flex;
  align-items: center;
  gap: 0.65rem;
}
.manual-brand-logo {
  width: 36px;
  height: 36px;
  padding: 4px;
  background: #0f2347;
  object-fit: contain;
  border-radius: 5px;
  flex-shrink: 0;
}
.manual-shell.dark .manual-brand-logo {
  background: #0a0a0c;
  border: 1px solid #2a303c;
}
.manual-brand-title {
  font-size: 0.96rem;
  font-weight: 700;
  color: var(--text-primary);
  line-height: 1.2;
}
.manual-brand-sub {
  font-size: 0.72rem;
  color: var(--text-muted);
}

.manual-quick-links {
  display: flex;
  align-items: center;
  gap: 0.25rem;
}
.quick-nav-link {
  padding: 0.32rem 0.65rem;
  border-radius: var(--radius-sm, 4px);
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--text-secondary);
  text-decoration: none;
  transition: background 0.15s, color 0.15s;
}
.quick-nav-link:hover {
  background: var(--bg-hover, rgba(26, 58, 107, 0.06));
  color: var(--color-primary, #1a3a6b);
}
.manual-shell.dark .quick-nav-link:hover {
  background: rgba(96, 165, 250, 0.12);
  color: #93c5fd;
}

.manual-topbar-actions {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  flex-wrap: wrap;
}
.btn-icon-only {
  width: 32px;
  padding: 0;
  justify-content: center;
}
.manual-home-btn {
  font-weight: 600;
}

/* Main Reading Canvas */
.manual-container {
  max-width: 1120px;
  margin: 0 auto;
  padding: 1.25rem 1.25rem 2.75rem 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 1.65rem;
}

/* Hero Card (Header Dokumen ERP) */
.manual-hero-card {
  background: var(--bg-card, #ffffff);
  border: 1px solid var(--border-color, #cbd5e1);
  border-radius: var(--radius-lg, 6px);
  padding: 1.25rem 1.4rem;
}
.manual-hero-meta {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  flex-wrap: wrap;
  margin-bottom: 0.6rem;
}
.hero-tag,
.hero-role-tag {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.72rem;
  font-weight: 600;
  padding: 0.18rem 0.55rem;
  border-radius: var(--radius-sm, 4px);
  border: 1px solid var(--border-color, #cbd5e1);
  background: var(--bg-page, #f1f5f9);
  color: var(--text-secondary);
}
.hero-tag {
  border-color: rgba(26, 58, 107, 0.28);
  background: rgba(26, 58, 107, 0.06);
  color: var(--color-primary, #1a3a6b);
}
.manual-shell.dark .hero-tag {
  border-color: rgba(96, 165, 250, 0.35);
  background: rgba(59, 130, 246, 0.14);
  color: #93c5fd;
}

.hero-title {
  margin: 0;
  font-size: 1.42rem;
  font-weight: 700;
  letter-spacing: -0.015em;
  color: var(--text-primary);
}
.hero-lead {
  margin: 0.45rem 0 0 0;
  font-size: 0.88rem;
  color: var(--text-secondary);
  max-width: 780px;
}

.hero-search-row {
  margin-top: 1rem;
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
}
.search-box {
  position: relative;
  display: flex;
  align-items: center;
}
.search-icon {
  position: absolute;
  left: 0.78rem;
  color: var(--text-muted);
  pointer-events: none;
}
.search-input {
  padding-left: 2.3rem;
  padding-right: 2.2rem;
  font-size: 0.86rem;
  height: 36px;
}
.search-clear {
  position: absolute;
  right: 0.55rem;
  background: transparent;
  border: none;
  color: var(--text-muted);
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0.2rem;
}
.search-clear:hover { color: var(--text-primary); }
.search-hint {
  font-size: 0.78rem;
  color: var(--text-muted);
}

/* Section Blocks */
.manual-block {
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
  scroll-margin-top: 72px;
}
.block-heading {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
}
.block-heading--between {
  justify-content: space-between;
  flex-wrap: wrap;
}
.block-heading-left {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  flex: 1;
  min-width: 240px;
}
.block-step {
  width: 28px;
  height: 28px;
  border-radius: var(--radius-sm, 4px);
  background: var(--color-primary, #1a3a6b);
  color: #fff;
  font-size: 0.76rem;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  margin-top: 2px;
}
.block-step--green { background: #15803d; }
.block-title {
  margin: 0;
  font-size: 1.12rem;
  font-weight: 700;
  color: var(--text-primary);
}
.block-sub {
  margin: 0.18rem 0 0 0;
  font-size: 0.84rem;
  color: var(--text-muted);
}
.block-controls {
  display: flex;
  align-items: center;
  gap: 0.4rem;
}

/* Goals Grid */
.goals-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.9rem;
}
.goal-card {
  background: var(--bg-card, #ffffff);
  border: 1px solid var(--border-color, #cbd5e1);
  border-radius: var(--radius-lg, 6px);
  padding: 1.05rem 1.15rem;
  display: flex;
  flex-direction: column;
  gap: 0.55rem;
}
.goal-card--blue { border-left: 3px solid var(--color-primary, #1a3a6b); }
.goal-card--green { border-left: 3px solid #15803d; }
.goal-badge {
  font-size: 0.84rem;
  font-weight: 700;
  color: var(--text-primary);
}
.goal-statement {
  margin: 0;
  font-size: 0.86rem;
  color: var(--text-secondary);
}
.goal-list {
  margin: 0;
  padding-left: 1.15rem;
  font-size: 0.82rem;
  color: var(--text-secondary);
  display: flex;
  flex-direction: column;
  gap: 0.28rem;
}

/* Vector SVG Flowchart Canvas */
.diagram-card,
.shared-diagram-card,
.pov-accordion,
.doc-card {
  background: var(--bg-card, #ffffff);
  border: 1px solid var(--border-color, #cbd5e1);
  border-radius: var(--radius-lg, 6px);
  padding: 1.05rem 1.15rem;
}
.pov-accordion,
.shared-diagram-card {
  padding: 0;
  overflow: hidden;
}
.pov-accordion.is-active-role {
  border-color: var(--color-primary, #1a3a6b);
  box-shadow: inset 3px 0 0 var(--color-primary, #1a3a6b);
}

.mobile-swipe-hint {
  display: none;
  align-items: center;
  gap: 0.35rem;
  margin: 0 0 0.6rem 0;
  font-size: 0.78rem;
  color: var(--text-muted);
}
.svg-scroll-frame {
  width: 100%;
  overflow-x: auto;
}
.flowchart-svg {
  width: 100%;
  min-width: 740px;
  height: auto;
  display: block;
}
.pov-mini-svg {
  width: 100%;
  min-width: 700px;
  height: auto;
  display: block;
}

/* SVG Styles (Corporate SOP Monochrome Slate + Navy YGPKB) */
.svg-zone { fill: #f8fafc; stroke: #cbd5e1; stroke-width: 1; }
.svg-zone-divider { stroke: #cbd5e1; stroke-width: 1; }
.manual-shell.dark .svg-zone { fill: #121316; stroke: #2a303c; }
.manual-shell.dark .svg-zone-divider { stroke: #2a303c; }

.svg-zone-title { font-size: 10.5px; font-weight: 700; letter-spacing: 0.05em; }
.svg-text-navy { fill: #1a3a6b; }
.svg-text-green { fill: #15803d; }
.svg-text-muted { fill: #475569; }
.manual-shell.dark .svg-text-navy { fill: #93c5fd; }
.manual-shell.dark .svg-text-green { fill: #86efac; }
.manual-shell.dark .svg-text-muted { fill: #a6adbb; }

.svg-node { stroke-width: 1.25; }
.svg-node--card { fill: #ffffff; stroke: #cbd5e1; }
.svg-node--dashed { fill: #ffffff; stroke: #94a3b8; stroke-dasharray: 4,3; }
.svg-node--navy { fill: #1a3a6b; stroke: #1a3a6b; }
.svg-diamond { fill: #ffffff; stroke: #1a3a6b; stroke-width: 1.5; }

.manual-shell.dark .svg-node--card { fill: #18191c; stroke: #2a303c; }
.manual-shell.dark .svg-node--dashed { fill: #18191c; stroke: #3f4859; }
.manual-shell.dark .svg-node--navy { fill: #1d4ed8; stroke: #2563eb; }
.manual-shell.dark .svg-diamond { fill: #202226; stroke: #60a5fa; }

.svg-accent--navy { fill: #1a3a6b; }
.svg-accent--amber { fill: #d97706; }
.svg-accent--green { fill: #15803d; }
.svg-accent--slate { fill: #64748b; }

.svg-mini-box { fill: #ffffff; stroke: #cbd5e1; stroke-width: 1.25; }
.svg-mini-box--dashed { stroke: #94a3b8; }
.manual-shell.dark .svg-mini-box { fill: #18191c; stroke: #2a303c; }
.manual-shell.dark .svg-mini-box--dashed { stroke: #3f4859; }

.svg-top-blue, .svg-top-indigo { fill: #1a3a6b; }
.svg-top-purple { fill: #64748b; }
.svg-top-green, .svg-top-teal { fill: #15803d; }
.manual-shell.dark .svg-top-blue,
.manual-shell.dark .svg-top-indigo { fill: #60a5fa; }

.svg-node-title { font-size: 12.5px; font-weight: 700; fill: #0f172a; font-family: inherit; }
.svg-node-sub { font-size: 10.8px; fill: #475569; font-family: inherit; }
.svg-node-title-light { font-size: 12.5px; font-weight: 700; fill: #ffffff; font-family: inherit; }
.svg-node-sub-light { font-size: 10.8px; fill: #cbd5e1; font-family: inherit; }
.svg-diamond-text { font-size: 11px; font-weight: 700; fill: #1a3a6b; font-family: inherit; }
.svg-edge-lbl { font-size: 10.5px; font-weight: 700; font-family: inherit; }

.manual-shell.dark .svg-node-title { fill: #f1f5f9; }
.manual-shell.dark .svg-node-sub { fill: #a8b8cd; }
.manual-shell.dark .svg-diamond-text { fill: #93c5fd; }

/* POV Accordions */
.pov-stack {
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}
.pov-head-btn {
  width: 100%;
  background: transparent;
  border: none;
  padding: 0.9rem 1.1rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.85rem;
  cursor: pointer;
  text-align: left;
  color: inherit;
  font-family: inherit;
}
.pov-head-left {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  flex: 1;
}
.pov-icon-box {
  width: 30px;
  height: 30px;
  border-radius: var(--radius-sm, 4px);
  border: 1px solid var(--border-color, #cbd5e1);
  background: var(--bg-page, #f1f5f9);
  color: var(--color-primary, #1a3a6b);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  margin-top: 1px;
}
.pov-icon-box--green {
  color: #15803d;
  border-color: #bbf7d0;
  background: #f0fdf4;
}
.manual-shell.dark .pov-icon-box {
  color: #93c5fd;
}
.manual-shell.dark .pov-icon-box--green {
  color: #86efac;
  background: rgba(22, 163, 74, 0.14);
  border-color: rgba(22, 163, 74, 0.3);
}
.pov-head-title-row {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  flex-wrap: wrap;
}
.pov-head-title {
  font-size: 0.94rem;
  font-weight: 700;
  color: var(--text-primary);
}
.pov-you-pill {
  font-size: 0.7rem;
  font-weight: 700;
  padding: 1px 7px;
  border-radius: var(--radius-sm, 4px);
  background: var(--color-primary, #1a3a6b);
  color: #fff;
}
.pov-route-pill,
.shared-pill {
  font-size: 0.7rem;
  font-weight: 600;
  padding: 1px 7px;
  border-radius: var(--radius-sm, 4px);
  background: var(--bg-page);
  border: 1px solid var(--border-color);
  color: var(--text-secondary);
}
.shared-pill {
  background: #f0fdf4;
  border-color: #bbf7d0;
  color: #166534;
}
.manual-shell.dark .shared-pill { background: rgba(22, 163, 74, 0.16); color: #86efac; border-color: rgba(22, 163, 74, 0.35); }

.pov-head-purpose {
  margin: 0.25rem 0 0 0;
  font-size: 0.84rem;
  color: var(--text-secondary);
}
.collapse-chevron {
  width: 28px;
  height: 28px;
  border-radius: var(--radius-sm, 4px);
  background: var(--bg-page);
  border: 1px solid var(--border-color);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: var(--text-muted);
  flex-shrink: 0;
  transition: transform 0.2s;
}
.collapse-chevron.open {
  transform: rotate(180deg);
  color: var(--color-primary, #1a3a6b);
}
.pov-content {
  padding: 0.9rem 1.1rem 1.05rem 1.1rem;
  border-top: 1px solid var(--border-color);
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  background: var(--bg-surface-subtle, rgba(148, 163, 184, 0.04));
}
.pov-bullets {
  margin: 0;
  padding-left: 1.2rem;
  font-size: 0.84rem;
  color: var(--text-secondary);
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

/* Explanation Cards & Tables */
.doc-card {
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}
.doc-card-title {
  margin: 0;
  font-size: 0.98rem;
  font-weight: 700;
  color: var(--text-primary);
}
.doc-card-desc {
  margin: -0.3rem 0 0 0;
  font-size: 0.84rem;
  color: var(--text-secondary);
}

.routing-cards-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.8rem;
}
.slo-three-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.8rem;
}
.clean-subcard {
  background: var(--bg-page);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-md, 5px);
  padding: 0.85rem 0.95rem;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}
.clean-subcard h4 { margin: 0; font-size: 0.88rem; font-weight: 700; color: var(--text-primary); }
.clean-subcard p { margin: 0; font-size: 0.82rem; color: var(--text-secondary); }
.subcard-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  flex-wrap: wrap;
}
.subcard-who { font-size: 0.76rem; font-weight: 600; color: var(--text-muted); }
.path-strip {
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--color-primary, #1a3a6b);
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-sm, 4px);
  padding: 0.32rem 0.55rem;
}
.manual-shell.dark .path-strip { color: #93c5fd; }

.pill {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  font-size: 0.72rem;
  font-weight: 600;
  padding: 2px 7px;
  border-radius: var(--radius-sm, 4px);
  border: 1px solid transparent;
  width: fit-content;
}
.pill-dot,
.sync-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  flex-shrink: 0;
}
.dot-green, .sync-dot { background: #16a34a; }
.dot-slate { background: #64748b; }
.urgency-tag {
  display: inline-block;
  font-size: 0.74rem;
  font-weight: 600;
  padding: 2px 7px;
  border-radius: var(--radius-sm, 4px);
  border: 1px solid transparent;
  white-space: nowrap;
}
.urg-tinggi_darurat { background: #fef2f2; color: #991b1b; border-color: #fecaca; }
.urg-sedang         { background: #fffbeb; color: #92400e; border-color: #fde68a; }
.urg-rendah         { background: #f0fdf4; color: #065f46; border-color: #bbf7d0; }
.manual-shell.dark .urg-tinggi_darurat { background: rgba(220, 38, 38, 0.14); color: #fca5a5; border-color: rgba(220, 38, 38, 0.3); }
.manual-shell.dark .urg-sedang         { background: rgba(217, 119, 6, 0.14); color: #fcd34d; border-color: rgba(217, 119, 6, 0.3); }
.manual-shell.dark .urg-rendah         { background: rgba(22, 163, 74, 0.14); color: #86efac; border-color: rgba(22, 163, 74, 0.3); }
.pill-blue { background: #eff6ff; color: #1e40af; border-color: #bfdbfe; }
.pill-amber { background: #fffbeb; color: #92400e; border-color: #fde68a; }
.pill-green { background: #f0fdf4; color: #166534; border-color: #bbf7d0; }
.pill-slate { background: var(--bg-card); border-color: var(--border-color); color: var(--text-secondary); }
.manual-shell.dark .pill-blue { background: rgba(59, 130, 246, 0.16); color: #93c5fd; border-color: rgba(59, 130, 246, 0.32); }
.manual-shell.dark .pill-amber { background: rgba(245, 158, 11, 0.16); color: #fcd34d; border-color: rgba(245, 158, 11, 0.32); }
.manual-shell.dark .pill-green { background: rgba(22, 163, 74, 0.16); color: #86efac; border-color: rgba(22, 163, 74, 0.32); }

/* Sync Bar & Prosedur Tabs untuk Master Data SLO */
.slo-sync-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.65rem;
  flex-wrap: wrap;
  padding: 0.65rem 0.85rem;
  border-radius: var(--radius-md, 5px);
  background: var(--bg-page);
  border: 1px solid var(--border-color);
}
.slo-sync-info {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  flex-wrap: wrap;
}
.sync-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.74rem;
  font-weight: 600;
  padding: 2px 8px;
  border-radius: var(--radius-sm, 4px);
  border: 1px solid transparent;
}
.sync-pill--ok { background: #f0fdf4; color: #166534; border-color: #bbf7d0; }
.sync-pill--loading { background: #eff6ff; color: #1e40af; border-color: #bfdbfe; }
.sync-pill--warn { background: #fffbeb; color: #92400e; border-color: #fde68a; }
.manual-shell.dark .sync-pill--ok { background: rgba(22, 163, 74, 0.16); color: #86efac; border-color: rgba(22, 163, 74, 0.32); }
.manual-shell.dark .sync-pill--loading { background: rgba(59, 130, 246, 0.16); color: #93c5fd; border-color: rgba(59, 130, 246, 0.32); }
.manual-shell.dark .sync-pill--warn { background: rgba(245, 158, 11, 0.16); color: #fcd34d; border-color: rgba(245, 158, 11, 0.32); }
.slo-sync-time {
  font-size: 0.75rem;
  color: var(--text-muted);
}
.slo-sync-actions {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  flex-wrap: wrap;
}
.slo-manage-link {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  font-size: 0.78rem;
  font-weight: 600;
  color: var(--color-primary, #1a3a6b);
  text-decoration: none;
}
.slo-manage-link:hover { text-decoration: underline; }
.manual-shell.dark .slo-manage-link { color: #93c5fd; }

.slo-proc-tabs {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem;
}
.slo-proc-tab {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  padding: 0.3rem 0.65rem;
  border-radius: var(--radius-sm, 4px);
  border: 1px solid var(--border-color);
  background: var(--bg-page);
  color: var(--text-secondary);
  font-size: 0.76rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s;
}
.slo-proc-tab:hover { border-color: var(--color-primary, #1a3a6b); color: var(--color-primary, #1a3a6b); }
.slo-proc-tab.active { background: var(--color-primary, #1a3a6b); border-color: var(--color-primary, #1a3a6b); color: #ffffff; }
.manual-shell.dark .slo-proc-tab:hover { color: #93c5fd; border-color: #60a5fa; }
.manual-shell.dark .slo-proc-tab.active { background: #2563eb; border-color: #2563eb; }

.slo-proc-cell {
  vertical-align: middle !important;
  background: var(--bg-surface-subtle, rgba(148, 163, 184, 0.04));
  border-right: 1px solid var(--border-color);
  white-space: nowrap;
}
.row-slo-inactive td {
  opacity: 0.55;
}

.table-scroll {
  width: 100%;
  overflow-x: auto;
  border: 1px solid var(--border-color);
  border-radius: var(--radius-md, 5px);
}
.clean-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.82rem;
}
.clean-table th,
.clean-table td {
  padding: 0.55rem 0.75rem;
  text-align: left;
  border-bottom: 1px solid var(--border-subtle, var(--border-color));
  vertical-align: top;
}
.clean-table tbody tr:last-child td { border-bottom: none; }
.clean-table th {
  font-size: 0.72rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.03em;
  color: var(--text-secondary);
  background: var(--bg-page);
  border-bottom: 1px solid var(--border-color);
}
.clean-table--comfortable td { line-height: 1.5; }
.cat-cell-title {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  font-weight: 700;
  color: var(--text-primary);
}
.cat-cell-icon { color: var(--color-primary, #1a3a6b); flex-shrink: 0; }
.manual-shell.dark .cat-cell-icon { color: #93c5fd; }
.row-highlight-amber { background: rgba(245, 158, 11, 0.07); }

/* Part 2 Cards */
.part2-steps-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.85rem;
}
.part2-card {
  background: var(--bg-card, #ffffff);
  border: 1px solid var(--border-color, #cbd5e1);
  border-radius: var(--radius-lg, 6px);
  padding: 1rem 1.1rem;
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
}
.part2-card--blue { border-left: 3px solid #2563eb; }
.part2-card--teal { border-left: 3px solid #0d9488; }
.part2-card--green { border-left: 3px solid #15803d; }
.part2-card--navy { border-left: 3px solid #1a3a6b; }
.part2-card h3 { margin: 0.15rem 0 0 0; font-size: 0.94rem; font-weight: 700; color: var(--text-primary); }
.part2-card p { margin: 0; font-size: 0.84rem; color: var(--text-secondary); }

.clean-bullets {
  margin: 0;
  padding-left: 1.2rem;
  font-size: 0.86rem;
  color: var(--text-secondary);
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.manual-bottom-bar {
  padding-top: 1rem;
  border-top: 1px solid var(--border-color);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.85rem;
  flex-wrap: wrap;
}
.bottom-copy { font-size: 0.8rem; color: var(--text-muted); }

@media (max-width: 900px) {
  .manual-quick-links { display: none; }
  .goals-grid,
  .routing-cards-grid,
  .slo-three-grid,
  .part2-steps-grid { grid-template-columns: 1fr; }
}
@media (max-width: 720px) {
  .mobile-swipe-hint { display: inline-flex; }
  .hero-title { font-size: 1.25rem; }
  .manual-hero-card { padding: 1rem; }
}
@media print {
  .print-hide { display: none !important; }
  .manual-shell { background: #ffffff !important; color: #0f172a !important; }
  .manual-container { max-width: 100%; padding: 0; gap: 1.25rem; }
  .manual-hero-card,
  .goal-card,
  .diagram-card,
  .pov-accordion,
  .shared-diagram-card,
  .doc-card,
  .part2-card {
    break-inside: avoid;
    box-shadow: none !important;
  }
}
</style>
