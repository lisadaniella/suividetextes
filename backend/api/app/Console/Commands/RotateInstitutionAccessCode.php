<?php

namespace App\Console\Commands;

use App\Models\Institution;
use App\Models\InstitutionAccessCode;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class RotateInstitutionAccessCode extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'security:rotate-ministry-codes {--institution_id=} {--send-mail}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Génère ou régénère les matricules de sécurité des ministères (version hashée)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $institutionId = $this->option('institution_id');

        $query = Institution::query();
        if ($institutionId) {
            $query->where('id', $institutionId);
        }

        $institutions = $query->get();

        if ($institutions->isEmpty()) {
            $this->error('Aucune institution trouvée pour ce critère.');
            return Command::FAILURE;
        }

        foreach ($institutions as $institution) {
            $plainCode = $this->generateCode($institution->sigle ?: 'MIN');

            InstitutionAccessCode::updateOrCreate(
                ['institution_id' => $institution->id],
                [
                    'code_hash' => Hash::make($plainCode),
                    'is_active' => true,
                    'last_rotated_at' => now(),
                ]
            );

            $this->info("{$institution->nom} => {$plainCode}");

            if ($this->option('send-mail')) {
                $this->sendToInstitutionAdmins($institution, $plainCode);
            }
        }

        $this->line('Rotation terminée.');
        return Command::SUCCESS;
    }

    private function generateCode(string $prefix): string
    {
        $safePrefix = Str::upper(preg_replace('/[^A-Za-z0-9]/', '', $prefix));
        $safePrefix = $safePrefix !== '' ? $safePrefix : 'MIN';

        // Exemple: MJ-8F3KQ2
        return $safePrefix . '-' . Str::upper(Str::random(6));
    }

    private function sendToInstitutionAdmins(Institution $institution, string $plainCode): void
    {
        $emails = $institution->users()
            ->whereNotNull('email')
            ->pluck('email')
            ->unique()
            ->values();

        if ($emails->isEmpty()) {
            $this->warn("Aucun email admin trouvé pour {$institution->nom}");
            return;
        }

        foreach ($emails as $email) {
            Mail::raw(
                "Matricule de sécurité ministère\n\nInstitution: {$institution->nom}\nCode: {$plainCode}\n\nConservez ce code de manière confidentielle.",
                function ($message) use ($email, $institution) {
                    $message->to($email)
                        ->subject("Matricule de sécurité - {$institution->sigle}");
                }
            );
        }

        $this->line("Mail envoyé à " . $emails->count() . " destinataire(s) pour {$institution->nom}");
    }
}
