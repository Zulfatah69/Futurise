@php
    $peserta = $user->peserta;
    $needsProfile = ! $peserta
        || blank($peserta->institusi)
        || blank($peserta->nomor_identitas)
        || blank($peserta->no_telepon);

    $statusBadges = [
        'draft'             => ['label' => 'Draft', 'cls' => 'badge-neutral'],
        'diajukan'          => ['label' => 'Diajukan', 'cls' => 'badge-info'],
        'dalam_pemeriksaan' => ['label' => 'Dalam Pemeriksaan', 'cls' => 'badge-info'],
        'perlu_revisi'      => ['label' => 'Perlu Revisi', 'cls' => 'badge-warn'],
        'lolos'             => ['label' => 'Lolos Kurasi', 'cls' => 'badge-success'],
        'tidak_lolos'       => ['label' => 'Tidak Lolos', 'cls' => 'badge-danger'],
    ];

    $publicationBadges = [
        'draft'                => ['label' => 'Draft Publikasi', 'cls' => 'badge-neutral'],
        'menunggu_persetujuan' => ['label' => 'Menunggu Persetujuan', 'cls' => 'badge-warn'],
        'terjadwal'            => ['label' => 'Terjadwal', 'cls' => 'badge-info'],
        'terbit'               => ['label' => 'Tayang di Showcase', 'cls' => 'badge-success'],
        'ditolak'              => ['label' => 'Perlu Penyesuaian', 'cls' => 'badge-danger'],
        'ditarik'              => ['label' => 'Ditarik', 'cls' => 'badge-neutral'],
    ];

    $categories = ($activeFestival && $activeFestival->kategoris->isNotEmpty())
        ? $activeFestival->kategoris->pluck('nama')->all()
        : [
            'Artificial Intelligence & Big Data',
            'Internet of Things & Hardware',
            'Software & Aplikasi Digital',
            'Energi Terbarukan & Lingkungan',
            'Teknologi Pendidikan & Sosial',
        ];

    $readinessStages = [
        'Ide / Konsep',
        'Prototipe Awal',
        'Uji Laboratorium',
        'Pilot Kampus',
        'Siap Komersialisasi',
    ];

    $attachmentTypes = [
        'utama'     => 'Proposal / Dokumen Utama',
        'thumbnail' => 'Gambar Sampul (Thumbnail)',
        'galeri'    => 'Foto Dokumentasi / Galeri',
        'dokumen'   => 'Dokumen Pendukung',
        'video'     => 'Video Demo Singkat',
        'lainnya'   => 'Lampiran Lainnya',
    ];

    $passedCount = $managedWorks->where('status', 'lolos')->count();
    $editableWorks = $managedWorks->filter(fn ($w) => in_array($w->status, ['draft', 'perlu_revisi'], true))->values();
    $requestedTab = request()->query('tab');
    if ($requestedTab === 'kurasi') {
        $initialTab = 'karya';
    } elseif (in_array($requestedTab, ['ringkasan', 'profil', 'karya', 'dokumen'], true)) {
        $initialTab = $requestedTab;
    } elseif ($errors->hasAny(['judul', 'kategori', 'teknologi', 'deskripsi', 'proposal', 'url_demo', 'anggota_nama'])) {
        $initialTab = 'karya';
    } elseif ($errors->hasAny(['institusi', 'jenis_peserta', 'nomor_identitas', 'no_telepon', 'nama_lengkap'])) {
        $initialTab = 'profil';
    } elseif ($errors->hasAny(['file', 'jenis'])) {
        $initialTab = 'dokumen';
    } else {
        $initialTab = 'ringkasan';
    }

    $quotaPercent = $maxWorksQuota > 0
        ? min(100, (int) round(($institutionActiveWorksCount / $maxWorksQuota) * 100))
        : 0;
@endphp

<header class="page-header">
    <div>
        <div class="page-eyebrow">{{ $isPicKampus ? 'Koordinasi Perguruan Tinggi' : 'Area Peserta Kompetisi' }}</div>
        <h1 class="page-title">{{ $isPicKampus ? 'Portal Koordinator Kampus' : 'Portal Tim Karya Mahasiswa' }}</h1>
        <p class="page-subtitle">
            {{ $isPicKampus
                ? 'Pantau kuota keikutsertaan institusi, lengkapi data koordinator, dan kelola pendaftaran karya tim kampus.'
                : 'Lengkapi identitas tim, unggah proposal, dan pantau progres kurasi karya inovasi Anda.' }}
        </p>
    </div>

    <div class="quota-pill" aria-label="Kuota aktif karya">
        <span class="quota-label">Kuota Institusi</span>
        <strong class="quota-value mono-num">{{ $institutionActiveWorksCount }} / {{ $maxWorksQuota }}</strong>
    </div>
</header>

<section id="panel-ringkasan" class="tab-panel" data-tab-panel="ringkasan" @if ($initialTab !== 'ringkasan') hidden @endif>
    @if ($needsProfile)
        <div class="alert alert-warning" style="margin-bottom: 1.25rem;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <div class="alert-body" style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;">
                <div>
                    <strong>{{ $isPicKampus ? 'Profil Kampus belum lengkap.' : 'Data kepesertaan belum lengkap.' }}</strong>
                    Lengkapi asal institusi, nomor identitas resmi, dan nomor WhatsApp aktif sebelum mendaftarkan karya.
                </div>
                <button type="button" class="btn btn-primary btn-sm" data-switch-tab="profil">
                    {{ $isPicKampus ? 'Lengkapi Profil Kampus' : 'Lengkapi Profil Sekarang' }}
                </button>
            </div>
        </div>
    @endif

    <div class="stat-strip">
        <div class="stat-cell">
            <span class="stat-label">Karya Terdaftar</span>
            <strong class="stat-num mono-num">{{ $managedWorks->count() }}</strong>
        </div>
        <div class="stat-cell">
            <span class="stat-label">Lolos Kurasi</span>
            <strong class="stat-num mono-num">{{ $passedCount }}</strong>
        </div>
        <div class="stat-cell">
            <span class="stat-label">Kuota Aktif Kampus</span>
            <strong class="stat-num mono-num">{{ $institutionActiveWorksCount }} / {{ $maxWorksQuota }}</strong>
            <div class="progress-track" aria-hidden="true">
                <span class="progress-fill" style="width: {{ $quotaPercent }}%;"></span>
            </div>
        </div>
    </div>

    <div class="overview-grid">
        <section class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">{{ $isPicKampus ? 'Ringkasan Profil Kampus' : 'Ringkasan Identitas Peserta' }}</h2>
                    <p class="card-desc">Data yang digunakan pada verifikasi tim dan sertifikat festival.</p>
                </div>
                <button type="button" class="btn btn-outline btn-sm" data-switch-tab="profil">Ubah Data</button>
            </div>

            <dl class="meta-dl">
                <div class="meta-row">
                    <dt>Nama Lengkap</dt>
                    <dd>{{ $peserta?->nama_lengkap ?: $user->name }}</dd>
                </div>
                <div class="meta-row">
                    <dt>Asal Institusi</dt>
                    <dd>{{ $peserta?->institusi ?: 'Belum diisi' }}</dd>
                </div>
                <div class="meta-row">
                    <dt>Kategori Kepesertaan</dt>
                    <dd>{{ $peserta?->jenis_peserta ? strtoupper(str_replace('_', ' ', $peserta->jenis_peserta)) : 'Belum ditentukan' }}</dd>
                </div>
                <div class="meta-row">
                    <dt>Nomor Identitas</dt>
                    <dd class="mono-num">{{ $peserta?->nomor_identitas ?: 'Belum diisi' }}</dd>
                </div>
                <div class="meta-row">
                    <dt>Telepon / WhatsApp</dt>
                    <dd class="mono-num">{{ $peserta?->no_telepon ?: ($user->person?->phone ?: 'Belum diisi') }}</dd>
                </div>
            </dl>
        </section>

        <section class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Tahapan Festival Aktif</h2>
                    <p class="card-desc">{{ $activeFestival?->nama ?? 'Belum ada festival aktif' }}</p>
                </div>
                @if ($activeFestival)
                    <span class="badge badge-info mono-num">{{ $activeFestival->tahun }}</span>
                @endif
            </div>

            @if ($activeFestival && $activeFestival->periodes->isNotEmpty())
                <ol class="timeline-list">
                    @foreach ($activeFestival->periodes as $periode)
                        @php $isRunning = $periode->isSedangBerlangsung(); @endphp
                        <li class="timeline-item {{ $isRunning ? 'is-active' : '' }}">
                            <span class="timeline-dot" aria-hidden="true"></span>
                            <div class="timeline-body">
                                <div class="timeline-top">
                                    <strong>{{ $periode->tahap }}</strong>
                                    @if ($isRunning)
                                        <span class="badge badge-success">Berlangsung</span>
                                    @endif
                                </div>
                                <span class="timeline-date mono-num">
                                    {{ $periode->mulai?->translatedFormat('d M Y') }} &ndash; {{ $periode->selesai?->translatedFormat('d M Y') }}
                                </span>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="empty-note">Jadwal tahapan festival akan tampil setelah diaktifkan oleh panitia.</p>
            @endif
        </section>
    </div>

    <div class="quick-bar">
        <div>
            <strong>Siap mendaftarkan karya baru?</strong>
            <span>Kelola daftar karya atau kirimkan proposal inovasi tim Anda di tab Karya &amp; Submisi.</span>
        </div>
        <button type="button" class="btn btn-primary" data-switch-tab="karya">
            Buka Karya &amp; Submisi
        </button>
    </div>
</section>

<section id="panel-profil" class="tab-panel" data-tab-panel="profil" @if ($initialTab !== 'profil') hidden @endif>
    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">{{ $isPicKampus ? 'Profil Kampus' : 'Profil Peserta &amp; Identitas Tim' }}</h2>
                <p class="card-desc">Pastikan nama institusi dan nomor identitas ditulis lengkap tanpa singkatan ambigu.</p>
            </div>
        </div>

        <form method="POST" action="{{ $peserta ? route('participant.profile.update') : route('participant.register') }}" class="form-grid" data-identity-form>
            @csrf
            <input type="hidden" name="redirect_tab" value="profil">

            @if ($peserta)
                <div class="form-field">
                    <label for="profilNamaLengkap" class="form-label">Nama Lengkap <span class="req" aria-hidden="true">*</span></label>
                    <input
                        id="profilNamaLengkap"
                        type="text"
                        name="nama_lengkap"
                        value="{{ old('nama_lengkap', $peserta->nama_lengkap) }}"
                        class="input-control"
                        required
                        autocomplete="name"
                    >
                </div>
            @endif

            @php
                $selectedJenis = old('jenis_peserta', $peserta?->jenis_peserta ?? ($isPicKampus ? 'pic' : 'mahasiswa'));
            @endphp
            <div class="form-field">
                <label for="profilJenisPeserta" class="form-label">Kategori Kepesertaan <span class="req" aria-hidden="true">*</span></label>
                <select id="profilJenisPeserta" name="jenis_peserta" class="ui-select" required data-jenis-select>
                    <button type="button"><selectedcontent></selectedcontent></button>
                    @if ($isPicKampus)
                        <option value="pic" @selected($selectedJenis === 'pic')>Koordinator Kampus (PIC)</option>
                    @endif
                    <option value="mahasiswa" @selected($selectedJenis === 'mahasiswa')>Mahasiswa Perguruan Tinggi</option>
                    <option value="siswa" @selected($selectedJenis === 'siswa')>Siswa SMA / MA</option>
                    <option value="siswa_smk" @selected($selectedJenis === 'siswa_smk')>Siswa SMK</option>
                    <option value="umum" @selected($selectedJenis === 'umum')>Peserta Umum / Komunitas</option>
                </select>
            </div>

            <div class="form-field">
                <label for="profilInstitusi" class="form-label">Asal Institusi <span class="req" aria-hidden="true">*</span></label>
                <span id="profilInstitusiHint" class="field-hint">Ketik minimal 2 huruf untuk memilih daftar institusi resmi atau tulis langsung.</span>
                <div class="autocomplete-wrap">
                    <input
                        id="profilInstitusi"
                        type="text"
                        name="institusi"
                        value="{{ old('institusi', $peserta?->institusi) }}"
                        class="input-control"
                        aria-describedby="profilInstitusiHint"
                        autocomplete="organization"
                        required
                        data-inst-autocomplete
                    >
                    <div class="autocomplete-list" role="listbox" hidden></div>
                </div>
            </div>

            <div class="form-field">
                <label for="profilNomorIdentitas" class="form-label" data-identity-label>Nomor Induk (NIM / NIDN) <span class="req" aria-hidden="true">*</span></label>
                <span id="profilIdentitasHint" class="field-hint" data-identity-hint>Masukkan nomor induk resmi tanpa spasi berlebih.</span>
                <input
                    id="profilNomorIdentitas"
                    type="text"
                    name="nomor_identitas"
                    value="{{ old('nomor_identitas', $peserta?->nomor_identitas) }}"
                    class="input-control mono-num"
                    aria-describedby="profilIdentitasHint"
                    autocorrect="off"
                    autocapitalize="none"
                    spellcheck="false"
                    required
                    data-identity-input
                >
            </div>

            <div class="form-field">
                <label for="profilNoTelepon" class="form-label">Nomor Telepon / WhatsApp <span class="req" aria-hidden="true">*</span></label>
                <span id="profilTeleponHint" class="field-hint">Nomor aktif untuk koordinasi kurasi dan teknis pameran.</span>
                <input
                    id="profilNoTelepon"
                    type="tel"
                    name="no_telepon"
                    value="{{ old('no_telepon', $peserta?->no_telepon ?? $user->person?->phone) }}"
                    class="input-control mono-num"
                    aria-describedby="profilTeleponHint"
                    inputmode="tel"
                    autocomplete="tel"
                    autocorrect="off"
                    autocapitalize="none"
                    spellcheck="false"
                    required
                >
            </div>

            <div class="form-actions full">
                <button type="submit" class="btn btn-primary">Simpan Profil</button>
            </div>
        </form>
    </div>
</section>

<section id="panel-karya" class="tab-panel" data-tab-panel="karya" @if ($initialTab !== 'karya') hidden @endif>
    <div class="stack-lg">
        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">{{ $isPicKampus ? 'Tim dan Karya Kampus' : 'Karya yang Didaftarkan' }}</h2>
                    <p class="card-desc">Kelola detail inovasi, anggota tim, lampiran proposal, dan status kurasi tiap karya.</p>
                </div>
                <a href="#formKaryaBaru" class="btn btn-accent btn-sm">Daftarkan Karya Baru</a>
            </div>

            @if ($managedWorks->isEmpty())
                <div class="empty-box">
                    <p>Belum ada karya yang terdaftar untuk akun atau institusi ini.</p>
                    <a href="#formKaryaBaru" class="btn btn-outline btn-sm">Mulai Isi Formulir Karya</a>
                </div>
            @else
                <div class="works-list">
                    @foreach ($managedWorks as $work)
                        @php
                            $badge = $statusBadges[$work->status] ?? ['label' => ucfirst($work->status), 'cls' => 'badge-neutral'];
                            $isEditable = in_array($work->status, ['draft', 'perlu_revisi'], true);
                            $pub = $work->publikasiWeb;
                            $pubBadge = $pub ? ($publicationBadges[$pub->status] ?? ['label' => ucfirst($pub->status), 'cls' => 'badge-neutral']) : null;
                        @endphp

                        <article class="work-card" id="karya-card-{{ $work->id }}">
                            <div class="work-card-head">
                                <div class="work-card-info">
                                    <div class="work-badges">
                                        <span class="badge {{ $badge['cls'] }}">{{ $badge['label'] }}</span>
                                        <span class="badge badge-neutral">{{ $work->kategori }}</span>
                                    </div>
                                    <h3 class="work-title">{{ $work->judul }}</h3>
                                    <p class="work-meta">
                                        <span>Ketua: {{ $work->submitter?->nama_lengkap ?? '-' }}</span>
                                        <span>&middot;</span>
                                        <span>Teknologi: {{ $work->teknologi }}</span>
                                        <span>&middot;</span>
                                        <span class="mono-num">{{ $work->anggotaTims->count() }} Anggota</span>
                                        <span>&middot;</span>
                                        <span class="mono-num">{{ $work->files->count() }} Berkas</span>
                                    </p>
                                </div>

                                @if ($isEditable)
                                    <div class="work-actions">
                                        <form method="POST" action="{{ route('karya.submit', $work->id) }}">
                                            @csrf
                                            <input type="hidden" name="redirect_tab" value="karya">
                                            <button type="submit" class="btn btn-primary btn-sm">
                                                {{ $work->status === 'perlu_revisi' ? 'Ajukan Ulang' : 'Ajukan Kurasi' }}
                                            </button>
                                        </form>
                                        @if ($work->status === 'draft')
                                            <form method="POST" action="{{ route('karya.destroy', $work->id) }}" onsubmit="return confirm('Hapus draft karya ini secara permanen?');">
                                                @csrf
                                                <input type="hidden" name="redirect_tab" value="karya">
                                                <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <p class="work-desc">{{ \Illuminate\Support\Str::limit($work->deskripsi, 220) }}</p>

                            @if (! empty($work->catatan_kurasi))
                                <div class="alert {{ $work->status === 'perlu_revisi' ? 'alert-warning' : 'alert-info' }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>
                                    </svg>
                                    <div class="alert-body">
                                        <strong>Catatan Kurator:</strong> {{ $work->catatan_kurasi }}
                                    </div>
                                </div>
                            @endif

                            <div class="work-drawers">
                                <details class="sub-disclosure">
                                    <summary><span class="summary-title">{{ $isEditable ? 'Edit Detail &amp; Spesifikasi Karya' : 'Lihat Detail &amp; Spesifikasi Karya' }}</span></summary>
                                    <div class="sub-disclosure-body">
                                        @if ($isEditable)
                                            <form method="POST" action="{{ route('karya.update', $work->id) }}" class="form-grid">
                                                @csrf
                                                <input type="hidden" name="redirect_tab" value="karya">

                                                <div class="form-field full">
                                                    <label for="editJudul-{{ $work->id }}" class="form-label">Judul Karya <span class="req" aria-hidden="true">*</span></label>
                                                    <input id="editJudul-{{ $work->id }}" type="text" name="judul" value="{{ $work->judul }}" class="input-control" required>
                                                </div>

                                                <div class="form-field">
                                                    <label for="editKategori-{{ $work->id }}" class="form-label">Kategori <span class="req" aria-hidden="true">*</span></label>
                                                    <select id="editKategori-{{ $work->id }}" name="kategori" class="ui-select" required>
                                                        <button type="button"><selectedcontent></selectedcontent></button>
                                                        @foreach ($categories as $cat)
                                                            <option value="{{ $cat }}" @selected($work->kategori === $cat)>{{ $cat }}</option>
                                                        @endforeach
                                                        @if (! in_array($work->kategori, $categories, true))
                                                            <option value="{{ $work->kategori }}" selected>{{ $work->kategori }}</option>
                                                        @endif
                                                    </select>
                                                </div>

                                                <div class="form-field">
                                                    <label for="editTeknologi-{{ $work->id }}" class="form-label">Teknologi Utama <span class="req" aria-hidden="true">*</span></label>
                                                    <span class="field-hint">Pisahkan beberapa teknologi dengan tanda koma.</span>
                                                    <input id="editTeknologi-{{ $work->id }}" type="text" name="teknologi" value="{{ $work->teknologi }}" class="input-control" required>
                                                </div>

                                                <div class="form-field full">
                                                    <label for="editDeskripsi-{{ $work->id }}" class="form-label">Ringkasan Deskripsi <span class="req" aria-hidden="true">*</span></label>
                                                    <textarea id="editDeskripsi-{{ $work->id }}" name="deskripsi" class="input-control" required>{{ $work->deskripsi }}</textarea>
                                                </div>

                                                <div class="form-field">
                                                    <label for="editTahap-{{ $work->id }}" class="form-label">Tahap Kesiapan</label>
                                                    <select id="editTahap-{{ $work->id }}" name="tahap_kesiapan" class="ui-select">
                                                        <button type="button"><selectedcontent></selectedcontent></button>
                                                        <option value="" @selected(empty($work->tahap_kesiapan))>Pilih tahap kesiapan</option>
                                                        @foreach ($readinessStages as $stage)
                                                            <option value="{{ $stage }}" @selected($work->tahap_kesiapan === $stage)>{{ $stage }}</option>
                                                        @endforeach
                                                        @if (! empty($work->tahap_kesiapan) && ! in_array($work->tahap_kesiapan, $readinessStages, true))
                                                            <option value="{{ $work->tahap_kesiapan }}" selected>{{ $work->tahap_kesiapan }}</option>
                                                        @endif
                                                    </select>
                                                </div>

                                                <div class="form-field">
                                                    <label for="editUrlDemo-{{ $work->id }}" class="form-label">Tautan Demo / Repositori</label>
                                                    <span class="field-hint">Diawali https:// apabila tersedia secara daring.</span>
                                                    <input id="editUrlDemo-{{ $work->id }}" type="url" name="url_demo" value="{{ $work->url_demo }}" class="input-control" autocorrect="off" autocapitalize="none" spellcheck="false">
                                                </div>

                                                <div class="form-field">
                                                    <label for="editMasalah-{{ $work->id }}" class="form-label">Latar Belakang Masalah</label>
                                                    <textarea id="editMasalah-{{ $work->id }}" name="masalah" class="input-control">{{ $work->masalah }}</textarea>
                                                </div>

                                                <div class="form-field">
                                                    <label for="editSolusi-{{ $work->id }}" class="form-label">Pendekatan Solusi</label>
                                                    <textarea id="editSolusi-{{ $work->id }}" name="solusi" class="input-control">{{ $work->solusi }}</textarea>
                                                </div>

                                                <div class="form-field">
                                                    <label for="editSasaran-{{ $work->id }}" class="form-label">Pengguna Sasaran</label>
                                                    <input id="editSasaran-{{ $work->id }}" type="text" name="pengguna_sasaran" value="{{ $work->pengguna_sasaran }}" class="input-control">
                                                </div>

                                                <div class="form-field">
                                                    <label for="editFitur-{{ $work->id }}" class="form-label">Fitur Utama</label>
                                                    <input id="editFitur-{{ $work->id }}" type="text" name="fitur_utama" value="{{ $work->fitur_utama }}" class="input-control">
                                                </div>

                                                <div class="form-field">
                                                    <label for="editHasilUji-{{ $work->id }}" class="form-label">Hasil Pengujian</label>
                                                    <textarea id="editHasilUji-{{ $work->id }}" name="hasil_uji" class="input-control">{{ $work->hasil_uji }}</textarea>
                                                </div>

                                                <div class="form-field">
                                                    <label for="editKeterbatasan-{{ $work->id }}" class="form-label">Batasan / Keterbatasan</label>
                                                    <textarea id="editKeterbatasan-{{ $work->id }}" name="keterbatasan" class="input-control">{{ $work->keterbatasan }}</textarea>
                                                </div>

                                                <div class="form-field full">
                                                    <label for="editKolaborasi-{{ $work->id }}" class="form-label">Kebutuhan Kolaborasi</label>
                                                    <input id="editKolaborasi-{{ $work->id }}" type="text" name="kebutuhan_kolaborasi" value="{{ $work->kebutuhan_kolaborasi }}" class="input-control">
                                                </div>

                                                <div class="form-actions full">
                                                    <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
                                                </div>
                                            </form>
                                        @else
                                            <dl class="meta-dl">
                                                <div class="meta-row"><dt>Kategori</dt><dd>{{ $work->kategori }}</dd></div>
                                                <div class="meta-row"><dt>Teknologi</dt><dd>{{ $work->teknologi }}</dd></div>
                                                <div class="meta-row"><dt>Tahap Kesiapan</dt><dd>{{ $work->tahap_kesiapan ?: '-' }}</dd></div>
                                                <div class="meta-row"><dt>Pengguna Sasaran</dt><dd>{{ $work->pengguna_sasaran ?: '-' }}</dd></div>
                                                <div class="meta-row"><dt>Masalah</dt><dd>{{ $work->masalah ?: '-' }}</dd></div>
                                                <div class="meta-row"><dt>Solusi</dt><dd>{{ $work->solusi ?: '-' }}</dd></div>
                                                @if ($work->url_demo)
                                                    <div class="meta-row">
                                                        <dt>Tautan Demo</dt>
                                                        <dd><a href="{{ $work->url_demo }}" target="_blank" rel="noopener">{{ $work->url_demo }}</a></dd>
                                                    </div>
                                                @endif
                                            </dl>
                                        @endif
                                    </div>
                                </details>

                                <details class="sub-disclosure">
                                    <summary><span class="summary-title">Anggota Tim <span class="badge badge-neutral mono-num">{{ $work->anggotaTims->count() }}</span></span></summary>
                                    <div class="sub-disclosure-body">
                                        @if ($work->anggotaTims->isNotEmpty())
                                            <ul class="item-list">
                                                @foreach ($work->anggotaTims as $member)
                                                    <li class="item-row">
                                                        <div>
                                                            <strong>{{ $member->nama_lengkap }}</strong>
                                                            <span class="item-sub">
                                                                {{ $member->peran }}
                                                                @if ($member->is_ketua) &middot; Ketua Tim @endif
                                                                @if ($member->email) &middot; {{ $member->email }} @endif
                                                            </span>
                                                        </div>
                                                        @if ($isEditable && ! $member->is_ketua)
                                                            <form method="POST" action="{{ route('karya.members.destroy', ['id' => $work->id, 'memberId' => $member->id]) }}">
                                                                @csrf
                                                                <input type="hidden" name="redirect_tab" value="karya">
                                                                <button type="submit" class="btn btn-ghost btn-sm">Hapus</button>
                                                            </form>
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif

                                        @if ($isEditable)
                                            <form method="POST" action="{{ route('karya.members.store', $work->id) }}" class="form-grid" style="margin-top: 1rem;">
                                                @csrf
                                                <input type="hidden" name="redirect_tab" value="karya">

                                                <div class="form-field">
                                                    <label for="memberNama-{{ $work->id }}" class="form-label">Nama Anggota <span class="req" aria-hidden="true">*</span></label>
                                                    <input id="memberNama-{{ $work->id }}" type="text" name="nama_lengkap" class="input-control" required>
                                                </div>
                                                <div class="form-field">
                                                    <label for="memberPeran-{{ $work->id }}" class="form-label">Peran di Tim <span class="req" aria-hidden="true">*</span></label>
                                                    <input id="memberPeran-{{ $work->id }}" type="text" name="peran" class="input-control" required>
                                                </div>
                                                <div class="form-field">
                                                    <label for="memberEmail-{{ $work->id }}" class="form-label">Email Anggota</label>
                                                    <input id="memberEmail-{{ $work->id }}" type="email" name="email" class="input-control" autocorrect="off" autocapitalize="none" spellcheck="false">
                                                </div>
                                                <div class="form-field">
                                                    <label for="memberIdentitas-{{ $work->id }}" class="form-label">NIM / NISN</label>
                                                    <input id="memberIdentitas-{{ $work->id }}" type="text" name="nomor_identitas" class="input-control mono-num" autocorrect="off" autocapitalize="none" spellcheck="false">
                                                </div>

                                                <div class="form-actions full">
                                                    <button type="submit" class="btn btn-outline btn-sm">Tambah Anggota</button>
                                                </div>
                                            </form>
                                        @endif
                                    </div>
                                </details>

                                <details class="sub-disclosure">
                                    <summary><span class="summary-title">Berkas &amp; Lampiran <span class="badge badge-neutral mono-num">{{ $work->files->count() }}</span></span></summary>
                                    <div class="sub-disclosure-body">
                                        @if ($work->files->isNotEmpty())
                                            <ul class="item-list">
                                                @foreach ($work->files as $file)
                                                    <li class="item-row">
                                                        <div>
                                                            <strong>{{ $file->nama_asli }}</strong>
                                                            <span class="item-sub">
                                                                {{ strtoupper($file->jenis) }}
                                                                @if ($file->ukuran_byte)
                                                                    &middot; {{ number_format($file->ukuran_byte / 1024, 0) }} KB
                                                                @endif
                                                                @if ($file->keterangan)
                                                                    &middot; {{ $file->keterangan }}
                                                                @endif
                                                            </span>
                                                        </div>
                                                        <div style="display: inline-flex; gap: 0.375rem; align-items: center;">
                                                            @if ($file->path)
                                                                <a href="{{ \Illuminate\Support\Facades\Storage::url($file->path) }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Lihat</a>
                                                            @endif
                                                            @if ($isEditable)
                                                                <form method="POST" action="{{ route('karya.files.destroy', ['id' => $work->id, 'fileId' => $file->id]) }}">
                                                                    @csrf
                                                                    <input type="hidden" name="redirect_tab" value="karya">
                                                                    <button type="submit" class="btn btn-ghost btn-sm">Hapus</button>
                                                                </form>
                                                            @endif
                                                        </div>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif

                                        @if ($isEditable)
                                            <form method="POST" action="{{ route('karya.upload', $work->id) }}" enctype="multipart/form-data" class="form-grid" style="margin-top: 1rem;">
                                                @csrf
                                                <input type="hidden" name="redirect_tab" value="karya">

                                                <div class="form-field">
                                                    <label for="uploadJenis-{{ $work->id }}" class="form-label">Jenis Lampiran <span class="req" aria-hidden="true">*</span></label>
                                                    <select id="uploadJenis-{{ $work->id }}" name="jenis" class="ui-select" required>
                                                        <button type="button"><selectedcontent></selectedcontent></button>
                                                        @foreach ($attachmentTypes as $val => $text)
                                                            <option value="{{ $val }}">{{ $text }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                <div class="form-field">
                                                    <label for="uploadKeterangan-{{ $work->id }}" class="form-label">Keterangan Berkas</label>
                                                    <input id="uploadKeterangan-{{ $work->id }}" type="text" name="keterangan" class="input-control">
                                                </div>

                                                <div class="form-field full">
                                                    <label for="uploadFile-{{ $work->id }}" class="form-label">Berkas Unggahan <span class="req" aria-hidden="true">*</span></label>
                                                    <div class="ui-dropzone" data-max-mb="25">
                                                        <input
                                                            id="uploadFile-{{ $work->id }}"
                                                            type="file"
                                                            name="file"
                                                            accept=".pdf,.jpg,.jpeg,.png,.gif,.mp4,.mov,.zip,.rar,.doc,.docx,.ppt,.pptx"
                                                            class="ui-dropzone-input"
                                                            required
                                                        >
                                                        <div class="ui-dropzone-empty">
                                                            <div class="ui-dropzone-icon" aria-hidden="true">
                                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                                                                </svg>
                                                            </div>
                                                            <div class="ui-dropzone-copy">
                                                                <div class="ui-dropzone-title">Letakkan berkas di sini atau <span>pilih berkas</span></div>
                                                                <div class="ui-dropzone-meta">PDF, gambar, video, arsip, atau dokumen (maks. 25 MB)</div>
                                                            </div>
                                                        </div>
                                                        <div class="ui-dropzone-selected">
                                                            <div class="ui-dropzone-file">
                                                                <img class="ui-dropzone-thumb" alt="">
                                                                <span class="ui-dropzone-badge">FILE</span>
                                                                <div class="ui-dropzone-file-meta">
                                                                    <div class="ui-dropzone-filename"></div>
                                                                    <div class="ui-dropzone-filesize"></div>
                                                                </div>
                                                            </div>
                                                            <div class="ui-dropzone-actions">
                                                                <button type="button" class="btn btn-sm btn-ghost" data-dropzone-change>Ganti</button>
                                                                <button type="button" class="btn btn-sm btn-ghost" data-dropzone-remove>Hapus</button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <p class="ui-dropzone-error" role="alert"></p>
                                                </div>

                                                <div class="form-actions full">
                                                    <button type="submit" class="btn btn-outline btn-sm">Unggah Lampiran</button>
                                                </div>
                                            </form>
                                        @else
                                            <p class="empty-note" style="margin-top: 0.75rem;">Berkas lampiran terkunci selama karya dalam proses pemeriksaan atau setelah ditetapkan kurator.</p>
                                        @endif
                                    </div>
                                </details>

                                @if ($work->versis->isNotEmpty())
                                    <details class="sub-disclosure">
                                        <summary><span class="summary-title">Riwayat Status <span class="badge badge-neutral mono-num">{{ $work->versis->count() }}</span></span></summary>
                                        <div class="sub-disclosure-body">
                                            <ol class="timeline-list">
                                                @foreach ($work->versis as $versi)
                                                    <li class="timeline-item">
                                                        <span class="timeline-dot" aria-hidden="true"></span>
                                                        <div class="timeline-body">
                                                            <div class="timeline-top">
                                                                <strong>v{{ $versi->versi }} &middot; {{ ucwords(str_replace('_', ' ', $versi->status_baru)) }}</strong>
                                                                <span class="timeline-date mono-num">{{ $versi->created_at?->translatedFormat('d M Y, H:i') }}</span>
                                                            </div>
                                                            @if ($versi->catatan)
                                                                <span class="item-sub">{{ $versi->catatan }}</span>
                                                            @endif
                                                        </div>
                                                    </li>
                                                @endforeach
                                            </ol>
                                        </div>
                                    </details>
                                @endif

                                @if ($work->status === 'lolos')
                                    <details class="sub-disclosure">
                                        <summary>
                                            <span class="summary-title">
                                                Publikasi Showcase Publik
                                                @if ($pubBadge)
                                                    <span class="badge {{ $pubBadge['cls'] }}">{{ $pubBadge['label'] }}</span>
                                                @endif
                                            </span>
                                        </summary>
                                        <div class="sub-disclosure-body">
                                            @if ($pub)
                                                <div style="margin-bottom: 0.875rem;">
                                                    <span class="badge {{ $pubBadge['cls'] }}">{{ $pubBadge['label'] }}</span>
                                                </div>
                                            @endif
                                            <form method="POST" action="{{ route('karya.publication.request', $work->id) }}" class="form-grid">
                                                @csrf
                                                <input type="hidden" name="redirect_tab" value="karya">

                                                <div class="form-field full">
                                                    <label for="pubJudul-{{ $work->id }}" class="form-label">Judul Tampilan Showcase</label>
                                                    <input id="pubJudul-{{ $work->id }}" type="text" name="judul_publik" value="{{ $pub?->judul_publik ?? $work->judul }}" class="input-control">
                                                </div>

                                                <div class="form-field full">
                                                    <label for="pubRingkasan-{{ $work->id }}" class="form-label">Ringkasan Publik</label>
                                                    <textarea id="pubRingkasan-{{ $work->id }}" name="ringkasan_publik" class="input-control">{{ $pub?->ringkasan_publik ?? \Illuminate\Support\Str::limit($work->deskripsi, 280) }}</textarea>
                                                </div>

                                                <label class="checkbox-row full">
                                                    <input type="checkbox" name="izin_peserta" value="1" required {{ $pub?->izin_peserta ? 'checked' : '' }}>
                                                    <span>Kami menyetujui penayangan ringkasan dan dokumentasi karya pada katalog publik Futurise.</span>
                                                </label>

                                                <div class="form-actions full">
                                                    <button type="submit" class="btn btn-primary btn-sm">Ajukan Publikasi Showcase</button>
                                                </div>
                                            </form>
                                        </div>
                                    </details>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="card" id="formKaryaBaru">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Pendaftaran Karya Inovasi Baru</h2>
                    <p class="card-desc">Isi informasi utama karya terlebih dahulu. Kolom spesifikasi teknis lanjutan tersedia pada bagian opsional di bawah.</p>
                </div>
            </div>

            @if ($institutionActiveWorksCount >= $maxWorksQuota)
                <div class="alert alert-warning" style="margin-bottom: 1.25rem;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <div class="alert-body">
                        Kuota karya aktif institusi sudah mencapai batas maksimum ({{ $maxWorksQuota }} karya).
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('karya.store') }}" enctype="multipart/form-data" class="form-grid">
                @csrf
                <input type="hidden" name="redirect_tab" value="karya">

                <div class="form-field full">
                    <label for="newJudul" class="form-label">Judul Karya <span class="req" aria-hidden="true">*</span></label>
                    <input id="newJudul" type="text" name="judul" value="{{ old('judul') }}" class="input-control" required>
                </div>

                <div class="form-field">
                    <label for="newKategori" class="form-label">Kategori Lomba <span class="req" aria-hidden="true">*</span></label>
                    <select id="newKategori" name="kategori" class="ui-select" required>
                        <button type="button"><selectedcontent></selectedcontent></button>
                        <option value="" disabled @selected(! old('kategori'))>Pilih kategori karya</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" @selected(old('kategori') === $cat)>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-field">
                    <label for="newTeknologi" class="form-label">Stack Teknologi Utama <span class="req" aria-hidden="true">*</span></label>
                    <span id="newTeknologiHint" class="field-hint">Pisahkan beberapa teknologi dengan tanda koma.</span>
                    <input id="newTeknologi" type="text" name="teknologi" value="{{ old('teknologi') }}" class="input-control" aria-describedby="newTeknologiHint" required>
                </div>

                <div class="form-field full">
                    <label for="newDeskripsi" class="form-label">Deskripsi Singkat Karya <span class="req" aria-hidden="true">*</span></label>
                    <textarea id="newDeskripsi" name="deskripsi" class="input-control" required>{{ old('deskripsi') }}</textarea>
                </div>

                <div class="form-field full">
                    <label for="newUrlDemo" class="form-label">Tautan Demo / Repositori</label>
                    <span id="newUrlHint" class="field-hint">Tautan video demo, aplikasi aktif, atau repositori (diawali https://).</span>
                    <input id="newUrlDemo" type="url" name="url_demo" value="{{ old('url_demo') }}" class="input-control" aria-describedby="newUrlHint" autocorrect="off" autocapitalize="none" spellcheck="false">
                </div>

                <div class="form-field full">
                    <label for="newProposal" class="form-label">Proposal Karya (PDF)</label>
                    <div class="ui-dropzone" data-max-mb="20">
                        <input
                            id="newProposal"
                            type="file"
                            name="proposal"
                            accept=".pdf,application/pdf"
                            class="ui-dropzone-input"
                        >
                        <div class="ui-dropzone-empty">
                            <div class="ui-dropzone-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>
                                </svg>
                            </div>
                            <div class="ui-dropzone-copy">
                                <div class="ui-dropzone-title">Letakkan dokumen proposal di sini atau <span>pilih berkas</span></div>
                                <div class="ui-dropzone-meta">Format PDF, ukuran maksimal 20 MB</div>
                            </div>
                        </div>
                        <div class="ui-dropzone-selected">
                            <div class="ui-dropzone-file">
                                <img class="ui-dropzone-thumb" alt="">
                                <span class="ui-dropzone-badge">PDF</span>
                                <div class="ui-dropzone-file-meta">
                                    <div class="ui-dropzone-filename"></div>
                                    <div class="ui-dropzone-filesize"></div>
                                </div>
                            </div>
                            <div class="ui-dropzone-actions">
                                <button type="button" class="btn btn-sm btn-ghost" data-dropzone-change>Ganti</button>
                                <button type="button" class="btn btn-sm btn-ghost" data-dropzone-remove>Hapus</button>
                            </div>
                        </div>
                    </div>
                    <p class="ui-dropzone-error" role="alert"></p>
                </div>

                <div class="form-field full">
                    <details class="sub-disclosure">
                        <summary><span class="summary-title">Detail Teknis &amp; Kesiapan Karya (Opsional)</span></summary>
                        <div class="sub-disclosure-body form-grid">
                            <div class="form-field">
                                <label for="newMasalah" class="form-label">Masalah yang Diselesaikan</label>
                                <textarea id="newMasalah" name="masalah" class="input-control">{{ old('masalah') }}</textarea>
                            </div>

                            <div class="form-field">
                                <label for="newSolusi" class="form-label">Solusi yang Diusulkan</label>
                                <textarea id="newSolusi" name="solusi" class="input-control">{{ old('solusi') }}</textarea>
                            </div>

                            <div class="form-field">
                                <label for="newPengguna" class="form-label">Pengguna Sasaran</label>
                                <input id="newPengguna" type="text" name="pengguna_sasaran" value="{{ old('pengguna_sasaran') }}" class="input-control">
                            </div>

                            <div class="form-field">
                                <label for="newTahap" class="form-label">Tahap Kesiapan</label>
                                <select id="newTahap" name="tahap_kesiapan" class="ui-select">
                                    <button type="button"><selectedcontent></selectedcontent></button>
                                    <option value="" @selected(! old('tahap_kesiapan'))>Pilih tahap kesiapan</option>
                                    @foreach ($readinessStages as $stage)
                                        <option value="{{ $stage }}" @selected(old('tahap_kesiapan') === $stage)>{{ $stage }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-field full">
                                <label for="newFitur" class="form-label">Fitur Utama</label>
                                <input id="newFitur" type="text" name="fitur_utama" value="{{ old('fitur_utama') }}" class="input-control">
                            </div>

                            <div class="form-field">
                                <label for="newHasilUji" class="form-label">Hasil Pengujian</label>
                                <textarea id="newHasilUji" name="hasil_uji" class="input-control">{{ old('hasil_uji') }}</textarea>
                            </div>

                            <div class="form-field">
                                <label for="newKeterbatasan" class="form-label">Keterbatasan Saat Ini</label>
                                <textarea id="newKeterbatasan" name="keterbatasan" class="input-control">{{ old('keterbatasan') }}</textarea>
                            </div>

                            <div class="form-field full">
                                <label for="newKolaborasi" class="form-label">Kebutuhan Kolaborasi</label>
                                <input id="newKolaborasi" type="text" name="kebutuhan_kolaborasi" value="{{ old('kebutuhan_kolaborasi') }}" class="input-control">
                            </div>
                        </div>
                    </details>
                </div>

                <div class="form-field full">
                    <div class="team-builder-head">
                        <div>
                            <span class="form-label">Anggota Tim Pendamping (Opsional)</span>
                            <span class="field-hint">Ketik atau tambahkan anggota lain selain ketua tim.</span>
                        </div>
                        <button type="button" id="addTeamMemberRowBtn" class="btn btn-outline btn-sm">Tambah Anggota</button>
                    </div>
                    <div id="teamMembersContainer" class="team-rows"></div>
                </div>

                <label class="checkbox-row full">
                    <input type="checkbox" name="persetujuan_publikasi" value="1" {{ old('persetujuan_publikasi') ? 'checked' : '' }}>
                    <span>Kami mengizinkan panitia menampilkan profil karya apabila lolos ke tahap pameran publik.</span>
                </label>

                <div class="form-actions full">
                    <button type="submit" name="action_type" value="draft" class="btn btn-outline">Simpan sebagai Draft</button>
                    <button type="submit" name="action_type" value="submit" class="btn btn-primary">Ajukan untuk Kurasi</button>
                </div>
            </form>
        </div>
    </div>
</section>

<section id="panel-dokumen" class="tab-panel" data-tab-panel="dokumen" @if ($initialTab !== 'dokumen') hidden @endif>
    <div class="stack-lg">
        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Unggah Lampiran Cepat</h2>
                    <p class="card-desc">Tambahkan dokumen revisi, gambar sampul, atau materi presentasi ke salah satu karya terdaftar.</p>
                </div>
            </div>

            @if ($managedWorks->isEmpty())
                <div class="empty-box">
                    <p>Anda belum memiliki karya terdaftar. Silakan daftarkan karya terlebih dahulu pada tab Karya &amp; Submisi.</p>
                    <button type="button" class="btn btn-outline btn-sm" data-switch-tab="karya">Buka Formulir Karya</button>
                </div>
            @elseif ($editableWorks->isEmpty())
                <div class="empty-box">
                    <p>Seluruh karya terdaftar sedang terkunci untuk proses kurasi atau telah ditetapkan. Pengunggahan berkas baru dibuka kembali apabila kurator meminta revisi.</p>
                </div>
            @else
                <form id="quickUploadForm" method="POST" action="{{ route('karya.upload', $editableWorks->first()->id) }}" enctype="multipart/form-data" class="form-grid">
                    @csrf
                    <input type="hidden" name="redirect_tab" value="dokumen">

                    <div class="form-field">
                        <label for="quickWorkSelect" class="form-label">Pilih Karya Tujuan <span class="req" aria-hidden="true">*</span></label>
                        <select id="quickWorkSelect" class="ui-select" required data-work-upload-target>
                            <button type="button"><selectedcontent></selectedcontent></button>
                            @foreach ($editableWorks as $work)
                                <option value="{{ route('karya.upload', $work->id) }}">{{ $work->judul }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-field">
                        <label for="quickJenisSelect" class="form-label">Jenis Lampiran <span class="req" aria-hidden="true">*</span></label>
                        <select id="quickJenisSelect" name="jenis" class="ui-select" required>
                            <button type="button"><selectedcontent></selectedcontent></button>
                            @foreach ($attachmentTypes as $val => $text)
                                <option value="{{ $val }}">{{ $text }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-field full">
                        <label for="quickKeterangan" class="form-label">Keterangan Berkas</label>
                        <input id="quickKeterangan" type="text" name="keterangan" class="input-control">
                    </div>

                    <div class="form-field full">
                        <label for="quickFileInput" class="form-label">Berkas Unggahan <span class="req" aria-hidden="true">*</span></label>
                        <div class="ui-dropzone" data-max-mb="25">
                            <input
                                id="quickFileInput"
                                type="file"
                                name="file"
                                accept=".pdf,.jpg,.jpeg,.png,.gif,.mp4,.mov,.zip,.rar,.doc,.docx,.ppt,.pptx"
                                class="ui-dropzone-input"
                                required
                            >
                            <div class="ui-dropzone-empty">
                                <div class="ui-dropzone-icon" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                                    </svg>
                                </div>
                                <div class="ui-dropzone-copy">
                                    <div class="ui-dropzone-title">Letakkan berkas di sini atau <span>pilih berkas</span></div>
                                    <div class="ui-dropzone-meta">PDF, gambar, video, arsip, atau dokumen (maks. 25 MB)</div>
                                </div>
                            </div>
                            <div class="ui-dropzone-selected">
                                <div class="ui-dropzone-file">
                                    <img class="ui-dropzone-thumb" alt="">
                                    <span class="ui-dropzone-badge">FILE</span>
                                    <div class="ui-dropzone-file-meta">
                                        <div class="ui-dropzone-filename"></div>
                                        <div class="ui-dropzone-filesize"></div>
                                    </div>
                                </div>
                                <div class="ui-dropzone-actions">
                                    <button type="button" class="btn btn-sm btn-ghost" data-dropzone-change>Ganti</button>
                                    <button type="button" class="btn btn-sm btn-ghost" data-dropzone-remove>Hapus</button>
                                </div>
                            </div>
                        </div>
                        <p class="ui-dropzone-error" role="alert"></p>
                    </div>

                    <div class="form-actions full">
                        <button type="submit" class="btn btn-primary">Unggah Dokumen</button>
                    </div>
                </form>
            @endif
        </div>

        <div class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Daftar Berkas Terunggah</h2>
                    <p class="card-desc">Seluruh dokumen dan media yang tersimpan pada karya Anda.</p>
                </div>
            </div>

            @php
                $allFiles = $managedWorks->flatMap(function ($w) {
                    return $w->files->map(fn ($f) => ['work' => $w, 'file' => $f]);
                });
            @endphp

            @if ($allFiles->isEmpty())
                <p class="empty-note">Belum ada dokumen atau media yang diunggah.</p>
            @else
                <ul class="item-list">
                    @foreach ($allFiles as $entry)
                        <li class="item-row">
                            <div>
                                <strong>{{ $entry['file']->nama_asli }}</strong>
                                <span class="item-sub">
                                    {{ $entry['work']->judul }} &middot; {{ strtoupper($entry['file']->jenis) }}
                                    @if ($entry['file']->ukuran_byte)
                                        &middot; {{ number_format($entry['file']->ukuran_byte / 1024, 0) }} KB
                                    @endif
                                </span>
                            </div>
                            <div style="display: inline-flex; gap: 0.375rem; align-items: center;">
                                @if ($entry['file']->path)
                                    <a href="{{ \Illuminate\Support\Facades\Storage::url($entry['file']->path) }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Lihat</a>
                                @endif
                                @if (in_array($entry['work']->status, ['draft', 'perlu_revisi'], true))
                                    <form method="POST" action="{{ route('karya.files.destroy', ['id' => $entry['work']->id, 'fileId' => $entry['file']->id]) }}">
                                        @csrf
                                        <input type="hidden" name="redirect_tab" value="dokumen">
                                        <button type="submit" class="btn btn-ghost btn-sm">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</section>
