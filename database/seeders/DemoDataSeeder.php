<?php

namespace Database\Seeders;

use App\Enums\ActivitySharing;
use App\Enums\GhanaRegion;
use App\Enums\IdDocumentType;
use App\Enums\MaterialType;
use App\Enums\RoleName;
use App\Enums\VerificationStatus;
use App\Models\CollectionRecord;
use App\Models\MaterialLot;
use App\Models\User;
use App\Services\AvatarService;
use App\Services\Community\CommunityPostService;
use App\Services\Community\StoryService;
use App\Services\Collection\BatchService;
use App\Services\CollectionService;
use App\Services\ListingService;
use App\Services\MessagingService;
use App\Services\OrderService;
use App\Services\Payments\PaymentService;
use App\Services\Recycling\ProcessingService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Developer 1. A small, believable Reloop for demos and manual testing:
 * one account per role and one plastic journey from a household's pickup to
 * a finished product on the marketplace.
 *
 *   php artisan db:seed --class=DemoDataSeeder
 *   (or set SEED_DEMO_DATA=true and run php artisan db:seed)
 *
 * Every step goes through the modules' own services, so the demo data obeys
 * the same rules as real use (inventory ledger, lineage, order history).
 * The one paid order uses the MANUAL payment flow (buyer reports a transfer,
 * seller confirms it), clearly marked DEMO; no MoMo payment is faked.
 *
 * Never runs in production unless ALLOW_DEMO_DATA_IN_PRODUCTION=true and
 * DEMO_PASSWORD is strong (for presenting on the live site). Safe to run twice:
 * it stops if the demo accounts already exist. All demo emails end in
 * @demo.reloop.test and share the password in DEMO_PASSWORD (default "password").
 */
class DemoDataSeeder extends Seeder
{
    public const DOMAIN = 'demo.reloop.test';

    private string $password;

    /** Why demo data may not be created here, or null when it may. */
    public static function refusalReason(): ?string
    {
        if (! app()->isProduction()) {
            return null;
        }

        if (! config('app.demo.allow_in_production')) {
            return 'Demo data must never be seeded in production (set ALLOW_DEMO_DATA_IN_PRODUCTION=true to present on the live site).';
        }

        $password = (string) config('app.demo.password');
        if (strlen($password) < 12 || strtolower($password) === 'password') {
            return 'Demo data on a live site needs a strong DEMO_PASSWORD (12 or more characters, not "password").';
        }

        return null;
    }

    public function run(): void
    {
        if ($reason = self::refusalReason()) {
            throw new RuntimeException($reason);
        }

        if (User::where('email', 'like', '%@'.self::DOMAIN)->exists()) {
            $this->command?->info('Demo data already exists: skipping. Run migrate:fresh --seed to start over.');

            return;
        }

        $this->password = (string) config('app.demo.password');
        $reviewer = User::whereHas('roles', fn ($query) => $query->where('name', RoleName::Admin->value))->oldest('id')->first();

        DB::transaction(function () use ($reviewer) {
            $people = $this->people($reviewer);
            $this->journey($people);
        });

        $this->command?->table(['Role', 'Email', 'Password'], collect($this->accounts())
            ->map(fn ($account) => [implode(', ', array_map(fn (RoleName $role) => $role->label(), $account['roles'])), $account['email'], $this->password])
            ->all());
    }

    /** @return list<array{key: string, name: string, email: string, phone: string, roles: list<RoleName>, profile: array, verified?: bool, pending?: bool}> */
    private function accounts(): array
    {
        $emailDomain = '@'.self::DOMAIN;

        return [
            ['key' => 'household', 'name' => 'Ama Mensah', 'email' => "household{$emailDomain}", 'phone' => '0241000001', 'roles' => [RoleName::Household],
                'profile' => ['region' => GhanaRegion::GreaterAccra, 'town' => 'Madina', 'address' => 'House 14, Zongo Junction Road', 'gps_address' => 'GM-123-4567']],
            ['key' => 'household2', 'name' => 'Kojo Asante', 'email' => "household2{$emailDomain}", 'phone' => '0241000002', 'roles' => [RoleName::Household, RoleName::Buyer],
                'profile' => ['region' => GhanaRegion::GreaterAccra, 'town' => 'Adenta', 'address' => 'Near Adenta Barrier, Block C']],
            ['key' => 'collector', 'name' => 'Kwame Boateng', 'email' => "collector{$emailDomain}", 'phone' => '0241000003', 'roles' => [RoleName::Collector], 'verified' => true,
                'profile' => ['region' => GhanaRegion::GreaterAccra, 'town' => 'Madina', 'address' => 'Madina Market, Stall 22', 'business_name' => 'Boateng Collections']],
            ['key' => 'collector2', 'name' => 'Kofi Adjei', 'email' => "collector2{$emailDomain}", 'phone' => '0241000004', 'roles' => [RoleName::Collector], 'pending' => true,
                'profile' => ['region' => GhanaRegion::Ashanti, 'town' => 'Kumasi', 'address' => 'Kejetia, near the lorry station']],
            ['key' => 'recycler', 'name' => 'Efua Owusu', 'email' => "recycler{$emailDomain}", 'phone' => '0241000005', 'roles' => [RoleName::Recycler], 'verified' => true,
                'profile' => ['region' => GhanaRegion::GreaterAccra, 'town' => 'Tema', 'address' => 'Light Industrial Area, Plot 7', 'gps_address' => 'GT-018-2290',
                    'business_name' => 'Accra Plastics Recovery Ltd', 'business_registration_number' => 'CS123456789',
                    'bio' => 'We wash and shred PET bottles into clean flakes for manufacturers and artisans.']],
            ['key' => 'artisan', 'name' => 'Abena Darko', 'email' => "artisan{$emailDomain}", 'phone' => '0241000006', 'roles' => [RoleName::Artisan, RoleName::Buyer], 'verified' => true,
                'profile' => ['region' => GhanaRegion::GreaterAccra, 'town' => 'Osu', 'address' => 'Oxford Street, behind the craft market',
                    'business_name' => 'Abena Weaves', 'bio' => 'Bags and baskets woven from recycled plastic.']],
            ['key' => 'buyer', 'name' => 'Yaw Ofori', 'email' => "buyer{$emailDomain}", 'phone' => '0241000007', 'roles' => [RoleName::Buyer],
                'profile' => ['region' => GhanaRegion::Central, 'town' => 'Cape Coast', 'address' => 'Kotokuraba Road']],
        ];
    }

    /** @return array<string, User> */
    private function people(?User $reviewer): array
    {
        $people = [];

        foreach ($this->accounts() as $account) {
            $user = User::create(['name' => $account['name'], 'email' => $account['email'], 'phone' => $account['phone'], 'password' => $this->password]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole(...$account['roles']);
            $user->switchRole($account['roles'][0]);
            $user->profile()->create($account['profile']);

            if (($account['verified'] ?? false) || ($account['pending'] ?? false)) {
                $this->verification($user, $account['roles'][0], ($account['verified'] ?? false) ? $reviewer : null);
            }

            $people[$account['key']] = $user;
        }

        return $people;
    }

    /** A placeholder document so the admin review page has something to show. */
    private function verification(User $user, RoleName $role, ?User $reviewer): void
    {
        $path = "verifications/{$user->id}/demo-document.pdf";
        Storage::disk('local')->put($path, $this->placeholderPdf("DEMO DOCUMENT - {$user->name} - {$role->label()}"));

        $user->verifications()->create([
            'role' => $role,
            'status' => $reviewer ? VerificationStatus::Approved : VerificationStatus::Pending,
            'id_type' => $role === RoleName::Recycler ? IdDocumentType::BusinessRegistration : IdDocumentType::GhanaCard,
            'id_number' => $role === RoleName::Recycler ? 'CS123456789' : 'GHA-'.str_pad((string) $user->id, 9, '0', STR_PAD_LEFT).'-1',
            'document_path' => $path,
            'document_name' => 'demo-document.pdf',
            'reviewed_by' => $reviewer?->id,
            'reviewed_at' => $reviewer ? now() : null,
            'review_note' => $reviewer ? 'Demo account.' : null,
        ]);
    }

    /** Household pickup -> batch -> recycler lot -> raw listing -> artisan order -> product listing -> buyer order. */
    private function journey(array $people): void
    {
        $collection = app(CollectionService::class);
        $batches = app(BatchService::class);

        // 1. A completed and confirmed pickup from Ama.
        $request = $collection->createRequest($people['household'], [
            'pickup_address' => 'House 14, Zongo Junction Road',
            'area' => 'Madina',
            'gps_address' => 'GM-123-4567',
            'contact_phone' => '0241000001',
            'preferred_date' => now()->subDays(6)->toDateString(),
            'notes' => 'Bottles are bagged by the gate.',
            'items' => [['material_type' => MaterialType::Pet->value, 'estimated_weight_kg' => '15'], ['material_type' => MaterialType::Ldpe->value, 'estimated_weight_kg' => '4']],
        ]);
        $collection->accept($request, $people['collector']);
        $collection->start($request, $people['collector']);
        $collection->complete($request, $people['collector'], [
            ['material_type' => MaterialType::Pet->value, 'actual_weight_kg' => '16.4'],
            ['material_type' => MaterialType::Ldpe->value, 'actual_weight_kg' => '3.8'],
        ], 'Demo pickup');
        foreach ($request->fresh('records')->records as $record) {
            $collection->confirmRecord($record);
        }

        // 2. An open request waiting for a collector, from Kojo.
        $collection->createRequest($people['household2'], [
            'pickup_address' => 'Near Adenta Barrier, Block C',
            'area' => 'Adenta',
            'contact_phone' => '0241000002',
            'preferred_date' => now()->addDays(2)->toDateString(),
            'items' => [['material_type' => MaterialType::Hdpe->value, 'estimated_weight_kg' => '8']],
        ]);

        // 3. Walk-in drop-offs at the collector's stall.
        foreach (['42.0', '38.6'] as $kg) {
            $collection->recordWalkIn($people['collector'], ['material_type' => MaterialType::Pet->value, 'actual_weight_kg' => $kg, 'notes' => 'Demo walk-in']);
        }

        // 4. The collector batches the PET and sends it to the recycler, who weighs it in.
        $petRecords = CollectionRecord::where('collector_id', $people['collector']->id)->where('material_type', MaterialType::Pet->value)->pluck('id')->all();
        $batch = $batches->create($people['collector'], MaterialType::Pet, $petRecords, 'Demo PET batch');
        $batches->dispatch($batch, $people['collector'], $people['recycler']);
        $batches->receive($batch->fresh(), $people['recycler'], '95.5', 'Dry, some labels still on.');

        // 5. The recycler washes and shreds it into a lot of clean flakes.
        app(ProcessingService::class)->record($people['recycler'], [
            'material_batch_id' => $batch->id,
            'process_type' => 'shredding',
            'input_weight_kg' => '95.5',
            'notes' => 'Washed, shredded, dried.',
            'lots' => [['material_type' => MaterialType::Pet->value, 'form' => 'flakes', 'grade' => 'A', 'quantity_kg' => '88.0']],
        ]);
        $lot = MaterialLot::where('owner_id', $people['recycler']->id)->latest('id')->firstOrFail();

        // 6. ...and lists it on the marketplace.
        $listings = app(ListingService::class);
        $raw = $listings->createRawMaterialListing($people['recycler'], [
            'material_lot_id' => $lot->id,
            'title' => 'Clean PET flakes, grade A',
            'description' => 'Washed and dried PET flakes from post-consumer bottles collected in Madina. Traceable to the household pickups.',
            'price' => '6.50',
            'location' => 'Tema',
            'minimum_order_quantity' => '5',
            'publish' => true,
        ]);

        // 7. Abena buys 20 kg. She pays the recycler directly and the recycler confirms (manual flow).
        $orders = app(OrderService::class);
        $payments = app(PaymentService::class);
        $order = $orders->buyAtListedPrice($raw, $people['artisan'], '20', 'Oxford Street, behind the craft market');
        $payment = $payments->initiateManual($order, $people['artisan'], '233241000006', 'DEMO-'.$order->code);
        $payments->confirmManual($payment, $people['recycler']);
        $orders->ship($order->fresh(), $people['recycler'], 'Demo delivery');
        $orders->markDelivered($order->fresh(), $people['recycler']);
        $orders->confirmDelivery($order->fresh(), $people['artisan']);

        // 8. Abena turns her flakes into bags and lists them.
        $abenaLot = MaterialLot::where('owner_id', $people['artisan']->id)->latest('id')->firstOrFail();
        $bags = $listings->createProductListing($people['artisan'], [
            'title' => 'Woven tote bag',
            'description' => 'Strong everyday tote woven from recycled PET. You can trace the plastic back to where it was collected.',
            'price' => '85.00',
            'location' => 'Osu, Accra',
            'product_category' => 'bags',
            'product_condition' => 'new',
            'production_quantity' => 12,
            'publish' => true,
            'materials' => [['material_lot_id' => $abenaLot->id, 'quantity_used' => '6']],
        ]);

        // 9. Yaw orders two bags and has not paid yet.
        $orders->buyAtListedPrice($bags, $people['buyer'], '2', 'Kotokuraba Road, Cape Coast');

        // 10. Kojo (a buyer, so he only sees finished products) asks Abena about the
        //     tote bags and makes an offer, still open.
        $messaging = app(MessagingService::class);
        $chat = $messaging->openConversation($people['household2'], $bags->fresh());
        $messaging->sendMessage($chat, $people['household2'], 'Hello, could I get three of these bags for my shop? Is the weave strong enough for groceries?');
        $messaging->sendMessage($chat, $people['artisan'], 'Hi Kojo, yes, each bag holds about 10 kg of shopping. I can do three this week.');
        $messaging->makeOffer($chat, $people['household2'], '75.00', '3', 'Would you take GHS 75.00 each for 3 bags?');

        // 11. Sample pictures (drawn illustrations in database/seeders/demo-images) so pages
        //     show what photos look like. Kojo and the second collector keep initials.
        $listings->addImages($bags, [$this->demoImage('tote-bag.jpg'), $this->demoImage('tote-bag-side.jpg'), $this->demoImage('tote-bag-weave.jpg')]);
        $listings->addImages($raw, [$this->demoImage('pet-flakes.jpg')]);
        $avatars = app(AvatarService::class);
        foreach (['household' => 'avatar-ama.jpg', 'collector' => 'avatar-kwame.jpg', 'buyer' => 'avatar-yaw.jpg', 'artisan' => 'avatar-abena-weaves.jpg', 'recycler' => 'avatar-accra-plastics.jpg'] as $key => $file) {
            try {
                $avatars->set($people[$key], $this->demoImage($file));
            } catch (\Throwable $exception) {
                // Pictures are a nice-to-have: never stop the demo data because of one.
                $this->command?->warn("Skipped profile picture {$file}: {$exception->getMessage()}");
            }
        }

        // 12. A few stories so the strip on Community is not empty: a photo with a
        //     tagged product, and text cards in different colours (none in brand green).
        // 13. Consent for the Community feed: the recycler and the maker post their
        //     activity automatically; Ama keeps "ask me each time" and chose to share
        //     her pickup. Abena also writes a post of her own.
        $people['recycler']->forceFill(['activity_sharing' => ActivitySharing::Automatic])->save();
        $people['artisan']->forceFill(['activity_sharing' => ActivitySharing::Automatic])->save();
        $communityPosts = app(CommunityPostService::class);
        $communityPosts->decide($people['household'], 'pickup', $request->id, share: true);
        $communityPosts->write($people['artisan'], [
            'body' => "Workshop day with six students from Osu. Each of them wove a coaster from bottles their families sorted at home. Proud of them!",
            'listing_id' => $bags->id,
        ]);

        $stories = app(StoryService::class);
        try {
            $stories->share($people['artisan'], ['kind' => 'photo', 'caption' => 'New weave pattern drying in the sun. Six bottles in every bag.', 'listing_id' => $bags->id], $this->demoImage('tote-bag-weave.jpg'));
        } catch (\Throwable $exception) {
            $this->command?->warn("Skipped the photo story: {$exception->getMessage()}");
        }
        $stories->share($people['recycler'], ['kind' => 'text', 'body' => "95 kg of PET washed and flaked this week.\nThank you, Kumasi collectors!", 'background' => 'ocean', 'font' => 'clean']);
        $stories->share($people['collector'], ['kind' => 'text', 'body' => 'Tip: rinse and squash your bottles. They pack tighter and weigh true.', 'background' => 'sand', 'font' => 'serif']);
        $stories->share($people['household'], ['kind' => 'text', 'body' => 'First pickup done. 4.5 kg of plastic out of our compound!', 'background' => 'sage', 'font' => 'clean']);
    }

    private function demoImage(string $name): UploadedFile
    {
        return new UploadedFile(database_path("seeders/demo-images/{$name}"), $name, 'image/jpeg', null, true);
    }

    /** A minimal one-page PDF with one line of text. */
    private function placeholderPdf(string $text): string
    {
        $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = "BT /F1 18 Tf 72 720 Td ({$text}) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $index => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$body}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }
}
