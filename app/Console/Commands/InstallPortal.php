<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Organization;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * Last step of public/install.php: store the association's details and create
 * the first owner account. The password comes from the PORTAL_OWNER_PASSWORD
 * environment variable so it never shows up in the process list.
 */
class InstallPortal extends Command
{
    protected $signature = 'portal:install
        {--org-name= : Derneğin adı}
        {--org-short= : Kısa ad}
        {--org-email= : İletişim ve bildirim e-postası}
        {--owner-name= : Sahip hesabının adı}
        {--owner-surname= : Sahip hesabının soyadı}
        {--owner-email= : Sahip hesabının e-postası}';

    protected $description = 'Kurum bilgilerini kaydeder ve ilk Sahip hesabını açar (kurulum sihirbazı kullanır)';

    public function handle(Organization $organization): int
    {
        $password = (string) env('PORTAL_OWNER_PASSWORD', '');
        $email = (string) $this->option('owner-email');

        if (strlen($password) < 8 || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ! $this->option('org-name')) {
            $this->error('Kurum adı, geçerli bir e-posta ve en az 8 karakterlik PORTAL_OWNER_PASSWORD gerekir.');

            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error('Bu e-posta ile bir hesap zaten var.');

            return self::FAILURE;
        }

        $organization->save([
            'name' => $this->option('org-name'),
            'short_name' => $this->option('org-short') ?: $this->option('org-name'),
            'contact_email' => $this->option('org-email') ?: $email,
            'notification_email' => $this->option('org-email') ?: $email,
            'sender_email' => $this->option('org-email') ?: $email,
            'sender_name' => $this->option('org-name'),
        ]);

        $owner = new User([
            'name' => $this->option('owner-name') ?: 'Sahip',
            'surname' => $this->option('owner-surname') ?: '-',
            'email' => $email,
            'password' => Hash::make($password),
        ]);
        $owner->role = 1; // Sahip
        $owner->email_verified_at = now();
        $owner->save();

        $this->info('Kurum ve Sahip hesabı oluşturuldu.');

        return self::SUCCESS;
    }
}
