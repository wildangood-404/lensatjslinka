<form class="program-review" method="POST" action="{{ $action }}">
    @csrf
    @if($allowPillarChange ?? false)
        <label class="block text-sm font-semibold text-slate-700">
            Pilar program jika disetujui
            <select name="pillar_id" class="mt-1 w-full rounded-md border border-slate-300 p-2">
                <option value="">Pertahankan pilar saat ini ({{ $pillars->firstWhere('id', $currentPillarId)?->name ?? 'belum ditentukan' }})</option>
                @foreach($pillars as $pillar)
                    <option value="{{ $pillar->id }}" @selected((string) old('pillar_id') === (string) $pillar->id)>{{ $pillar->name }}</option>
                @endforeach
            </select>
            <span class="mt-1 block font-normal text-slate-500">Perubahan pilar akan disimpan ke riwayat program.</span>
        </label>
    @endif
    <textarea name="catatan" placeholder="Catatan revisi/penolakan (wajib untuk keputusan tersebut)"></textarea>
    <div class="program-review-buttons">
        <button class="approve" name="decision" value="approve">Disetujui</button>
        <button class="revise" name="decision" value="revise">Direvisi</button>
        @if($allowReject)
            <button class="reject" name="decision" value="reject">Ditolak</button>
        @endif
    </div>
</form>
<script>
    document.currentScript.previousElementSibling.querySelectorAll('button[value="approve"]').forEach((button) => {
        button.addEventListener('click', () => {
            const note = button.form.querySelector('[name="catatan"]');
            note.required = false;
        });
    });
    document.currentScript.previousElementSibling.querySelectorAll('button[value="revise"],button[value="reject"]').forEach((button) => {
        button.addEventListener('click', () => {
            button.form.querySelector('[name="catatan"]').required = true;
        });
    });
</script>
