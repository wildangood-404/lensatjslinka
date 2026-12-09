<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ajukan Proposal Kegiatan / Program — LENSA TJSL INKA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900">
    <header class="border-b border-slate-200 bg-white">
        <nav class="mx-auto flex min-h-20 max-w-7xl items-center justify-between gap-5 px-4 sm:px-6 lg:px-8" aria-label="Navigasi portal">
            <a href="{{ route('entry') }}" aria-label="Kembali ke beranda">
                <img src="{{ asset('images/LOGO TJSL.png') }}" class="h-9 w-auto max-w-[160px] object-contain" alt="TJSL INKA">
            </a>
            <a href="{{ route('entry') }}" class="text-sm font-semibold text-blue-700 hover:text-blue-900">Kembali ke Beranda</a>
        </nav>
    </header>

    <main class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-9">
            <h1 class="text-2xl font-bold text-slate-900 sm:text-3xl">Ajukan Proposal Kegiatan / Program</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">Lengkapi informasi berikut. Proposal akan ditinjau oleh Admin TJSL PT INKA.</p>

            @if(session('success'))
                <div class="mt-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="mt-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                    <ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="POST" action="{{ route('external-proposals.store') }}" enctype="multipart/form-data" class="mt-7 space-y-5">
                @csrf
                <label class="block">
                    <span class="mb-1.5 block text-sm font-semibold">Asal Instansi / Organisasi</span>
                    <input name="asal_proposal" value="{{ old('asal_proposal') }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100">
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-sm font-semibold">Nama Kegiatan / Program</span>
                    <input name="program" value="{{ old('program') }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100">
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-sm font-semibold">Deskripsi Kegiatan / Program</span>
                    <textarea name="deskripsi_kegiatan" rows="5" required maxlength="10000" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100">{{ old('deskripsi_kegiatan') }}</textarea>
                </label>
                <fieldset class="space-y-3">
                    <legend class="text-sm font-semibold">Jenis Bantuan</legend>
                    <div class="grid gap-3 sm:grid-cols-3">
                        @foreach(['uang_tunai' => 'Bantuan Uang Tunai', 'barang' => 'Barang', 'jasa' => 'Jasa'] as $type => $label)
                            <label class="flex items-center gap-2 rounded-lg border border-slate-300 p-3 text-sm font-medium">
                                <input type="checkbox" name="jenis_bantuan[]" value="{{ $type }}" @checked(in_array($type, old('jenis_bantuan', []), true)) data-external-assistance>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div class="hidden space-y-4 rounded-lg border border-slate-200 bg-slate-50 p-4" data-external-fields="uang_tunai">
                    <h2 class="font-semibold">Data Penerima Bantuan Uang Tunai</h2>
                    <label class="block">
                        <span class="mb-1.5 block text-sm font-medium">Jumlah Dana (Rp)</span>
                        <input type="text" inputmode="numeric" data-rupiah-input name="nominal_uang_tunai" value="{{ old('nominal_uang_tunai') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
                    </label>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <label class="block"><span class="mb-1.5 block text-sm font-medium">Nama Penerima</span><input name="nama_penerima" value="{{ old('nama_penerima') }}" maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></label>
                        <label class="block"><span class="mb-1.5 block text-sm font-medium">Nama Bank</span><input name="nama_bank_penerima" value="{{ old('nama_bank_penerima') }}" maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></label>
                        <label class="block"><span class="mb-1.5 block text-sm font-medium">Nomor Rekening</span><input name="nomor_rekening_penerima" value="{{ old('nomor_rekening_penerima') }}" maxlength="255" inputmode="numeric" class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></label>
                    </div>
                </div>
                <label class="hidden block" data-external-fields="barang">
                    <span class="mb-1.5 block text-sm font-semibold">Rincian Barang <span class="font-normal text-slate-500">(satu jenis per baris)</span></span>
                    <textarea name="rincian_barang" rows="3" maxlength="10000" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">{{ old('rincian_barang') }}</textarea>
                </label>
                <label class="hidden block" data-external-fields="jasa">
                    <span class="mb-1.5 block text-sm font-semibold">Rincian Jasa / Pelatihan / Pendampingan <span class="font-normal text-slate-500">(satu jenis per baris)</span></span>
                    <textarea name="rincian_jasa" rows="3" maxlength="10000" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">{{ old('rincian_jasa') }}</textarea>
                </label>
                <div class="grid gap-5 sm:grid-cols-2">
                    <label class="block">
                        <span class="mb-1.5 block text-sm font-semibold">Nama PIC</span>
                        <input name="contact_person" value="{{ old('contact_person') }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100">
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-sm font-semibold">No. WA PIC</span>
                        <input name="no_wa_pic" value="{{ old('no_wa_pic') }}" required maxlength="30" inputmode="tel" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100">
                    </label>
                </div>
                <label class="block">
                    <span class="mb-1.5 block text-sm font-semibold">Tanggal Masuk Proposal</span>
                    <input value="{{ today()->format('d-m-Y') }}" readonly aria-readonly="true" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-slate-600">
                    <span class="mt-1 block text-xs text-slate-500">Tanggal dicatat otomatis saat formulir dikirim.</span>
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-sm font-semibold">Unggah File Proposal</span>
                    <input type="file" name="proposal_file" required accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm file:mr-4 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:font-semibold file:text-blue-700">
                    <span class="mt-1 block text-xs text-slate-500">Format PDF atau DOCX, ukuran maksimal 10 MB.</span>
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-sm font-semibold">Unggah Dokumen Survei Awal <span class="text-red-600">*</span></span>
                    <input type="file" name="survei_file" required accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,application/pdf" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm file:mr-4 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:font-semibold file:text-blue-700">
                    <span class="mt-1 block text-xs text-slate-500">Format PDF, DOC/DOCX, atau gambar, ukuran maksimal 10 MB.</span>
                </label>
                <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center rounded-lg bg-blue-700 px-5 py-3 font-semibold text-white transition hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-200 sm:w-auto">Kirim Proposal</button>
            </form>
        </section>
    </main>
</body>
<script>
    const externalToggles = document.querySelectorAll('[data-external-assistance]');
    const updateExternalFields = () => {
        const selected = new Set(Array.from(externalToggles).filter((input) => input.checked).map((input) => input.value));
        document.querySelectorAll('[data-external-fields]').forEach((group) => {
            const active = selected.has(group.dataset.externalFields);
            group.classList.toggle('hidden', !active);
            group.querySelectorAll('input,textarea').forEach((input) => {
                input.disabled = !active;
            });
        });
    };
    externalToggles.forEach((input) => input.addEventListener('change', updateExternalFields));
    updateExternalFields();
</script>
</html>
