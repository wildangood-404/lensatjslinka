<?php

namespace Tests\Feature;

use App\Models\Pillar;
use App\Models\Program;
use App\Models\ProgramDocument;
use App\Models\ProgramEksternal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExternalProposalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_home_opens_login_and_guest_can_submit_pdf_via_proposal_form(): void
    {
        Storage::fake('local');
        $this->get('/')
            ->assertOk()
            ->assertSee('action="'.route('login.store').'"', false)
            ->assertDontSee('Portal Informasi TJSL &amp; PUMK', false);
        $this->get(route('external-proposals.create'))
            ->assertOk()
            ->assertSee('Ajukan Proposal Kegiatan / Program');

        $this->post(route('external-proposals.store'), $this->submission())
            ->assertRedirect(route('external-proposals.create'))
            ->assertSessionHas('success');

        $proposal = ProgramEksternal::firstOrFail();
        $this->assertSame(ProgramEksternal::STATUS_WAITING, $proposal->status);
        $this->assertSame(today()->toDateString(), $proposal->tanggal_diterima->toDateString());
        $this->assertSame('Rumah Belajar Madiun', $proposal->asal_proposal);
        $this->assertSame('Kelas Literasi Digital', $proposal->program);
        $this->assertSame('08123456789', $proposal->no_wa_pic);
        Storage::disk('local')->assertExists($proposal->proposal_file_path);
        $this->assertNull($proposal->created_by);
    }

    public function test_submission_requires_pdf_or_docx_within_ten_megabytes(): void
    {
        Storage::fake('local');
        $this->post(route('external-proposals.store'), $this->submission([
            'proposal_file' => UploadedFile::fake()->create('proposal.txt', 10, 'text/plain'),
        ]))->assertSessionHasErrors('proposal_file');

        $this->post(route('external-proposals.store'), $this->submission([
            'proposal_file' => UploadedFile::fake()->create('proposal.pdf', 10241, 'application/pdf'),
        ]))->assertSessionHasErrors('proposal_file');

        $this->assertDatabaseCount('program_eksternal', 0);
    }

    public function test_admin_can_filter_and_view_external_proposals(): void
    {
        $admin = $this->admin();
        ProgramEksternal::create($this->proposalData([
            'asal_proposal' => 'Yayasan Madiun',
            'program' => 'Program A',
            'tanggal_diterima' => '2026-03-10',
        ]));
        ProgramEksternal::create($this->proposalData([
            'asal_proposal' => 'Komunitas Kota',
            'program' => 'Program B',
            'tanggal_diterima' => '2026-04-12',
            'status' => ProgramEksternal::STATUS_ACCEPTED,
        ]));

        $this->actingAs($admin, 'admin')
            ->get(route('admin.external-proposals.index', [
                'q' => 'Yayasan',
                'status' => ProgramEksternal::STATUS_WAITING,
                'bulan' => 3,
                'tahun' => 2026,
            ]))
            ->assertOk()
            ->assertSee('Program A')
            ->assertDontSee('Komunitas Kota');
    }

    public function test_accepting_external_proposal_creates_a_program_submission_with_its_document(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'is_admin' => true,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $pillar = Pillar::create(['name' => 'Sosial', 'slug' => 'sosial', 'color_hex' => '#2563eb']);
        Storage::disk('local')->put('program-eksternal/proposals/incoming.pdf', '%PDF-1.4 source proposal');
        $proposal = ProgramEksternal::create($this->proposalData([
            'proposal_file_path' => 'program-eksternal/proposals/incoming.pdf',
            'proposal_file_name' => 'proposal-literasi.pdf',
        ]));

        $this->actingAs($admin, 'admin')
            ->post(route('admin.external-proposals.accept', $proposal))
            ->assertRedirect(route('admin.external-proposals.show', $proposal))
            ->assertSessionHas('success');

        $proposal->refresh();
        $program = Program::findOrFail($proposal->program_id);
        $document = ProgramDocument::where('program_id', $program->id)->firstOrFail();
        $this->assertSame(ProgramEksternal::STATUS_ACCEPTED, $proposal->status);
        $this->assertSame('menunggu_review_proposal', $program->status);
        $this->assertSame('external_stakeholder', $program->jenis_pengajuan);
        $this->assertSame('Kelas Literasi Digital', $program->nama_program);
        $this->assertSame('proposal_pengajuan_program', $document->document_type);
        $this->assertNotSame($proposal->proposal_file_path, $document->file_path);
        Storage::disk('local')->assertExists($document->file_path);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $superAdmin->id,
            'related_type' => 'program',
            'related_id' => $program->id,
        ]);

        $this->post(route('admin.external-proposals.accept', $proposal))->assertConflict();
        $this->assertDatabaseCount('programs', 1);
    }

    public function test_rejecting_external_proposal_requires_and_archives_the_reason(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $proposal = ProgramEksternal::create($this->proposalData());

        $this->actingAs($admin, 'admin')
            ->post(route('admin.external-proposals.reject', $proposal), [])
            ->assertSessionHasErrors('alasan_penolakan');

        $this->post(route('admin.external-proposals.reject', $proposal), [
            'alasan_penolakan' => 'Tidak sesuai dengan prioritas program saat ini.',
        ])->assertRedirect(route('admin.external-proposals.show', $proposal));

        $proposal->refresh();
        $this->assertSame(ProgramEksternal::STATUS_REJECTED, $proposal->status);
        $this->assertSame('Tidak sesuai dengan prioritas program saat ini.', $proposal->alasan_penolakan);
        $this->assertNull($proposal->program_id);
        $this->assertDatabaseCount('programs', 0);
        $this->get(route('admin.external-proposals.index', ['status' => 'ditolak']))
            ->assertOk()->assertSee('Kelas Literasi Digital');
    }

    public function test_admin_document_routes_allow_inline_pdf_preview_and_download(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        Storage::disk('local')->put('program-eksternal/proposals/preview.pdf', '%PDF-1.4 sample');
        $proposal = ProgramEksternal::create($this->proposalData([
            'proposal_file_path' => 'program-eksternal/proposals/preview.pdf',
            'proposal_file_name' => 'proposal.pdf',
        ]));

        $this->actingAs($admin, 'admin')
            ->get(route('admin.external-proposals.preview', $proposal))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="proposal.pdf"');
        $this->get(route('admin.external-proposals.download', $proposal))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=proposal.pdf');
    }

    private function admin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
            'is_active' => true,
            'must_change_password' => false,
        ]);
    }

    private function submission(array $overrides = []): array
    {
        return array_replace([
            'asal_proposal' => 'Rumah Belajar Madiun',
            'program' => 'Kelas Literasi Digital',
            'deskripsi_kegiatan' => 'Pelatihan literasi digital untuk warga.',
            'contact_person' => 'Dewi',
            'no_wa_pic' => '08123456789',
            'jenis_bantuan' => ['barang'],
            'rincian_barang' => 'Paket perlengkapan belajar',
            'proposal_file' => UploadedFile::fake()->create('proposal.pdf', 10, 'application/pdf'),
            'survei_file' => UploadedFile::fake()->create('survei.pdf', 10, 'application/pdf'),
        ], $overrides);
    }

    private function proposalData(array $overrides = []): array
    {
        return array_replace([
            'status' => ProgramEksternal::STATUS_WAITING,
            'tanggal_diterima' => today()->toDateString(),
            'asal_proposal' => 'Rumah Belajar Madiun',
            'program' => 'Kelas Literasi Digital',
            'deskripsi_kegiatan' => 'Pelatihan literasi digital untuk warga.',
            'contact_person' => 'Dewi',
            'no_wa_pic' => '08123456789',
        ], $overrides);
    }
}
