<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use App\Services\AttachmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class AttachmentTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
        ]);
    }

    private function makeValidPdf(string $name = 'dokumen.pdf'): UploadedFile
    {
        $content = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";

        return UploadedFile::fake()->createWithContent($name, $content);
    }

    private function makeValidZip(string $name = 'arsip.zip'): UploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'askan_zip_');
        $zip = new ZipArchive;
        $zip->open($tmp, ZipArchive::OVERWRITE);
        $zip->addFromString('catatan.txt', 'Isi arsip pengujian');
        $zip->close();
        $content = (string) file_get_contents($tmp);
        @unlink($tmp);

        return UploadedFile::fake()->createWithContent($name, $content);
    }

    public function test_customer_can_create_ticket_with_private_uuid_attachments_and_see_them_in_thread(): void
    {
        Storage::fake('local');

        $customer = User::factory()->create();
        $category = Category::factory()->create();

        $image = UploadedFile::fake()->image('screenshot-error.png', 100, 100);
        $pdf = $this->makeValidPdf('laporan-bug.pdf');

        $this->actingAs($customer)
            ->get(route('tickets.create'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('for="attachments"', false)
            ->assertSee('name="attachments[]"', false);

        $response = $this->actingAs($customer)
            ->post(route('tickets.store'), [
                'category_id' => $category->id,
                'subject' => 'Bug dengan lampiran',
                'body' => 'Mohon periksa lampiran berikut.',
                'attachments' => [$image, $pdf],
            ]);

        $ticket = Ticket::query()->sole();
        $response->assertRedirect(route('tickets.show', $ticket));

        $openingMessage = $ticket->messages()->sole();
        $attachments = $openingMessage->attachments()->orderBy('id')->get();
        $this->assertCount(2, $attachments);

        foreach ($attachments as $attachment) {
            $this->assertMatchesRegularExpression(
                '/^attachments\/[0-9a-f\-]{36}\.(png|pdf)$/',
                $attachment->storage_path,
            );
            $this->assertTrue(Str::startsWith($attachment->storage_path, 'attachments/'));
            $this->assertStringNotContainsString('screenshot-error', $attachment->storage_path);
            $this->assertStringNotContainsString('laporan-bug', $attachment->storage_path);
            Storage::disk('local')->assertExists($attachment->storage_path);
        }

        $imageAttachment = $attachments[0];
        $pdfAttachment = $attachments[1];

        $this->assertSame('screenshot-error.png', $imageAttachment->original_name);
        $this->assertSame('image/png', $imageAttachment->mime_type);
        $this->assertTrue($imageAttachment->isImage());
        $this->assertGreaterThan(0, $imageAttachment->size_bytes);

        $this->assertSame('laporan-bug.pdf', $pdfAttachment->original_name);
        $this->assertSame('application/pdf', $pdfAttachment->mime_type);
        $this->assertFalse($pdfAttachment->isImage());

        // Never accessible via direct /storage/... public URL
        $this->get('/storage/'.$imageAttachment->storage_path)->assertNotFound();

        // Thread renders inline clickable preview for image and download link for PDF
        $this->actingAs($customer)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('<img', false)
            ->assertSee(route('attachments.show', $imageAttachment), false)
            ->assertSee(route('attachments.show', $pdfAttachment), false)
            ->assertSee('screenshot-error.png')
            ->assertSee('laporan-bug.pdf')
            ->assertSee('Unduh');
    }

    public function test_authorized_endpoint_serves_images_inline_and_documents_as_download_with_nosniff(): void
    {
        Storage::fake('local');

        $customer = User::factory()->create();
        $admin = $this->createAdmin();
        $category = Category::factory()->create();

        // Test all 6 supported types (3 images in ticket 1, 3 non-images in ticket 2)
        $jpg = UploadedFile::fake()->image('foto.jpg', 50, 50);
        $png = UploadedFile::fake()->image('gambar.png', 50, 50);
        $webp = UploadedFile::fake()->image('banner.webp', 50, 50);

        $this->actingAs($customer)->post(route('tickets.store'), [
            'category_id' => $category->id,
            'subject' => 'Lampiran Gambar',
            'body' => 'Tiga gambar.',
            'attachments' => [$jpg, $png, $webp],
        ])->assertRedirect();

        $imageTicket = Ticket::query()->sole();
        $imageAttachments = $imageTicket->messages()->sole()->attachments()->orderBy('id')->get();
        $this->assertCount(3, $imageAttachments);

        foreach ($imageAttachments as $attachment) {
            $customerResponse = $this->actingAs($customer)->get(route('attachments.show', $attachment));
            $customerResponse->assertOk();
            $this->assertStringStartsWith('inline;', (string) $customerResponse->headers->get('Content-Disposition'));
            $this->assertSame('nosniff', $customerResponse->headers->get('X-Content-Type-Options'));
            $this->assertSame($attachment->mime_type, $customerResponse->headers->get('Content-Type'));
            $this->assertStringContainsString($attachment->original_name, (string) $customerResponse->headers->get('Content-Disposition'));

            $adminResponse = $this->actingAs($admin)->get(route('attachments.show', $attachment));
            $adminResponse->assertOk();
            $this->assertStringStartsWith('inline;', (string) $adminResponse->headers->get('Content-Disposition'));
            $this->assertSame('nosniff', $adminResponse->headers->get('X-Content-Type-Options'));
        }

        // Close first ticket to free quota for second ticket
        $this->actingAs($customer)->post(route('tickets.close', $imageTicket))->assertRedirect();

        $pdf = $this->makeValidPdf('panduan.pdf');
        $txt = UploadedFile::fake()->createWithContent('log.txt', 'Baris log error pertama');
        $zip = $this->makeValidZip('bundle.zip');

        $this->actingAs($customer)->post(route('tickets.store'), [
            'category_id' => $category->id,
            'subject' => 'Lampiran Dokumen',
            'body' => 'Tiga dokumen.',
            'attachments' => [$pdf, $txt, $zip],
        ])->assertRedirect();

        $docTicket = Ticket::query()->whereKeyNot($imageTicket->id)->sole();
        $docAttachments = $docTicket->messages()->sole()->attachments()->orderBy('id')->get();
        $this->assertCount(3, $docAttachments);

        foreach ($docAttachments as $attachment) {
            $response = $this->actingAs($customer)->get(route('attachments.show', $attachment));
            $response->assertOk();
            $this->assertStringStartsWith('attachment;', (string) $response->headers->get('Content-Disposition'));
            $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
            $this->assertStringStartsWith($attachment->mime_type, (string) $response->headers->get('Content-Type'));
            $this->assertStringContainsString($attachment->original_name, (string) $response->headers->get('Content-Disposition'));
        }
    }

    public function test_attachment_endpoint_enforces_auth_anti_idor_soft_delete_and_missing_file(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $admin = $this->createAdmin();
        $category = Category::factory()->create();

        $this->actingAs($owner)->post(route('tickets.store'), [
            'category_id' => $category->id,
            'subject' => 'Lampiran Privat',
            'body' => 'Data rahasia.',
            'attachments' => [$this->makeValidPdf('rahasia.pdf')],
        ])->assertRedirect();

        $ticket = Ticket::query()->sole();
        $attachment = TicketAttachment::query()->sole();

        // Guest redirected to login
        auth()->logout();
        $this->get(route('attachments.show', $attachment))->assertRedirect(route('login'));

        // Another Customer denied (403)
        $this->actingAs($stranger)
            ->get(route('attachments.show', $attachment))
            ->assertForbidden();

        // Soft-deleted Ticket: owning Customer denied (403), Admin still allowed (200)
        $ticket->delete();

        $this->actingAs($owner)
            ->get(route('attachments.show', $attachment))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('attachments.show', $attachment))
            ->assertOk();

        // Missing file on disk returns 404
        Storage::disk('local')->delete($attachment->storage_path);
        $this->actingAs($admin)
            ->get(route('attachments.show', $attachment))
            ->assertNotFound();
    }

    public function test_customer_and_admin_can_attach_files_on_replies_and_see_them_in_both_views(): void
    {
        Storage::fake('local');

        $customer = User::factory()->create();
        $admin = $this->createAdmin();
        $category = Category::factory()->create();
        $ticket = Ticket::factory()->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
        ]);

        // Customer reply form exposes multipart & accessible file input
        $this->actingAs($customer)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('for="attachments"', false);

        $customerTxt = UploadedFile::fake()->createWithContent('customer-log.txt', 'Detail log customer');

        $this->actingAs($customer)
            ->post(route('tickets.messages.store', $ticket), [
                'body' => 'Ini log tambahan dari saya.',
                'attachments' => [$customerTxt],
            ])
            ->assertRedirect(route('tickets.show', $ticket));

        // Admin reply form exposes multipart & accessible file input and displays Customer attachment
        $this->actingAs($admin)
            ->get(route('admin.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('for="attachments"', false)
            ->assertSee('customer-log.txt');

        $adminImg = UploadedFile::fake()->image('solusi-admin.jpg', 80, 80);

        $this->actingAs($admin)
            ->post(route('admin.tickets.messages.store', $ticket), [
                'body' => 'Berikut panduan visual perbaikannya.',
                'attachments' => [$adminImg],
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket));

        $attachments = TicketAttachment::query()->orderBy('id')->get();
        $this->assertCount(2, $attachments);
        Storage::disk('local')->assertExists($attachments[0]->storage_path);
        Storage::disk('local')->assertExists($attachments[1]->storage_path);

        // Customer sees both attachments (own txt + Admin jpg preview)
        $this->actingAs($customer)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('customer-log.txt')
            ->assertSee('solusi-admin.jpg')
            ->assertSee(route('attachments.show', $attachments[0]), false)
            ->assertSee(route('attachments.show', $attachments[1]), false);

        // Admin sees both attachments as well
        $this->actingAs($admin)
            ->get(route('admin.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('customer-log.txt')
            ->assertSee('solusi-admin.jpg')
            ->assertSee(route('attachments.show', $attachments[0]), false)
            ->assertSee(route('attachments.show', $attachments[1]), false);
    }

    public function test_attachment_validation_rejects_excess_count_oversized_disallowed_and_spoofed_files_in_bahasa(): void
    {
        Storage::fake('local');

        $customer = User::factory()->create();
        $category = Category::factory()->create();

        // 1. > 3 files rejected
        $fourFiles = [
            UploadedFile::fake()->createWithContent('1.txt', 'satu'),
            UploadedFile::fake()->createWithContent('2.txt', 'dua'),
            UploadedFile::fake()->createWithContent('3.txt', 'tiga'),
            UploadedFile::fake()->createWithContent('4.txt', 'empat'),
        ];

        $this->actingAs($customer)
            ->from(route('tickets.create'))
            ->post(route('tickets.store'), [
                'category_id' => $category->id,
                'subject' => 'Terlalu banyak lampiran',
                'body' => 'Empat file.',
                'attachments' => $fourFiles,
            ])
            ->assertRedirect(route('tickets.create'))
            ->assertSessionHasErrors([
                'attachments' => 'Maksimal 3 file lampiran per Message.',
            ]);

        // 2. > 5 MB file rejected
        $oversized = UploadedFile::fake()->createWithContent('besar.txt', str_repeat('a', 5121 * 1024));

        $this->actingAs($customer)
            ->from(route('tickets.create'))
            ->post(route('tickets.store'), [
                'category_id' => $category->id,
                'subject' => 'File kebesaran',
                'body' => 'Lebih dari 5 MB.',
                'attachments' => [$oversized],
            ])
            ->assertRedirect(route('tickets.create'))
            ->assertSessionHasErrors([
                'attachments.0' => 'Ukuran setiap file lampiran maksimal 5 MB.',
            ]);

        // 3. Disallowed extension (.php) rejected
        $phpFile = UploadedFile::fake()->createWithContent('shell.php', "<?php echo 'hack';");

        $this->actingAs($customer)
            ->from(route('tickets.create'))
            ->post(route('tickets.store'), [
                'category_id' => $category->id,
                'subject' => 'File PHP',
                'body' => 'Dilarang.',
                'attachments' => [$phpFile],
            ])
            ->assertRedirect(route('tickets.create'))
            ->assertSessionHasErrors('attachments.0');

        // 4. Disallowed extension (.svg) rejected
        $svgFile = UploadedFile::fake()->createWithContent('xss.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');

        $this->actingAs($customer)
            ->from(route('tickets.create'))
            ->post(route('tickets.store'), [
                'category_id' => $category->id,
                'subject' => 'File SVG',
                'body' => 'Dilarang.',
                'attachments' => [$svgFile],
            ])
            ->assertRedirect(route('tickets.create'))
            ->assertSessionHasErrors('attachments.0');

        // 5. Spoofed MIME: PHP payload renamed to .jpg rejected
        $spoofedJpg = UploadedFile::fake()->createWithContent('avatar.jpg', "<?php system('id'); ?>");

        $this->actingAs($customer)
            ->from(route('tickets.create'))
            ->post(route('tickets.store'), [
                'category_id' => $category->id,
                'subject' => 'MIME palsu JPG',
                'body' => 'PHP menyamar sebagai JPG.',
                'attachments' => [$spoofedJpg],
            ])
            ->assertRedirect(route('tickets.create'))
            ->assertSessionHasErrors('attachments.0');

        // 6. Spoofed MIME: real PDF bytes renamed to .png rejected
        $pdfBytes = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";
        $spoofedPng = UploadedFile::fake()->createWithContent('bukan-gambar.png', $pdfBytes);

        $this->actingAs($customer)
            ->from(route('tickets.create'))
            ->post(route('tickets.store'), [
                'category_id' => $category->id,
                'subject' => 'MIME palsu PNG',
                'body' => 'PDF menyamar sebagai PNG.',
                'attachments' => [$spoofedPng],
            ])
            ->assertRedirect(route('tickets.create'))
            ->assertSessionHasErrors('attachments.0');

        // No ticket, no attachment rows, and no orphan files on disk
        $this->assertDatabaseCount('tickets', 0);
        $this->assertDatabaseCount('ticket_attachments', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_download_sanitizes_dangerous_filenames_and_rollback_cleans_up_stored_files(): void
    {
        Storage::fake('local');

        $customer = User::factory()->create();
        $category = Category::factory()->create();
        $ticket = Ticket::factory()->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
        ]);

        // Dangerous filename with traversal and quotes
        $message = $ticket->messages()->create([
            'user_id' => $customer->id,
            'sender_role' => UserRole::Customer,
            'body' => 'Pesan uji sanitasi nama file.',
        ]);

        $disk = Storage::disk('local');
        $path = $disk->putFileAs(
            'attachments',
            UploadedFile::fake()->createWithContent('safe.txt', 'isi aman'),
            (string) Str::uuid().'.txt',
        );

        $attachment = $message->attachments()->create([
            'original_name' => "../../evil\"\r\nname.txt",
            'storage_path' => $path,
            'mime_type' => 'text/plain',
            'size_bytes' => 8,
        ]);

        $response = $this->actingAs($customer)->get(route('attachments.show', $attachment));
        $response->assertOk();
        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringStartsWith('attachment;', $disposition);
        $this->assertStringNotContainsString('..', $disposition);
        $this->assertStringNotContainsString("\r", $disposition);
        $this->assertStringNotContainsString("\n", $disposition);
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));

        // Transaction rollback cleans up files stored by AttachmentService
        $filesBefore = $disk->allFiles();
        try {
            DB::transaction(function () use ($message): void {
                app(AttachmentService::class)->storeForMessage(
                    $message,
                    [UploadedFile::fake()->createWithContent('rollback.txt', 'harus terhapus')],
                );
                throw new RuntimeException('Simulasi kegagalan transaksi DB');
            });
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertSame('Simulasi kegagalan transaksi DB', $e->getMessage());
        }

        $this->assertSame($filesBefore, $disk->allFiles());
    }

    public function test_ticket_detail_eager_loads_attachments_without_n_plus_one(): void
    {
        Storage::fake('local');

        $customer = User::factory()->create();
        $admin = $this->createAdmin();
        $category = Category::factory()->create();
        $ticket = Ticket::factory()->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $msg = $ticket->messages()->create([
                'user_id' => $customer->id,
                'sender_role' => UserRole::Customer,
                'body' => "Pesan ke-{$i}",
            ]);
            $msg->attachments()->create([
                'original_name' => "file-{$i}.txt",
                'storage_path' => 'attachments/'.Str::uuid().'.txt',
                'mime_type' => 'text/plain',
                'size_bytes' => 10,
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($customer)->get(route('tickets.show', $ticket))->assertOk();
        $customerQueries = DB::getQueryLog();
        DB::disableQueryLog();

        // Ticket + category + messages + users + attachments (+ auth/session) should stay well under 10 queries
        $this->assertLessThanOrEqual(8, count($customerQueries), 'Terdeteksi kemungkinan N+1 query pada detail Ticket Customer.');

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($admin)->get(route('admin.tickets.show', $ticket))->assertOk();
        $adminQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(10, count($adminQueries), 'Terdeteksi kemungkinan N+1 query pada detail Ticket Admin.');
    }
}
