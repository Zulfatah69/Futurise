@if ($isJuri)
    <header class="page-header">
        <div>
            <div class="page-eyebrow">Penilaian &amp; Kurasi &middot; JURI</div>
            <h1 class="page-title">Portal Dewan Juri</h1>
            <p class="page-subtitle">Tinjau karya inovasi yang telah lolos seleksi dan masuk tahap penilaian juri.</p>
        </div>
        <div class="quota-pill">
            <span class="quota-label">Karya Kurasi</span>
            <strong class="quota-value mono-num">{{ $curatedWorks->count() }}</strong>
        </div>
    </header>

    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Karya Lolos Kurasi</h2>
                <p class="card-desc">Daftar inovasi aktif untuk penjurian {{ $activeFestival?->nama ?? 'Futurise' }}.</p>
            </div>
            @if ($user->account_status === 'active' && $user->hasAnyRole(\App\Models\User::ADMIN_ROLES))
                <a href="{{ url('/admin') }}" class="btn btn-primary btn-sm">Buka Panel Penilaian</a>
            @endif
        </div>

        @if ($curatedWorks->isEmpty())
            <p class="empty-note">Belum ada karya dengan status lolos kurasi pada periode ini.</p>
        @else
            <div class="showcase-grid">
                @foreach ($curatedWorks as $work)
                    <article class="showcase-card">
                        <span class="badge badge-info">{{ $work->kategori }}</span>
                        <h3 class="showcase-title">{{ $work->judul }}</h3>
                        <p class="showcase-meta">{{ $work->submitter?->institusi ?? '-' }} &middot; {{ $work->teknologi }}</p>
                        <p class="showcase-desc">{{ \Illuminate\Support\Str::limit($work->deskripsi, 150) }}</p>
                    </article>
                @endforeach
            </div>
        @endif
    </div>

@elseif ($isPicSekolah)
    <header class="page-header">
        <div>
            <div class="page-eyebrow">Koordinasi Pendidikan Menengah</div>
            <h1 class="page-title">Portal Sekolah dan Tur Edukasi</h1>
            <p class="page-subtitle">Informasi jadwal kunjungan sekolah, slot tur pameran, dan arahan kegiatan siswa.</p>
        </div>
    </header>

    <div class="overview-grid">
        <section class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Slot Tur &amp; Arahan</h2>
                    <p class="card-desc">Rangkaian kunjungan pameran untuk rombongan SMA/SMK.</p>
                </div>
                <span class="badge badge-success">Aktif</span>
            </div>

            <dl class="meta-dl">
                <div class="meta-row">
                    <dt>Nama Koordinator</dt>
                    <dd>{{ $user->name }}</dd>
                </div>
                <div class="meta-row">
                    <dt>Festival Aktif</dt>
                    <dd>{{ $activeFestival?->nama ?? 'Futurise 2026' }}</dd>
                </div>
                <div class="meta-row">
                    <dt>Lokasi Utama</dt>
                    <dd>{{ $activeFestival?->lokasi_utama ?? 'Ditetapkan panitia' }}</dd>
                </div>
                <div class="meta-row">
                    <dt>Pengaturan Sesi</dt>
                    <dd>Sesi pagi dan sesi siang bersama pemandu pameran.</dd>
                </div>
            </dl>
        </section>

        <section class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Jadwal Kegiatan Terdekat</h2>
                    <p class="card-desc">Referensi linimasa festival untuk penjadwalan kunjungan sekolah.</p>
                </div>
            </div>

            @if ($activeFestival && $activeFestival->periodes->isNotEmpty())
                <ol class="timeline-list">
                    @foreach ($activeFestival->periodes as $periode)
                        <li class="timeline-item {{ $periode->isSedangBerlangsung() ? 'is-active' : '' }}">
                            <span class="timeline-dot" aria-hidden="true"></span>
                            <div class="timeline-body">
                                <div class="timeline-top">
                                    <strong>{{ $periode->tahap }}</strong>
                                </div>
                                <span class="timeline-date mono-num">
                                    {{ $periode->mulai?->translatedFormat('d M Y') }} &ndash; {{ $periode->selesai?->translatedFormat('d M Y') }}
                                </span>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="empty-note">Jadwal kunjungan resmi diinformasikan melalui koordinator acara.</p>
            @endif
        </section>
    </div>

@elseif ($isPicIndustri)
    <header class="page-header">
        <div>
            <div class="page-eyebrow">Kemitraan Industri</div>
            <h1 class="page-title">Portal Organisasi Industri dan Mitra</h1>
            <p class="page-subtitle">Eksplorasi karya unggulan untuk penjajakan kolaborasi riset dan talenta.</p>
        </div>
    </header>

    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Katalog Inovasi</h2>
                <p class="card-desc">Karya terpilih yang telah terbit pada showcase resmi Futurise.</p>
            </div>
        </div>

        @if ($publishedWorks->isEmpty())
            <p class="empty-note">Karya showcase akan tampil setelah dipublikasikan oleh divisi kurasi.</p>
        @else
            <div class="showcase-grid">
                @foreach ($publishedWorks as $pub)
                    <article class="showcase-card">
                        <span class="badge badge-info">{{ $pub->karya?->kategori ?? 'Inovasi' }}</span>
                        <h3 class="showcase-title">{{ $pub->judul_publik }}</h3>
                        <p class="showcase-meta">{{ $pub->karya?->submitter?->institusi ?? '-' }}</p>
                        <p class="showcase-desc">{{ \Illuminate\Support\Str::limit($pub->ringkasan_publik, 150) }}</p>
                    </article>
                @endforeach
            </div>
        @endif
    </div>

@elseif ($isPicSponsor)
    <header class="page-header">
        <div>
            <div class="page-eyebrow">Dukungan &amp; Sponsorship &middot; PIC Sponsor</div>
            <h1 class="page-title">Portal Kemitraan dan Sponsor Resmi</h1>
            <p class="page-subtitle">Ringkasan paket dukungan acara serta etalase karya mitra Futurise.</p>
        </div>
    </header>

    <div class="stack-lg">
        <section class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Kesepakatan &amp; Paket</h2>
                    <p class="card-desc">Informasi keaktifan sponsor dan penanggung jawab komunikasi.</p>
                </div>
                <span class="badge badge-success">Aktif</span>
            </div>

            <dl class="meta-dl">
                <div class="meta-row">
                    <dt>Nama PIC</dt>
                    <dd>{{ $user->name }}</dd>
                </div>
                <div class="meta-row">
                    <dt>Email Terdaftar</dt>
                    <dd class="mono-num">{{ $user->email }}</dd>
                </div>
                <div class="meta-row">
                    <dt>Festival Mitra</dt>
                    <dd>{{ $activeFestival?->nama ?? 'Futurise 2026' }}</dd>
                </div>
            </dl>
        </section>

        <section class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Karya Terpublikasi Terkait</h2>
                    <p class="card-desc">Sorotan inovasi pada pameran yang didukung mitra sponsor.</p>
                </div>
            </div>

            @if ($publishedWorks->isEmpty())
                <p class="empty-note">Karya showcase akan tampil setelah jadwal publikasi dibuka.</p>
            @else
                <div class="showcase-grid">
                    @foreach ($publishedWorks as $pub)
                        <article class="showcase-card">
                            <span class="badge badge-info">{{ $pub->karya?->kategori ?? 'Inovasi' }}</span>
                            <h3 class="showcase-title">{{ $pub->judul_publik }}</h3>
                            <p class="showcase-meta">{{ $pub->karya?->submitter?->institusi ?? '-' }}</p>
                            <p class="showcase-desc">{{ \Illuminate\Support\Str::limit($pub->ringkasan_publik, 150) }}</p>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

@elseif ($isAdminRole)
    <header class="page-header">
        <div>
            <div class="page-eyebrow">Administrasi Internal</div>
            <h1 class="page-title">Portal Manajemen Panitia</h1>
            <p class="page-subtitle">Gunakan panel administrasi terpadu untuk kurasi karya, peserta, dan publikasi.</p>
        </div>
        <a href="{{ url('/admin') }}" class="btn btn-primary">Buka Admin Panel</a>
    </header>

    <div class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Ringkasan Akun Panitia</h2>
                <p class="card-desc">Akses khusus pengelolaan festival dan verifikasi akun PIC.</p>
            </div>
        </div>
        <dl class="meta-dl">
            <div class="meta-row">
                <dt>Nama Panitia</dt>
                <dd>{{ $user->name }}</dd>
            </div>
            <div class="meta-row">
                <dt>Festival Aktif</dt>
                <dd>{{ $activeFestival?->nama ?? 'Belum ada festival aktif' }}</dd>
            </div>
        </dl>
    </div>

@else
    <header class="page-header">
        <div>
            <div class="page-eyebrow">Peserta &amp; Pengunjung</div>
            <h1 class="page-title">Portal Pengunjung Festival</h1>
            <p class="page-subtitle">Jelajahi katalog inovasi atau lengkapi profil bila ingin mengikuti kompetisi karya.</p>
        </div>
    </header>

    <div class="stack-lg">
        <section class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Pendaftaran Peserta Lomba</h2>
                    <p class="card-desc">Lengkapi Data Peserta untuk mengaktifkan formulir pengajuan karya kompetisi.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('participant.register') }}" class="form-grid" data-identity-form>
                @csrf

                <div class="form-field">
                    <label for="visitorJenisPeserta" class="form-label">Kategori Kepesertaan <span class="req" aria-hidden="true">*</span></label>
                    <select id="visitorJenisPeserta" name="jenis_peserta" class="ui-select" required data-jenis-select>
                        <button type="button"><selectedcontent></selectedcontent></button>
                        <option value="mahasiswa" @selected(old('jenis_peserta', 'mahasiswa') === 'mahasiswa')>Mahasiswa Perguruan Tinggi</option>
                        <option value="siswa" @selected(old('jenis_peserta') === 'siswa')>Siswa SMA / MA</option>
                        <option value="siswa_smk" @selected(old('jenis_peserta') === 'siswa_smk')>Siswa SMK</option>
                        <option value="umum" @selected(old('jenis_peserta') === 'umum')>Peserta Umum / Komunitas</option>
                    </select>
                </div>

                <div class="form-field">
                    <label for="visitorInstitusi" class="form-label">Asal Institusi / Komunitas <span class="req" aria-hidden="true">*</span></label>
                    <span id="visitorInstitusiHint" class="field-hint">Ketik minimal 2 huruf untuk mencari daftar institusi atau isi manual.</span>
                    <div class="autocomplete-wrap">
                        <input
                            id="visitorInstitusi"
                            type="text"
                            name="institusi"
                            value="{{ old('institusi') }}"
                            class="input-control"
                            aria-describedby="visitorInstitusiHint"
                            autocomplete="organization"
                            required
                            data-inst-autocomplete
                        >
                        <div class="autocomplete-list" role="listbox" hidden></div>
                    </div>
                </div>

                <div class="form-field">
                    <label for="visitorIdentitas" class="form-label" data-identity-label>NIM / NPM <span class="req" aria-hidden="true">*</span></label>
                    <span id="visitorIdentitasHint" class="field-hint" data-identity-hint>Masukkan nomor induk resmi tanpa spasi berlebih.</span>
                    <input
                        id="visitorIdentitas"
                        type="text"
                        name="nomor_identitas"
                        value="{{ old('nomor_identitas') }}"
                        class="input-control mono-num"
                        aria-describedby="visitorIdentitasHint"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        required
                        data-identity-input
                    >
                </div>

                <div class="form-field">
                    <label for="visitorTelepon" class="form-label">Nomor Telepon / WhatsApp <span class="req" aria-hidden="true">*</span></label>
                    <input
                        id="visitorTelepon"
                        type="tel"
                        name="no_telepon"
                        value="{{ old('no_telepon', $user->person?->phone) }}"
                        class="input-control mono-num"
                        inputmode="tel"
                        autocomplete="tel"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        required
                    >
                </div>

                <div class="form-actions full">
                    <button type="submit" class="btn btn-primary">Daftar sebagai Peserta</button>
                </div>
            </form>
        </section>

        @if ($publishedWorks->isNotEmpty())
            <section class="card">
                <div class="card-head">
                    <div>
                        <h2 class="card-title">Etalase Karya Publik</h2>
                        <p class="card-desc">Sebagian karya terpilih dari peserta Futurise.</p>
                    </div>
                </div>

                <div class="showcase-grid">
                    @foreach ($publishedWorks as $pub)
                        <article class="showcase-card">
                            <span class="badge badge-info">{{ $pub->karya?->kategori ?? 'Inovasi' }}</span>
                            <h3 class="showcase-title">{{ $pub->judul_publik }}</h3>
                            <p class="showcase-meta">{{ $pub->karya?->submitter?->institusi ?? '-' }}</p>
                            <p class="showcase-desc">{{ \Illuminate\Support\Str::limit($pub->ringkasan_publik, 140) }}</p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endif
